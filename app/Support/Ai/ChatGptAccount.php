<?php

namespace App\Support\Ai;

use App\Models\AiCredential;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Sign in with ChatGPT" for open-source apps that run on the user's own computer:
 * the assistant then uses the ChatGPT plan instead of an API key.
 *
 * OpenAI does not offer this flow to remotely hosted sites, so it is off in production.
 *
 * @see https://developers.openai.com/siwc/token-sharing-open-source
 */
class ChatGptAccount
{
    private const ISSUER = 'https://auth.openai.com';

    private const RESOURCE = 'https://api.openai.com/v1';

    private const PLAN_SCOPE = 'chatgpt.tokens.use.direct';

    public static function isAvailable(): bool
    {
        return (bool) config('services.chatgpt.enabled');
    }

    /**
     * Start a sign-in attempt.
     *
     * @return array{url: string, state: string, nonce: string, verifier: string, host_id: string, redirect_uri: string}
     */
    public function begin(string $redirectUri): array
    {
        $attempt = [
            'state' => Str::random(40),
            'nonce' => Str::random(40),
            'verifier' => Str::random(64),
            'host_id' => $this->hostId(),
            'redirect_uri' => $redirectUri,
        ];

        return ['url' => self::ISSUER.'/api/accounts/authorize?'.http_build_query([
            'client_id' => 'dynamic_agent_client',
            'agent_name_hint' => 'LaravelCV',
            'ext_agent_host_id' => $attempt['host_id'],
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'scope' => 'openid profile email offline_access resource.invoke '.self::PLAN_SCOPE,
            'resource' => self::RESOURCE,
            'state' => $attempt['state'],
            'nonce' => $attempt['nonce'],
            'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $attempt['verifier'], true)), '+/', '-_'), '='),
        ]), ...$attempt];
    }

    /**
     * Finish a sign-in attempt with the parameters OpenAI sent to the callback.
     *
     * @param  array<string, string>  $attempt
     * @param  array<string, mixed>  $callback
     */
    public function complete(User $user, array $attempt, array $callback): AiCredential
    {
        if (! hash_equals($attempt['state'], (string) ($callback['state'] ?? ''))) {
            throw new AiException('登入回應與這次的登入不符，請重新開始。');
        }

        if (isset($callback['error']) || blank($callback['code'] ?? null) || blank($callback['client_id'] ?? null)) {
            throw new AiException('ChatGPT 登入沒有完成，請重新開始。');
        }

        $clientId = (string) $callback['client_id'];
        $tokens = $this->token([
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'code' => (string) $callback['code'],
            'code_verifier' => $attempt['verifier'],
            'redirect_uri' => $attempt['redirect_uri'],
        ]);

        $this->verifyIdToken((string) ($tokens['id_token'] ?? ''), $clientId, $attempt['nonce']);

        if (! in_array(self::PLAN_SCOPE, explode(' ', (string) ($tokens['scope'] ?? '')), true)) {
            throw new AiException('這次登入沒有允許使用 ChatGPT 方案額度，請重新登入並同意。');
        }

        $secret = $this->secret($tokens, $clientId);
        $models = (new ChatGptClient)->models($secret);
        $preferred = AiProvider::ChatGpt->preferredModel();

        return $user->aiCredential()->updateOrCreate([], [
            'provider' => AiProvider::ChatGpt,
            'model' => isset($models[$preferred]) ? $preferred : (array_key_first($models) ?? throw new AiException('這個 ChatGPT 帳號目前沒有可用的模型。')),
            'secret' => $secret,
            'hint' => null,
        ]);
    }

    /**
     * Access tokens last an hour. Refresh tokens rotate, so only one refresh may run at a time.
     */
    public function refreshIfNeeded(AiCredential $credential): AiCredential
    {
        if ($credential->secret['expires_at'] > now()->addMinutes(3)->timestamp) {
            return $credential;
        }

        return Cache::lock("chatgpt-refresh:{$credential->id}", 30)->block(20, function () use ($credential): AiCredential {
            $credential->refresh();

            if ($credential->secret['expires_at'] <= now()->addMinutes(3)->timestamp) {
                $tokens = $this->token([
                    'grant_type' => 'refresh_token',
                    'client_id' => $credential->secret['client_id'],
                    'refresh_token' => $credential->secret['refresh_token'],
                ]);
                $credential->update(['secret' => $this->secret($tokens, $credential->secret['client_id'])]);
            }

            return $credential;
        });
    }

    /**
     * @return bool False when OpenAI did not confirm the sign-out.
     */
    public function revoke(AiCredential $credential): bool
    {
        try {
            return Http::asForm()->connectTimeout(10)->timeout(20)->post(self::ISSUER.'/api/accounts/oauth/revoke', [
                'token' => $credential->secret['refresh_token'],
                'token_type_hint' => 'refresh_token',
                'client_id' => $credential->secret['client_id'],
            ])->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    /**
     * @param  array<string, string>  $parameters
     * @return array<string, mixed>
     */
    private function token(array $parameters): array
    {
        $response = $this->send(fn (): Response => Http::asForm()->connectTimeout(10)->timeout(20)
            ->post(self::ISSUER.'/api/accounts/oauth/token', [...$parameters, 'resource' => self::RESOURCE]));

        if ($response->failed() || blank($response->json('access_token')) || blank($response->json('refresh_token'))) {
            throw new AiException('ChatGPT 登入已失效，請重新登入。');
        }

        return $response->json();
    }

    private function verifyIdToken(string $idToken, string $clientId, string $nonce): void
    {
        try {
            $keys = $this->send(fn (): Response => Http::connectTimeout(10)->timeout(20)->get(self::ISSUER.'/.well-known/jwks.json'));
            $claims = JWT::decode($idToken, JWK::parseKeySet($keys->json(), 'RS256'));
            $valid = $claims->iss === self::ISSUER
                && in_array($clientId, (array) $claims->aud, true)
                && hash_equals($nonce, (string) $claims->nonce);
        } catch (AiException $exception) {
            throw $exception;
        } catch (Throwable) {
            $valid = false;
        }

        if (! $valid) {
            throw new AiException('無法確認 ChatGPT 登入的真實性，請重新開始。');
        }
    }

    /**
     * @param  \Closure(): Response  $request
     */
    private function send(\Closure $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            throw new AiException('連不上 OpenAI 的登入服務，請再試一次。');
        }
    }

    /**
     * @param  array<string, mixed>  $tokens
     * @return array{client_id: string, access_token: string, refresh_token: string, expires_at: int}
     */
    private function secret(array $tokens, string $clientId): array
    {
        return [
            'client_id' => $clientId,
            'access_token' => (string) $tokens['access_token'],
            'refresh_token' => (string) $tokens['refresh_token'],
            'expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600))->timestamp,
        ];
    }

    /**
     * OpenAI asks for one stable id per installation.
     */
    private function hostId(): string
    {
        $path = storage_path('app/private/chatgpt-host-id');

        if (! is_file($path)) {
            file_put_contents($path, 'urn:uuid:'.Str::uuid());
        }

        return trim((string) file_get_contents($path));
    }
}
