<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The closing screen refused the parent's choice (M6-C08, StoryService::choose()). `reason` is the
 * stable machine-readable code returned to the app.
 */
class StoryException extends RuntimeException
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
