<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Middleware\EncryptHistory;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The web server runs on the same machine and may forward requests over loopback...
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        $middleware->web(append: [HandleInertiaRequests::class, EncryptHistory::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return back()->with('status', 'The page was open too long, so nothing was done. Try again.');
            }

            // A button on the demo page says so in its own card, instead of leaving the page...
            if ($status === 429 && $request->is('demo/*') && $request->header('X-Inertia')) {
                return back(303)->with('status', 'That was a lot of button presses. Wait a minute, then try again.');
            }

            // Laravel's own error page says more while developing...
            if ($status < 400 || $request->expectsJson() || (config('app.debug') && $status === 500)) {
                return $response;
            }

            $page = Inertia::render('Error', [
                'error' => ['status' => $status, 'message' => HttpResponse::$statusTexts[$status] ?? 'Error'],
            ])->toResponse($request)->setStatusCode($status);

            if ($response->headers->has('Retry-After')) {
                $page->headers->set('Retry-After', $response->headers->get('Retry-After'));
            }

            return $page;
        });
    })->create();
