<?php

use App\Livewire\Interviews;
use App\Livewire\ResumeQuestions;
use App\Mail\InterviewFinished;
use App\Mail\InterviewThanks;
use App\Models\CareerNote;
use App\Models\Interview;
use App\Models\User;
use App\Support\Ai\AiProvider;
use App\Support\Ai\VacancyAnalyst;
use App\Support\InterviewMode;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(fn () => Http::preventStrayRequests());

function interviewee(): User
{
    $user = User::factory()->preparedForInterviews()->create();
    $user->aiCredential()->create(['provider' => AiProvider::Anthropic, 'model' => 'test-model', 'secret' => ['key' => 'sk-test'], 'hint' => 'test']);

    return $user;
}

function toolReply(string $name, array $input): array
{
    return ['stop_reason' => 'tool_use', 'content' => [['type' => 'tool_use', 'id' => 't1', 'name' => $name, 'input' => $input]]];
}

const ASSESSMENT = [
    'summary' => '重視金流經驗',
    'requirements' => [
        ['text' => '金流', 'status' => 'met', 'evidence' => '甲公司'],
        ['text' => '高流量', 'status' => 'partial', 'evidence' => ''],
        ['text' => '帶團隊', 'status' => 'missing', 'evidence' => '沒有提到'],
    ],
    'terms' => ['薪資低於期望'],
    'prepare' => ['準備高流量案例'],
];

test('職缺資訊補足之前不能提問，補足後才回答問題', function () {
    $user = interviewee();
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push(toolReply('record_vacancy', ['position' => '後端工程師', 'next_question' => '主要負責什麼？']))
        ->push(toolReply('record_vacancy', ['duties' => '訂單系統', 'requirements' => 'PHP 三年', 'declined' => ['company', 'salary', 'requirements']]))
        ->push(toolReply('record_vacancy', ['location' => '台北']))
        ->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '做過訂單系統。[[1]]']]]),
    ]);

    Livewire::actingAs($user)->test(ResumeQuestions::class)
        ->assertSee(VacancyAnalyst::FIRST_QUESTION)
        ->call('skipVacancy')->assertSet('vacancyQuestion', VacancyAnalyst::FIRST_QUESTION)
        ->set('message', '他會 PHP 嗎？')->call('send')->assertSee('主要負責什麼？')
        ->set('message', '做訂單系統，公司和薪水不便透露')->call('send')->assertSee('在哪裡上班')
        ->set('message', '台北')->call('send')->assertSet('vacancyQuestion', null)
        ->set('message', '做過訂單系統嗎？')->call('send')->assertSee('做過訂單系統。');

    $interview = $user->interviews()->sole();
    expect(array_column($interview->entries, 'kind'))->toBe(['vacancy', 'vacancy', 'vacancy', 'question'])
        ->and($interview->vacancy['declined'])->toBe(['company', 'salary'])
        ->and(DB::table('interviews')->value('entries'))->not->toContain('kind');
    Http::assertSent(fn (Request $request): bool => str_contains($request['system'], 'PHP 三年') && ! isset($request['tools']));
});

test('職務、工作內容與必要條件不能以不便透露帶過', function () {
    $interview = Interview::factory()->make(['vacancy' => ['fields' => [], 'declined' => array_keys(Interview::VACANCY_FIELDS)]]);

    expect($interview->missingFields())->toBe(['position', 'duties', 'requirements']);
});

test('AI 沒有照格式回覆時保留對方寫的內容', function () {
    $user = interviewee();
    Http::fake(['api.anthropic.com/*' => Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '好的']]])]);

    Livewire::actingAs($user)->test(ResumeQuestions::class)
        ->set('message', '徵後端')->call('send')->assertHasErrors('message')->assertSet('message', '徵後端');
    expect($user->interviews()->count())->toBe(0);
});

test('結束後產生只給本人看的媒合分析，會參考私人記憶', function () {
    $user = interviewee();
    CareerNote::factory()->for($user)->create(['content' => '年薪至少一百五十萬']);
    $interview = Interview::factory()->for($user)->create();
    Http::fake(['api.anthropic.com/*' => Http::response(toolReply('save_assessment', ASSESSMENT))]);

    Livewire::actingAs($user)->test(ResumeQuestions::class, ['interviewId' => $interview->id])
        ->call('end')->assertSee('留下聯絡方式')
        ->call('finishWithoutContact')->assertDispatched('interview-ended')->assertSee('已經留給本人')
        ->call('wrapUp')->assertDontSee('50%')->assertDontSee('薪資低於期望')->assertDontSee('一百五十萬');

    $interview->refresh();
    expect($interview->ended_at)->not->toBeNull()->and($interview->matchPercent())->toBe(50);
    Http::assertSent(fn (Request $request): bool => str_contains($request->body(), json_encode('年薪至少一百五十萬', JSON_UNESCAPED_UNICODE)) || str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE), '年薪至少一百五十萬'));
    Livewire::actingAs($user)->test(Interviews::class)->assertSee('50%')->assertSee('乙公司，後端工程師')->assertSee('薪資低於期望');
});

test('媒合分析失敗時記錄仍會保留，可以在後台重做', function () {
    $user = interviewee();
    $interview = Interview::factory()->for($user)->create();
    Http::fake(['api.anthropic.com/*' => Http::sequence()->pushStatus(500)->push(toolReply('save_assessment', ASSESSMENT))]);

    Livewire::actingAs($user)->test(ResumeQuestions::class, ['interviewId' => $interview->id])->call('finish')->call('wrapUp')->assertOk();
    expect($interview->fresh()->assessment)->toBeNull();

    Livewire::actingAs($user)->test(Interviews::class)->assertSee('還沒有媒合分析')->call('assess', $interview->id)->assertSee('重視金流經驗');
});

