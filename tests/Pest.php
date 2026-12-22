<?php

use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantStock;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Authenticate as a fresh super_admin user for protected route tests.
 */
function actingAsAdmin(): User
{
    test()->seed(RolePermissionSeeder::class);

    $user = User::factory()->create();
    $user->assignRole(RoleEnum::SuperAdmin);

    test()->actingAs($user);

    return $user;
}

/**
 * Authenticate as a super_admin with one or more role permissions revoked.
 */
function actingAsAdminWithout(Permission ...$permissions): User
{
    $user = actingAsAdmin();

    $role = Role::findByName(RoleEnum::SuperAdmin->value, 'web');
    $role->revokePermissionTo(
        array_map(fn (Permission $permission) => $permission->value, $permissions),
    );

    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    return $user->fresh();
}

/**
 * Create an active catalog variant with stock for checkout and coupon tests.
 */
function createCheckoutCatalogVariant(array $productAttributes = [], array $variantAttributes = [], array $stockAttributes = []): ProductVariant
{
    $brand = Brand::factory()->create([
        'name' => $productAttributes['brand_name'] ?? 'Checkout Brand',
        'slug' => $productAttributes['brand_slug'] ?? 'checkout-brand-'.uniqid(),
        'is_active' => true,
    ]);

    $category = Category::factory()->create([
        'name' => $productAttributes['category_name'] ?? 'Checkout Category',
        'slug' => $productAttributes['category_slug'] ?? 'checkout-category-'.uniqid(),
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
        'name' => 'Checkout Perfume',
        'slug' => 'checkout-perfume-'.uniqid(),
        'sku' => 'CHK-'.uniqid(),
        'is_active' => true,
    ], $productAttributes));

    $variant = ProductVariant::factory()->create(array_merge([
        'product_id' => $product->id,
        'volume' => 50,
        'volume_unit' => 'ml',
        'price' => 80.00,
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

/**
 * Default valid checkout form payload.
 */
function checkoutPayload(array $overrides = []): array
{
    return array_merge([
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
        'notes' => 'Leave at the door',
        'terms' => '1',
    ], $overrides);
}
