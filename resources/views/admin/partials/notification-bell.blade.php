@php
    $icons = [
        'order' => ['fa-bag-shopping', 'bg-c1'],
        'review' => ['fa-star', 'bg-c2'],
        'stock' => ['fa-boxes-stacked', 'bg-c3'],
    ];
@endphp
<div class="noti-wrap">
    <div class="noti__item js-item-menu" role="button" tabindex="0" aria-haspopup="true" aria-label="{{ __('admin.notifications.menu') }} ({{ __('admin.notifications.unread_count', ['count' => $bellUnreadCount]) }})">
        <i class="fa-solid fa-bell" aria-hidden="true"></i>
        @if ($bellUnreadCount > 0)
            <span class="quantity">{{ $bellUnreadCount > 99 ? '99+' : $bellUnreadCount }}</span>
        @endif
        <div class="notifi-dropdown js-dropdown">
            <div class="notifi__title">
                <p>{{ __('admin.notifications.unread_count', ['count' => $bellUnreadCount]) }}</p>
                @if ($bellUnreadCount > 0)
                    <form method="post" action="{{ route('admin.notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="notifi__mark-all">{{ __('admin.notifications.mark_all_read') }}</button>
                    </form>
                @endif
            </div>
            @forelse ($bellNotifications as $notification)
                @php([$icon, $tone] = $icons[$notification->data['kind'] ?? ''] ?? ['fa-bell', 'bg-c4'])
                <form method="post" action="{{ route('admin.notifications.open', $notification->id) }}">
                    @csrf
                    <button type="submit" class="notifi__item{{ $notification->unread() ? ' is-unread' : '' }}">
                        <span class="{{ $tone }} img-cir img-40"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                        <span class="content">
                            <span class="notifi__heading">{{ \App\Notifications\StoreNotification::text($notification, 'title') }}</span>
                            <span class="notifi__body">{{ \App\Notifications\StoreNotification::text($notification, 'body') }}</span>
                            <span class="date">{{ $notification->created_at?->locale(app()->getLocale())->diffForHumans() }}</span>
                        </span>
                    </button>
                </form>
            @empty
                <div class="notifi__item">
                    <div class="content"><p>{{ __('admin.notifications.empty') }}</p></div>
                </div>
            @endforelse
            <div class="notifi__footer"><a href="{{ route('admin.notifications.index') }}">{{ __('admin.notifications.all') }}</a></div>
        </div>
    </div>
</div>
