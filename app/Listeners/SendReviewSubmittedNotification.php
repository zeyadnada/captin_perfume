<?php

namespace App\Listeners;

use App\Enums\Permission;
use App\Events\ReviewSubmitted;
use App\Notifications\ReviewSubmittedNotification;
use App\Support\NotificationRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

#[DeleteWhenMissingModels]
class SendReviewSubmittedNotification implements ShouldQueue
{
    public function __construct(private readonly NotificationRecipients $recipients) {}

    public function handle(ReviewSubmitted $event): void
    {
        $review = $event->review->loadMissing('product');

        if ($review->product === null) {
            return;
        }

        $this->recipients->notifyStaff(Permission::ReviewsView, new ReviewSubmittedNotification($review, $event->locale));
    }
}
