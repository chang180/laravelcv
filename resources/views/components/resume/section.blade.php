@props(['title', 'compact' => false])

<section {{ $attributes->class([
    'grid border-t-2 border-ink @3xl:grid-cols-[10rem_minmax(0,1fr)] @3xl:gap-x-8',
    'gap-y-3 pt-3 pb-6' => $compact,
    'gap-y-5 pt-4 pb-10 print:pb-6' => ! $compact,
]) }}>
    <h2 class="print-section-header text-base font-bold">{{ $title }}</h2>
    <div class="min-w-0">{{ $slot }}</div>
</section>
