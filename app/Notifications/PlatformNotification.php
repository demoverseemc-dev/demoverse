<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base class for persistent in-app notifications.
 *
 * Every notification is stored in the `notifications` table (database channel).
 * It is only sent when the recipient's preference for its kind is on, and it is
 * also emailed when the recipient has email notifications enabled.
 *
 * The in-app copy is written immediately (sync connection); the email goes through
 * the queue, so a slow or failing mail provider never delays or breaks the request
 * that triggered it (e.g. a group message notifying every member).
 *
 * Stored payload shape (read by the notification bell and page):
 *   ['kind', 'title', 'body', 'url', 'icon', 'actor' => ['name', 'username', 'avatar']]
 */
abstract class PlatformNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Mail delivery attempts before the job is marked failed.
     */
    public int $tries = 3;

    /**
     * Skip the email quietly when the related record was deleted before the job ran.
     */
    public bool $deleteWhenMissingModels = true;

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

    /**
     * Seconds to wait before retrying a failed email.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    /**
     * The in-app notification is stored during the request; only the email is queued.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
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
