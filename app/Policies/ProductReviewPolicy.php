<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ProductReview;
use App\Models\User;

/**
 * One policy for customer review edits and staff moderation.
 *
 * Laravel discovers ProductReviewPolicy from the ProductReview model name.
 * Staff checks use Spatie permissions. A customer may only change a review
 * whose user_id is theirs.
 */
class ProductReviewPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->isStaff()) {
            return $user->hasPermissionTo(Permission::ReviewsView);
        }

        return true;
    }

    public function view(User $user, ProductReview $review): bool
    {
        if ($user->isStaff()) {
            return $user->hasPermissionTo(Permission::ReviewsView);
        }

        return $review->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return ! $user->isStaff();
    }

    public function update(User $user, ProductReview $review): bool
    {
        if ($user->isStaff()) {
            return $user->hasPermissionTo(Permission::ReviewsUpdate);
        }

        return $review->user_id === $user->id;
    }

    public function delete(User $user, ProductReview $review): bool
    {
        if ($user->isStaff()) {
            return $user->hasPermissionTo(Permission::ReviewsDelete);
        }

        return $review->user_id === $user->id;
    }
}
