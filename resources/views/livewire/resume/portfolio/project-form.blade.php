<flux:modal name="project-form" variant="flyout" class="w-full max-w-2xl">
    <form wire:submit="saveProject" class="flex flex-col gap-6">
        <flux:heading size="xl">{{ $projectId ? '編輯作品' : '新增作品' }}</flux:heading>

        <flux:input wire:model="title" label="名稱" required />
        <flux:textarea wire:model="summary" label="摘要" description="它是什麼、給誰用，一句話說完。" rows="2" />
        <flux:textarea wire:model="highlights" label="重點" description="每行一點，三到五點。" rows="5" />
        <flux:textarea wire:model="description" label="完整說明" description="可以使用 Markdown。" rows="10" />

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input wire:model="role" label="負責角色" />
            <flux:input wire:model="category" label="類別" />
            <flux:input wire:model="technologies" label="技術" description="用頓號或逗號分隔。" />
            <flux:input wire:model="tags" label="標籤" description="用頓號或逗號分隔。" />
            <flux:input wire:model="url" type="url" label="網址" />
            <flux:input wire:model="github_url" type="url" label="原始碼網址" />
            <flux:input wire:model="completion_date" type="date" label="完成日期" />
        </div>

        <flux:field>
            <flux:label>圖片</flux:label>
            @if ($thumbnail?->isPreviewable() || $existingThumbnail)
                <img src="{{ $thumbnail ? $thumbnail->temporaryUrl() : $existingThumbnail }}" alt="目前的作品圖片" class="aspect-16/10 w-full max-w-sm border object-cover object-top">
                <div><flux:button size="sm" variant="ghost" wire:click="clearThumbnail">移除圖片</flux:button></div>
            @endif
            <input type="file" wire:model="thumbnail" accept="image/jpeg,image/png,image/webp" class="text-sm file:me-3 file:cursor-pointer file:border file:bg-surface file:px-3 file:py-1.5 file:font-medium">
            <flux:description>JPG、PNG 或 WebP，2 MB 以內，建議 16:10。</flux:description>
            <flux:error name="thumbnail" />
        </flux:field>

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:select wire:model.live="media_type" label="影片或音訊">
                <flux:select.option value="">沒有</flux:select.option>
                @foreach (App\Models\Project::MEDIA_TYPES as $value => $label)
                    <flux:select.option :$value>{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            @if ($media_type)
                <flux:input wire:model="media_url" type="url" label="媒體網址" />
            @endif
        </div>

        <div class="flex flex-col gap-4">
            <flux:switch wire:model="is_published" label="公開顯示" align="left" />
            <flux:switch wire:model="is_featured" label="精選，在作品集最上方放大顯示" align="left" />
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">取消</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="thumbnail,saveProject">儲存作品</flux:button>
        </div>
    </form>
</flux:modal>
