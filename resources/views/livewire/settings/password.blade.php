<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app', ['title' => '密碼'])] class extends Component {
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
            'password_set_at' => now(),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<x-settings.layout heading="密碼" subheading="設定密碼後，沒有 Google 帳號也能登入。">
    <form wire:submit="updatePassword" class="flex max-w-md flex-col gap-5">
        <input type="text" name="username" value="{{ auth()->user()->email }}" autocomplete="username" tabindex="-1" aria-hidden="true" class="sr-only" readonly>
        <flux:input wire:model="current_password" type="password" label="目前的密碼" required autocomplete="current-password" viewable />
        <flux:input wire:model="password" type="password" label="新密碼" required autocomplete="new-password" viewable />
        <flux:input wire:model="password_confirmation" type="password" label="再輸入一次新密碼" required autocomplete="new-password" viewable />
        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit">更新密碼</flux:button>
            <x-action-message on="password-updated">已更新</x-action-message>
        </div>
    </form>
</x-settings.layout>
