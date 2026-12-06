<?php

namespace Tests\Feature\Artists;

use App\Models\CreativeRole;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Id of a seeded creative role (the roles are inserted by their migration).
     */
    private function roleId(string $slug): int
    {
        return (int) CreativeRole::query()->where('slug', $slug)->value('id');
    }

    /**
     * A valid profile form submission for the given user, with overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function profilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'username' => $user->username,
            'creative_roles' => [$this->roleId('illustrator')],
            'commission_status' => 'open',
        ], $overrides);
    }

    /**
     * Store a file on the faked public disk and record it as an unattached upload.
     */
    private function storedUpload(User $owner, string $kind, string $path): Upload
    {
        Storage::disk('public')->put($path, 'image-bytes');

        return Upload::create([
            'user_id' => $owner->id,
            'kind' => $kind,
            'disk' => 'public',
            'path' => $path,
            'original_name' => basename($path),
            'mime' => 'image/png',
            'size' => 11,
            'width' => 400,
            'height' => 400,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function pivotRoleIds(User $user): array
    {
        return $user->profile->fresh()->creativeRoles()->pluck('creative_roles.id')->sort()->values()->all();
    }

    public function test_guests_are_redirected_to_login_from_the_profile_editor(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), [])->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_edit_their_profile(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('profile.edit'))->assertRedirect(route('verification.notice'));
    }

    public function test_edit_page_prechecks_the_current_creative_roles(): void
    {
        $user = User::factory()->create();
        $user->profile->syncCreativeRoles([$this->roleId('animator'), $this->roleId('3d_artist')]);

        $content = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();

        foreach (['animator', '3d_artist'] as $slug) {
            $this->assertMatchesRegularExpression('/<sakuga-checkbox name="creative_roles\[\]" value="'.$this->roleId($slug).'"\s+checked/', $content);
        }

        foreach (['illustrator', 'other'] as $slug) {
            $this->assertDoesNotMatchRegularExpression('/<sakuga-checkbox name="creative_roles\[\]" value="'.$this->roleId($slug).'"\s+checked/', $content);
        }
    }

    public function test_several_creative_roles_are_saved_and_the_legacy_column_keeps_the_primary_role(): void
    {
        $user = User::factory()->create();
        $roles = [$this->roleId('ui_ux_designer'), $this->roleId('illustrator'), $this->roleId('game_developer')];

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['creative_roles' => $roles]))
            ->assertOk()
            ->assertJson(['message' => 'Profile updated', 'redirect' => $user->profileUrl()]);

        $this->assertSame(collect($roles)->sort()->values()->all(), $this->pivotRoleIds($user));
        $this->assertDatabaseCount('creative_role_profile', 3);
        $this->assertDatabaseHas('profiles', ['id' => $user->profile->id, 'creative_role' => 'game_developer']);
    }

    public function test_creative_roles_are_required(): void
    {
        $user = User::factory()->create();
        $payload = $this->profilePayload($user);
        unset($payload['creative_roles']);

        $this->actingAs($user)->putJson(route('profile.update'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('creative_roles');

        $this->actingAs($user)->putJson(route('profile.update'), $this->profilePayload($user, ['creative_roles' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('creative_roles');

        $this->assertDatabaseCount('creative_role_profile', 0);
    }

    public function test_duplicate_creative_roles_are_rejected(): void
    {
        $user = User::factory()->create();
        $animator = $this->roleId('animator');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['creative_roles' => [$animator, $animator]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['creative_roles.0', 'creative_roles.1']);

        $this->assertDatabaseCount('creative_role_profile', 0);
    }

    public function test_unknown_creative_role_ids_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'creative_roles' => [$this->roleId('animator'), 99999, 'painter'],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['creative_roles.1', 'creative_roles.2'])
            ->assertJsonMissingValidationErrors('creative_roles.0');

        $this->assertDatabaseCount('creative_role_profile', 0);
    }

    public function test_removing_one_role_keeps_the_others_and_moves_the_primary_role(): void
    {
        $user = User::factory()->create();
        $user->profile->syncCreativeRoles([$this->roleId('animator'), $this->roleId('illustrator'), $this->roleId('other')]);
        $this->assertDatabaseHas('profiles', ['id' => $user->profile->id, 'creative_role' => 'animator']);

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'creative_roles' => [$this->roleId('illustrator'), $this->roleId('other')],
            ]))
            ->assertOk();

        $this->assertSame(
            collect([$this->roleId('illustrator'), $this->roleId('other')])->sort()->values()->all(),
            $this->pivotRoleIds($user),
        );
        $this->assertDatabaseMissing('creative_role_profile', ['profile_id' => $user->profile->id, 'creative_role_id' => $this->roleId('animator')]);
        $this->assertDatabaseHas('profiles', ['id' => $user->profile->id, 'creative_role' => 'illustrator']);
    }

    public function test_public_profile_shows_each_saved_role_as_its_own_badge(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'creative_roles' => [$this->roleId('2d_artist'), $this->roleId('animator')],
            ]))
            ->assertOk();

        $this->get(route('artists.show', $user))
            ->assertOk()
            ->assertSeeInOrder(['<li class="badge badge-solid">Animator</li>', '<li class="badge badge-solid">2D Artist</li>'], false)
            ->assertDontSee('<li class="badge badge-solid">Other</li>', false)
            ->assertDontSee('<li class="badge badge-solid">Illustrator</li>', false);
    }

    public function test_classic_form_submission_redirects_to_the_public_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), $this->profilePayload($user, ['username' => 'fresh_handle']))
            ->assertRedirect(route('artists.show', 'fresh_handle'))
            ->assertSessionHas('success', 'Profile updated');
    }

    public function test_display_name_and_basics_are_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'name' => 'Mika Hoshino',
                'headline' => '2D animator crafting cozy worlds',
                'location' => 'Manila',
                'commission_status' => 'waitlist',
                'open_to_collaborate' => '1',
            ]))
            ->assertOk();

        $this->assertSame('Mika Hoshino', $user->fresh()->name);
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'headline' => '2D animator crafting cozy worlds',
            'location' => 'Manila',
            'commission_status' => 'waitlist',
            'collaboration_status' => 'open',
        ]);
    }

    public function test_display_name_is_required_and_needs_two_characters(): void
    {
        $user = User::factory()->create(['name' => 'Original Name']);

        foreach (['', 'A'] as $name) {
            $this->actingAs($user)
                ->putJson(route('profile.update'), $this->profilePayload($user, ['name' => $name]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('name');
        }

        $this->assertSame('Original Name', $user->fresh()->name);
    }

    public function test_username_is_normalised_to_lowercase(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['username' => '  Neon_Fox ']))
            ->assertOk()
            ->assertJsonPath('redirect', route('artists.show', 'neon_fox'));

        $this->assertSame('neon_fox', $user->fresh()->username);
    }

    public function test_user_can_keep_their_own_username(): void
    {
        $user = User::factory()->create(['username' => 'keeper']);

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['username' => 'Keeper']))
            ->assertOk();

        $this->assertSame('keeper', $user->fresh()->username);
    }

    public function test_username_taken_by_another_user_is_rejected_regardless_of_case(): void
    {
        User::factory()->create(['username' => 'TakenName']);
        $user = User::factory()->create(['username' => 'original']);

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['username' => 'takenname']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['username' => 'That username is already taken.']);

        $this->assertSame('original', $user->fresh()->username);
    }

    public function test_reserved_usernames_are_rejected(): void
    {
        $user = User::factory()->create();

        foreach (['admin', 'Settings', 'notifications'] as $reserved) {
            $this->actingAs($user)
                ->putJson(route('profile.update'), $this->profilePayload($user, ['username' => $reserved]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['username' => 'That username is reserved.']);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformedUsernames(): array
    {
        return [
            'too short' => ['ab'],
            'too long' => [str_repeat('a', 31)],
            'contains a space' => ['neon fox'],
            'contains a dash' => ['neon-fox'],
            'contains an accent' => ['émile'],
            'empty' => [''],
        ];
    }

    #[DataProvider('malformedUsernames')]
    public function test_malformed_usernames_are_rejected(string $username): void
    {
        $user = User::factory()->create(['username' => 'original']);

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['username' => $username]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');

        $this->assertSame('original', $user->fresh()->username);
    }

    public function test_social_links_must_be_https(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'social_links' => [
                    'instagram' => 'http://instagram.com/neonfox',
                    'x' => 'javascript:alert(1)',
                    'github' => 'https://github.com/neonfox',
                ],
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['social_links.instagram', 'social_links.x'])
            ->assertJsonMissingValidationErrors('social_links.github');

        $this->assertNull($user->profile->fresh()->social_links);
    }

    public function test_https_social_links_are_saved_and_shown_on_the_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'social_links' => [
                    'artstation' => 'https://www.artstation.com/neonfox',
                    'youtube' => '',
                    'myspace' => 'https://myspace.com/neonfox',
                ],
            ]))
            ->assertOk();

        $this->assertSame(['artstation' => 'https://www.artstation.com/neonfox'], $user->profile->fresh()->social_links);

        $this->get(route('artists.show', $user))
            ->assertOk()
            ->assertSee('href="https://www.artstation.com/neonfox"', false)
            ->assertDontSee('myspace.com');
    }

    public function test_public_email_is_shown_only_when_enabled_and_the_account_email_never_appears(): void
    {
        $user = User::factory()->create(['email' => 'private-login@example.com']);
        $visitor = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'public_email' => 'studio@example.com',
                'show_email' => '1',
            ]))
            ->assertOk();

        $this->actingAs($visitor)
            ->get(route('artists.show', $user))
            ->assertOk()
            ->assertSee('studio@example.com')
            ->assertDontSee('private-login@example.com');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'public_email' => 'studio@example.com',
            ]))
            ->assertOk();

        $this->assertDatabaseHas('profiles', ['user_id' => $user->id, 'public_email' => 'studio@example.com', 'show_email' => false]);

        $this->actingAs($visitor)
            ->get(route('artists.show', $user))
            ->assertOk()
            ->assertDontSee('studio@example.com')
            ->assertDontSee('private-login@example.com');
    }

    public function test_showing_the_contact_email_requires_a_valid_public_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['show_email' => '1']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('public_email');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['public_email' => 'not-an-email', 'show_email' => '1']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('public_email');
    }

    public function test_own_avatar_and_cover_uploads_are_claimed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $avatar = $this->storedUpload($user, 'avatar', 'avatars/2026/11/new-avatar.png');
        $cover = $this->storedUpload($user, 'cover', 'covers/2026/11/new-cover.png');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'avatar_upload_id' => $avatar->id,
                'cover_upload_id' => $cover->id,
            ]))
            ->assertOk();

        $profile = $user->profile->fresh();
        $this->assertSame('avatars/2026/11/new-avatar.png', $profile->avatar_path);
        $this->assertSame('covers/2026/11/new-cover.png', $profile->cover_path);
        $this->assertNotNull($avatar->fresh()->attached_at);
        $this->assertNotNull($cover->fresh()->attached_at);
    }

    public function test_upload_belonging_to_another_user_is_not_claimed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $user->profile->update(['avatar_path' => 'avatars/2026/11/current.png']);
        $foreign = $this->storedUpload(User::factory()->create(), 'avatar', 'avatars/2026/11/someone-else.png');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, [
                'name' => 'Changed Name',
                'avatar_upload_id' => $foreign->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'That upload could not be found. Please upload the image again.');

        $this->assertSame('avatars/2026/11/current.png', $user->profile->fresh()->avatar_path);
        $this->assertNotSame('Changed Name', $user->fresh()->name);
        $this->assertNull($foreign->fresh()->attached_at);
        Storage::disk('public')->assertExists('avatars/2026/11/someone-else.png');
    }

    public function test_upload_of_the_wrong_kind_is_not_claimed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $portfolioUpload = $this->storedUpload($user, 'portfolio', 'portfolio/2026/11/artwork.png');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['cover_upload_id' => $portfolioUpload->id]))
            ->assertUnprocessable();

        $this->assertNull($user->profile->fresh()->cover_path);
        $this->assertNull($portfolioUpload->fresh()->attached_at);
    }

    public function test_replacing_the_avatar_deletes_the_previous_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $old = $this->storedUpload($user, 'avatar', 'avatars/2026/10/old.png');
        $user->profile->update(['avatar_path' => $old->path]);
        $new = $this->storedUpload($user, 'avatar', 'avatars/2026/11/new.png');

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['avatar_upload_id' => $new->id]))
            ->assertOk();

        $this->assertSame('avatars/2026/11/new.png', $user->profile->fresh()->avatar_path);
        Storage::disk('public')->assertMissing('avatars/2026/10/old.png');
        Storage::disk('public')->assertExists('avatars/2026/11/new.png');
        $this->assertModelMissing($old);
    }

    public function test_resubmitting_the_current_avatar_upload_keeps_the_file(): void
    {

        Storage::fake('public');
        $user = User::factory()->create();
        $avatar = $this->storedUpload($user, 'avatar', 'avatars/2026/11/current.png');
        $payload = $this->profilePayload($user, ['avatar_upload_id' => $avatar->id]);

        $this->actingAs($user)->putJson(route('profile.update'), $payload)->assertOk();
        $this->actingAs($user)->putJson(route('profile.update'), $payload)->assertOk();

        $this->assertSame('avatars/2026/11/current.png', $user->profile->fresh()->avatar_path);
        Storage::disk('public')->assertExists('avatars/2026/11/current.png');
        $this->assertModelExists($avatar);
    }

    public function test_removing_the_cover_clears_it_and_deletes_the_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $cover = $this->storedUpload($user, 'cover', 'covers/2026/10/cover.png');
        $user->profile->update(['cover_path' => $cover->path]);

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user, ['remove_cover_upload_id' => '1']))
            ->assertOk();

        $this->assertNull($user->profile->fresh()->cover_path);
        Storage::disk('public')->assertMissing('covers/2026/10/cover.png');
    }

    public function test_saving_without_new_images_keeps_the_current_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $avatar = $this->storedUpload($user, 'avatar', 'avatars/2026/10/keep.png');
        $user->profile->update(['avatar_path' => $avatar->path]);

        $this->actingAs($user)
            ->putJson(route('profile.update'), $this->profilePayload($user))
            ->assertOk();

        $this->assertSame('avatars/2026/10/keep.png', $user->profile->fresh()->avatar_path);
        Storage::disk('public')->assertExists('avatars/2026/10/keep.png');
    }
}
