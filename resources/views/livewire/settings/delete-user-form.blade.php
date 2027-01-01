<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="border-t pt-5">
    <h3 class="text-lg font-bold">刪除帳號</h3>
    <p class="mt-1 text-muted">履歷、作品集和所有版本都會永久刪除。</p>
    <div class="mt-4">
        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button variant="danger">刪除帳號</flux:button>
        </flux:modal.trigger>
    </div>

    <flux:modal name="confirm-user-deletion" class="max-w-lg">
        <form wire:submit="deleteUser" class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">確定要刪除帳號？</flux:heading>
                <flux:text class="mt-2">刪除後無法復原。請輸入密碼確認。</flux:text>
            </div>
            <input type="text" name="username" value="{{ auth()->user()->email }}" autocomplete="username" tabindex="-1" aria-hidden="true" class="sr-only" readonly>
            <flux:input wire:model="password" type="password" label="密碼" autocomplete="current-password" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">取消</flux:button></flux:modal.close>
                <flux:button variant="danger" type="submit">永久刪除</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
