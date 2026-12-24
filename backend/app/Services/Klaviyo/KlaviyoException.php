<?php

namespace App\Services\Klaviyo;

use RuntimeException;

/**
 * A Klaviyo call failed. Carries only the endpoint, the HTTP status and Klaviyo's error codes —
 * never the response body, which can echo an e-mail address back (M6-S10 QA m2).
 */
class KlaviyoException extends RuntimeException
{
    /** @param  list<string>  $codes */
    public function __construct(public readonly string $endpoint, public readonly int $status, public readonly array $codes = [])
    {
        parent::__construct("Klaviyo {$endpoint} answered HTTP {$status}".($codes !== [] ? ' ('.implode(', ', $codes).')' : ''));
    }

    /** 429, 5xx and network errors (code `network`) are worth a retry; other 4xx are not. */
    public function isRetryable(): bool
    {
        return $this->status === 429 || in_array('network', $this->codes, true) || $this->status >= 500;
    }
}
