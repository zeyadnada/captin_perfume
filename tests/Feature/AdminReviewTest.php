<?php

use App\Enums\Permission;
use App\Models\ProductReview;
use App\Models\User;

beforeEach(fn () => actingAsAdmin());

it('lists reviews in the admin panel', function () {
    ProductReview::factory()->create([
        'author_name' => 'Lina Adel',
        'title' => 'Soft opening',
    ]);

    $this->get(route('admin.reviews.index'))
        ->assertOk()
        ->assertSee('Lina Adel');
});

it('filters reviews by pending status', function () {
    ProductReview::factory()->pending()->create([
        'author_name' => 'Pending Author',
        'title' => 'Needs approval',
    ]);
    ProductReview::factory()->approved()->create([
        'author_name' => 'Approved Author',
        'title' => 'Already live',
    ]);

    $this->get(route('admin.reviews.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee('Pending Author')
        ->assertDontSee('Approved Author');
});

it('shows a review and approves it', function () {
    $review = ProductReview::factory()->pending()->create([
        'title' => 'Please publish',
        'body' => 'Customers should see this.',
    ]);

    $this->get(route('admin.reviews.show', $review))
        ->assertOk()
        ->assertSee('Please publish')
        ->assertSee('Customers should see this.');

    $this->patch(route('admin.reviews.approve', $review))
        ->assertRedirect()
        ->assertSessionHas('success', __('admin.flash.review_approved'));

    expect($review->fresh()->is_approved)->toBeTrue();
});

it('hides an approved review', function () {
    $review = ProductReview::factory()->approved()->create();

    $this->patch(route('admin.reviews.hide', $review))
        ->assertRedirect()
        ->assertSessionHas('success', __('admin.flash.review_hidden'));

    expect($review->fresh()->is_approved)->toBeFalse();
});

it('deletes a review', function () {
    $review = ProductReview::factory()->create();

    $this->delete(route('admin.reviews.destroy', $review))
        ->assertRedirect(route('admin.reviews.index'))
        ->assertSessionHas('success', __('admin.flash.review_deleted'));

    $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
});

it('forbids viewing reviews when reviews.view is revoked', function () {
    actingAsAdminWithout(Permission::ReviewsView);

    $this->get(route('admin.reviews.index'))
        ->assertForbidden();
});

it('forbids approving a review when reviews.update is revoked', function () {
    actingAsAdminWithout(Permission::ReviewsUpdate);
    $review = ProductReview::factory()->pending()->create();

    $this->patch(route('admin.reviews.approve', $review))
        ->assertForbidden();

    expect($review->fresh()->is_approved)->toBeFalse();
});

it('forbids a customer from opening the admin review list', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.reviews.index'))
        ->assertForbidden();
});
