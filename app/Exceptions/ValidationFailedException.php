<?php

namespace App\Exceptions;

class ValidationFailedException extends DomainException
{
    /**
     * @param array<string, list<string>> $errors  fieldName => list of messages
     */
    public function __construct(string $detail, public readonly array $errors = [])
    {
        parent::__construct('VALIDATION_FAILED', 422, $detail);
    }
}
