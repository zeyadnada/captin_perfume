<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Events\ReviewApproved;
use App\Events\ReviewSubmitted;
use App\Exceptions\ReviewException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Database\QueryException;

/**
 * Shared rules for writing and moderating product reviews.
 *
 * The product page, account page, and submit endpoints all ask this class
 * so a hidden form field cannot skip the delivered-purchase check.
 */
class ReviewService
{
    public function hasDeliveredPurchase(User $user, Product $product): bool
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();
    }

    public function existingReview(User $user, Product $product): ?ProductReview
    {
        return ProductReview::query()
            ->where('product_id', $product->id)
            ->where('user_id', $user->id)
            ->first();
    }

    public function canSubmit(User $user, Product $product): bool
    {
        return ! $user->isStaff()
            && $this->hasDeliveredPurchase($user, $product)
            && $this->existingReview($user, $product) === null;
    }

    /**
     * @param  array{rating: int, title?: string|null, body: string}  $data
     */
    public function submit(User $user, Product $product, array $data): ProductReview
    {
        $this->assertCustomer($user);
        $this->assertDeliveredPurchase($user, $product);

        if ($this->existingReview($user, $product) !== null) {
            throw new ReviewException(__('storefront.reviews.already_reviewed'));
        }

        try {
            $review = ProductReview::query()->create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'author_name' => $user->name,
                'rating' => $data['rating'],
                'title' => $data['title'] ?? null,
                'body' => $data['body'],
                'is_approved' => false,
            ]);
        } catch (QueryException $exception) {
            // The unique (product_id, user_id) index is the last guard if two
            // submits race past the exists() check above.
            if ($this->existingReview($user, $product) !== null) {
                throw new ReviewException(__('storefront.reviews.already_reviewed'));
            }

            throw $exception;
        }

        ReviewSubmitted::dispatch($review);

        return $review;
    }

    /**
     * @param  array{rating: int, title?: string|null, body: string}  $data
     */
    public function update(User $user, ProductReview $review, array $data): ProductReview
    {
        $this->assertCustomer($user);
        $this->assertOwner($user, $review);

        $product = $review->product ?? Product::query()->findOrFail($review->product_id);
        $this->assertDeliveredPurchase($user, $product);

        $wasApproved = $review->is_approved;

        $review->fill([
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'],
            // Edited public text must be moderated again before shoppers see it.
            'is_approved' => false,
        ])->save();

        $review->refresh();

        // A review that was already pending has already alerted staff.
        if ($wasApproved) {
            ReviewSubmitted::dispatch($review);
        }

        return $review;
    }

    public function delete(User $user, ProductReview $review): void
    {
        $this->assertCustomer($user);
        $this->assertOwner($user, $review);

        $review->delete();
    }

    public function approve(ProductReview $review): ProductReview
    {
        $wasApproved = $review->is_approved;

        $review->update(['is_approved' => true]);
        $review->refresh();

        if (! $wasApproved) {
            ReviewApproved::dispatch($review);
        }

        return $review;
    }

    public function hide(ProductReview $review): ProductReview
    {
        $review->update(['is_approved' => false]);

        return $review->refresh();
    }

    private function assertCustomer(User $user): void
    {
        if ($user->isStaff()) {
            throw new ReviewException(__('storefront.reviews.staff_cannot_review'));
        }
    }

    private function assertOwner(User $user, ProductReview $review): void
    {
        if ($review->user_id !== $user->id) {
            throw new ReviewException(__('storefront.reviews.not_owner'));
        }
    }

    private function assertDeliveredPurchase(User $user, Product $product): void
    {
        if (! $this->hasDeliveredPurchase($user, $product)) {
            throw new ReviewException(__('storefront.reviews.purchase_required'));
        }
    }
}
