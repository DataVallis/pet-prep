<?php

use App\Filament\Pages\McpAccess;
use App\Models\AdminMcpCall;
use App\Models\AdminMcpToken;
use App\Models\Family;
use App\Models\Pet;
use App\Models\SystemError;
use App\Models\User;
use App\Services\AdminMcp\AdminMcpServer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/*
| Admin MCP server (David 2026-12-08): POST /mcp, personal tokens of superadmins,
| read-only tools, audit log, no child names / e-mails.
*/

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:00', 'UTC'));
    $this->admin = User::factory()->create(['role' => 'parent', 'is_superadmin' => true, 'email' => 'boss@example.com']);
    ['plain' => $this->plain, 'token' => $this->token] = AdminMcpToken::issue($this->admin, 'Claude', 90);
});

/** @param  array<string, mixed>  $params */
function mcp(string $method, array $params = [], ?string $token = null, int|string|null $id = 1): TestResponse
{
    $body = ['jsonrpc' => '2.0', 'method' => $method, 'params' => $params];
    if ($id !== null) {
        $body['id'] = $id;
    }

    return test()->withHeaders($token === null ? [] : ['Authorization' => 'Bearer '.$token])->postJson('/mcp', $body);
}

/** @param  array<string, mixed>  $args */
function mcpTool(string $tool, array $args = []): array
{
    $response = mcp('tools/call', ['name' => $tool, 'arguments' => (object) $args], test()->plain);
    $response->assertOk();
    $result = $response->json('result');
    expect($result)->toBeArray();

    return $result;
}

/** @param  array<string, mixed>  $args */
function mcpData(string $tool, array $args = []): array
{
    $result = mcpTool($tool, $args);
    expect($result['isError'])->toBeFalse($result['content'][0]['text'] ?? '');

    return json_decode($result['content'][0]['text'], true);
}

function mcpFamily(): array
{
    $parent = User::factory()->parent()->create(['email' => 'mama@example.com', 'name' => 'Mama']);
    $child = User::factory()->child()->create(['parent_id' => $parent->id, 'name' => 'Lina', 'email' => 'lina-child@example.com']);
    $pet = Pet::factory()->create(['user_id' => $child->id, 'name' => 'Bafo']);

    return [Family::findOrFail($pet->family_id), $parent, $child, $pet];
}

describe('authentication', function () {
    it('refuses a request without a token with 401 and logs it as denied once a minute per IP', function () {
        mcp('initialize')->assertStatus(401)->assertHeader('WWW-Authenticate');
        mcp('initialize')->assertStatus(401);
        $this->postJson('/mcp', ['method' => ['x']])->assertStatus(401);

        expect(AdminMcpCall::query()->where('outcome', 'denied')->count())->toBe(1);
    });

    it('refuses a foreign browser origin and allows claude.ai', function () {
        $this->withHeaders(['Authorization' => 'Bearer '.$this->plain, 'Origin' => 'https://evil.example'])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertForbidden();
        $this->withHeaders(['Authorization' => 'Bearer '.$this->plain, 'Origin' => 'https://claude.ai'])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertOk();
    });

    it('refuses an unknown, revoked or expired token', function () {
        mcp('initialize', [], 'ppmcp_nope')->assertStatus(401);

        $this->token->revoke();
        mcp('initialize', [], $this->plain)->assertStatus(401);

        ['plain' => $old] = AdminMcpToken::issue($this->admin, 'old', 1);
        Carbon::setTestNow(now()->addDays(2));
        mcp('initialize', [], $old)->assertStatus(401);
    });

    it('stops working when the owner is no longer a superadmin', function () {
        $this->admin->forceFill(['is_superadmin' => false])->save();

        mcp('initialize', [], $this->plain)->assertStatus(401);
    });

    it('accepts the token in X-Api-Key and records the last use', function () {
        $this->withHeaders(['X-Api-Key' => $this->plain])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])
            ->assertOk();

        expect($this->token->fresh()->last_used_at)->not->toBeNull();
    });

    it('stores only the hash of the token', function () {
        expect($this->token->fresh()->token_hash)->toBe(hash('sha256', $this->plain))
            ->and(DB::table('admin_mcp_tokens')->where('token_hash', $this->plain)->exists())->toBeFalse();
    });

    it('answers 404 when switched off', function () {
        config(['admin_mcp.enabled' => false]);

        mcp('initialize', [], $this->plain)->assertNotFound();
    });
});

