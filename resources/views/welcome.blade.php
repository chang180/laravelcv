@php
    $sheet = [
        'pay' => ['工作經驗', '電商公司，後端工程師', '串接信用卡與超商付款，處理交易查詢與異常對帳'],
        'shop' => ['工作經驗', '軟體公司，網站工程師', '維護會員與訂單系統，協助改版'],
        'ledger' => ['作品', '自動對帳工具', '兩人合作，負責後端。每天比對金流與訂單，列出對不上的交易'],
        'skills' => ['技能', 'PHP、Laravel、MySQL', ''],
    ];
    $questions = [
        ['ask' => '處理過金流異常嗎？', 'answer' => '處理過。在電商公司負責交易查詢與異常對帳，也做過自動對帳工具，每天找出金流與訂單對不上的交易。', 'sources' => ['pay', 'ledger']],
        ['ask' => '帶過團隊嗎？', 'answer' => '履歷沒有提到帶領團隊。最接近的是自動對帳工具，由兩人合作完成，這位工程師負責後端。', 'sources' => ['ledger']],
        ['ask' => '期望薪資是多少？', 'answer' => '履歷沒有寫到，這題請直接和本人談。', 'sources' => []],
    ];
    $change = [
        'section' => '工作經驗',
        'title' => '電商公司 後端工程師',
        'kind' => 'updated',
        'fields' => [[
            'label' => '說明',
            'before' => '負責金流相關功能的開發和維護',
            'after' => '串接信用卡與超商付款，處理交易查詢與異常對帳',
        ]],
    ];
@endphp

<x-layouts.public
    description="會回答問題的履歷。面試時讓對方直接提問，AI 依你的履歷與作品回答並附上出處；平常用 Claude、ChatGPT 等代理，說一句話就能更新。"
    image="/images/og.jpg"
