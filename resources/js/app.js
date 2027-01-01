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
