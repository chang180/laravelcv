<x-layouts.public
    :title="$project->title"
    :description="$project->summary ?: Str::limit(App\Helpers\MarkdownHelper::toText($project->description), 120)"
    :image="$project->getThumbnailUrl()"
    og-type="article"
>
    <x-slot:nav><x-public-nav :$user :$resume current="portfolio" /></x-slot:nav>

    <main class="mx-auto max-w-6xl px-5 pt-10 sm:px-8 sm:pt-16">
        <h1 class="display-type max-w-[16em] text-4xl sm:text-6xl">{{ $project->title }}</h1>
        @if ($project->summary)
            <p class="mt-5 max-w-[38em] text-xl text-pretty">{{ $project->summary }}</p>
        @endif

        <div class="mt-7 flex flex-wrap gap-3">
            @if ($project->url)
                <flux:button variant="primary" :href="$project->url" target="_blank" rel="noopener" icon:trailing="arrow-up-right">開啟網站</flux:button>
            @endif
            @if ($project->github_url)
                <flux:button :href="$project->github_url" target="_blank" rel="noopener" icon:trailing="arrow-up-right">原始碼</flux:button>
            @endif
        </div>

        @if ($project->thumbnail)
            <img src="{{ $project->getThumbnailUrl() }}" alt="{{ $project->title }} 的畫面" width="1440" height="900" class="mt-10 w-full border">
        @endif

        <div class="mt-10 grid gap-x-16 gap-y-10 border-t-2 border-ink pt-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <dl class="flex flex-col gap-5 text-sm max-lg:grid max-sm:grid-cols-1 max-lg:grid-cols-2">
                @if ($project->role)
                    <div><dt class="text-muted">負責</dt><dd class="font-medium">{{ $project->role }}</dd></div>
                @endif
                @if ($project->category)
                    <div><dt class="text-muted">類別</dt><dd class="font-medium">{{ $project->category }}</dd></div>
                @endif
                @if ($project->completion_date)
                    <div><dt class="text-muted">完成</dt><dd class="font-medium tabular-nums">{{ $project->getFormattedCompletionDate('Y.m') }}</dd></div>
                @endif
                @if ($project->technologies)
                    <div><dt class="text-muted">技術</dt><dd class="font-medium">{{ implode('、', $project->technologies) }}</dd></div>
                @endif
                @if ($project->tags)
                    <div>
                        <dt class="text-muted">作品標籤</dt>
                        <dd class="flex flex-wrap gap-x-3">
                            @foreach ($project->tags as $tag)
                                <a class="text-link font-medium" href="{{ route('portfolio.public', ['slug' => $user->slug, 'tag' => $tag]) }}">#{{ $tag }}</a>
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>

            <div class="flex max-w-[44em] flex-col gap-12">
                @if ($project->highlights)
                    <section>
                        <h2 class="text-2xl font-bold">重點</h2>
                        <ul class="mt-4 flex list-[square] flex-col gap-3 ps-5 text-lg marker:text-accent">
                            @foreach ($project->highlights as $highlight)
                                <li>{{ $highlight }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                @if ($project->description)
                    <section class="markdown text-[1.0625rem]">{{ App\Helpers\MarkdownHelper::toHtml($project->description) }}</section>
                @endif
                @if ($project->media_type && $project->media_url)
                    <section>
                        <h2 class="text-2xl font-bold">多媒體展示</h2>
                        <div class="mt-4">
                            @if ($project->youtubeId())
                                <iframe class="aspect-video w-full" src="https://www.youtube-nocookie.com/embed/{{ $project->youtubeId() }}" title="{{ $project->title }} 影片" allowfullscreen loading="lazy"></iframe>
                            @elseif ($project->media_type === 'video')
                                <video class="w-full" src="{{ $project->media_url }}" controls preload="metadata"></video>
                            @else
                                <audio class="w-full" src="{{ $project->media_url }}" controls preload="metadata"></audio>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        </div>

        @if ($next)
            <a href="{{ route('portfolio.project.detail', [$user->slug, $next->id]) }}" class="group mt-20 flex flex-wrap items-baseline justify-between gap-x-10 gap-y-1 border-t-2 border-ink pt-5">
                <span class="text-muted">下一件作品</span>
                <span class="text-2xl font-bold group-hover:text-accent">{{ $next->title }}</span>
            </a>
        @endif
    </main>
</x-layouts.public>
