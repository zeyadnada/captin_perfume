<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use App\Support\Cart;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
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

        Gate::policy(Role::class, RolePolicy::class);

        // Share $cart with the storefront layout so header badge + mini-cart
        // work on every page without each controller passing it manually.
        View::composer('layouts.storefront', function ($view): void {
            $view->with('cart', $this->app->make(Cart::class));
        });
    }
}
