<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\StoreNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $this->find($request, $notification);
        $item->markAsRead();

        return redirect(StoreNotification::target($item) ?? route('admin.notifications.index'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $this->find($request, $notification)->markAsRead();

        return back()->with('success', __('admin.flash.notification_read'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('admin.flash.notifications_read'));
    }

    private function find(Request $request, string $id): DatabaseNotification
    {
        // Scoped to the signed-in user, so another user's id returns 404.
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $this->authorize('update', $notification);

        return $notification;
    }
}
