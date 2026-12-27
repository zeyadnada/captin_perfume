<?php

namespace App\Notifications;

use App\Models\ProductReview;

class ReviewSubmittedNotification extends StoreNotification
{
    public function __construct(public readonly ProductReview $review, string $locale)
    {
        parent::__construct($locale);
    }

    protected function key(): string
    {
        return 'admin.notifications.messages.review_submitted';
    }

    protected function params(): array
    {
        return [
            'author' => $this->review->author_name,
            'product' => (string) $this->review->product?->name,
            'rating' => $this->review->rating,
        ];
    }

    protected function url(): string
    {
        return route('admin.reviews.show', $this->review, false);
    }

    protected function kind(): string
    {
        return 'review';
    }
}
