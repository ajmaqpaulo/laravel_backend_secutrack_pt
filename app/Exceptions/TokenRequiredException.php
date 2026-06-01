<?php

namespace App\Exceptions;

class TokenRequiredException extends DomainException
{
    public function __construct()
    {
        parent::__construct('TOKEN_REQUIRED', 401, 'Token de oficial requerido.');
    }
}
