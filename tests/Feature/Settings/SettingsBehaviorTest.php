<?php

namespace Tests\Feature\Settings;

use App\Models\ActivityEvent;
use App\Models\User;
use App\Notifications\NewFollower;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Settings saved through the settings endpoints change behaviour elsewhere in the app.
 */
class SettingsBehaviorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_private_profile_is_hidden_from_discovery_and_its_page_is_forbidden_to_others(): void
    {
        $artist = User::factory()->create(['name' => 'Hidden Hana']);
        $viewer = User::factory()->create();

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload(['is_public' => null]))
            ->assertOk();

        $this->actingAs($viewer)
            ->get(route('artists.index'))
            ->assertOk()
            ->assertViewHas('artists', fn ($artists) => ! $artists->getCollection()->contains($artist))
            ->assertDontSee('Hidden Hana');

        $this->actingAs($viewer)
            ->get(route('explore', ['type' => 'artists']))
            ->assertOk()
            ->assertViewHas('results', fn ($results) => ! $results->getCollection()->contains($artist));

        $this->actingAs($viewer)->get(route('artists.show', $artist))->assertForbidden();
        $this->actingAs($artist)->get(route('artists.show', $artist))->assertOk();
    }

    public function test_guests_cannot_open_a_private_profile(): void
    {
        $artist = User::factory()->create();

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload(['is_public' => null]))
            ->assertOk();

        auth()->logout();

        $this->get(route('artists.show', $artist))->assertForbidden();
    }

    public function test_a_public_profile_stays_discoverable_after_saving_privacy(): void
    {
        $artist = User::factory()->create(['name' => 'Visible Vera']);

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload())
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee('Visible Vera');
    }

    public function test_turning_off_follower_notifications_stores_no_notification_when_followed(): void
    {
        $artist = User::factory()->create();
        $fan = User::factory()->create();

        $this->actingAs($artist)
            ->putJson(route('settings.preferences'), ['notify_messages' => '1', 'email_notifications' => '1'])
            ->assertOk();

        $this->actingAs($fan)
            ->postJson(route('artists.follow', $artist))
            ->assertOk()
            ->assertJson(['following' => true]);

        $this->assertTrue($fan->fresh()->isFollowing($artist));
        $this->assertSame(0, $artist->notifications()->count());
    }

    public function test_follower_notifications_are_stored_while_the_preference_is_on(): void
    {
        $artist = User::factory()->create();
        $fan = User::factory()->create();

        $this->actingAs($artist)
            ->putJson(route('settings.preferences'), ['notify_followers' => '1'])
            ->assertOk();

        $this->actingAs($fan)->postJson(route('artists.follow', $artist))->assertOk();

        $this->assertSame(1, $artist->notifications()->where('type', NewFollower::class)->count());
    }

    public function test_restricting_messages_blocks_strangers_but_allows_people_the_user_follows(): void
    {
        $artist = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $artist->following()->attach($friend->id, ['created_at' => now()]);

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload(['allow_messages_from_anyone' => null]))
            ->assertOk();

        $this->actingAs($stranger)
            ->postJson(route('messages.start', $artist))
            ->assertForbidden();

        $this->assertSame(0, $stranger->conversations()->count());

        $this->actingAs($friend)
            ->postJson(route('messages.start', $artist))
            ->assertOk()
            ->assertJsonStructure(['redirect']);

        $this->assertSame(1, $friend->conversations()->count());
    }

    public function test_allowing_messages_from_anyone_lets_strangers_start_a_conversation(): void
    {
        $artist = User::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload())
            ->assertOk();

        $this->actingAs($stranger)
            ->postJson(route('messages.start', $artist))
            ->assertOk();
    }

    public function test_hiding_activity_removes_shared_activity_from_profiles_and_follower_feeds(): void
    {
        $artist = User::factory()->create();
        $follower = User::factory()->create();
        $follower->following()->attach($artist->id, ['created_at' => now()]);
        ActivityEvent::create([
            'user_id' => $artist->id,
            'type' => 'portfolio.created',
            'data' => ['title' => 'Shared Sunset Painting', 'url' => $artist->profileUrl()],
            'is_public' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($follower)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Shared Sunset Painting');

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload(['show_activity' => null]))
            ->assertOk();

        $this->assertFalse($artist->settings()->first()->show_activity);

        $this->actingAs($follower)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activity', fn ($activity) => $activity->isEmpty())
            ->assertDontSee('Shared Sunset Painting');

        $this->actingAs($follower)
            ->get(route('artists.show', ['user' => $artist, 'tab' => 'activity']))
            ->assertOk()
            ->assertViewHas('activityVisible', false)
            ->assertViewHas('activity', fn ($activity) => $activity->isEmpty())
            ->assertDontSee('Shared Sunset Painting');
    }

    public function test_new_activity_is_not_shared_while_activity_is_hidden(): void
    {
        $artist = User::factory()->create();
        $followed = User::factory()->create();

        $this->actingAs($artist)
            ->putJson(route('settings.privacy'), $this->privacyPayload(['show_activity' => null]))
            ->assertOk();

        $this->actingAs($artist)->postJson(route('artists.follow', $followed))->assertOk();

        $event = $artist->activityEvents()->where('type', 'user.followed')->sole();
        $this->assertFalse($event->is_public);
    }

    /**
     * A privacy form submission with every toggle on, minus any key overridden with null.
     *
     * @param  array<string, string|null>  $overrides
     * @return array<string, string>
     */
    private function privacyPayload(array $overrides = []): array
    {
        return array_filter([
            'is_public' => '1',
            'allow_messages_from_anyone' => '1',
            'show_activity' => '1',
            'open_to_collaboration' => '1',
            'commission_status' => 'open',
            ...$overrides,
        ], fn (?string $value) => $value !== null);
    }
}