test('可以切換提問方式，未連接 AI 時只顯示設定說明', function () {
    $user = interviewee();

    Livewire::actingAs($user)->test(Interviews::class)
        ->set('mode', 'off')->assertHasNoErrors()
        ->set('mode', 'anything')->assertHasErrors('mode');
    expect($user->fresh()->interview_mode)->toBe(InterviewMode::Off);

    Livewire::actingAs(User::factory()->create())->test(Interviews::class)->assertSee('先設定網站使用的 AI 服務')->assertDontSee('先了解職缺再提問');
});

test('別人的訪談記錄看不到也動不了', function (string $action) {
    $interview = Interview::factory()->create();
    $user = interviewee();

    Livewire::actingAs($user)->test(Interviews::class)->assertDontSee('乙公司')->call($action, $interview->id)->assertNotFound();
    Livewire::actingAs($user)->test(ResumeQuestions::class, ['interviewId' => $interview->id])->assertNotFound();
})->with(['assess', 'confirmDelete', 'toggleReplied']);

test('刪除訪談記錄', function () {
    $interview = Interview::factory()->for($user = interviewee())->create();

    Livewire::actingAs($user)->test(Interviews::class)->call('confirmDelete', $interview->id)->call('delete');
    expect(Interview::count())->toBe(0);
});

test('對方留下信箱後只通知本人一次，信裡不含對方的資料', function () {
    Mail::fake();
    $user = interviewee();
    $user->update(['thanks_after_days' => 7]);
    $interview = Interview::factory()->for($user)->create();
    Http::fake(['api.anthropic.com/*' => Http::response(toolReply('save_assessment', ASSESSMENT))]);

    Livewire::actingAs($user)->test(ResumeQuestions::class, ['interviewId' => $interview->id])
        ->call('end')->assertSee('7 天內')
        ->set('contactEmail', 'not-an-email')->call('finish')->assertHasErrors('contactEmail')
        ->set('contactEmail', 'hr@example.com')->set('contactName', '王小姐')->call('finish')->assertHasNoErrors()
        ->assertDontSee('hr@example.com')
        ->call('wrapUp')->call('wrapUp');

    Mail::assertSentCount(1);
    Mail::assertSent(InterviewFinished::class, fn (InterviewFinished $mail): bool => $mail->hasTo($user->email)
        && str_contains($mail->render(), '50%')
        && ! str_contains($mail->render(), 'hr@example.com')
        && ! str_contains($mail->render(), '乙公司'));
    expect($interview->fresh()->thanks_due_at->isSameDay(now()->addDays(7)))->toBeTrue()
        ->and(DB::table('interviews')->value('contact'))->not->toContain('hr@');
});

test('過了回應時間還沒聯絡才寄感謝函，而且只寄一次', function () {
    Mail::fake();
    $contact = ['name' => '王小姐 evil.example/x', 'email' => 'hr@example.com'];
    Interview::factory()->ended()->create(['contact' => $contact, 'thanks_due_at' => now()->subHour()]);
    Interview::factory()->ended()->create(['contact' => $contact, 'thanks_due_at' => now()->addDay()]);
    Interview::factory()->ended()->create(['contact' => $contact, 'thanks_due_at' => now()->subHour(), 'replied_at' => now()]);
    Interview::factory()->ended()->create(['contact' => $contact, 'thanks_due_at' => now()->subDays(4)]);
    Interview::factory()->ended()->create(['contact' => $contact]);

    $this->artisan('interviews:thank')->assertSuccessful();
    $this->artisan('interviews:thank')->assertSuccessful();

    Mail::assertSentCount(1);
    Mail::assertSent(InterviewThanks::class, fn (InterviewThanks $mail): bool => $mail->hasTo('hr@example.com')
        && str_contains($mail->render(), '請勿直接回覆')
        && str_contains($mail->render(), '王小姐')
        && ! str_contains($mail->render(), 'evil.example'));
});

test('同一個人一天最多寄出十封感謝函', function () {
    Mail::fake();
    Interview::factory()->ended()->count(11)->for(interviewee())->create(['contact' => ['name' => '', 'email' => 'hr@example.com'], 'thanks_due_at' => now()->subHour()]);

    $this->artisan('interviews:thank')->assertSuccessful();
    Mail::assertSentCount(10);
});

test('可以設定感謝函期限與標記已聯絡', function () {
    $user = interviewee();
    $interview = Interview::factory()->ended()->for($user)->create(['contact' => ['name' => '', 'email' => 'hr@example.com']]);

    Livewire::actingAs($user)->test(Interviews::class)
        ->set('thanksAfterDays', '7')->assertHasNoErrors()->assertSee('等你聯絡')->assertSee('hr@example.com')
        ->set('thanksAfterDays', '1')->assertHasErrors('thanksAfterDays')
        ->call('toggleReplied', $interview->id)->assertDontSee('等你聯絡');

    expect($user->fresh()->thanks_after_days)->toBe(7)->and($interview->fresh()->replied_at)->not->toBeNull();
});

test('每次訪談的題數預設為 20，並可調整', function () {
    $user = interviewee();

    Livewire::actingAs($user)->test(Interviews::class)
        ->assertSet('questionsPerInterview', 20)
        ->set('questionsPerInterview', 50)->assertHasNoErrors()
        ->set('questionsPerInterview', 250)->assertHasErrors('questionsPerInterview');

    expect($user->fresh()->questions_per_interview)->toBe(50);
});
