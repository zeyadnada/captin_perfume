<?php

namespace App\Exceptions;

use Exception;

class ReviewException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $redirectRoute = 'shop.index',
    ) {
        parent::__construct($message);
    }
}
