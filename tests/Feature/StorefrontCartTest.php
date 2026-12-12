<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Support\Cart;

function createCartCatalogVariant(array $productAttributes = [], array $variantAttributes = [], array $stockAttributes = []): ProductVariant
{
    $brand = Brand::factory()->create([
        'name' => $productAttributes['brand_name'] ?? 'Cart Brand',
        'slug' => $productAttributes['brand_slug'] ?? 'cart-brand-'.uniqid(),
        'is_active' => true,
    ]);

    $category = Category::factory()->create([
        'name' => $productAttributes['category_name'] ?? 'Cart Category',
        'slug' => $productAttributes['category_slug'] ?? 'cart-category-'.uniqid(),
        'is_active' => true,
    ]);

    unset(
        $productAttributes['brand_name'],
        $productAttributes['brand_slug'],
        $productAttributes['category_name'],
        $productAttributes['category_slug'],
    );

    $product = Product::factory()->create(array_merge([
        'brand_id' => $brand->id,
        'category_id' => $category->id,
        'name' => 'Cart Perfume',
        'slug' => 'cart-perfume-'.uniqid(),
        'sku' => 'CART-'.uniqid(),
        'is_active' => true,
    ], $productAttributes));

    $variant = ProductVariant::factory()->create(array_merge([
        'product_id' => $product->id,
        'volume' => 50,
        'volume_unit' => 'ml',
        'price' => 100.00,
        'is_active' => true,
    ], $variantAttributes));

    ProductVariantStock::factory()->create(array_merge([
        'product_variant_id' => $variant->id,
        'quantity' => 10,
        'reserved_quantity' => 0,
        'low_stock_threshold' => 2,
    ], $stockAttributes));

    return $variant->fresh(['product.brand', 'product.category', 'stock']);
}

it('adds a sellable variant to the session cart from the product page', function () {
    $variant = createCartCatalogVariant([
        'name' => 'Ocean Mist',
        'slug' => 'ocean-mist-cart',
    ]);

    $this->from(route('shop.show', $variant->product->slug))
        ->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug))
        ->assertSessionHas('success')
        ->assertSessionHas(Cart::SESSION_KEY, [
            $variant->id => 2,
        ]);
});

it('merges quantity when the same variant is added again', function () {
    $variant = createCartCatalogVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity' => 3,
        ])
        ->assertSessionHas(Cart::SESSION_KEY, [
            $variant->id => 5,
        ]);
});

it('rejects adding more than available stock including existing cart quantity', function () {
    $variant = createCartCatalogVariant([], [], [
        'quantity' => 4,
        'reserved_quantity' => 0,
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 3]])
        ->from(route('shop.show', $variant->product->slug))
        ->post(route('cart.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])
        ->assertRedirect(route('shop.show', $variant->product->slug))
        ->assertSessionHasErrors('quantity')
        ->assertSessionHas(Cart::SESSION_KEY, [
            $variant->id => 3,
        ]);
});

it('rejects inactive or out of catalog variants', function () {
    $inactiveVariant = createCartCatalogVariant([], [
        'is_active' => false,
    ]);

    $this->post(route('cart.store'), [
        'variant_id' => $inactiveVariant->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('variant_id');

    $hiddenProductVariant = createCartCatalogVariant([
        'is_active' => false,
    ]);

    $this->post(route('cart.store'), [
        'variant_id' => $hiddenProductVariant->id,
        'quantity' => 1,
    ])->assertSessionHasErrors('variant_id');
});

it('updates and removes cart lines', function () {
    $variant = createCartCatalogVariant([], [], [
        'quantity' => 8,
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->patch(route('cart.update', $variant), [
            'quantity' => 4,
        ])
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas(Cart::SESSION_KEY, [
            $variant->id => 4,
        ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 4]])
        ->from(route('cart.index'))
        ->delete(route('cart.destroy', $variant))
        ->assertRedirect(route('cart.index'))
        ->assertSessionHas(Cart::SESSION_KEY, []);
});

it('renders the cart page with line items and live header count', function () {
    $variant = createCartCatalogVariant([
        'name' => 'Amber Cart Item',
        'slug' => 'amber-cart-item',
    ], [
        'price' => 55.50,
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->get(route('cart.index'))
        ->assertOk()
        ->assertSee(__('storefront.cart.title'))
        ->assertSee('Amber Cart Item')
        ->assertSee('$111.00')
        ->assertSee('>2</span>', false);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->get(route('home'))
        ->assertOk()
        ->assertSee('>2</span>', false)
        ->assertSee(route('cart.index'), false);
});

it('shows add to cart on the product detail page', function () {
    $variant = createCartCatalogVariant([
        'name' => 'PDP Cart Perfume',
        'slug' => 'pdp-cart-perfume',
    ]);

    $this->get(route('shop.show', $variant->product->slug))
        ->assertOk()
        ->assertSee(__('storefront.product.add_to_cart'))
        ->assertDontSee(__('storefront.product.add_to_cart_coming_soon'))
        ->assertSee('name="variant_id"', false)
        ->assertSee('data-add-to-cart', false);
});

it('returns mini-cart json when adding via ajax without flash', function () {
    $variant = createCartCatalogVariant([
        'name' => 'Ajax Add Perfume',
        'slug' => 'ajax-add-perfume',
    ], [
        'price' => 40.00,
    ]);

    $response = $this->postJson(route('cart.store'), [
        'variant_id' => $variant->id,
        'quantity' => 2,
    ]);

    $response->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('count', 2)
        ->assertJsonPath('subtotal_formatted', '$80.00')
        ->assertJsonStructure(['html'])
        ->assertSessionMissing('success');

    expect($response->json('html'))->toContain('Ajax Add Perfume');
});

it('returns mini-cart json when removing via ajax without flash', function () {
    $variant = createCartCatalogVariant([
        'name' => 'Ajax Remove Perfume',
        'slug' => 'ajax-remove-perfume',
    ]);

    $response = $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->deleteJson(route('cart.destroy', $variant));

    $response->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('count', 0)
        ->assertJsonPath('subtotal_formatted', '$0.00')
        ->assertJsonStructure(['html'])
        ->assertSessionMissing('success');

    expect($response->json('html'))->toContain(__('storefront.cart.empty'));
});
