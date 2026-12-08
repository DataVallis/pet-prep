<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\FailedJob;
use App\Services\SystemHealth\ErrorText;
use Illuminate\Support\Carbon;

/** Failed queue jobs (failed_jobs). The payload is never returned. */
class ListFailedJobsTool extends BaseTool
{
    public function name(): string
    {
        return 'list_failed_jobs';
    }

    public function title(): string
    {
        return 'List failed queue jobs';
    }

    public function description(): string
    {
        return 'Failed queue jobs, newest first: uuid, job class, queue, scrubbed first line of the exception and when it failed. Use get_failed_job for the full exception. Retrying stays in /admin/system-health.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'hours' => self::intProp('Only jobs that failed in this many hours (0 = all)', 0, 0, 8760),
            'job' => ['type' => 'string', 'description' => 'Optional part of the job class name'],
            'limit' => self::intProp('Maximum rows', 25, 1, 100),
        ]);
    }

    public function rules(): array
    {
        return [
            'hours' => ['sometimes', 'integer', 'min:0', 'max:8760'],
            'job' => ['sometimes', 'string', 'max:120'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function handle(array $args): array
    {
        $query = FailedJob::query()->orderByDesc('failed_at');
        $hours = self::int($args, 'hours', 0);
        if ($hours > 0) {
            $query->where('failed_at', '>=', Carbon::now()->subHours($hours));
        }
        if (isset($args['job'])) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $args['job']).'%';
            $query->whereRaw("payload::jsonb->>'displayName' ilike ?", [$like]);
        }

        $total = (clone $query)->count();

        return [
            'total_matching' => $total,
            'jobs' => $query->limit(self::int($args, 'limit', 25))->get()->map(fn (FailedJob $job): array => [
                'uuid' => $job->uuid,
                'job' => $job->displayName(),
                'queue' => $job->queue,
                'connection' => $job->connection,
                'exception' => ErrorText::scrub(self::redact($job->exceptionHeadline()), 300),
                'failed_at' => self::iso($job->failed_at),
            ])->all(),
        ];
    }
}
