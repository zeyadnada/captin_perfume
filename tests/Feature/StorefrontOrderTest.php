<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

it('redirects guests from order history to customer login', function () {
    $this->get(route('account.orders.index'))
        ->assertRedirect(route('login'));
});

it('lists only the logged-in customer orders', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $own = Order::factory()->forUser($customer)->create([
        'order_number' => 'CP-20261220-OWN001',
    ]);
    $foreign = Order::factory()->forUser($other)->create([
        'order_number' => 'CP-20261220-OTH001',
    ]);
    Order::factory()->create([
        'order_number' => 'CP-20261220-GST001',
    ]);

    $this->actingAs($customer)
        ->get(route('account.orders.index'))
        ->assertOk()
        ->assertSee($own->order_number)
        ->assertDontSee($foreign->order_number)
        ->assertDontSee('CP-20261220-GST001');
});

it('shows a customer their own order detail', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->forUser($customer)->create([
        'order_number' => 'CP-20261220-SHOW01',
        'status' => OrderStatus::Processing,
    ]);

    $this->actingAs($customer)
        ->get(route('account.orders.show', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee(__('storefront.orders.statuses.processing'))
        ->assertSee($order->address_line1);
});

it('hides another customer order from the account history', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $order = Order::factory()->forUser($other)->create();

    $this->actingAs($customer)
        ->get(route('account.orders.show', $order))
        ->assertNotFound();
});

it('links the account page to order history', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('account.show'))
        ->assertOk()
        ->assertSee(route('account.orders.index'), false)
        ->assertSee(__('storefront.orders.breadcrumb'));
});
