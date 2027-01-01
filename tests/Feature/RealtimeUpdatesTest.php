<?php

use App\Events\CareerChanged;
use App\Livewire\CareerNotes;
use App\Livewire\InterviewAnswers;
use App\Mcp\Servers\CareerServer;
use App\Mcp\Tools\SaveMemory;
use App\Mcp\Tools\UpdateBasics;
use App\Models\CareerNote;
use App\Models\User;
use App\Support\AgentAccess;
use App\Support\InterviewTopic;
use Illuminate\Support\Facades\Event;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Livewire\Livewire;

function agentOf(User $user): User
{
    $client = app(ClientRepository::class)->createPersonalAccessGrantClient('測試', 'users');
    Passport::actingAs($user, [AgentAccess::SCOPE, AgentAccess::WRITE_SCOPE]);
    $user->currentAccessToken()->oauth_client_id = $client->id;

    return $user;
}

function useUnreachableReverb(): void
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb' => [
            ...config('broadcasting.connections.reverb'),
            'key' => 'app-key', 'secret' => 'app-secret', 'app_id' => '1',
            'options' => ['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'http', 'useTLS' => false],
        ],
    ]);
}

test('外部代理存檔後通知本人的頁面，內容不放進事件', function () {
    Event::fake([CareerChanged::class]);
    $user = agentOf(User::factory()->create());

    CareerServer::actingAs($user)->tool(SaveMemory::class, ['content' => '只有我知道的事'])->assertOk();
    CareerServer::actingAs($user)->tool(UpdateBasics::class, ['headline' => '後端工程師'])->assertOk();

    $events = Event::dispatched(CareerChanged::class)->flatten();
    expect($events->map(fn (CareerChanged $event): string => $event->broadcastWith()['section'])->all())->toBe(['notes', 'career'])
        ->and($events[0]->broadcastOn()->name)->toBe("private-users.{$user->id}")
        ->and(json_encode($events[0]->broadcastWith(), JSON_UNESCAPED_UNICODE))->not->toContain('只有我知道的事');
});

test('沒有存成或內容沒變時不通知', function () {
    Event::fake([CareerChanged::class]);
    $user = agentOf(User::factory()->create());
    CareerNote::factory()->for($user)->answering(InterviewTopic::Terms)->create(['content' => '當面再談']);

    CareerServer::actingAs($user)->tool(SaveMemory::class, ['topic' => 'terms', 'content' => '當面再談'])->assertOk();
    CareerServer::actingAs($user)->tool(SaveMemory::class, ['topic' => 'terms', 'content' => '【多少】'])->assertHasErrors();

    Event::assertNotDispatched(CareerChanged::class);
});

test('通知主機連不上時照樣存檔', function () {
    useUnreachableReverb();
    $user = agentOf(User::factory()->create());

    CareerServer::actingAs($user)->tool(SaveMemory::class, ['content' => '對帳系統'])->assertOk();

    expect($user->careerNotes()->sole()->content)->toBe('對帳系統');
});

test('只有本人登入後能訂閱自己的頻道', function () {
    useUnreachableReverb();
    require base_path('routes/channels.php');
    $user = User::factory()->create();
    $request = ['socket_id' => '1.1', 'channel_name' => "private-users.{$user->id}"];

    $this->post('/broadcasting/auth', $request)->assertForbidden();
    $this->actingAs(User::factory()->create())->post('/broadcasting/auth', $request)->assertForbidden();
    $this->actingAs($user)->post('/broadcasting/auth', $request)->assertOk()->assertJsonStructure(['auth']);
});

test('頁面只帶公開的連線資訊，沒設定時不連線', function () {
    $this->actingAs(User::factory()->create());
    $this->get('/notes')->assertOk()->assertDontSee('name="realtime"', false);

    useUnreachableReverb();
    $this->get('/notes')->assertOk()->assertSee('name="realtime"', false)->assertSee('app-key')->assertDontSee('app-secret');
});

test('收到通知後更新回答，但不蓋掉還沒儲存的內容', function () {
    $user = User::factory()->create();
    $page = Livewire::actingAs($user)->test(InterviewAnswers::class)->set('answers.strength', '我正在寫的');
    CareerNote::factory()->for($user)->answering(InterviewTopic::Strength)->create(['content' => 'AI 寫的優勢']);
    CareerNote::factory()->for($user)->answering(InterviewTopic::Terms)->create(['content' => '當面再談']);

    $page->dispatch('career-changed')
        ->assertSet('answers.terms', '當面再談')
        ->assertSet('answers.strength', '我正在寫的')
        ->assertSee('你還沒儲存的內容保留在上面')->assertSee('AI 寫的優勢')
        ->call('useStored', 'strength')
        ->assertSet('answers.strength', 'AI 寫的優勢')->assertDontSee('你還沒儲存的內容保留在上面');
});

test('正在修改的記憶被代理刪除時，內容改存成新的一則', function () {
    $user = User::factory()->create();
    $note = CareerNote::factory()->for($user)->create();
    $page = Livewire::actingAs($user)->test(CareerNotes::class)->call('edit', $note->id)->set('content', '改到一半');
    $note->delete();

    $page->dispatch('career-changed')->assertSet('content', '改到一半')->call('save')->assertHasNoErrors();

    expect($user->careerNotes()->sole()->content)->toBe('改到一半');
});
