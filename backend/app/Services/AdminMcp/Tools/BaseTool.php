<?php

namespace App\Services\AdminMcp\Tools;

use App\Services\AdminMcp\AdminMcpTool;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Shared helpers of the admin MCP tools. */
abstract class BaseTool implements AdminMcpTool
{
    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    protected static function schema(array $properties, array $required = []): array
    {
        $schema = ['type' => 'object', 'properties' => $properties === [] ? new \stdClass : $properties, 'additionalProperties' => false];
        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    /** @return array<string, mixed> */
    protected static function intProp(string $description, int $default, int $min, int $max): array
    {
        return ['type' => 'integer', 'description' => $description, 'default' => $default, 'minimum' => $min, 'maximum' => $max];
    }

    protected static function iso(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->utc()->toIso8601String();
        }

        return Carbon::parse((string) $value, 'UTC')->utc()->toIso8601String();
    }

    protected static function cut(?string $text, int $max): ?string
    {
        if ($text === null) {
            return null;
        }

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1).'…' : $text;
    }

    /**
     * Remove personal data and secrets from free text (log lines, exception traces):
     * the SQL of a QueryException (Laravel puts the bindings in it UNQUOTED — a child's
     * nickname or birth year could be there) from »SQL: « to the end of the line, Postgres
     * »DETAIL: « / »Key (…)=(…)« lines, e-mail addresses and bearer-like tokens.
     */
    protected static function redact(string $text): string
    {
        $text = (string) preg_replace('/SQL: .*$/m', 'SQL: [removed]', $text);
        $text = (string) preg_replace('/DETAIL: .*$/m', 'DETAIL: [removed]', $text);
        $text = (string) preg_replace('/\bKey \(.*$/m', 'Key [removed]', $text);
        $text = (string) preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $text);
        $text = (string) preg_replace('/\b(Bearer\s+)[A-Za-z0-9._|\-]{12,}/i', '$1[token]', $text);
        $text = (string) preg_replace('/\b(\d+\|)[A-Za-z0-9]{20,}\b/', '$1[token]', $text);

        return (string) preg_replace('/\bppmcp_[A-Za-z0-9]{8,}/', 'ppmcp_[token]', $text);
    }

    /** @param  array<string, mixed>  $args */
    protected static function int(array $args, string $key, int $default): int
    {
        return isset($args[$key]) ? (int) $args[$key] : $default;
    }
}
