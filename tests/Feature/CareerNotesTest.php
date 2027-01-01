<?php

use App\Livewire\CareerNotes;
use App\Livewire\ResumeQuestions;
use App\Mcp\Servers\CareerServer;
use App\Mcp\Tools\GetCareerProfile;
use App\Models\CareerNote;
use App\Models\User;
use App\Support\Ai\AiProvider;
use App\Support\Ai\Assistant;
use App\Support\InterviewMode;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(fn () => Http::preventStrayRequests());

function userWithNotes(): User
{
    $user = User::factory()->create(['slug' => 'owner', 'interview_mode' => InterviewMode::Open]);
    $user->resume->update(['slug' => 'owner', 'is_public' => true]);
    $user->aiCredential()->create(['provider' => AiProvider::Anthropic, 'model' => 'test-model', 'secret' => ['key' => 'sk-test'], 'hint' => 'test']);
    CareerNote::factory()->for($user)->create(['content' => '底薪期待祕密數字']);
    CareerNote::factory()->for($user)->tellable()->create(['content' => '對帳系統獨力完成']);

    return $user;
}

test('可以新增、修改與刪除記憶，內容加密保存', function () {
    $user = User::factory()->create();

    $notes = Livewire::actingAs($user)->test(CareerNotes::class)
        ->set('content', ' 獨力完成對帳系統 ')->call('save')->assertHasNoErrors()->assertSet('content', '')
        ->assertSee('獨力完成對帳系統')->assertSee('只給站內助理參考');
    $note = $user->careerNotes()->sole();

    expect($note->can_be_told)->toBeFalse()
        ->and(DB::table('career_notes')->value('content'))->not->toContain('對帳');

    $notes->call('edit', $note->id)->assertSet('content', '獨力完成對帳系統')
        ->set('content', '兩人完成')->set('canBeTold', '1')->call('save');
    expect($note->fresh()->only('content', 'can_be_told'))->toBe(['content' => '兩人完成', 'can_be_told' => true]);

    $notes->call('confirmDelete', $note->id)->call('delete');
    expect($user->careerNotes()->count())->toBe(0);
});

test('空白、過長與超過數量的記憶不會儲存', function () {
    $user = User::factory()->create();
    $notes = Livewire::actingAs($user)->test(CareerNotes::class);

    $notes->set('content', '  ')->call('save')->assertHasErrors(['content' => 'required']);
    $notes->set('content', str_repeat('字', CareerNote::MAX_LENGTH + 1))->call('save')->assertHasErrors(['content' => 'max']);

    CareerNote::factory()->for($user)->count(CareerNote::MAX_PER_USER)->create();
    $notes->set('content', '再一則')->call('save')->assertHasErrors('content');
    expect($user->careerNotes()->count())->toBe(CareerNote::MAX_PER_USER);
});

test('看不到也動不了別人的記憶', function (string $action) {
    $note = CareerNote::factory()->create(['content' => '別人的祕密']);

    Livewire::actingAs(User::factory()->create())->test(CareerNotes::class)
        ->assertDontSee('別人的祕密')
        ->call($action, $note->id)->assertNotFound();
})->with(['edit', 'confirmDelete']);

test('未登入時不能進入記憶頁', fn () => $this->get('/notes')->assertRedirect(route('login')));

test('只有允許的記憶會送給回答面試官的 AI，畫面上也不顯示原文', function () {
    $user = userWithNotes();
    Http::fake(['api.anthropic.com/*' => Http::response('{"stop_reason":"end_turn","content":[{"type":"text","text":"由本人獨立開發。[[2]]"}]}')]);

    Livewire::actingAs($user)->test(ResumeQuestions::class)
        ->set('message', '對帳是誰做的？')->call('send')
        ->assertSee('由本人獨立開發。')->assertSee('本人補充，未列在履歷上')
        ->assertDontSee('對帳系統獨力完成')->assertDontSee('祕密數字');

    Http::assertSent(fn (Request $request): bool => str_contains($request['system'], '對帳系統獨力完成') && ! str_contains($request['system'], '祕密數字'));
});

test('站內助理能參考全部記憶', function () {
    $user = userWithNotes();
    Http::fake(['api.anthropic.com/*' => Http::response('{"stop_reason":"end_turn","content":[{"type":"text","text":"好"}]}')]);

    $assistant = new Assistant($user);
    $assistant->ask('幫我準備面試');
    $assistant->step();

    Http::assertSent(fn (Request $request): bool => str_contains($request['system'], '對帳系統獨力完成') && str_contains($request['system'], '祕密數字'));
});

test('公開頁、下載檔與外部代理都拿不到記憶', function () {
    $user = userWithNotes();

    foreach (['/@owner', '/p/owner'] as $page) {
        $this->actingAs($user)->get($page)->assertOk()->assertDontSee('祕密數字')->assertDontSee('對帳系統獨力完成');
    }

    CareerServer::actingAs($user)->tool(GetCareerProfile::class)->assertOk()->assertDontSee('祕密數字')->assertDontSee('對帳系統獨力完成');
});
