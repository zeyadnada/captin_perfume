<?php

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use App\Events\OrderPlaced;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductReview;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusChangedNotification;
use App\Notifications\ReviewApprovedNotification;
use App\Notifications\ReviewSubmittedNotification;
use App\Services\OrderService;
use App\Services\ReviewService;
use App\Support\Cart;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

function notificationStaff(Permission ...$permissions): User
{
    test()->seed(RolePermissionSeeder::class);

    $user = User::factory()->create();

    if ($permissions === []) {
        $user->assignRole(RoleEnum::SuperAdmin);

        return $user;
    }

    $role = Role::create(['name' => 'staff-'.uniqid(), 'guard_name' => 'web']);
    $role->givePermissionTo(array_map(fn (Permission $permission) => $permission->value, $permissions));
    $user->assignRole($role);

    return $user;
}

function notificationOrder(?User $customer, OrderStatus $status = OrderStatus::Pending): Order
{
    $variant = createCheckoutCatalogVariant([], [], ['quantity' => 10, 'reserved_quantity' => 1]);

    $order = Order::factory()->create([
        'user_id' => $customer?->id,
        'status' => $status,
        'email' => $customer?->email ?? 'guest-notify@example.com',
    ]);

    OrderItem::factory()->forVariant($variant)->create(['order_id' => $order->id]);

    return $order;
}

it('emails a guest when their order is placed', function () {
    Notification::fake();
    $variant = createCheckoutCatalogVariant();

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect();

    Notification::assertSentOnDemand(
        OrderPlacedNotification::class,
        fn (OrderPlacedNotification $notification, array $channels, AnonymousNotifiable $notifiable) => $channels === ['mail']
            && $notifiable->routes['mail'] === 'nour@example.com'
            && $notification->toMail($notifiable)->actionUrl === null,
    );
});

it('notifies the customer and order staff when a customer places an order', function () {
    Notification::fake();
    $staff = notificationStaff(Permission::OrdersView);
    $otherStaff = notificationStaff(Permission::BrandsView);
    $customer = User::factory()->create();
    $variant = createCheckoutCatalogVariant();

    $this->actingAs($customer)
        ->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), checkoutPayload(['email' => $customer->email]))
        ->assertRedirect();

    Notification::assertSentTo(
        $customer,
        OrderPlacedNotification::class,
        fn ($notification, array $channels) => $channels === ['mail', 'database'],
    );
    Notification::assertSentTo(
        $staff,
        NewOrderNotification::class,
        fn ($notification, array $channels) => $channels === ['database'],
    );
    Notification::assertNotSentTo($otherStaff, NewOrderNotification::class);
});

