<?php

namespace App\Services\AdminMcp\Tools;

use App\Services\AdminMcp\ToolFailure;

/**
 * The tail of the Laravel log file (storage/logs/laravel.log). Reads at most the
 * last 4 MB; e-mails and tokens are redacted.
 */
class ReadLogTool extends BaseTool
{
    private const MAX_BYTES = 4 * 1024 * 1024;

    public function name(): string
    {
        return 'read_log';
    }

    public function title(): string
    {
        return 'Read the Laravel log';
    }

    public function description(): string
    {
        return 'The newest entries of the production Laravel log (storage/logs/laravel.log), oldest first, optionally only one level or entries containing a text. Each entry is the log line plus its stack trace lines (cut). E-mail addresses and tokens are redacted. Reads at most the last 4 MB of the file.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'entries' => self::intProp('How many newest entries', 30, 1, 200),
            'level' => ['type' => 'string', 'enum' => ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'], 'description' => 'Only entries of this level'],
            'contains' => ['type' => 'string', 'description' => 'Only entries containing this text (case-insensitive)'],
            'trace_lines' => self::intProp('Stack trace lines kept per entry', 8, 0, 60),
        ]);
    }

    public function rules(): array
    {
        return [
            'entries' => ['sometimes', 'integer', 'min:1', 'max:200'],
            'level' => ['sometimes', 'in:debug,info,notice,warning,error,critical,alert,emergency'],
            'contains' => ['sometimes', 'string', 'max:200'],
            'trace_lines' => ['sometimes', 'integer', 'min:0', 'max:60'],
        ];
    }

    public function handle(array $args): array
    {
        $path = (string) config('admin_mcp.log_path');
        if (! is_file($path) || ! is_readable($path)) {
            throw new ToolFailure('The log file does not exist on this server (nothing logged yet, or logs go to stderr / docker logs).');
        }

        $size = (int) filesize($path);
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new ToolFailure('The log file cannot be opened.');
        }
        $offset = max(0, $size - self::MAX_BYTES);
        fseek($handle, $offset);
        $text = (string) stream_get_contents($handle);
        fclose($handle);
        if ($offset > 0) {
            // Drop the partial first line.
            $newline = strpos($text, "\n");
            $text = $newline === false ? '' : (string) substr($text, $newline + 1);
        }

        // Split into entries at the »[2026-12-08 10:00:00] production.ERROR: …« headers.
        $parts = preg_split('/^(?=\[\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/m', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $level = isset($args['level']) ? strtoupper((string) $args['level']) : null;
        $contains = isset($args['contains']) ? mb_strtolower((string) $args['contains']) : null;
        $traceLines = self::int($args, 'trace_lines', 8);

        $entries = [];
        foreach ($parts as $part) {
            if ($level !== null && preg_match('/^\[[^\]]+\] \w+\.'.$level.':/', $part) !== 1) {
                continue;
            }
            if ($contains !== null && ! str_contains(mb_strtolower($part), $contains)) {
                continue;
            }
            $entries[] = $part;
        }

        $entries = array_slice($entries, -self::int($args, 'entries', 30));

        return [
            'file_bytes' => $size,
            'read_from_byte' => $offset,
            'matching_entries_returned' => count($entries),
            'entries' => array_map(function (string $entry) use ($traceLines): string {
                $lines = preg_split('/\R/', rtrim($entry)) ?: [];
                $head = self::cut((string) array_shift($lines), 2000);
                $trace = array_map(fn (string $l): string => self::cut($l, 300) ?? '', array_slice($lines, 0, $traceLines));
                $more = count($lines) > $traceLines ? ['… '.(count($lines) - $traceLines).' more lines'] : [];

                return self::redact(implode("\n", array_merge([$head], $trace, $more)));
            }, $entries),
        ];
    }
}
