<?php

use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use App\Models\Brand;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Support\Cart;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

it('lets a customer update name and phone without the current password', function () {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'keep@example.com',
        'password' => 'password',
    ]);

    $this->actingAs($user)
        ->put(route('account.update'), [
            'name' => 'New Name',
            'email' => 'keep@example.com',
            'phone' => '01111111111',
        ])
        ->assertRedirect(route('account.profile'));

    expect($user->fresh())
        ->name->toBe('New Name')
        ->phone->toBe('01111111111');
});

it('requires the current password before changing email or password', function () {
    $user = User::factory()->create([
        'email' => 'old@example.com',
        'password' => 'password',
    ]);

    $this->actingAs($user)
        ->from(route('account.profile'))
        ->put(route('account.update'), [
            'name' => $user->name,
            'email' => 'new@example.com',
            'phone' => $user->phone,
        ])
        ->assertRedirect(route('account.profile'))
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->email)->toBe('old@example.com');

    $this->actingAs($user)
        ->put(route('account.update'), [
            'name' => $user->name,
            'email' => 'old@example.com',
            'phone' => $user->phone,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'current_password' => 'password',
        ])
        ->assertRedirect(route('account.profile'));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

it('keeps every super_admin permission even if the edit form posts an empty list', function () {
    actingAsAdmin();

    $role = Role::findByName(RoleEnum::SuperAdmin->value, 'web');

    $this->put(route('admin.roles.update', $role), [
        'name' => RoleEnum::SuperAdmin->value,
        'permissions' => [],
    ])->assertRedirect(route('admin.roles.index'));

    expect($role->fresh()->permissions)->toHaveCount(count(Permission::values()));
});

it('prevents renaming or deleting the system admin role', function () {
    actingAsAdmin();

    $role = Role::findByName(RoleEnum::Admin->value, 'web');

    $this->from(route('admin.roles.edit', $role))
        ->put(route('admin.roles.update', $role), [
            'name' => 'renamed_admin',
            'permissions' => [Permission::DashboardView->value],
        ])
        ->assertRedirect(route('admin.roles.edit', $role))
        ->assertSessionHasErrors('name');

    $this->from(route('admin.roles.index'))
        ->delete(route('admin.roles.destroy', $role))
        ->assertRedirect(route('admin.roles.index'))
        ->assertSessionHasErrors('role');

    expect(Role::findByName(RoleEnum::Admin->value, 'web'))->not->toBeNull();
});

it('hides a guest confirmation page after another user logs in on the same browser', function () {
    $variant = createCheckoutCatalogVariant([
        'name' => 'Shared Browser Perfume',
        'slug' => 'shared-browser-perfume',
    ]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), checkoutPayload());

    $order = Order::query()->first();

    $this->get(route('checkout.success', $order))->assertOk();

    $customer = User::factory()->create([
        'email' => 'next-shopper@example.com',
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => 'next-shopper@example.com',
        'password' => 'password',
    ])->assertRedirect(route('account.show'));

    $this->assertAuthenticatedAs($customer);

    $this->get(route('checkout.success', $order))->assertNotFound();
    expect(session(CheckoutService::SESSION_LAST_ORDER_KEY))->toBeNull();
});

it('throttles repeated coupon apply attempts', function () {
    $variant = createCheckoutCatalogVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]]);

    foreach (range(1, 5) as $attempt) {
        $this->from(route('checkout.create'))
            ->post(route('checkout.coupon.store'), ['code' => 'NOPE'.$attempt])
            ->assertRedirect();
    }

    $this->post(route('checkout.coupon.store'), ['code' => 'NOPE6'])
        ->assertStatus(429);
});

it('adds baseline security headers to storefront responses', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('deletes a brand logo file when the brand is deleted', function () {
    Storage::fake('public');
    actingAsAdmin();

    $path = UploadedFile::fake()->image('logo.jpg')->store('brands', 'public');
    $brand = Brand::factory()->create(['logo' => $path]);

    $this->delete(route('admin.brands.destroy', $brand))
        ->assertRedirect(route('admin.brands.index'));

    Storage::disk('public')->assertMissing($path);
    expect($brand->fresh()->trashed())->toBeTrue();
});

it('does not seed the default super admin in production', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->app['env'] = 'production';

    // Call the seeder directly. `db:seed` asks for confirmation in production.
    (new DatabaseSeeder)->run();

    expect(User::query()->where('email', 'super@example.com')->exists())->toBeFalse();

    $this->app['env'] = 'testing';
});
