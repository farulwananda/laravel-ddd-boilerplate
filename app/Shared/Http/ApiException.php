<?php

namespace App\Shared\Http;

use RuntimeException;
use Throwable;

/**
 * An HTTP error whose message is meant for the client. Controllers translate a module's domain exception into
 * this; ApiExceptionRenderer answers it with its own status and message, while a bare abort() answers the
 * generic text of its status.
 */
class ApiException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function badGateway(string $message, ?Throwable $previous = null): self
    {
        return new self(502, $message, $previous);
    }
}
