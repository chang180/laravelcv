{{-- Read by TCPDF and PhpWord, which only understand simple, well-formed tags with inline styles. --}}
@php
    use App\Helpers\MarkdownHelper;
    use App\Support\ResumeExperience;

    $muted = 'color:#555555;font-size:9pt;';
    $projects = collect($data['projects'])->where('is_published', true);
    $projects = $projects->where('is_featured', true)->whenEmpty(fn () => $projects)->take(4);
    // Headings inside user text would compete with the section headings.
    $markdown = fn (string $text): string => preg_replace(['/<h[1-6]>/', '/<\/h[1-6]>/', '/<(\/?)del>/'], ['<p><strong>', '</strong></p>', ''], MarkdownHelper::toHtml($text)->toHtml());
    $heading = fn (string $text): string => '<h2 style="color:#b81d13;font-size:13pt;">'.e($text).'</h2>';
@endphp
<h1 style="font-size:22pt;">{{ $data['title'] ?: $user->name }}</h1>
@if ($data['headline'])<p style="font-size:12pt;">{{ $data['headline'] }}</p>@endif
@if ($contact = array_filter($data['contact']))<p style="{{ $muted }}">{{ implode('　', Arr::except($contact, 'cake')) }}@isset($contact['cake'])　<a href="{{ $contact['cake'] }}" style="color:#555555;">Cake 履歷</a>@endisset</p>@endif
@foreach ($sections as $section)
@if ($section === 'summary' && $data['summary'])
{!! $heading('簡介') !!}
{!! $markdown($data['summary']) !!}
@elseif ($section === 'experience' && $data['experience'])
{!! $heading('工作經驗') !!}
@foreach ($data['experience'] as $entry)
<p><strong style="font-size:11pt;">{{ $entry['position'] }}，{{ $entry['company'] }}</strong><br /><span style="{{ $muted }}">{{ ResumeExperience::period($entry) }}</span></p>
{!! $markdown($entry['description']) !!}
@if ($entry['technologies'])<p style="{{ $muted }}">{{ implode('、', $entry['technologies']) }}</p>@endif
@endforeach
@elseif ($section === 'projects' && $projects->isNotEmpty())
@foreach ($projects as $project)
@if ($loop->first)<div nobr="true">{!! $heading('專案經驗') !!}@endif
<p nobr="true"><strong style="font-size:11pt;">{{ $project['title'] }}</strong>@if ($project['url'])<br /><span style="{{ $muted }}">{{ $project['url'] }}</span>@endif
@if ($project['summary'])<br />{{ $project['summary'] }}@endif
@if ($project['technologies'])<br /><span style="{{ $muted }}">{{ implode('、', $project['technologies']) }}</span>@endif</p>@if ($loop->first)</div>@endif
@endforeach
<p style="{{ $muted }}">完整作品集：{{ route('portfolio.public', $user->slug) }}</p>
@elseif ($section === 'skills' && $data['skills'])
{!! $heading('技能') !!}
<p>@foreach ($data['skills'] as $group)
@if ($group['name'] !== '')<strong>{{ $group['name'] }}：</strong>@endif{{ implode('、', $group['items']) }}@if (! $loop->last)<br />@endif
@endforeach</p>
@elseif ($section === 'background')
@if ($data['education'])
{!! $heading('學歷') !!}
@foreach ($data['education'] as $entry)
<p><strong>{{ $entry['school'] }}</strong>　{{ trim($entry['field'].' '.$entry['degree']) }}<br /><span style="{{ $muted }}">{{ ResumeExperience::period($entry) }}</span></p>
{!! $markdown($entry['description']) !!}
@endforeach
@endif
@if ($data['certifications'])
{!! $heading('證照') !!}
@foreach ($data['certifications'] as $entry)
<p><strong>{{ $entry['name'] }}</strong><br /><span style="{{ $muted }}">{{ trim($entry['issuer'].' '.str_replace('-', '.', substr($entry['issued_at'], 0, 7))) }}</span></p>
@endforeach
@endif
@if ($data['languages'])
{!! $heading('語言能力') !!}
<p>{{ collect($data['languages'])->map(fn ($entry) => "{$entry['name']}（{$entry['level']}）")->implode('、') }}</p>
@endif
@endif
@endforeach
