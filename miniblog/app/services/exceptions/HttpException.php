<?php

namespace app\services\exceptions;

use Exception;

/** Erreur qui connaît son code HTTP (404, 403…) */
class HttpException extends Exception
{
    public function __construct(int $code, string $message = '', private array $details = [])
    {
        parent::__construct($message, $code);
    }

    public function getDetails(): array
    {
        return $this->details;
    }
}
