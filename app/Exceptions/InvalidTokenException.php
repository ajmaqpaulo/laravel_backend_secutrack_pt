<?php

namespace App\Exceptions;

class InvalidTokenException extends DomainException
{
    public function __construct(string $detail = 'Token invalido o oficial no activo.')
    {
        parent::__construct('INVALID_TOKEN', 401, $detail);
    }
}
