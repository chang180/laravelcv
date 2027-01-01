<x-layouts.auth :title="$isConnected ? '已經連結' : '連結沒有完成'">
    <div class="flex flex-col gap-6">
        @if ($isConnected)
            <x-auth-header title="已經連結好了" description="剛才已經允許過，不用再按一次。回到你的 AI 代理就能使用。" />
        @else
            <x-auth-header title="這次連結沒有完成" description="授權頁已經用過或過期了。請回到你的 AI 代理，重新連結一次。" />
        @endif
        <flux:button :href="route('settings.ai')" variant="primary" class="w-full">查看已連結的代理</flux:button>
    </div>
</x-layouts.auth>
