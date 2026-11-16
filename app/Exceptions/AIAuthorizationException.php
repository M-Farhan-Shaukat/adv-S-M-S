<?php

namespace App\Exceptions;

use RuntimeException;

class AIAuthorizationException extends RuntimeException
{
    public function __construct(string $message = 'Access denied.')
    {
        parent::__construct($message);
    }
}
