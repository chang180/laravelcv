@php
    $prompts = [
        '看過整份履歷，告訴我最該先改的三個地方',
        '把工作經驗改寫得更具體，只用現有的事實',
        '依照作品內容，整理技能分組',
        '請一題一題問我，幫我準備面試基本問答。',
        '我要貼一則職缺，請幫我對照並調整履歷：',
    ];
@endphp

<div x-data x-on:assistant-continue.window="$wire.step()"
    x-init="
        const handedOver = sessionStorage.getItem('assistant-message');
        if (handedOver) { $wire.message = handedOver; sessionStorage.removeItem('assistant-message'); }
    ">
    <div class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-2">
        <h1 class="text-3xl font-bold">AI 助理</h1>
        @if ($credential)
            <p class="text-sm text-muted">
                {{ $credential->model }}，<a href="{{ route('settings.ai') }}" wire:navigate class="text-link">設定</a>
                @if ($entries)<button type="button" wire:click="clear" wire:confirm="清除對話？尚未套用的變更也會捨棄。" class="text-link ms-4 cursor-pointer">清除對話</button>@endif
            </p>
        @endif
    </div>

    @if (! $credential)
        <div class="mt-8 max-w-2xl border-t-2 border-ink pt-5">
            <h2 class="text-xl font-bold">先選一種使用方式</h2>
            <p class="mt-2 text-muted">已經有 Claude 或 ChatGPT 訂閱的話，直接讓它連到這裡就好，不需要 API 金鑰。想在這個頁面裡對話，則要填入自己的 API 金鑰。</p>
            <div class="mt-5"><flux:button variant="primary" :href="route('settings.ai')" wire:navigate>前往設定</flux:button></div>
        </div>
    @else
        <div @class(['mt-8 grid items-start gap-x-12 gap-y-10', 'lg:grid-cols-2' => $changes])>
            <section aria-label="對話" @class(['max-w-3xl' => ! $changes])>
                @if (! $entries)
                    <p class="text-muted">說你想改什麼，或從這裡開始。助理的修改會先列給你看，按下套用才會儲存。</p>
                    <ul class="mt-5">
                        @foreach ($prompts as $prompt)
                            <li class="border-t last:border-b"><button type="button" x-on:click="$wire.message = @js($prompt); $nextTick(() => document.getElementById('assistant-message').focus())" class="w-full cursor-pointer py-3 text-start hover:text-accent">{{ $prompt }}</button></li>
                        @endforeach
                    </ul>
                @endif

                <div class="flex flex-col gap-5" aria-live="polite">
                    @foreach ($entries as $index => $entry)
                        <div wire:key="entry-{{ $index }}">
                            @if ($entry['role'] === 'user')
                                <p class="ms-auto w-fit max-w-[85%] bg-ink px-4 py-2.5 whitespace-pre-line text-paper [overflow-wrap:anywhere]">{{ $entry['text'] }}</p>
                            @elseif ($entry['role'] === 'assistant')
                                <div class="markdown">{{ App\Helpers\MarkdownHelper::toHtml($entry['text']) }}</div>
                            @elseif ($entry['role'] === 'error')
                                <p class="border-s-3 border-accent ps-3" role="alert">{{ $entry['text'] }}</p>
                                @if ($loop->last && ! $isRunning)
                                    <div class="mt-3"><flux:button size="sm" wire:click="retry">再試一次</flux:button></div>
                                @endif
                            @else
                                <p class="text-sm text-muted">{{ $entry['text'] }}@if ($entry['failed'] ?? false)：資料不完整，助理會修正@endif</p>
                            @endif
                        </div>
                    @endforeach

                    @if ($isRunning)
                        <div class="flex items-center gap-4">
                            <p class="text-muted" role="status"><span wire:loading wire:target="step">助理處理中…</span><span wire:loading.remove wire:target="step">尚未完成</span></p>
                            <flux:button size="sm" wire:click="stop" wire:loading.remove wire:target="step">停止</flux:button>
                            <flux:button size="sm" wire:click="step" wire:loading.remove wire:target="step">繼續</flux:button>
                        </div>
                    @endif
                </div>

                <form wire:submit="send" class="mt-8 flex flex-col gap-3">
                    <flux:textarea id="assistant-message" wire:model="message" rows="3" aria-label="給助理的訊息" placeholder="例如：把這份職缺需要的經驗移到前面" x-on:keydown.ctrl.enter="$wire.send()" x-on:keydown.meta.enter="$wire.send()" />
                    <flux:error name="message" />
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-muted max-sm:hidden">Ctrl + Enter 送出</p>
                        <flux:button type="submit" variant="primary" :disabled="$isRunning">送出</flux:button>
                    </div>
                </form>
            </section>

            @if ($changes)
                <section class="bg-surface p-5 sm:p-7 lg:sticky lg:top-6 lg:max-h-[calc(100vh-3rem)] lg:overflow-y-auto" aria-label="待確認的變更">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-xl font-bold">待確認的變更</h2>
                        <div class="flex gap-2">
                            <flux:button size="sm" variant="ghost" wire:click="discard" :disabled="$isRunning">捨棄</flux:button>
                            <flux:button size="sm" variant="primary" wire:click="apply" :disabled="$isRunning || $isOutdated">套用</flux:button>
                        </div>
                    </div>
                    @if ($isOutdated)
                        <p class="mt-3 border-s-3 border-accent ps-3" role="alert">你在助理動筆之後又改過內容，為避免覆蓋，這份草稿不能套用。請捨棄後再請助理修改一次。</p>
                    @endif
                    <div class="mt-5 flex flex-col gap-6">
                        @foreach ($changes as $index => $change)
                            <x-career-change :$change wire:key="change-{{ $index }}" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
</div>
