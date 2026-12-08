<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_baseline_security_headers(): void
    {
        foreach ([$this->get('/'), $this->actingAs(User::factory()->create())->get(route('dashboard'))] as $response) {
            $response->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        }
    }

    public function test_json_responses_get_them_too(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson(route('settings.theme'), ['theme' => 'dark'])
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
