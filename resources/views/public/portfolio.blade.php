@php
    $name = $resume?->title ?: $user->name;
    $url = route('portfolio.public', $user->slug);
    $featured = $isFiltered ? collect() : $projects->where('is_featured', true);
    $rest = $isFiltered ? $projects : $projects->where('is_featured', false);
    $detail = fn ($project) => route('portfolio.project.detail', [$user->slug, $project->id]);
@endphp

<x-layouts.public
    :title="$name.'的作品集'"
    :description="$resume?->headline ?: $name.'的作品集，共 '.$total.' 件作品。'"
    :image="$projects->first()?->getThumbnailUrl()"
>
    <x-slot:nav><x-public-nav :$user :$resume current="portfolio" /></x-slot:nav>

    <main class="mx-auto max-w-6xl px-5 pt-10 sm:px-8 sm:pt-16">
        <h1 class="display-type text-4xl sm:text-6xl">作品集</h1>
        <p class="mt-4 text-lg text-muted">{{ $name }}@if ($resume?->headline)，{{ $resume->headline }}@endif</p>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-x-10 gap-y-5">
            <nav class="flex flex-wrap gap-x-5 gap-y-1" aria-label="作品類別">
                @foreach ($categories->prepend('') as $option)
                    <a
                        href="{{ $option === '' ? $url : $url.'?'.http_build_query(['category' => $option]) }}"
                        @if ($category === $option && ($option !== '' || ! $isFiltered)) aria-current="true" @endif
                        class="border-b-3 border-transparent py-1 text-muted hover:text-ink aria-[current=true]:border-accent aria-[current=true]:font-semibold aria-[current=true]:text-ink"
                    >{{ $option ?: '全部' }}</a>
                @endforeach
            </nav>
            <form action="{{ $url }}" role="search" class="w-full sm:w-80">
                <flux:input type="search" name="q" :value="$search" icon="magnifying-glass" placeholder="搜尋作品、技術或標籤" aria-label="搜尋作品名稱、描述、技術或標籤" />
            </form>
        </div>

        @if ($isFiltered)
            <p class="mt-8 flex flex-wrap items-baseline gap-x-5" role="status">
                @if ($projects->isEmpty())
                    <span class="font-medium">沒有符合條件的作品</span>
                @else
                    <span class="font-medium">找到 {{ $projects->count() }} 個符合條件的作品@if ($tag)：#{{ $tag }}@endif</span>
                @endif
                <a href="{{ $url }}" class="text-link text-muted">清除條件</a>
            </p>
        @elseif ($projects->isEmpty())
            <p class="mt-8 text-muted">還沒有公開的作品。</p>
        @endif

        @if ($featured->isNotEmpty())
            <div class="mt-10 flex flex-col gap-16 sm:gap-20">
                @foreach ($featured as $project)
                    <article class="group grid items-start gap-x-10 gap-y-5 border-t-2 border-ink pt-5 lg:grid-cols-[7fr_5fr]">
                        @if ($project->thumbnail)
                            <a href="{{ $detail($project) }}" class="block overflow-hidden border" tabindex="-1" aria-hidden="true">
                                <img src="{{ $project->getThumbnailUrl() }}" alt="" width="1280" height="800" @if (! $loop->first) loading="lazy" @endif class="aspect-16/10 w-full object-cover object-top">
                            </a>
                        @endif
                        <div>
                            <h2 class="text-2xl font-bold sm:text-3xl"><a href="{{ $detail($project) }}" class="hover:text-accent">{{ $project->title }}</a></h2>
                            @if ($project->summary)
                                <p class="mt-3 text-lg text-pretty">{{ $project->summary }}</p>
                            @endif
                            @if ($project->highlights)
                                <ul class="mt-5 flex list-[square] flex-col gap-2 ps-5 text-muted marker:text-accent">
                                    @foreach (array_slice($project->highlights, 0, 3) as $highlight)
                                        <li>{{ $highlight }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <p class="mt-5 text-sm text-muted">{{ implode('、', $project->technologies ?? []) }}</p>
                            <p class="mt-5 flex flex-wrap gap-x-5 font-medium">
                                <a href="{{ $detail($project) }}" class="text-link">作品說明</a>
                                @if ($project->url)<a href="{{ $project->url }}" class="text-link" target="_blank" rel="noopener">開啟網站</a>@endif
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($rest->isNotEmpty())
            <section class="mt-16 sm:mt-20">
                @if ($featured->isNotEmpty())<h2 class="mb-4 text-2xl font-bold">其他作品</h2>@endif
                <ul>
                    @foreach ($rest as $project)
                        <li class="border-t last:border-b">
                            <a href="{{ $detail($project) }}" class="group grid items-center gap-x-8 gap-y-3 py-5 sm:grid-cols-[11rem_minmax(0,1fr)]">
                                @if ($project->thumbnail)
                                    <img src="{{ $project->getThumbnailUrl() }}" alt="" loading="lazy" width="352" height="220" class="aspect-16/10 w-full border object-cover object-top">
                                @endif
                                <div class="sm:col-start-2">
                                    <h3 class="text-xl font-bold group-hover:text-accent">{{ $project->title }}</h3>
                                    @if ($project->summary)<p class="mt-1 max-w-[65ch]">{{ $project->summary }}</p>@endif
                                    <p class="mt-2 text-sm text-muted">{{ implode('、', $project->technologies ?? []) }}</p>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
</x-layouts.public>
