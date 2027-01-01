<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

test('edit page preview renders stored summary markdown as html', function () {
    $user = User::factory()->create();

    $user->resume->update([
        'summary' => "# 測試標題\n\n**粗體文字**",
    ]);

    Volt::actingAs($user)
        ->test('resume.edit')
        ->assertSee('測試標題')
        ->assertSee('粗體文字')
        ->assertSee('<h1>測試標題</h1>', false)
        ->assertSee('<strong>粗體文字</strong>', false);
});

test('edit page preview updates when summary state changes', function () {
    $user = User::factory()->create();

    Volt::actingAs($user)
        ->test('resume.edit')
        ->set('summary', "## 新標題\n\n*斜體*")
        ->assertSee('新標題')
        ->assertSee('斜體')
        ->assertSee('<h2>新標題</h2>', false);
});

test('raw html in a summary is not rendered', function () {
    $user = User::factory()->create();

    Volt::actingAs($user)
        ->test('resume.edit')
        ->set('summary', '安全內容 <img src=x onerror=alert(1)> [連結](javascript:alert(1))')
        ->assertSee('安全內容')
        ->assertDontSee('<img src=x', false)
        ->assertDontSee('href="javascript:', false);
});

test('public resume preview preserves single line breaks in summary', function () {
    $user = User::factory()->create([
        'slug' => 'summary-break-test',
    ]);

    $user->resume->update([
        'slug' => 'summary-break-test',
        'is_public' => true,
        'summary' => "✔ 具備 5 年以上 PHP 後端開發經驗\n✔ 參與金流系統開發\n✔ 熟悉 Git 版本控制",
    ]);

    $this->get('/@summary-break-test')
        ->assertOk()
        ->assertSee('具備 5 年以上 PHP 後端開發經驗')
        ->assertSee('參與金流系統開發')
        ->assertSee('熟悉 Git 版本控制')
        ->assertSee('<br', false);
});
