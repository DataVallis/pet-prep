<?php

use App\Models\AdminMcpToken;
use App\Models\User;
use App\Services\Analytics\GoogleAnalyticsClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| Admin MCP: Google Analytics of petprep.si (M5-13, David 2026-12-26). Google is
| always faked; the key pair is made here.
*/

beforeEach(function () {
    Http::preventStrayRequests();
    $admin = User::factory()->create(['role' => 'parent', 'is_superadmin' => true]);
    $this->bearer = AdminMcpToken::issue($admin, 'Claude', 90)['plain'];

    $pair = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($pair, $private);
    $this->publicKey = openssl_pkey_get_details($pair)['key'];
    config([
        'services.google_analytics.property_id' => '123456',
        'services.google_analytics.credentials' => base64_encode((string) json_encode([
            'client_email' => 'reader@example.iam.gserviceaccount.com',
            'private_key' => $private,
        ])),
    ]);
});

/** @param  array<string, mixed>  $args */
function webAnalytics(string $tool, array $args = []): array
{
    return test()->withHeaders(['Authorization' => 'Bearer '.test()->bearer])->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
        'params' => ['name' => $tool, 'arguments' => (object) $args],
    ])->assertOk()->json('result');
}

/** @param  array<string, mixed>  $report */
function fakeGoogle(array $report, int $status = 200): void
{
    Http::fake([
        GoogleAnalyticsClient::TOKEN_URL => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3599]),
        'analyticsdata.googleapis.com/*' => Http::response($report, $status),
    ]);
}

it('returns visits by country and campaign with a total', function () {
    fakeGoogle([
        'dimensionHeaders' => [['name' => 'country'], ['name' => 'sessionCampaignName']],
        'metricHeaders' => [['name' => 'sessions'], ['name' => 'engagementRate']],
        'rows' => [['dimensionValues' => [['value' => 'Ireland'], ['value' => 'launch']], 'metricValues' => [['value' => '12'], ['value' => '0.41666666']]]],
        'totals' => [['dimensionValues' => [['value' => 'RESERVED_TOTAL'], ['value' => 'RESERVED_TOTAL']], 'metricValues' => [['value' => '12'], ['value' => '0.41666666']]]],
        'rowCount' => 1,
        'metadata' => ['timeZone' => 'Europe/Ljubljana'],
    ]);

    $result = webAnalytics('web_analytics_report', [
        'start' => '2026-12-25', 'dimensions' => ['country', 'sessionCampaignName'], 'metrics' => ['sessions', 'engagementRate'],
        'countries' => ['gb', 'IE'], 'events' => ['store_click'], 'source_contains' => 'facebook',
    ]);

    expect($result['isError'])->toBeFalse();
    $data = json_decode($result['content'][0]['text'], true);
    expect($data['rows'])->toBe([['country' => 'Ireland', 'sessionCampaignName' => 'launch', 'sessions' => 12, 'engagementRate' => 0.4167]])
        ->and($data['total'])->toBe(['sessions' => 12, 'engagementRate' => 0.4167])
        ->and($data['time_zone'])->toBe('Europe/Ljubljana');

    Http::assertSent(fn (Request $r) => $r->url() === 'https://analyticsdata.googleapis.com/v1beta/properties/123456:runReport'
        && $r->hasHeader('Authorization', 'Bearer ya29.test')
        && $r['dateRanges'] === [['startDate' => '2026-12-25', 'endDate' => 'today']]
        && $r['dimensionFilter']['andGroup']['expressions'][0]['filter'] === ['fieldName' => 'countryId', 'inListFilter' => ['values' => ['GB', 'IE']]]
        && $r['dimensionFilter']['andGroup']['expressions'][1]['filter']['inListFilter']['values'] === ['store_click']
        && $r['dimensionFilter']['andGroup']['expressions'][2]['filter']['fieldName'] === 'sessionSource');
});

it('signs in with the read-only scope and reuses the token', function () {
    fakeGoogle(['rowCount' => 0]);

    webAnalytics('web_analytics_report');
    webAnalytics('web_analytics_realtime');

    $signIns = Http::recorded(fn (Request $r) => $r->url() === GoogleAnalyticsClient::TOKEN_URL);
    expect($signIns)->toHaveCount(1);

    [$header, $claims, $signature] = explode('.', $signIns->first()[0]['assertion']);
    $decode = fn (string $part) => base64_decode(strtr($part, '-_', '+/'));
    expect(json_decode($decode($claims), true))->toMatchArray([
        'iss' => 'reader@example.iam.gserviceaccount.com',
        'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
        'aud' => 'https://oauth2.googleapis.com/token',
    ])->and(openssl_verify("{$header}.{$claims}", $decode($signature), $this->publicKey, OPENSSL_ALGO_SHA256))->toBe(1);
});

it('reads the last 30 minutes', function () {
    fakeGoogle([
        'dimensionHeaders' => [['name' => 'country']],
        'metricHeaders' => [['name' => 'activeUsers']],
        'rows' => [['dimensionValues' => [['value' => 'Slovenia']], 'metricValues' => [['value' => '3']]]],
        'rowCount' => 1,
    ]);

    $data = json_decode(webAnalytics('web_analytics_realtime')['content'][0]['text'], true);

    expect($data['rows'])->toBe([['country' => 'Slovenia', 'activeUsers' => 3]]);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), ':runRealtimeReport') && ! isset($r['dateRanges']));
});

it('says what is missing when the server has no key, without calling Google', function (?string $credentials) {
    Http::fake();
    config(['services.google_analytics.credentials' => $credentials]);

    $result = webAnalytics('web_analytics_report');

    expect($result['isError'])->toBeTrue()
        ->and($result['content'][0]['text'])->toContain('not configured');
    Http::assertNothingSent();
})->with([null, 'not-base64!', base64_encode('{}')]);

it('passes on why Google refused and never the key', function () {
    fakeGoogle(['error' => ['code' => 403, 'message' => 'User does not have sufficient permissions for this property.']], 403);

    $result = webAnalytics('web_analytics_report');

    expect($result['isError'])->toBeTrue()
        ->and($result['content'][0]['text'])->toContain('403', 'sufficient permissions')
        ->not->toContain('PRIVATE KEY')->not->toContain('ya29');
});

it('refuses fields outside the list and wrong days', function (array $args) {
    Http::fake();

    expect(webAnalytics('web_analytics_report', $args)['isError'])->toBeTrue();
    Http::assertNothingSent();
})->with([
    'full url' => [['dimensions' => ['pageLocation']]],
    'city' => [['dimensions' => ['city']]],
    'unknown metric' => [['metrics' => ['purchaseRevenue']]],
    'bad day' => [['start' => 'last week']],
    'bad country' => [['countries' => ['Ireland']]],
]);
