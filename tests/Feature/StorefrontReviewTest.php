<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\User;

function createDeliveredPurchase(User $user, ?ProductVariant $variant = null): ProductVariant
{
    $variant ??= createCheckoutCatalogVariant([
        'name' => 'Review Perfume',
        'slug' => 'review-perfume-'.uniqid(),
        'sku' => 'REV-'.uniqid(),
    ]);

    $order = Order::factory()->forUser($user)->create([
        'status' => OrderStatus::Delivered,
        'email' => $user->email,
    ]);

    OrderItem::factory()->forVariant($variant)->create([
        'order_id' => $order->id,
    ]);

    return $variant->fresh(['product']);
}

it('redirects guests who try to submit a review', function () {
    $variant = createCheckoutCatalogVariant([
        'slug' => 'guest-review-perfume',
    ]);

    $this->post(route('shop.reviews.store', $variant->product->slug), [
        'rating' => 5,
        'body' => 'Should not be saved.',
    ])->assertRedirect(route('login'));

    expect(ProductReview::query()->count())->toBe(0);
});

it('blocks a logged-in customer who has not purchased the product', function () {
    $variant = createCheckoutCatalogVariant([
        'slug' => 'unpurchased-review-perfume',
    ]);
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->from(route('shop.show', $variant->product->slug))
        ->post(route('shop.reviews.store', $variant->product->slug), [
            'rating' => 5,
            'body' => 'I have not bought this.',
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug))
        ->assertSessionHas('error', __('storefront.reviews.purchase_required'));

    expect(ProductReview::query()->count())->toBe(0);
});

it('blocks a review when the order is not delivered yet', function () {
    $customer = User::factory()->create();
    $variant = createCheckoutCatalogVariant([
        'slug' => 'pending-order-review-perfume',
    ]);
    $order = Order::factory()->forUser($customer)->create([
        'status' => OrderStatus::Shipped,
        'email' => $customer->email,
    ]);
    OrderItem::factory()->forVariant($variant)->create([
        'order_id' => $order->id,
    ]);

    $this->actingAs($customer)
        ->from(route('shop.show', $variant->product->slug))
        ->post(route('shop.reviews.store', $variant->product->slug), [
            'rating' => 4,
            'body' => 'Still waiting for delivery.',
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug))
        ->assertSessionHas('error', __('storefront.reviews.purchase_required'));

    expect(ProductReview::query()->count())->toBe(0);
});

it('lets a customer submit a pending review after a delivered purchase', function () {
    $customer = User::factory()->create(['name' => 'Nour Hassan']);
    $variant = createDeliveredPurchase($customer);

    $this->actingAs($customer)
        ->post(route('shop.reviews.store', $variant->product->slug), [
            'rating' => 5,
            'title' => 'Warm and lasting',
            'body' => 'The scent stayed all day.',
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug))
        ->assertSessionHas('success', __('storefront.flash.review_submitted'));

    $this->assertDatabaseHas('product_reviews', [
        'product_id' => $variant->product_id,
        'user_id' => $customer->id,
        'author_name' => 'Nour Hassan',
        'rating' => 5,
        'title' => 'Warm and lasting',
        'body' => 'The scent stayed all day.',
        'is_approved' => false,
    ]);

    $this->actingAs($customer)
        ->get(route('shop.show', $variant->product->slug))
        ->assertOk()
        ->assertSee('Warm and lasting')
        ->assertSee('The scent stayed all day.')
        ->assertDontSee('waiting for approval')
        ->assertDontSee('Pending approval');
});

it('hides a pending review from other shoppers and from rating averages', function () {
    $customer = User::factory()->create();
    $variant = createDeliveredPurchase($customer);
    ProductReview::factory()->forCustomer($customer)->pending()->create([
        'product_id' => $variant->product_id,
        'title' => 'Pending title',
        'body' => 'Pending body should stay private.',
        'rating' => 2,
    ]);
    ProductReview::factory()->approved()->create([
        'product_id' => $variant->product_id,
        'author_name' => 'Public Reviewer',
        'title' => 'Public title',
        'body' => 'Public body',
        'rating' => 4,
    ]);

    $this->get(route('shop.show', $variant->product->slug))
        ->assertOk()
        ->assertSee('Public title')
        ->assertDontSee('Pending title')
        ->assertDontSee('Pending body should stay private.')
        ->assertSee(__('storefront.product.reviews').' (1)', false);

    $this->actingAs($customer)
        ->get(route('shop.show', $variant->product->slug))
        ->assertOk()
        ->assertSee('Public title')
        ->assertSee('Pending title')
        ->assertSee('Pending body should stay private.')
        ->assertSee(__('storefront.product.reviews').' (2)', false)
        ->assertDontSee('waiting for approval')
        ->assertDontSee('Pending approval');

    $this->get(route('shop.index'))
        ->assertOk()
        ->assertSee('(1 review)', false);
});

