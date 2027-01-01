@php
    $example = [
        'section' => '工作經驗',
        'title' => '電商公司 後端工程師',
        'kind' => 'updated',
        'fields' => [[
            'label' => '說明',
            'before' => '負責金流相關功能的開發和維護',
            'after' => '開發與維護信用卡、超商付款的串接，並處理交易查詢與異常對帳',
        ]],
    ];
@endphp

<x-layouts.public
    description="履歷與作品集網站。連接 Claude、ChatGPT、Cursor 等 AI 代理，用說的就能更新內容，每次變更都能還原。"
    image="/images/og.jpg"
>
    <x-slot:actions>
        @auth
            <flux:button size="sm" variant="primary" :href="route('resume.dashboard')">管理履歷</flux:button>
        @else
            <flux:button size="sm" variant="ghost" :href="route('login')">登入</flux:button>
        @endauth
    </x-slot:actions>

    <main class="mx-auto max-w-6xl px-5 sm:px-8">
        <section class="grid items-center gap-x-6 gap-y-4 pt-12 lg:grid-cols-[5fr_7fr] lg:pt-10">
            <div class="relative z-10">
                <h1 class="display-type text-5xl sm:text-6xl lg:text-7xl">履歷，<br>用說的就能改</h1>
                <p class="mt-6 max-w-[30em] text-lg text-pretty text-muted">把履歷與作品集交給你慣用的 AI 代理維護。說一句話，它就改好對應的段落，而且隨時可以還原。</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @guest
                        <flux:button variant="primary" :href="route('register')">建立我的履歷</flux:button>
                    @else
                        <flux:button variant="primary" :href="route('assistant')">開啟 AI 助理</flux:button>
                    @endguest
                    @if ($resumes->isNotEmpty())
                        <flux:button :href="route('resume.public', $resumes->first()->slug)">看一份實際的履歷</flux:button>
                    @endif
                </div>
            </div>
            <img
                src="/images/forme.webp"
                srcset="/images/forme-900.webp 900w, /images/forme.webp 1600w"
                sizes="(min-width: 1024px) 660px, 100vw"
                width="1600" height="1364" fetchpriority="high"
                alt="排成履歷版面的金屬活字，一條紅色鉛字正要換進版面"
                class="lg:-me-8"
            >
        </section>

        <section class="mt-16 grid gap-x-16 gap-y-10 border-t-2 border-ink pt-6 lg:mt-20 lg:grid-cols-2">
            <div>
                <h2 class="text-2xl font-bold sm:text-3xl">先看差異，再決定</h2>
                <p class="mt-4 max-w-[34em] text-muted">站內助理把修改寫在草稿裡，原文和新文並排，你按下套用才會更新。它只能使用履歷裡已有的內容，或你告訴它的事，缺資料時會問你。</p>
                <p class="mt-4 max-w-[34em] text-muted">貼上一則職缺，它會對照你的經歷，指出符合的、缺少的，以及該往前放的段落。</p>
            </div>
            <figure class="bg-surface p-5 sm:p-7">
                <p class="ms-auto w-fit bg-ink px-4 py-2 text-paper">把金流那段寫得具體一點</p>
                <x-career-change :change="$example" class="mt-6" />
            </figure>
        </section>

        <section class="mt-20 grid gap-x-16 gap-y-10 border-t-2 border-ink pt-6 lg:grid-cols-2">
            <div>
                <h2 class="text-2xl font-bold sm:text-3xl">接上你已經在用的代理</h2>
                <p class="mt-4 max-w-[34em] text-muted">LaravelCV 提供標準的 MCP 端點，以 OAuth 登入連結，支援 MCP 的代理都能使用。用的是你在那邊的帳號與額度，這裡不需要 API 金鑰。</p>
                <p class="mt-4 max-w-[34em] text-muted">連結時由你決定它只能讀取，還是也能修改，之後隨時可以收回。</p>
            </div>
            <ul class="grid content-start gap-x-8 sm:grid-cols-2">
                @foreach (['Claude', 'ChatGPT 與 Dots', 'Grok Bot', 'Cursor', 'Claude Code', 'Codex', 'Orca 裡的代理', '其他 MCP 用戶端'] as $agent)
                    <li class="border-b py-3 font-medium">{{ $agent }}</li>
                @endforeach
            </ul>
        </section>

        @if ($resumes->isNotEmpty())
            <section class="mt-20 border-t-2 border-ink pt-6">
                <h2 class="text-2xl font-bold sm:text-3xl">公開的履歷</h2>
                <ul class="mt-6 grid gap-x-16 lg:grid-cols-2">
                    @foreach ($resumes as $resume)
                        <li class="border-b">
                            <a href="{{ route('resume.public', $resume->slug) }}" class="group flex flex-wrap items-baseline justify-between gap-x-6 py-4">
                                <span class="text-lg font-bold group-hover:text-accent">{{ $resume->title ?: $resume->user->name }}</span>
                                <span class="text-sm text-muted">{{ $resume->headline }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
</x-layouts.public>
