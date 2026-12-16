<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class TmdbException extends RuntimeException
{
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function isNotFound(): bool
    {
        return $this->getCode() === 404;
    }
}