describe('protocol', function () {
    it('initializes with the requested protocol version and server info', function () {
        mcp('initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => new stdClass, 'clientInfo' => ['name' => 'claude', 'version' => '1']], $this->plain)
            ->assertOk()
            ->assertJsonPath('jsonrpc', '2.0')
            ->assertJsonPath('id', 1)
            ->assertJsonPath('result.protocolVersion', '2025-06-18')
            ->assertJsonPath('result.serverInfo.name', 'petprep-admin')
            ->assertJsonPath('result.capabilities.tools.listChanged', false);

        mcp('initialize', ['protocolVersion' => '1999-01-01'], $this->plain)
            ->assertJsonPath('result.protocolVersion', AdminMcpServer::PROTOCOL_VERSIONS[0]);
    });

    it('answers a notification with 202 and no body, a request without a method with -32600', function () {
        mcp('notifications/initialized', [], $this->plain, null)->assertStatus(202);

        $this->withHeaders(['Authorization' => 'Bearer '.$this->plain])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 7])
            ->assertJsonPath('id', 7)->assertJsonPath('error.code', -32600);
    });

    it('lists every tool as read-only', function () {
        $tools = mcp('tools/list', [], $this->plain)->assertOk()->json('result.tools');

        expect($tools)->toHaveCount(count(AdminMcpServer::TOOLS));
        foreach ($tools as $tool) {
            expect($tool['annotations']['readOnlyHint'])->toBeTrue()
                ->and($tool['annotations']['destructiveHint'])->toBeFalse()
                ->and($tool['inputSchema']['type'])->toBe('object');
        }
        expect(collect($tools)->pluck('name')->all())->toContain('system_health', 'list_errors', 'get_pet', 'read_log', 'ai_media');
    });

    it('returns JSON-RPC errors for unknown methods and tools, a tool error for bad arguments', function () {
        mcp('resources/list', [], $this->plain)->assertJsonPath('error.code', -32601);
        mcp('tools/call', ['name' => 'drop_database'], $this->plain)->assertJsonPath('error.code', -32602);

        $result = mcpTool('get_pet', ['id' => 'abc']);
        expect($result['isError'])->toBeTrue();
    });

    it('rejects a batch and an unparsable body', function () {
        $this->withHeaders(['Authorization' => 'Bearer '.$this->plain])
            ->postJson('/mcp', [['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']])
            ->assertJsonPath('error.code', -32600);

        $this->call('POST', '/mcp', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer '.$this->plain, 'CONTENT_TYPE' => 'application/json'], '{nope')
            ->assertJsonPath('error.code', -32700);
    });

    it('does not offer GET / DELETE', function () {
        $this->withHeaders(['Authorization' => 'Bearer '.$this->plain])->get('/mcp')->assertStatus(405);
        $this->withHeaders(['Authorization' => 'Bearer '.$this->plain])->delete('/mcp')->assertStatus(405);
    });

    it('writes every call with tool and arguments to the audit log', function () {
        mcpData('list_errors', ['limit' => 5]);

        $call = AdminMcpCall::query()->where('method', 'tools/call')->sole();
        expect($call->tool)->toBe('list_errors')
            ->and($call->arguments)->toBe(['limit' => 5])
            ->and($call->outcome)->toBe('ok')
            ->and($call->user_id)->toBe($this->admin->id)
            ->and($call->admin_mcp_token_id)->toBe($this->token->id);
    });
});

describe('tools', function () {
    it('system_health returns the status numbers', function () {
        $data = mcpData('system_health');

        expect($data)->toHaveKeys(['errors', 'failed_jobs', 'queue_backlog', 'scheduler', 'ai_media', 'disk', 'ai_budget']);
    });

    it('lists and shows server errors', function () {
        $error = SystemError::query()->create([
            'fingerprint' => str_repeat('a', 64), 'level' => 'error', 'exception_class' => 'RuntimeException',
            'message' => 'Boom in {s}', 'file' => 'app/X.php', 'line' => 12, 'trace' => ['#0 app/X.php:12'],
            'source' => 'http', 'context' => ['route' => 'x'], 'occurrences' => 3,
            'first_seen_at' => now()->subHour(), 'last_seen_at' => now(),
        ]);

        $list = mcpData('list_errors');
        expect($list['total_matching'])->toBe(1)->and($list['errors'][0]['id'])->toBe($error->id);

        $one = mcpData('get_error', ['id' => $error->id]);
        expect($one['trace'])->toBe(['#0 app/X.php:12'])->and($one['context'])->toBe(['route' => 'x']);

        expect(mcpTool('get_error', ['id' => 999999])['isError'])->toBeTrue();
    });

    it('lists failed jobs without the payload and redacts the exception', function () {
        DB::table('failed_jobs')->insert([
            'uuid' => 'u-1', 'connection' => 'redis', 'queue' => 'media',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\GeneratePetMedia', 'attempts' => 3, 'data' => ['command' => 'SECRET-COMMAND']]),
            'exception' => "RuntimeException: fal said 'mama@example.com' no\n#0 /app/Jobs/X.php(10): run() mama@example.com",
            'failed_at' => now(),
        ]);

        $list = mcpData('list_failed_jobs');
        expect($list['jobs'][0]['job'])->toBe('App\\Jobs\\GeneratePetMedia');

        $job = mcpData('get_failed_job', ['uuid' => 'u-1']);
        $text = json_encode($job);
        expect($text)->not->toContain('SECRET-COMMAND')->not->toContain('mama@example.com')
            ->and($job['attempts'])->toBe(3);
    });

    it('never returns the bindings of a failed SQL statement (child nickname / birth year)', function () {
        $sqlLine = 'Illuminate\\Database\\QueryException: SQLSTATE[22001]: String data too long (Connection: pgsql, SQL: insert into "users" ("name", "birth_year", "role") values (Maja Novak, 2016, child)) in /var/www/html/vendor/Connection.php:838';
        DB::table('failed_jobs')->insert([
            'uuid' => 'u-sql', 'connection' => 'redis', 'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\X']),
            'exception' => $sqlLine."\n#0 /app/X.php(1): run()\nNext ".$sqlLine."\nDETAIL:  Key (name)=(Maja Novak) already exists.",
            'failed_at' => now(),
        ]);
        $path = sys_get_temp_dir().'/admin-mcp-sql-'.uniqid().'.log';
        file_put_contents($path, '[2026-12-08 10:00:00] production.ERROR: '.$sqlLine.' {"exception":"[object] ('.$sqlLine.')"}'."\nDETAIL:  Key (name)=(Maja Novak)\n");
        config(['admin_mcp.log_path' => $path]);

        foreach ([mcpData('list_failed_jobs'), mcpData('get_failed_job', ['uuid' => 'u-sql']), mcpData('read_log')] as $data) {
            expect(json_encode($data, JSON_UNESCAPED_UNICODE))->not->toContain('Maja')->not->toContain('2016');
        }
        @unlink($path);
    });

    it('shows a family without the child\'s name or e-mail', function () {
        [$family, $parent, $child, $pet] = mcpFamily();

        $list = mcpData('list_families');
        expect(collect($list['families'])->pluck('id'))->toContain($family->id);

        $data = mcpData('get_family', ['id' => $family->id]);
        $text = json_encode($data);
        expect($text)->toContain('Bafo')
            ->not->toContain('Lina')->not->toContain('lina-child@example.com')
            ->not->toContain('mama@example.com')->not->toContain('Mama');
    });

    it('finds a parent by e-mail, never a child', function () {
        [, $parent, $child] = mcpFamily();

        $data = mcpData('find_user', ['email' => 'mama@example.com']);
        expect($data['id'])->toBe($parent->id)->and($data)->not->toHaveKey('email')->not->toHaveKey('name');

        // The audit log keeps only the domain of a looked-up e-mail.
        expect(AdminMcpCall::query()->where('tool', 'find_user')->first()->arguments)->toBe(['email' => '…@example.com']);

        expect(mcpTool('find_user', ['email' => 'lina-child@example.com'])['isError'])->toBeTrue();

        $byId = mcpData('find_user', ['id' => $child->id]);
        expect($byId)->not->toHaveKey('name')->not->toHaveKey('email');
    });

    it('lists and shows pets with activity and media', function () {
        [, , $child, $pet] = mcpFamily();
        DB::table('activities_log')->insert(['pet_id' => $pet->id, 'actor_user_id' => $child->id, 'activity_type' => 'fed_pet', 'created_at' => now()]);

        $list = mcpData('list_pets', ['family_id' => $pet->family_id]);
        expect($list['pets'][0]['id'])->toBe($pet->id);

        $data = mcpData('get_pet', ['id' => $pet->id]);
        expect($data['hunger_level'])->not->toBeNull()
            ->and($data['recent_activity'][0]['type'])->toBe('fed_pet')
            ->and($data['recent_activity'][0]['actor_role'])->toBe('child');
    });

    it('summarises AI media and spend', function () {
        $data = mcpData('ai_media');

        expect($data)->toHaveKeys(['pet_media', 'item_media', 'ai_spend_estimated_usd']);
    });

    it('returns platform and investor numbers', function () {
        mcpFamily();

        $data = mcpData('platform_stats', ['breakdowns' => true]);
        expect($data['all']['families'])->toBeGreaterThanOrEqual(1)
            ->and($data['investor'])->toHaveKey('families')
            ->and($data)->toHaveKeys(['countries', 'breeds']);
    });

    it('tails the log with filters and redacts e-mails', function () {
        $path = sys_get_temp_dir().'/admin-mcp-test-'.uniqid().'.log';
        file_put_contents($path, implode("\n", [
            '[2026-12-08 10:00:00] production.INFO: hello',
            '[2026-12-08 10:01:00] production.ERROR: Mail to mama@example.com failed',
            '#0 /app/Foo.php(1): bar()',
            '[2026-12-08 10:02:00] production.WARNING: slow',
        ])."\n");
        config(['admin_mcp.log_path' => $path]);

        $data = mcpData('read_log', ['level' => 'error']);
        expect($data['entries'])->toHaveCount(1)
            ->and($data['entries'][0])->toContain('[email]')->toContain('#0 /app/Foo.php')->not->toContain('mama@example.com');

        expect(mcpData('read_log', ['entries' => 2])['entries'])->toHaveCount(2);
        @unlink($path);
    });
});

