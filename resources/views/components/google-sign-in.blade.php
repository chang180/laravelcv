@props(['unavailable'])

@if (App\Support\GoogleSignIn::isEnabled())
    <flux:button :href="route('auth.google.redirect')" class="w-full">使用 Google 繼續</flux:button>
@else
    <p class="text-sm text-muted">{{ $unavailable }}</p>
@endif
<x-auth-session-status :status="session('google_oauth_error')" />
