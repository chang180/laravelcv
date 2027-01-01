@php
    use App\Models\CareerNote;
    use App\Support\InterviewTopic;
@endphp

<section aria-labelledby="interview-answers-title"
    x-data
    x-on:answer-saved.window="
        document.getElementById('topic-' + $event.detail.topic).open = false;
        const next = $event.detail.next && document.getElementById('topic-' + $event.detail.next);
        if (next) { next.open = true; next.scrollIntoView({ block: 'nearest' }); }
    ">
    <h2 id="interview-answers-title" class="text-2xl font-bold">面試基本問答</h2>
    <p class="mt-2 max-w-[62ch] text-muted">用自己的經驗先寫好答案，AI 才能照你的意思回答面試官，不會只說「履歷沒有提到」。必答的 {{ count(InterviewTopic::required()) }} 題準備好之後，提問區才會開放。</p>
    <p class="mt-4 font-medium" role="status">
        @if ($missing)
            必答還有 {{ count($missing) }} 題
        @else
            必答都準備好了。<a href="{{ route('interviews') }}" wire:navigate class="text-link">查看提問區設定</a>
        @endif
    </p>

    <div class="mt-5 border-b">
        @foreach (InterviewTopic::cases() as $topic)
            @php
                $note = $prepared[$topic->value] ?? null;
                $templates = $topic->templates();
            @endphp
            <details id="topic-{{ $topic->value }}" wire:key="topic-{{ $topic->value }}" wire:ignore.self class="border-t">
                <summary class="flex cursor-pointer list-none flex-wrap items-baseline justify-between gap-x-6 gap-y-1 py-4 hover:text-accent">
                    <span class="text-lg font-bold">{{ $topic->question() }}</span>
                    <span @class(['text-sm', 'text-muted' => $note || ! $topic->isRequired(), 'font-medium text-accent' => ! $note && $topic->isRequired()])>{{ $note ? '已準備' : ($topic->isRequired() ? '必答，還沒準備' : '選答') }}</span>
                </summary>

                <form wire:submit="save('{{ $topic->value }}')" class="grid gap-x-12 gap-y-6 pt-1 pb-8 lg:grid-cols-[minmax(0,7fr)_minmax(0,4fr)]"
                    x-data="{
                        text: $wire.entangle('answers.{{ $topic->value }}'),
                        templates: @js(array_values($templates)),
                        use(index) {
                            const own = this.text.trim();
                            this.text = own === '' || this.templates.includes(own) ? this.templates[index] : own + '\n\n' + this.templates[index];
                            this.$nextTick(() => this.$refs.answer.querySelector('textarea').focus());
                        },
                        askAssistant() {
                            const draft = this.text.trim();
                            sessionStorage.setItem('assistant-message', @js("請幫我準備這一題面試回答，缺什麼先問我：{$topic->question()}") + (draft && ! this.templates.includes(draft) ? '\n\n我目前寫的內容：\n' + draft : ''));
                            Livewire.navigate(@js(route('assistant')));
                        },
                    }">
                    <div class="flex flex-col gap-4" x-ref="answer">
                        <flux:textarea x-model="text" rows="12" label="你的回答" :description="$topic->hint()" />
                        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                            <flux:error name="answers.{{ $topic->value }}" />
                            <p class="ms-auto text-sm text-muted tabular-nums" x-bind:class="[...text].length > {{ CareerNote::MAX_ANSWER_LENGTH }} && 'font-bold text-accent!'"><span x-text="[...text].length">0</span> / {{ CareerNote::MAX_ANSWER_LENGTH }} 字</p>
                        </div>
                        @if (in_array($topic->value, $conflicts, true))
                            <div class="bg-surface p-4" role="status">
                                <p class="font-medium">AI 剛更新了這一題，你還沒儲存的內容保留在上面。</p>
                                <p class="mt-2 text-sm whitespace-pre-line text-muted">{{ $stored[$topic->value] === '' ? '（已清除）' : $stored[$topic->value] }}</p>
                                <flux:button size="sm" class="mt-3" wire:click="useStored('{{ $topic->value }}')">改用 AI 的版本</flux:button>
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            <flux:button type="submit" variant="primary">儲存</flux:button>
                            @if ($hasAssistant)<flux:button variant="ghost" x-on:click="askAssistant()">請助理幫我寫</flux:button>@endif
                        </div>
                    </div>

                    <div>
                        <h3 class="font-bold">參考範本</h3>
                        <p class="mt-1 text-sm text-muted">套用之後，把【】換成你自己的內容。</p>
                        <ul class="mt-3">
                            @foreach ($templates as $name => $template)
                                <li class="border-t py-4">
                                    <div class="flex items-center justify-between gap-4">
                                        <p class="font-medium">{{ $name }}</p>
                                        <flux:button size="sm" x-on:click="use({{ $loop->index }})">套用</flux:button>
                                    </div>
                                    <p class="mt-2 text-sm whitespace-pre-line text-muted">{{ $template }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </form>
            </details>
        @endforeach
    </div>
</section>
