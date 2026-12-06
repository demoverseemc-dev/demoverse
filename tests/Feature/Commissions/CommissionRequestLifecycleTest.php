<?php

namespace Tests\Feature\Commissions;

use App\Enums\CommissionRequestStatus;
use App\Models\CommissionRequest;
use App\Models\User;
use App\Notifications\CommissionStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommissionRequestLifecycleTest extends TestCase
{
    use CreatesCommissionRequests, RefreshDatabase;

    /**
     * The status changes each party is allowed to make: [actor, from, to].
     *
     * @var array<int, array{string, string, string}>
     */
    private const ALLOWED = [
        ['artist', 'pending', 'accepted'],
        ['artist', 'pending', 'rejected'],
        ['artist', 'accepted', 'in_progress'],
        ['artist', 'accepted', 'cancelled'],
        ['artist', 'in_progress', 'completed'],
        ['artist', 'in_progress', 'cancelled'],
        ['client', 'pending', 'cancelled'],
        ['client', 'accepted', 'cancelled'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    /**
     * @return array<string, array{string, CommissionRequestStatus, CommissionRequestStatus}>
     */
    public static function allowedTransitions(): array
    {
        $cases = [];

        foreach (self::ALLOWED as [$actor, $from, $to]) {
            $cases["{$actor}: {$from} → {$to}"] = [$actor, CommissionRequestStatus::from($from), CommissionRequestStatus::from($to)];
        }

        return $cases;
    }

    /**
     * Every actor/from/to combination that is not in the allowed list.
     *
     * @return array<string, array{string, CommissionRequestStatus, CommissionRequestStatus}>
     */
    public static function forbiddenTransitions(): array
    {
        $cases = [];

        foreach (['artist', 'client'] as $actor) {
            foreach (CommissionRequestStatus::cases() as $from) {
                foreach (CommissionRequestStatus::cases() as $to) {
                    if (in_array([$actor, $from->value, $to->value], self::ALLOWED, true)) {
                        continue;
                    }

                    $cases["{$actor}: {$from->value} → {$to->value}"] = [$actor, $from, $to];
                }
            }
        }

        return $cases;
    }

    private function actor(CommissionRequest $commissionRequest, string $role): User
    {
        return $role === 'artist' ? $commissionRequest->artist : $commissionRequest->client;
    }

    private function otherParty(CommissionRequest $commissionRequest, string $role): User
    {
        return $role === 'artist' ? $commissionRequest->client : $commissionRequest->artist;
    }

    #[DataProvider('allowedTransitions')]
    public function test_allowed_transition_updates_status_and_notifies_the_other_party(
        string $role,
        CommissionRequestStatus $from,
        CommissionRequestStatus $to,
    ): void {
        $this->freezeSecond();
        $commissionRequest = $this->createCommissionRequest(status: $from);
        $actor = $this->actor($commissionRequest, $role);
        $otherParty = $this->otherParty($commissionRequest, $role);

        $this->actingAs($actor)
            ->patchJson(route('commission-requests.update', $commissionRequest), ['status' => $to->value])
            ->assertOk()
            ->assertJsonStructure(['message', 'redirect'])
            ->assertJsonPath('redirect', route('commission-requests.show', $commissionRequest));

        $commissionRequest->refresh();
        $this->assertSame($to, $commissionRequest->status);
        $this->assertTrue($commissionRequest->status_changed_at->equalTo(now()));

        Notification::assertSentTo(
            $otherParty,
            CommissionStatusUpdated::class,
            fn (CommissionStatusUpdated $notification) => $notification->commissionRequest->is($commissionRequest)
                && $notification->changedBy->is($actor),
        );
        Notification::assertNotSentTo($actor, CommissionStatusUpdated::class);
    }

    #[DataProvider('forbiddenTransitions')]
    public function test_forbidden_transition_is_rejected_without_changes(
        string $role,
        CommissionRequestStatus $from,
        CommissionRequestStatus $to,
    ): void {
        $commissionRequest = $this->createCommissionRequest(status: $from);

        $this->actingAs($this->actor($commissionRequest, $role))
            ->patchJson(route('commission-requests.update', $commissionRequest), ['status' => $to->value])
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $commissionRequest->refresh();
        $this->assertSame($from, $commissionRequest->status);
        $this->assertNull($commissionRequest->status_changed_at);
        Notification::assertNothingSent();
    }

    public function test_full_artist_workflow_from_pending_to_completed(): void
    {
        $commissionRequest = $this->createCommissionRequest();
        $artist = $commissionRequest->artist;

        foreach ([CommissionRequestStatus::Accepted, CommissionRequestStatus::InProgress, CommissionRequestStatus::Completed] as $status) {
            $this->actingAs($artist)
                ->patchJson(route('commission-requests.update', $commissionRequest), ['status' => $status->value])
                ->assertOk();
        }

        $this->assertSame(CommissionRequestStatus::Completed, $commissionRequest->fresh()->status);
        Notification::assertSentToTimes($commissionRequest->client, CommissionStatusUpdated::class, 3);
    }

    public function test_classic_form_transition_redirects_to_the_request_with_success_flash(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->actingAs($commissionRequest->artist)
            ->patch(route('commission-requests.update', $commissionRequest), ['status' => 'accepted'])
            ->assertRedirect(route('commission-requests.show', $commissionRequest))
            ->assertSessionHas('success');

        $this->assertSame(CommissionRequestStatus::Accepted, $commissionRequest->fresh()->status);
    }

    public function test_classic_form_forbidden_transition_redirects_back_with_error_flash(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->actingAs($commissionRequest->client)
            ->from(route('commission-requests.show', $commissionRequest))
            ->patch(route('commission-requests.update', $commissionRequest), ['status' => 'accepted'])
            ->assertRedirect(route('commission-requests.show', $commissionRequest))
            ->assertSessionHas('error');

        $this->assertSame(CommissionRequestStatus::Pending, $commissionRequest->fresh()->status);
    }

    public function test_third_party_cannot_change_the_status_and_the_request_is_not_revealed(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->actingAs(User::factory()->create())
            ->patchJson(route('commission-requests.update', $commissionRequest), ['status' => 'cancelled'])
            ->assertNotFound();

        $this->assertSame(CommissionRequestStatus::Pending, $commissionRequest->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_guest_cannot_change_the_status(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->patch(route('commission-requests.update', $commissionRequest), ['status' => 'cancelled'])
            ->assertRedirect(route('login'));

        $this->assertSame(CommissionRequestStatus::Pending, $commissionRequest->fresh()->status);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidStatusInput(): array
    {
        return [
            'missing status' => [[], 'status'],
            'unknown status' => [['status' => 'archived'], 'status'],
            'note too long' => [['status' => 'accepted', 'artist_note' => str_repeat('a', 1001)], 'artist_note'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidStatusInput')]
    public function test_status_update_validates_input(array $input, string $field): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->actingAs($commissionRequest->artist)
            ->patchJson(route('commission-requests.update', $commissionRequest), $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(CommissionRequestStatus::Pending, $commissionRequest->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_artist_note_is_saved_with_an_artist_status_change(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->actingAs($commissionRequest->artist)
            ->patchJson(route('commission-requests.update', $commissionRequest), [
                'status' => 'accepted',
                'artist_note' => 'Happy to take this on — I will send sketches by Friday.',
            ])
            ->assertOk();

        $this->assertSame('Happy to take this on — I will send sketches by Friday.', $commissionRequest->fresh()->artist_note);
    }

    public function test_empty_artist_note_keeps_the_previous_note(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Accepted, attributes: ['artist_note' => 'Earlier note.']);

        $this->actingAs($commissionRequest->artist)
            ->patchJson(route('commission-requests.update', $commissionRequest), ['status' => 'in_progress', 'artist_note' => ''])
            ->assertOk();

        $this->assertSame('Earlier note.', $commissionRequest->fresh()->artist_note);
    }

    public function test_client_cannot_set_the_artist_note(): void
    {
        $commissionRequest = $this->createCommissionRequest();

        $this->actingAs($commissionRequest->client)
            ->patchJson(route('commission-requests.update', $commissionRequest), [
                'status' => 'cancelled',
                'artist_note' => 'Pretending to be the artist.',
            ])
            ->assertOk();

        $commissionRequest->refresh();
        $this->assertSame(CommissionRequestStatus::Cancelled, $commissionRequest->status);
        $this->assertNull($commissionRequest->artist_note);
    }

    public function test_request_page_offers_only_the_actions_the_viewer_may_take(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::InProgress);

        $this->actingAs($commissionRequest->artist)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertSee('Mark Completed')
            ->assertSee('Cancel Commission')
            ->assertDontSee('Accept Request');

        $this->actingAs($commissionRequest->client)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertDontSee('Mark Completed')
            ->assertDontSee('Cancel Request');
    }
}
