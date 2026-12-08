<?php

namespace App\Services\AdminMcp\Tools;

use App\Services\AppErrors\AppErrorReportService;
use App\Services\Media\AiBudgetMonitor;
use App\Services\Media\AiBudgetStatus;
use App\Services\Media\MediaStorage;
use App\Services\SystemHealth\SystemHealthService;
use Throwable;

/** The numbers of /admin/system-health plus the AI budget, in one call. */
class SystemHealthTool extends BaseTool
{
    public function __construct(private readonly SystemHealthService $health) {}

    public function name(): string
    {
        return 'system_health';
    }

    public function title(): string
    {
        return 'System health';
    }

    public function description(): string
    {
        return 'Overall production status, the same numbers as /admin/system-health: open server errors (24 h / 7 days), failed queue jobs, queue backlog, scheduler heartbeat (game loop), stuck routine ledgers, failed / needs-review / unchecked AI media, mobile app errors (24 h), disk usage, media storage, AI budget (day / month, production and AI Lab) and the last fal.ai balance. Start here.';
    }

    public function handle(array $args): array
    {
        $beat = $this->health->lastHeartbeat();
        $stuck = $this->health->stuckLedgerPetIds();

        return [
            'errors' => [
                'open_24h' => $this->health->openErrorCount(24),
                'open_7d' => $this->health->openErrorCount(24 * 7),
            ],
            'failed_jobs' => [
                'total' => $this->health->failedJobCount(),
                'last_24h' => $this->health->failedJobCount(24),
            ],
            'queue_backlog' => $this->health->queueBacklog(),
            'scheduler' => [
                'last_heartbeat' => self::iso($beat),
                'stale' => $this->health->heartbeatIsStale(),
            ],
            'stuck_routine_ledgers' => ['count' => $stuck->count(), 'pet_ids' => $stuck->take(20)->values()->all()],
            'ai_media' => [
                'failed_pet_media_24h' => $this->health->failedMediaCount(24),
                'needs_review' => $this->health->needsReviewMediaCount(),
                'unchecked_24h' => $this->health->uncheckedMediaCount(24),
            ],
            'app_errors_24h' => app(AppErrorReportService::class)->windowSummary(24),
            'disk' => $this->health->diskUsage(),
            'media_storage' => $this->safe(fn () => app(MediaStorage::class)->status()),
            'ai_budget' => $this->safe(fn () => array_map(fn (AiBudgetStatus $s): array => [
                'budget' => $s->budget,
                'period' => $s->period,
                'period_key' => $s->periodKey,
                'spent_usd' => round($s->spentUsd, 2),
                'cap_usd' => round($s->capUsd, 2),
                'percent' => $s->percent(),
                'level' => $s->level(),
            ], app(AiBudgetMonitor::class)->statuses())),
            'fal_balance' => $this->safe(fn () => app(AiBudgetMonitor::class)->falBalance()),
            'admin_url' => url('/admin/system-health'),
        ];
    }

    private function safe(callable $read): mixed
    {
        try {
            return $read();
        } catch (Throwable $e) {
            return ['unavailable' => class_basename($e)];
        }
    }
}
