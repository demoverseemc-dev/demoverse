<?php

namespace Tests\Feature\Premium;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileCustomizationTest extends TestCase
{
    use RefreshDatabase;

    /** A real 1x1 GIF. */
    private const GIF_1X1 = 'R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==';

    /** A real 1x1 PNG. */
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function premiumMember(): User
    {
        return Subscription::factory()->create()->user;
    }

    /**
     * @return array<string, mixed>
     */
    private function style(array $overrides = []): array
    {
        return array_merge([
            'accent_color' => 'teal',
            'profile_theme' => 'midnight',
            'portfolio_layout' => 'masonry',
            'banner_preset' => 'ocean',
            'banner_focus' => 30,
        ], $overrides);
    }

    private function expirePremium(User $member): void
    {
        $member->subscription->forceFill(['expires_at' => now()->subDay()])->save();
        $member->forceFill(['premium_expires_at' => now()->subDay()])->save();
    }

    private function animatedUpload(User $member, string $kind): string
    {
        return $this->actingAs($member)
            ->postJson(route('uploads.store'), [
                'file' => UploadedFile::fake()->createWithContent('loop.gif', base64_decode(self::GIF_1X1)),
                'kind' => $kind,
            ])
            ->assertCreated()
            ->json('id');
    }

    public function test_free_members_cannot_customize_their_profile(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->putJson(route('settings.profile-style.update'), $this->style())
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'profile_customization')
            ->assertJsonPath('plan_limit.upgrade_url', route('premium.show'));

        $this->assertNull($member->profile->fresh()->profile_theme);
    }

    public function test_premium_members_save_a_style_and_visitors_see_it(): void
    {
        $member = $this->premiumMember();

        $this->actingAs($member)
            ->putJson(route('settings.profile-style.update'), $this->style())
            ->assertOk()
            ->assertJsonPath('message', 'Profile style saved');

        $profile = $member->profile->fresh();
        $this->assertSame(['teal', 'midnight', 'masonry', 'ocean', 30], [
            $profile->accent_color, $profile->profile_theme, $profile->portfolio_layout, $profile->banner_preset, $profile->banner_focus,
        ]);

        auth()->logout();
        $this->get($member->profileUrl())
            ->assertOk()
            ->assertSee('dv-profile-theme-midnight', false)
            ->assertSee('dv-dark-scope', false)
            ->assertSee('--dv-accent: #0f766e', false)
            ->assertSee('data-portfolio-layout="masonry"', false)
            ->assertSee('#1e3a8a', false);
    }

    public function test_only_offered_options_are_accepted(): void
    {
        $member = $this->premiumMember();

        $this->actingAs($member)
            ->putJson(route('settings.profile-style.update'), $this->style([
                'accent_color' => '#ff0000; background: url(x)',
                'profile_theme' => 'hacker',
                'portfolio_layout' => 'carousel',
                'banner_preset' => 'rainbow',
                'banner_focus' => 150,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['accent_color', 'profile_theme', 'portfolio_layout', 'banner_preset', 'banner_focus']);

        $this->assertNull($member->profile->fresh()->accent_color);
    }

    public function test_the_style_is_kept_but_not_shown_after_premium_ends_and_returns_on_renewal(): void
    {
        $member = $this->premiumMember();
        $this->actingAs($member)->putJson(route('settings.profile-style.update'), $this->style())->assertOk();
        auth()->logout();

        $this->expirePremium($member);

        $this->get($member->profileUrl())
            ->assertOk()
            ->assertSee('data-profile-theme="studio"', false)
            ->assertDontSee('dv-profile-theme-midnight', false)
            ->assertDontSee('--dv-accent', false);
        $this->assertSame('midnight', $member->profile->fresh()->profile_theme);

        $member->forceFill(['premium_expires_at' => now()->addMonth()])->save();

        $this->get($member->profileUrl())->assertSee('dv-profile-theme-midnight', false);
    }

    public function test_animated_images_are_premium_only(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->postJson(route('uploads.store'), [
                'file' => UploadedFile::fake()->createWithContent('loop.gif', base64_decode(self::GIF_1X1)),
                'kind' => 'avatar_animated',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'animated_avatar');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_animated_images_must_be_gif_or_webp(): void
    {
        $member = $this->premiumMember();

        $this->actingAs($member)
            ->postJson(route('uploads.store'), [
                'file' => UploadedFile::fake()->createWithContent('still.png', base64_decode(self::PNG_1X1)),
                'kind' => 'banner_animated',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Animated images must be a GIF or WebP file.');
    }

    public function test_an_animated_avatar_and_banner_show_with_a_still_fallback_while_premium_is_active(): void
    {
        $member = $this->premiumMember();
        $avatarId = $this->animatedUpload($member, 'avatar_animated');
        $bannerId = $this->animatedUpload($member, 'banner_animated');

        $this->actingAs($member)
            ->putJson(route('settings.profile-style.update'), $this->style([
                'banner_preset' => null,
                'avatar_animated_upload_id' => $avatarId,
                'banner_animated_upload_id' => $bannerId,
            ]))
            ->assertOk();

        $profile = $member->profile->fresh();
        $this->assertStringStartsWith('avatars/animated/', $profile->avatar_animated_path);
        $this->assertStringStartsWith('covers/animated/', $profile->banner_animated_path);
        auth()->logout();

        $this->get($member->profileUrl())
            ->assertSee($profile->animatedAvatarUrl(), false)
            ->assertSee('dv-avatar-animated', false)
            ->assertSee($profile->animatedBannerUrl(), false);

        $this->expirePremium($member);

        $this->get($member->profileUrl())
            ->assertDontSee($profile->animatedAvatarUrl(), false)
            ->assertDontSee($profile->animatedBannerUrl(), false);
        Storage::disk('public')->assertExists([$profile->avatar_animated_path, $profile->banner_animated_path]);
    }

    public function test_removing_an_animated_avatar_deletes_the_file(): void
    {
        $member = $this->premiumMember();
        $this->actingAs($member)->putJson(route('settings.profile-style.update'), $this->style([
            'avatar_animated_upload_id' => $this->animatedUpload($member, 'avatar_animated'),
        ]));
        $path = $member->profile->fresh()->avatar_animated_path;

        $this->actingAs($member)
            ->putJson(route('settings.profile-style.update'), $this->style(['remove_avatar_animated_upload_id' => '1']))
            ->assertOk();

        $this->assertNull($member->profile->fresh()->avatar_animated_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_anyone_can_reset_to_the_standard_look(): void
    {
        $member = $this->premiumMember();
        $this->actingAs($member)->putJson(route('settings.profile-style.update'), $this->style([
            'banner_animated_upload_id' => $this->animatedUpload($member, 'banner_animated'),
        ]));
        $path = $member->profile->fresh()->banner_animated_path;
        $this->expirePremium($member);

        $this->actingAs($member)
            ->deleteJson(route('settings.profile-style.reset'))
            ->assertOk()
            ->assertJsonPath('message', 'Profile style reset');

        $profile = $member->profile->fresh();
        $this->assertNull($profile->profile_theme);
        $this->assertNull($profile->accent_color);
        $this->assertNull($profile->banner_animated_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_the_settings_page_offers_the_editor_to_premium_members_and_an_upgrade_to_others(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('id="profile-style"', false)
            ->assertSee('A Premium feature');

        $this->actingAs($this->premiumMember())
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Live preview')
            ->assertSee('data-profile-style-preview', false)
            ->assertSee('name="profile_theme"', false)
            ->assertSee('name="avatar_animated_upload_id"', false);
    }
}
