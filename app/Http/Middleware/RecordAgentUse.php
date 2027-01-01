<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Show the user when each connected agent was last active.
 */
class RecordAgentUse
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $clientId = $request->user()->currentAccessToken()?->oauth_client_id;
        $request->user()->agentConnections()->where('client_id', $clientId)->update(['last_used_at' => now()]);

        return $next($request);
    }
}
