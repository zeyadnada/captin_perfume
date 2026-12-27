<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Lang;

/**
 * Shared shape for every store notification.
 *
 * Each subclass describes one message: a translation key, its parameters,
 * and the page the recipient should open.
 */
abstract class StoreNotification extends Notification
{
    public function __construct(string $locale)
    {
        $this->locale($locale);
    }

    /**
     * Translation group that holds `title` and `body`.
     */
    abstract protected function key(): string;

    /**
     * @return array<string, string|int>
     */
    abstract protected function params(): array;

    /**
     * Relative path opened from the inbox.
     */
    abstract protected function url(): string;

    abstract protected function kind(): string;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $params = $this->params();

        return [
            'kind' => $this->kind(),
            'title' => $this->line('title'),
            'body' => $this->line('body'),
            'url' => $this->url(),
            // Kept so the inbox can re-render in the viewer's current language.
            'key' => $this->key(),
            'params' => $params,
        ];
    }

    /**
     * Read a stored inbox message in the viewer's current locale.
     */
    public static function text(DatabaseNotification $notification, string $part): string
    {
        $data = $notification->data;

        if (isset($data['key']) && Lang::has($data['key'].'.'.$part)) {
            return __($data['key'].'.'.$part, $data['params'] ?? []);
        }

        return (string) ($data[$part] ?? '');
    }

    /**
     * Only follow local paths stored in the payload.
     */
    public static function target(DatabaseNotification $notification): ?string
    {
        $url = $notification->data['url'] ?? null;

        return is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : null;
    }

    protected function line(string $part): string
    {
        return __($this->key().'.'.$part, $this->params(), $this->locale);
    }

    /**
     * @return list<string>
     */
    protected function customerChannels(object $notifiable): array
    {
        // Guests arrive as AnonymousNotifiable and have no inbox.
        return $notifiable instanceof User ? ['mail', 'database'] : ['mail'];
    }

    /**
     * @param  list<string>  $details
     */
    protected function customerMail(object $notifiable, string $name, string $actionLabel, array $details = []): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->line('title'))
            ->greeting(__('storefront.notifications.mail.greeting', ['name' => $name], $this->locale))
            ->line($this->line('body'));

        foreach ($details as $detail) {
            $mail->line($detail);
        }

        if (! $notifiable instanceof AnonymousNotifiable) {
            $mail->action(__($actionLabel, [], $this->locale), url($this->url()));
        }

        return $mail;
    }
}
