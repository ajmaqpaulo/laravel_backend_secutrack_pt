<?php

namespace App\Exceptions;

class ServiceUnavailableException extends DomainException
{
    public function __construct(string $detail)
    {
        parent::__construct('SERVICE_UNAVAILABLE', 503, $detail);
    }
}
