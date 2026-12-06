<?php

namespace Tests\Feature\Marketing;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ada Artist',
            'email' => 'ada@example.com',
            'topic' => 'general',
            'message' => 'Hello there, I have a question about collaborations.',
        ], $overrides);
    }

    public function test_guest_message_is_stored_and_acknowledged_as_json(): void
    {
        $this->postJson(route('contact.store'), $this->validPayload())
            ->assertOk()
            ->assertJson(['message' => 'Thanks! Your message has been sent.']);

        $this->assertDatabaseHas('contact_messages', [
            'user_id' => null,
            'name' => 'Ada Artist',
            'email' => 'ada@example.com',
            'topic' => 'general',
        ]);
    }

    public function test_signed_in_users_message_is_linked_to_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('contact.store'), $this->validPayload(['topic' => 'report']))
            ->assertOk();

        $this->assertSame($user->id, ContactMessage::sole()->user_id);
        $this->assertSame('report', ContactMessage::sole()->topic);
    }

    public function test_classic_form_post_redirects_back_with_a_flash_message(): void
    {
        $this->from(route('contact'))
            ->post(route('contact.store'), $this->validPayload())
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success', 'Thanks! Your message has been sent.');

        $this->assertDatabaseCount('contact_messages', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'unknown topic' => [['topic' => 'billing'], 'topic'],
            'missing topic' => [['topic' => ''], 'topic'],
            'message too short' => [['message' => 'Hi'], 'message'],
            'message too long' => [['message' => str_repeat('a', 5001)], 'message'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_input_is_rejected(array $overrides, string $field): void
    {
        $this->postJson(route('contact.store'), $this->validPayload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_contact_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('contact.store'), $this->validPayload())->assertOk();
        }

        $this->postJson(route('contact.store'), $this->validPayload())->assertTooManyRequests();

        $this->assertDatabaseCount('contact_messages', 5);
    }

    public function test_message_is_forwarded_by_email_only_when_a_contact_address_is_configured(): void
    {
        /** @var ArrayTransport $transport */
        $transport = Mail::mailer('array')->getSymfonyTransport();

        config(['demoverse.contact_email' => null]);
        $this->postJson(route('contact.store'), $this->validPayload())->assertOk();
        $this->assertCount(0, $transport->messages());

        config(['demoverse.contact_email' => 'team@example.com']);
        $this->postJson(route('contact.store'), $this->validPayload(['email' => 'sender@example.com']))->assertOk();

        $this->assertCount(1, $transport->messages());
        $email = $transport->messages()->first()->getOriginalMessage();
        $this->assertSame('team@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('sender@example.com', $email->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('Hello there', $email->getTextBody());
    }

    public function test_form_prefills_signed_in_user_and_shows_configured_email(): void
    {
        config(['demoverse.contact_email' => 'team@example.com']);
        $user = User::factory()->create(['name' => 'Prefilled Person', 'email' => 'prefilled@example.com']);

        $this->actingAs($user)
            ->get(route('contact'))
            ->assertOk()
            ->assertSee('value="Prefilled Person"', false)
            ->assertSee('value="prefilled@example.com"', false)
            ->assertSee('team@example.com');
    }

    public function test_topic_can_be_preselected_from_the_query_string(): void
    {
        $this->get(route('contact', ['topic' => 'report']))
            ->assertOk()
            ->assertSee('<option value="report" selected', false);

        $this->get(route('contact', ['topic' => 'nonsense']))
            ->assertOk()
            ->assertSee('<option value="general" selected', false);
    }
}
