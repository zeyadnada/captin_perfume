<?php

namespace App\Exceptions;

use Exception;

/**
 * A domain error for an illegal status change or missing stock.
 *
 * The admin controller catches this and flashes the message. Other exceptions
 * still bubble up, so a real bug is not hidden as a form error.
 */
class OrderException extends Exception
{
    public function __construct(
        string $message,
        // Promoted property: PHP creates $this->redirectRoute from the argument.
        // The admin order controller currently always returns to the order page,
        // so this default is stored for the same pattern CheckoutException uses.
        public readonly string $redirectRoute = 'admin.orders.show',
    ) {
        parent::__construct($message);
    }
}
