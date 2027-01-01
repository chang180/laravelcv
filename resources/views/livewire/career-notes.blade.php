<div>
    <h1 class="text-3xl font-bold">AI 記憶</h1>
    <p class="mt-2 max-w-[62ch] text-muted">沒寫在履歷上、但希望 AI 知道的事：專案的來龍去脈、想怎麼說明轉職、求職的條件。內容會加密保存，只在這一頁顯示，不會出現在公開頁或下載檔，外部代理也讀不到。AI 參考時，內容會送到你自己連接的 AI 服務。</p>

    <div class="mt-10 grid items-start gap-x-16 gap-y-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        <form wire:submit="save" class="flex flex-col gap-6 bg-surface p-5 sm:p-7" id="note-form">
            <h2 class="text-xl font-bold">{{ $editingId ? '修改記憶' : '新增記憶' }}</h2>
            <flux:textarea wire:model="content" label="內容" rows="5" placeholder="例如：金流對帳的專案只有我一個人做，從需求訪談到上線花了三個月。" />
            <flux:radio.group wire:model="canBeTold" label="面試提問時">
                <flux:radio value="0" label="不使用" description="只給站內助理參考，不會送給回答面試官的 AI。" />
                <flux:radio value="1" label="可以用來回答" description="AI 可能把內容說給面試官聽，只放你願意公開的事。" />
            </flux:radio.group>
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
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
                            <p @class(['text-sm', 'font-medium text-accent' => $note->can_be_told, 'text-muted' => ! $note->can_be_told])>{{ $note->can_be_told ? '可以用來回答面試官' : '只給站內助理參考' }}</p>
                            <div class="flex gap-1">
                                <flux:button size="sm" variant="ghost" wire:click="edit({{ $note->id }})" x-on:click="document.getElementById('note-form').scrollIntoView({ block: 'nearest' })">修改</flux:button>
                                <flux:button size="sm" variant="ghost" wire:click="confirmDelete({{ $note->id }})">刪除</flux:button>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="border-y py-8">
                        <p class="font-medium">還沒有任何記憶</p>
                        <p class="text-muted">可以先寫一個面試常被問到、但履歷上沒有交代的問題。</p>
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
