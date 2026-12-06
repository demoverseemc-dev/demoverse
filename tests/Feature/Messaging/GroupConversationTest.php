<?php

namespace Tests\Feature\Messaging;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\GroupMemberAdded;
use App\Notifications\GroupMemberRemoved;
use App\Notifications\NewMessage;
use App\Services\GroupChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GroupConversationTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $owner;

    private User $rin;

    private User $ken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Mika Sato']);
        $this->rin = User::factory()->create(['name' => 'Rin Aoki']);
        $this->ken = User::factory()->create(['name' => 'Ken Ito']);
    }

    /**
     * @param  array<int, User>  $members
     */
    private function makeGroup(array $members, string $name = 'Neon City Team'): Conversation
    {
        return app(GroupChatService::class)->create($this->owner, $name, null, collect($members)->pluck('id')->all());
    }

    public function test_creating_a_group_stores_owner_members_and_a_notice(): void
    {
        $response = $this->actingAs($this->owner)->postJson(route('messages.groups.store'), [
            'name' => '  Neon City Team ',
            'description' => 'Animation crew',
            'member_ids' => [$this->rin->id, $this->ken->id],
        ]);

        $group = Conversation::query()->groups()->sole();

        $response->assertOk()
            ->assertJson(['message' => 'Group created', 'redirect' => route('messages.show', $group), 'conversation_id' => $group->id]);

        $this->assertSame('Neon City Team', $group->name);
        $this->assertSame('Animation crew', $group->description);
        $this->assertSame($this->owner->id, $group->owner_id);
        $this->assertSame(Conversation::ROLE_OWNER, $group->roleOf($this->owner));
        $this->assertSame(Conversation::ROLE_MEMBER, $group->roleOf($this->rin));
        $this->assertSame(Conversation::ROLE_MEMBER, $group->roleOf($this->ken));
        $this->assertSame('Mika Sato created the group', $group->messages()->sole()->body);
        $this->assertSame(Message::KIND_SYSTEM, $group->messages()->sole()->kind);

        $this->assertSame(1, $this->rin->notifications()->where('type', GroupMemberAdded::class)->count());
        $this->assertSame('Mika Sato added you to Neon City Team', $this->rin->notifications()->first()->data['title']);
        $this->assertSame(0, $this->owner->notifications()->count());
    }

    public function test_a_new_group_appears_in_every_members_inbox_with_a_group_marker(): void
    {
        $group = $this->makeGroup([$this->rin]);

        $this->actingAs($this->rin)->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Neon City Team')
            ->assertSee('data-type="group"', false)
            ->assertSee(route('messages.show', $group), false);

        $this->actingAs($this->ken)->get(route('messages.index'))->assertDontSee('Neon City Team');
    }

    public function test_group_creation_is_validated(): void
    {
        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => '', 'member_ids' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Give your group a name.', 'member_ids' => 'Choose at least one person.']);

        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => 'Team', 'member_ids' => [$this->rin->id, $this->rin->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids.1' => 'Each person can only be added once.']);

        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => 'Team', 'member_ids' => [999999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids' => 'One of the selected people no longer exists.']);

        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => 'Team', 'member_ids' => [$this->owner->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids']);

        $this->assertSame(0, Conversation::query()->groups()->count());
    }

    public function test_people_who_do_not_accept_messages_from_the_creator_cannot_be_added(): void
    {
        $this->ken->settings->update(['allow_messages_from_anyone' => false]);
        $unverified = User::factory()->unverified()->create();

        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => 'Team', 'member_ids' => [$this->rin->id, $this->ken->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids' => 'Ken Ito can’t be added to groups by you.']);

        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => 'Team', 'member_ids' => [$unverified->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids']);

        $this->assertSame(0, Conversation::query()->groups()->count());
    }

    public function test_the_member_limit_is_enforced(): void
    {
        config(['demoverse.messaging.group_max_members' => 3]);
        $extra = User::factory()->create();

        $this->actingAs($this->owner)->postJson(route('messages.groups.store'), ['name' => 'Team', 'member_ids' => [$this->rin->id, $this->ken->id, $extra->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids']);

        $group = $this->makeGroup([$this->rin, $this->ken]);

        $this->actingAs($this->owner)->postJson(route('messages.groups.members.add', $group), ['member_ids' => [$extra->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids' => 'Groups can have up to 3 members.']);
    }

    public function test_group_avatar_is_private_to_members(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->actingAs($this->owner)->post(route('messages.groups.store'), [
            'name' => 'Team',
            'member_ids' => [$this->rin->id],
            'avatar' => UploadedFile::fake()->createWithContent('team.png', base64_decode(self::PNG)),
        ], ['Accept' => 'application/json'])->assertOk();

        $group = Conversation::query()->groups()->sole();
        $this->assertNotNull($group->avatar_path);
        Storage::disk('local')->assertExists($group->avatar_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->actingAs($this->rin)->get(route('messages.groups.avatar', $group))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->ken)->get(route('messages.groups.avatar', $group))->assertNotFound();
    }

    public function test_members_can_send_and_everyone_else_is_notified(): void
    {
        $group = $this->makeGroup([$this->rin, $this->ken]);
        $this->rin->notifications()->delete();
        $this->ken->notifications()->delete();
        // The creator just opened the group, so for a few polling intervals they count as "in the chat".
        $this->travel(1)->minutes();

        $this->actingAs($this->rin)->postJson(route('messages.store', $group), ['body' => 'Storyboard v2 is up 🎨'])
            ->assertOk()
            ->assertJsonPath('item.body', 'Storyboard v2 is up 🎨')
            ->assertJsonPath('item.sender.name', 'Rin Aoki');

        $this->assertSame(0, $this->rin->notifications()->count());

        foreach ([$this->owner, $this->ken] as $member) {
            $notification = $member->notifications()->where('type', NewMessage::class)->sole();
            $this->assertSame('New message in Neon City Team', $notification->data['title']);
            $this->assertSame('Rin Aoki: Storyboard v2 is up 🎨', $notification->data['body']);
            $this->assertSame(1, Conversation::unreadCountFor($member));
        }
    }

    public function test_system_notices_never_make_a_group_unread(): void
    {
        $this->makeGroup([$this->rin]);

        $this->assertSame(0, Conversation::unreadCountFor($this->rin));
    }

    public function test_non_members_cannot_see_or_post_into_a_group(): void
    {
        $group = $this->makeGroup([$this->rin]);

        $this->actingAs($this->ken)->get(route('messages.show', $group))->assertNotFound();
        $this->actingAs($this->ken)->getJson(route('messages.poll', $group))->assertNotFound();
        $this->actingAs($this->ken)->postJson(route('messages.store', $group), ['body' => 'hi'])->assertNotFound();
        $this->actingAs($this->ken)->getJson(route('messages.groups.members', $group))->assertNotFound();
        $this->actingAs($this->ken)->postJson(route('messages.groups.update', $group), ['name' => 'Hijacked'])->assertNotFound();
        $this->actingAs($this->ken)->postJson(route('messages.groups.leave', $group))->assertNotFound();

        $this->assertSame('Neon City Team', $group->fresh()->name);
    }

    public function test_owner_and_admins_can_add_members_but_ordinary_members_cannot(): void
    {
        $group = $this->makeGroup([$this->rin]);
        $nao = User::factory()->create(['name' => 'Nao Kim']);

        $this->actingAs($this->rin)->postJson(route('messages.groups.members.add', $group), ['member_ids' => [$this->ken->id]])
            ->assertForbidden();

        $this->actingAs($this->owner)->postJson(route('messages.groups.members.add', $group), ['member_ids' => [$this->ken->id]])
            ->assertOk()
            ->assertJson(['message' => 'Ken Ito was added'])
            ->assertJsonCount(3, 'group.members');

        $this->actingAs($this->owner)->postJson(route('messages.groups.members.add', $group), ['member_ids' => [$this->ken->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['member_ids' => 'Ken Ito is already in this group.']);

        app(GroupChatService::class)->changeRole($group, $this->owner, $this->rin, Conversation::ROLE_ADMIN);

        $this->actingAs($this->rin)->postJson(route('messages.groups.members.add', $group), ['member_ids' => [$nao->id]])->assertOk();

        $this->assertTrue($group->hasParticipant($nao));
        $this->assertSame('Rin Aoki added Nao Kim', $group->messages()->latest('id')->first()->body);
        $this->assertSame(1, $nao->notifications()->where('type', GroupMemberAdded::class)->count());
    }

    public function test_new_members_only_see_messages_from_when_they_joined(): void
    {
        $group = $this->makeGroup([$this->rin]);
        $this->travel(-1)->minutes();
        $this->actingAs($this->rin)->postJson(route('messages.store', $group), ['body' => 'Before Ken joined']);
        $this->travelBack();
        $this->travel(1)->seconds();

        app(GroupChatService::class)->addMembers($group, $this->owner, [$this->ken->id]);
        $this->travel(1)->seconds();
        $this->actingAs($this->rin)->postJson(route('messages.store', $group), ['body' => 'Welcome Ken']);

        $this->actingAs($this->ken)->get(route('messages.show', $group))
            ->assertOk()
            ->assertSee('Welcome Ken')
            ->assertSee('Mika Sato added Ken Ito')
            ->assertDontSee('Before Ken joined');

        $this->actingAs($this->ken)->getJson(route('messages.poll', $group))
            ->assertOk()
            ->assertJsonMissing(['body' => 'Before Ken joined']);
    }

    public function test_removing_a_member_ends_their_access_and_clears_their_message_notifications(): void
    {
        $group = $this->makeGroup([$this->rin, $this->ken]);
        $this->actingAs($this->rin)->postJson(route('messages.store', $group), ['body' => 'Secret plan']);
        $this->assertSame(1, $this->ken->notifications()->where('type', NewMessage::class)->count());

        $this->actingAs($this->owner)->deleteJson(route('messages.groups.members.remove', [$group, $this->ken]))
            ->assertOk()
            ->assertJson(['message' => 'Ken Ito was removed'])
            ->assertJsonCount(2, 'group.members');

        $this->assertFalse($group->hasParticipant($this->ken));
        $this->assertSame(0, $this->ken->notifications()->whereIn('type', [NewMessage::class, GroupMemberAdded::class])->count());
        $removed = $this->ken->notifications()->where('type', GroupMemberRemoved::class)->sole();
        $this->assertSame(route('messages.index', [], false), $removed->data['url']);
        $this->assertStringNotContainsString('Secret plan', json_encode($removed->data));

        $this->actingAs($this->ken)->get(route('messages.show', $group))->assertNotFound();
        $this->actingAs($this->ken)->getJson(route('messages.poll', $group))->assertNotFound();
        $this->actingAs($this->ken)->postJson(route('messages.store', $group), ['body' => 'still here?'])->assertNotFound();
        $this->actingAs($this->ken)->get(route('messages.index'))->assertDontSee('Neon City Team');
        $this->assertSame(0, Conversation::unreadCountFor($this->ken));
    }

    public function test_removal_permissions_follow_roles(): void
    {
        $nao = User::factory()->create();
        $group = $this->makeGroup([$this->rin, $this->ken, $nao]);
        $service = app(GroupChatService::class);
        $service->changeRole($group, $this->owner, $this->rin, Conversation::ROLE_ADMIN);
        $service->changeRole($group, $this->owner, $this->ken, Conversation::ROLE_ADMIN);

        // Ordinary members remove nobody; admins cannot remove the owner or other admins.
        $this->actingAs($nao)->deleteJson(route('messages.groups.members.remove', [$group, $this->rin]))->assertForbidden();
        $this->actingAs($this->rin)->deleteJson(route('messages.groups.members.remove', [$group, $this->owner]))->assertForbidden();
        $this->actingAs($this->rin)->deleteJson(route('messages.groups.members.remove', [$group, $this->ken]))->assertForbidden();
        $this->actingAs($this->rin)->deleteJson(route('messages.groups.members.remove', [$group, $this->rin]))->assertForbidden();

        // Admins remove ordinary members; the owner removes admins.
        $this->actingAs($this->rin)->deleteJson(route('messages.groups.members.remove', [$group, $nao]))->assertOk();
        $this->actingAs($this->owner)->deleteJson(route('messages.groups.members.remove', [$group, $this->ken]))->assertOk();

        $this->assertEqualsCanonicalizing([$this->owner->id, $this->rin->id], $group->members()->pluck('users.id')->all());
    }

    public function test_only_the_owner_changes_roles(): void
    {
        $group = $this->makeGroup([$this->rin, $this->ken]);
        app(GroupChatService::class)->changeRole($group, $this->owner, $this->rin, Conversation::ROLE_ADMIN);

        $this->actingAs($this->rin)->patchJson(route('messages.groups.members.role', [$group, $this->ken]), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($this->owner)->patchJson(route('messages.groups.members.role', [$group, $this->ken]), ['role' => 'owner'])->assertUnprocessable();

        $this->actingAs($this->owner)->patchJson(route('messages.groups.members.role', [$group, $this->ken]), ['role' => 'admin'])
            ->assertOk()
            ->assertJson(['message' => 'Ken Ito is now an admin']);
        $this->actingAs($this->owner)->patchJson(route('messages.groups.members.role', [$group, $this->rin]), ['role' => 'member'])->assertOk();

        $this->assertSame(Conversation::ROLE_ADMIN, $group->roleOf($this->ken));
        $this->assertSame(Conversation::ROLE_MEMBER, $group->roleOf($this->rin));
    }

    public function test_members_can_leave_and_lose_access(): void
    {
        $group = $this->makeGroup([$this->rin, $this->ken]);

        $this->actingAs($this->ken)->postJson(route('messages.groups.leave', $group))
            ->assertOk()
            ->assertJson(['message' => 'You left Neon City Team', 'redirect' => route('messages.index')]);

        $this->assertFalse($group->hasParticipant($this->ken));
        $this->assertSame('Ken Ito left the group', $group->messages()->latest('id')->first()->body);
        $this->actingAs($this->ken)->get(route('messages.show', $group))->assertNotFound();
    }

    public function test_an_owner_who_leaves_hands_the_group_to_an_admin_first_then_the_longest_standing_member(): void
    {
        $group = $this->makeGroup([$this->rin]);
        $this->travel(5)->seconds();
        app(GroupChatService::class)->addMembers($group, $this->owner, [$this->ken->id]);
        app(GroupChatService::class)->changeRole($group, $this->owner, $this->ken, Conversation::ROLE_ADMIN);

        $this->actingAs($this->owner)->postJson(route('messages.groups.leave', $group))->assertOk();

        $group->refresh();
        $this->assertSame($this->ken->id, $group->owner_id);
        $this->assertSame(Conversation::ROLE_OWNER, $group->roleOf($this->ken));
        $this->assertSame('Ken Ito is now the group owner', $group->messages()->latest('id')->first()->body);

        $this->actingAs($this->ken)->postJson(route('messages.groups.leave', $group))->assertOk();

        $this->assertSame($this->rin->id, $group->fresh()->owner_id);
        $this->assertSame(Conversation::ROLE_OWNER, $group->roleOf($this->rin));
    }

    public function test_owners_and_admins_can_edit_details_but_members_cannot(): void
    {
        $group = $this->makeGroup([$this->rin]);

        $this->actingAs($this->rin)->postJson(route('messages.groups.update', $group), ['name' => 'Renamed'])->assertForbidden();

        $this->actingAs($this->owner)->postJson(route('messages.groups.update', $group), ['name' => 'Sky Fortress', 'description' => 'Game jam'])
            ->assertOk()
            ->assertJsonPath('group.name', 'Sky Fortress')
            ->assertJsonPath('group.description', 'Game jam');

        $this->assertSame('Sky Fortress', $group->fresh()->name);
        $this->assertSame('Mika Sato renamed the group to “Sky Fortress”', $group->messages()->latest('id')->first()->body);
    }

    public function test_poll_reports_membership_changes_only_when_they_happen(): void
    {
        $group = $this->makeGroup([$this->rin]);

        $first = $this->actingAs($this->rin)->getJson(route('messages.poll', $group))->assertOk();
        $version = $first->json('group.members_version');
        $this->assertCount(2, $first->json('group.members'));

        $this->actingAs($this->rin)->getJson(route('messages.poll', ['conversation' => $group, 'members' => $version]))
            ->assertOk()
            ->assertJsonMissingPath('group.members');

        app(GroupChatService::class)->addMembers($group, $this->owner, [$this->ken->id]);

        $this->actingAs($this->rin)->getJson(route('messages.poll', ['conversation' => $group, 'members' => $version]))
            ->assertOk()
            ->assertJsonCount(3, 'group.members');
    }

    public function test_inbox_poll_returns_changed_rows_and_groups_the_user_was_removed_from(): void
    {
        $group = $this->makeGroup([$this->rin, $this->ken]);
        $since = now()->subSecond()->toIso8601String();

        $this->actingAs($this->owner)->postJson(route('messages.store', $group), ['body' => 'Ping']);
        app(GroupChatService::class)->removeMember($group, $this->owner, $this->ken);

        $this->actingAs($this->rin)->getJson(route('messages.inbox', ['since' => $since]))
            ->assertOk()
            ->assertJsonPath('rows.0.id', $group->id)
            ->assertJsonPath('rows.0.type', 'group')
            ->assertJsonPath('rows.0.unread', 1);

        $this->actingAs($this->ken)->getJson(route('messages.inbox', ['since' => $since]))
            ->assertOk()
            ->assertJsonCount(0, 'rows')
            ->assertJsonPath('removed', [$group->id]);
    }

    public function test_people_search_lists_messageable_people_and_skips_current_members(): void
    {
        $group = $this->makeGroup([$this->rin]);
        $this->ken->settings->update(['allow_messages_from_anyone' => false]);
        $riku = User::factory()->create(['name' => 'Riku Mori']);

        $this->actingAs($this->owner)->getJson(route('messages.people', ['q' => 'ri']))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Rin Aoki'])
            ->assertJsonFragment(['name' => 'Riku Mori']);

        $this->actingAs($this->owner)->getJson(route('messages.people', ['q' => 'ri', 'conversation' => $group->id]))
            ->assertOk()
            ->assertJsonMissing(['name' => 'Rin Aoki'])
            ->assertJsonFragment(['name' => 'Riku Mori']);

        $this->actingAs($this->owner)->getJson(route('messages.people', ['q' => 'ken']))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        $this->actingAs($this->rin)->getJson(route('messages.people', ['q' => 'ri', 'conversation' => $group->id]))->assertNotFound();
        $this->actingAs($riku)->getJson(route('messages.people', ['q' => 'ri', 'conversation' => $group->id]))->assertNotFound();
    }

    public function test_existing_direct_conversations_keep_working_alongside_groups(): void
    {
        $direct = Conversation::between($this->owner, $this->rin);
        $direct->messages()->create(['user_id' => $this->rin->id, 'body' => 'Old direct message']);
        $direct->update(['last_message_at' => now()]);
        $this->makeGroup([$this->rin]);

        $this->assertTrue($direct->fresh()->isDirect());

        $this->actingAs($this->owner)->get(route('messages.show', $direct))
            ->assertOk()
            ->assertSee('Old direct message')
            ->assertSee('data-type="direct"', false)
            ->assertSee('data-type="group"', false);

        $this->actingAs($this->owner)->postJson(route('messages.groups.leave', $direct))->assertNotFound();
    }
}
