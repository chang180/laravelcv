<?php

use App\Http\Middleware\SaveAgentConsent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Passport\Http\Middleware\CheckTokenForAnyScope;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SaveAgentConsent::class]);
        $middleware->alias(['scope' => CheckTokenForAnyScope::class]);
        $middleware->redirectUsersTo(fn () => route('resume.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
