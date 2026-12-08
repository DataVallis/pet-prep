<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\SystemError;
use Illuminate\Support\Carbon;

/** Server errors recorded by ErrorRecorder (/admin/system-health table). */
class ListErrorsTool extends BaseTool
{
    public function name(): string
    {
        return 'list_errors';
    }

    public function title(): string
    {
        return 'List server errors';
    }

    public function description(): string
    {
        return 'Distinct production server errors (exceptions from HTTP requests, commands and queue jobs), grouped by fingerprint, newest first. Messages are already scrubbed of personal data. Use get_error for the stack trace and context.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'status' => ['type' => 'string', 'enum' => ['open', 'resolved', 'all'], 'default' => 'open', 'description' => 'open = not resolved in /admin'],
            'hours' => self::intProp('Only errors last seen in this many hours', 168, 1, 2160),
            'source' => ['type' => 'string', 'description' => 'Optional filter on the source (e.g. http, job, command, log)'],
            'search' => ['type' => 'string', 'description' => 'Optional text in the message or exception class'],
            'limit' => self::intProp('Maximum rows', 25, 1, 100),
        ]);
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'in:open,resolved,all'],
            'hours' => ['sometimes', 'integer', 'min:1', 'max:2160'],
            'source' => ['sometimes', 'string', 'max:40'],
            'search' => ['sometimes', 'string', 'max:200'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function handle(array $args): array
    {
        $status = $args['status'] ?? 'open';
        $query = SystemError::query()
            ->where('last_seen_at', '>=', Carbon::now()->subHours(self::int($args, 'hours', 168)))
            ->orderByDesc('last_seen_at');

        if ($status === 'open') {
            $query->whereNull('resolved_at');
        } elseif ($status === 'resolved') {
            $query->whereNotNull('resolved_at');
        }
        if (isset($args['source'])) {
            $query->where('source', $args['source']);
        }
        if (isset($args['search'])) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $args['search']).'%';
            $query->where(fn ($q) => $q->where('message', 'ilike', $like)->orWhere('exception_class', 'ilike', $like));
        }

        $total = (clone $query)->count();
        $rows = $query->limit(self::int($args, 'limit', 25))->get();

        return [
            'total_matching' => $total,
            'errors' => $rows->map(fn (SystemError $e): array => [
                'id' => $e->id,
                'level' => $e->level,
                'exception_class' => $e->exception_class,
                'message' => self::cut($e->message, 400),
                'where' => $e->file === null ? null : $e->file.':'.$e->line,
                'source' => $e->source,
                'occurrences' => $e->occurrences,
                'first_seen_at' => self::iso($e->first_seen_at),
                'last_seen_at' => self::iso($e->last_seen_at),
                'resolved_at' => self::iso($e->resolved_at),
            ])->all(),
        ];
    }
}
