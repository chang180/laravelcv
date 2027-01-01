<div>
    <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3">
        <div>
            <h1 class="text-3xl font-bold">作品集</h1>
            <a class="text-link text-sm text-muted" href="{{ route('portfolio.public', $user->slug) }}" target="_blank">開啟公開頁面</a>
        </div>
        <flux:button variant="primary" icon="plus" x-on:click="$dispatch('openProjectForm')">新增作品</flux:button>
    </div>

    <ul
        class="mt-8"
        x-data="{
            dragged: null,
            drop(target) {
                if (! this.dragged || this.dragged === target) return;
                const items = [...this.$root.children];
                items.indexOf(this.dragged) < items.indexOf(target) ? target.after(this.dragged) : target.before(this.dragged);
                this.$wire.reorderProjects([...this.$root.children].map((item) => item.dataset.id));
            },
        }"
    >
        @forelse ($projects as $project)
            <li
                wire:key="project-{{ $project->id }}"
                data-id="{{ $project->id }}"
                draggable="true"
                x-on:dragstart="dragged = $el"
                x-on:dragover.prevent
                x-on:drop.prevent="drop($el)"
                @class(['grid items-center gap-x-6 gap-y-3 border-t py-4 last:border-b sm:grid-cols-[9rem_minmax(0,1fr)_auto]'])
            >
                @if ($project->thumbnail)
                    <img src="{{ $project->getThumbnailUrl() }}" alt="" draggable="false" @class(['aspect-16/10 w-full border object-cover object-top', 'opacity-45' => ! $project->is_published])>
                @else
                    <div class="grid aspect-16/10 place-items-center bg-surface text-sm text-muted max-sm:hidden">沒有圖片</div>
                @endif
                <div class="min-w-0">
                    <h2 class="text-lg font-bold">{{ $project->title }}</h2>
                    @if ($project->summary)<p class="line-clamp-2 max-w-[65ch] text-muted">{{ $project->summary }}</p>@endif
                    <p class="mt-1 text-sm">
                        {{ implode('，', array_filter([$project->is_published ? '公開' : '未公開', $project->is_featured ? '精選' : null, $project->category])) }}
                    </p>
                </div>
                <div class="flex items-center gap-1">
                    <flux:button size="sm" variant="ghost" square icon="chevron-up" wire:click="move({{ $project->id }}, -1)" :disabled="$loop->first" aria-label="{{ $project->title }} 往前移" />
                    <flux:button size="sm" variant="ghost" square icon="chevron-down" wire:click="move({{ $project->id }}, 1)" :disabled="$loop->last" aria-label="{{ $project->title }} 往後移" />
                    <flux:button size="sm" x-on:click="$dispatch('openProjectForm', { projectId: {{ $project->id }} })">編輯</flux:button>
                    <flux:dropdown align="end">
                        <flux:button size="sm" variant="ghost" square icon="ellipsis-horizontal" aria-label="{{ $project->title }} 的其他動作" />
                        <flux:menu>
                            <flux:menu.item wire:click="togglePublished({{ $project->id }})">{{ $project->is_published ? '從公開頁隱藏' : '公開顯示' }}</flux:menu.item>
                            <flux:menu.item variant="danger" wire:click="confirmDelete({{ $project->id }})">刪除</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </li>
        @empty
            <li class="border-t py-8">
                <p class="font-medium">還沒有作品</p>
                <p class="text-muted">先新增一件最能代表你的作品，再補上它解決的問題。</p>
            </li>
        @endforelse
    </ul>

    <livewire:resume.portfolio.project-form />

    <flux:modal name="delete-project" class="max-w-md">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">刪除「{{ $projects->firstWhere('id', $deletingId)?->title }}」？</flux:heading>
                <flux:text class="mt-2">文字內容可以從版本歷史還原，圖片會永久刪除。只是不想顯示的話，可以改用「從公開頁隱藏」。</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">取消</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="deleteProject">刪除作品</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
