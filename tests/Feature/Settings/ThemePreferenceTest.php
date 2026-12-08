<?php

namespace Tests\Feature\Settings;

use App\Enums\ThemePreference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_light_is_the_default_for_new_and_existing_accounts(): void
    {
        $member = User::factory()->create();

        $this->assertSame(ThemePreference::Light, $member->settings->fresh()->theme);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-theme="light"', false)
            ->assertSee('<meta name="color-scheme" content="light">', false)
            ->assertDontSee('class="dark"', false);
    }

    public function test_guests_get_the_light_theme_and_can_choose_one_in_their_browser(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-theme="light"', false)
            ->assertDontSee('data-theme-source', false)
            ->assertSee("localStorage.getItem('dv.theme')", false);
    }

    public function test_members_switch_theme_and_it_is_saved_to_their_account(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->putJson(route('settings.theme'), ['theme' => 'dark'])
            ->assertOk()
            ->assertJsonPath('theme', 'dark')
            ->assertJsonPath('message', 'Dark theme on');

        $this->assertSame(ThemePreference::Dark, $member->settings->fresh()->theme);

        // Rendered dark from the first byte, on every page (no flash of the light theme).
        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertSee('class="dark"', false)
            ->assertSee('data-theme="dark"', false)
            ->assertSee('data-theme-source="account"', false)
            ->assertSee('<meta name="color-scheme" content="dark">', false);
    }

    public function test_the_system_preference_is_resolved_in_the_browser(): void
    {
        $member = User::factory()->create();
        $member->settings->update(['theme' => ThemePreference::System]);

        $this->actingAs($member)
            ->get(route('dashboard'))
            ->assertSee('data-theme="system"', false)
            ->assertDontSee('class="dark"', false)
            ->assertSee("matchMedia('(prefers-color-scheme: dark)')", false);
    }

    public function test_only_known_themes_are_accepted(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->putJson(route('settings.theme'), ['theme' => 'midnight'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('theme');

        $this->assertSame(ThemePreference::Light, $member->settings->fresh()->theme);
    }

    public function test_guests_cannot_save_a_theme_to_an_account(): void
    {
        $this->putJson(route('settings.theme'), ['theme' => 'dark'])->assertUnauthorized();
    }

    public function test_the_appearance_form_saves_the_theme_and_keeps_it_when_omitted(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)
            ->putJson(route('settings.appearance'), ['theme' => 'system', 'reduce_motion' => '1'])
            ->assertOk();

        $settings = $member->settings->fresh();
        $this->assertSame(ThemePreference::System, $settings->theme);
        $this->assertTrue($settings->reduce_motion);

        $this->actingAs($member)->putJson(route('settings.appearance'), ['sidebar_collapsed' => '1'])->assertOk();

        $this->assertSame(ThemePreference::System, $member->settings->fresh()->theme);
    }

    public function test_the_theme_switch_is_available_to_everyone(): void
    {
        $this->get(route('explore'))->assertOk()->assertSee('dvTheme', false)->assertSee('menuitemradio', false);

        $this->actingAs(User::factory()->create())
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('settings\/theme', false)
            ->assertSee('data-theme-option', false)
            ->assertDontSee('a dark theme isn\'t available yet', false);
    }
}
