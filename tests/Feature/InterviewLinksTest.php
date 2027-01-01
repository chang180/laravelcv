<?php

use App\Events\CareerChanged;
use App\Livewire\InterviewLinks;
use App\Livewire\Interviews;
use App\Livewire\ResumeQuestions;
use App\Models\CareerNote;
use App\Models\Interview;
use App\Models\InterviewLink;
use App\Models\Project;
use App\Models\User;
use App\Support\Ai\AiProvider;
use App\Support\InterviewMode;
use App\Support\InterviewTopic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    Http::preventStrayRequests();
    Event::fake([CareerChanged::class]);
});

const CHATGPT = 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot';

function linkOf(array $user = [], array $link = []): InterviewLink
{
    $owner = User::factory()->create(['slug' => 'owner', 'interview_mode' => InterviewMode::Open, ...$user]);
    $owner->resume->update(['is_public' => false, 'headline' => '後端工程師', 'experience' => [
        ['id' => 'exp-1', 'company' => '甲公司', 'position' => '工程師', 'start_date' => '2020-01-01', 'current' => true, 'description' => '串接金流'],
    ]]);

    foreach (InterviewTopic::required() as $topic) {
        CareerNote::factory()->for($owner)->answering($topic)->create(['content' => "回答 {$topic->value}"]);
    }

    CareerNote::factory()->for($owner)->create(['content' => '其他記憶原文']);
    $owner->aiCredential()->create(['provider' => AiProvider::Anthropic, 'model' => 'test-model', 'secret' => ['key' => 'sk-test'], 'hint' => 'test']);

    return InterviewLink::factory()->for($owner)->create($link);
}

function aiAnswers(string ...$answers): void
{
    $sequence = Http::sequence();

    foreach ($answers as $answer) {
        $sequence->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => "{$answer} [[1]]"]]]);
    }

    Http::fake(['api.anthropic.com/*' => $sequence]);
}

test('不用登入就能從連結讀到完整資料，兩種格式內容一致', function (string $route) {
    $link = linkOf();
    Project::factory()->for($link->user)->create(['title' => '公開作品', 'description' => '作品的完整說明']);
    Project::factory()->for($link->user)->unpublished()->create(['title' => '隱藏作品']);

    $this->get(route($route, $link->token))->assertOk()
        ->assertSee('後端工程師')->assertSee('串接金流')->assertSee('作品的完整說明')
        ->assertSee('期望待遇多少？')->assertSee('回答 terms')
        ->assertSee('沒有寫到的事不要推測')->assertDontSee('href="'.route('interview-link.ask', $link->token), false)
        ->assertDontSee('隱藏作品')->assertDontSee('其他記憶原文')->assertDontSee('乙公司')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    Http::assertNothingSent();
})->with(['interview-link.show', 'interview-link.text']);

test('選擇不附上時，看不到面試問答的原文', function (string $route) {
    $link = linkOf(link: ['shows_answers' => false]);

    $this->get(route($route, $link->token))->assertOk()->assertDontSee('回答 terms');
})->with(['interview-link.show', 'interview-link.text']);

test('過期的連結打不開，不存在的連結是 404', function (string $route) {
    $link = linkOf();
    $link->update(['expires_at' => now()->subMinute()]);

    $this->get(route($route, [$link->token, 'q' => '問題']))->assertStatus(410)->assertDontSee('串接金流');
    $this->get(route($route, 'nope'))->assertNotFound();
    Http::assertNothingSent();
})->with(['interview-link.show', 'interview-link.text', 'interview-link.ask']);

test('記錄誰讀過連結，第一次才通知本人', function () {
    $link = linkOf();
    $url = route('interview-link.show', $link->token);

    $this->get($url, ['User-Agent' => 'Slackbot-LinkExpanding 1.0']);
    $this->actingAs($link->user)->get($url);
    expect($link->fresh()->only('opens', 'ai_opens'))->toBe(['opens' => 0, 'ai_opens' => 0]);
    auth()->logout();

    $this->get($url, ['User-Agent' => 'Mozilla/5.0 Chrome/140']);
    $this->get($url, ['User-Agent' => 'Mozilla/5.0 Chrome/140']);
    $this->get($url, ['User-Agent' => CHATGPT]);

    expect($link->fresh()->only('opens', 'ai_opens', 'last_ai_reader'))->toBe(['opens' => 2, 'ai_opens' => 1, 'last_ai_reader' => 'ChatGPT']);
    Event::assertDispatchedTimes(CareerChanged::class, 2);
});

test('AI 開網址就能提問，同一題重開不再花費，並留下記錄', function () {
    $link = linkOf();
    aiAnswers('串接過金流。');
    $url = route('interview-link.ask', [$link->token, 'q' => '做過金流嗎？']);

    $this->get($url)->assertOk()->assertSee('串接過金流。')->assertDontSee('[[')->assertSee('還可以問 19 題');
    $this->get($url)->assertOk()->assertSee('串接過金流。');

    Http::assertSentCount(1);
    $interview = $link->user->interviews()->sole();
    expect($interview->is_by_agent)->toBeTrue()->and($interview->interview_link_id)->toBe($link->id);
    Livewire::actingAs($link->user)->test(Interviews::class)->assertSee('乙公司，由對方的 AI 提問')->assertSee('串接過金流。');
});

