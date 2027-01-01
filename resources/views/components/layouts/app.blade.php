@props(['title' => null])

@php
    $links = [
        'resume.dashboard' => '總覽',
        'resume.edit' => '履歷',
        'portfolio.manage' => '作品集',
        'assistant' => 'AI 助理',
        'notes' => 'AI 記憶',
        'interviews' => '訪談',
    ];
@endphp

<!DOCTYPE html>
<html lang="zh-Hant-TW">
    <head>
        @include('partials.head')
        @if (config('broadcasting.default') === 'reverb')
            @php($socket = config('broadcasting.connections.reverb'))
            <meta name="realtime" content="{{ json_encode(['channel' => 'users.'.auth()->id(), 'key' => $socket['key'], ...Arr::only($socket['options'], ['host', 'port', 'scheme'])]) }}" />
        @endif
    </head>
    <body class="min-h-screen antialiased">
        <header class="border-b">
            <div class="mx-auto grid max-w-7xl grid-cols-[1fr_auto] items-center gap-x-6 px-5 sm:px-8 md:flex">
                <a href="{{ route('home') }}" class="flex h-14 items-center gap-2.5 font-bold" aria-label="LaravelCV 首頁">
                    <x-brand-mark />
                    LaravelCV
                </a>

                <nav class="flex gap-4 text-sm whitespace-nowrap max-md:order-last max-md:col-span-2 max-md:overflow-x-auto sm:gap-5 md:ms-4 md:gap-6" aria-label="主選單">
                    @foreach ($links as $route => $label)
                        <a
                            href="{{ route($route) }}"
                            wire:navigate
                            @if (request()->routeIs($route)) aria-current="page" @endif
                            class="flex h-11 items-center border-b-3 border-transparent pt-0.5 text-muted hover:text-ink aria-[current=page]:border-accent aria-[current=page]:font-semibold aria-[current=page]:text-ink md:h-14"
                        >{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-1 md:ms-auto">
                    <x-theme-toggle />
                    <flux:dropdown position="bottom" align="end">
                        <flux:button variant="ghost" size="sm" icon:trailing="chevron-down">{{ auth()->user()->name }}</flux:button>
                        <flux:menu>
                            <flux:menu.item :href="route('settings.profile')" wire:navigate>帳號設定</flux:menu.item>
                            <flux:menu.item :href="route('settings.ai')" wire:navigate>AI 與代理</flux:menu.item>
                            <flux:menu.separator />
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <flux:menu.item as="button" type="submit">登出</flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-5 py-8 sm:px-8 sm:py-12">{{ $slot }}</main>

        @persist('toast')
            <flux:toast />
        @endpersist
        @fluxScripts
    </body>
</html>
