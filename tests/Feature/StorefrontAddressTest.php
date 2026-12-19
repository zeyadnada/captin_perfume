<?php

use App\Models\Address;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\User;
use App\Support\Cart;

function addressPayload(array $overrides = []): array
{
    return array_merge([
        'label' => 'Home',
        'first_name' => 'Nour',
        'last_name' => 'Hassan',
        'country' => 'Egypt',
        'address_line1' => '12 Nile Street',
        'address_line2' => 'Apt 4',
        'city' => 'Cairo',
        'state' => 'Cairo',
        'postal_code' => '11511',
        'phone' => '01000000000',
        'is_default' => false,
    ], $overrides);
}

function createAddressCheckoutVariant(): ProductVariant
{
    $brand = Brand::factory()->create([
        'name' => 'Address Brand',
        'slug' => 'address-brand-'.uniqid(),
        'is_active' => true,
    ]);

    $category = Category::factory()->create([
        'name' => 'Address Category',
        'slug' => 'address-category-'.uniqid(),
        'is_active' => true,
    ]);

    $product = Product::factory()->create([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Address Perfume',
        'slug' => 'address-perfume-'.uniqid(),
        'sku' => 'ADDR-'.uniqid(),
        'is_active' => true,
    ]);

    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'volume' => 50,
        'volume_unit' => 'ml',
        'price' => 80.00,
        'is_active' => true,
    ]);

    ProductVariantStock::factory()->create([
        'product_variant_id' => $variant->id,
        'quantity' => 10,
        'reserved_quantity' => 0,
        'low_stock_threshold' => 2,
    ]);

    return $variant->fresh(['product.brand', 'product.category', 'stock']);
}

it('redirects guests from the address book to customer login', function () {
    $this->get(route('account.addresses.index'))
        ->assertRedirect(route('login'));
});

it('lets a customer create edit delete and set a default address', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('account.addresses.index'))
        ->assertOk()
        ->assertSee(__('storefront.addresses.empty'));

    $this->actingAs($user)
        ->get(route('account.addresses.create'))
        ->assertOk()
        ->assertDontSee('name="company"', false);

    $this->actingAs($user)
        ->post(route('account.addresses.store'), addressPayload())
        ->assertRedirect(route('account.addresses.index'));

    $first = Address::query()->first();

    expect($first)->not->toBeNull()
        ->and($first->user_id)->toBe($user->id)
        ->and($first->is_default)->toBeTrue();

    $this->actingAs($user)
        ->post(route('account.addresses.store'), addressPayload([
            'label' => 'Work',
            'address_line1' => '88 Work Street',
            'is_default' => true,
        ]))
        ->assertRedirect(route('account.addresses.index'));

    $second = Address::query()->where('label', 'Work')->first();

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->is_default)->toBeTrue();

    $this->actingAs($user)
        ->put(route('account.addresses.update', $second), addressPayload([
            'label' => 'Office',
            'address_line1' => '90 Office Street',
            'is_default' => true,
        ]))
        ->assertRedirect(route('account.addresses.index'));

    expect($second->fresh()->label)->toBe('Office')
        ->and($second->fresh()->address_line1)->toBe('90 Office Street');

    $this->actingAs($user)
        ->patch(route('account.addresses.default', $first))
        ->assertRedirect(route('account.addresses.index'));

    expect($first->fresh()->is_default)->toBeTrue()
        ->and($second->fresh()->is_default)->toBeFalse();

    $this->actingAs($user)
        ->delete(route('account.addresses.destroy', $first))
        ->assertRedirect(route('account.addresses.index'));

    expect(Address::query()->whereKey($first->id)->exists())->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();
});

it('prevents a customer from managing another users address', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $address = Address::factory()->for($owner)->default()->create();

    $this->actingAs($intruder)
        ->get(route('account.addresses.edit', $address))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->put(route('account.addresses.update', $address), addressPayload())
        ->assertForbidden();

    $this->actingAs($intruder)
        ->delete(route('account.addresses.destroy', $address))
        ->assertForbidden();
});