it('does not notify when the surrounding transaction rolls back', function () {
    Notification::fake();
    $order = notificationOrder(User::factory()->create());

    try {
        DB::transaction(function () use ($order): void {
            OrderPlaced::dispatch($order);

            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    Notification::assertNothingSent();
});

it('notifies the customer about shipped, delivered, and cancelled orders', function (OrderStatus $from, OrderStatus $to) {
    Notification::fake();
    $customer = User::factory()->create();
    $order = notificationOrder($customer, $from);

    app(OrderService::class)->transition($order, $to);

    Notification::assertSentTo(
        $customer,
        OrderStatusChangedNotification::class,
        fn (OrderStatusChangedNotification $notification, array $channels) => $notification->status === $to
            && $channels === ['mail', 'database'],
    );
})->with([
    'shipped' => [OrderStatus::Processing, OrderStatus::Shipped],
    'delivered' => [OrderStatus::Shipped, OrderStatus::Delivered],
    'cancelled' => [OrderStatus::Pending, OrderStatus::Cancelled],
]);

it('emails guests about status changes and stays quiet on processing', function () {
    Notification::fake();
    $order = notificationOrder(null);
    $orders = app(OrderService::class);

    $orders->transition($order, OrderStatus::Processing);
    Notification::assertNothingSent();

    $orders->transition($order, OrderStatus::Shipped);
    Notification::assertSentOnDemand(
        OrderStatusChangedNotification::class,
        fn ($notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'guest-notify@example.com',
    );
});

it('keeps the locale that was active when the event happened', function () {
    Notification::fake();
    $customer = User::factory()->create();
    $order = notificationOrder($customer);

    app()->setLocale('ar');
    $event = new OrderPlaced($order);
    app()->setLocale('en');

    $restored = unserialize(serialize($event));
    event($restored);

    Notification::assertSentTo($customer, OrderPlacedNotification::class, function ($notification, $channels, $notifiable, $locale) use ($order) {
        return $locale === 'ar'
            && $notification->toMail($notifiable)->subject === __('storefront.notifications.messages.order_placed.title', ['number' => $order->order_number], 'ar');
    });
});

it('notifies review staff when a review is submitted or an approved review is edited', function () {
    Notification::fake();
    $staff = notificationStaff(Permission::ReviewsView);
    $customer = User::factory()->create();
    $order = notificationOrder($customer, OrderStatus::Delivered);
    $product = $order->items()->first()->product;
    $reviews = app(ReviewService::class);

    $review = $reviews->submit($customer, $product, ['rating' => 5, 'body' => 'Lovely scent.']);
    Notification::assertSentToTimes($staff, ReviewSubmittedNotification::class, 1);

    $reviews->update($customer, $review, ['rating' => 4, 'body' => 'Still lovely.']);
    Notification::assertSentToTimes($staff, ReviewSubmittedNotification::class, 1);

    $reviews->approve($review);
    $reviews->update($customer, $review, ['rating' => 5, 'body' => 'Even better.']);
    Notification::assertSentToTimes($staff, ReviewSubmittedNotification::class, 2);
});

it('notifies the customer once when their review is approved', function () {
    Notification::fake();
    $customer = User::factory()->create();
    $review = ProductReview::factory()->forCustomer($customer)->pending()->create();
    $reviews = app(ReviewService::class);

    $reviews->approve($review);
    $reviews->approve($review);

    Notification::assertSentToTimes($customer, ReviewApprovedNotification::class, 1);
    Notification::assertSentTo(
        $customer,
        ReviewApprovedNotification::class,
        fn ($notification, array $channels) => $channels === ['mail', 'database'],
    );
});

it('does not notify the customer when their review is hidden or deleted', function () {
    Notification::fake();
    actingAsAdmin();
    $customer = User::factory()->create();
    $review = ProductReview::factory()->forCustomer($customer)->approved()->create();

    $this->patch(route('admin.reviews.hide', $review))->assertRedirect();
    $this->delete(route('admin.reviews.destroy', $review))->assertRedirect();

    Notification::assertNothingSentTo($customer);
});

it('alerts inventory staff once when checkout crosses the low stock threshold', function () {
    Notification::fake();
    $staff = notificationStaff(Permission::InventoryView);
    $variant = createCheckoutCatalogVariant([], [], ['quantity' => 5, 'low_stock_threshold' => 3]);

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 2]])
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect();

    Notification::assertSentTo(
        $staff,
        LowStockNotification::class,
        fn (LowStockNotification $notification) => $notification->available === 3,
    );

    $this->withSession([Cart::SESSION_KEY => [$variant->id => 1]])
        ->post(route('checkout.store'), checkoutPayload())
        ->assertRedirect();

    Notification::assertSentToTimes($staff, LowStockNotification::class, 1);
});

it('alerts inventory staff after an outgoing movement or a raised threshold', function () {
    Notification::fake();
    $staff = actingAsAdmin();
    $variant = createCheckoutCatalogVariant([], [], ['quantity' => 10, 'low_stock_threshold' => 2]);

    $this->post(route('admin.stock-movements.store'), [
        'variant_id' => $variant->id,
        'type' => 'out',
        'quantity' => 8,
        'reason' => 'Damaged',
    ])->assertRedirect(route('admin.stock-movements.index'));

    Notification::assertSentToTimes($staff, LowStockNotification::class, 1);

    $this->post(route('admin.stock-movements.store'), [
        'variant_id' => $variant->id,
        'type' => 'in',
        'quantity' => 10,
        'reason' => 'Restock',
    ])->assertRedirect(route('admin.stock-movements.index'));

    Notification::assertSentToTimes($staff, LowStockNotification::class, 1);

    $this->put(route('admin.inventory.update', [$variant->product, $variant]), [
        'reserved_quantity' => 0,
        'low_stock_threshold' => 20,
    ])->assertRedirect(route('admin.inventory.index'));

    Notification::assertSentToTimes($staff, LowStockNotification::class, 2);
});

it('stores real inbox rows and lets the customer read them', function () {
    $customer = User::factory()->create();
    $order = notificationOrder($customer);
    $orders = app(OrderService::class);

    OrderPlaced::dispatch($order);
    $orders->transition($order, OrderStatus::Cancelled);

    expect($customer->unreadNotifications()->count())->toBe(2);

    $placed = $customer->notifications()->where('type', OrderPlacedNotification::class)->first();

    $this->actingAs($customer)
        ->get(route('account.notifications.index'))
        ->assertOk()
        ->assertSee(__('storefront.notifications.messages.order_placed.title', ['number' => $order->order_number]));

    $this->post(route('account.notifications.open', $placed->id))
        ->assertRedirect(route('account.orders.show', $order));

    expect($placed->fresh()->read())->toBeTrue();

    $this->patch(route('account.notifications.read-all'))->assertRedirect();

    expect($customer->unreadNotifications()->count())->toBe(0);
});

it('shows the admin bell and lets staff mark notifications read', function () {
    $staff = actingAsAdmin();
    $order = notificationOrder(null);

    OrderPlaced::dispatch($order);
    $notification = $staff->notifications()->first();

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('notifi-dropdown', false)
        ->assertSee(__('admin.notifications.messages.new_order.title', ['number' => $order->order_number]));

    $this->get(route('admin.notifications.index'))->assertOk();

    $this->patch(route('admin.notifications.read', $notification->id))
        ->assertRedirect()
        ->assertSessionHas('success', __('admin.flash.notification_read'));

    expect($notification->fresh()->read())->toBeTrue();

    $this->post(route('admin.notifications.open', $notification->id))
        ->assertRedirect(route('admin.orders.show', $order));
});

it('keeps each inbox private', function () {
    $owner = User::factory()->create();
    OrderPlaced::dispatch(notificationOrder($owner));
    $notification = $owner->notifications()->first();

    $this->get(route('account.notifications.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());

    $this->get(route('account.notifications.index'))
        ->assertOk()
        ->assertSee(__('storefront.notifications.empty'));
    $this->post(route('account.notifications.open', $notification->id))->assertNotFound();
    $this->patch(route('account.notifications.read', $notification->id))->assertNotFound();
    $this->get(route('admin.notifications.index'))->assertForbidden();

    actingAsAdmin();
    $this->patch(route('admin.notifications.read', $notification->id))->assertNotFound();

    expect($notification->fresh()->unread())->toBeTrue();
});
