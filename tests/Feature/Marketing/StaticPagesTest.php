<?php

namespace Tests\Feature\Marketing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'about' => ['about', 'A home for creative collaboration'],
            'faq' => ['faq', 'Frequently asked questions'],
            'contact' => ['contact', 'Get in touch'],
            'terms' => ['terms', 'Terms of Service'],
            'privacy' => ['privacy', 'Privacy Policy'],
        ];
    }

    #[DataProvider('pages')]
    public function test_marketing_page_renders(string $route, string $heading): void
    {
        $this->get(route($route))
            ->assertOk()
            ->assertSee($heading)
            ->assertSee(config('demoverse.brand'));
    }

    public function test_legal_pages_state_they_are_not_legal_advice_and_no_payments_are_processed(): void
    {
        foreach (['terms', 'privacy'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('is not legal advice')
                ->assertSee('does not process');
        }
    }

    public function test_faq_answers_key_policy_questions(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('What does the verification badge mean?')
            ->assertSee('process payments?')
            ->assertSee('Is my email address shown to other people?')
            ->assertSee('What does the &quot;Demo&quot; label mean?', false)
            ->assertSee('How do I report content or a user?')
            ->assertSee(route('contact'), false);
    }

    public function test_about_page_explains_that_payments_are_not_processed(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('We do not process payments')
            ->assertSee('How collaboration works');
    }
}
