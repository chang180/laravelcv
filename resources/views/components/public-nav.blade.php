@props(['user', 'resume', 'current'])

@php($class = 'flex h-16 items-center border-b-3 border-transparent pt-0.5 text-muted hover:text-ink aria-[current=page]:border-accent aria-[current=page]:font-semibold aria-[current=page]:text-ink')

@if ($resume)
    <a href="{{ route('resume.public', $resume->slug) }}" class="{{ $class }}" @if ($current === 'resume') aria-current="page" @endif>履歷</a>
@endif
<a href="{{ route('portfolio.public', $user->slug) }}" class="{{ $class }}" @if ($current === 'portfolio') aria-current="page" @endif>作品集</a>
