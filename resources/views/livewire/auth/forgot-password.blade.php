<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth', ['title' => '忘記密碼'])] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', __('如果帳號存在，系統會寄出密碼重設連結。'));
    }
}; ?>

<div class="flex flex-col gap-8">
    <x-auth-header title="忘記密碼" description="輸入註冊的電子郵件，我們會寄出重設連結。" />
    <x-auth-session-status :status="session('status')" />
    <form wire:submit="sendPasswordResetLink" class="flex flex-col gap-5">
        <flux:input wire:model="email" type="email" label="電子郵件" required autofocus autocomplete="email" />
        <flux:button variant="primary" type="submit" class="w-full">寄出重設連結</flux:button>
    </form>
    <p class="border-t pt-5"><x-text-link :href="route('login')">回到登入</x-text-link></p>
</div>
