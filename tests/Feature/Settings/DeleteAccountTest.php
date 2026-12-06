<?php

namespace Tests\Feature\Settings;

use App\Models\CommissionOffering;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_delete_an_account(): void
    {
        $this->delete(route('settings.account.destroy'), ['password' => 'password'])
            ->assertRedirect(route('login'));
    }

    public function test_the_current_password_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson(route('settings.account.destroy'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Enter your current password to delete your account.']);

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_keeps_the_account_and_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->delete(route('settings.account.destroy'), ['password' => 'not-my-password'])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasErrors(['password' => 'That password is incorrect.']);

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_correct_password_deletes_the_account_and_signs_out(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $project = Project::factory()->for($user, 'owner')->create();

        $this->actingAs($user)
            ->delete(route('settings.account.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertModelMissing($user);
        $this->assertModelMissing($project);
        $this->assertDatabaseMissing('profiles', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('user_settings', ['user_id' => $user->id]);
        $this->assertGuest();
    }

    public function test_ajax_deletion_returns_a_message_and_a_redirect_home(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson(route('settings.account.destroy'), ['password' => 'password'])
            ->assertOk()
            ->assertJsonPath('redirect', route('home'))
            ->assertJsonStructure(['message', 'redirect']);

        $this->assertModelMissing($user);
        $this->assertGuest();
    }

    public function test_deleting_the_account_removes_every_uploaded_file_but_not_other_users_files(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $paths = [
            'avatar' => 'avatars/2026/11/me.png',
            'cover' => 'covers/2026/11/me.png',
            'portfolio' => 'portfolio/2026/11/art.png',
            'project' => 'projects/2026/11/cover.png',
            'commission' => 'commissions/2026/11/sample.png',
            'unattached' => 'portfolio/2026/11/unattached.png',
        ];
        $othersFile = 'portfolio/2026/11/someone-else.png';

        foreach ([...array_values($paths), $othersFile] as $path) {
            $disk->put($path, 'image-bytes');
        }

        $user->profile->update(['avatar_path' => $paths['avatar'], 'cover_path' => $paths['cover']]);
        PortfolioItem::factory()->for($user)->create(['image_path' => $paths['portfolio']]);
        Project::factory()->for($user, 'owner')->create(['cover_path' => $paths['project']]);
        CommissionOffering::factory()->for($user, 'artist')->create(['sample_image_path' => $paths['commission']]);
        Upload::create(['user_id' => $user->id, 'kind' => 'portfolio', 'path' => $paths['unattached'], 'mime' => 'image/png', 'size' => 11]);
        PortfolioItem::factory()->for($otherUser)->create(['image_path' => $othersFile]);

        $this->actingAs($user)
            ->delete(route('settings.account.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'));

        foreach ($paths as $path) {
            $disk->assertMissing($path);
        }

        $disk->assertExists($othersFile);
        $this->assertDatabaseMissing('uploads', ['user_id' => $user->id]);
        $this->assertModelExists($otherUser);
    }
}
