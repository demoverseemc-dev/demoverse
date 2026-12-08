<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // A tunnel or reverse proxy running on this machine (e.g. cloudflared) terminates HTTPS and forwards
        // X-Forwarded-Proto/Host; trusting only loopback keeps generated URLs https without letting remote
        // clients spoof those headers.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // PayMongo calls this from its servers; requests are authenticated by their HMAC signature instead.
        $middleware->validateCsrfTokens(except: ['webhooks/paymongo']);

        $middleware->web(append: [SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
