<?php

namespace App\Exceptions;

use Exception;

class CouponException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $redirectRoute = 'checkout.create',
    ) {
        parent::__construct($message);
    }
}
