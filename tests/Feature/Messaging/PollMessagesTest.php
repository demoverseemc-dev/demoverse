<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_only_messages_newer_than_the_cursor_and_marks_them_read(): void
    {
        $me = User::factory()->create();
        $artist = User::factory()->create();
        $conversation = Conversation::between($me, $artist);
        $old = $conversation->messages()->create(['user_id' => $artist->id, 'body' => 'Old news']);

        $this->travel(1)->minutes();
        $mine = $conversation->messages()->create(['user_id' => $me->id, 'body' => 'My reply']);
        $theirs = $conversation->messages()->create(['user_id' => $artist->id, 'body' => 'Fresh news']);

        // Another conversation with unread messages keeps the global badge above zero.
        $elsewhere = Conversation::between($me, User::factory()->create());
        $elsewhere->messages()->create(['user_id' => $elsewhere->participants->firstWhere('id', '!=', $me->id)->id, 'body' => 'Hi']);

        $this->assertSame(2, Conversation::unreadCountFor($me));

        $this->travel(1)->seconds();

        $this->actingAs($me)
            ->getJson(route('messages.poll', ['conversation' => $conversation, 'after' => $old->id]))
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.id', $mine->id)
            ->assertJsonPath('items.0.mine', true)
            ->assertJsonPath('items.1.id', $theirs->id)
            ->assertJsonPath('items.1.body', 'Fresh news')
            ->assertJsonPath('items.1.mine', false)
            ->assertJsonPath('last_id', $theirs->id)
            ->assertJsonPath('unread_total', 1);

        $this->assertSame(1, Conversation::unreadCountFor($me));
    }

    public function test_returns_no_items_when_nothing_is_new(): void
    {
        $me = User::factory()->create();
        $conversation = Conversation::between($me, User::factory()->create());
        $last = $conversation->messages()->create(['user_id' => $me->id, 'body' => 'Latest']);

        $this->actingAs($me)
            ->getJson(route('messages.poll', ['conversation' => $conversation, 'after' => $last->id]))
            ->assertOk()
            ->assertJsonCount(0, 'items')
            ->assertJsonPath('last_id', null)
            ->assertJsonPath('unread_total', 0);
    }

    public function test_returns_at_most_fifty_messages(): void
    {
        $me = User::factory()->create();
        $conversation = Conversation::between($me, User::factory()->create());
        foreach (range(1, 55) as $i) {
            $conversation->messages()->create(['user_id' => $me->id, 'body' => "#{$i}"]);
        }

        $this->actingAs($me)
            ->getJson(route('messages.poll', ['conversation' => $conversation, 'after' => 0]))
            ->assertJsonCount(50, 'items')
            ->assertJsonPath('items.0.body', '#1');
    }

    public function test_rejects_an_invalid_cursor(): void
    {
        $me = User::factory()->create();
        $conversation = Conversation::between($me, User::factory()->create());

        $this->actingAs($me)
            ->getJson(route('messages.poll', ['conversation' => $conversation, 'after' => 'abc']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('after');
    }

    public function test_non_participant_gets_404(): void
    {
        $conversation = Conversation::between(User::factory()->create(), User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->getJson(route('messages.poll', $conversation))
            ->assertNotFound();
    }
}
