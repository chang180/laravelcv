<?php

use App\Livewire\Resume\Portfolio\ProjectForm;
use App\Livewire\Resume\Portfolio\ProjectList;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('a new project is saved with its image and can replace it', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    Livewire::actingAs($user)->test(ProjectForm::class)
        ->call('open')
        ->set('title', '新作品')
        ->set('highlights', "第一點\n\n第二點")
        ->set('technologies', 'PHP、Vue')
        ->set('thumbnail', UploadedFile::fake()->image('a.png'))
        ->call('saveProject')
        ->assertHasNoErrors();

    $project = $user->projects()->sole();
    $first = $project->thumbnail;
    expect($project->highlights)->toBe(['第一點', '第二點'])->and($project->technologies)->toBe(['PHP', 'Vue']);
    Storage::disk('public')->assertExists($first);

    Livewire::actingAs($user)->test(ProjectForm::class)
        ->call('open', $project->id)
        ->assertSet('title', '新作品')
        ->set('thumbnail', UploadedFile::fake()->image('b.png'))
        ->call('saveProject')
        ->assertHasNoErrors();

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($project->fresh()->thumbnail);
});

test('hiding, moving and deleting work on the users own projects', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    [$first, $second] = Project::factory()->for($user)->count(2)->sequence(['order' => 1], ['order' => 2])->create(['is_featured' => false])->all();

    $list = Livewire::actingAs($user)->test(ProjectList::class)
        ->call('togglePublished', $first->id)
        ->call('move', $second->id, -1);
    expect($first->fresh()->is_published)->toBeFalse()
        ->and($user->projects()->inDisplayOrder()->pluck('id')->all())->toBe([$second->id, $first->id]);

    $list->call('confirmDelete', $first->id)->call('deleteProject');
    expect(Project::find($first->id))->toBeNull();
});

test('projects of other users cannot be opened or changed', function (string $component, string $method) {
    $project = Project::factory()->for(User::factory())->create();

    Livewire::actingAs(User::factory()->create())->test($component)->call($method, $project->id)->assertNotFound();
})->with([
    [ProjectForm::class, 'open'],
    [ProjectList::class, 'togglePublished'],
    [ProjectList::class, 'confirmDelete'],
]);