>
    <x-slot:actions>
        @auth
            <flux:button size="sm" variant="primary" :href="route('resume.dashboard')">管理履歷</flux:button>
        @else
            <flux:button size="sm" variant="ghost" :href="route('login')">登入</flux:button>
        @endauth
    </x-slot:actions>

    <main>
        <section class="bg-stage text-white">
            <div class="mx-auto max-w-6xl px-5 pt-12 sm:px-8 sm:pt-16">
                <h1 class="display-type text-[clamp(3.25rem,11.6vw,8.5rem)] leading-[1.02]">會回答問題<br class="sm:hidden">的履歷</h1>
                <div class="mt-8 grid gap-x-10 gap-y-4 lg:grid-cols-[21rem_minmax(0,1fr)]">
                    <div class="relative z-10 lg:pt-6">
                        <p class="text-lg text-pretty">面試時打開它，讓對方直接問。AI 依你的履歷與作品回答，每個答案都附上出處，沒寫的就說沒寫。</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            @guest
                                <a href="{{ route('register') }}" class="stage-button bg-white text-[#15171a] hover:bg-white/85">建立我的履歷</a>
                            @else
                                <a href="{{ route('resume.dashboard') }}" class="stage-button bg-white text-[#15171a] hover:bg-white/85">管理我的履歷</a>
                            @endguest
                            @if ($resumes->isNotEmpty())
                                <a href="{{ route('resume.public', $resumes->sortBy('id')->first()->slug) }}" class="stage-button border border-white/70 hover:bg-white/10">看一份實際的履歷</a>
                            @endif
                        </div>
                    </div>
                    <img
                        src="/images/answer.webp"
                        srcset="/images/answer-900.webp 900w, /images/answer.webp 1800w"
                        sizes="(min-width: 1024px) 800px, 100vw"
                        width="1800" height="1404" fetchpriority="high"
                        alt="排成履歷版面的金屬活字，旁邊立著一顆問號，寫著「答案在這一行」的鉛條從版面中升起"
                        class="-mb-10 w-full max-w-none sm:-mb-16 lg:-mt-10 lg:-mb-24 lg:w-[calc(100%+6rem)]"
                    >
                </div>
            </div>
        </section>

        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <section class="pt-24 sm:pt-32 lg:pt-44" x-data="{ current: 0, sources: @js(array_column($questions, 'sources')) }">
                <h2 class="display-type text-4xl sm:text-5xl">換你當面試官</h2>
                <div class="mt-8 grid items-start gap-x-16 gap-y-10 lg:grid-cols-2">
                    <div>
                        <ul>
                            @foreach ($questions as $index => $question)
                                <li class="border-t last:border-b">
                                    <h3>
                                        <button
                                            type="button"
                                            x-on:click="current = {{ $index }}"
                                            x-bind:aria-expanded="current === {{ $index }}"
                                            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                            aria-controls="answer-{{ $index }}"
                                            class="w-full cursor-pointer py-4 text-start text-xl font-bold text-muted hover:text-ink aria-expanded:text-ink"
                                        >{{ $question['ask'] }}</button>
                                    </h3>
                                    <div id="answer-{{ $index }}" x-show="current === {{ $index }}" @if ($index > 0) x-cloak @endif class="pb-6">
                                        <p class="max-w-[34em]">{{ $question['answer'] }}</p>
                                        <p class="mt-3 text-sm text-muted">
                                            @if ($question['sources'])
                                                出處：{{ collect($question['sources'])->map(fn ($key) => $sheet[$key][1])->implode('、') }}
                                            @else
                                                沒有對應的履歷內容
                                            @endif
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-5 max-w-[36em] text-muted">這是示範內容。實際使用時，提問區只在你登入後出現在自己的公開履歷上，由你決定什麼時候給人問，其他訪客看到的是一般的履歷。</p>
                    </div>
                    <div class="bg-surface p-5 sm:p-7" aria-hidden="true">
                        @foreach ($sheet as $key => [$section, $title, $text])
                            <div
                                class="resume-line {{ in_array($key, $questions[0]['sources'], true) ? 'is-cited' : '' }}"
                                x-bind:class="{ 'is-cited': sources[current].includes('{{ $key }}') }"
                            >
                                <p class="text-sm opacity-75">{{ $section }}</p>
                                <p class="text-lg font-bold">{{ $title }}</p>
                                @if ($text)<p>{{ $text }}</p>@endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="mt-24 sm:mt-32">
                <h2 class="display-type text-4xl sm:text-5xl">履歷沒寫的，先告訴它</h2>
                <p class="mt-5 max-w-[38em] text-lg text-muted">專案的來龍去脈、轉職的原因、在意的條件，都可以存成 AI 記憶。內容只有你在後台看得到，每一則也由你決定面試時能不能用。</p>
                <div class="mt-8 grid gap-5 md:grid-cols-2">
                    <div class="border-2 border-accent p-5 sm:p-7">
                        <p class="text-lg text-pretty">對帳工具是我主動提的，因為客服每天要花兩小時人工核對。</p>
                        <p class="mt-5 font-bold text-accent">可以用來回答</p>
                        <p class="text-muted">面試官問起時，AI 能說明這段背景，並註明是本人補充。</p>
                    </div>
                    <div class="border-2 border-dashed p-5 sm:p-7">
                        <p class="text-lg text-pretty">希望每週至少兩天遠端，低於這個條件就不考慮。</p>
                        <p class="mt-5 font-bold">只留給自己</p>
                        <p class="text-muted">站內助理幫你準備面試時會參考，不會送給回答面試官的 AI。</p>
                    </div>
                </div>
            </section>

            <section class="mt-24 grid items-start gap-x-16 gap-y-10 sm:mt-32 lg:grid-cols-2">
                <div>
                    <h2 class="display-type text-4xl sm:text-5xl">它也會反問對方</h2>
                    <p class="mt-5 max-w-[34em] text-lg text-muted">開放提問之前，AI 先請對方說明職務、工作內容和必要條件，說得不夠就繼續問。要不要設這道門檻，由你決定。</p>
                    <p class="mt-4 max-w-[34em] text-lg text-muted">結束後你會收到一份訪談記錄：對方在找什麼、問了哪些問題，以及逐項比對的媒合程度。這份分析不會給對方看到。</p>
                </div>
                <figure class="bg-surface p-5 sm:p-7">
                    <figcaption class="flex flex-wrap items-baseline justify-between gap-x-6">
                        <span class="text-lg font-bold">支付平台，後端工程師</span>
                        <span class="text-4xl font-bold tabular-nums">63%</span>
                    </figcaption>
                    <ul class="mt-4">
                        @foreach ([['信用卡與超商金流串接', '符合'], ['交易異常處理', '符合'], ['高流量系統調校', '部分符合'], ['帶領三人以上團隊', '履歷沒有提到']] as [$requirement, $status])
                            <li class="flex items-baseline justify-between gap-6 border-t py-3">
                                <span>{{ $requirement }}</span>
                                <span @class(['shrink-0 text-sm', 'font-bold' => $status === '符合', 'text-muted' => $status === '部分符合', 'font-bold text-accent' => $status === '履歷沒有提到'])>{{ $status }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="text-sm text-muted">示範內容</p>
                </figure>
            </section>

            <section class="mt-24 grid gap-x-16 gap-y-10 sm:mt-32 lg:grid-cols-2">
                <div>
                    <h2 class="display-type text-4xl sm:text-5xl">用說的就能改</h2>
                    <p class="mt-5 max-w-[34em] text-lg text-muted">貼上職缺或說一句話，助理就把修改寫成草稿。原文和新文並排，你按下套用才會更新，之後也能還原。</p>
                    <h3 class="mt-10 text-xl font-bold">也能接上你慣用的代理</h3>
                    <p class="mt-2 max-w-[36em] text-muted">支援 MCP 的代理都可以登入連結，例如 Claude、ChatGPT、Grok Bot、Cursor、Codex，以及 Orca 裡的代理。能不能修改由你決定，隨時可以收回。</p>
                </div>
                <figure class="self-start bg-surface p-5 sm:p-7">
                    <p class="ms-auto w-fit bg-ink px-4 py-2 text-paper">把金流那段寫得具體一點</p>
                    <x-career-change :$change class="mt-6" />
                </figure>
            </section>

            @if ($resumes->isNotEmpty())
                <section class="mt-24 sm:mt-32">
                    <h2 class="display-type text-4xl sm:text-5xl">正在使用的履歷</h2>
                    <ul class="mt-8">
                        @foreach ($resumes as $resume)
                            <li class="border-t last:border-b">
                                <a href="{{ route('resume.public', $resume->slug) }}" class="group grid items-baseline gap-x-8 gap-y-1 py-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                                    <span class="text-2xl font-bold group-hover:text-accent">{{ $resume->title ?: $resume->user->name }}</span>
                                    <span class="text-muted">{{ $resume->headline }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </main>
</x-layouts.public>
