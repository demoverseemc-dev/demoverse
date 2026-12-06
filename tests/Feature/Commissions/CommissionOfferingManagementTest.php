<?php

namespace Tests\Feature\Commissions;

use App\Enums\CommissionRequestStatus;
use App\Enums\OfferingStatus;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\CommissionOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommissionOfferingManagementTest extends TestCase
{
    use CreatesCommissionRequests, RefreshDatabase;

    /**
     * Valid create / edit form input (prices in whole currency units).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function offeringInput(array $overrides = []): array
    {
        return [
            'title' => 'Character Portrait',
            'category_id' => Category::factory()->create()->id,
            'description' => 'A fully rendered character portrait with a simple background and two revisions.',
            'price_min' => 45,
            'price_max' => 120,
            'currency' => 'EUR',
            'delivery_days' => 10,
            'status' => 'open',
            ...$overrides,
        ];
    }

    /**
     * Data-tab-panel values that are rendered visible (no `hidden` attribute).
     *
     * @return array<int, string>
     */
    private function visibleManagePanels(string $html): array
    {
        preg_match_all('/data-tab-panel="commissions:(\w+)"\s*(hidden)?/', $html, $matches, PREG_SET_ORDER);

        return array_values(array_map(
            fn (array $match) => $match[1],
            array_filter($matches, fn (array $match) => ($match[2] ?? '') === ''),
        ));
    }

    public function test_guest_is_redirected_to_login_from_offering_management_pages(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->get(route('commissions.create'))->assertRedirect(route('login'));
        $this->post(route('commissions.store'), $this->offeringInput())->assertRedirect(route('login'));
        $this->get(route('commissions.edit', $offering))->assertRedirect(route('login'));
        $this->get(route('commissions.manage'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('commission_offerings', 1);
    }

    public function test_unverified_user_cannot_create_an_offering(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('commissions.create'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->post(route('commissions.store'), $this->offeringInput())->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('commission_offerings', 0);
    }

    public function test_verified_user_sees_the_create_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('commissions.create'))
            ->assertOk()
            ->assertSee('Create an offering');
    }

    public function test_store_saves_prices_in_cents_and_redirects_to_the_new_offering(): void
    {
        $artist = User::factory()->create();
        $input = $this->offeringInput(['status' => 'paused']);

        $response = $this->actingAs($artist)->post(route('commissions.store'), $input);

        $offering = CommissionOffering::sole();
        $response->assertRedirect(route('commissions.show', $offering))->assertSessionHas('success');

        $this->assertTrue($offering->artist->is($artist));
        $this->assertSame('Character Portrait', $offering->title);
        $this->assertSame($input['category_id'], $offering->category_id);
        $this->assertSame(4500, $offering->price_min_cents);
        $this->assertSame(12000, $offering->price_max_cents);
        $this->assertSame('EUR', $offering->currency);
        $this->assertSame(10, $offering->delivery_days);
        $this->assertSame(OfferingStatus::Paused, $offering->status);
    }

    public function test_store_via_ajax_returns_message_and_redirect(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('commissions.store'), $this->offeringInput(['price_max' => null]));

        $offering = CommissionOffering::sole();
        $response->assertOk()
            ->assertJsonStructure(['message', 'redirect'])
            ->assertJsonPath('redirect', route('commissions.show', $offering));

        $this->assertSame(4500, $offering->price_min_cents);
        $this->assertNull($offering->price_max_cents);
    }

    public function test_store_logs_commission_opened_activity_when_created_open(): void
    {
        $artist = User::factory()->create();

        $this->actingAs($artist)->postJson(route('commissions.store'), $this->offeringInput(['status' => 'open']))->assertOk();

        $offering = CommissionOffering::sole();
        $event = ActivityEvent::sole();

        $this->assertSame('commission.opened', $event->type);
        $this->assertSame($artist->id, $event->user_id);
        $this->assertSame($offering->getMorphClass(), $event->subject_type);
        $this->assertSame($offering->id, $event->subject_id);
        $this->assertSame('Character Portrait', $event->data['title']);
        $this->assertSame(route('commissions.show', $offering), $event->data['url']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonOpenStatuses(): array
    {
        return [
            'paused' => ['paused'],
            'closed' => ['closed'],
        ];
    }

    #[DataProvider('nonOpenStatuses')]
    public function test_store_does_not_log_activity_when_not_created_open(string $status): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('commissions.store'), $this->offeringInput(['status' => $status]))
            ->assertOk();

        $this->assertDatabaseCount('commission_offerings', 1);
        $this->assertDatabaseMissing('activity_events', ['type' => 'commission.opened']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidOfferingInput(): array
    {
        return [
            'missing title' => [['title' => ''], 'title'],
            'title too short' => [['title' => 'ab'], 'title'],
            'title too long' => [['title' => str_repeat('a', 121)], 'title'],
            'missing category' => [['category_id' => null], 'category_id'],
            'unknown category' => [['category_id' => 999999], 'category_id'],
            'description too short' => [['description' => 'Too short.'], 'description'],
            'missing starting price' => [['price_min' => null], 'price_min'],
            'zero starting price' => [['price_min' => 0], 'price_min'],
            'fractional starting price' => [['price_min' => 12.5], 'price_min'],
            'starting price above maximum' => [['price_min' => 1000001, 'price_max' => null], 'price_min'],
            'max price below starting price' => [['price_min' => 100, 'price_max' => 50], 'price_max'],
            'unsupported currency' => [['currency' => 'BTC'], 'currency'],
            'zero delivery days' => [['delivery_days' => 0], 'delivery_days'],
            'delivery days above 90' => [['delivery_days' => 91], 'delivery_days'],
            'unknown status' => [['status' => 'archived'], 'status'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidOfferingInput')]
    public function test_store_rejects_invalid_input(array $overrides, string $field): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('commissions.store'), $this->offeringInput($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('commission_offerings', 0);
    }

    public function test_store_with_invalid_input_redirects_back_with_errors_for_classic_forms(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('commissions.create'))
            ->post(route('commissions.store'), $this->offeringInput(['title' => '']))
            ->assertRedirect(route('commissions.create'))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('commission_offerings', 0);
    }

    public function test_owner_can_view_the_edit_form(): void
    {
        $offering = CommissionOffering::factory()->create(['title' => 'Editable Portrait']);

        $this->actingAs($offering->artist)
            ->get(route('commissions.edit', $offering))
            ->assertOk()
            ->assertSee('Editable Portrait');
    }

    public function test_other_users_cannot_edit_update_or_delete_an_offering(): void
    {
        $offering = CommissionOffering::factory()->create(['title' => 'Original Title', 'price_min_cents' => 4000]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('commissions.edit', $offering))->assertForbidden();
        $this->actingAs($intruder)
            ->putJson(route('commissions.update', $offering), $this->offeringInput(['title' => 'Hijacked']))
            ->assertForbidden();
        $this->actingAs($intruder)->deleteJson(route('commissions.destroy', $offering))->assertForbidden();

        $offering->refresh();
        $this->assertSame('Original Title', $offering->title);
        $this->assertSame(4000, $offering->price_min_cents);
    }

    public function test_owner_can_update_an_offering(): void
    {
        $offering = CommissionOffering::factory()->create(['status' => 'open', 'currency' => 'USD']);
        $category = Category::factory()->create();

        $this->actingAs($offering->artist)
            ->put(route('commissions.update', $offering), $this->offeringInput([
                'title' => 'Updated Portrait',
                'category_id' => $category->id,
                'price_min' => 60,
                'price_max' => '',
                'currency' => 'GBP',
                'delivery_days' => 30,
                'status' => 'closed',
            ]))
            ->assertRedirect(route('commissions.show', $offering->fresh()))
            ->assertSessionHas('success');

        $offering->refresh();
        $this->assertSame('Updated Portrait', $offering->title);
        $this->assertSame($category->id, $offering->category_id);
        $this->assertSame(6000, $offering->price_min_cents);
        $this->assertNull($offering->price_max_cents);
        $this->assertSame('GBP', $offering->currency);
        $this->assertSame(30, $offering->delivery_days);
        $this->assertSame(OfferingStatus::Closed, $offering->status);
    }

    public function test_update_via_ajax_returns_json_and_validates_input(): void
    {
        $offering = CommissionOffering::factory()->create(['delivery_days' => 14]);

        $this->actingAs($offering->artist)
            ->putJson(route('commissions.update', $offering), $this->offeringInput(['delivery_days' => 91]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('delivery_days');

        $this->assertSame(14, $offering->fresh()->delivery_days);

        $this->actingAs($offering->artist)
            ->putJson(route('commissions.update', $offering), $this->offeringInput(['delivery_days' => 7]))
            ->assertOk()
            ->assertJsonStructure(['message', 'redirect'])
            ->assertJsonPath('redirect', route('commissions.show', $offering));

        $this->assertSame(7, $offering->fresh()->delivery_days);
    }

    public function test_owner_can_delete_an_offering_without_requests(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs($offering->artist)
            ->delete(route('commissions.destroy', $offering))
            ->assertRedirect(route('commissions.manage', ['tab' => 'offerings']))
            ->assertSessionHas('success');

        $this->assertModelMissing($offering);
    }

    public function test_delete_via_ajax_returns_message_and_redirect(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs($offering->artist)
            ->deleteJson(route('commissions.destroy', $offering))
            ->assertOk()
            ->assertJsonStructure(['message', 'redirect'])
            ->assertJsonPath('redirect', route('commissions.manage', ['tab' => 'offerings']));

        $this->assertModelMissing($offering);
    }

    /**
     * @return array<string, array{CommissionRequestStatus}>
     */
    public static function activeRequestStatuses(): array
    {
        return [
            'pending' => [CommissionRequestStatus::Pending],
            'accepted' => [CommissionRequestStatus::Accepted],
            'in progress' => [CommissionRequestStatus::InProgress],
        ];
    }

    #[DataProvider('activeRequestStatuses')]
    public function test_delete_is_blocked_while_the_offering_has_active_requests(CommissionRequestStatus $status): void
    {
        $offering = CommissionOffering::factory()->create();
        $this->createCommissionRequest($offering, status: $status);

        $this->actingAs($offering->artist)
            ->deleteJson(route('commissions.destroy', $offering))
            ->assertUnprocessable()
            ->assertJsonStructure(['message']);

        $this->assertModelExists($offering);
    }

    public function test_blocked_delete_redirects_back_with_an_error_for_classic_forms(): void
    {
        $offering = CommissionOffering::factory()->create();
        $this->createCommissionRequest($offering);

        $this->actingAs($offering->artist)
            ->from(route('commissions.manage', ['tab' => 'offerings']))
            ->delete(route('commissions.destroy', $offering))
            ->assertRedirect(route('commissions.manage', ['tab' => 'offerings']))
            ->assertSessionHas('error');

        $this->assertModelExists($offering);
    }

    public function test_delete_is_allowed_when_all_requests_are_finished(): void
    {
        $offering = CommissionOffering::factory()->create();
        $this->createCommissionRequest($offering, status: CommissionRequestStatus::Completed);
        $this->createCommissionRequest($offering, status: CommissionRequestStatus::Cancelled);
        $this->createCommissionRequest($offering, status: CommissionRequestStatus::Rejected);

        $this->actingAs($offering->artist)
            ->deleteJson(route('commissions.destroy', $offering))
            ->assertOk();

        $this->assertModelMissing($offering);
    }

    public function test_manage_page_lists_incoming_requests_own_requests_and_own_offerings_only(): void
    {
        $user = User::factory()->create();
        $client = User::factory()->create(['name' => 'Incoming Client']);
        $ownOffering = CommissionOffering::factory()->for($user, 'artist')->create(['title' => 'My Own Offering']);
        $otherOffering = CommissionOffering::factory()->create(['title' => 'Someone Elses Offering']);
        $strangersOffering = CommissionOffering::factory()->create(['title' => 'Strangers Offering']);

        $this->createCommissionRequest($ownOffering, $client, attributes: ['brief' => 'Incoming brief for my own offering, please.']);
        $this->createCommissionRequest($otherOffering, $user, attributes: ['brief' => 'Outgoing brief that I sent to another artist.']);
        $this->createCommissionRequest($strangersOffering, attributes: ['brief' => 'Unrelated brief between two strangers here.']);

        $this->actingAs($user)
            ->get(route('commissions.manage'))
            ->assertOk()
            ->assertSee('Incoming brief for my own offering, please.')
            ->assertSee('Incoming Client')
            ->assertSee('Outgoing brief that I sent to another artist.')
            ->assertSee('Someone Elses Offering')
            ->assertSee('My Own Offering')
            ->assertSee(route('commissions.edit', $ownOffering))
            ->assertDontSee(route('commissions.edit', $otherOffering))
            ->assertDontSee('Unrelated brief between two strangers here.')
            ->assertDontSee('Strangers Offering');
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function manageTabs(): array
    {
        return [
            'default is incoming' => [[], 'incoming'],
            'incoming' => [['tab' => 'incoming'], 'incoming'],
            'my requests' => [['tab' => 'mine'], 'mine'],
            'my offerings' => [['tab' => 'offerings'], 'offerings'],
            'unknown tab falls back to incoming' => [['tab' => 'bogus'], 'incoming'],
        ];
    }

    /**
     * @param  array<string, string>  $query
     */
    #[DataProvider('manageTabs')]
    public function test_manage_page_renders_only_the_selected_tab_panel_visible(array $query, string $visiblePanel): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('commissions.manage', $query))
            ->assertOk()
            ->assertSee('Incoming requests')
            ->assertSee('My requests')
            ->assertSee('My offerings');

        $this->assertSame([$visiblePanel], $this->visibleManagePanels($response->getContent()));
    }

    public function test_manage_page_filters_incoming_requests_by_status(): void
    {
        $offering = CommissionOffering::factory()->create();
        $this->createCommissionRequest($offering, attributes: ['brief' => 'Pending brief that should stay visible.']);
        $this->createCommissionRequest($offering, status: CommissionRequestStatus::Completed, attributes: ['brief' => 'Completed brief that should be filtered out.']);

        $this->actingAs($offering->artist)
            ->get(route('commissions.manage', ['tab' => 'incoming', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending brief that should stay visible.')
            ->assertDontSee('Completed brief that should be filtered out.');
    }

    public function test_manage_page_shows_empty_states_for_a_new_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('commissions.manage'))
            ->assertOk()
            ->assertSee('No incoming requests yet')
            ->assertSee("You haven't requested a commission yet")
            ->assertSee("You don't offer any commissions yet");
    }
}
