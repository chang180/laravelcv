@props(['heading', 'subheading' => null])

@php($links = ['settings.profile' => '個人資料', 'settings.ai' => 'AI 與代理', 'settings.password' => '密碼', 'settings.appearance' => '外觀'])

<div>
    <h1 class="text-3xl font-bold">設定</h1>
    <div class="mt-6 grid items-start gap-x-16 gap-y-8 border-t-2 border-ink pt-5 md:grid-cols-[10rem_minmax(0,1fr)]">
        <nav class="flex gap-x-5 gap-y-1 max-md:flex-wrap md:flex-col" aria-label="設定">
            @foreach ($links as $route => $label)
                <a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif class="py-1 text-muted hover:text-ink aria-[current=page]:font-semibold aria-[current=page]:text-accent">{{ $label }}</a>
            @endforeach
        </nav>
        <section class="min-w-0 max-w-3xl">
            <h2 class="text-xl font-bold">{{ $heading }}</h2>
            @if ($subheading)<p class="mt-1 text-muted">{{ $subheading }}</p>@endif
            <div class="mt-6">{{ $slot }}</div>
        </section>
    </div>
</div>
