<?php

namespace App\Events;

use App\Models\ProductReview;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A review is waiting for moderation, either newly written or edited.
 */
class ReviewSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly string $locale;

    public function __construct(public readonly ProductReview $review)
    {
        $this->locale = app()->getLocale();
    }
}
