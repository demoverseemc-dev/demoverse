<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use App\Services\GroupChatService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageReactionTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $artist;

    private Conversation $conversation;

    private Message $message;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = User::factory()->create(['name' => 'Mika Sato']);
        $this->artist = User::factory()->create(['name' => 'Rin Aoki']);
        $this->conversation = Conversation::between($this->me, $this->artist);
        $this->message = $this->conversation->messages()->create(['user_id' => $this->artist->id, 'body' => 'Your artwork looks amazing! 🔥🎨💜']);
    }

    public function test_emoji_in_message_text_are_stored_and_returned_unchanged(): void
    {
        $this->actingAs($this->me)->postJson(route('messages.store', $this->conversation), ['body' => 'Thank you!! 😭💜 ✨'])
            ->assertOk()
            ->assertJsonPath('item.body', 'Thank you!! 😭💜 ✨');

        $this->assertSame('Thank you!! 😭💜 ✨', $this->conversation->messages()->latest('id')->first()->body);
        $this->actingAs($this->me)->get(route('messages.show', $this->conversation))->assertSee('Your artwork looks amazing! 🔥🎨💜');
    }

    public function test_reacting_adds_and_a_second_tap_removes_the_reaction(): void
    {
        $url = route('messages.reactions.toggle', [$this->conversation, $this->message]);

        $this->actingAs($this->me)->postJson($url, ['emoji' => '🔥'])
            ->assertOk()
            ->assertJson(['reacted' => true, 'message_id' => $this->message->id])
            ->assertJsonPath('reactions', [['emoji' => '🔥', 'count' => 1, 'mine' => true, 'names' => ['You']]]);

        $this->actingAs($this->artist)->postJson($url, ['emoji' => '🔥'])
            ->assertOk()
            ->assertJsonPath('reactions.0.count', 2)
            ->assertJsonPath('reactions.0.names', ['Mika Sato', 'You']);

        $this->actingAs($this->me)->postJson($url, ['emoji' => '❤️'])->assertOk();
        $this->assertSame(3, MessageReaction::count());

        $this->actingAs($this->me)->postJson($url, ['emoji' => '🔥'])
            ->assertOk()
            ->assertJson(['reacted' => false])
            ->assertJsonPath('reactions', [
                ['emoji' => '❤️', 'count' => 1, 'mine' => true, 'names' => ['You']],
                ['emoji' => '🔥', 'count' => 1, 'mine' => false, 'names' => ['Rin Aoki']],
            ]);

        $this->assertSame(2, MessageReaction::count());
    }

    public function test_the_same_reaction_is_never_stored_twice(): void
    {
        MessageReaction::create(['message_id' => $this->message->id, 'user_id' => $this->me->id, 'emoji' => '👍']);

        $this->expectException(UniqueConstraintViolationException::class);
        MessageReaction::create(['message_id' => $this->message->id, 'user_id' => $this->me->id, 'emoji' => '👍']);
    }

    public function test_only_the_offered_reactions_are_accepted(): void
    {
        $this->actingAs($this->me)->postJson(route('messages.reactions.toggle', [$this->conversation, $this->message]), ['emoji' => '<b>x</b>'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['emoji' => 'That reaction is not available.']);

        $this->assertSame(0, MessageReaction::count());
    }

    public function test_outsiders_cannot_react_and_messages_must_belong_to_the_conversation(): void
    {
        $stranger = User::factory()->create();
        $otherConversation = Conversation::between($stranger, User::factory()->create());

        $this->actingAs($stranger)->postJson(route('messages.reactions.toggle', [$this->conversation, $this->message]), ['emoji' => '🔥'])
            ->assertNotFound();

        // A message id from another conversation cannot be reached through a conversation the user is in.
        $this->actingAs($stranger)->postJson(route('messages.reactions.toggle', [$otherConversation, $this->message]), ['emoji' => '🔥'])
            ->assertNotFound();

        $this->assertSame(0, MessageReaction::count());
    }

    public function test_group_notices_cannot_be_reacted_to_and_late_members_cannot_react_to_older_messages(): void
    {
        $ken = User::factory()->create();
        $group = app(GroupChatService::class)->create($this->me, 'Team', null, [$this->artist->id]);
        $notice = $group->messages()->sole();

        $this->actingAs($this->artist)->postJson(route('messages.reactions.toggle', [$group, $notice]), ['emoji' => '🔥'])->assertNotFound();

        $older = $group->messages()->create(['user_id' => $this->artist->id, 'body' => 'Before Ken']);
        $this->travel(2)->seconds();
        app(GroupChatService::class)->addMembers($group, $this->me, [$ken->id]);

        $this->actingAs($ken)->postJson(route('messages.reactions.toggle', [$group, $older]), ['emoji' => '🔥'])->assertNotFound();
        $this->assertSame(0, MessageReaction::count());
    }

    public function test_poll_returns_current_reactions_for_recent_messages(): void
    {
        MessageReaction::create(['message_id' => $this->message->id, 'user_id' => $this->artist->id, 'emoji' => '🎨']);

        $this->actingAs($this->me)->getJson(route('messages.poll', ['conversation' => $this->conversation, 'after' => $this->message->id, 'from' => $this->message->id]))
            ->assertOk()
            ->assertJsonCount(0, 'items')
            ->assertJsonPath('reactions.'.$this->message->id, [['emoji' => '🎨', 'count' => 1, 'mine' => false, 'names' => ['Rin Aoki']]]);
    }

    public function test_reactions_are_rendered_on_the_page(): void
    {
        MessageReaction::create(['message_id' => $this->message->id, 'user_id' => $this->artist->id, 'emoji' => '💜']);

        $this->actingAs($this->me)->get(route('messages.show', $this->conversation))
            ->assertOk()
            ->assertSee('data-reaction-chip', false)
            ->assertSee('Rin Aoki reacted with 💜');
    }
}
