<?php

namespace App\Events;

use App\Models\ProductReview;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReviewApproved implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly string $locale;

    public function __construct(public readonly ProductReview $review)
    {
        $this->locale = app()->getLocale();
    }
}
