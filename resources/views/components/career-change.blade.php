{{-- One proposed change, field by field: what is there now and what it becomes. --}}
@props(['change'])

<div {{ $attributes->class('border-t pt-4') }}>
    <p class="flex flex-wrap items-baseline gap-x-3">
        <span class="text-sm text-muted">{{ $change['section'] }}</span>
        <strong>{{ $change['title'] }}</strong>
        @if ($change['kind'] !== 'updated')
            <span class="text-sm font-medium text-accent">{{ $change['kind'] === 'added' ? '新增' : '移除' }}</span>
        @endif
    </p>
    <dl class="mt-3 flex flex-col gap-4">
        @foreach ($change['fields'] as $field)
            @php
                $lines = App\Support\CareerDocument::changedLines($field['before'], $field['after']);
            @endphp
            <div>
                <dt class="text-sm text-muted">{{ $field['label'] }}</dt>
                <dd class="mt-1 flex flex-col gap-2 whitespace-pre-line [overflow-wrap:anywhere]">
                    @if ($lines['before'] !== '')
                        <del class="text-muted decoration-muted/60"><span class="sr-only">原本：</span>{{ $lines['before'] }}</del>
                    @endif
                    @if ($lines['after'] !== '')
                        <ins class="border-s-3 border-accent ps-3 no-underline"><span class="sr-only">改為：</span>{{ $lines['after'] }}</ins>
                    @endif
                    @if ($lines['unchanged'] > 0)
                        <span class="text-sm text-muted">其餘 {{ $lines['unchanged'] }} 行不變</span>
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</div>