test('要求先了解職缺時，AI 說明職缺後才得到回答', function () {
    $link = linkOf(['interview_mode' => InterviewMode::VacancyFirst]);

    $this->get(route('interview-link.ask', [$link->token, 'q' => '適合嗎？']))->assertOk()->assertSee('職務、主要工作、必要條件');
    Http::assertNothingSent();

    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push(['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'id' => 't1', 'name' => 'record_vacancy', 'input' => ['position' => '後端工程師', 'duties' => '金流', 'requirements' => 'PHP']]]])
        ->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '符合金流經驗。[[1]]']]]),
    ]);
    $this->get(route('interview-link.ask', [$link->token, 'q' => '適合嗎？', 'vacancy' => '後端工程師，做金流，要會 PHP']))->assertOk()->assertSee('符合金流經驗。');

    expect($link->user->interviews()->sole()->vacancy['fields']['position'])->toBe('後端工程師');
});

test('同一個連結的人和 AI 共用題數', function () {
    $link = linkOf(['questions_per_interview' => 10]);
    Interview::factory()->for($link->user)->create(['interview_link_id' => $link->id, 'entries' => array_fill(0, 10, ['kind' => 'question', 'question' => '問', 'answer' => '答', 'sources' => []])]);

    $this->get(route('interview-link.ask', [$link->token, 'q' => '再一題']))->assertStatus(429);
    Livewire::test(ResumeQuestions::class, ['linkId' => $link->id])->assertSee('這次訪談的題數已經用完')->set('message', '再一題')->call('send');

    Http::assertNothingSent();
});

test('關閉提問或 AI 服務出錯時，不透露本人用哪家 AI', function () {
    $link = linkOf();
    Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'invalid']], 401)]);
    $url = route('interview-link.ask', [$link->token, 'q' => '問題']);

    $this->get($url)->assertStatus(503)->assertDontSee('Anthropic')->assertDontSee('Claude')->assertDontSee('憑證');
    Livewire::test(ResumeQuestions::class, ['linkId' => $link->id])->set('message', '問題')->call('send')->assertSee('現在沒辦法回答')->assertDontSee('憑證');

    $link->user->update(['interview_mode' => InterviewMode::Off]);
    $this->get($url)->assertForbidden();
    $this->get(route('interview-link.show', $link->token))->assertOk()->assertDontSeeLivewire(ResumeQuestions::class);
});

test('對方在頁面上提問，重新整理後接著問，結束後留下聯絡方式', function () {
    $link = linkOf();
    aiAnswers('串接過金流。');

    Livewire::test(ResumeQuestions::class, ['linkId' => $link->id])->set('message', '做過金流嗎？')->call('send')->assertSee('串接過金流。');
    $again = Livewire::test(ResumeQuestions::class, ['linkId' => $link->id])->assertSee('串接過金流。')->assertSee('還可以問 19 題');

    $again->call('end')->set('contactEmail', 'hr@example.com')->call('finish')->assertHasNoErrors()->assertSet('linkId', $link->id);
    expect($link->interviews()->sole()->contact['email'])->toBe('hr@example.com');
    Event::assertDispatchedTimes(CareerChanged::class, 1);
});

test('撤銷或過期後，已經開著的頁面也不能再提問', function () {
    $link = linkOf();
    $page = Livewire::test(ResumeQuestions::class, ['linkId' => $link->id])->set('message', '問題');

    $link->update(['expires_at' => now()->subMinute()]);
    $page->call('send')->assertSee('這個連結已經過期');

    $link->delete();
    $page->call('send')->assertNotFound();
    Http::assertNothingSent();
});

test('本人可以建立與撤銷連結，網址加密保存', function () {
    $owner = User::factory()->preparedForInterviews()->create();
    $page = Livewire::actingAs($owner)->test(InterviewLinks::class)
        ->set('label', '乙公司')->set('days', 3)->set('showsAnswers', false)->call('create')->assertHasNoErrors()->assertSee('乙公司');
    $link = $owner->interviewLinks()->sole();

    $page->assertSee($link->url());
    expect($link->shows_answers)->toBeFalse()
        ->and($link->expires_at->isSameDay(now()->addDays(3)))->toBeTrue()
        ->and(DB::table('interview_links')->value('token'))->not->toContain($link->token);

    Interview::factory()->for($owner)->create(['interview_link_id' => $link->id]);
    $page->call('confirmRevoke', $link->id)->call('revoke');
    $this->get(route('interview-link.show', $link->token))->assertNotFound();
    expect($owner->interviews()->count())->toBe(1);
});

test('必答題沒準備好不能建立連結，也動不了別人的連結', function () {
    $other = InterviewLink::factory()->create();
    $user = User::factory()->create();
    $page = Livewire::actingAs($user)->test(InterviewLinks::class)->call('create')->assertHasErrors('label');

    expect($user->interviewLinks()->count())->toBe(0);
    $page->call('confirmRevoke', $other->id)->assertNotFound();
});
