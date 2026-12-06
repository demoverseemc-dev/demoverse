<?php

namespace Tests\Feature\Artists;

use App\Models\ActivityEvent;
use App\Models\User;
use App\Notifications\NewFollower;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_following_returns_json_with_counts_and_notifies_the_artist(): void
    {
        Notification::fake();
        $artist = User::factory()->create(['name' => 'Mika']);
        $fan = User::factory()->create();

        $this->actingAs($fan)
            ->postJson(route('artists.follow', $artist))
            ->assertOk()
            ->assertExactJson([
                'message' => "You're now following Mika",
                'redirect' => null,
                'following' => true,
                'followers_count' => 1,
            ]);

        $this->assertTrue($fan->isFollowing($artist));
        $this->assertNotNull($fan->following()->first()->pivot->created_at);
        Notification::assertSentTo($artist, NewFollower::class, fn (NewFollower $n) => $n->follower->is($fan));
        $this->assertDatabaseHas('activity_events', [
            'user_id' => $fan->id,
            'type' => 'user.followed',
            'subject_id' => $artist->id,
        ]);
    }

    public function test_following_again_unfollows(): void
    {
        $artist = User::factory()->create(['name' => 'Mika']);
        $fan = User::factory()->create();
        $fan->following()->attach($artist, ['created_at' => now()]);

        $this->actingAs($fan)
            ->postJson(route('artists.follow', $artist))
            ->assertOk()
            ->assertJson([
                'message' => 'You unfollowed Mika',
                'following' => false,
                'followers_count' => 0,
            ]);

        $this->assertFalse($fan->isFollowing($artist));
    }

    public function test_refollowing_within_an_hour_does_not_duplicate_notifications_or_activity(): void
    {
        $artist = User::factory()->create();
        $fan = User::factory()->create();

        $this->actingAs($fan);
        $this->postJson(route('artists.follow', $artist))->assertJson(['following' => true]);
        $this->postJson(route('artists.follow', $artist))->assertJson(['following' => false]);
        $this->postJson(route('artists.follow', $artist))->assertJson(['following' => true]);

        $this->assertSame(1, $artist->notifications()->where('type', NewFollower::class)->count());
        $this->assertSame(1, ActivityEvent::where('type', 'user.followed')->count());

        $this->travel(2)->hours();
        $this->postJson(route('artists.follow', $artist))->assertJson(['following' => false]);
        $this->postJson(route('artists.follow', $artist))->assertJson(['following' => true]);

        $this->assertSame(2, $artist->notifications()->where('type', NewFollower::class)->count());
    }

    public function test_users_cannot_follow_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('artists.follow', $user))->assertForbidden();
        $this->assertSame(0, $user->following()->count());
    }

    public function test_private_profiles_cannot_be_followed(): void
    {
        $artist = User::factory()->privateProfile()->create();

        $this->actingAs(User::factory()->create())->postJson(route('artists.follow', $artist))->assertForbidden();
    }

    public function test_guests_must_sign_in_to_follow(): void
    {
        $artist = User::factory()->create();

        $this->post(route('artists.follow', $artist))->assertRedirect(route('login'));
        $this->postJson(route('artists.follow', $artist))->assertUnauthorized();
    }

    public function test_non_ajax_follow_redirects_back_with_a_flash_message(): void
    {
        $artist = User::factory()->create(['name' => 'Mika']);

        $this->actingAs(User::factory()->create())
            ->from(route('artists.show', $artist))
            ->post(route('artists.follow', $artist))
            ->assertRedirect(route('artists.show', $artist))
            ->assertSessionHas('success', "You're now following Mika");
    }

    public function test_follow_button_reflects_current_state_on_profile(): void
    {
        $artist = User::factory()->create();
        $fan = User::factory()->create();
        $fan->following()->attach($artist, ['created_at' => now()]);

        $this->actingAs($fan)
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee(route('artists.follow', $artist))
            ->assertSee('Following');
    }
}
