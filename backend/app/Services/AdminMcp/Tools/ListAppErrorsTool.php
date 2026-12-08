<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\AppErrorFingerprint;
use App\Models\AppErrorReport;
use App\Services\AppErrors\AppErrorReportService;
use Illuminate\Support\Facades\DB;

/** Mobile app crash / render-error reports (M5-05), grouped by fingerprint. */
class ListAppErrorsTool extends BaseTool
{
    public function name(): string
    {
        return 'list_app_errors';
    }

    public function title(): string
    {
        return 'List mobile app errors';
    }

    public function description(): string
    {
        return 'Crash and render-error reports sent by the PetPrep mobile app, grouped by fingerprint and ordered by occurrences in the window: error name, message, first stack frame, per app version / platform how often and by which role (parent / child / anonymous), and one scrubbed sample.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'hours' => self::intProp('Window in hours', 24, 1, 720),
            'limit' => self::intProp('Maximum fingerprints', 20, 1, 100),
        ]);
    }

    public function rules(): array
    {
        return [
            'hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function handle(array $args): array
    {
        $from = AppErrorReportService::windowStart(self::int($args, 'hours', 24));
        $sum = DB::table('app_error_hours')
            ->selectRaw('SUM(app_error_hours.occurrences)')
            ->whereColumn('app_error_hours.fingerprint', 'app_error_fingerprints.fingerprint')
            ->where('app_error_hours.hour', '>=', $from);

        $rows = AppErrorFingerprint::query()
            ->with('reports')
            ->select('app_error_fingerprints.*')
            ->selectSub($sum, 'window_count')
            ->whereExists(fn ($q) => $q->from('app_error_hours')
                ->whereColumn('app_error_hours.fingerprint', 'app_error_fingerprints.fingerprint')
                ->where('app_error_hours.hour', '>=', $from))
            ->orderByDesc('window_count')
            ->orderByDesc('last_seen_at')
            ->limit(self::int($args, 'limit', 20))
            ->get();

        return [
            'window_from' => self::iso($from),
            'fingerprints' => $rows->map(fn (AppErrorFingerprint $f): array => [
                'fingerprint' => $f->fingerprint,
                'scope' => $f->scope,
                'error_name' => $f->error_name,
                'message' => self::cut(self::redact($f->message), 400),
                'first_frame' => $f->first_frame,
                'in_window' => (int) $f->window_count,
                'total' => $f->occurrences,
                'first_seen_at' => self::iso($f->first_seen_at),
                'last_seen_at' => self::iso($f->last_seen_at),
                'by_version' => $f->reports->map(fn (AppErrorReport $r): array => [
                    'app_version' => $r->app_version,
                    'platform' => $r->platform,
                    'occurrences' => $r->occurrences,
                    'parent' => $r->parent_count,
                    'child' => $r->child_count,
                    'anonymous' => $r->anonymous_count,
                    'last_seen_at' => self::iso($r->last_seen_at),
                ])->values()->all(),
                'sample' => $f->reports->sortByDesc('last_seen_at')->first()?->sample,
            ])->all(),
        ];
    }
}
