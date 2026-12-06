<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base class for persistent in-app notifications.
 *
 * Every notification is stored in the `notifications` table (database channel).
 * It is only sent when the recipient's preference for its kind is on, and it is
 * also emailed when the recipient has email notifications enabled.
 *
 * Stored payload shape (read by the notification bell and page):
 *   ['kind', 'title', 'body', 'url', 'icon', 'actor' => ['name', 'username', 'avatar']]
 */
abstract class PlatformNotification extends Notification
{
    /**
     * Preference key: followers | collaboration | commissions | messages.
     */
    abstract public function preference(): string;

    abstract public function title(): string;

    abstract public function body(): string;

    abstract public function url(): string;

    public function icon(): string
    {
        return 'bell';
    }

    public function actor(): ?User
    {
        return null;
    }

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        if (! $notifiable->wantsNotification($this->preference())) {
            return [];
        }

        $channels = ['database'];

        if ($notifiable->settings->email_notifications && $notifiable->hasVerifiedEmail()) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        $actor = $this->actor();

        return [
            'kind' => $this->preference(),
            'title' => $this->title(),
            'body' => $this->body(),
            // Stored as a relative path so in-app links work on any host; emails use the absolute url().
            'url' => $this->relativeUrl(),
            'icon' => $this->icon(),
            'actor' => $actor ? [
                'name' => $actor->name,
                'username' => $actor->username,
                'avatar' => $actor->avatarUrl(),
            ] : null,
        ];
    }

    /**
     * The url() as a site-relative path (path + query + fragment).
     */
    public function relativeUrl(): string
    {
        $url = $this->url();
        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        $query = parse_url($url, PHP_URL_QUERY);
        $fragment = parse_url($url, PHP_URL_FRAGMENT);

        return $path.($query ? '?'.$query : '').($fragment ? '#'.$fragment : '');
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting('Hi '.$notifiable->name.',')
            ->line($this->body())
            ->action('Open '.config('demoverse.brand'), $this->url())
            ->line('You can change which emails you receive in Settings → Notifications.');
    }
}
