<?php

namespace App\Services\Klaviyo;

use RuntimeException;

/**
 * A Klaviyo call failed. Carries only the endpoint, the HTTP status, Klaviyo's error codes and its
 * reasons with every address and quoted value removed — never the response body, which can echo an
 * e-mail address back (M6-S10 QA m2).
 */
class KlaviyoException extends RuntimeException
{
    /**
     * @param  list<string>  $codes
     * @param  list<string>  $reasons  from reasons()
     */
    public function __construct(public readonly string $endpoint, public readonly int $status, public readonly array $codes = [], public readonly array $reasons = [])
    {
        parent::__construct("Klaviyo {$endpoint} answered HTTP {$status}".($codes !== [] ? ' ('.implode(', ', $codes).')' : '')
            .($reasons !== [] ? ': '.implode(' | ', $reasons) : ''));
    }

    /**
     * What Klaviyo objects to, safe to log: the first three different details, each with the place in
     * our request; anything with an @ and every quoted value is replaced.
     *
     * @param  array<mixed>  $errors  the `errors` of a JSON:API answer
     * @return list<string>
     */
    public static function reasons(array $errors): array
    {
        return collect($errors)->map(function ($e) {
            $detail = data_get($e, 'detail');
            $pointer = data_get($e, 'source.pointer');
            $text = is_string($detail) ? (string) preg_replace(['/\S*@\S*/u', '/"[^"]*"|\'[^\']*\'/u'], '[…]', $detail) : '';
            $at = is_string($pointer) && preg_match('#^[a-z0-9_/-]{1,150}$#i', $pointer) ? " at {$pointer}" : '';

            return mb_substr(trim($text), 0, 200).$at;
        })->filter()->unique()->take(3)->values()->all();
    }

    /** Klaviyo objects to what we sent (not to the key, the pace or its own state). */
    public function isRefusal(): bool
    {
        return in_array($this->status, [400, 422], true);
    }

    /** 429, 5xx and network errors (code `network`) are worth a retry; other 4xx are not. */
    public function isRetryable(): bool
    {
        return $this->status === 429 || in_array('network', $this->codes, true) || $this->status >= 500;
    }
}
