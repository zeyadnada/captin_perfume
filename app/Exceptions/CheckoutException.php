<?php

namespace App\Exceptions;

use Exception;

class CheckoutException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $redirectRoute = 'cart.index',
    ) {
        parent::__construct($message);
    }
}
