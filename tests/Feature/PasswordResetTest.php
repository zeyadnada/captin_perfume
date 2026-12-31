<?php

use App\Enums\Role;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('shows the storefront forgot password page', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee(__('storefront.auth.forgot_title'));
});

it('sends a storefront reset link without revealing whether the email exists', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'customer@example.com']);

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'customer@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPasswordNotification::class);

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'missing@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'));
});

it('resets a customer password and sends them to storefront login', function () {
    $user = User::factory()->create([
        'email' => 'customer@example.com',
        'password' => 'password',
    ]);

    $token = Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'customer@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('passwords.reset'));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

it('shows the admin forgot password page', function () {
    $this->get(route('admin.password.request'))
        ->assertOk()
        ->assertSee(__('admin.auth.forgot_title'));
});

it('sends a staff reset notification from the admin form', function () {
    Notification::fake();
    $this->seed(RolePermissionSeeder::class);

    $user = User::factory()->create(['email' => 'staff@example.com']);
    $user->assignRole(Role::Admin);

    $this->from(route('admin.password.request'))
        ->post(route('admin.password.email'), ['email' => 'staff@example.com'])
        ->assertRedirect(route('admin.password.request'))
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('resets a staff password and sends them to admin login', function () {
    $this->seed(RolePermissionSeeder::class);

    $user = User::factory()->create([
        'email' => 'staff@example.com',
        'password' => 'password',
    ]);
    $user->assignRole(Role::Admin);

    $token = Password::createToken($user);

    $this->post(route('admin.password.update'), [
        'token' => $token,
        'email' => 'staff@example.com',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('status', __('passwords.reset'));

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});
