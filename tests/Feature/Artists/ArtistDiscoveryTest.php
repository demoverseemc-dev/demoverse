<?php

namespace Tests\Feature\Artists;

use App\Models\CreativeRole;
use App\Models\PortfolioItem;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtistDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_browse_discoverable_artists(): void
    {
        $artist = User::factory()->create(['name' => 'Mika Tanaka']);

        $this->get(route('artists.index'))
            ->assertOk()
            ->assertSee('Mika Tanaka')
            ->assertSee('1 artist');
    }

    public function test_private_and_unverified_artists_are_excluded(): void
    {
        User::factory()->create(['name' => 'Visible Artist']);
        User::factory()->privateProfile()->create(['name' => 'Hidden Private']);
        User::factory()->unverified()->create(['name' => 'Hidden Unverified']);

        $this->get(route('artists.index'))
            ->assertOk()
            ->assertSee('Visible Artist')
            ->assertDontSee('Hidden Private')
            ->assertDontSee('Hidden Unverified');
    }

    public function test_the_viewer_sees_themselves_without_a_follow_button(): void
    {
        $viewer = User::factory()->create(['name' => 'Self Viewer']);

        $this->actingAs($viewer)
            ->get(route('artists.index'))
            ->assertOk()
            ->assertSee('Self Viewer')
            ->assertDontSee(route('artists.follow', $viewer));
    }

    public function test_filters_by_creative_role(): void
    {
        $roles = CreativeRole::query()->pluck('id', 'slug');

        $animator = User::factory()->create(['name' => 'Ani Mator']);
        $animator->profile->syncCreativeRoles([$roles['animator']]);
        $illustrator = User::factory()->create(['name' => 'Illu Strator']);
        $illustrator->profile->syncCreativeRoles([$roles['illustrator']]);
        $hybrid = User::factory()->create(['name' => 'Hy Brid']);
        $hybrid->profile->syncCreativeRoles([$roles['3d_artist'], $roles['game_developer'], $roles['animator']]);

        // Legacy single ?role= links keep working.
        $this->get(route('artists.index', ['role' => 'animator']))
            ->assertOk()
            ->assertSee('Ani Mator')
            ->assertSee('Hy Brid')
            ->assertDontSee('Illu Strator');

        // Several roles match artists with ANY of them, through the pivot table.
        $this->get(route('artists.index', ['roles' => ['illustrator', 'game_developer']]))
            ->assertOk()
            ->assertSee('Illu Strator')
            ->assertSee('Hy Brid')
            ->assertDontSee('Ani Mator');

        // Unknown slugs are ignored rather than rejected.
        $this->get(route('artists.index', ['roles' => ['wizard']]))
            ->assertOk()
            ->assertSee('Ani Mator');
    }

    public function test_artist_cards_show_every_role_as_its_own_badge(): void
    {
        $roles = CreativeRole::query()->pluck('id', 'slug');
        $artist = User::factory()->create(['name' => 'Multi Role']);
        $artist->profile->syncCreativeRoles([$roles['animator'], $roles['illustrator'], $roles['game_developer']]);

        $this->get(route('artists.index'))
            ->assertOk()
            ->assertSeeInOrder(['<li class="badge badge-brand">Animator</li>', '<li class="badge badge-brand">Game Developer</li>', '<li class="badge badge-brand">Illustrator</li>'], false);

        $this->get(route('artists.show', $artist))
            ->assertOk()
            ->assertSee('<li class="badge badge-solid">Animator</li>', false)
            ->assertSee('<li class="badge badge-solid">Illustrator</li>', false)
            ->assertSee('<li class="badge badge-solid">Game Developer</li>', false);
    }

    public function test_filters_by_skills(): void
    {
        $rigging = Skill::create(['name' => 'Rigging', 'slug' => 'rigging']);
        $painting = Skill::create(['name' => 'Painting', 'slug' => 'painting']);

        $rigger = User::factory()->create(['name' => 'Rig Master']);
        $rigger->skills()->attach($rigging);
        $painter = User::factory()->create(['name' => 'Paint Master']);
        $painter->skills()->attach($painting);

        $this->get(route('artists.index', ['skills' => ['rigging']]))
            ->assertOk()
            ->assertSee('Rig Master')
            ->assertDontSee('Paint Master');
    }

    public function test_filters_by_open_commissions_and_collaboration(): void
    {
        $open = User::factory()->create(['name' => 'Open Commissioner']);
        $open->profile->update(['commission_status' => 'open', 'collaboration_status' => 'closed']);
        $closed = User::factory()->create(['name' => 'Closed Commissioner']);
        $closed->profile->update(['commission_status' => 'waitlist', 'collaboration_status' => 'open']);

        $this->get(route('artists.index', ['commissions' => 1]))
            ->assertSee('Open Commissioner')
            ->assertDontSee('Closed Commissioner');

        $this->get(route('artists.index', ['collab' => 1]))
            ->assertSee('Closed Commissioner')
            ->assertDontSee('Open Commissioner');
    }

    public function test_search_matches_name_username_headline_and_bio(): void
    {
        $byName = User::factory()->create(['name' => 'Zephyr Quill']);
        $byHeadline = User::factory()->create(['name' => 'Headline Person']);
        $byHeadline->profile->update(['headline' => 'Pixel art wizard']);
        $byBio = User::factory()->create(['name' => 'Bio Person']);
        $byBio->profile->update(['bio' => 'I love making pixel worlds.']);
        User::factory()->create(['name' => 'Unrelated Person']);

        $this->get(route('artists.index', ['q' => 'zephyr']))
            ->assertSee('Zephyr Quill')
            ->assertDontSee('Headline Person');

        $this->get(route('artists.index', ['q' => 'pixel']))
            ->assertSee('Headline Person')
            ->assertSee('Bio Person')
            ->assertDontSee('Zephyr Quill')
            ->assertDontSee('Unrelated Person');

        $this->get(route('artists.index', ['q' => $byName->username]))
            ->assertSee('Zephyr Quill')
            ->assertDontSee('Bio Person');
    }

    public function test_sorts_by_most_followed(): void
    {
        $quiet = User::factory()->create(['name' => 'Quiet Artist', 'created_at' => now()]);
        $popular = User::factory()->create(['name' => 'Popular Artist', 'created_at' => now()->subYear()]);
        User::factory()->count(2)->create()->each(fn (User $fan) => $fan->following()->attach($popular, ['created_at' => now()]));

        $this->get(route('artists.index', ['sort' => 'most_followed']))
            ->assertOk()
            ->assertSeeInOrder(['Popular Artist', 'Quiet Artist']);

        $this->get(route('artists.index', ['sort' => 'newest', 'q' => 'Artist']))
            ->assertSeeInOrder(['Quiet Artist', 'Popular Artist']);
    }

    public function test_cards_only_preview_public_artwork(): void
    {
        $artist = User::factory()->create();
        PortfolioItem::factory()->for($artist)->create(['title' => 'Public Piece', 'image_path' => 'images/artwork/public-piece.svg']);
        PortfolioItem::factory()->for($artist)->create(['title' => 'Secret Piece', 'image_path' => 'images/artwork/secret-piece.svg', 'is_public' => false]);

        $this->get(route('artists.index'))
            ->assertOk()
            ->assertSee('public-piece.svg')
            ->assertDontSee('secret-piece.svg');
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        User::factory()->create(['name' => 'Still Listed']);

        $this->get(route('artists.index', ['role' => 'wizard', 'sort' => 'random', 'skills' => ['<script>']]))
            ->assertOk()
            ->assertSee('Still Listed');
    }

    public function test_shows_a_helpful_empty_state_when_nothing_matches(): void
    {
        User::factory()->create();

        $this->get(route('artists.index', ['q' => 'nobody-matches-this']))
            ->assertOk()
            ->assertSee('No artists match these filters')
            ->assertSee('Clear filters');
    }
}
