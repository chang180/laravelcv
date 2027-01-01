<flux:button x-data variant="ghost" size="sm" square x-on:click="$flux.dark = ! $flux.dark" aria-label="切換深淺色" {{ $attributes }}>
    <flux:icon.moon variant="mini" class="dark:hidden" />
    <flux:icon.sun variant="mini" class="hidden dark:block" />
</flux:button>
