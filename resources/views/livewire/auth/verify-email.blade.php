<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth', ['title' => '驗證電子郵件'])] class extends Component {
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('resume.dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="flex flex-col gap-8">
    <x-auth-header title="驗證電子郵件" description="我們寄了一封驗證信給你，點開信中的連結就完成了。" />
    @if (session('status') === 'verification-link-sent')
        <x-auth-session-status status="新的驗證信已寄出。" />
    @endif
    <div class="flex gap-3">
        <flux:button variant="primary" wire:click="sendVerification">重新寄送驗證信</flux:button>
        <flux:button variant="ghost" wire:click="logout">登出</flux:button>
    </div>
</div>
