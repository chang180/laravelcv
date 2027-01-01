<?php

use App\Livewire\Assistant as AssistantPage;
use App\Livewire\CareerNotes;
use App\Livewire\InterviewAnswers;
use App\Livewire\Interviews;
use App\Livewire\ResumeQuestions;
use App\Mcp\Servers\CareerServer;
use App\Mcp\Tools\GetMemories;
use App\Mcp\Tools\SaveMemory;
use App\Models\CareerNote;
use App\Models\Interview;
use App\Models\User;
use App\Support\AgentAccess;
use App\Support\Ai\AiProvider;
use App\Support\Ai\Assistant;
use App\Support\InterviewTopic;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Livewire\Livewire;

beforeEach(fn () => Http::preventStrayRequests());

function ownerWithAi(): User
{
    $user = User::factory()->create(['slug' => 'owner']);
    $user->resume->update(['slug' => 'owner', 'is_public' => true]);
    $user->aiCredential()->create(['provider' => AiProvider::Anthropic, 'model' => 'test-model', 'secret' => ['key' => 'sk-test'], 'hint' => 'test']);

    return $user;
}

/**
 * @param  list<array<string, mixed>>  $calls
 */
function assistantSavesMemory(User $user, array $calls): Assistant
{
    Http::fake(['api.anthropic.com/*' => Http::sequence()
        ->push(['stop_reason' => 'tool_use', 'content' => array_map(fn (array $input, int $index): array => ['type' => 'tool_use', 'id' => "t{$index}", 'name' => 'save_memory', 'input' => $input], $calls, array_keys($calls))])
        ->push(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => '整理好了']]]),
    ]);
    $assistant = new Assistant($user);
    $assistant->ask('幫我整理記憶');
    $assistant->step();
    $assistant->step();

    return $assistant;
}

test('必答題都準備好之後才開放提問', function () {
    $user = ownerWithAi();
    $this->actingAs($user);
    $answers = Livewire::test(InterviewAnswers::class);

    foreach (InterviewTopic::required() as $topic) {
        $this->get('/@owner')->assertDontSeeLivewire(ResumeQuestions::class)->assertSee('提問區還沒開放');
        $answers->set("answers.{$topic->value}", "我的回答 {$topic->value}")->call('save', $topic->value)->assertHasNoErrors();
    }

    $answers->assertSee('必答都準備好了');
    $this->get('/@owner')->assertSeeLivewire(ResumeQuestions::class);
    Livewire::test(Interviews::class)->assertDontSee('先準備面試基本問答');
});

test('沒準備好時直接呼叫也不能提問', function () {
    Livewire::actingAs(ownerWithAi())->test(ResumeQuestions::class)->set('message', '做過什麼？')->call('send')->assertForbidden();

    Http::assertNothingSent();
});

test('還沒準備的事只有本人看得到', function () {
    ownerWithAi();

    $this->get('/@owner')->assertOk()->assertDontSee('提問區還沒開放');
});

test('空白、過長或範本沒填完的回答不會儲存', function (string $answer) {
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(InterviewAnswers::class)
        ->set('answers.introduction', $answer)->call('save', 'introduction')->assertHasErrors('answers.introduction');

    expect($user->careerNotes()->count())->toBe(0);
})->with([
    '空白' => '  ',
    '過長' => str_repeat('字', CareerNote::MAX_ANSWER_LENGTH + 1),
    '範本' => fn () => InterviewTopic::Introduction->templates()['同領域發展'],
]);

test('每題只有一份回答，清空就會移除', function () {
    $user = User::factory()->create();
    $answers = Livewire::actingAs($user)->test(InterviewAnswers::class)
        ->set('answers.strength', '第一版')->call('save', 'strength')
        ->set('answers.strength', '第二版')->call('save', 'strength');

    expect($user->careerNotes()->sole()->only('topic', 'content'))->toBe(['topic' => InterviewTopic::Strength, 'content' => '第二版']);
    Livewire::test(CareerNotes::class)->assertSee('還沒有任何記憶');

    $answers->set('answers.strength', '')->call('save', 'strength')->assertHasNoErrors();
    expect($user->careerNotes()->count())->toBe(0);
});

test('範本都在字數上限內，而且都有要填的地方', function (InterviewTopic $topic) {
    foreach ($topic->templates() as $template) {
        expect(mb_strlen($template))->toBeLessThan(CareerNote::MAX_ANSWER_LENGTH)
            ->and(CareerNote::unfilledBlank($template))->not->toBeNull();
    }
})->with(InterviewTopic::cases());

test('助理整理的記憶先列給本人看，套用後才儲存', function () {
    $user = ownerWithAi();
    $kept = CareerNote::factory()->for($user)->create(['content' => '對帳系統']);
    $merged = CareerNote::factory()->for($user)->create(['content' => '對帳花三個月']);

    $assistant = assistantSavesMemory($user, [
        ['topic' => 'achievement', 'content' => '我獨力完成對帳系統'],
        ['id' => (string) $kept->id, 'content' => '對帳系統花三個月完成'],
        ['id' => (string) $merged->id, 'content' => ''],
        ['content' => '喜歡寫文件'],
    ]);

    expect(array_column($assistant->pendingChanges(), 'kind'))->toBe(['added', 'updated', 'removed', 'added'])
        ->and($kept->fresh()->content)->toBe('對帳系統');
    Http::assertSent(fn (Request $request): bool => str_contains($request['system'], '對帳花三個月') && str_contains($request['system'], '"unanswered"'));

    expect($assistant->apply())->toBeTrue()
        ->and($user->careerNotes()->oldest('id')->pluck('content')->all())->toBe(['對帳系統花三個月完成', '我獨力完成對帳系統', '喜歡寫文件'])
        ->and($user->resume->versions()->count())->toBe(0)
        ->and($assistant->pendingChanges())->toBe([]);
});

