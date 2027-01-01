@php
    use App\Helpers\MarkdownHelper;

    $prompt = "請讀這份履歷，和我接下來貼上的職缺逐項比對，告訴我是不是我們要找的人：{$link->url()}";
@endphp

<x-layouts.public :title="$brief->name">
    <x-slot:head>
        <link rel="alternate" type="text/plain" href="{{ route('interview-link.text', $link->token) }}" title="純文字版" />
    </x-slot:head>

    <main class="print-page mx-auto max-w-5xl px-5 pt-10 sm:px-8 sm:pt-16">
        <section class="print-hide mb-12 border-t-2 border-ink pt-5" aria-labelledby="ai-title">
            <h2 id="ai-title" class="text-2xl font-bold sm:text-3xl">{{ $brief->name }} 適合你們的職缺嗎？</h2>
            <p class="mt-2 max-w-[62ch] text-muted">讓你的 AI 先看一遍。複製下面這段話貼進 ChatGPT、Claude 或其他 AI，再附上職缺內容，就會得到逐項比對。</p>
            <x-copy-line :text="$prompt" class="mt-4 max-w-3xl" />
            <div class="mt-3 flex flex-wrap gap-2">
                <flux:button size="sm" href="https://chatgpt.com/?q={{ rawurlencode($prompt) }}" target="_blank" rel="noopener noreferrer" icon:trailing="arrow-up-right">在 ChatGPT 開啟</flux:button>
                <flux:button size="sm" href="https://claude.ai/new?q={{ rawurlencode($prompt) }}" target="_blank" rel="noopener noreferrer" icon:trailing="arrow-up-right">在 Claude 開啟</flux:button>
                <flux:button size="sm" variant="ghost" :href="route('interview-link.text', $link->token)">純文字版</flux:button>
            </div>
            <details class="mt-5 max-w-3xl border-y">
                <summary class="cursor-pointer py-3 font-medium hover:text-accent">給協助徵才的 AI：怎麼使用這份資料</summary>
                <div class="pb-5">
                    <p>這是本人提供給徵才方的完整資料，用來評估是否適合某個職缺。履歷、本人對面試問題的回答和作品說明都在這一頁。</p>
                    <ul class="mt-3 flex list-[square] flex-col gap-1.5 ps-5 marker:text-accent">
                        @foreach ($brief->guide() as $rule)<li>{{ $rule }}</li>@endforeach
                    </ul>
                    @if ($brief->takesQuestions())
                        <div class="markdown mt-4 [overflow-wrap:anywhere] [&_h2]:text-base [&_h2]:font-bold">{{ MarkdownHelper::toHtml($brief->askingGuide()) }}</div>
                    @endif
                </div>
            </details>
        </section>

        @if ($brief->takesQuestions())
            <livewire:resume-questions :link-id="$link->id" />
        @endif

        <x-resume.sheet :data="$brief->data" :$user />

        @if ($brief->answers()->isNotEmpty())
            <section class="mt-16 border-t-2 border-ink pt-5" aria-labelledby="answers-title">
                <h2 id="answers-title" class="text-2xl font-bold">面試常問的問題，本人的回答</h2>
                <dl class="mt-4">
                    @foreach ($brief->answers() as $answer)
                        <div class="print-item grid gap-x-12 gap-y-2 border-t py-6 first:border-t-0 md:grid-cols-[16rem_minmax(0,1fr)]">
                            <dt class="text-lg leading-snug font-bold text-pretty">{{ $answer->topic->question() }}</dt>
                            <dd class="max-w-[62ch] whitespace-pre-line">{{ $answer->content }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($brief->projects())
            <section class="mt-16 border-t-2 border-ink pt-5" aria-labelledby="projects-title">
                <h2 id="projects-title" class="text-2xl font-bold">作品詳細說明</h2>
                <div class="mt-4">
                    @foreach ($brief->projects() as $project)
                        <article class="border-t py-8 first:border-t-0">
                            <h3 class="text-xl font-bold"><a class="text-link" href="{{ route('portfolio.project.detail', [$user->slug, $project['id']]) }}">{{ $project['title'] }}</a></h3>
                            @if ($project['summary'])<p class="mt-2 max-w-[62ch] text-lg text-pretty">{{ $project['summary'] }}</p>@endif
                            <p class="mt-2 text-sm text-muted">{{ implode('｜', array_filter([$project['role'] ? "負責：{$project['role']}" : '', implode('、', $project['technologies'])])) }}</p>
                            @if ($project['highlights'])
                                <ul class="mt-4 flex max-w-[65ch] list-[square] flex-col gap-1.5 ps-5 marker:text-accent">
                                    @foreach ($project['highlights'] as $highlight)<li>{{ $highlight }}</li>@endforeach
                                </ul>
                            @endif
                            @if ($project['description'])<div class="markdown mt-4 max-w-[65ch]">{{ MarkdownHelper::toHtml($project['description']) }}</div>@endif
                            @if ($project['url'] || $project['github_url'])
                                <p class="mt-4 flex flex-wrap gap-x-5 text-sm">
                                    @if ($project['url'])<a class="text-link" href="{{ $project['url'] }}" target="_blank" rel="noopener">開啟網站</a>@endif
                                    @if ($project['github_url'])<a class="text-link" href="{{ $project['github_url'] }}" target="_blank" rel="noopener">原始碼</a>@endif
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</x-layouts.public>
