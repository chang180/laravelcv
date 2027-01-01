@props(['title' => null, 'description' => null, 'image' => null, 'ogType' => 'website', 'nav' => null])

<!DOCTYPE html>
<html lang="zh-Hant-TW">
    <head>
        @include('partials.head')
        {{ $head ?? '' }}
    </head>
    <body class="min-h-screen antialiased">
        <header class="print-hide border-b">
            <div class="mx-auto flex h-16 max-w-6xl items-center gap-5 px-5 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold" aria-label="LaravelCV 首頁">
                    <x-brand-mark />
                    <span class="max-sm:sr-only">LaravelCV</span>
                </a>

                @if ($nav)
                    <nav class="flex items-center gap-5 text-sm" aria-label="頁面">{{ $nav }}</nav>
                @endif

                <div class="ms-auto flex items-center gap-1">
                    {{ $actions ?? '' }}
                    <x-theme-toggle />
                </div>
            </div>
        </header>

        {{ $slot }}

        <footer class="print-hide mt-24 border-t">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-5 py-8 text-sm text-muted sm:px-8">
                <p>以 Laravel 與 Livewire 製作</p>
                <a href="https://github.com/chang180/laravelcv" class="text-link">原始碼</a>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
