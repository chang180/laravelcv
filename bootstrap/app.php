<?php

use App\Http\Middleware\SaveAgentConsent;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Passport\Exceptions\InvalidAuthTokenException;
use Laravel\Passport\Http\Middleware\CheckTokenForAnyScope;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SaveAgentConsent::class]);
        $middleware->alias(['scope' => CheckTokenForAnyScope::class]);
        $middleware->redirectUsersTo(fn () => route('resume.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The consent form works once, so sending it twice must not look like a refusal.
        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) {
            if (! $exception->getPrevious() instanceof InvalidAuthTokenException) {
                return null;
            }

            $isConnected = $request->isMethod('POST') && $request->user()?->agentConnections()
                ->where('client_id', $request->string('client_id')->value())
                ->where('updated_at', '>', now()->subMinutes(10))
                ->exists();

            return response()->view('auth.agent-consent-used', ['isConnected' => $isConnected], $isConnected ? 200 : 403);
        });
    })->create();
