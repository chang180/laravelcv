<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remember on the consent screen whether the agent may change data or only read it.
 */
class SaveAgentConsent
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->routeIs('passport.authorizations.approve') && $request->user() && $response->isRedirection()) {
            $request->user()->agentConnections()->updateOrCreate(
                ['client_id' => $request->string('client_id')->limit(100, '')->value()],
                ['can_write' => $request->boolean('can_write')],
            );
        }

        return $response;
    }
}
