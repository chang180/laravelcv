// Livewire and Flux bring their own scripts; this entry only holds small page behaviours.

document.addEventListener('alpine:init', () => {
    /** Copy text and confirm it on the button for a moment. */
    window.Alpine.data('copyable', (text) => ({
        copied: false,
        async copy() {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        },
    }));
});

// The connection outlives wire:navigate, so it is opened once per full page load.
let isListening = false;
document.addEventListener('livewire:navigated', async () => {
    const settings = document.querySelector('meta[name="realtime"]')?.content;
    if (!settings || isListening) return;
    isListening = true;
    (await import('./realtime.js')).listen(JSON.parse(settings));
});
