<?php

use App\Models\Project;
use App\Models\User;

test('unpublished projects stay off every public page', function () {
    $user = User::factory()->create(['slug' => 'owner']);
    $user->resume->update(['slug' => 'owner', 'is_public' => true]);
    Project::factory()->for($user)->create(['title' => '公開作品']);
    $hidden = Project::factory()->for($user)->unpublished()->create(['title' => '隱藏作品']);

    $this->get('/@owner')->assertOk()->assertSee('公開作品')->assertDontSee('隱藏作品');
    $this->get('/p/owner')->assertOk()->assertSee('公開作品')->assertDontSee('隱藏作品');
    $this->get('/p/owner?q='.urlencode('隱藏作品'))->assertOk()->assertSee('沒有符合條件的作品');
    $this->get("/p/owner/project/{$hidden->id}")->assertNotFound();
});

test('a project is only shown under its own user', function () {
    User::factory()->create(['slug' => 'first']);
    $project = Project::factory()->for(User::factory()->create(['slug' => 'second']))->create();

    $this->get("/p/first/project/{$project->id}")->assertNotFound();
    $this->get("/p/second/project/{$project->id}")->assertOk();
});

test('the portfolio does not link to a private resume', function () {
    $user = User::factory()->create(['slug' => 'owner']);
    $user->resume->update(['slug' => 'owner-resume', 'is_public' => false, 'headline' => '未公開的定位']);

    $this->get('/p/owner')->assertOk()->assertDontSee('/@owner-resume')->assertDontSee('未公開的定位');
});

test('structured data cannot break out of its script tag', function () {
    $user = User::factory()->create(['name' => '</script><script>alert(1)</script>']);
    $user->resume->update(['slug' => 'owner', 'is_public' => true]);

    $this->get('/@owner')->assertOk()->assertDontSee('<script>alert(1)', false);
});

test('exports contain special characters and published projects only', function () {
    $user = User::factory()->create(['slug' => 'owner', 'name' => 'A & B']);
    $user->resume->update(['slug' => 'owner', 'is_public' => true, 'summary' => "- R&D <經驗>\n- **重點**"]);
    Project::factory()->for($user)->create(['title' => 'Shown & Tell']);
    Project::factory()->for($user)->unpublished()->create(['title' => 'Secret']);

    $docx = tempnam(sys_get_temp_dir(), 'docx');
    file_put_contents($docx, $this->get('/@owner/docx')->assertOk()->streamedContent());
    $zip = new ZipArchive;
    $zip->open($docx);
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    unlink($docx);

    expect(simplexml_load_string($xml))->not->toBeFalse()
        ->and($xml)->toContain('Shown &amp; Tell')->toContain('R&amp;D')->not->toContain('Secret');
    // Without an embedded font, viewers that lack a Chinese font show blanks.
    expect($this->get('/@owner/pdf')->assertOk()->streamedContent())->toStartWith('%PDF')->toContain('/FontFile2');

    $user->resume->update(['is_public' => false]);
    $this->get('/@owner/pdf')->assertNotFound();
});

test('a missing page is explained in chinese with a way back', function () {
    $this->get('/@nobody-here')->assertNotFound()->assertSee('找不到這個頁面')->assertSee(route('home'));
});

test('a cake link is shown by name on the page and in the exports', function () {
    $user = User::factory()->create();
    $user->resume->update(['slug' => 'owner', 'is_public' => true, 'contact' => ['cake' => 'https://www.cake.me/owner']]);

    $this->get('/@owner')->assertOk()->assertSee('href="https://www.cake.me/owner"', false)->assertSee('Cake 履歷');
    expect($this->get('/@owner/pdf')->assertOk()->streamedContent())->toStartWith('%PDF');
});
