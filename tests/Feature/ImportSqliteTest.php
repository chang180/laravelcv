<?php

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->file = tempnam(sys_get_temp_dir(), 'cv');
    config(['database.connections.old' => ['driver' => 'sqlite', 'database' => $this->file, 'prefix' => '', 'foreign_key_constraints' => true]]);
    Artisan::call('migrate', ['--database' => 'old', '--force' => true]);
});

afterEach(function () {
    DB::purge('old');
    DB::purge('import');
    @unlink($this->file);
});

test('the sqlite data arrives with the same ids and content', function () {
    DB::connection('old')->table('users')->insert(['id' => 7, 'name' => '王小明', 'email' => 'wang@example.test', 'password' => 'hash', 'slug' => 'wang']);
    DB::connection('old')->table('projects')->insert(['id' => 9, 'user_id' => 7, 'title' => '示範作品', 'technologies' => '["PHP","中文"]']);

    $this->artisan('db:import-sqlite', ['file' => $this->file])->assertSuccessful();

    expect(User::sole()->only(['id', 'name', 'slug']))->toBe(['id' => 7, 'name' => '王小明', 'slug' => 'wang'])
        ->and(Project::sole()->technologies)->toBe(['PHP', '中文']);
});

test('a database that already has data is left alone', function () {
    $user = User::factory()->create();
    DB::connection('old')->table('users')->insert(['id' => 99, 'name' => '舊資料', 'email' => 'old@example.test', 'password' => 'hash']);

    $this->artisan('db:import-sqlite', ['file' => $this->file])->assertFailed();

    expect(User::pluck('id')->all())->toBe([$user->id]);
});

test('databases at different migrations are refused', function () {
    DB::connection('old')->table('migrations')->orderByDesc('id')->limit(1)->delete();

    $this->artisan('db:import-sqlite', ['file' => $this->file])->assertFailed();
});
