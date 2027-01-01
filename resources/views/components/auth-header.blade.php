@props(['title', 'description' => null])

<div class="flex flex-col gap-2">
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    @if ($description)
        <p class="text-muted">{{ $description }}</p>
    @endif
</div>
