<?php

namespace Tests\Feature\Explore;

use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExploreTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The category slugs offered as landing-page tiles.
     *
     * @var array<int, string>
     */
    private const CATEGORY_SLUGS = ['game-development', 'animation', 'illustration', '3d-art'];

    public function test_guests_see_projects_artists_and_commissions_together_by_default(): void
    {
        $project = Project::factory()->published()->create();
        $artist = User::factory()->create();
        $offering = CommissionOffering::factory()->for($artist, 'artist')->create();

        $this->get(route('explore'))
            ->assertOk()
            ->assertViewHas('type', 'all')
            ->assertViewHas('hasResults', true)
            ->assertViewHas('sections', function (array $sections) use ($project, $artist, $offering) {
                return $sections['projects']['items']->contains($project)
                    && $sections['artists']['items']->contains($artist)
                    && $sections['commissions']['items']->contains($offering);
            })
            ->assertSee($project->title)
            ->assertSee($offering->title);
    }

    public function test_type_projects_lists_only_discoverable_projects(): void
    {
        $published = Project::factory()->published()->create();
        Project::factory()->create();
        Project::factory()->published()->private()->create();
        CommissionOffering::factory()->create();

        $this->get(route('explore', ['type' => 'projects']))
            ->assertOk()
            ->assertViewHas('type', 'projects')
            ->assertViewHas('results', fn (LengthAwarePaginator $results) => $results->getCollection()->modelKeys() === [$published->id]);
    }

    public function test_type_artists_lists_only_discoverable_artists(): void
    {
        $artist = User::factory()->create();
        User::factory()->privateProfile()->create();
        User::factory()->unverified()->create();

        $this->get(route('explore', ['type' => 'artists']))
            ->assertOk()
            ->assertViewHas('type', 'artists')
            ->assertViewHas('results', fn (LengthAwarePaginator $results) => $results->getCollection()->modelKeys() === [$artist->id]);
    }

    public function test_type_commissions_lists_listed_offerings_from_discoverable_artists(): void
    {
        $open = CommissionOffering::factory()->create(['status' => 'open']);
        $paused = CommissionOffering::factory()->create(['status' => 'paused']);
        CommissionOffering::factory()->create(['status' => 'closed']);
        CommissionOffering::factory()->for(User::factory()->privateProfile(), 'artist')->create();
        Project::factory()->published()->create();

        $this->get(route('explore', ['type' => 'commissions']))
            ->assertOk()
            ->assertViewHas('type', 'commissions')
            ->assertViewHas('results', fn (LengthAwarePaginator $results) => $results->getCollection()->modelKeys() === [$open->id, $paused->id]);
    }

    public function test_the_landing_page_tiles_link_to_filtered_explore_views(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee(route('explore', ['type' => 'commissions']), false);

        foreach (self::CATEGORY_SLUGS as $slug) {
            $response->assertSee(route('explore', ['category' => $slug]), false);
        }
    }

    #[DataProvider('categorySlugs')]
    public function test_category_filter_narrows_every_result_type(string $slug): void
    {
        $categories = collect(self::CATEGORY_SLUGS)->mapWithKeys(fn (string $categorySlug) => [
            $categorySlug => Category::factory()->create(['slug' => $categorySlug]),
        ]);

        $matches = [];

        foreach ($categories as $categorySlug => $category) {
            $artist = User::factory()->create();
            PortfolioItem::factory()->for($artist)->create(['category_id' => $category->id]);

            $matches[$categorySlug] = [
                'project' => Project::factory()->published()->for($category)->create(),
                'artist' => $artist,
                'offering' => CommissionOffering::factory()->for($category)->create(),
            ];
        }

        $expected = $matches[$slug];

        $this->get(route('explore', ['category' => $slug]))
            ->assertOk()
            ->assertViewHas('category', fn (?Category $category) => $category?->is($categories[$slug]))
            ->assertViewHas('sections', function (array $sections) use ($expected) {
                return $sections['projects']['items']->modelKeys() === [$expected['project']->id]
                    && $sections['artists']['items']->modelKeys() === [$expected['artist']->id]
                    && $sections['commissions']['items']->modelKeys() === [$expected['offering']->id];
            });

        $this->get(route('explore', ['category' => $slug, 'type' => 'projects']))
            ->assertOk()
            ->assertViewHas('results', fn (LengthAwarePaginator $results) => $results->getCollection()->modelKeys() === [$expected['project']->id]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function categorySlugs(): array
    {
        return collect(self::CATEGORY_SLUGS)->mapWithKeys(fn (string $slug) => [$slug => [$slug]])->all();
    }

    public function test_search_matches_projects_artists_and_commissions_by_their_text(): void
    {
        $titleMatch = Project::factory()->published()->create(['title' => 'Nebula Quest']);
        $summaryMatch = Project::factory()->published()->create(['summary' => 'A short film about a nebula.']);
        Project::factory()->published()->create(['title' => 'Ocean Tale', 'summary' => 'Waves', 'description' => 'Sea']);

        $nameMatch = User::factory()->create(['name' => 'Nebula Nakamura']);
        $headlineMatch = User::factory()->create(['name' => 'Rin Sato']);
        $headlineMatch->profile->update(['headline' => 'Painting nebula skies']);
        User::factory()->create(['name' => 'Kai Mori']);

        $offeringMatch = CommissionOffering::factory()->create(['title' => 'Nebula portraits']);
        CommissionOffering::factory()->create(['title' => 'Chibi sketches', 'description' => 'Cute']);

        $this->get(route('explore', ['q' => 'nebula']))
            ->assertOk()
            ->assertViewHas('q', 'nebula')
            ->assertViewHas('sections', function (array $sections) use ($titleMatch, $summaryMatch, $nameMatch, $headlineMatch, $offeringMatch) {
                return collect($sections['projects']['items']->modelKeys())->sort()->values()->all() === collect([$titleMatch->id, $summaryMatch->id])->sort()->values()->all()
                    && collect($sections['artists']['items']->modelKeys())->sort()->values()->all() === collect([$nameMatch->id, $headlineMatch->id])->sort()->values()->all()
                    && $sections['commissions']['items']->modelKeys() === [$offeringMatch->id];
            });
    }

    public function test_search_finds_artists_by_username_with_or_without_the_at_sign(): void
    {
        $artist = User::factory()->create(['username' => 'pixelwitch']);
        User::factory()->create(['username' => 'someoneelse']);

        foreach (['pixelwitch', '@pixelwitch'] as $query) {
            $this->get(route('explore', ['q' => $query, 'type' => 'artists']))
                ->assertOk()
                ->assertViewHas('results', fn (LengthAwarePaginator $results) => $results->getCollection()->modelKeys() === [$artist->id]);
        }
    }

    public function test_search_does_not_expose_private_or_unpublished_content(): void
    {
        Project::factory()->create(['title' => 'Nebula Draft']);
        Project::factory()->published()->private()->create(['title' => 'Nebula Secret']);
        User::factory()->privateProfile()->create(['name' => 'Nebula Hidden']);
        CommissionOffering::factory()->for(User::factory()->privateProfile(), 'artist')->create(['title' => 'Nebula Private Offer']);

        $this->get(route('explore', ['q' => 'nebula']))
            ->assertOk()
            ->assertViewHas('hasResults', false)
            ->assertDontSee('Nebula Draft')
            ->assertDontSee('Nebula Secret')
            ->assertDontSee('Nebula Hidden')
            ->assertDontSee('Nebula Private Offer');
    }

    public function test_unknown_type_and_category_values_are_ignored(): void
    {
        $project = Project::factory()->published()->create();

        $this->get(route('explore', ['type' => 'wizards', 'category' => 'not-a-category']))
            ->assertOk()
            ->assertViewHas('type', 'all')
            ->assertViewHas('category', null)
            ->assertViewHas('sections', fn (array $sections) => $sections['projects']['items']->modelKeys() === [$project->id]);
    }

    public function test_array_query_parameters_are_ignored_instead_of_failing(): void
    {

        Project::factory()->published()->create();

        $this->get(route('explore', ['type' => ['projects'], 'category' => ['animation'], 'q' => ['x']]))
            ->assertOk()
            ->assertViewHas('type', 'all')
            ->assertViewHas('category', null);
    }

    public function test_search_treats_like_wildcards_as_literal_characters(): void
    {

        Project::factory()->published()->create(['title' => 'Plain Title', 'summary' => 'Plain', 'description' => 'Plain']);

        $this->get(route('explore', ['q' => '%', 'type' => 'projects']))
            ->assertOk()
            ->assertViewHas('results', fn (LengthAwarePaginator $results) => $results->total() === 0);
    }

    public function test_an_empty_community_shows_a_helpful_empty_state(): void
    {
        $this->get(route('explore'))
            ->assertOk()
            ->assertViewHas('hasResults', false)
            ->assertSee('Nothing here yet')
            ->assertSee(route('projects.index'), false);
    }

    public function test_a_search_without_matches_offers_to_clear_it(): void
    {
        Project::factory()->published()->create(['title' => 'Ocean Tale']);

        $this->get(route('explore', ['q' => 'zzznomatch', 'type' => 'projects']))
            ->assertOk()
            ->assertViewHas('hasResults', false)
            ->assertSee('Nothing matches “zzznomatch”', false)
            ->assertSee('Clear search');
    }
}
