<?php

namespace Tests\Feature\Commissions;

use App\Enums\CommissionRequestStatus;
use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommissionMarketplaceTest extends TestCase
{
    use CreatesCommissionRequests, RefreshDatabase;

    public function test_index_lists_open_and_paused_offerings_but_not_closed_ones(): void
    {
        CommissionOffering::factory()->create(['title' => 'Open Portrait', 'status' => 'open']);
        CommissionOffering::factory()->create(['title' => 'Paused Logo', 'status' => 'paused']);
        CommissionOffering::factory()->create(['title' => 'Closed Banner', 'status' => 'closed']);

        $this->get(route('commissions.index'))
            ->assertOk()
            ->assertSee('Open Portrait')
            ->assertSee('Paused Logo')
            ->assertDontSee('Closed Banner')
            ->assertSee('does not process payments');
    }

    public function test_index_excludes_offerings_from_non_discoverable_artists(): void
    {
        CommissionOffering::factory()->create(['title' => 'Visible Offer']);
        CommissionOffering::factory()->for(User::factory()->privateProfile(), 'artist')->create(['title' => 'Private Artist Offer']);
        CommissionOffering::factory()->for(User::factory()->unverified(), 'artist')->create(['title' => 'Unverified Artist Offer']);

        $this->get(route('commissions.index'))
            ->assertOk()
            ->assertSee('Visible Offer')
            ->assertDontSee('Private Artist Offer')
            ->assertDontSee('Unverified Artist Offer');
    }

    public function test_open_only_filter_hides_paused_offerings(): void
    {
        CommissionOffering::factory()->create(['title' => 'Open Portrait', 'status' => 'open']);
        CommissionOffering::factory()->create(['title' => 'Paused Logo', 'status' => 'paused']);

        $this->get(route('commissions.index', ['open' => 1]))
            ->assertOk()
            ->assertSee('Open Portrait')
            ->assertDontSee('Paused Logo');
    }

    public function test_category_search_and_max_price_filters(): void
    {
        $illustration = Category::factory()->create(['name' => 'Illustration', 'slug' => 'illustration']);
        $animation = Category::factory()->create(['name' => 'Animation', 'slug' => 'animation']);

        CommissionOffering::factory()->for($illustration)->create(['title' => 'Cheap Sketch', 'price_min_cents' => 2000]);
        CommissionOffering::factory()->for($illustration)->create(['title' => 'Premium Painting', 'price_min_cents' => 50000]);
        CommissionOffering::factory()->for($animation)->create(['title' => 'Loop Animation', 'price_min_cents' => 3000]);

        $this->get(route('commissions.index', ['category' => 'illustration']))
            ->assertSee('Cheap Sketch')
            ->assertSee('Premium Painting')
            ->assertDontSee('Loop Animation');

        $this->get(route('commissions.index', ['max_price' => 100]))
            ->assertSee('Cheap Sketch')
            ->assertSee('Loop Animation')
            ->assertDontSee('Premium Painting');

        $this->get(route('commissions.index', ['q' => 'loop']))
            ->assertSee('Loop Animation')
            ->assertDontSee('Cheap Sketch');
    }

    public function test_sorting_by_price_and_delivery(): void
    {
        CommissionOffering::factory()->create(['title' => 'Mid Offer', 'price_min_cents' => 5000, 'price_max_cents' => null, 'delivery_days' => 20]);
        CommissionOffering::factory()->create(['title' => 'Low Offer', 'price_min_cents' => 1000, 'price_max_cents' => null, 'delivery_days' => 30]);
        CommissionOffering::factory()->create(['title' => 'High Offer', 'price_min_cents' => 9000, 'price_max_cents' => null, 'delivery_days' => 3]);

        $this->get(route('commissions.index', ['sort' => 'price_low']))->assertSeeInOrder(['Low Offer', 'Mid Offer', 'High Offer']);
        $this->get(route('commissions.index', ['sort' => 'price_high']))->assertSeeInOrder(['High Offer', 'Mid Offer', 'Low Offer']);
        $this->get(route('commissions.index', ['sort' => 'fastest']))->assertSeeInOrder(['High Offer', 'Mid Offer', 'Low Offer']);
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        CommissionOffering::factory()->create(['title' => 'Still Listed']);

        $this->get(route('commissions.index', ['sort' => 'nope', 'category' => 'missing', 'max_price' => 'abc', 'q' => ['x']]))
            ->assertOk()
            ->assertSee('Still Listed');
    }

    public function test_index_shows_empty_state(): void
    {
        $this->get(route('commissions.index'))
            ->assertOk()
            ->assertSee('No commissions offered yet');
    }

    public function test_guest_can_view_an_open_offering_and_sees_sign_in_prompt(): void
    {
        $offering = CommissionOffering::factory()->create(['description' => "Line one <script>alert(1)</script>\nLine two"]);

        $this->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertSee($offering->title)
            ->assertSee('Sign in to request this commission')
            ->assertSee('Line one &lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Submit Commission');
    }

    public function test_closed_offering_is_hidden_from_everyone_but_the_owner(): void
    {
        $offering = CommissionOffering::factory()->create(['status' => 'closed']);

        $this->get(route('commissions.show', $offering))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('commissions.show', $offering))->assertNotFound();
        $this->actingAs($offering->artist)->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertSee('only you can see this page');
    }

    public function test_offering_of_private_artist_is_not_found_for_others(): void
    {
        $offering = CommissionOffering::factory()->for(User::factory()->privateProfile(), 'artist')->create();

        $this->get(route('commissions.show', $offering))->assertNotFound();
        $this->actingAs($offering->artist)->get(route('commissions.show', $offering))->assertOk();
    }

    public function test_signed_in_client_sees_the_request_form_and_owner_sees_edit_controls(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertSee('Submit Commission')
            ->assertSee('I understand payments are arranged directly with the artist');

        $this->actingAs($offering->artist)
            ->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertDontSee('Submit Commission')
            ->assertSee('Edit Offering')
            ->assertSee('Delete offering');
    }

    public function test_paused_offering_explains_that_requests_are_unavailable(): void
    {
        $offering = CommissionOffering::factory()->create(['status' => 'paused']);

        $this->actingAs(User::factory()->create())
            ->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertSee('has paused this offering')
            ->assertDontSee('Submit Commission');
    }

    public function test_client_with_an_active_request_sees_a_link_instead_of_the_form(): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();
        $request = $this->createCommissionRequest($offering, $client, CommissionRequestStatus::Accepted);

        $this->actingAs($client)
            ->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertSee(route('commission-requests.show', $request))
            ->assertDontSee('Submit Commission');
    }
}
