@props(['title' => null])

<!DOCTYPE html>
<html lang="zh-Hant-TW">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen antialiased">
        <div class="mx-auto flex min-h-screen w-full max-w-md flex-col px-5 py-6 sm:py-10">
            <header class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold">
                    <x-brand-mark />
                    LaravelCV
                </a>
                <x-theme-toggle />
            </header>

            <main class="flex flex-1 flex-col justify-center py-12">{{ $slot }}</main>
        </div>

        @fluxScripts
    </body>
</html>
