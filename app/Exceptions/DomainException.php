<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Base para errores de negocio. El handler global los convierte a
 * `{code, message, requestId}` con el HTTP status que cada subclase declara.
 * El stack trace nunca sale al cliente.
 */
abstract class DomainException extends RuntimeException
{
    public function __construct(
        public readonly string $code,
        public readonly int $status,
        string $message,
    ) {
        parent::__construct($message);
    }
}
