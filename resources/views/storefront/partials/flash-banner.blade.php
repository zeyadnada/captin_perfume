@php
    $flashMessage = null;
    $flashType = 'success';

    if (session('error')) {
        $flashMessage = session('error');
        $flashType = 'error';
    } elseif (session('success') || session('status')) {
        $flashMessage = session('success') ?? session('status');
        $flashType = 'success';
    }
@endphp

@if ($flashMessage)
    <div x-data="{ isOpen: true }">
        <div
            class="t_header fs-13 d-flex align-items-center {{ $flashType === 'error' ? 'flash-error' : 'flash-success' }}"
            role="status"
            x-bind:class="{ 'd-none': !isOpen }"
        >
            <div class="container-fluid">
                <div class="d-flex gap-2">
                    <div class="col text-center text-white">
                        {{ $flashMessage }}
                    </div>
                    <div class="col-auto mt-2 mt-md-0">
                        <a href="#" class="h_banner_close text-white" x-on:click.prevent="isOpen = false">close</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
