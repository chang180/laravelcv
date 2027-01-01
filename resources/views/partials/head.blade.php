<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

@php
    $pageTitle = filled($title ?? null) ? $title.'｜LaravelCV' : 'LaravelCV：可以交給 AI 代理維護的履歷與作品集';
@endphp

<title>{{ $pageTitle }}</title>

@isset($description)
    <meta name="description" content="{{ $description }}" />
    <link rel="canonical" href="{{ url()->current() }}" />
    <meta property="og:type" content="{{ $ogType ?? 'website' }}" />
    <meta property="og:site_name" content="LaravelCV" />
    <meta property="og:locale" content="zh_TW" />
    <meta property="og:title" content="{{ $title ?? 'LaravelCV' }}" />
    <meta property="og:description" content="{{ $description }}" />
    <meta property="og:url" content="{{ url()->current() }}" />
    @if (filled($image ?? null))
        <meta property="og:image" content="{{ url($image) }}" />
        <meta name="twitter:card" content="summary_large_image" />
    @endif
@else
    <meta name="robots" content="noindex" />
@endisset

<link rel="icon" href="/favicon.svg" type="image/svg+xml" />
<link rel="icon" href="/favicon.ico" sizes="32x32" />

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link rel="stylesheet" media="print" onload="this.media='all'" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@100..125,400..900&family=Noto+Sans+TC:wght@400..900&display=swap" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
