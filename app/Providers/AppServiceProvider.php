<?php

namespace App\Providers;

use App\Policies\NotificationPolicy;
use App\Policies\RolePolicy;
use App\Support\Cart;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One Cart instance per request, injected into controllers / Form Requests.
        // Uses the session store so add/remove/content share the same bag.
        $this->app->singleton(Cart::class, function ($app): Cart {
            return new Cart($app['session.store']);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Keep the documented minimum length in one place for register, reset,
        // profile updates, and admin user forms.
        Password::defaults(fn (): Password => Password::min(8));

        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);

        // Admin header bell on every dashboard page.
        View::composer('admin.partials.notification-bell', function ($view): void {
            $user = auth()->user();

            $view->with([
                'bellNotifications' => $user->notifications()->limit(5)->get(),
                'bellUnreadCount' => $user->unreadNotifications()->count(),
            ]);
        });

        View::composer('storefront.account.partials.nav', function ($view): void {
            $view->with('accountUnreadNotifications', auth()->user()->unreadNotifications()->count());
        });

        // Share $cart with the storefront layout so header badge + mini-cart
        // work on every page without each controller passing it manually.
        View::composer('layouts.storefront', function ($view): void {
            $view->with('cart', $this->app->make(Cart::class));
        });
    }
}
