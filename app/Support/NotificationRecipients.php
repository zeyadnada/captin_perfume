<?php

namespace App\Support;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class NotificationRecipients
{
    /**
     * Staff users whose roles grant the given permission.
     *
     * @return Collection<int, User>
     */
    public function staff(Permission $permission): Collection
    {
        try {
            return User::permission($permission->value)
                ->whereHas('roles')
                ->get();
        } catch (PermissionDoesNotExist) {
            // Permissions are not seeded yet, so nobody can receive this.
            return new Collection;
        }
    }

    public function notifyStaff(Permission $permission, Notification $notification): void
    {
        $staff = $this->staff($permission);

        if ($staff->isNotEmpty()) {
            Notifier::send($staff, $notification);
        }
    }

    /**
     * Account orders notify the user. Guest orders only have the email
     * snapshotted at checkout, so they use an on-demand mail route.
     */
    public function notifyOrderCustomer(Order $order, Notification $notification): void
    {
        $customer = $order->user;

        if ($customer !== null) {
            $customer->notify($notification);

            return;
        }

        Notifier::route('mail', $order->email)->notify($notification);
    }
}
