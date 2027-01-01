<?php

use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\AiProvider;
use App\Support\Ai\Assistant;
use App\Support\Ai\ChatGptAccount;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

function userWithAi(AiProvider $provider = AiProvider::Anthropic, string $model = 'claude-opus-5-6', array $secret = ['key' => 'sk-test-secret-1234']): User
{
    $user = User::factory()->create();
    $user->aiCredential()->create(['provider' => $provider, 'model' => $model, 'secret' => $secret, 'hint' => '1234']);

    return $user;
}

function runAssistant(User $user, string $question, int $steps = 2): Assistant
{
    $assistant = new Assistant($user);
    $assistant->ask($question);

    foreach (range(1, $steps) as $ignored) {
        $assistant->step();
    }

    return $assistant;
}

test('助理的修改先進草稿，套用後才寫入履歷', function () {
    $user = userWithAi();
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push('{"stop_reason":"tool_use","content":[{"type":"thinking","thinking":"","signature":"abc"},{"type":"tool_use","id":"t0","name":"get_career_profile","input":{}},{"type":"tool_use","id":"t1","name":"update_basics","input":{"headline":"後端工程師"}}]}')
        ->push('{"stop_reason":"end_turn","content":[{"type":"text","text":"已整理好專業定位。"}]}'),
    ]);

    $assistant = runAssistant($user, '幫我寫專業定位');

    expect($user->resume->fresh()->headline)->toBeNull()
        ->and($assistant->pendingChanges())->toHaveCount(1)
        ->and($assistant->conversation()->status)->toBe(Assistant::Idle)
        ->and(collect($assistant->conversation()->entries)->pluck('role')->all())->toBe(['user', 'tool', 'tool', 'assistant']);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-api-key', 'sk-test-secret-1234')
        && str_contains($request->body(), '"signature":"abc"')
        && str_contains($request->body(), '"name":"get_career_profile","input":{}')
        && str_contains($request->body(), '"tool_use_id":"t1"'));

    expect($assistant->apply())->toBeTrue()
        ->and($user->resume->fresh()->headline)->toBe('後端工程師')
        ->and($user->resume->versions()->latest('id')->first()->event)->toBe('assistant')
        ->and($assistant->pendingChanges())->toBe([]);
});

test('履歷在別處改過時，舊草稿不會覆蓋新內容', function () {
    $user = userWithAi();
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push('{"stop_reason":"tool_use","content":[{"type":"tool_use","id":"t1","name":"update_basics","input":{"headline":"草稿"}}]}')
        ->push('{"stop_reason":"end_turn","content":[{"type":"text","text":"好了"}]}'),
    ]);

    $assistant = runAssistant($user, '改定位');
    $user->resume->update(['headline' => '我自己剛改的']);

    expect($assistant->isOutdated())->toBeTrue()
        ->and($assistant->apply())->toBeFalse()
        ->and($user->resume->fresh()->headline)->toBe('我自己剛改的');
});

test('工具輸入不合法時會把原因回給模型，草稿不變', function () {
    $user = userWithAi();
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push('{"stop_reason":"tool_use","content":[{"type":"tool_use","id":"t1","name":"save_experience","input":{"company":"甲"}}]}')
        ->push('{"stop_reason":"end_turn","content":[{"type":"text","text":"還缺開始日期。"}]}'),
    ]);

    $assistant = runAssistant($user, '新增工作');

    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), '"is_error":true'));
    expect($assistant->conversation()->draft)->toBeNull();
});

test('憑證失效時顯示說明，之後可以重試', function () {
    $user = userWithAi();
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push(['error' => ['message' => 'invalid x-api-key sk-test-secret-1234']], 401)
        ->push('{"stop_reason":"end_turn","content":[{"type":"text","text":"你好"}]}'),
    ]);

    $assistant = runAssistant($user, '你好', steps: 1);
    $error = collect($assistant->conversation()->entries)->last();
    expect($error['role'])->toBe('error')->and($error['text'])->toContain('憑證')->not->toContain('sk-test');

    $assistant->retry();
    $assistant->step();
    expect(collect($assistant->conversation()->entries)->last()['text'])->toBe('你好');
});

