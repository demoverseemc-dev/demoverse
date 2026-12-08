<?php

namespace Tests\Feature\Messaging;

use App\Models\User;
use App\Notifications\NewFollower;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Store a database notification for the user, shaped like PlatformNotification::toArray().
     *
     * @param  array<string, mixed>  $data
     */
    private function storedNotification(User $user, array $data = [], bool $read = false, ?string $createdAt = null): DatabaseNotification
    {
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => NewFollower::class,
            'data' => $data + [
                'kind' => 'followers',
                'title' => 'Someone started following you',
                'body' => '@someone is now following your work.',
                'url' => '/artists/someone',
                'icon' => 'user-plus',
                'actor' => null,
            ],
            'read_at' => $read ? now() : null,
        ]);

        if ($createdAt !== null) {
            $notification->forceFill(['created_at' => $createdAt])->save();
        }

        return $notification;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->getJson(route('notifications.feed'))->assertUnauthorized();
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
    }

    public function test_all_tab_lists_read_and_unread_notifications_by_default(): void
    {
        $user = User::factory()->create();
        $this->storedNotification($user, ['title' => 'Unread ping']);
        $this->storedNotification($user, ['title' => 'Old news'], read: true);

        $response = $this->actingAs($user)->get(route('notifications.index'))->assertOk();

        $this->assertSame('all', $response->viewData('tab'));
        $this->assertSame(1, $response->viewData('unreadCount'));
        $this->assertEqualsCanonicalizing(['Unread ping', 'Old news'], collect($response->viewData('all')->items())->pluck('title')->all());
        $response->assertSee('Unread ping')->assertSee('Old news')->assertSee('Unread (1)');
    }

    public function test_unread_tab_lists_only_unread_notifications(): void
    {
        $user = User::factory()->create();
        $this->storedNotification($user, ['title' => 'Unread ping']);
        $this->storedNotification($user, ['title' => 'Old news'], read: true);

        $response = $this->actingAs($user)->get(route('notifications.index', ['tab' => 'unread']))->assertOk();

        $this->assertSame('unread', $response->viewData('tab'));
        $this->assertSame(['Unread ping'], collect($response->viewData('unread')->items())->pluck('title')->all());
    }

    public function test_unknown_tab_falls_back_to_all(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index', ['tab' => 'bogus']))
            ->assertOk()
            ->assertViewHas('tab', 'all')
            ->assertSee('No notifications yet');
    }

    public function test_page_never_lists_other_users_notifications(): void
    {
        $user = User::factory()->create();
        $this->storedNotification(User::factory()->create(), ['title' => 'Someone elses secret']);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewHas('unreadCount', 0)
            ->assertDontSee('Someone elses secret');
    }

    public function test_feed_returns_unread_count_and_latest_items_for_the_bell(): void
    {
        $user = User::factory()->create();
        $this->storedNotification(User::factory()->create(), ['title' => 'Not mine']);
        $this->storedNotification($user, ['title' => 'Older'], read: true, createdAt: now()->subDay()->toDateTimeString());
        $newest = $this->storedNotification($user, [
            'title' => 'Newest',
            'actor' => ['name' => 'Mika Hoshino', 'username' => 'mika', 'avatar' => null],
        ]);

        $this->actingAs($user)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonStructure([
                'unread_count',
                'items' => [['id', 'title', 'body', 'url', 'icon', 'actor', 'read', 'time_human', 'time_iso']],
            ])
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.id', $newest->id)
            ->assertJsonPath('items.0.title', 'Newest')
            ->assertJsonPath('items.0.read', false)
            ->assertJsonPath('items.0.icon', 'user-plus')
            ->assertJsonPath('items.0.actor', ['name' => 'Mika Hoshino', 'username' => 'mika', 'avatar' => null, 'initials' => 'MH', 'premium' => false])
            ->assertJsonPath('items.1.title', 'Older')
            ->assertJsonPath('items.1.read', true);
    }

    public function test_feed_is_limited_to_the_latest_eight_items(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 10) as $index) {
            $this->storedNotification($user, ['title' => "Ping $index"], createdAt: now()->subMinutes(20 - $index)->toDateTimeString());
        }

        $this->actingAs($user)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_count', 10)
            ->assertJsonCount(8, 'items')
            ->assertJsonPath('items.0.title', 'Ping 10');
    }

    public function test_feed_neutralises_off_site_links_and_unknown_icons(): void
    {
        $user = User::factory()->create();
        $this->storedNotification($user, ['url' => 'https://evil.example/phish', 'icon' => 'skull']);

        $this->actingAs($user)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('items.0.url', route('notifications.index'))
            ->assertJsonPath('items.0.icon', 'bell');
    }

    public function test_real_follower_notification_appears_in_the_feed(): void
    {
        $artist = User::factory()->create();
        $fan = User::factory()->create(['name' => 'Rin Aoki']);

        $artist->notify(new NewFollower($fan));

        $this->actingAs($artist)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.title', 'Rin Aoki started following you')
            ->assertJsonPath('items.0.url', route('artists.show', $fan, false))
            ->assertJsonPath('items.0.actor.username', $fan->username);
    }

    public function test_reading_own_notification_over_ajax_returns_its_redirect(): void
    {
        $user = User::factory()->create();
        $notification = $this->storedNotification($user, ['url' => '/projects/neon-city']);

        $this->actingAs($user)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJson(['message' => 'Marked as read', 'redirect' => '/projects/neon-city', 'done' => false]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_reading_own_notification_with_a_classic_form_redirects_to_its_link(): void
    {
        $user = User::factory()->create();
        $notification = $this->storedNotification($user, ['url' => '/projects/neon-city']);

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect('/projects/neon-city');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_reading_a_notification_with_an_off_site_link_stays_on_the_notifications_page(): void
    {
        $user = User::factory()->create();
        $notification = $this->storedNotification($user, ['url' => '//evil.example/phish']);

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));
    }

    public function test_another_users_notification_cannot_be_read(): void
    {
        $owner = User::factory()->create();
        $notification = $this->storedNotification($owner);

        $this->actingAs(User::factory()->create())
            ->postJson(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_read_all_marks_only_the_users_own_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $mine = [$this->storedNotification($user), $this->storedNotification($user)];
        $theirs = $this->storedNotification(User::factory()->create());

        $this->actingAs($user)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson(['message' => 'All caught up', 'redirect' => null, 'unread_count' => 0]);

        foreach ($mine as $notification) {
            $this->assertNotNull($notification->fresh()->read_at);
        }
        $this->assertNull($theirs->fresh()->read_at);

        $this->getJson(route('notifications.feed'))->assertJsonPath('unread_count', 0);
    }

    public function test_read_all_with_a_classic_form_redirects_back(): void
    {
        $user = User::factory()->create();
        $this->storedNotification($user);

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success', 'All caught up');

        $this->assertSame(0, $user->unreadNotifications()->count());
    }
}
