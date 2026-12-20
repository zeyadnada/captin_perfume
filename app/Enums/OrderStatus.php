<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        // match() returns a value, unlike switch. It compares with ===, so the
        // enum case itself is the condition, not its string value.
        return match ($this) {
            self::Pending => [self::Processing, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            // Delivered and cancelled are final. An empty list means the
            // admin show page hides the status buttons.
            self::Delivered, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        // The third argument true is strict comparison. Without it, PHP would
        // use ==, which is unsafe if the list ever mixed types.
        return in_array($status, $this->allowedTransitions(), true);
    }
}
