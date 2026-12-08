<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\FailedJob;
use App\Services\AdminMcp\ToolFailure;
use App\Services\SystemHealth\ErrorText;

/** One failed job: the exception with its stack trace (redacted), never the payload. */
class GetFailedJobTool extends BaseTool
{
    public function name(): string
    {
        return 'get_failed_job';
    }

    public function title(): string
    {
        return 'Get failed queue job';
    }

    public function description(): string
    {
        return 'One failed queue job by uuid: job class, queue, attempts / max tries / timeout from the payload metadata, and the stored exception with its stack trace (first line scrubbed, e-mails and tokens redacted). The serialized job data is never returned.';
    }

    public function inputSchema(): array
    {
        return self::schema(['uuid' => ['type' => 'string', 'description' => 'Failed job uuid']], ['uuid']);
    }

    public function rules(): array
    {
        return ['uuid' => ['required', 'string', 'max:64']];
    }

    public function handle(array $args): array
    {
        $job = FailedJob::query()->where('uuid', $args['uuid'])->first();
        if ($job === null) {
            throw new ToolFailure("Failed job {$args['uuid']} not found (retried or forgotten?).");
        }

        $payload = json_decode($job->payload, true);
        $payload = is_array($payload) ? $payload : [];
        $lines = preg_split('/\R/', $job->exception) ?: [];
        $first = ErrorText::scrub(self::redact((string) array_shift($lines)), 600);
        $rest = self::redact(implode("\n", array_slice($lines, 0, 80)));

        return [
            'uuid' => $job->uuid,
            'job' => $job->displayName(),
            'queue' => $job->queue,
            'connection' => $job->connection,
            'failed_at' => self::iso($job->failed_at),
            'attempts' => $payload['attempts'] ?? null,
            'max_tries' => $payload['maxTries'] ?? null,
            'max_exceptions' => $payload['maxExceptions'] ?? null,
            'timeout' => $payload['timeout'] ?? null,
            'exception' => $first,
            'trace' => self::cut($rest, 12000),
            'admin_url' => url('/admin/system-health'),
        ];
    }
}
