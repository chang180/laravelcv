@php
    use App\Models\Interview;
    use App\Support\InterviewMode;

    $asksVacancy = $vacancyQuestion !== null;
    $missing = $interview->missingFields();
    $suggestions = $interview->vacancy['fields']
        ? ['這些條件裡，符合哪些、還缺哪些？', '哪一件作品和這個職缺最有關？']
        : ['最近的工作主要負責什麼？', '哪一件作品最能代表目前的能力？為什麼？', '遇過什麼困難的問題，怎麼解決？'];
    $hasAsked = in_array('question', array_column($interview->entries, 'kind'), true);
@endphp

<section class="print-hide mb-12 bg-surface p-5 sm:p-8" aria-labelledby="resume-questions-title" x-data x-on:interview-ended.window="$wire.wrapUp()"
    x-on:interview-moved.window="setTimeout(() => (($event.detail.target === 'entry' && [...$root.querySelectorAll('[data-entry]')].at(-1)) || $root).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }), 50)">
    @if ($endedId)
        <h2 id="resume-questions-title" class="text-2xl font-bold">謝謝，今天的內容已經留給本人了</h2>
        <p class="mt-2 max-w-[60ch] text-muted">職缺說明和問答都存好了。下面仍然可以繼續看履歷與作品。</p>
        <div class="mt-5"><flux:button wire:click="startOver">開始新的訪談</flux:button></div>
    @elseif ($isLeaving)
        <h2 id="resume-questions-title" class="text-2xl font-bold">方便的話，留下聯絡方式</h2>
        <p class="mt-2 max-w-[60ch] text-muted">只會給本人看，用來和你進一步聯絡。@if ($replyDays){{ $replyDays }} 天內沒有進一步安排的話，你會收到一封感謝函。@endif</p>
        @include('livewire.partials.interview-contact-form', ['canGoBack' => true])
    @else
        <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
            <h2 id="resume-questions-title" class="text-2xl font-bold">{{ $mode === InterviewMode::VacancyFirst && $missing ? '先聊聊你們的職缺' : '直接問這份履歷' }}</h2>
        </div>
        <p class="mt-2 max-w-[60ch] text-muted">
            {{ $mode === InterviewMode::VacancyFirst && $missing ? 'AI 了解職缺後，就能針對你們的需求回答關於這份履歷的問題。' : 'AI 依履歷與公開的作品回答，並附上出處。' }}職缺說明與問答會留給本人參考。
        </p>

        @if ($asksVacancy && $interview->exists)
            <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-1 text-sm" aria-label="職缺資訊">
                @foreach (Interview::VACANCY_FIELDS as $field => $label)
                    @php($isMissing = in_array($field, $missing, true))
                    <li @class(['flex items-center gap-1.5', 'text-muted' => $isMissing, 'font-medium' => ! $isMissing])>
                        @if ($isMissing)
                            <span class="size-3.5 border" aria-hidden="true"></span>{{ $label }}<span class="sr-only">：還沒說明</span>
                        @else
                            <flux:icon.check variant="micro" class="size-3.5 text-accent" />{{ $label }}<span class="sr-only">：已說明</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="flex flex-col" aria-live="polite">
            @foreach ($interview->entries as $index => $entry)
                <div wire:key="entry-{{ $index }}" data-entry class="mt-6 border-t pt-5">
                    @if ($entry['kind'] === 'vacancy')
                        <h3 class="max-w-[62ch] leading-normal text-pretty text-muted">{{ $entry['question'] }}</h3>
                        <p class="mt-1 line-clamp-6 max-w-[62ch] whitespace-pre-line [overflow-wrap:anywhere]">{{ $entry['answer'] }}</p>
                    @else
                        <h3 class="line-clamp-6 max-w-[62ch] leading-normal font-bold text-pretty whitespace-pre-line [overflow-wrap:anywhere]">{{ $entry['question'] }}</h3>
                        <div class="markdown mt-2 max-w-[62ch]">{{ App\Helpers\MarkdownHelper::toHtml($entry['answer']) }}</div>
                        @php($sources = collect($passages)->only($entry['sources'])->unique(fn ($source) => $source['url'] ?? $source['label']))
                        @if ($sources->isNotEmpty())
                            <p class="mt-4 text-sm text-muted">出處</p>
                            <ul class="mt-1 flex flex-wrap gap-x-5 gap-y-1.5 text-sm">
                                @foreach ($sources as $source)
                                    <li>@if ($source['url'])<a class="text-link" href="{{ $source['url'] }}" @if ($source['isProject']) target="_blank" @endif>{{ $source['label'] }}</a>@else{{ $source['label'] }}@endif</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-4 text-sm text-muted">這個回答沒有對應的履歷內容，請直接向本人確認。</p>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        @if ($limitReached)
            <div class="mt-6 border-t pt-5">
                <p class="max-w-[62ch] text-lg font-bold">{{ $limitReached }}</p>
                @if ($interview->exists)
                    <p class="mt-1 max-w-[60ch] text-muted">只會給本人看，用來和你進一步聯絡。@if ($replyDays){{ $replyDays }} 天內沒有進一步安排的話，你會收到一封感謝函。@endif</p>
                    @include('livewire.partials.interview-contact-form', ['canGoBack' => false])
                @endif
            </div>
        @else
        <form wire:submit="send" class="mt-6 flex flex-col gap-3">
            @if ($asksVacancy)
                <label for="interview-message" class="max-w-[62ch] text-lg font-bold">{{ $vacancyQuestion }}</label>
            @elseif ($interview->vacancy['fields'] && ! $hasAsked)
                <p class="max-w-[62ch] text-lg font-bold">謝謝，已經了解這個職缺。接下來換你提問。</p>
            @endif
            <flux:textarea id="interview-message" wire:model="message" :rows="$asksVacancy && ! $interview->exists ? 5 : 2" :aria-label="$asksVacancy ? null : '想問的問題'" :placeholder="$asksVacancy ? '' : ($hasAsked ? '繼續追問，或換個主題' : '例如：最近負責什麼工作？')" wire:loading.attr="readonly" wire:target="send" x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); $el.form.requestSubmit() }" />
            <flux:error name="message" />
            <div class="flex items-center justify-between gap-4">
                <p class="text-sm text-muted" role="status"><span wire:loading wire:target="send">{{ $asksVacancy ? '正在整理職缺資訊…' : '正在查閱履歷，約需幾秒到半分鐘…' }}</span><span wire:loading.remove wire:target="send">{{ $asksVacancy ? "職缺說明還可以回覆 {$remainingVacancyReplies} 次，之後可以問 {$remainingQuestions} 題" : "還可以問 {$remainingQuestions} 題，共 {$questionLimit} 題" }}</span></p>
                <div class="flex shrink-0 gap-2">
                    @if ($interview->exists)<flux:button variant="ghost" wire:click="end" wire:loading.attr="disabled" wire:target="send">結束訪談</flux:button>@endif
                    @if ($asksVacancy && $mode === InterviewMode::Open)<flux:button variant="ghost" wire:click="skipVacancy">先提問</flux:button>@endif
                    <flux:button type="submit" variant="primary">{{ $asksVacancy ? '送出' : '提問' }}</flux:button>
                </div>
            </div>
        </form>
        @endif

        @if (! $limitReached && ! $asksVacancy && ! $hasAsked)
            <ul class="mt-4" wire:loading.remove wire:target="send">
                @foreach ($suggestions as $suggestion)
                    <li class="border-t"><button type="button" x-on:click="$wire.message = @js($suggestion); $wire.send()" class="w-full cursor-pointer py-3 text-start hover:text-accent">{{ $suggestion }}</button></li>
                @endforeach
                @if (! $interview->vacancy['fields'])
                    <li class="border-t pt-4"><button type="button" wire:click="describeVacancy" class="text-link cursor-pointer font-medium">先介紹你們的職缺，回答會更切題</button></li>
                @endif
            </ul>
        @endif
    @endif
</section>
