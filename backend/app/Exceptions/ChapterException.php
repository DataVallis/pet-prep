<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A chapters rule refused the request (CHAPTERS_SPEC). `reason` is the stable machine-readable
 * code returned to the app (ChapterService::start()).
 */
class ChapterException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        string $message,
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array{message: string, reason: string}
     */
    public function body(): array
    {
        return ['message' => $this->getMessage(), 'reason' => $this->reason];
    }
}
