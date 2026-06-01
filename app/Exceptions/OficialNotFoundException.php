<?php

namespace App\Exceptions;

class OficialNotFoundException extends DomainException
{
    public function __construct(int|string $id)
    {
        parent::__construct('OFICIAL_NOT_FOUND', 404, "Oficial '$id' no encontrado.");
    }
}
