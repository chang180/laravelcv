<?php

use App\Models\Project;
use App\Models\User;
use App\Support\CareerDocument;
use Illuminate\Validation\ValidationException;

test('修改工作經驗只改變送出的欄位並保留 id', function () {
    $user = User::factory()->create();
    $document = CareerDocument::fromUser($user);
    $id = $document->saveExperience(['company' => '甲公司', 'position' => '工程師', 'start_date' => '2021-07-01', 'current' => true]);
    $document->saveExperience(['id' => $id, 'position' => '資深工程師']);
    $document->save('experience.updated');

    expect(CareerDocument::fromUser($user->fresh())->toArray()['experience'])->toHaveCount(1)
        ->{0}->toMatchArray(['id' => $id, 'company' => '甲公司', 'position' => '資深工程師', 'current' => true]);
});

test('結束日期早於開始日期會被拒絕', function () {
    CareerDocument::fromUser(User::factory()->create())
        ->saveExperience(['company' => '甲公司', 'position' => '工程師', 'start_date' => '2021-07-01', 'end_date' => '2020-01-01']);
})->throws(ValidationException::class, '結束日期不能早於開始日期');

test('還原版本會復原已刪除的作品，並隱藏之後新增的作品', function () {
    $user = User::factory()->create();
    Project::factory()->for($user)->create(['title' => '舊作品']);
    $version = CareerDocument::fromUser($user)->save('projects.updated');

    $user->projects()->delete();
    Project::factory()->for($user)->create(['title' => '新作品']);

    $document = CareerDocument::fromUser($user);
    $document->restoreVersion($version->id);
    $document->save('restored');

    expect($user->projects()->pluck('is_published', 'title')->all())->toBe(['新作品' => false, '舊作品' => true]);
});

test('不能還原別人的版本', function () {
    $version = CareerDocument::fromUser(User::factory()->create())->save('manual');

    CareerDocument::fromUser(User::factory()->create())->restoreVersion($version->id);
})->throws(ValidationException::class, '找不到這個版本');

test('差異比較列出新增、修改與順序變更', function () {
    $user = User::factory()->create();
    [$first, $second] = Project::factory()->for($user)->sequence(['title' => '甲', 'order' => 0], ['title' => '乙', 'order' => 1])->count(2)->create();

    $document = CareerDocument::fromUser($user);
    $before = $document->toArray();
    $document->saveProject(['id' => (string) $first->id, 'role' => '獨立開發']);
    $document->saveProject(['title' => '丙']);
    $document->reorderProjects([(string) $second->id]);

    $changes = collect(CareerDocument::diff($before, $document->toArray()));

    expect($changes->pluck('kind', 'title')->all())->toBe(['甲' => 'updated', '丙' => 'added', '作品順序' => 'updated'])
        ->and($changes->firstWhere('title', '甲')['fields'])->toBe([['label' => '負責角色', 'before' => '', 'after' => '獨立開發']]);
});

test('沒有變更時不產生差異', function () {
    $user = User::factory()->create();
    Project::factory()->for($user)->create();
    $data = CareerDocument::fromUser($user)->toArray();

    expect(CareerDocument::diff($data, $data))->toBe([]);
});

test('version history says what each version changed', function () {
    $user = User::factory()->create();
    $save = function (Closure $change, string $event) use ($user) {
        $document = CareerDocument::fromUser($user->fresh());
        $change($document);
        $document->save($event);
    };
    $save(fn ($document) => $document->updateBasics(['headline' => '後端工程師']), 'basic.updated');
    $save(fn ($document) => $document->saveProject(['title' => '示範作品']), 'agent:Claude');

    $history = $user->resume->history(2);

    expect($history->pluck('summary')->all())->toBe(['新增作品「示範作品」', '修改專業定位'])
        ->and($history[0]['version']->label())->toBe('Claude（外部代理）');
});

test('saving without a change does not add a version', function () {
    $user = User::factory()->create();
    CareerDocument::fromUser($user)->save('basic.updated');
    $count = $user->resume->versions()->count();

    CareerDocument::fromUser($user->fresh())->save('basic.updated');

    expect($user->resume->versions()->count())->toBe($count);
});

test('a long text only shows the lines that differ', function (string $before, string $after, array $expected) {
    expect(CareerDocument::changedLines($before, $after))->toBe($expected);
})->with([
    'one line edited' => ["開頭\n\n- 甲\n- 乙", "開頭\n\n- 甲\n- 丙", ['before' => '- 乙', 'after' => '- 丙', 'unchanged' => 2]],
    'one line removed' => ["- 甲\n- 乙", '- 甲', ['before' => '- 乙', 'after' => '', 'unchanged' => 1]],
    'everything replaced' => ['舊', '新', ['before' => '舊', 'after' => '新', 'unchanged' => 0]],
    'only the order changed' => ["- 甲\n- 乙", "- 乙\n- 甲", ['before' => "- 甲\n- 乙", 'after' => "- 乙\n- 甲", 'unchanged' => 0]],
]);
