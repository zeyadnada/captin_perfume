<?php

namespace App\Notifications;

use App\Models\ProductReview;
use Illuminate\Notifications\Messages\MailMessage;

class ReviewApprovedNotification extends StoreNotification
{
    public function __construct(public readonly ProductReview $review, string $locale)
    {
        parent::__construct($locale);
    }

    public function via(object $notifiable): array
    {
        return $this->customerChannels($notifiable);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->customerMail($notifiable, $this->review->author_name, 'storefront.notifications.mail.view_reviews');
    }

    protected function key(): string
    {
        return 'storefront.notifications.messages.review_approved';
    }

    protected function params(): array
    {
        return ['product' => (string) $this->review->product?->name];
    }

    protected function url(): string
    {
        return route('account.reviews.index', [], false);
    }

    protected function kind(): string
    {
        return 'review';
    }
}
