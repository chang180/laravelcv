@php
    $callback = request('redirect_uri') ?: ($client->redirect_uris[0] ?? '');
    $callbackHost = parse_url($callback, PHP_URL_HOST) ?: $callback;
    $isApp = ! in_array(parse_url($callback, PHP_URL_SCHEME), ['http', 'https'], true);
    $isLocal = in_array($callbackHost, ['localhost', '127.0.0.1', '[::1]'], true);
@endphp

<x-layouts.auth title="連結 AI 代理">
    <div class="flex flex-col gap-6" x-data="{ sent: false }" x-on:submit="sent ? $event.preventDefault() : sent = true" x-on:pageshow.window="sent = false">
        <x-auth-header :description="'你目前以 '.$user->email.' 登入。'">
            <x-slot:title><span class="inline-block">讓「{{ $client->name }}」</span><span class="inline-block">使用你的履歷資料？</span></x-slot:title>
        </x-auth-header>

        <dl class="flex flex-col gap-3 border-y border-line py-4 text-sm">
            <div class="flex flex-col gap-1">
                <dt class="text-muted">授權結果會送到</dt>
                <dd class="font-medium break-all">
                    @if ($isApp)
                        這台電腦上的應用程式（{{ parse_url($callback, PHP_URL_SCHEME) }}）
                    @elseif ($isLocal)
                        這台電腦上的程式（{{ $callbackHost }}）
                    @else
                        {{ $callbackHost }}
                    @endif
                </dd>
            </div>
            <div class="flex flex-col gap-1">
                <dt class="text-muted">它可以</dt>
                <dd>讀取履歷與作品集，包含未公開的作品@if ($user->ai_edits_notes)，以及 AI 記憶@endif。看不到你的密碼，也不能改變履歷是否公開。</dd>
            </div>
        </dl>

        <flux:text size="sm">代理名稱由對方自行填寫。只在剛剛是你自己發起連結、而且認得上面的位置時才允許。</flux:text>

        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex flex-col gap-5">
            @csrf
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">

            <flux:checkbox name="can_write" value="1" checked label="也允許修改" description="變更會立即生效。履歷和作品集每次都留下可還原的版本，AI 記憶沒有歷史版本。" />

            <flux:button type="submit" variant="primary" class="w-full" x-bind:aria-disabled="sent"><span x-text="sent ? '處理中，請稍候' : '允許連結'">允許連結</span></flux:button>
        </form>

        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <flux:button type="submit" variant="ghost" class="w-full">不允許</flux:button>
        </form>
    </div>
</x-layouts.auth>
