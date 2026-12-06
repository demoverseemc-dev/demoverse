<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\User;
use App\Notifications\NewMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $artist;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = User::factory()->create();
        $this->artist = User::factory()->create();
        $this->conversation = Conversation::between($this->me, $this->artist);
    }

    public function test_sending_persists_the_message_and_returns_the_rendered_item(): void
    {
        $this->freezeSecond();

        $response = $this->actingAs($this->me)
            ->postJson(route('messages.store', $this->conversation), ['body' => '  Hey! <script>alert(1)</script>  ']);

        $message = $this->conversation->messages()->sole();

        $response->assertOk()
            ->assertExactJson([
                'message' => 'Message sent',
                'redirect' => null,
                'done' => true,
                'item' => [
                    'id' => $message->id,
                    'body' => 'Hey! <script>alert(1)</script>',
                    'mine' => true,
                    'time_iso' => now()->toIso8601String(),
                    'time_human' => now()->format('g:i A'),
                    'day_key' => now()->toDateString(),
                    'day_label' => 'Today',
                    'kind' => 'text',
                    'sender' => [
                        'id' => $this->me->id,
                        'name' => $this->me->name,
                        'username' => $this->me->username,
                        'avatar' => null,
                        'initials' => $this->me->initials(),
                    ],
                    'attachments' => [],
                    'reactions' => [],
                    'reactions_url' => route('messages.reactions.toggle', [$this->conversation, $message]),
                ],
            ]);

        $this->assertSame($this->me->id, $message->user_id);
        $this->assertSame('Hey! <script>alert(1)</script>', $message->body);
        $this->assertTrue($this->conversation->fresh()->last_message_at->equalTo(now()));
        $this->assertSame(0, Conversation::unreadCountFor($this->me));
        $this->assertSame(1, Conversation::unreadCountFor($this->artist));
    }

    public function test_body_is_required(): void
    {
        $this->actingAs($this->me)
            ->postJson(route('messages.store', $this->conversation), ['body' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body' => 'Write a message before sending.']);

        $this->assertSame(0, $this->conversation->messages()->count());
    }

    public function test_body_is_limited_to_2000_characters(): void
    {
        $this->actingAs($this->me)
            ->postJson(route('messages.store', $this->conversation), ['body' => str_repeat('a', 2001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body' => 'Messages can be up to 2,000 characters.']);

        $this->actingAs($this->me)
            ->postJson(route('messages.store', $this->conversation), ['body' => str_repeat('a', 2000)])
            ->assertOk();
    }

    public function test_non_participant_gets_404_and_nothing_is_stored(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('messages.store', $this->conversation), ['body' => 'Let me in'])
            ->assertNotFound();

        $this->assertSame(0, $this->conversation->messages()->count());
    }

    public function test_recipient_is_notified_once_until_they_read_it(): void
    {
        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'First'])->assertOk();
        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Second'])->assertOk();

        $notifications = $this->artist->notifications()->get();
        $this->assertCount(1, $notifications);
        $this->assertSame(NewMessage::class, $notifications->first()->type);
        $this->assertSame(route('messages.show', $this->conversation, false), $notifications->first()->data['url']);
        $this->assertSame('First', $notifications->first()->data['body']);
        $this->assertSame(0, $this->me->notifications()->count());
    }

    public function test_recipient_is_notified_again_after_reading_the_notification(): void
    {
        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'First'])->assertOk();
        $this->artist->unreadNotifications->markAsRead();

        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Second'])->assertOk();

        $this->assertSame(2, $this->artist->notifications()->count());
        $this->assertSame(1, $this->artist->unreadNotifications()->count());
    }

    public function test_an_unread_notification_for_another_conversation_does_not_block_this_one(): void
    {
        $other = Conversation::between(User::factory()->create(), $this->artist);
        $this->actingAs($other->participants->firstWhere('id', '!=', $this->artist->id))
            ->postJson(route('messages.store', $other), ['body' => 'Elsewhere'])->assertOk();

        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Here'])->assertOk();

        $this->assertSame(2, $this->artist->unreadNotifications()->count());
    }

    public function test_recipient_who_has_the_chat_open_is_not_notified(): void
    {
        $this->actingAs($this->artist)->getJson(route('messages.poll', $this->conversation))->assertOk();

        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Live reply'])->assertOk();

        $this->assertSame(0, $this->artist->notifications()->count());
    }

    public function test_viewing_the_conversation_marks_its_message_notification_read(): void
    {
        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Ping'])->assertOk();
        $this->assertSame(1, $this->artist->unreadNotifications()->count());

        $this->actingAs($this->artist)->get(route('messages.show', $this->conversation))->assertOk();

        $this->assertSame(0, $this->artist->unreadNotifications()->count());
    }

    public function test_no_notification_is_stored_when_the_recipient_turned_message_notifications_off(): void
    {
        $this->artist->settings->update(['notify_messages' => false]);

        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Quiet please'])->assertOk();

        $this->assertSame(1, $this->conversation->messages()->count());
        $this->assertSame(0, $this->artist->notifications()->count());
    }

    public function test_form_post_without_javascript_redirects_back_to_the_conversation(): void
    {
        $this->actingAs($this->me)
            ->post(route('messages.store', $this->conversation), ['body' => 'No JS here'])
            ->assertRedirect(route('messages.show', $this->conversation));

        $this->assertSame('No JS here', $this->conversation->messages()->sole()->body);
    }
}
