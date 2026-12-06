<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnreadCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_conversations_not_messages(): void
    {
        $me = User::factory()->create();
        $a = User::factory()->create();
        $b = User::factory()->create();

        $withA = Conversation::between($me, $a);
        $withA->messages()->create(['user_id' => $a->id, 'body' => 'One']);
        $withA->messages()->create(['user_id' => $a->id, 'body' => 'Two']);
        Conversation::between($me, $b)->messages()->create(['user_id' => $b->id, 'body' => 'Three']);

        $this->assertSame(2, Conversation::unreadCountFor($me));
    }

    public function test_ignores_own_messages_and_messages_older_than_last_read(): void
    {
        $me = User::factory()->create();
        $artist = User::factory()->create();
        $conversation = Conversation::between($me, $artist);
        $conversation->messages()->create(['user_id' => $me->id, 'body' => 'Mine']);
        $this->assertSame(0, Conversation::unreadCountFor($me));

        $conversation->messages()->create(['user_id' => $artist->id, 'body' => 'Theirs']);
        $this->assertSame(1, Conversation::unreadCountFor($me));
        $this->assertSame(1, Conversation::unreadCountFor($artist));

        $this->travel(1)->seconds();
        $conversation->participants()->updateExistingPivot($me->id, ['last_read_at' => now()]);
        $this->assertSame(0, Conversation::unreadCountFor($me));

        $this->travel(1)->seconds();
        $conversation->messages()->create(['user_id' => $artist->id, 'body' => 'Newer']);
        $this->assertSame(1, Conversation::unreadCountFor($me));
    }

    public function test_other_peoples_conversations_do_not_count(): void
    {
        $me = User::factory()->create();
        $a = User::factory()->create();
        $b = User::factory()->create();
        Conversation::between($a, $b)->messages()->create(['user_id' => $a->id, 'body' => 'Private']);

        $this->assertSame(0, Conversation::unreadCountFor($me));
        $this->assertSame(1, Conversation::unreadCountFor($b));
    }
}
