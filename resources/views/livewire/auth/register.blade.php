<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth', ['title' => '建立帳號'])] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['password_set_at'] = now();

        event(new Registered(($user = User::create($validated))));

        Auth::login($user);

        $this->redirectIntended(default: route('resume.dashboard', absolute: false));
    }
}; ?>

<div class="flex flex-col gap-8">
    <x-auth-header title="建立帳號" />

    <form wire:submit="register" class="flex flex-col gap-5">
        <flux:input wire:model="name" label="姓名" required autofocus autocomplete="name" />
        <flux:input wire:model="email" type="email" label="電子郵件" required autocomplete="email" />
        <flux:input wire:model="password" type="password" label="密碼" required autocomplete="new-password" viewable />
        <flux:input wire:model="password_confirmation" type="password" label="再輸入一次密碼" required autocomplete="new-password" viewable />
        <flux:button variant="primary" type="submit" class="w-full">建立帳號</flux:button>
    </form>

    <x-google-sign-in unavailable="本機開發預設未啟用 Google 註冊，請先使用電子郵件建立帳戶。" />

    <p class="border-t pt-5 text-muted">已經有帳號？<x-text-link :href="route('login')" class="text-ink">登入</x-text-link></p>
</div>
