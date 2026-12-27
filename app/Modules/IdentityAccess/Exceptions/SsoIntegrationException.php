<?php

namespace App\Modules\IdentityAccess\Exceptions;

use RuntimeException;
use Throwable;

class SsoIntegrationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 503,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
