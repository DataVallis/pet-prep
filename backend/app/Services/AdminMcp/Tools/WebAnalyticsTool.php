<?php

namespace App\Services\AdminMcp\Tools;

use App\Services\AdminMcp\ToolFailure;
use App\Services\Analytics\GoogleAnalyticsClient;
use App\Services\Analytics\GoogleAnalyticsException;
use Closure;
use Illuminate\Validation\Rule;

/** Shared part of the Google Analytics tools: arguments, filters and the shape of the answer. */
abstract class WebAnalyticsTool extends BaseTool
{
    protected const CONSENT_NOTE = 'Only visitors who accepted analytics cookies on petprep.si are counted, so real traffic is higher. App installs and purchases in the app are not in Google Analytics.';

    public function __construct(protected readonly GoogleAnalyticsClient $analytics) {}

    /**
     * @param  list<string>  $allowed
     * @param  list<string>  $default
     * @return array<string, mixed>
     */
    protected static function listProp(string $description, array $allowed, array $default, int $max): array
    {
        return ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $allowed], 'default' => $default, 'minItems' => 1, 'maxItems' => $max, 'description' => $description];
    }

    /**
     * @param  list<string>  $allowed
     * @return array<string, mixed>
     */
    protected static function listRules(string $key, array $allowed, int $max): array
    {
        return [
            $key => ['sometimes', 'array', 'list', 'min:1', 'max:'.$max],
            $key.'.*' => ['string', 'distinct', Rule::in($allowed)],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    protected static function commonFilterProps(): array
    {
        return [
            'countries' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Only these countries, ISO codes, e.g. ["GB","IE","CA","AU","NZ"]'],
            'events' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Only these events, e.g. ["store_click","begin_checkout"]'],
        ];
    }

    /** @return array<string, mixed> */
    protected static function commonFilterRules(): array
    {
        return [
            'countries' => ['sometimes', 'array', 'list', 'min:1', 'max:50'],
            'countries.*' => ['string', 'regex:/^[A-Za-z]{2}$/'],
            'events' => ['sometimes', 'array', 'list', 'min:1', 'max:20'],
            'events.*' => ['string', 'regex:/^[A-Za-z][A-Za-z0-9_]{0,39}$/'],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return list<array<string, mixed>>
     */
    protected static function commonFilters(array $args): array
    {
        $filters = [];
        if (isset($args['countries'])) {
            $filters[] = ['filter' => ['fieldName' => 'countryId', 'inListFilter' => ['values' => array_map('strtoupper', $args['countries'])]]];
        }
        if (isset($args['events'])) {
            $filters[] = ['filter' => ['fieldName' => 'eventName', 'inListFilter' => ['values' => $args['events'], 'caseSensitive' => true]]];
        }

        return $filters;
    }

    /**
     * @param  list<string>  $dimensions
     * @param  list<string>  $metrics
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    protected static function body(array $dimensions, array $metrics, array $filters, int $limit): array
    {
        $body = [
            'dimensions' => array_map(fn (string $name) => ['name' => $name], $dimensions),
            'metrics' => array_map(fn (string $name) => ['name' => $name], $metrics),
            'limit' => (string) $limit,
        ];
        if ($filters !== []) {
            $body['dimensionFilter'] = ['andGroup' => ['expressions' => $filters]];
        }

        return $body;
    }

    /**
     * @param  Closure(): array<string, mixed>  $call
     * @return array<string, mixed>
     */
    protected static function fetch(Closure $call): array
    {
        try {
            return $call();
        } catch (GoogleAnalyticsException $e) {
            throw new ToolFailure($e->getMessage());
        }
    }

    /**
     * Google's header / value lists → one flat object per row, numbers as numbers.
     *
     * @param  array<string, mixed>  $report
     * @return list<array<string, string|int|float>>
     */
    protected static function rows(array $report): array
    {
        $dimensions = array_column($report['dimensionHeaders'] ?? [], 'name');
        $metrics = array_column($report['metricHeaders'] ?? [], 'name');

        $rows = [];
        foreach ($report['rows'] ?? [] as $row) {
            $flat = [];
            foreach ($dimensions as $i => $name) {
                $flat[$name] = (string) ($row['dimensionValues'][$i]['value'] ?? '');
            }
            foreach ($metrics as $i => $name) {
                $value = (string) ($row['metricValues'][$i]['value'] ?? '0');
                $flat[$name] = ctype_digit($value) ? (int) $value : round((float) $value, 4);
            }
            $rows[] = $flat;
        }

        return $rows;
    }
}
