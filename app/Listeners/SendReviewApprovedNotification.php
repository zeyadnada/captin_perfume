<?php

namespace App\Listeners;

use App\Events\ReviewApproved;
use App\Notifications\ReviewApprovedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

#[DeleteWhenMissingModels]
class SendReviewApprovedNotification implements ShouldQueue
{
    public function handle(ReviewApproved $event): void
    {
        $review = $event->review->loadMissing(['product', 'user']);

        if ($review->user === null || $review->product === null) {
            return;
        }

        $review->user->notify(new ReviewApprovedNotification($review, $event->locale));
    }
}
