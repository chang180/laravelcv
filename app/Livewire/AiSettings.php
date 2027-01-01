<?php

namespace App\Livewire;

use App\Models\AgentConnection;
use App\Models\User;
use App\Support\AgentAccess;
use App\Support\Ai\AiException;
use App\Support\Ai\AiProvider;
use App\Support\Ai\Assistant as AssistantSession;
use App\Support\Ai\ChatGptAccount;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Everything that lets an AI work with the user's data: the built-in assistant's
 * credential, agents linked over OAuth, and tokens for command line agents.
 */
#[Layout('components.layouts.app', ['title' => 'AI 與代理'])]
class AiSettings extends Component
{
    public string $provider = AiProvider::Anthropic->value;

    public string $apiKey = '';

    public string $model = '';

    /** @var array<string, string> */
    public array $models = [];

    public string $tokenName = '';

    public bool $tokenCanWrite = false;

    public ?string $newToken = null;

    public function mount(): void
    {
        $this->model = (string) $this->user()->aiCredential?->model;
    }

    public function saveKey(): void
    {
        $this->apiKey = trim($this->apiKey);
        $this->validate([
            'provider' => ['required', Rule::in(array_column(AiProvider::withApiKey(), 'value'))],
            'apiKey' => ['required', 'string', 'max:500', 'regex:/^[\x21-\x7E]+$/'],
        ], ['apiKey.*' => '請貼上完整的 API 金鑰。']);

        if (! RateLimiter::attempt('ai-key:'.Auth::id(), 10, fn () => true, 300)) {
            $this->addError('apiKey', '嘗試次數過多，請稍後再試。');

            return;
        }

        $provider = AiProvider::from($this->provider);
        $secret = ['key' => $this->apiKey];

        try {
            $models = $provider->client()->models($secret);
        } catch (AiException $exception) {
            $this->addError('apiKey', $exception->getMessage());

            return;
        }

        if ($models === []) {
            $this->addError('apiKey', '這組金鑰沒有可以使用的模型。');

            return;
        }

        (new AssistantSession($this->user()))->reset();
        $this->user()->aiCredential()->updateOrCreate([], [
            'provider' => $provider,
            'secret' => $secret,
            'hint' => substr($this->apiKey, -4),
            'model' => array_key_exists($provider->preferredModel(), $models) ? $provider->preferredModel() : array_key_first($models),
        ]);

        $this->reset('apiKey');
        $this->models = $models;
        $this->model = $this->user()->aiCredential()->sole()->model;
        Flux::toast('金鑰可以使用，已加密保存', variant: 'success');
    }

    public function loadModels(): void
    {
        $credential = $this->user()->aiCredential()->sole();

        try {
            if ($credential->provider === AiProvider::ChatGpt) {
                $credential = app(ChatGptAccount::class)->refreshIfNeeded($credential);
            }

            $this->models = $credential->provider->client()->models($credential->secret);
        } catch (AiException $exception) {
            $this->addError('model', $exception->getMessage());
        }
    }

    /**
     * A transcript belongs to the model that wrote it, so changing the model starts a new conversation.
     */
    public function saveModel(): void
    {
        $this->validate(['model' => ['required', Rule::in(array_keys($this->models))]], ['model.*' => '請從清單中選擇模型。']);

        $credential = $this->user()->aiCredential()->sole();

        if ($credential->model !== $this->model) {
            (new AssistantSession($this->user()))->reset();
            $credential->update(['model' => $this->model]);
        }

        Flux::toast('模型已更新', variant: 'success');
    }

    public function removeCredential(ChatGptAccount $chatGpt): void
    {
        $credential = $this->user()->aiCredential()->sole();
        $revoked = $credential->provider !== AiProvider::ChatGpt || $chatGpt->revoke($credential);

        (new AssistantSession($this->user()))->reset();
        $credential->delete();
        $this->reset('models', 'model');

        Flux::toast(
            $revoked ? '已移除' : '已從這裡移除，但 OpenAI 沒有確認撤銷，請到 ChatGPT 的設定檢查已連結的應用程式。',
            variant: $revoked ? 'success' : 'warning',
        );
    }

    public function setAgentAccess(int $connectionId, bool $canWrite): void
    {
        $this->connection($connectionId)->update(['can_write' => $canWrite]);
        Flux::toast($canWrite ? '這個代理現在可以修改履歷' : '這個代理現在只能讀取', variant: 'success');
    }

    public function disconnectAgent(int $connectionId): void
    {
        $connection = $this->connection($connectionId);

        $this->revoke(Passport::token()->newQuery()
            ->where('user_id', Auth::id())
            ->where('client_id', $connection->client_id)
            ->pluck('id')
            ->all());
        $connection->delete();

        Flux::toast('連結已中斷', variant: 'success');
    }

    public function createToken(ClientRepository $clients): void
    {
        $this->validate(['tokenName' => 'required|string|max:60'], ['tokenName.*' => '請取一個 60 字以內的名稱，方便日後辨認。']);

        if (! Passport::client()->newQuery()->where('revoked', false)->get()->contains(fn ($client): bool => $client->hasGrantType('personal_access'))) {
            $clients->createPersonalAccessGrantClient('LaravelCV 個人權杖', 'users');
        }

        $this->newToken = $this->user()->createToken($this->tokenName, [
            AgentAccess::SCOPE,
            ...($this->tokenCanWrite ? [AgentAccess::WRITE_SCOPE] : []),
        ])->accessToken;
        $this->reset('tokenName', 'tokenCanWrite');
    }

    public function revokeToken(string $tokenId): void
    {
        $this->revoke($this->personalTokens()->where('id', $tokenId)->pluck('id')->all());
        $this->reset('newToken');
        Flux::toast('權杖已撤銷', variant: 'success');
    }

    public function render(): View
    {
        return view('livewire.ai-settings', [
            'credential' => $this->user()->aiCredential()->first(),
            'providers' => AiProvider::withApiKey(),
            'canUseChatGptPlan' => ChatGptAccount::isAvailable(),
            'connections' => $this->user()->agentConnections()->with('client')->latest()->get(),
            'tokens' => $this->personalTokens(),
            'endpoint' => route('mcp'),
        ]);
    }

    /**
     * The token is only kept on screen until the user has copied it.
     */
    public function dismissToken(): void
    {
        $this->reset('newToken');
    }

    /**
     * @return Collection<int, Token>
     */
    private function personalTokens(): Collection
    {
        return Passport::token()->newQuery()
            ->with('client')
            ->where('user_id', Auth::id())
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->latest()
            ->get()
            ->filter(fn (Token $token): bool => (bool) $token->client?->hasGrantType('personal_access'))
            ->values();
    }

    /**
     * @param  array<int, string>  $tokenIds
     */
    private function revoke(array $tokenIds): void
    {
        RefreshToken::query()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);
        Passport::token()->newQuery()->whereIn('id', $tokenIds)->update(['revoked' => true]);
    }

    private function connection(int $id): AgentConnection
    {
        return $this->user()->agentConnections()->findOrFail($id);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
