<?php

namespace Tests\Feature\Commissions;

use App\Enums\CommissionRequestStatus;
use App\Models\CommissionOffering;
use App\Models\CommissionRequest;
use App\Models\User;
use App\Notifications\CommissionRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommissionRequestSubmissionTest extends TestCase
{
    use CreatesCommissionRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    /**
     * Valid request form input (budget in whole currency units).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function requestInput(array $overrides = []): array
    {
        return [
            'brief' => 'A half-body portrait of my tabletop character in a moody forest setting.',
            'budget' => 250,
            'deadline' => now()->addWeeks(3)->toDateString(),
            'options' => ['commercial_use', 'progress_updates'],
            'acknowledge' => '1',
            ...$overrides,
        ];
    }

    public function test_client_can_request_an_open_offering(): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();
        $deadline = now()->addWeeks(3)->toDateString();

        $response = $this->actingAs($client)
            ->post(route('commission-requests.store', $offering), $this->requestInput(['deadline' => $deadline]));

        $commissionRequest = CommissionRequest::sole();
        $response->assertRedirect(route('commission-requests.show', $commissionRequest))->assertSessionHas('success');

        $this->assertTrue($commissionRequest->offering->is($offering));
        $this->assertSame($client->id, $commissionRequest->client_id);
        $this->assertSame($offering->user_id, $commissionRequest->artist_id);
        $this->assertSame('A half-body portrait of my tabletop character in a moody forest setting.', $commissionRequest->brief);
        $this->assertSame(25000, $commissionRequest->budget_cents);
        $this->assertSame($deadline, $commissionRequest->deadline->toDateString());
        $this->assertSame(['commercial_use', 'progress_updates'], $commissionRequest->options);
        $this->assertSame(CommissionRequestStatus::Pending, $commissionRequest->status);
    }

    public function test_request_via_ajax_returns_message_and_redirect(): void
    {
        $offering = CommissionOffering::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.store', $offering), $this->requestInput());

        $response->assertOk()
            ->assertJsonStructure(['message', 'redirect'])
            ->assertJsonPath('redirect', route('commission-requests.show', CommissionRequest::sole()));
    }

    public function test_optional_fields_can_be_left_empty(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.store', $offering), $this->requestInput([
                'budget' => '',
                'deadline' => '',
                'options' => [],
            ]))
            ->assertOk();

        $commissionRequest = CommissionRequest::sole();
        $this->assertNull($commissionRequest->budget_cents);
        $this->assertNull($commissionRequest->deadline);
        $this->assertNull($commissionRequest->options);
    }

    public function test_artist_is_notified_of_a_new_request(): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();

        $this->actingAs($client)
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertOk();

        $commissionRequest = CommissionRequest::sole();

        Notification::assertSentTo(
            $offering->artist,
            CommissionRequested::class,
            fn (CommissionRequested $notification) => $notification->commissionRequest->is($commissionRequest),
        );
        Notification::assertNotSentTo($client, CommissionRequested::class);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidRequestInput(): array
    {
        return [
            'missing brief' => [['brief' => ''], 'brief'],
            'brief too short' => [['brief' => 'Too short brief'], 'brief'],
            'brief too long' => [['brief' => str_repeat('a', 3001)], 'brief'],
            'zero budget' => [['budget' => 0], 'budget'],
            'non numeric budget' => [['budget' => 'lots'], 'budget'],
            'budget above maximum' => [['budget' => 1000001], 'budget'],
            'deadline is not a date' => [['deadline' => 'next friday-ish'], 'deadline'],
            'options is not an array' => [['options' => 'commercial_use'], 'options'],
            'unknown option' => [['options' => ['free_coffee']], 'options.0'],
            'duplicate option' => [['options' => ['rush', 'rush']], 'options.0'],
            'acknowledgement missing' => [['acknowledge' => null], 'acknowledge'],
            'acknowledgement declined' => [['acknowledge' => 'no'], 'acknowledge'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidRequestInput')]
    public function test_request_rejects_invalid_input(array $overrides, string $field): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.store', $offering), $this->requestInput($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('commission_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_deadline_must_be_after_today(): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();

        foreach ([now()->subDay(), now()] as $deadline) {
            $this->actingAs($client)
                ->postJson(route('commission-requests.store', $offering), $this->requestInput(['deadline' => $deadline->toDateString()]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('deadline');
        }

        $this->actingAs($client)
            ->postJson(route('commission-requests.store', $offering), $this->requestInput(['deadline' => now()->addDay()->toDateString()]))
            ->assertOk();

        $this->assertDatabaseCount('commission_requests', 1);
    }

    public function test_invalid_classic_form_redirects_back_with_errors(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from(route('commissions.show', $offering))
            ->post(route('commission-requests.store', $offering), $this->requestInput(['acknowledge' => null]))
            ->assertRedirect(route('commissions.show', $offering))
            ->assertSessionHasErrors('acknowledge');

        $this->assertDatabaseCount('commission_requests', 0);
    }

    public function test_artist_cannot_request_their_own_offering(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->actingAs($offering->artist)
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertForbidden();

        $this->assertDatabaseCount('commission_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_paused_offering_cannot_be_requested(): void
    {
        $offering = CommissionOffering::factory()->create(['status' => 'paused']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertForbidden();

        $this->assertDatabaseCount('commission_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_closed_offering_cannot_be_requested_and_is_not_revealed(): void
    {
        $offering = CommissionOffering::factory()->create(['status' => 'closed']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertNotFound();

        $this->assertDatabaseCount('commission_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_offering_of_a_private_artist_cannot_be_requested_by_others(): void
    {

        $offering = CommissionOffering::factory()->for(User::factory()->privateProfile(), 'artist')->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertNotFound();

        $this->assertDatabaseCount('commission_requests', 0);
        Notification::assertNothingSent();
    }

    public function test_guest_and_unverified_users_cannot_request(): void
    {
        $offering = CommissionOffering::factory()->create();

        $this->post(route('commission-requests.store', $offering), $this->requestInput())
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('commission-requests.store', $offering), $this->requestInput())
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('commission_requests', 0);
    }

    /**
     * @return array<string, array{CommissionRequestStatus}>
     */
    public static function activeStatuses(): array
    {
        return [
            'pending' => [CommissionRequestStatus::Pending],
            'accepted' => [CommissionRequestStatus::Accepted],
            'in progress' => [CommissionRequestStatus::InProgress],
        ];
    }

    #[DataProvider('activeStatuses')]
    public function test_duplicate_active_request_is_rejected(CommissionRequestStatus $status): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();
        $this->createCommissionRequest($offering, $client, $status);

        $this->actingAs($client)
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertUnprocessable()
            ->assertJsonStructure(['message'])
            ->assertJsonMissingPath('redirect');

        $this->assertDatabaseCount('commission_requests', 1);
        Notification::assertNothingSent();
    }

    public function test_duplicate_active_request_redirects_back_with_an_error_for_classic_forms(): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();
        $this->createCommissionRequest($offering, $client);

        $this->actingAs($client)
            ->from(route('commissions.show', $offering))
            ->post(route('commission-requests.store', $offering), $this->requestInput())
            ->assertRedirect(route('commissions.show', $offering))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('commission_requests', 1);
    }

    /**
     * @return array<string, array{CommissionRequestStatus}>
     */
    public static function finalStatuses(): array
    {
        return [
            'completed' => [CommissionRequestStatus::Completed],
            'cancelled' => [CommissionRequestStatus::Cancelled],
            'rejected' => [CommissionRequestStatus::Rejected],
        ];
    }

    #[DataProvider('finalStatuses')]
    public function test_client_can_request_again_after_a_finished_request(CommissionRequestStatus $status): void
    {
        $offering = CommissionOffering::factory()->create();
        $client = User::factory()->create();
        $this->createCommissionRequest($offering, $client, $status);

        $this->actingAs($client)
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertOk();

        $this->assertSame(1, $offering->requests()->active()->where('client_id', $client->id)->count());
    }

    public function test_active_request_for_another_offering_or_by_another_client_does_not_block(): void
    {
        $offering = CommissionOffering::factory()->create();
        $sameArtistOffering = CommissionOffering::factory()->for($offering->artist, 'artist')->create();
        $client = User::factory()->create();
        $this->createCommissionRequest($sameArtistOffering, $client);
        $this->createCommissionRequest($offering);

        $this->actingAs($client)
            ->postJson(route('commission-requests.store', $offering), $this->requestInput())
            ->assertOk();

        $this->assertDatabaseCount('commission_requests', 3);
    }

    public function test_client_and_artist_can_view_the_request(): void
    {
        $commissionRequest = $this->createCommissionRequest(attributes: ['brief' => 'Private brief only the two parties may read.']);

        $this->actingAs($commissionRequest->client)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertSee('Private brief only the two parties may read.')
            ->assertSee('Cancel Request')
            ->assertDontSee('Accept Request');

        $this->actingAs($commissionRequest->artist)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertSee('Private brief only the two parties may read.')
            ->assertSee('Accept Request')
            ->assertSee('Decline');
    }

    public function test_other_users_cannot_view_the_request(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->get(route('commission-requests.show', $commissionRequest))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertNotFound();
    }
}
