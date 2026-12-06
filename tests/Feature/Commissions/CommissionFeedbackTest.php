<?php

namespace Tests\Feature\Commissions;

use App\Enums\CommissionRequestStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommissionFeedbackTest extends TestCase
{
    use CreatesCommissionRequests, RefreshDatabase;

    public function test_client_can_leave_private_feedback_on_a_completed_commission(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs($commissionRequest->client)
            ->post(route('commission-requests.feedback', $commissionRequest), [
                'client_rating' => 4,
                'client_feedback' => 'Great communication and a lovely final piece.',
            ])
            ->assertRedirect(route('commission-requests.show', $commissionRequest))
            ->assertSessionHas('success');

        $commissionRequest->refresh();
        $this->assertSame(4, $commissionRequest->client_rating);
        $this->assertSame('Great communication and a lovely final piece.', $commissionRequest->client_feedback);
    }

    public function test_feedback_via_ajax_returns_message_and_redirect(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs($commissionRequest->client)
            ->postJson(route('commission-requests.feedback', $commissionRequest), ['client_rating' => 5])
            ->assertOk()
            ->assertJsonStructure(['message', 'redirect'])
            ->assertJsonPath('redirect', route('commission-requests.show', $commissionRequest));

        $commissionRequest->refresh();
        $this->assertSame(5, $commissionRequest->client_rating);
        $this->assertNull($commissionRequest->client_feedback);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function boundaryRatings(): array
    {
        return [
            'lowest' => [1],
            'highest' => [5],
        ];
    }

    #[DataProvider('boundaryRatings')]
    public function test_ratings_from_one_to_five_are_accepted(int $rating): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs($commissionRequest->client)
            ->postJson(route('commission-requests.feedback', $commissionRequest), ['client_rating' => $rating])
            ->assertOk();

        $this->assertSame($rating, $commissionRequest->fresh()->client_rating);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidFeedbackInput(): array
    {
        return [
            'missing rating' => [[], 'client_rating'],
            'rating below one' => [['client_rating' => 0], 'client_rating'],
            'rating above five' => [['client_rating' => 6], 'client_rating'],
            'fractional rating' => [['client_rating' => 3.5], 'client_rating'],
            'non numeric rating' => [['client_rating' => 'great'], 'client_rating'],
            'feedback too long' => [['client_rating' => 4, 'client_feedback' => str_repeat('a', 2001)], 'client_feedback'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidFeedbackInput')]
    public function test_feedback_rejects_invalid_input(array $input, string $field): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs($commissionRequest->client)
            ->postJson(route('commission-requests.feedback', $commissionRequest), $input)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertNull($commissionRequest->fresh()->client_rating);
    }

    /**
     * @return array<string, array{CommissionRequestStatus}>
     */
    public static function unfinishedOrTerminatedStatuses(): array
    {
        return [
            'pending' => [CommissionRequestStatus::Pending],
            'accepted' => [CommissionRequestStatus::Accepted],
            'in progress' => [CommissionRequestStatus::InProgress],
            'cancelled' => [CommissionRequestStatus::Cancelled],
            'rejected' => [CommissionRequestStatus::Rejected],
        ];
    }

    #[DataProvider('unfinishedOrTerminatedStatuses')]
    public function test_feedback_is_only_possible_once_the_commission_is_completed(CommissionRequestStatus $status): void
    {
        $commissionRequest = $this->createCommissionRequest(status: $status);

        $this->actingAs($commissionRequest->client)
            ->postJson(route('commission-requests.feedback', $commissionRequest), ['client_rating' => 5])
            ->assertForbidden();

        $this->assertNull($commissionRequest->fresh()->client_rating);
    }

    public function test_artist_cannot_leave_feedback(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs($commissionRequest->artist)
            ->postJson(route('commission-requests.feedback', $commissionRequest), ['client_rating' => 5])
            ->assertForbidden();

        $this->assertNull($commissionRequest->fresh()->client_rating);
    }

    public function test_third_party_cannot_leave_feedback_and_the_request_is_not_revealed(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs(User::factory()->create())
            ->postJson(route('commission-requests.feedback', $commissionRequest), ['client_rating' => 1])
            ->assertNotFound();

        $this->assertNull($commissionRequest->fresh()->client_rating);
    }

    public function test_guest_cannot_leave_feedback(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->post(route('commission-requests.feedback', $commissionRequest), ['client_rating' => 1])
            ->assertRedirect(route('login'));

        $this->assertNull($commissionRequest->fresh()->client_rating);
    }

    public function test_feedback_can_only_be_left_once(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);

        $this->actingAs($commissionRequest->client)
            ->postJson(route('commission-requests.feedback', $commissionRequest), [
                'client_rating' => 5,
                'client_feedback' => 'First and final feedback.',
            ])
            ->assertOk();

        $this->actingAs($commissionRequest->client)
            ->postJson(route('commission-requests.feedback', $commissionRequest), [
                'client_rating' => 1,
                'client_feedback' => 'Trying to overwrite it.',
            ])
            ->assertForbidden();

        $commissionRequest->refresh();
        $this->assertSame(5, $commissionRequest->client_rating);
        $this->assertSame('First and final feedback.', $commissionRequest->client_feedback);
    }

    public function test_client_sees_the_feedback_form_only_while_feedback_can_be_left(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed);
        $formAction = route('commission-requests.feedback', $commissionRequest);

        $this->actingAs($commissionRequest->client)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertSee($formAction);

        $this->actingAs($commissionRequest->artist)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertDontSee($formAction);

        $commissionRequest->update(['client_rating' => 3]);

        $this->actingAs($commissionRequest->client)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertDontSee($formAction);
    }

    public function test_feedback_is_visible_to_both_parties_but_not_to_anyone_else(): void
    {
        $commissionRequest = $this->createCommissionRequest(status: CommissionRequestStatus::Completed, attributes: [
            'client_rating' => 2,
            'client_feedback' => 'Confidential remarks about the collaboration.',
        ]);
        $offering = $commissionRequest->offering;
        $artist = $commissionRequest->artist;

        $this->actingAs($commissionRequest->client)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertSee('Confidential remarks about the collaboration.')
            ->assertSee('Rated 2 out of 5');

        $this->actingAs($artist)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertOk()
            ->assertSee('Confidential remarks about the collaboration.')
            ->assertSee('Rated 2 out of 5');

        $thirdParty = User::factory()->create();

        $this->actingAs($thirdParty)
            ->get(route('commission-requests.show', $commissionRequest))
            ->assertNotFound();

        $this->actingAs($thirdParty)
            ->get(route('commissions.show', $offering))
            ->assertOk()
            ->assertDontSee('Confidential remarks about the collaboration.')
            ->assertDontSee('Rated 2 out of 5');

        $this->actingAs($thirdParty)
            ->get(route('artists.show', $artist))
            ->assertOk()
            ->assertDontSee('Confidential remarks about the collaboration.')
            ->assertDontSee('Rated 2 out of 5');
    }
}
