<?php

use App\Livewire\AiSettings;
use App\Livewire\Assistant;
use App\Models\User;
use App\Support\Ai\AiProvider;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Livewire\Livewire;

test('a key is stored only after the provider accepts it', function () {
    Http::preventStrayRequests();
    Http::fakeSequence('api.anthropic.com/*')
        ->push(['error' => ['message' => 'invalid']], 401)
        ->push(['data' => [['id' => 'claude-opus-5-6', 'display_name' => 'Claude Opus 5.6'], ['id' => 'claude-haiku-5-5', 'display_name' => 'Claude Haiku 5.5']], 'has_more' => false]);
    $user = User::factory()->create();

    $page = Livewire::actingAs($user)->test(AiSettings::class)
        ->set('apiKey', 'sk-wrong')
        ->call('saveKey')
        ->assertHasErrors('apiKey');
    expect($user->aiCredential()->exists())->toBeFalse();

    $page->set('apiKey', 'sk-right-9876')
        ->call('saveKey')
        ->assertHasNoErrors()
        ->assertSet('apiKey', '')
        ->assertSee('9876')
        ->assertDontSee('sk-right-9876');
    expect($user->aiCredential()->sole()->model)->toBe('claude-haiku-5-5');

    $page->call('removeCredential');
    expect($user->aiCredential()->exists())->toBeFalse();
});

test('each provider is checked at its own address and uses the model chosen for it', function (string $provider, string $url, string $model) {
    Http::preventStrayRequests();
    Http::fake([$url => Http::response(['data' => [['id' => 'expensive-model'], ['id' => $model]]])]);
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(AiSettings::class)
        ->assertSee($model)
        ->set('provider', $provider)->set('apiKey', 'sk-test')->call('saveKey')
        ->assertHasNoErrors();

    expect($user->aiCredential()->sole()->only('provider', 'model'))->toBe(['provider' => AiProvider::from($provider), 'model' => $model]);
})->with([
    'OpenAI' => ['openai', 'api.openai.com/v1/models', 'gpt-6-luna'],
    'DeepSeek' => ['deepseek', 'api.deepseek.com/models', 'deepseek-flash'],
    'MiniMax' => ['minimax', 'api.minimax.io/v1/models', 'MiniMax-M3.1-Flash'],
    'MiniMax China' => ['minimax-cn', 'api.minimaxi.com/v1/models', 'MiniMax-M3.1-Flash'],
    'Gemini' => ['gemini', 'generativelanguage.googleapis.com/*', 'gemini-3.1-flash-lite'],
]);

test('a key that cannot use the chosen model is refused instead of using a dearer one', function () {
    Http::fake(['api.deepseek.com/*' => Http::response(['data' => [['id' => 'deepseek-v4-pro']]])]);
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(AiSettings::class)
        ->set('provider', 'deepseek')->set('apiKey', 'sk-test')->call('saveKey')
        ->assertHasErrors('apiKey');
    expect($user->aiCredential()->exists())->toBeFalse();
});

test('a personal token works until it is revoked', function () {
    $user = User::factory()->create();
    $page = Livewire::actingAs($user)->test(AiSettings::class)->set('tokenName', '自動化')->call('createToken')->assertHasNoErrors();
    $token = $page->get('newToken');
    $call = function () use ($token) {
        auth()->forgetGuards();

        return $this->withToken($token)->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);
    };

    $names = array_column($call()->assertOk()->json('result.tools'), 'name');
    expect($names)->toContain('get_career_profile')->not->toContain('save_project');

    Livewire::actingAs($user)->test(AiSettings::class)->call('revokeToken', $user->tokens()->sole()->id);
    $call()->assertUnauthorized();
});

test('an agent can be limited to reading and disconnected', function () {
    $user = User::factory()->create();
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('代理', ['https://agent.example/callback'], false);
    $connection = $user->agentConnections()->create(['client_id' => $client->id, 'can_write' => true]);
    Passport::token()->forceFill(['id' => 'token-1', 'user_id' => $user->id, 'client_id' => $client->id, 'scopes' => ['mcp:use'], 'revoked' => false, 'expires_at' => now()->addDay()])->save();

    $page = Livewire::actingAs($user)->test(AiSettings::class)->assertSee('代理')->call('setAgentAccess', $connection->id, false);
    expect($connection->fresh()->can_write)->toBeFalse();

    $page->call('disconnectAgent', $connection->id);
    expect($connection->fresh())->toBeNull()->and(Passport::token()->newQuery()->find('token-1')->revoked)->toBeTrue();
});

test('agents of other users cannot be changed', function () {
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('代理', ['https://agent.example/callback'], false);
    $connection = User::factory()->create()->agentConnections()->create(['client_id' => $client->id, 'can_write' => false]);

    Livewire::actingAs(User::factory()->create())->test(AiSettings::class)->call('setAgentAccess', $connection->id, true)->assertNotFound();
});

test('the assistant page shows a draft and saves it only when applied', function () {
    Http::preventStrayRequests();
    Http::fakeSequence('api.anthropic.com/*')
        ->push(['content' => [['type' => 'tool_use', 'id' => 't1', 'name' => 'update_basics', 'input' => ['headline' => 'PHP 後端工程師']]], 'stop_reason' => 'tool_use'])
        ->push(['content' => [['type' => 'text', 'text' => '改好了。']], 'stop_reason' => 'end_turn']);
    $user = User::factory()->create();

    $this->actingAs($user)->get('/assistant')->assertOk()->assertSee('前往設定');
    $user->aiCredential()->create(['provider' => 'anthropic', 'model' => 'claude-opus-5-6', 'secret' => ['key' => 'sk-test'], 'hint' => 'test']);

    $page = Livewire::actingAs($user)->test(Assistant::class)
        ->set('message', '幫我寫定位')
        ->call('send')
        ->assertDispatched('assistant-continue')
        ->call('step')
        ->call('step')
        ->assertSee('改好了。')
        ->assertSee('待確認的變更')
        ->assertSee('PHP 後端工程師');
    expect($user->resume->fresh()->headline)->toBeEmpty();

    $page->call('apply');
    expect($user->resume->fresh()->headline)->toBe('PHP 後端工程師');
});