it('prefills logged-in checkout from the default address', function () {
    $user = User::factory()->create([
        'name' => 'Sara Ali',
        'email' => 'sara@example.com',
        'phone' => '01111111111',
    ]);
    Address::factory()->for($user)->default()->create([
        'first_name' => 'Mona',
        'last_name' => 'Adel',
        'phone' => '01222222222',
        'address_line1' => '5 Default Street',
        'city' => 'Giza',
        'state' => 'Giza',
        'postal_code' => '12511',
        'country' => 'Egypt',
    ]);
    $variant = createAddressCheckoutVariant();

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->get(route('checkout.create'))
        ->assertOk()
        ->assertSee('value="Mona"', false)
        ->assertSee('value="Adel"', false)
        ->assertSee('value="5 Default Street"', false)
        ->assertSee('value="Giza"', false)
        ->assertSee(__('storefront.checkout.saved_addresses'))
        ->assertSee(__('storefront.checkout.save_address'));
});

it('saves a new address from logged-in checkout when requested', function () {
    $user = User::factory()->create();
    $variant = createAddressCheckoutVariant();

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), [
            'first_name' => 'Nour',
            'last_name' => 'Hassan',
            'country' => 'Egypt',
            'address_line1' => '12 Nile Street',
            'address_line2' => 'Apt 4',
            'city' => 'Cairo',
            'state' => 'Cairo',
            'postal_code' => '11511',
            'phone' => '01000000000',
            'email' => 'nour@example.com',
            'notes' => null,
            'terms' => '1',
            'save_address' => '1',
        ])
        ->assertRedirect();

    $address = Address::query()->first();
    $order = Order::query()->first();

    expect($address)->not->toBeNull()
        ->and($address->user_id)->toBe($user->id)
        ->and($address->address_line1)->toBe('12 Nile Street')
        ->and($address->is_default)->toBeTrue()
        ->and($order->address_line1)->toBe('12 Nile Street');
});

it('does not change an order snapshot when a saved address is edited', function () {
    $user = User::factory()->create();
    $variant = createAddressCheckoutVariant();

    $this->actingAs($user)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), [
            'first_name' => 'Nour',
            'last_name' => 'Hassan',
            'country' => 'Egypt',
            'address_line1' => '12 Nile Street',
            'city' => 'Cairo',
            'state' => 'Cairo',
            'postal_code' => '11511',
            'phone' => '01000000000',
            'email' => 'nour@example.com',
            'terms' => '1',
            'save_address' => '1',
        ]);

    $address = Address::query()->first();
    $order = Order::query()->first();

    $this->actingAs($user)
        ->put(route('account.addresses.update', $address), addressPayload([
            'address_line1' => '99 Changed Street',
            'is_default' => true,
        ]))
        ->assertRedirect(route('account.addresses.index'));

    expect($order->fresh()->address_line1)->toBe('12 Nile Street')
        ->and($address->fresh()->address_line1)->toBe('99 Changed Street');
});

it('keeps guest checkout as a typed address form', function () {
    $variant = createAddressCheckoutVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->get(route('checkout.create'))
        ->assertOk()
        ->assertDontSee(__('storefront.checkout.saved_addresses'))
        ->assertDontSee(__('storefront.checkout.save_address'));

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), [
            'first_name' => 'Nour',
            'last_name' => 'Hassan',
            'country' => 'Egypt',
            'address_line1' => '12 Nile Street',
            'city' => 'Cairo',
            'state' => 'Cairo',
            'postal_code' => '11511',
            'phone' => '01000000000',
            'email' => 'nour@example.com',
            'terms' => '1',
            'save_address' => '1',
        ])
        ->assertRedirect();

    expect(Order::query()->count())->toBe(1)
        ->and(Address::query()->count())->toBe(0);
});
