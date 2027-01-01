<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth', ['title' => '確認密碼'])] class extends Component {
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('resume.dashboard', absolute: false));
    }
}; ?>

<div class="flex flex-col gap-8">
    <x-auth-header title="確認密碼" description="繼續之前，請先輸入密碼。" />
    <form wire:submit="confirmPassword" class="flex flex-col gap-5">
        <flux:input wire:model="password" type="password" label="密碼" required autofocus autocomplete="current-password" viewable />
        <flux:button variant="primary" type="submit" class="w-full">確認</flux:button>
    </form>
</div>
