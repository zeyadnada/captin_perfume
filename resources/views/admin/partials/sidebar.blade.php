@php
    use App\Models\Brand;
    use App\Models\Category;
    use App\Models\Coupon;
    use App\Models\Order;
    use App\Models\ProductReview;
    use App\Models\Product;
    use App\Models\ProductVariantStock;
    use App\Models\ProductVariantStockMovement;
    use App\Models\User;
    use Spatie\Permission\Models\Role;

    $administrationActive = request()->routeIs('admin.users.*', 'admin.roles.*');
    $masterDataActive = request()->routeIs('admin.brands.*', 'admin.categories.*', 'admin.products.*');
    $canViewUsers = auth()->user()?->can('viewAny', User::class);
    $canViewRoles = auth()->user()?->can('viewAny', Role::class);
    $showAdministration = $canViewUsers || $canViewRoles;
    $canViewBrands = auth()->user()?->can('viewAny', Brand::class);
    $canViewCategories = auth()->user()?->can('viewAny', Category::class);
    $canViewProducts = auth()->user()?->can('viewAny', Product::class);
    $showMasterData = $canViewBrands || $canViewCategories || $canViewProducts;
@endphp

<aside class="menu-sidebar" id="main-sidebar">
    <div class="logo">
        <a class="logo-link" href="{{ route('admin.dashboard') }}" aria-label="{{ __('admin.nav.app_home_aria', ['app' => config('app.name')]) }}">
            <span class="logo-mark" aria-hidden="true">C</span>
            <span class="logo-text">{{ config('app.name') }}</span>
        </a>
        <button class="sidebar-close js-sidebar-toggle" type="button" aria-label="{{ __('admin.common.close') }}">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>
    <div class="menu-sidebar__content js-scrollbar1">
        <nav class="navbar-sidebar">
            <ul class="list-unstyled navbar__list">
                @can(\App\Enums\Permission::DashboardView->value)
                    <li class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                            <i class="fa-solid fa-gauge-high"></i>{{ __('admin.nav.dashboard') }}
                        </a>
                    </li>
                @endcan

                @can(\App\Enums\Permission::ReportsView->value)
                    <li class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.reports.index') }}" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>
                            <i class="fa-solid fa-chart-column"></i>{{ __('admin.nav.reports') }}
                        </a>
                    </li>
                @endcan

                @if ($showAdministration)
                    <li class="has-sub {{ $administrationActive ? 'active' : '' }}">
                        <a class="js-arrow {{ $administrationActive ? 'open' : '' }}" href="#" @if ($administrationActive) aria-expanded="true" @endif>
                            <i class="fa-solid fa-user-shield"></i>{{ __('admin.nav.administration') }}
                        </a>
                        <ul class="list-unstyled navbar__sub-list js-sub-list" @if ($administrationActive) style="display: block;" @endif>
                            @if ($canViewUsers)
                                <li class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.users.index') }}">{{ __('admin.nav.users') }}</a>
                                </li>
                            @endif
                            @if ($canViewRoles)
                                <li class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.roles.index') }}">{{ __('admin.nav.roles') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                @if ($showMasterData)
                    <li class="has-sub {{ $masterDataActive ? 'active' : '' }}">
                        <a class="js-arrow {{ $masterDataActive ? 'open' : '' }}" href="#" @if ($masterDataActive) aria-expanded="true" @endif>
                            <i class="fa-solid fa-layer-group"></i>{{ __('admin.nav.master_data') }}
                        </a>
                        <ul class="list-unstyled navbar__sub-list js-sub-list" @if ($masterDataActive) style="display: block;" @endif>
                            @if ($canViewBrands)
                                <li class="{{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.brands.index') }}">
                                        {{ __('admin.nav.brands') }}
                                    </a>
                                </li>
                            @endif
                            @if ($canViewCategories)
                                <li class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.categories.index') }}">{{ __('admin.nav.categories') }}</a>
                                </li>
                            @endif
                            @if ($canViewProducts)
                                <li class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                                    <a href="{{ route('admin.products.index') }}">{{ __('admin.nav.products') }}</a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif

                @can('viewAny', ProductVariantStock::class)
                    <li class="{{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.inventory.index') }}">
                            <i class="fa-solid fa-boxes-stacked"></i>{{ __('admin.nav.inventory') }}
                        </a>
                    </li>
                @endcan

                @can('viewAny', ProductVariantStockMovement::class)
                    <li class="{{ request()->routeIs('admin.stock-movements.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.stock-movements.index') }}">
                            <i class="fa-solid fa-arrow-right-arrow-left"></i>{{ __('admin.nav.stock_movements') }}
                        </a>
                    </li>
                @endcan

                {{-- @can calls OrderPolicy::viewAny. Staff need orders.view. --}}
                @can('viewAny', Order::class)
                    <li class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.orders.index') }}" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                            <i class="fa-solid fa-receipt"></i>{{ __('admin.nav.orders') }}
                        </a>
                    </li>
                @endcan

                @can('viewAny', Coupon::class)
                    <li class="{{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.coupons.index') }}" @if (request()->routeIs('admin.coupons.*')) aria-current="page" @endif>
                            <i class="fa-solid fa-ticket"></i>{{ __('admin.nav.coupons') }}
                        </a>
                    </li>
                @endcan

                @can('viewAny', ProductReview::class)
                    <li class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                        <a href="{{ route('admin.reviews.index') }}" @if (request()->routeIs('admin.reviews.*')) aria-current="page" @endif>
                            <i class="fa-solid fa-star"></i>{{ __('admin.nav.reviews') }}
                        </a>
                    </li>
                @endcan
            </ul>
        </nav>
    </div>
</aside>
