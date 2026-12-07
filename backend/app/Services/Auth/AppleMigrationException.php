<?php

namespace App\Services\Auth;

use RuntimeException;

/**
 * A failed Apple user-migration call. The message is Apple's fixed error code
 * (or our own short reason) — never an identifier, token or secret.
 */
class AppleMigrationException extends RuntimeException
{
    public function __construct(string $reason, public readonly int $status, public readonly bool $fatal = false)
    {
        parent::__construct($reason);
    }
}
