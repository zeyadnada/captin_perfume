@extends('layouts.storefront-account')

@section('account-breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ __('storefront.notifications.breadcrumb') }}</li>
@endsection

@section('account-content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h3 class="mb-1">{{ __('storefront.notifications.title') }}</h3>
            <p class="text-muted mb-0">{{ __('storefront.notifications.subtitle') }}</p>
        </div>
        @if ($unreadCount > 0)
            <form method="post" action="{{ route('account.notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    {{ __('storefront.notifications.mark_all_read') }}
                </button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <div class="border rounded-3 p-4 p-md-5 bg-white text-center">
            <p class="mb-0">{{ __('storefront.notifications.empty') }}</p>
        </div>
    @else
        <div class="d-grid gap-3">
            @foreach ($notifications as $notification)
                <div class="border rounded-3 p-3 p-md-4 bg-white d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="flex-grow-1">
                        <h6 class="mb-1">
                            {{ \App\Notifications\StoreNotification::text($notification, 'title') }}
                            @if ($notification->unread())
                                <span class="badge rounded-pill text-bg-danger ms-1">{{ __('storefront.notifications.unread') }}</span>
                            @endif
                        </h6>
                        <p class="mb-1">{{ \App\Notifications\StoreNotification::text($notification, 'body') }}</p>
                        <small class="text-muted">{{ $notification->created_at?->locale(app()->getLocale())->diffForHumans() }}</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($notification->unread())
                            <form method="post" action="{{ route('account.notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                    {{ __('storefront.notifications.mark_read') }}
                                </button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('account.notifications.open', $notification->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-teal btn-sm rounded-pill text-uppercase px-3">
                                {{ __('storefront.notifications.open') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
@endsection
