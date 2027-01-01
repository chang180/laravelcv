{{-- The résumé itself. It adapts to its container, so the public page, the editor preview and print share it. --}}
@props(['data', 'user', 'link' => true])

@php
    use App\Helpers\MarkdownHelper;
    use App\Support\ResumeExperience;
    use App\Support\ResumeTemplates;

    $template = ResumeTemplates::resolve($data['template']);
    $compact = $template['key'] === 'compact';
    $contact = array_filter($data['contact']);
    $projects = collect($data['projects'])->where('is_published', true);
    $mainProjects = $projects->where('is_featured', true)->whenEmpty(fn () => $projects)->take(4);
    $projectUrl = fn (array $project) => $link ? route('portfolio.project.detail', [$user->slug, $project['id']]) : null;
    $shortUrl = fn (string $url) => rtrim(preg_replace('#^https?://(www\.)?#', '', $url), '/');
@endphp

<article {{ $attributes->class('@container') }} data-resume-template="{{ $template['key'] }}">
    <header @class(['flex items-start justify-between gap-6', 'pb-6' => $compact, 'pb-10 print:pb-6' => ! $compact])>
        <div class="min-w-0">
            <h1 @class(['display-type break-words', 'text-3xl @3xl:text-5xl' => $compact, 'text-4xl @3xl:text-7xl print:text-5xl' => ! $compact])>{{ $data['title'] ?: $user->name }}</h1>
            @if ($data['headline'])
                <p class="mt-3 text-lg font-medium text-pretty @3xl:text-xl">{{ $data['headline'] }}</p>
            @endif
            @if ($contact)
                <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted">
                    @isset($contact['location'])<li>{{ $contact['location'] }}</li>@endisset
                    @isset($contact['email'])<li><a class="text-link" href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></li>@endisset
                    @isset($contact['cake'])<li><a class="text-link" href="{{ $contact['cake'] }}" rel="me noopener" target="_blank">Cake 履歷</a></li>@endisset
                    @foreach (['website', 'github', 'linkedin'] as $field)
                        @isset($contact[$field])<li><a class="text-link" href="{{ $contact[$field] }}" rel="me noopener" target="_blank">{{ $shortUrl($contact[$field]) }}</a></li>@endisset
                    @endforeach
                </ul>
            @endif
        </div>
        @if ($user->avatarUrl())
            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" width="112" height="112" class="size-16 shrink-0 object-cover @3xl:size-28 print:size-20" referrerpolicy="no-referrer">
        @endif
    </header>

    @foreach ($template['sections'] as $section)
        @if ($section === 'summary' && $data['summary'])
            <x-resume.section title="簡介" id="resume-summary" :$compact>
                <div class="markdown max-w-[62ch]">{{ MarkdownHelper::toHtml($data['summary']) }}</div>
            </x-resume.section>
        @elseif ($section === 'experience' && $data['experience'])
            <x-resume.section title="工作經驗" :$compact>
                <div @class(['flex flex-col', 'gap-5' => $compact, 'gap-9 print:gap-5' => ! $compact])>
                    @foreach ($data['experience'] as $entry)
                        <div id="{{ $entry['id'] }}" class="scroll-mt-8">
                            <div class="print-item flex flex-wrap items-baseline justify-between gap-x-6">
                                <h3 class="text-lg font-bold">{{ $entry['position'] }}</h3>
                                <p class="text-sm text-muted tabular-nums">{{ ResumeExperience::period($entry) }}@if ($duration = ResumeExperience::duration($entry))<span class="ms-2">{{ $duration }}</span>@endif</p>
                            </div>
                            <p class="font-medium">{{ $entry['company'] }}</p>
                            @if ($entry['description'])
                                <div class="markdown mt-3 max-w-[65ch]">{{ MarkdownHelper::toHtml($entry['description']) }}</div>
                            @endif
                            @if ($entry['technologies'])
                                <p class="mt-3 text-sm text-muted">{{ implode('、', $entry['technologies']) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-resume.section>
        @elseif ($section === 'projects' && $projects->isNotEmpty())
            <x-resume.section title="專案經驗" :$compact>
                <div @class(['flex flex-col', 'gap-4' => $compact, 'gap-7 print:gap-4' => ! $compact])>
                    @foreach ($mainProjects as $project)
                        <div class="print-item flex flex-col-reverse gap-4 @xl:flex-row @xl:justify-between @xl:gap-8">
                            <div class="min-w-0">
                                <h3 class="text-lg font-bold">
                                    @if ($projectUrl($project))<a class="text-link" href="{{ $projectUrl($project) }}">{{ $project['title'] }}</a>@else{{ $project['title'] }}@endif
                                </h3>
                                @if ($project['summary'])
                                    <p class="mt-1 max-w-[60ch]">{{ $project['summary'] }}</p>
                                @endif
                                <p class="mt-2 text-sm text-muted">{{ implode('、', $project['technologies']) }}</p>
                                @if ($project['url'])
                                    <p class="hidden text-sm text-muted print:block">{{ $shortUrl($project['url']) }}</p>
                                @endif
                            </div>
                            @if ($project['thumbnail'] && ! $compact)
                                <img src="{{ Storage::disk('public')->url($project['thumbnail']) }}" alt="" loading="lazy" class="aspect-16/10 w-full shrink-0 border object-cover object-top @xl:w-44 print:hidden">
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($link)
                    <p class="mt-7 print:hidden"><a class="text-link font-medium" href="{{ route('portfolio.public', $user->slug) }}">查看完整作品集（{{ $projects->count() }} 件）</a></p>
                @endif
            </x-resume.section>
        @elseif ($section === 'skills' && $data['skills'])
            <x-resume.section title="技能" id="resume-skills" :$compact>
                <dl class="flex flex-col gap-3">
                    @foreach ($data['skills'] as $group)
                        <div class="print-item @xl:grid @xl:grid-cols-[9rem_minmax(0,1fr)] @xl:gap-x-4">
                            <dt @class(['text-muted', 'sr-only' => $group['name'] === ''])>{{ $group['name'] ?: '技能' }}</dt>
                            <dd @class(['font-medium', '@xl:col-span-2' => $group['name'] === ''])>{{ implode('、', $group['items']) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-resume.section>
        @elseif ($section === 'background')
            @if ($data['education'])
                <x-resume.section title="學歷" id="resume-education" :$compact>
                    <div class="flex flex-col gap-5">
                        @foreach ($data['education'] as $entry)
                            <div class="print-item">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-6">
                                    <h3 class="text-lg font-bold">{{ $entry['school'] }}</h3>
                                    <p class="text-sm text-muted tabular-nums">{{ ResumeExperience::period($entry) }}</p>
                                </div>
                                <p>{{ trim($entry['field'].' '.$entry['degree']) }}</p>
                                @if ($entry['description'])
                                    <div class="markdown mt-2 text-muted">{{ MarkdownHelper::toHtml($entry['description']) }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-resume.section>
            @endif
            @if ($data['certifications'])
                <x-resume.section title="證照" id="resume-certifications" :$compact>
                    <ul class="flex flex-col gap-3">
                        @foreach ($data['certifications'] as $entry)
                            <li class="print-item flex flex-wrap items-baseline justify-between gap-x-6">
                                <span class="font-bold">@if ($entry['url'])<a class="text-link" href="{{ $entry['url'] }}" target="_blank" rel="noopener">{{ $entry['name'] }}</a>@else{{ $entry['name'] }}@endif</span>
                                <span class="text-sm text-muted">{{ $entry['issuer'] }} <span class="tabular-nums">{{ str_replace('-', '.', substr($entry['issued_at'], 0, 7)) }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                </x-resume.section>
            @endif
            @if ($data['languages'])
                <x-resume.section title="語言能力" id="resume-languages" :$compact>
                    <p>{{ collect($data['languages'])->map(fn ($entry) => "{$entry['name']}（{$entry['level']}）")->implode('、') }}</p>
                </x-resume.section>
            @endif
        @endif
    @endforeach
</article>
