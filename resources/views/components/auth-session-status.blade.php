@props(['status'])

@if ($status)
    <p {{ $attributes->class('border-s-3 border-accent ps-3') }} role="status">{{ $status }}</p>
@endif
