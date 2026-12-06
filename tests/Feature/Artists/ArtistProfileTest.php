<?php

namespace Tests\Feature\Artists;

use App\Models\ActivityEvent;
use App\Models\CommissionOffering;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shows_real_counts(): void
    {
        $artist = User::factory()->create();
        PortfolioItem::factory()->for($artist)->count(3)->create();
        PortfolioItem::factory()->for($artist)->create(['is_public' => false]);
        Project::factory()->published()->create(['user_id' => $artist->id]);
        Project::factory()->create(['user_id' => $artist->id]); // draft: not counted
        Project::factory()->published()->private()->create(['user_id' => $artist->id]); // private: not counted
        $joined = Project::factory()->published()->create();
        $joined->members()->attach($artist, ['role' => 'member', 'joined_at' => now()]);

        User::factory()->count(5)->create()->each(fn (User $fan) => $fan->following()->attach($artist, ['created_at' => now()]));
        $artist->following()->attach(User::factory()->count(2)->create(), ['created_at' => now()]);

        $response = $this->get(route('artists.show', $artist))->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(['portfolio' => 3, 'projects' => 2, 'followers' => 5, 'following' => 2], $stats);
    }

    public function test_owner_counts_include_their_private_artwork(): void
    {
        $artist = User::factory()->create();
        PortfolioItem::factory()->for($artist)->count(2)->create();
        PortfolioItem::factory()->for($artist)->create(['is_public' => false, 'title' => 'My Hidden Sketch']);

        $response = $this->actingAs($artist)->get(route('artists.show', $artist))->assertOk();

        $this->assertSame(3, $response->viewData('stats')['portfolio']);
        $response->assertSee('My Hidden Sketch')->assertSee('Edit Profile')->assertSee('Add Artwork');
    }

    public function test_hidden_artwork_is_not_shown_to_others(): void
    {
        $artist = User::factory()->create();
        PortfolioItem::factory()->for($artist)->create(['title' => 'Shown Piece']);
        PortfolioItem::factory()->for($artist)->create(['title' => 'Hidden Piece', 'is_public' => false]);

        $this->actingAs(User::factory()->create())
            ->get(route('artists.show', $artist))
            ->assertSee('Shown Piece')
            ->assertDontSee('Hidden Piece');
    }

    public function test_verified_badge_is_only_shown_for_platform_verified_accounts(): void
    {
        $plain = User::factory()->create();
        $verified = User::factory()->platformVerified()->create();

        $this->get(route('artists.show', $plain))->assertOk()->assertDontSee('Verified account');
        $this->get(route('artists.show', $verified))->assertOk()->assertSee('Verified account');
    }

    public function test_contact_email_is_shown_only_when_public_and_enabled(): void
    {
        $artist = User::factory()->create(['email' => 'private-login@example.com']);
        $artist->profile->update(['public_email' => 'studio@example.com', 'show_email' => false]);

        $this->get(route('artists.show', $artist))
            ->assertOk()
            ->assertDontSee('studio@example.com')
            ->assertDontSee('private-login@example.com');

        $artist->profile->update(['show_email' => true]);

        $this->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee('studio@example.com')
            ->assertDontSee('private-login@example.com');
    }

    public function test_account_email_is_never_shown_even_without_a_public_email(): void
    {
        $artist = User::factory()->create(['email' => 'login-only@example.com']);
        $artist->profile->update(['public_email' => null, 'show_email' => true]);

        $this->actingAs(User::factory()->create())
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertDontSee('login-only@example.com');
    }

    public function test_private_profiles_render_a_private_page_for_others(): void
    {
        $artist = User::factory()->privateProfile()->create(['name' => 'Secret Name']);
        $artist->profile->update(['bio' => 'Secret bio text']);

        $this->get(route('artists.show', $artist))
            ->assertForbidden()
            ->assertSee('This profile is private')
            ->assertDontSee('Secret Name')
            ->assertDontSee('Secret bio text');

        $this->actingAs(User::factory()->create())
            ->get(route('artists.show', $artist))
            ->assertForbidden()
            ->assertDontSee('Secret Name');
    }

    public function test_private_profiles_are_visible_to_their_owner(): void
    {
        $artist = User::factory()->privateProfile()->create(['name' => 'Secret Name']);

        $this->actingAs($artist)
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee('Secret Name');
    }

    public function test_unverified_accounts_are_not_found(): void
    {
        $artist = User::factory()->unverified()->create();

        $this->get(route('artists.show', $artist))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('artists.show', $artist))->assertNotFound();
    }

    public function test_tab_parameter_renders_the_selected_panel_visible(): void
    {
        $artist = User::factory()->create();

        $hidden = fn (string $html, string $panel): bool => (bool) preg_match('/data-tab-panel="profile:'.$panel.'"\s+hidden/', $html);

        $html = $this->get(route('artists.show', ['user' => $artist, 'tab' => 'commissions']))
            ->assertOk()
            ->assertSee('selected="2"', false)
            ->getContent();
        $this->assertFalse($hidden($html, 'commissions'));
        $this->assertTrue($hidden($html, 'portfolio'));

        $html = $this->get(route('artists.show', ['user' => $artist, 'tab' => 'nonsense']))->assertOk()->getContent();
        $this->assertFalse($hidden($html, 'portfolio'));
        $this->assertTrue($hidden($html, 'activity'));
    }

    public function test_panels_render_projects_and_commission_offerings(): void
    {
        $artist = User::factory()->create();
        Project::factory()->published()->create(['user_id' => $artist->id, 'title' => 'Starfall Saga']);
        CommissionOffering::factory()->create(['user_id' => $artist->id, 'title' => 'Chibi Portraits']);
        CommissionOffering::factory()->create(['user_id' => $artist->id, 'title' => 'Retired Offering', 'status' => 'closed']);

        $this->get(route('artists.show', ['user' => $artist, 'tab' => 'projects']))
            ->assertOk()
            ->assertSee('Starfall Saga')
            ->assertSee('Chibi Portraits')
            ->assertDontSee('Retired Offering');
    }

    public function test_activity_lists_public_events_and_respects_privacy_setting(): void
    {
        $artist = User::factory()->create();
        ActivityEvent::create([
            'user_id' => $artist->id,
            'type' => 'portfolio.created',
            'data' => ['title' => 'Moonlit Harbor', 'url' => url('/somewhere')],
            'is_public' => true,
            'created_at' => now(),
        ]);
        ActivityEvent::create([
            'user_id' => $artist->id,
            'type' => 'portfolio.created',
            'data' => ['title' => 'Quiet Event'],
            'is_public' => false,
            'created_at' => now(),
        ]);

        $this->get(route('artists.show', ['user' => $artist, 'tab' => 'activity']))
            ->assertOk()
            ->assertSee('Uploaded a new artwork')
            ->assertSee('Moonlit Harbor')
            ->assertDontSee('Quiet Event');

        $artist->settings->update(['show_activity' => false]);

        $this->get(route('artists.show', ['user' => $artist, 'tab' => 'activity']))
            ->assertOk()
            ->assertSee('Activity is private')
            ->assertDontSee('Moonlit Harbor');

        $this->actingAs($artist)
            ->get(route('artists.show', ['user' => $artist, 'tab' => 'activity']))
            ->assertOk()
            ->assertSee('Your activity is hidden from other people')
            ->assertSee('Moonlit Harbor');
    }

    public function test_message_button_is_disabled_when_the_artist_only_accepts_followed_people(): void
    {
        $artist = User::factory()->create();
        $artist->settings->update(['allow_messages_from_anyone' => false]);
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee('This artist only accepts messages from people they follow')
            ->assertDontSee(route('messages.start', $artist));

        $artist->following()->attach($viewer, ['created_at' => now()]);

        $this->actingAs($viewer)
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee(route('messages.start', $artist))
            ->assertDontSee('This artist only accepts messages from people they follow');
    }

    public function test_social_links_open_safely_and_profile_route_redirects_to_public_profile(): void
    {
        $artist = User::factory()->create();
        $artist->profile->update(['social_links' => ['artstation' => 'https://artstation.com/mika', 'myspace' => 'https://myspace.com/x']]);

        $this->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee('https://artstation.com/mika')
            ->assertSee('rel="noopener noreferrer nofollow"', false)
            ->assertDontSee('myspace.com');

        $this->actingAs($artist)->get(route('profile.show'))->assertRedirect(route('artists.show', $artist));
    }
}
