<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Password-reset email for the shared users table.
 *
 * Staff and customers use the same broker because they share one table.
 * The link target changes so a staff reset stays on the admin login flow.
 */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('passwords.mail.subject'))
            ->line(__('passwords.mail.intro'))
            ->action(__('passwords.mail.action'), $this->resetUrl($notifiable))
            ->line(__('passwords.mail.expire', ['count' => $expire]))
            ->line(__('passwords.mail.ignore'));
    }

    /**
     * Staff reset on the admin form. Customers reset on the storefront form.
     *
     * @param  mixed  $notifiable
     */
    protected function resetUrl($notifiable): string
    {
        $route = $notifiable->isStaff() ? 'admin.password.reset' : 'password.reset';

        return url(route($route, [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
