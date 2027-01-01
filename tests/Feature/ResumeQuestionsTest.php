<?php

use App\Livewire\ResumeQuestions;
use App\Models\Interview;
use App\Models\Project;
use App\Models\User;
use App\Support\Ai\AiProvider;
use App\Support\InterviewMode;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(fn () => Http::preventStrayRequests());

function candidate(AiProvider $provider = AiProvider::Anthropic, array $secret = ['key' => 'sk-test']): User
{
    $user = User::factory()->preparedForInterviews()->create(['slug' => 'owner', 'interview_mode' => InterviewMode::Open]);
    $user->aiCredential()->create(['provider' => $provider, 'model' => 'test-model', 'secret' => $secret, 'hint' => 'test']);
    $user->resume->update(['slug' => 'owner', 'is_public' => true, 'experience' => [
        ['id' => 'exp-1', 'company' => '甲公司', 'position' => '工程師', 'start_date' => '2020-01-01', 'current' => true, 'description' => '串接金流'],
    ]]);

    return $user;
}

test('只有本人登入時，公開履歷才會出現提問區', function () {
    $owner = candidate();

    $this->get('/@owner')->assertOk()->assertDontSeeLivewire(ResumeQuestions::class);
    $this->actingAs(User::factory()->create())->get('/@owner')->assertOk()->assertDontSeeLivewire(ResumeQuestions::class);
    $this->actingAs($owner)->get('/@owner')->assertOk()->assertSeeLivewire(ResumeQuestions::class);
});

test('登出之後不能再提問', function () {
    $this->actingAs(candidate());
    $questions = Livewire::test(ResumeQuestions::class)->set('message', '做過什麼？');
    auth()->logout();

    $questions->call('send')->assertForbidden();
    Http::assertNothingSent();
});

test('回答只依公開內容產生，並連到實際存在的出處', function () {
    $user = candidate();
    $project = Project::factory()->for($user)->create(['title' => '公開作品']);
    Project::factory()->for($user)->unpublished()->create(['title' => '隱藏作品']);
    Http::fake(['api.anthropic.com/*' => Http::response('{"stop_reason":"end_turn","content":[{"type":"text","text":"在甲公司串接過金流。<script>alert(1)</script>\n\n[[2, 3, 99]]"}]}')]);

    Livewire::actingAs($user)->test(ResumeQuestions::class)
        ->set('message', '處理過金流嗎？')->call('send')
        ->assertHasNoErrors()
        ->assertSet('message', '')
        ->assertSee('在甲公司串接過金流。')
        ->assertDontSee('[[2')
        ->assertDontSee('<script>alert(1)', false)
        ->assertSeeHtml('href="#exp-1"')
        ->assertSeeHtml('href="'.route('portfolio.project.detail', ['owner', $project->id]).'"');

    Http::assertSent(fn (Request $request): bool => str_contains($request['system'], '公開作品')
        && ! str_contains($request['system'], '隱藏作品')
        && ! isset($request['tools']));
    $this->get('/@owner')->assertSee('id="exp-1"', false);
});

test('追問時會帶上前面的問答，沒有出處時提醒向本人確認', function () {
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push('{"stop_reason":"end_turn","content":[{"type":"text","text":"第一個回答 [[2]]"}]}')
        ->push('{"stop_reason":"end_turn","content":[{"type":"text","text":"履歷沒有提到。[[]]"}]}'),
    ]);

    Livewire::actingAs(candidate())->test(ResumeQuestions::class)
        ->set('message', '第一題')->call('send')->assertDontSee('請直接向本人確認')
        ->set('message', '第二題')->call('send')->assertSee('請直接向本人確認');

    Http::assertSent(fn (Request $request): bool => array_column($request['messages'], 'content') === ['第一題', "第一個回答\n\n[[2]]", '第二題']);
});

test('AI 服務出錯時保留問題並說明原因', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(status: 429)]);

    Livewire::actingAs(candidate())->test(ResumeQuestions::class)
        ->set('message', '做過什麼？')->call('send')
        ->assertHasErrors('message')->assertSee('額度已達上限')
        ->assertSet('message', '做過什麼？');
    expect(Interview::count())->toBe(0);
});

