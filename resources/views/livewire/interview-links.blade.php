<section aria-labelledby="interview-links-title">
    <h2 id="interview-links-title" class="text-2xl font-bold">傳給對方的連結</h2>
    <p class="mt-2 max-w-[62ch] text-muted">人資把連結貼進 ChatGPT，再附上職缺，就能知道你是不是他們要找的人。對方不用登入，也可以自己在頁面上提問。</p>

    @if ($missingTopics)
        <p class="mt-5 max-w-2xl bg-surface p-4">還有 {{ $missingTopics }} 題必答沒準備，寫好之後就能建立連結。<a href="{{ route('notes') }}" wire:navigate class="text-link">現在準備</a></p>
    @else
        <form wire:submit="create" class="mt-6 flex max-w-2xl flex-col gap-6 bg-surface p-5 sm:p-7">
            <div class="grid items-start gap-6 sm:grid-cols-[minmax(0,1fr)_10rem]">
                <flux:input wire:model="label" label="給誰（選填，只有你看得到）" placeholder="例如：公司名稱或聯絡人" autocomplete="off" />
                <flux:select wire:model="days" label="有效期限">
                    @foreach (App\Livewire\InterviewLinks::DAYS as $option)
                        <flux:select.option :value="$option">{{ $option }} 天</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:checkbox wire:model="showsAnswers" label="附上面試基本問答" description="對方和對方的 AI 會直接看到你寫的原文，包含換工作的原因和期望待遇。「其他記憶」的原文不會附上。" />
            <div><flux:button type="submit" variant="primary">建立連結</flux:button></div>
        </form>
    @endif

    @if ($links->isNotEmpty())
        <ul class="mt-8">
            @foreach ($links as $link)
                <li wire:key="link-{{ $link->id }}" class="border-t py-5 last:border-b">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                        <h3 class="text-lg font-bold">{{ $link->name() }}</h3>
                        <p @class(['text-sm tabular-nums', 'text-muted' => ! $link->isExpired(), 'font-medium text-accent' => $link->isExpired()])>{{ $link->expires_at->timezone('Asia/Taipei')->format('Y.m.d H:i') }} {{ $link->isExpired() ? '已過期' : '到期' }}</p>
                    </div>
                    <p class="mt-1 text-sm text-muted">
                        @if ($link->last_opened_at)
                            {{ implode('，', array_filter([$link->opens ? "有人打開 {$link->opens} 次" : '', $link->ai_opens ? "AI 讀取 {$link->ai_opens} 次（最近是 {$link->last_ai_reader}）" : '', $link->interviews_count ? "提問記錄 {$link->interviews_count} 筆" : ''])) }}，最近一次是{{ $link->last_opened_at->locale('zh_TW')->diffForHumans() }}
                        @else
                            還沒有人打開
                        @endif
                        {{ $link->shows_answers ? '' : '。沒有附上面試問答' }}
                    </p>
                    @unless ($link->isExpired())
                        <x-copy-line :text="$link->url()" class="mt-3 max-w-2xl" />
                    @endunless
                    <div class="mt-3 flex flex-wrap gap-2">
                        @unless ($link->isExpired())
                            <div x-data="copyable(@js(auth()->user()->name." 的履歷。想快速知道合不合適，可以把下面這段貼進 ChatGPT 或其他 AI，再附上職缺內容；直接點開連結也能看。\n\n{$link->prompt()}\n\n連結在 ".$link->expires_at->timezone('Asia/Taipei')->format('n 月 j 日').'前有效。'))">
                                <flux:button size="sm" x-on:click="copy"><span x-text="copied ? '已複製' : '複製給人資的訊息'">複製給人資的訊息</span></flux:button>
                            </div>
                            <flux:button size="sm" variant="ghost" :href="$link->url()" target="_blank">看對方看到的頁面</flux:button>
                        @endunless
                        <flux:button size="sm" variant="ghost" wire:click="confirmRevoke({{ $link->id }})">{{ $link->isExpired() ? '刪除' : '撤銷' }}</flux:button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <flux:modal name="revoke-link" class="max-w-md">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">撤銷這個連結？</flux:heading>
                <flux:text class="mt-2">對方馬上就打不開了，無法復原。已經留下的訪談記錄會保留。</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">取消</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="revoke">撤銷</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
