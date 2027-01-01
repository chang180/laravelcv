<?php

namespace App\Support;

use App\Models\User;
use Laravel\Passport\Passport;

/**
 * What the agent behind the current access token may do with the user's data.
 */
class AgentAccess
{
    public const SCOPE = 'mcp:use';

    public const WRITE_SCOPE = 'mcp:write';

    public const READ_ONLY = '這個連結只有讀取權限。請使用者到「AI 與代理」設定頁開啟修改權限。';

    public static function canWrite(?User $user): bool
    {
        $token = $user?->currentAccessToken();

        if ($token === null) {
            return false;
        }

        $connection = $user->agentConnections()->firstWhere('client_id', $token->oauth_client_id);

        // An OAuth client chooses its own scopes, so only the user's answer on the consent screen counts.
        if ($connection !== null || ! self::isPersonalToken($token->oauth_client_id)) {
            return (bool) $connection?->can_write;
        }

        return $token->can(self::WRITE_SCOPE);
    }

    private static function isPersonalToken(string $clientId): bool
    {
        return (bool) Passport::client()->newQuery()->find($clientId)?->hasGrantType('personal_access');
    }

    /**
     * The name shown in the version history for changes made with the current token.
     */
    public static function label(User $user): string
    {
        $token = $user->currentAccessToken();
        $record = $token === null ? null : Passport::token()->newQuery()->with('client')->find($token->oauth_access_token_id);

        return $record?->name ?: ($record?->client?->name ?? 'AI 代理');
    }
}