test('其他 AI 服務也能回答，且不送出空的工具清單', function (AiProvider $provider, array $secret, string $response) {
    Http::fake(['*' => Http::response($response)]);

    Livewire::actingAs(candidate($provider, $secret))->test(ResumeQuestions::class)
        ->set('message', '做過什麼？')->call('send')->assertHasNoErrors();
    expect(Interview::sole()->entries[0])->toBe(['kind' => 'question', 'question' => '做過什麼？', 'answer' => '串接金流', 'sources' => [2]]);

    Http::assertSent(fn (Request $request): bool => ! isset($request['tools']));
})->with([
    'OpenAI' => [AiProvider::OpenAi, ['key' => 'sk-test'], '{"status":"completed","output":[{"type":"message","role":"assistant","content":[{"type":"output_text","text":"串接金流 [[2]]"}]}]}'],
    'Gemini' => [AiProvider::Gemini, ['key' => 'sk-test'], '{"choices":[{"finish_reason":"stop","message":{"role":"assistant","content":"串接金流 [[2]]"}}]}'],
    'DeepSeek' => [AiProvider::DeepSeek, ['key' => 'sk-test'], '{"choices":[{"finish_reason":"stop","message":{"role":"assistant","reasoning_content":"先看經歷","content":"串接金流 [[2]]"}}]}'],
    'MiniMax' => [AiProvider::MiniMax, ['key' => 'sk-test'], '{"choices":[{"finish_reason":"stop","message":{"role":"assistant","reasoning_content":"先看經歷","content":"串接金流 [[2]]"}}]}'],
    'ChatGPT' => [AiProvider::ChatGpt, ['client_id' => 'x', 'access_token' => 'a', 'refresh_token' => 'r', 'expires_at' => 4102444800], "data: {\"type\":\"response.completed\",\"response\":{\"output\":[{\"type\":\"message\",\"role\":\"assistant\",\"content\":[{\"type\":\"output_text\",\"text\":\"串接金流 [[2]]\"}]}]}}\n\n"],
]);

test('沒有連接 AI 服務或關閉提問時，公開履歷不會出現提問區', function (Closure $turnOff) {
    $owner = candidate();
    $turnOff($owner);

    $this->actingAs($owner)->get('/@owner')->assertOk()->assertDontSeeLivewire(ResumeQuestions::class);
})->with([
    '沒有 AI' => fn (User $user) => $user->aiCredential()->delete(),
    '關閉' => fn (User $user) => $user->update(['interview_mode' => InterviewMode::Off]),
]);

test('關閉提問後，已開啟的頁面也不能再送出', function () {
    $owner = candidate();
    $questions = Livewire::actingAs($owner)->test(ResumeQuestions::class)->set('message', '做過什麼？');
    $owner->update(['interview_mode' => InterviewMode::Off]);

    $questions->call('send')->assertForbidden();
    Http::assertNothingSent();
});

test('題數用完後不再呼叫 AI，並請對方留下聯絡方式', function () {
    $owner = candidate();
    $owner->update(['questions_per_interview' => 5]);
    $question = ['kind' => 'question', 'question' => '問', 'answer' => '答', 'sources' => []];
    $interview = Interview::factory()->for($owner)->create(['entries' => array_fill(0, 4, $question)]);
    Http::fake(['api.anthropic.com/*' => Http::response('{"stop_reason":"end_turn","content":[{"type":"text","text":"第五個回答 [[2]]"}]}')]);

    Livewire::actingAs($owner)->test(ResumeQuestions::class, ['interviewId' => $interview->id])
        ->assertSee('還可以問 1 題，共 5 題')
        ->set('message', '第五題')->call('send')->assertSee('第五個回答')->assertSee('題數已經用完')
        ->set('message', '第六題')->call('send')
        ->assertSeeHtml('wire:model="contactEmail"')->assertDontSee('回到提問')
        ->set('contactEmail', 'hr@example.test')->call('finish')->assertHasNoErrors()->assertSee('已經留給本人了');

    Http::assertSentCount(1);
    expect($interview->fresh()->countEntries('question'))->toBe(5)
        ->and($interview->fresh()->contact['email'])->toBe('hr@example.test');
});

test('職缺說明的來回次數也有上限，並顯示倒數', function () {
    $owner = candidate();
    $owner->update(['interview_mode' => InterviewMode::VacancyFirst]);
    $reply = ['kind' => 'vacancy', 'question' => '問', 'answer' => '答'];
    $interview = Interview::factory()->for($owner)->create(['vacancy' => ['fields' => [], 'declined' => []], 'entries' => array_fill(0, 10, $reply)]);
    Http::fake();

    Livewire::actingAs($owner)->test(ResumeQuestions::class, ['interviewId' => $interview->id])
        ->assertSee('職缺說明先到這裡')->set('message', '再說一次')->call('send');

    Livewire::test(ResumeQuestions::class)->assertSee('還可以回覆 10 次，之後可以問 20 題');

    Http::assertNothingSent();
});
