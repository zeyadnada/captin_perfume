@extends('layouts.admin', ['title' => __('admin.notifications.title')])

@section('content')
    <x-page-header :title="__('admin.notifications.title')" :subtitle="__('admin.notifications.index_subtitle')">
        @if ($unreadCount > 0)
            <x-slot:actions>
                <form method="post" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-check-double" aria-hidden="true"></i> {{ __('admin.notifications.mark_all_read') }}
                    </button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            <div class="table-responsive">
                <table class="table table-data2">
                    <thead>
                        <tr>
                            <th>{{ __('admin.notifications.notification') }}</th>
                            <th>{{ __('admin.common.status') }}</th>
                            <th>{{ __('admin.notifications.received_at') }}</th>
                            <th class="text-end">{{ __('admin.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($notifications as $notification)
                            <tr>
                                <td>
                                    <strong>{{ \App\Notifications\StoreNotification::text($notification, 'title') }}</strong>
                                    <div class="text-muted small">{{ \App\Notifications\StoreNotification::text($notification, 'body') }}</div>
                                </td>
                                <td>
                                    @if ($notification->unread())
                                        <span class="status--process">{{ __('admin.notifications.unread') }}</span>
                                    @else
                                        <span class="text-muted">{{ __('admin.notifications.read') }}</span>
                                    @endif
                                </td>
                                <td>{{ $notification->created_at?->format('M j, Y g:i A') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        @if ($notification->unread())
                                            <form method="post" action="{{ route('admin.notifications.read', $notification->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('admin.notifications.mark_read') }}</button>
                                            </form>
                                        @endif
                                        <form method="post" action="{{ route('admin.notifications.open', $notification->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm">{{ __('admin.notifications.open') }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">{{ __('admin.notifications.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $notifications->links() }}</div>
        </div>
    </div>
@endsection
