<?php

use App\Mcp\Servers\CareerServer;
use App\Mcp\Tools\GetCareerProfile;
use App\Mcp\Tools\SaveProject;
use App\Models\Project;
use App\Models\User;
use App\Support\AgentAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use phpseclib4\Crypt\RSA;

beforeEach(function () {
    static $keys = null;
    $keys ??= RSA::createKey(2048);
    config(['passport.private_key' => (string) $keys, 'passport.public_key' => (string) $keys->getPublicKey()]);
});

/**
 * Connect the way a bot does: register, ask for consent, exchange the code.
 *
 * @return array{token: string, refresh_token: string, client_id: string}
 */
function connectAgent(User $user, bool $canWrite, string $scope = 'mcp:use'): array
{
    $redirect = 'https://www.cursor.com/agents/mcp/oauth/callback';
    $clientId = test()->postJson('/oauth/register', [
        'client_name' => 'Grok Bot',
        'redirect_uris' => ['cursor://anysphere.cursor-mcp/oauth/callback', $redirect, 'http://localhost:8787/callback'],
    ])->assertCreated()->json('client_id');

    $verifier = Str::random(64);
    test()->actingAs($user)->get('/oauth/authorize?'.http_build_query([
        'client_id' => $clientId,
        'redirect_uri' => $redirect,
        'response_type' => 'code',
        'scope' => $scope,
        'state' => 'agent-state',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ]))->assertOk()->assertSee('Grok Bot')->assertSee('www.cursor.com');

    $location = test()->post('/oauth/authorize', [
        'state' => 'agent-state',
        'client_id' => $clientId,
        'auth_token' => session('authToken'),
        ...($canWrite ? ['can_write' => '1'] : []),
    ])->assertRedirect()->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($query['state'])->toBe('agent-state');

    $tokens = test()->post('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => $redirect,
        'code_verifier' => $verifier,
        'code' => $query['code'],
    ])->assertOk();

    Auth::forgetGuards();

    return ['token' => $tokens->json('access_token'), 'refresh_token' => $tokens->json('refresh_token'), 'client_id' => $clientId];
}

function callMcp(string $token, string $method, array $params = []): TestResponse
{
    return test()->withToken($token)->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
}

test('重複送出允許時說明已經連結，過期的授權頁則請對方重來', function () {
    $user = User::factory()->create();
    $clientId = connectAgent($user, canWrite: true)['client_id'];
    $form = ['client_id' => $clientId, 'auth_token' => 'used'];

    $this->actingAs($user)->post('/oauth/authorize', $form)->assertOk()->assertSee('已經連結好了');
    $this->actingAs(User::factory()->create())->post('/oauth/authorize', $form)->assertForbidden()->assertSee('重新連結一次');
});

test('未授權的代理會被引導到 OAuth 探索文件', function () {
    $header = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
        ->assertUnauthorized()
        ->headers->get('WWW-Authenticate');

    expect($header)->toContain('Bearer')->toContain('resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');

    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->assertJsonPath('resource', url('/mcp'));
    $this->getJson('/.well-known/oauth-authorization-server')
        ->assertOk()
        ->assertJsonPath('registration_endpoint', url('/oauth/register'))
        ->assertJsonPath('code_challenge_methods_supported', ['S256']);
});

test('代理經使用者同意後可以修改履歷並留下可還原的版本', function () {
    $user = User::factory()->create();
    $user->resume->update(['title' => '原本的標題']);
    $agent = connectAgent($user, canWrite: true);

    expect($agent['refresh_token'])->not->toBeEmpty();

    callMcp($agent['token'], 'tools/call', ['name' => 'update_basics', 'arguments' => ['headline' => 'PHP 後端工程師']])
        ->assertOk()
        ->assertJsonPath('result.isError', false);

    $resume = $user->resume->fresh();
    $versions = $resume->versions()->orderBy('id')->get();

    expect($resume->headline)->toBe('PHP 後端工程師')
        ->and($resume->title)->toBe('原本的標題')
        ->and($versions->pluck('event')->all())->toBe(['before-change', 'agent:Grok Bot'])
        ->and($versions->first()->snapshot['headline'])->toBe('')
        ->and($user->agentConnections()->sole()->last_used_at)->not->toBeNull();

    callMcp($agent['token'], 'tools/call', ['name' => 'restore_version', 'arguments' => ['version_id' => $versions->first()->id]])
        ->assertJsonPath('result.isError', false);

    expect($resume->fresh()->headline)->toBe('');
});

test('使用者只同意讀取時，代理自行要求寫入範圍也不能修改', function () {
    $user = User::factory()->create();
    $agent = connectAgent($user, canWrite: false, scope: 'mcp:use mcp:write');

    $tools = collect(callMcp($agent['token'], 'tools/list')->assertOk()->json('result.tools'))->pluck('name');
    expect($tools->sort()->values()->all())->toBe(['get_career_profile', 'get_memories', 'list_versions']);

    callMcp($agent['token'], 'tools/call', ['name' => 'update_basics', 'arguments' => ['headline' => '被改掉']]);

    expect($user->resume->fresh()->headline)->toBeNull();
});

test('代理只能接觸授權者自己的資料', function () {
    $user = User::factory()->create();
    $other = Project::factory()->create(['title' => '別人的作品']);

    CareerServer::actingAs(writableAgent($user))
        ->tool(SaveProject::class, ['id' => (string) $other->id, 'title' => '竄改'])
        ->assertHasErrors();
    CareerServer::actingAs(writableAgent($user))
        ->tool(GetCareerProfile::class)
        ->assertOk()
        ->assertDontSee('別人的作品');

    expect($other->fresh()->title)->toBe('別人的作品');
});

test('不合法的網址會被退回，資料不變', function () {
    $user = User::factory()->create();

    CareerServer::actingAs(writableAgent($user))
        ->tool(SaveProject::class, ['title' => '作品', 'url' => 'javascript:alert(1)'])
        ->assertHasErrors();

    expect($user->projects()->count())->toBe(0);
});

test('沒有代理範圍的權杖不能使用 MCP', function () {
    Passport::actingAs(User::factory()->create(), ['something-else']);

    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertForbidden();
});

function writableAgent(User $user): User
{
    $client = app(ClientRepository::class)->createPersonalAccessGrantClient('測試', 'users');
    Passport::actingAs($user, [AgentAccess::SCOPE, AgentAccess::WRITE_SCOPE]);
    $user->currentAccessToken()->oauth_client_id = $client->id;

    return $user;
}

test('新增作品回傳的編號可以接著用來修改', function () {
    $user = User::factory()->create();
    ['token' => $token] = connectAgent($user, canWrite: true);

    $created = json_decode(callMcp($token, 'tools/call', ['name' => 'save_project', 'arguments' => ['title' => '新作品']])->json('result.content.0.text'), true);
    callMcp($token, 'tools/call', ['name' => 'save_project', 'arguments' => ['id' => $created['id'], 'summary' => '補上摘要']]);

    expect($user->projects()->sole()->only(['title', 'summary']))->toBe(['title' => '新作品', 'summary' => '補上摘要']);
});
