<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('components.layouts.app', ['title' => '個人資料'])] class extends Component {
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $tempAvatar;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],
            'tempAvatar' => $this->tempAvatar ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:1024'] : ['nullable'],
        ]);

        // 處理頭像上傳
        if ($this->tempAvatar) {
            // 刪除舊頭像
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            // 儲存新頭像
            $avatarPath = $this->tempAvatar->store('avatars', 'public');
            $user->avatar = $avatarPath;
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
        $this->reset('tempAvatar');
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('resume.dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * 刪除用戶頭像
     */
    public function deleteAvatar(): void
    {
        $user = Auth::user();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
            $user->save();

            $this->dispatch('profile-updated', name: $user->name);
        }
    }
}; ?>

<x-settings.layout heading="個人資料" subheading="姓名與照片會顯示在公開履歷上，登入信箱不會。">
    <div class="flex flex-col gap-12">
        <form wire:submit="updateProfileInformation" class="flex flex-col gap-6">
            <flux:field>
                <flux:label>照片</flux:label>
                <div class="flex flex-wrap items-center gap-5">
                    @if ($tempAvatar?->isPreviewable())
                        <img class="size-24 object-cover" src="{{ $tempAvatar->temporaryUrl() }}" alt="新的照片">
                    @elseif (auth()->user()->avatarUrl())
                        <img class="size-24 object-cover" src="{{ auth()->user()->avatarUrl() }}" alt="目前的照片" referrerpolicy="no-referrer">
                    @endif
                    <div class="flex flex-col items-start gap-2">
                        <input type="file" wire:model="tempAvatar" accept="image/jpeg,image/png,image/webp" aria-label="選擇照片" class="text-sm file:me-3 file:cursor-pointer file:border file:bg-surface file:px-3 file:py-1.5 file:font-medium">
                        <flux:description>JPG、PNG 或 WebP，1 MB 以內。</flux:description>
                        @if (auth()->user()->avatar)
                            <flux:button size="sm" variant="ghost" wire:click="deleteAvatar">移除照片</flux:button>
                        @endif
                    </div>
                </div>
                <flux:error name="tempAvatar" />
            </flux:field>
            <flux:input wire:model="name" label="姓名" required autocomplete="name" />
            <flux:input wire:model="email" type="email" label="登入信箱" required autocomplete="email" />
            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">儲存</flux:button>
                <x-action-message on="profile-updated">已儲存</x-action-message>
            </div>
        </form>

        <section class="border-t pt-5">
            <h3 class="text-lg font-bold">Google 帳號</h3>
            <x-auth-session-status :status="session('google_oauth_status') ?? session('google_oauth_error')" class="mt-3" />
            @if (auth()->user()->google_id)
                <p class="mt-1 text-muted">已綁定，可以用 Google 登入。</p>
                <form method="POST" action="{{ route('settings.google.destroy') }}" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <flux:button type="submit">解除綁定</flux:button>
                </form>
            @elseif (App\Support\GoogleSignIn::isEnabled())
                <p class="mt-1 text-muted">綁定後可以用 Google 登入。</p>
                <div class="mt-4"><flux:button :href="route('auth.google.redirect')">綁定 Google 帳號</flux:button></div>
            @else
                <p class="mt-1 text-muted">本機開發預設未啟用 Google OAuth。</p>
            @endif
        </section>

        <livewire:settings.delete-user-form />
    </div>
</x-settings.layout>
