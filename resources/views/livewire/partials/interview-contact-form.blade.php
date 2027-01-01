<form wire:submit="finish" class="mt-6 flex max-w-md flex-col gap-5">
    <flux:input wire:model="contactEmail" type="email" label="電子郵件" autocomplete="off" :required="! $canGoBack" />
    <flux:input wire:model="contactName" label="姓名（選填）" autocomplete="off" />
    <div class="flex flex-wrap gap-2">
        <flux:button type="submit" variant="primary">{{ $canGoBack ? '結束訪談' : '留下聯絡方式' }}</flux:button>
        <flux:button variant="ghost" wire:click="finishWithoutContact">不留，直接結束</flux:button>
        @if ($canGoBack)<flux:button variant="ghost" wire:click="resume">回到提問</flux:button>@endif
    </div>
</form>
