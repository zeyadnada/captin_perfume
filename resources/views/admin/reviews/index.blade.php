@extends('layouts.admin', ['title' => __('admin.reviews.title')])

@section('content')
    <x-page-header :title="__('admin.reviews.title')" :subtitle="__('admin.reviews.index_subtitle')" />

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin.common.close') }}"></button>
        </div>
    @endif

    <div class="au-card m-b-30">
        <div class="au-card-inner">
            <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-3 align-items-end mb-4 p-3 rounded bg-light">
                <div class="col-md-6">
                    <label class="form-label" for="search">{{ __('admin.common.search') }}</label>
                    <input class="au-input" id="search" name="search" value="{{ request('search') }}" placeholder="{{ __('admin.reviews.search_placeholder') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">{{ __('admin.common.status') }}</label>
                    <select class="au-input" id="status" name="status">
                        <option value="">{{ __('admin.common.all_statuses') }}</option>
                        <option value="pending" @selected(request('status') === 'pending')>{{ __('admin.reviews.pending') }}</option>
                        <option value="approved" @selected(request('status') === 'approved')>{{ __('admin.reviews.approved') }}</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" type="submit">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        {{ __('admin.common.filter') }}
                    </button>
                    <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" aria-label="{{ __('admin.common.reset_filters') }}">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-data2">
                    <thead>
                        <tr>
                            <th>{{ __('admin.common.product') }}</th>
                            <th>{{ __('admin.reviews.author') }}</th>
                            <th>{{ __('admin.reviews.rating') }}</th>
                            <th>{{ __('admin.common.status') }}</th>
                            <th>{{ __('admin.common.created') }}</th>
                            <th class="text-end">{{ __('admin.common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reviews as $review)
                            <tr>
                                <td>{{ $review->product?->name ?? __('admin.common.not_assigned') }}</td>
                                <td>
                                    <strong>{{ $review->author_name }}</strong>
                                    @if ($review->user)
                                        <div class="text-muted small">{{ $review->user->email }}</div>
                                    @endif
                                </td>
                                <td>{{ $review->rating }} / 5</td>
                                <td>
                                    <span class="{{ $review->is_approved ? 'status--process' : 'status--denied' }}">
                                        {{ $review->is_approved ? __('admin.reviews.approved') : __('admin.reviews.pending') }}
                                    </span>
                                </td>
                                <td>{{ $review->created_at?->format('M j, Y g:i A') }}</td>
                                <td class="text-end">
                                    <div class="table-data-feature">
                                        @can('view', $review)
                                            <a href="{{ route('admin.reviews.show', $review) }}" class="btn btn-secondary btn-sm d-inline-flex align-items-center justify-content-center p-0" style="width: 34px; height: 34px;" aria-label="{{ __('admin.common.view_named', ['name' => $review->author_name]) }}">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </a>
                                        @endcan
                                        @can('delete', $review)
                                            <button class="btn btn-danger btn-sm delete-review-trigger d-inline-flex align-items-center justify-content-center p-0" style="width: 34px; height: 34px;" type="button" data-confirm-text="{{ __('admin.common.confirm_delete_named', ['name' => $review->author_name]) }}" data-delete-url="{{ route('admin.reviews.destroy', $review) }}" aria-label="{{ __('admin.common.delete_named', ['name' => $review->author_name]) }}">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">{{ __('admin.reviews.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $reviews->links() }}
            </div>
        </div>
    </div>

    <form id="delete-review-form" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>

    @push('scripts')
        <script>
            document.querySelectorAll('.delete-review-trigger').forEach(button => {
                button.addEventListener('click', async () => {
                    const { isConfirmed } = await Swal.fire({
                        title: @json(__('admin.reviews.confirm_delete_title')),
                        text: button.dataset.confirmText,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: @json(__('admin.common.confirm_delete_button')),
                        confirmButtonColor: '#dc3545'
                    });

                    if (isConfirmed) {
                        document.getElementById('delete-review-form').action = button.dataset.deleteUrl;
                        document.getElementById('delete-review-form').submit();
                    }
                });
            });
        </script>
    @endpush
@endsection
