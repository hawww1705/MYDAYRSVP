<?php

use App\Http\Middleware\SetTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SetTenantContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $maxPost = ini_get('post_max_size') ?: 'batas server';
            $message = "Ukuran file atau total permintaan terlalu besar (melebihi batas server {$maxPost}). Gunakan file yang lebih kecil atau kompres foto terlebih dahulu.";

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            $referer = (string) $request->headers->get('referer', '');
            $refererHost = parse_url($referer, PHP_URL_HOST);
            $safeBackUrl = ($referer !== '' && $refererHost === $request->getHost())
                ? $referer
                : url('/events');

            if ($request->hasSession()) {
                return redirect($safeBackUrl)->withErrors(['file' => $message]);
            }

            return response()->view('errors.413', [
                'message' => $message,
                'backUrl' => $safeBackUrl,
            ], 413);
        });
    })->create();
