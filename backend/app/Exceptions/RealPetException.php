<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A »Moj pravi ljubljenček« rule refused the request (M6-P02, PHASE2_SPEC §6). `reason` is the
 * stable machine-readable code returned to the app.
 */
class RealPetException extends RuntimeException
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
