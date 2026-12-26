<?php

namespace App\Services\AdminMcp\Tools;

/** GA4 report of petprep.si: visits by country, source / campaign, page or event. */
class WebAnalyticsReportTool extends WebAnalyticsTool
{
    /** Aggregates only. No city, no full URL (its query string could hold anything). */
    public const DIMENSIONS = [
        'date', 'dateHour', 'country', 'countryId', 'language', 'deviceCategory', 'operatingSystem', 'newVsReturning',
        'sessionDefaultChannelGroup', 'sessionSource', 'sessionMedium', 'sessionCampaignName', 'sessionManualAdContent',
        'landingPage', 'pagePath', 'eventName', 'linkDomain',
        'customEvent:store', 'customEvent:section', 'customEvent:item_id', 'customEvent:placement',
    ];

    public const METRICS = [
        'activeUsers', 'totalUsers', 'newUsers', 'sessions', 'engagedSessions', 'engagementRate', 'bounceRate',
        'averageSessionDuration', 'screenPageViews', 'eventCount', 'keyEvents',
    ];

    private const DAY = '/^(\d{4}-\d{2}-\d{2}|today|yesterday|\d{1,3}daysAgo)$/';

    public function name(): string
    {
        return 'web_analytics_report';
    }

    public function title(): string
    {
        return 'Website visits (Google Analytics)';
    }

    public function description(): string
    {
        return 'Google Analytics 4 of petprep.si for a period: visits by country, source / campaign (utm), page or event. Examples: ad traffic = dimensions [country, sessionSource, sessionCampaignName]; clicks to the app stores = dimensions [country], metrics [eventCount], events [store_click]; shop = events [begin_checkout]. The customEvent:* dimensions work only once they are registered as custom dimensions in Google Analytics. Today and yesterday can still be incomplete (Google needs up to 48 hours); for right now use web_analytics_realtime. Days are in the time zone of the property (`time_zone`).';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'start' => ['type' => 'string', 'default' => '7daysAgo', 'description' => 'First day: YYYY-MM-DD, today, yesterday or NdaysAgo'],
            'end' => ['type' => 'string', 'default' => 'today', 'description' => 'Last day, same format'],
            'dimensions' => self::listProp('Split by', self::DIMENSIONS, ['country'], 6),
            'metrics' => self::listProp('Numbers; rows are sorted by the first one (by time when split by date)', self::METRICS, ['sessions', 'activeUsers', 'engagedSessions'], 8),
            ...self::commonFilterProps(),
            'source_contains' => ['type' => 'string', 'description' => 'Only sessions whose source contains this text, e.g. facebook'],
            'campaign_contains' => ['type' => 'string', 'description' => 'Only sessions whose campaign name contains this text'],
            'page_contains' => ['type' => 'string', 'description' => 'Only pages whose path contains this text, e.g. /en/'],
            'limit' => self::intProp('Rows', 50, 1, 250),
        ]);
    }

    public function rules(): array
    {
        return [
            'start' => ['sometimes', 'string', 'regex:'.self::DAY],
            'end' => ['sometimes', 'string', 'regex:'.self::DAY],
            ...self::listRules('dimensions', self::DIMENSIONS, 6),
            ...self::listRules('metrics', self::METRICS, 8),
            ...self::commonFilterRules(),
            'source_contains' => ['sometimes', 'string', 'max:100'],
            'campaign_contains' => ['sometimes', 'string', 'max:100'],
            'page_contains' => ['sometimes', 'string', 'max:200'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:250'],
        ];
    }

    public function handle(array $args): array
    {
        $dimensions = $args['dimensions'] ?? ['country'];
        $metrics = $args['metrics'] ?? ['sessions', 'activeUsers', 'engagedSessions'];
        $period = ['startDate' => $args['start'] ?? '7daysAgo', 'endDate' => $args['end'] ?? 'today'];

        $filters = self::commonFilters($args);
        foreach (['source_contains' => 'sessionSource', 'campaign_contains' => 'sessionCampaignName', 'page_contains' => 'pagePath'] as $key => $field) {
            if (isset($args[$key])) {
                $filters[] = ['filter' => ['fieldName' => $field, 'stringFilter' => ['matchType' => 'CONTAINS', 'value' => $args[$key]]]];
            }
        }

        $time = array_values(array_intersect(['date', 'dateHour'], $dimensions))[0] ?? null;
        $body = self::body($dimensions, $metrics, $filters, self::int($args, 'limit', 50));
        $body['dateRanges'] = [$period];
        $body['metricAggregations'] = ['TOTAL'];
        $body['orderBys'] = [$time !== null
            ? ['dimension' => ['dimensionName' => $time]]
            : ['metric' => ['metricName' => $metrics[0]], 'desc' => true]];

        $report = self::fetch(fn () => $this->analytics->runReport($body));
        $total = self::rows(['metricHeaders' => $report['metricHeaders'] ?? [], 'rows' => $report['totals'] ?? []]);

        return [
            'period' => $period,
            'time_zone' => $report['metadata']['timeZone'] ?? null,
            'rows' => self::rows($report),
            'rows_total' => (int) ($report['rowCount'] ?? 0),
            'total' => $total[0] ?? null,
            'small_numbers_hidden_by_google' => (bool) ($report['metadata']['subjectToThresholding'] ?? false),
            'note' => self::CONSENT_NOTE,
        ];
    }
}
