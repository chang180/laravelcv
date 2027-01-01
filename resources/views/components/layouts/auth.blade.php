@props(['title' => null])

<!DOCTYPE html>
<html lang="zh-Hant-TW">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen antialiased">
        <div class="grid min-h-screen max-lg:grid-rows-[auto_1fr] lg:grid-cols-2">
            <div class="flex flex-col overflow-hidden bg-stage px-5 py-5 text-white sm:px-8 lg:px-12 lg:py-10">
                <a href="{{ route('home') }}" class="flex w-fit items-center gap-2.5 font-bold">
                    <x-brand-mark style="--accent: #fff; --on-accent: var(--stage)" />
                    LaravelCV
                </a>
                <p class="display-type mt-auto pt-10 text-[clamp(3rem,6.2vw,6rem)] max-lg:hidden">給 AI 看的<br>履歷</p>
                <img src="/images/answer-900.webp" srcset="/images/answer-900.webp 900w, /images/answer.webp 1800w" sizes="50vw" width="1800" height="1404" alt="" class="-mb-16 w-full max-lg:hidden">
            </div>

            <div class="flex flex-col px-5 py-5 sm:px-8 lg:px-12 lg:py-10">
                <div class="self-end"><x-theme-toggle /></div>
                <main class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-8 max-lg:justify-start">{{ $slot }}</main>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
