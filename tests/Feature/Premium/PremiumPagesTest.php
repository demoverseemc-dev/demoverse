<?php

namespace Tests\Feature\Premium;

use App\Enums\PaymentStatus;
use App\Models\PageView;
use App\Models\PaymentTransaction;
use App\Models\Project;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumPagesTest extends TestCase
{
    use FakesPayMongo, RefreshDatabase;

    public function test_the_premium_page_shows_the_configured_prices_and_yearly_savings(): void
    {
        $this->get(route('premium.show'))
            ->assertOk()
            ->assertSee('₱99')
            ->assertSee('₱999')
            ->assertSee('Save ₱189')
            ->assertSee('Exclusive profile themes')
            ->assertDontSee('Coming soon');
    }

    public function test_checkout_is_offered_only_once_payments_are_configured(): void
    {
        $member = User::factory()->create();
        config(['services.paymongo.secret_key' => null]);

        $this->actingAs($member)->get(route('premium.show'))->assertOk()->assertSee('Checkout opens soon');

        $this->configurePayMongo();

        $this->actingAs($member)->get(route('premium.show'))->assertOk()->assertDontSee('Checkout opens soon');
    }

    public function test_the_premium_badge_appears_only_while_premium_is_active(): void
    {
        $premium = Subscription::factory()->endingIn(3)->create()->user;
        $free = User::factory()->create();

        $this->get(route('artists.show', $premium))->assertOk()->assertSee('dv-premium-badge', false);
        $this->get(route('artists.show', $free))->assertOk()->assertDontSee('dv-premium-badge', false);

        $this->travel(4)->days();

        $this->get(route('artists.show', $premium))->assertOk()->assertDontSee('dv-premium-badge', false);
    }

    public function test_settings_show_the_plan_storage_and_payment_history(): void
    {
        $member = Subscription::factory()->create()->user;
        PaymentTransaction::factory()->for($member)->create(['status' => PaymentStatus::Paid, 'paid_at' => now(), 'payment_reference' => 'DV-HISTORY-1']);
        PaymentTransaction::factory()->create(['payment_reference' => 'DV-NOT-MINE']);

        $this->actingAs($member)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Payment history')
            ->assertSee('DV-HISTORY-1')
            ->assertSee('₱99')
            ->assertDontSee('DV-NOT-MINE');

        $this->actingAs(User::factory()->create())
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('No payments yet.');
    }

    public function test_free_members_see_totals_and_premium_members_see_trends(): void
    {
        $free = User::factory()->create();
        $premium = Subscription::factory()->create()->user;

        $this->actingAs($free)->get(route('analytics.index'))
            ->assertOk()
            ->assertViewHas('advanced', false)
            ->assertViewHas('report', null);

        $this->actingAs($premium)->get(route('analytics.index', ['range' => 7]))
            ->assertOk()
            ->assertViewHas('advanced', true)
            ->assertViewHas('report', fn (array $report) => $report['days'] === 7 && count($report['series']) === 7)
            ->assertSee('Daily views');
    }

    public function test_project_and_profile_views_are_counted_once_per_visitor_per_day(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->published()->create(['user_id' => $owner->id]);
        $visitor = User::factory()->create();

        $this->actingAs($visitor)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($visitor)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($visitor)->get(route('artists.show', $owner))->assertOk();

        $projectView = PageView::query()->where('subject_type', PageView::SUBJECT_PROJECT)->sole();
        $this->assertSame($project->id, (int) $projectView->subject_id);
        $this->assertSame($owner->id, (int) $projectView->owner_id);
        $this->assertSame(2, (int) $projectView->hits);
        $this->assertSame(1, PageView::query()->where('subject_type', PageView::SUBJECT_PROFILE)->count());

        $this->actingAs($owner)->get(route('analytics.index'))
            ->assertViewHas('totals', fn (array $totals) => $totals['project_views'] === 2 && $totals['profile_views'] === 1);
    }

    public function test_owners_bots_and_prefetches_are_not_counted(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->published()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withHeader('User-Agent', 'Googlebot/2.1')->get(route('projects.show', $project))->assertOk();
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0', 'Sec-Purpose' => 'prefetch'])->get(route('projects.show', $project))->assertOk();

        $this->assertSame(0, PageView::count());
    }

    public function test_notifications_say_whether_the_actor_has_premium(): void
    {
        $premium = Subscription::factory()->create()->user;
        $member = User::factory()->create();

        $this->actingAs($premium)->postJson(route('artists.follow', $member))->assertSuccessful();

        $this->actingAs($member)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('items.0.actor.premium', true);
    }
}