test('本人後來改過的記憶不會被助理的草稿蓋掉', function () {
    $user = ownerWithAi();
    $note = CareerNote::factory()->for($user)->create(['content' => '原本']);
    $assistant = assistantSavesMemory($user, [['id' => (string) $note->id, 'content' => '助理版']]);
    $note->update(['content' => '我自己改的']);

    expect($assistant->isOutdated())->toBeTrue()
        ->and($assistant->apply())->toBeFalse()
        ->and($note->fresh()->content)->toBe('我自己改的');
});

test('助理不能動別人的記憶，也不能留下沒填的範本', function () {
    $other = CareerNote::factory()->create(['content' => '別人的']);

    $assistant = assistantSavesMemory(ownerWithAi(), [['id' => (string) $other->id, 'content' => '改掉'], ['topic' => 'terms', 'content' => '期望【多少】元']]);

    expect($assistant->pendingChanges())->toBe([])
        ->and($assistant->apply())->toBeFalse();
});

test('關閉整理後，助理拿不到修改記憶的工具', function () {
    $user = ownerWithAi();
    Livewire::actingAs($user)->test(CareerNotes::class)->assertSet('aiEditsNotes', true)->set('aiEditsNotes', false);

    $assistant = assistantSavesMemory($user->fresh(), [['content' => '偷偷新增']]);

    Http::assertSent(fn (Request $request): bool => ! in_array('save_memory', array_column($request['tools'], 'name'), true));
    expect($assistant->pendingChanges())->toBe([]);
});

/**
 * @param  list<string>  $scopes
 */
function connectedAgent(User $user, array $scopes = [AgentAccess::SCOPE, AgentAccess::WRITE_SCOPE]): User
{
    $client = app(ClientRepository::class)->createPersonalAccessGrantClient('測試', 'users');
    Passport::actingAs($user, $scopes);
    $user->currentAccessToken()->oauth_client_id = $client->id;

    return $user;
}

test('外部代理可以補齊面試問答，改寫時回報原本的內容', function () {
    $user = connectedAgent(User::factory()->create());

    CareerServer::actingAs($user)->tool(GetMemories::class)->assertOk()->assertSee(InterviewTopic::Introduction->question());

    foreach (InterviewTopic::required() as $topic) {
        CareerServer::actingAs($user)->tool(SaveMemory::class, ['topic' => $topic->value, 'content' => "回答 {$topic->value}"])->assertOk();
    }

    expect($user->missingInterviewTopics())->toBe([]);

    CareerServer::actingAs($user)->tool(SaveMemory::class, ['topic' => 'terms', 'content' => '當面再談'])
        ->assertOk()->assertSee('回答 terms')->assertSee('"required_questions_left":[]');
    expect($user->careerNotes()->firstWhere('topic', InterviewTopic::Terms)->content)->toBe('當面再談');
});

test('外部代理新增的記憶可以用回傳的編號刪除', function () {
    $user = connectedAgent(User::factory()->create());

    CareerServer::actingAs($user)->tool(SaveMemory::class, ['content' => '喜歡寫文件'])->assertOk();
    $note = $user->careerNotes()->sole();
    CareerServer::actingAs($user)->tool(GetMemories::class)->assertSee("\"id\":\"{$note->id}\"");
    CareerServer::actingAs($user)->tool(SaveMemory::class, ['id' => (string) $note->id, 'content' => ''])->assertOk();

    expect($user->careerNotes()->count())->toBe(0);
});

test('外部代理動不了別人的記憶，也不能存沒填完的範本', function () {
    $other = CareerNote::factory()->create(['content' => '別人的祕密']);
    $user = connectedAgent(User::factory()->create());

    CareerServer::actingAs($user)->tool(SaveMemory::class, ['id' => (string) $other->id, 'content' => '竄改'])->assertHasErrors();
    CareerServer::actingAs($user)->tool(SaveMemory::class, ['topic' => 'terms', 'content' => '期望【多少】元'])->assertHasErrors();
    CareerServer::actingAs($user)->tool(GetMemories::class)->assertDontSee('別人的祕密');

    expect($other->fresh()->content)->toBe('別人的祕密')->and($user->careerNotes()->count())->toBe(0);
});

test('唯讀的代理不能改記憶，關閉整理後連讀取都不行', function () {
    $user = User::factory()->create();
    CareerNote::factory()->for($user)->create(['content' => '對帳系統']);

    CareerServer::actingAs(connectedAgent($user, [AgentAccess::SCOPE]))->tool(SaveMemory::class, ['content' => '新增'])->assertHasErrors();

    $user->update(['ai_edits_notes' => false]);
    CareerServer::actingAs(connectedAgent($user))->tool(GetMemories::class)->assertHasErrors()->assertDontSee('對帳系統');
    CareerServer::actingAs($user)->tool(SaveMemory::class, ['content' => '新增'])->assertHasErrors();

    expect($user->careerNotes()->count())->toBe(1);
});

test('訪談記錄可以把問過的問題交給助理，但只限自己的訪談', function () {
    $user = ownerWithAi();
    $interview = Interview::factory()->for($user)->create(['entries' => [['kind' => 'question', 'question' => '處理過什麼異常？', 'answer' => '答', 'sources' => []]]]);

    Livewire::withQueryParams(['interview' => $interview->id])->actingAs($user)->test(AssistantPage::class)
        ->assertSet('message', fn (string $message): bool => str_contains($message, '- 處理過什麼異常？'));
    Livewire::withQueryParams(['interview' => $interview->id])->actingAs(User::factory()->create())->test(AssistantPage::class)
        ->assertSet('message', '');
});
