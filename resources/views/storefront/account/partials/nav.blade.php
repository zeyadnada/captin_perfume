@php
    $accountNav = [
        [
            'label' => __('storefront.account.profile'),
            'route' => 'account.profile',
            'active' => request()->routeIs('account.show', 'account.profile'),
        ],
        [
            'label' => __('storefront.orders.breadcrumb'),
            'route' => 'account.orders.index',
            'active' => request()->routeIs('account.orders.*'),
        ],
        [
            'label' => __('storefront.addresses.breadcrumb'),
            'route' => 'account.addresses.index',
            'active' => request()->routeIs('account.addresses.*'),
        ],
        [
            'label' => __('storefront.reviews.breadcrumb'),
            'route' => 'account.reviews.index',
            'active' => request()->routeIs('account.reviews.*'),
        ],
        [
            'label' => __('storefront.notifications.breadcrumb'),
            'route' => 'account.notifications.index',
            'active' => request()->routeIs('account.notifications.*'),
            'badge' => $accountUnreadNotifications,
        ],
    ];
@endphp

<nav class="storefront-account-nav border rounded-3 bg-white p-3 p-lg-4" aria-label="{{ __('storefront.account.nav_label') }}">
    <p class="storefront-account-nav__hello fw-medium mb-3">{{ auth()->user()->name }}</p>
    <ul class="list-unstyled mb-0">
        @foreach ($accountNav as $item)
            <li>
                <a
                    href="{{ route($item['route']) }}"
                    class="storefront-account-nav__link {{ $item['active'] ? 'is-active' : '' }}"
                    @if ($item['active']) aria-current="page" @endif
                >
                    {{ $item['label'] }}
                    @if (! empty($item['badge']))
                        <span class="badge rounded-pill text-bg-danger ms-1" aria-label="{{ __('storefront.notifications.unread_count', ['count' => $item['badge']]) }}">{{ $item['badge'] }}</span>
                    @endif
                </a>
            </li>
        @endforeach
        <li class="storefront-account-nav__logout">
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="storefront-account-nav__link storefront-account-nav__logout-btn">
                    {{ __('storefront.nav.logout') }}
                </button>
            </form>
        </li>
    </ul>
</nav>
