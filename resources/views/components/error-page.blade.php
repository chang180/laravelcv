@props(['code', 'title'])

<x-layouts.public :$title>
    <main class="mx-auto max-w-6xl px-5 pt-16 sm:px-8 sm:pt-28">
        <p class="text-muted tabular-nums">{{ $code }}</p>
        <h1 class="display-type mt-2 text-4xl sm:text-6xl">{{ $title }}</h1>
        <p class="mt-5 max-w-[36em] text-lg text-muted">{{ $slot }}</p>
        <flux:button class="mt-8" variant="primary" :href="route('home')">回首頁</flux:button>
    </main>
</x-layouts.public>
