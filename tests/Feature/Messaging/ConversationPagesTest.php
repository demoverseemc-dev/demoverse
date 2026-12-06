<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use Tests\TestCase;

class ConversationPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_shows_the_empty_state_without_conversations(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('No conversations yet')
            ->assertSee(route('artists.index'), false);
    }

    public function test_inbox_lists_conversations_with_preview_and_unread_count(): void
    {
        $me = User::factory()->create();
        $artist = User::factory()->create(['name' => 'Mika Sato']);
        $conversation = Conversation::between($me, $artist);
        $conversation->messages()->create(['user_id' => $artist->id, 'body' => 'Love your storyboard work!']);
        $conversation->messages()->create(['user_id' => $artist->id, 'body' => 'Are you open for a collab?']);
        $conversation->update(['last_message_at' => now()]);

        $empty = Conversation::between($me, User::factory()->create(['name' => 'Silent Partner']));

        $this->actingAs($me)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Mika Sato')
            ->assertSee('Are you open for a collab?')
            ->assertSee('1 unread conversation')
            ->assertSee(route('messages.show', $conversation), false)
            ->assertDontSee(route('messages.show', $empty), false);
    }

    public function test_own_last_message_preview_is_prefixed_with_you(): void
    {
        $me = User::factory()->create();
        $conversation = Conversation::between($me, User::factory()->create());
        $conversation->messages()->create(['user_id' => $me->id, 'body' => 'Sent you the brief']);

        $this->actingAs($me)->get(route('messages.index'))->assertSee('You: Sent you the brief');
    }

    public function test_showing_a_conversation_renders_history_and_marks_it_read(): void
    {
        $me = User::factory()->create();
        $artist = User::factory()->create();
        $conversation = Conversation::between($me, $artist);
        $conversation->messages()->create(['user_id' => $artist->id, 'body' => '<b>bold</b> hello']);

        $this->assertSame(1, Conversation::unreadCountFor($me));

        $this->actingAs($me)
            ->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('&lt;b&gt;bold&lt;/b&gt; hello', false)
            ->assertDontSee('<b>bold</b>', false)
            ->assertSee(Js::from(route('messages.poll', $conversation))->toHtml(), false)
            ->assertSee('Write a message…');

        $this->assertSame(0, Conversation::unreadCountFor($me));
    }

    public function test_history_shows_the_latest_fifty_with_a_load_earlier_link(): void
    {
        $me = User::factory()->create();
        $conversation = Conversation::between($me, User::factory()->create());
        $messages = collect(range(1, 55))->map(fn (int $i) => $conversation->messages()->create(['user_id' => $me->id, 'body' => "Message number {$i}."]));

        $this->actingAs($me)
            ->get(route('messages.show', $conversation))
            ->assertSee('Message number 55.')
            ->assertSee('Message number 6.')
            ->assertDontSee('Message number 5.')
            ->assertSee('Load earlier messages')
            ->assertSee(route('messages.show', ['conversation' => $conversation, 'before' => $messages[5]->id]), false);

        $this->actingAs($me)
            ->get(route('messages.show', ['conversation' => $conversation, 'before' => $messages[5]->id]))
            ->assertSee('Message number 1.')
            ->assertSee('Message number 55.')
            ->assertDontSee('Load earlier messages');
    }

    public function test_non_participant_gets_404(): void
    {
        $conversation = Conversation::between(User::factory()->create(), User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('messages.show', $conversation))
            ->assertNotFound();
    }
}
