<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The signed-in shell (components/layouts/app) must render in its final state on the first frame:
 * navigation reloads the page, so anything applied later by JavaScript shows up as a jump or flash.
 */
class AppShellLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sidebar_width_is_server_rendered_instead_of_applied_by_alpine(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('w-[260px]', false)
            ->assertSee('sidebar-collapsed:w-[84px]', false)
            ->assertDontSee(":class=\"collapsed ? 'w-[84px]' : 'w-[260px]'\"", false);
    }

    public function test_the_saved_collapsed_preference_is_applied_before_the_first_paint(): void
    {
        $user = User::factory()->create();
        $user->settings()->firstOrCreate()->update(['sidebar_collapsed' => true]);

        $this->actingAs($user)
            ->get(route('projects.mine'))
            ->assertOk()
            ->assertSee('var collapsed = true;', false)
            ->assertSee("document.documentElement.classList.add('dv-sidebar-collapsed')", false);
    }

    public function test_the_expanded_sidebar_is_the_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('projects.mine'))
            ->assertOk()
            ->assertSee('var collapsed = false;', false);
    }

    public function test_app_pages_opt_into_the_content_transition(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('@view-transition { navigation: auto; }', false)
            ->assertSee('prefers-reduced-motion: no-preference', false)
            ->assertSee("addEventListener('pageswap'", false);
    }

    public function test_the_reduce_motion_setting_turns_the_page_transition_off(): void
    {
        $user = User::factory()->create();
        $user->settings()->firstOrCreate()->update(['reduce_motion' => true]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('@view-transition', false);
    }

    public function test_the_public_landing_page_never_opts_into_the_page_transition(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('@view-transition', false);
    }

    public function test_every_page_shares_one_content_column_anchored_to_the_sidebar(): void
    {
        $user = User::factory()->create();

        foreach (['notifications.index', 'saved.index', 'projects.mine', 'commissions.manage', 'projects.index', 'explore', 'artists.index'] as $routeName) {
            $this->actingAs($user)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('<div class="w-full">', false);
        }

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertDontSee('mx-auto max-w-3xl', false);
    }

    public function test_the_shell_avatars_load_eagerly_so_they_never_flash_their_fallback(): void
    {
        $user = User::factory()->create();
        $user->profile->update(['avatar_path' => 'avatars/demo.jpg']);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame(2, preg_match_all('/<img src="[^"]*avatars\/demo\.jpg"[^>]*loading="eager" decoding="sync"/', $response->getContent()));
    }

    public function test_the_brand_logo_uses_the_demoverse_mark_and_favicons(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();

        $response->assertSee(asset('images/brand/demoverse-mark.png'), false)
            ->assertSee(asset('favicon.ico'), false)
            ->assertSee(asset('apple-touch-icon.png'), false)
            ->assertDontSee('viewBox="0 0 44 40"', false);

        $this->assertFileExists(public_path('images/brand/demoverse-mark.png'));
        $this->assertFileExists(public_path('favicon.ico'));
    }
}
