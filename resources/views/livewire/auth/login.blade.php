<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth', ['title' => '登入'])] class extends Component {
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        $this->redirectIntended(default: route('resume.dashboard', absolute: false));
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}; ?>

<div class="flex flex-col gap-8">
    <x-auth-header title="登入" />
    <x-auth-session-status :status="session('status')" />

    <form wire:submit="login" class="flex flex-col gap-5">
        <flux:input wire:model="email" type="email" label="電子郵件" required autofocus autocomplete="email" />
        <flux:input wire:model="password" type="password" label="密碼" required autocomplete="current-password" viewable />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:checkbox wire:model="remember" label="保持登入" />
            <x-text-link :href="route('password.request')" class="text-sm">忘記密碼</x-text-link>
        </div>
        <flux:button variant="primary" type="submit" class="w-full">登入</flux:button>
    </form>

    <x-google-sign-in unavailable="本機開發預設未啟用 Google 登入，請使用電子郵件登入。" />

    <p class="border-t pt-5 text-muted">還沒有帳號？<x-text-link :href="route('register')" class="text-ink">建立帳號</x-text-link></p>
</div>