test('金鑰與對話在資料庫中是加密的', function () {
    $user = userWithAi();
    (new Assistant($user))->ask('我的私人問題');

    expect(DB::table('ai_credentials')->value('secret'))->not->toContain('sk-test')
        ->and(DB::table('ai_conversations')->value('entries'))->not->toContain('私人')
        ->and($user->aiCredential->toArray())->not->toHaveKey('secret');
});

test('其他服務也能呼叫工具並原樣送回推理內容', function (AiProvider $provider, string $url, string $first, string $second, string $replayed) {
    $user = userWithAi($provider, 'test-model');
    Http::fake([$url => Http::sequence()->push($first)->push($second)]);

    $assistant = runAssistant($user, '改定位');

    expect($assistant->pendingChanges())->toHaveCount(1)
        ->and(collect($assistant->conversation()->entries)->last())->toBe(['role' => 'assistant', 'text' => '完成']);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer sk-test-secret-1234')
        && str_contains($request->body(), $replayed) && str_contains($request->body(), 'call_1'));
})->with([
    'OpenAI' => [
        AiProvider::OpenAi, 'api.openai.com/v1/responses',
        '{"status":"completed","output":[{"type":"reasoning","id":"r1","summary":[],"encrypted_content":"enc-1"},{"type":"function_call","id":"f1","call_id":"call_1","name":"update_basics","arguments":"{\"headline\":\"工程師\"}"}]}',
        '{"status":"completed","output":[{"type":"message","role":"assistant","content":[{"type":"output_text","text":"完成"}]}]}',
        'enc-1',
    ],
    'Gemini' => [
        AiProvider::Gemini, 'generativelanguage.googleapis.com/*',
        '{"choices":[{"finish_reason":"tool_calls","message":{"role":"assistant","tool_calls":[{"id":"call_1","type":"function","extra_content":{"google":{"thought_signature":"sig-1"}},"function":{"name":"update_basics","arguments":"{\"headline\":\"工程師\"}"}}]}}]}',
        '{"choices":[{"finish_reason":"stop","message":{"role":"assistant","content":"完成"}}]}',
        'sig-1',
    ],
    'DeepSeek' => [
        AiProvider::DeepSeek, 'api.deepseek.com/chat/completions',
        '{"choices":[{"finish_reason":"tool_calls","message":{"role":"assistant","content":"","reasoning_content":"think-1","tool_calls":[{"id":"call_1","type":"function","function":{"name":"update_basics","arguments":"{\"headline\":\"工程師\"}"}}]}}]}',
        '{"choices":[{"finish_reason":"stop","message":{"role":"assistant","content":"完成"}}]}',
        'think-1',
    ],
]);

test('ChatGPT 方案以串流回覆，並在存取權杖到期前更新', function () {
    $user = userWithAi(AiProvider::ChatGpt, 'gpt-6.3-astra', ['client_id' => 'oaiapp_1', 'access_token' => 'old', 'refresh_token' => 'refresh-1', 'expires_at' => now()->timestamp]);
    Http::fake([
        'auth.openai.com/api/accounts/oauth/token' => Http::response(['access_token' => 'new', 'refresh_token' => 'refresh-2', 'expires_in' => 3600]),
        'api.openai.com/v1/responses' => Http::response("event: response.output_item.done\ndata: {\"type\":\"response.output_item.done\",\"item\":{\"type\":\"message\",\"role\":\"assistant\",\"content\":[{\"type\":\"output_text\",\"text\":\"嗨\"}]}}\n\ndata: {\"type\":\"response.completed\",\"response\":{\"output\":[]}}\n\n"),
    ]);

    $assistant = runAssistant($user, '你好', steps: 1);

    expect(collect($assistant->conversation()->entries)->last()['text'])->toBe('嗨')
        ->and($user->aiCredential()->first()->secret['refresh_token'])->toBe('refresh-2');
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/responses')
        && $request->hasHeader('Authorization', 'Bearer new')
        && $request['stream'] === true
        && $request['tools'][0]['type'] === 'namespace');
});

test('ChatGPT 登入的 state 不符時會被拒絕', function () {
    $account = new ChatGptAccount;
    $attempt = $account->begin('http://127.0.0.1:1455/auth/callback');

    expect($attempt['url'])->toContain('client_id=dynamic_agent_client')->toContain('code_challenge_method=S256');
    $account->complete(User::factory()->create(), $attempt, ['state' => 'forged', 'code' => 'x', 'client_id' => 'y']);
})->throws(AiException::class);
