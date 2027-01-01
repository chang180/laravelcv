<div>
    <h1 class="text-3xl font-bold">AI 記憶</h1>
    <p class="mt-2 max-w-[62ch] text-muted">沒寫在履歷上、但希望 AI 知道的事。AI 會用這裡的內容回答面試官，所以只放你願意說的事。原文加密保存，只在這一頁顯示，不會出現在公開頁或下載檔，外部代理也讀不到。</p>
    <div class="mt-6 max-w-2xl">
        <flux:switch wire:model.live="aiEditsNotes" align="left" label="讓 AI 助理整理記憶" description="聊到履歷上沒有的經歷時，助理可以提議新增或修改記憶。你按下套用才會儲存。關閉後，助理只會參考，不會提議修改。" />
        @if ($aiEditsNotes)
            <div class="mt-5 flex flex-wrap gap-2">
                <flux:button variant="primary" :href="route('assistant', ['start' => 'answers'])" wire:navigate>請助理一題一題問我</flux:button>
                @if ($hasNotes)<flux:button :href="route('assistant', ['start' => 'notes'])" wire:navigate>請助理整理現有的記憶</flux:button>@endif
            </div>
        @endif
    </div>

    <div class="mt-10 border-t-2 border-ink pt-6"><livewire:interview-answers :has-assistant="$aiEditsNotes" /></div>

    <h2 class="mt-16 border-t-2 border-ink pt-6 text-2xl font-bold">其他記憶</h2>
    <p class="mt-2 max-w-[62ch] text-muted">問答沒涵蓋到的事，例如專案的來龍去脈、平常怎麼和團隊合作。</p>
    <div class="mt-6 grid items-start gap-x-16 gap-y-12 lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)]">
        <form wire:submit="save" class="flex flex-col gap-6 bg-surface p-5 sm:p-7" id="note-form">
            <h3 class="text-xl font-bold">{{ $editingId ? '修改記憶' : '新增記憶' }}</h3>
            <div x-data="{ text: $wire.entangle('content') }">
                <flux:textarea wire:model="content" x-on:input="text = $event.target.value" label="內容" rows="12" placeholder="例如：金流對帳的專案只有我一個人做，從需求訪談到上線花了三個月。" />
                <p class="mt-2 text-end text-sm text-muted tabular-nums" x-bind:class="[...text].length > {{ App\Models\CareerNote::MAX_LENGTH }} && 'font-bold text-accent!'"><span x-text="[...text].length">0</span> / {{ number_format(App\Models\CareerNote::MAX_LENGTH) }} 字</p>
            </div>
            <div class="flex gap-2">
                <flux:button type="submit" variant="primary">{{ $editingId ? '儲存修改' : '儲存' }}</flux:button>
                @if ($editingId)<flux:button variant="ghost" wire:click="cancel">取消</flux:button>@endif
            </div>
        </form>

        <section aria-label="已儲存的記憶">
            <ul>
                @forelse ($notes as $note)
                    <li wire:key="note-{{ $note->id }}" class="border-t py-5 last:border-b">
                        <p class="whitespace-pre-line [overflow-wrap:anywhere]">{{ $note->content }}</p>
                        <div class="mt-3 flex justify-end">
                            <div class="flex gap-1">
                                <flux:button size="sm" variant="ghost" wire:click="edit({{ $note->id }})" x-on:click="document.getElementById('note-form').scrollIntoView({ block: 'nearest' })">修改</flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="confirmDelete({{ $note->id }})">刪除</flux:button>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="border-y py-8">
                        <p class="font-medium">還沒有任何記憶</p>
                        <p class="text-muted">先準備上面的面試基本問答，有其他想補充的再寫在這裡。</p>
                    </li>
                @endforelse
            </ul>
        </section>
    </div>

    <flux:modal name="delete-note" class="max-w-md">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">刪除這則記憶？</flux:heading>
                <flux:text class="mt-2">刪除後無法復原，AI 之後也不會再參考它。</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">取消</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="delete">刪除</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
