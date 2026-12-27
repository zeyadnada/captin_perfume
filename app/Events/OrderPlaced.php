<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired once a checkout has been committed.
 *
 * ShouldDispatchAfterCommit holds the event until the surrounding database
 * transaction commits. A rolled-back checkout never reaches the listeners.
 */
class OrderPlaced implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly string $locale;

    public function __construct(public readonly Order $order)
    {
        // Capture now: the queued listener runs later with the default locale.
        $this->locale = app()->getLocale();
    }
}
