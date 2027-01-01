<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get('/resume');
    $response->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get('/resume');
    $response->assertStatus(200);
});

test('a chinese name still gets a readable public address', function () {
    $user = User::factory()->create(['name' => '王小明', 'slug' => null]);

    expect($user->slug)->toMatch('/^cv-[a-z0-9]{5}$/')->and($user->resume->slug)->toMatch('/^cv-[a-z0-9]{6}$/');
});

test('a user can change the public address but not take one in use', function () {
    User::factory()->create(['slug' => 'taken-name']);
    $user = User::factory()->create();

    $page = Volt::actingAs($user)->test('resume.dashboard')
        ->set('address', 'taken-name')->call('saveAddress')->assertHasErrors('address')
        ->set('address', '中文 網址')->call('saveAddress')->assertHasErrors('address')
        ->set('address', 'Wang-Xiaoming')->call('saveAddress')->assertHasNoErrors();

    expect($user->fresh()->slug)->toBe('wang-xiaoming')->and($user->resume->fresh()->slug)->toBe('wang-xiaoming');
});