describe('admin page and commands', function () {
    it('lets a superadmin create a token (shown once) and revoke it', function () {
        $this->actingAs($this->admin);

        $this->admin->forceFill(['password' => 'correct-horse-1A'])->save();

        Livewire::test(McpAccess::class)
            ->callAction('createToken', ['current_password' => 'wrong', 'name' => 'Nope', 'days' => 30])
            ->assertHasActionErrors(['current_password']);
        expect(AdminMcpToken::query()->where('name', 'Nope')->exists())->toBeFalse();

        $page = Livewire::test(McpAccess::class)
            ->callAction('createToken', ['current_password' => 'correct-horse-1A', 'name' => 'Laptop', 'days' => 30]);
        $plain = $page->get('newToken');
        expect($plain)->toStartWith('ppmcp_');

        $token = AdminMcpToken::query()->where('name', 'Laptop')->sole();
        expect($token->expires_at->toDateString())->toBe('2027-01-07');

        $page->callTableAction('revoke', $token);
        expect($token->fresh()->revoked_at)->not->toBeNull();
    });

    it('is closed to a parent', function () {
        $this->actingAs(User::factory()->parent()->create());

        $this->get('/admin/mcp-access')->assertForbidden();
    });

    it('creates and revokes tokens from the console and prunes old rows', function () {
        $this->artisan('admin:mcp-token', ['email' => 'boss@example.com', '--name' => 'CLI', '--days' => 7])->assertSuccessful();
        expect(AdminMcpToken::query()->where('name', 'CLI')->exists())->toBeTrue();

        $this->artisan('admin:mcp-token', ['email' => 'boss@example.com', '--revoke-all' => true])->assertSuccessful();
        expect(AdminMcpToken::query()->active()->count())->toBe(0);

        AdminMcpCall::query()->create(['method' => 'ping', 'outcome' => 'ok', 'created_at' => now()->subDays(91)]);
        $this->artisan('admin-mcp:prune')->assertSuccessful();
        expect(AdminMcpCall::query()->where('created_at', '<', now()->subDays(90))->count())->toBe(0);
    });
});
