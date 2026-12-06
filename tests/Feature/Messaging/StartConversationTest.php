<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StartConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $artist = User::factory()->create();

        $this->post(route('messages.start', $artist))->assertRedirect(route('login'));
    }

    public function test_starting_creates_one_conversation_and_redirects_to_it(): void
    {
        $me = User::factory()->create();
        $artist = User::factory()->create();

        $response = $this->actingAs($me)->post(route('messages.start', $artist));

        $conversation = Conversation::sole();
        $response->assertRedirect(route('messages.show', $conversation));
        $this->assertEqualsCanonicalizing([$me->id, $artist->id], $conversation->participants()->pluck('users.id')->all());

        // Starting again (from either side) reuses the same conversation.
        $this->actingAs($artist)->post(route('messages.start', $me))->assertRedirect(route('messages.show', $conversation));
        $this->assertSame(1, Conversation::count());
    }

    public function test_json_callers_receive_the_redirect_url(): void
    {
        $me = User::factory()->create();
        $artist = User::factory()->create();

        $this->actingAs($me)
            ->postJson(route('messages.start', $artist))
            ->assertOk()
            ->assertJson(['redirect' => route('messages.show', Conversation::sole())]);
    }

    public function test_messaging_yourself_is_forbidden(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->postJson(route('messages.start', $me))
            ->assertForbidden()
            ->assertJson(['message' => "You can't start a conversation with yourself."]);

        $this->assertSame(0, Conversation::count());
    }

    public function test_forbidden_form_post_redirects_back_with_an_error(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->from(route('dashboard'))
            ->post(route('messages.start', $me))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_closed_inbox_blocks_strangers(): void
    {
        $stranger = User::factory()->create();
        $artist = User::factory()->create();
        $artist->settings->update(['allow_messages_from_anyone' => false]);

        $this->actingAs($stranger)
            ->postJson(route('messages.start', $artist))
            ->assertForbidden()
            ->assertJson(['message' => "{$artist->name} only accepts messages from people they follow."]);

        $this->assertSame(0, Conversation::count());
    }

    public function test_closed_inbox_allows_people_the_recipient_follows(): void
    {
        $friend = User::factory()->create();
        $artist = User::factory()->create();
        $artist->settings->update(['allow_messages_from_anyone' => false]);
        $artist->following()->attach($friend);

        $this->actingAs($friend)
            ->post(route('messages.start', $artist))
            ->assertRedirect(route('messages.show', Conversation::sole()));
    }

    public function test_following_the_recipient_is_not_enough_for_a_closed_inbox(): void
    {
        $fan = User::factory()->create();
        $artist = User::factory()->create();
        $artist->settings->update(['allow_messages_from_anyone' => false]);
        $fan->following()->attach($artist);

        $this->actingAs($fan)->postJson(route('messages.start', $artist))->assertForbidden();
    }
}
