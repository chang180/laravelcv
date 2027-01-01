<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use App\Support\AgentAccess;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::$deviceCodeGrantEnabled = false;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(UserObserver::class);

        $this->configureAgentAccess();
    }

    /**
     * Agents connect over OAuth (or with a personal token) and reach only the MCP endpoint.
     */
    private function configureAgentAccess(): void
    {
        Passport::tokensCan([
            AgentAccess::SCOPE => '讀取你的履歷與作品集',
            AgentAccess::WRITE_SCOPE => '修改你的履歷與作品集',
        ]);
        Passport::defaultScopes([AgentAccess::SCOPE]);
        Passport::authorizationView('auth.authorize-agent');
        Passport::tokensExpireIn(now()->addDay());
        Passport::refreshTokensExpireIn(now()->addMonths(6));
        Passport::personalAccessTokensExpireIn(now()->addYear());

        RateLimiter::for('agents', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('agent-registration', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
    }
}
