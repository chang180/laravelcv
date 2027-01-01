<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->folder = sys_get_temp_dir().'/career-'.uniqid();
    File::makeDirectory($this->folder);
    File::put($this->folder.'/shot.png', UploadedFile::fake()->image('shot.png')->getContent());
    $this->write = function (array $data): string {
        File::put($this->folder.'/career.json', json_encode($data));

        return $this->folder.'/career.json';
    };
});

afterEach(fn () => File::deleteDirectory($this->folder));

test('importing the same file twice updates the project instead of adding another', function () {
    $user = User::factory()->create();
    $file = ($this->write)(['projects' => [['title' => '示範作品', 'summary' => '摘要', 'image' => 'shot.png']]]);

    $this->artisan('career:import', ['user' => $user->id, 'file' => $file])->assertSuccessful();
    $this->artisan('career:import', ['user' => $user->id, 'file' => $file])->assertSuccessful();

    $project = $user->projects()->sole();
    expect($project->summary)->toBe('摘要');
    Storage::disk('public')->assertExists($project->thumbnail);
});

test('a dry run and an invalid file change nothing', function () {
    $user = User::factory()->create();

    $this->artisan('career:import', ['user' => $user->id, 'file' => ($this->write)(['projects' => [['title' => '示範作品']]]), '--dry-run' => true])->assertSuccessful();
    $this->artisan('career:import', ['user' => $user->id, 'file' => ($this->write)(['projects' => [['title' => '示範作品', 'url' => 'javascript:alert(1)']]])])->assertFailed();

    expect($user->projects()->count())->toBe(0);
});
