<?php

namespace App\Services\AdminMcp\Tools;

/** GA4 realtime of petprep.si: who is on the website in the last 30 minutes. */
class WebAnalyticsRealtimeTool extends WebAnalyticsTool
{
    /** Google offers no source / campaign and no page path in realtime. */
    public const DIMENSIONS = ['country', 'countryId', 'deviceCategory', 'eventName', 'unifiedScreenName', 'minutesAgo'];

    public const METRICS = ['activeUsers', 'screenPageViews', 'eventCount', 'keyEvents'];

    public function name(): string
    {
        return 'web_analytics_realtime';
    }

    public function title(): string
    {
        return 'Website right now (Google Analytics)';
    }

    public function description(): string
    {
        return 'Google Analytics 4 of petprep.si, last 30 minutes: active users, page views and events by country, device, page title (unifiedScreenName) or event. Source and campaign are not available in realtime; use web_analytics_report for them.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'dimensions' => self::listProp('Split by', self::DIMENSIONS, ['country'], 4),
            'metrics' => self::listProp('Numbers; rows are sorted by the first one', self::METRICS, ['activeUsers'], 4),
            ...self::commonFilterProps(),
            'limit' => self::intProp('Rows', 50, 1, 250),
        ]);
    }

    public function rules(): array
    {
        return [
            ...self::listRules('dimensions', self::DIMENSIONS, 4),
            ...self::listRules('metrics', self::METRICS, 4),
            ...self::commonFilterRules(),
            'limit' => ['sometimes', 'integer', 'min:1', 'max:250'],
        ];
    }

    public function handle(array $args): array
    {
        $metrics = $args['metrics'] ?? ['activeUsers'];
        $body = self::body($args['dimensions'] ?? ['country'], $metrics, self::commonFilters($args), self::int($args, 'limit', 50));
        $body['orderBys'] = [['metric' => ['metricName' => $metrics[0]], 'desc' => true]];

        $report = self::fetch(fn () => $this->analytics->runRealtimeReport($body));

        return [
            'window' => 'last 30 minutes',
            'rows' => self::rows($report),
            'rows_total' => (int) ($report['rowCount'] ?? 0),
            'note' => self::CONSENT_NOTE,
        ];
    }
}
