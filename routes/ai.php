<?php

use App\Http\Middleware\RecordAgentUse;
use App\Mcp\Servers\CareerServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::middleware('throttle:agent-registration')->group(fn () => Mcp::oauthRoutes());

Mcp::web('/mcp', CareerServer::class)
    ->middleware(['auth:api', 'scope:mcp:use', 'throttle:agents', RecordAgentUse::class])
    ->name('mcp');
