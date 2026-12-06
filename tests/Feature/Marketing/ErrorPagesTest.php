<?php

namespace Tests\Feature\Marketing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_renders_branded_404(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('This page wandered off')
            ->assertSee(config('demoverse.brand'))
            ->assertSee(route('explore'), false);
    }

    public function test_forbidden_renders_branded_403(): void
    {
        Route::middleware('web')->get('/_test/forbidden', fn () => abort(403));

        $this->get('/_test/forbidden')
            ->assertForbidden()
            ->assertSee('This area is off-limits')
            ->assertSee(route('login'), false);
    }

    public function test_expired_form_renders_branded_419(): void
    {
        Route::middleware('web')->get('/_test/expired', fn () => throw new TokenMismatchException);

        $this->get('/_test/expired')
            ->assertStatus(419)
            ->assertSee('This page has expired');
    }

    public function test_rate_limited_request_renders_branded_429_with_wait_time(): void
    {
        Route::middleware('web')->get('/_test/throttled', fn () => abort(429, '', ['Retry-After' => 42]));

        $this->get('/_test/throttled')
            ->assertTooManyRequests()
            ->assertSee('slow down')
            ->assertSee('42 seconds');
    }

    public function test_server_error_renders_standalone_branded_500(): void
    {
        config(['app.debug' => false]);
        Route::get('/_test/broken', fn () => throw new RuntimeException('boom'));

        $this->get('/_test/broken')
            ->assertStatus(500)
            ->assertSee('Something went wrong on our side')
            ->assertSee(config('demoverse.brand'))
            ->assertDontSee('boom');
    }

    public function test_maintenance_renders_standalone_branded_503(): void
    {
        Route::get('/_test/maintenance', fn () => abort(503));

        $this->get('/_test/maintenance')
            ->assertServiceUnavailable()
            ->assertSee('right back');
    }
}
