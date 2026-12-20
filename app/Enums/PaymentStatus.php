<?php

namespace App\Enums;

// Cash on delivery starts as pending at checkout. OrderService sets paid
// when the order is marked delivered.
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
}
