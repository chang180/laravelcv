<?php

use App\Support\CareerDocument;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app', ['title' => '總覽'])] class extends Component {
    public bool $isPublic = false;

    public bool $isEditingAddress = false;

    public string $address = '';

    public function mount(): void
    {
        $this->isPublic = auth()->user()->resume->is_public;
        $this->address = auth()->user()->resume->slug;
    }

    /**
     * The résumé and the portfolio share one name in their public addresses.
     */
    public function saveAddress(): void
    {
        $user = auth()->user();
        $this->address = Str::lower(trim($this->address));
        $this->validate([
            'address' => [
                'required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('resumes', 'slug')->ignore($user->resume->id),
                Rule::unique('users', 'slug')->ignore($user->id),
            ],
        ], [
            'address.unique' => '這個名稱已經有人使用。',
            'address.*' => '請用 3 到 60 個小寫英文字母、數字或連字號，例如 wang-xiaoming。',
        ]);

        DB::transaction(function () use ($user): void {
            $user->resume->update(['slug' => $this->address]);
            $user->update(['slug' => $this->address]);
        });
        $this->isEditingAddress = false;
        Flux::toast('網址已更改', variant: 'success');
    }

    public function updatedIsPublic(bool $value): void
    {
        auth()->user()->resume->update(['is_public' => $value]);
        Flux::toast($value ? '履歷已公開' : '履歷已改為不公開', variant: 'success');
    }

    /**
     * What an employer would still miss, most important first.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{text: string, url: string}>
     */
    private function suggestions(array $data): array
    {
        $projects = collect($data['projects'])->where('is_published', true);
        $unsummarised = $projects->where('summary', '')->count();
        $edit = fn (string $tab): string => route('resume.edit', ['tab' => $tab]);

        return array_values(array_filter([
            $data['headline'] === '' ? ['text' => '寫一句專業定位，讓人一眼知道你做什麼', 'url' => $edit('basic')] : null,
            $data['contact']['email'] === '' ? ['text' => '加上聯絡信箱，公開履歷目前沒有直接聯絡你的方式', 'url' => $edit('basic')] : null,
            $data['summary'] === '' ? ['text' => '補上簡介', 'url' => $edit('basic')] : null,
            $data['experience'] === [] ? ['text' => '新增工作經驗', 'url' => $edit('experience')] : null,
            $data['skills'] === [] ? ['text' => '列出技能', 'url' => $edit('skills')] : null,
            $projects->isEmpty() ? ['text' => '新增第一件作品', 'url' => route('portfolio.manage')] : null,
            $unsummarised ? ['text' => "有 {$unsummarised} 件公開作品還沒有摘要", 'url' => route('portfolio.manage')] : null,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $user = auth()->user();
        $data = CareerDocument::fromUser($user)->toArray();

        return [
            'user' => $user,
            'resume' => $user->resume,
            'suggestions' => $this->suggestions($data),
            'projectCount' => collect($data['projects'])->where('is_published', true)->count(),
            'versions' => $user->resume->history(5),
            'agents' => $user->agentConnections()->with('client')->latest('last_used_at')->get(),
            'hasAssistant' => $user->aiCredential()->exists(),
        ];
    }
}; ?>

<div>
    <h1 class="text-3xl font-bold">履歷管理中心</h1>

    <section class="mt-8 grid gap-x-12 gap-y-6 border-t-2 border-ink pt-5 lg:grid-cols-[minmax(0,1fr)_auto]">
        <div class="min-w-0">
            <h2 class="text-xl font-bold">{{ $resume->title ?: $user->name }}</h2>
            @if ($resume->headline)<p>{{ $resume->headline }}</p>@endif
            <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1">
                <a class="text-link break-all" href="{{ route('resume.public', $resume->slug) }}" target="_blank">{{ route('resume.public', $resume->slug) }}</a>
                <button type="button" x-data="copyable(@js(route('resume.public', $resume->slug)))" x-on:click="copy" class="cursor-pointer text-sm font-medium text-accent"><span x-text="copied ? '已複製' : '複製連結'">複製連結</span></button>
                <button type="button" wire:click="$set('isEditingAddress', true)" class="cursor-pointer text-sm font-medium text-accent">更改網址</button>
            </p>
            @if ($isEditingAddress)
                <form wire:submit="saveAddress" class="mt-3 flex max-w-xl flex-wrap items-start gap-3">
                    <div class="min-w-60 flex-1">
                        <flux:input wire:model="address" label="公開網址的名稱" description="履歷與作品集共用。更改後，先前給出去的連結會失效。" />
                    </div>
                    <div class="flex w-full gap-2">
                        <flux:button type="submit" variant="primary" size="sm">更改網址</flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="$set('isEditingAddress', false)">取消</flux:button>
                    </div>
                </form>
            @endif
            <p class="mt-2 text-sm text-muted">履歷瀏覽 {{ number_format($resume->views) }} 次，公開作品 {{ $projectCount }} 件</p>
        </div>
        <div class="lg:text-end">
            <flux:switch wire:model.live="isPublic" label="公開履歷" class="lg:ms-auto" align="left" />
            <p class="mt-1 text-sm text-muted">{{ $isPublic ? '知道連結的人都能看到。' : '目前只有你看得到。' }}</p>
        </div>
    </section>

    <div class="mt-12 grid gap-x-12 gap-y-12 lg:grid-cols-2">
        <section>
            <h2 class="text-xl font-bold">可以再加強的地方</h2>
            <ul class="mt-3">
                @forelse ($suggestions as $suggestion)
                    <li class="border-t last:border-b"><a href="{{ $suggestion['url'] }}" wire:navigate class="block py-3 hover:text-accent">{{ $suggestion['text'] }}</a></li>
                @empty
                    <li class="border-y py-3 text-muted">主要內容都齊了。</li>
                @endforelse
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-bold">AI 與代理</h2>
            <ul class="mt-3">
                <li class="border-t">
                    <a href="{{ $hasAssistant ? route('assistant') : route('settings.ai') }}" wire:navigate class="block py-3 hover:text-accent">{{ $hasAssistant ? '請站內助理修改履歷' : '設定站內助理' }}</a>
                </li>
                @foreach ($agents as $agent)
                    <li class="flex flex-wrap justify-between gap-x-4 border-t py-3">
                        <span>{{ $agent->client?->name ?? '已移除的代理' }}<span class="ms-2 text-sm text-muted">{{ $agent->can_write ? '可修改' : '唯讀' }}</span></span>
                        <span class="text-sm text-muted">{{ $agent->last_used_at ? $agent->last_used_at->locale('zh_TW')->diffForHumans().'使用' : '尚未使用' }}</span>
                    </li>
                @endforeach
                <li class="border-y"><a href="{{ route('settings.ai') }}" wire:navigate class="block py-3 hover:text-accent">連結外部代理</a></li>
            </ul>
        </section>

        <section class="lg:col-span-2">
            <div class="flex items-baseline justify-between">
                <h2 class="text-xl font-bold">最近的變更</h2>
                <a class="text-link text-sm text-muted" href="{{ route('resume.edit', ['tab' => 'history']) }}" wire:navigate>全部版本</a>
            </div>
            <ul class="mt-3">
                @forelse ($versions as ['version' => $version, 'summary' => $summary])
                    <li class="flex flex-wrap justify-between gap-x-6 border-t py-3 last:border-b">
                        <span class="line-clamp-2 max-w-[60ch]">{{ $summary }}</span>
                        <span class="text-sm text-muted tabular-nums">{{ $version->created_at->timezone('Asia/Taipei')->format('Y.m.d H:i') }}</span>
                    </li>
                @empty
                    <li class="border-y py-3 text-muted">還沒有變更紀錄。</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