it('allows only one review per customer per product', function () {
    $customer = User::factory()->create();
    $variant = createDeliveredPurchase($customer);
    ProductReview::factory()->forCustomer($customer)->create([
        'product_id' => $variant->product_id,
    ]);

    $this->actingAs($customer)
        ->from(route('shop.show', $variant->product->slug))
        ->post(route('shop.reviews.store', $variant->product->slug), [
            'rating' => 3,
            'body' => 'Second review should fail.',
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug))
        ->assertSessionHas('error', __('storefront.reviews.already_reviewed'));

    expect(ProductReview::query()->where('user_id', $customer->id)->count())->toBe(1);
});

it('lets a customer edit and delete their review', function () {
    $customer = User::factory()->create();
    $variant = createDeliveredPurchase($customer);
    $review = ProductReview::factory()->forCustomer($customer)->approved()->create([
        'product_id' => $variant->product_id,
        'rating' => 5,
        'title' => 'Original title',
        'body' => 'Original body',
    ]);

    $this->actingAs($customer)
        ->put(route('account.reviews.update', $review), [
            'rating' => 3,
            'title' => 'Updated title',
            'body' => 'Updated body',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', __('storefront.flash.review_updated'));

    expect($review->fresh()->rating)->toBe(3)
        ->and($review->fresh()->title)->toBe('Updated title')
        ->and($review->fresh()->is_approved)->toBeFalse();

    $this->actingAs($customer)
        ->get(route('shop.show', $variant->product->slug))
        ->assertSee('Updated title')
        ->assertDontSee('waiting for approval');

    $this->post(route('logout'));

    $this->get(route('shop.show', $variant->product->slug))
        ->assertDontSee('Updated title');

    $this->actingAs($customer);

    $this->actingAs($customer)
        ->delete(route('account.reviews.destroy', $review))
        ->assertRedirect()
        ->assertSessionHas('success', __('storefront.flash.review_deleted'));

    $this->assertDatabaseMissing('product_reviews', ['id' => $review->id]);
});

it('lets a customer submit again after deleting a review', function () {
    $customer = User::factory()->create();
    $variant = createDeliveredPurchase($customer);
    $review = ProductReview::factory()->forCustomer($customer)->create([
        'product_id' => $variant->product_id,
    ]);

    $this->actingAs($customer)
        ->delete(route('account.reviews.destroy', $review))
        ->assertRedirect();

    $this->actingAs($customer)
        ->post(route('shop.reviews.store', $variant->product->slug), [
            'rating' => 4,
            'body' => 'Trying again after delete.',
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug));

    expect(ProductReview::query()->where('user_id', $customer->id)->count())->toBe(1);
});

it('marks unused stars as empty on a review card', function () {
    $variant = createCheckoutCatalogVariant([
        'slug' => 'two-star-review-perfume',
    ]);
    ProductReview::factory()->approved()->create([
        'product_id' => $variant->product_id,
        'author_name' => 'Two Star Reviewer',
        'rating' => 2,
        'title' => 'Only two stars',
        'body' => 'The rating should not render as five stars.',
    ]);

    $html = $this->get(route('shop.show', $variant->product->slug))
        ->assertOk()
        ->assertSee('Only two stars')
        ->getContent();

    expect(substr_count($html, 'kalles-rating-result__start--big de-active'))->toBe(9);
});

it('prevents a customer from editing someone elses review', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $variant = createDeliveredPurchase($owner);
    createDeliveredPurchase($other, $variant);
    $review = ProductReview::factory()->forCustomer($owner)->create([
        'product_id' => $variant->product_id,
    ]);

    $this->actingAs($other)
        ->put(route('account.reviews.update', $review), [
            'rating' => 1,
            'body' => 'Hijacked review',
        ])
        ->assertForbidden();
});
