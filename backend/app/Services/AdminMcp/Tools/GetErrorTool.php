<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\SystemError;
use App\Services\AdminMcp\ToolFailure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** One server error in full (trace, context, hourly occurrences). */
class GetErrorTool extends BaseTool
{
    public function name(): string
    {
        return 'get_error';
    }

    public function title(): string
    {
        return 'Get server error';
    }

    public function description(): string
    {
        return 'One server error by id (from list_errors or system_health): full message, file and line, stack trace, recorded context (route, job, user id + role at most) and occurrences per hour for the last 48 hours.';
    }

    public function inputSchema(): array
    {
        return self::schema(['id' => ['type' => 'integer', 'description' => 'Error id']], ['id']);
    }

    public function rules(): array
    {
        return ['id' => ['required', 'integer', 'min:1']];
    }

    public function handle(array $args): array
    {
        $error = SystemError::query()->find((int) $args['id']);
        if ($error === null) {
            throw new ToolFailure("Error {$args['id']} not found (it may have been pruned).");
        }

        $hours = DB::table('system_error_hours')
            ->where('system_error_id', $error->id)
            ->where('hour', '>=', Carbon::now()->utc()->subHours(48)->startOfHour())
            ->orderBy('hour')
            ->get(['hour', 'occurrences'])
            ->map(fn ($row): array => ['hour' => self::iso($row->hour), 'occurrences' => (int) $row->occurrences])
            ->all();

        return [
            'id' => $error->id,
            'fingerprint' => $error->fingerprint,
            'level' => $error->level,
            'exception_class' => $error->exception_class,
            'message' => $error->message,
            'file' => $error->file,
            'line' => $error->line,
            'source' => $error->source,
            'occurrences' => $error->occurrences,
            'first_seen_at' => self::iso($error->first_seen_at),
            'last_seen_at' => self::iso($error->last_seen_at),
            'resolved_at' => self::iso($error->resolved_at),
            'trace' => array_slice($error->trace ?? [], 0, 60),
            'context' => $error->context,
            'occurrences_per_hour_48h' => $hours,
            'admin_url' => url('/admin/system-health'),
        ];
    }
}
