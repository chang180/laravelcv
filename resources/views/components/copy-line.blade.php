@props(['text'])

<div x-data="copyable(@js($text))" {{ $attributes->class('flex items-start justify-between gap-3 bg-surface p-3') }}>
    <code class="min-w-0 text-sm break-all">{{ $text }}</code>
    <button type="button" x-on:click="copy" class="shrink-0 cursor-pointer text-sm font-medium text-accent"><span x-text="copied ? '已複製' : '複製'">複製</span></button>
</div>
