@php
    use App\Models\Interview;
    use App\Support\InterviewMode;

    $statuses = ['met' => '符合', 'partial' => '部分符合', 'missing' => '履歷沒有提到'];
@endphp

<div>
    <h1 class="text-3xl font-bold">訪談記錄</h1>
    <p class="mt-2 max-w-[62ch] text-muted">傳連結給對方，或在面試時打開<a href="{{ route('resume.public', $user->resume->slug) }}" target="_blank" class="text-link">你的公開履歷</a>，讓對方提問。問答、職缺和媒合分析都會留在這裡，只有你看得到。</p>

    <div class="mt-8 border-t-2 border-ink pt-6"><livewire:interview-links /></div>

    <h2 class="mt-16 border-t-2 border-ink pt-6 text-2xl font-bold">提問設定</h2>
    @if (! $hasAi)
        <div class="mt-8 max-w-2xl border-t-2 border-ink pt-5">
            <h2 class="text-xl font-bold">先設定網站使用的 AI 服務</h2>
            <p class="mt-2 text-muted">面試官在你的網站上提問，所以網站要能自己呼叫 AI，需要一組 API 金鑰，DeepSeek、Claude、OpenAI 等都可以。在 Claude 或 ChatGPT 加入的連接器是讓它們來修改履歷，不能用來回答提問。設定之前，公開履歷上不會出現提問區。</p>
            <div class="mt-5"><flux:button variant="primary" :href="route('settings.ai').'#ai-service'" wire:navigate>設定 AI 服務</flux:button></div>
        </div>
    @else
        @if ($missingTopics && $mode !== InterviewMode::Off->value)
            <div class="mt-8 max-w-2xl border-t-2 border-ink pt-5">
                <h2 class="text-xl font-bold">先準備面試基本問答</h2>
                <p class="mt-2 text-muted">自我介紹、代表作品、換工作的原因這類問題，面試官幾乎都會問。還有 {{ $missingTopics }} 題必答沒準備，寫好之後提問區才會開放。</p>
                <div class="mt-5"><flux:button variant="primary" :href="route('notes')" wire:navigate>準備問答</flux:button></div>
            </div>
        @endif
        <div class="mt-8 max-w-2xl">
            <flux:radio.group wire:model.live="mode" label="提問區" description="出現在你傳出去的連結裡。公開履歷上只有你登入時才會出現。">
                @foreach (InterviewMode::cases() as $option)
                    <flux:radio :value="$option->value" :label="$option->label()" :description="$option->description()" />
                @endforeach
            </flux:radio.group>
            <div class="mt-8 max-w-xs">
                <flux:select wire:model.live="questionsPerInterview" label="每次訪談最多回答" description="同一個連結的人和 AI 共用這個題數。避免對話長到 AI 處理不了。對方會看到還剩幾題，用完後會請對方留下聯絡方式。職缺說明另外計算，最多 10 次。">
                    @foreach (App\Livewire\Interviews::QUESTION_LIMITS as $limit)
                        <flux:select.option :value="$limit">{{ $limit }} 題</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="mt-8 max-w-xs">
                <flux:select wire:model.live="thanksAfterDays" label="沒有聯絡對方時，代寄感謝函" description="對方留下信箱後，過了這段時間還沒標記為已聯絡，網站會代你寄出。">
                    <flux:select.option value="">不寄</flux:select.option>
                    @foreach (App\Livewire\Interviews::THANKS_DAYS as $days)
                        <flux:select.option :value="$days">{{ $days === 7 ? '1 週後' : ($days === 14 ? '2 週後' : $days.' 天後') }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            @if (! $user->resume->is_public && $mode !== InterviewMode::Off->value)
                <p class="mt-4 border-s-3 border-accent ps-3">你的履歷目前沒有公開，要先在<a href="{{ route('resume.dashboard') }}" wire:navigate class="text-link">總覽</a>公開，才能打開提問區。</p>
            @endif
        </div>
    @endif

    <h2 class="mt-16 text-2xl font-bold">記錄</h2>
    <ul class="mt-5">
        @forelse ($interviews as $interview)
            @php
                $fields = $interview->vacancy['fields'];
                $percent = $interview->matchPercent();
                $counts = array_count_values(array_column($interview->assessment['requirements'] ?? [], 'status'));
                $talk = collect($interview->entries)->groupBy('kind');
            @endphp
            <li wire:key="interview-{{ $interview->id }}" class="border-t-2 border-ink">
                <details wire:ignore.self>
                    <summary class="grid cursor-pointer list-none items-baseline gap-x-8 gap-y-1 py-5 hover:text-accent sm:grid-cols-[6rem_minmax(0,1fr)_auto]">
                        <span class="text-3xl font-bold tabular-nums">{{ $percent === null ? '–' : $percent.'%' }}</span>
                        <span>
                            <span class="block text-xl font-bold">{{ implode('，', array_filter([$fields['company'] ?? null, $fields['position'] ?? null])) ?: '沒有說明職缺' }}</span>
                            <span class="text-sm text-muted">
                                @if ($interview->link){{ $interview->link->name() }}{{ $interview->is_by_agent ? '，由對方的 AI 提問' : '' }}｜@elseif ($interview->is_by_agent)由對方的 AI 提問｜@endif
                                @if ($percent !== null)
                                    職缺要求 {{ array_sum($counts) }} 項：符合 {{ $counts['met'] ?? 0 }}，部分符合 {{ $counts['partial'] ?? 0 }}，沒有提到 {{ $counts['missing'] ?? 0 }}
                                @else
                                    還沒有媒合分析
                                @endif
                            </span>
                        </span>
                        <span class="text-sm text-muted tabular-nums">{{ $interview->created_at->timezone('Asia/Taipei')->format('Y.m.d H:i') }}@if (! $interview->ended_at && ! $interview->is_by_agent)，中途離開@elseif ($interview->contact && ! $interview->replied_at && ! $interview->thanked_at)<span class="font-bold text-accent">，等你聯絡</span>@endif</span>
                    </summary>

                    <div class="grid gap-x-16 gap-y-10 pt-3 pb-10 lg:grid-cols-2">
                        <div class="flex flex-col gap-8">
                            @if ($interview->contact)
                                <section>
                                    <h2 class="text-lg font-bold">聯絡對方</h2>
                                    <p class="mt-2 [overflow-wrap:anywhere]">{{ $interview->contact['name'] }} <a class="text-link" href="mailto:{{ $interview->contact['email'] }}?subject={{ rawurlencode('關於先前的訪談') }}">{{ $interview->contact['email'] }}</a></p>
                                    <p class="text-sm text-muted">
                                        @if ($interview->thanked_at)
                                            已在 {{ $interview->thanked_at->timezone('Asia/Taipei')->format('Y.m.d') }} 寄出感謝函
                                        @elseif ($interview->replied_at)
                                            已聯絡，不會寄感謝函
                                        @elseif ($interview->thanks_due_at?->isFuture())
                                            {{ $interview->thanks_due_at->timezone('Asia/Taipei')->format('Y.m.d H:i') }} 之後會寄出感謝函
                                        @else
                                            還沒聯絡
                                        @endif
                                    </p>
                                    @if (! $interview->thanked_at)
                                        <div class="mt-3"><flux:button size="sm" wire:click="toggleReplied({{ $interview->id }})">{{ $interview->replied_at ? '改回未聯絡' : '標記為已聯絡' }}</flux:button></div>
                                    @endif
                                </section>
                            @endif
                            @if ($interview->assessment)
                                <section>
                                    <h2 class="text-lg font-bold">重點</h2>
                                    <p class="mt-2">{{ $interview->assessment['summary'] }}</p>
                                </section>
                                <section>
                                    <h2 class="text-lg font-bold">逐項比對</h2>
                                    <ul class="mt-2">
                                        @foreach ($interview->assessment['requirements'] as $requirement)
                                            <li class="border-t py-3">
                                                <div class="flex items-baseline justify-between gap-6">
                                                    <p class="font-medium">{{ $requirement['text'] }}</p>
                                                    <p @class(['shrink-0 text-sm', 'font-bold' => $requirement['status'] === 'met', 'text-muted' => $requirement['status'] === 'partial', 'font-bold text-accent' => $requirement['status'] === 'missing'])>{{ $statuses[$requirement['status']] }}</p>
                                                </div>
                                                @if ($requirement['evidence'])<p class="text-sm text-muted">{{ $requirement['evidence'] }}</p>@endif
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="mt-2 text-sm text-muted">百分比依項數計算，部分符合算半項。項目由 AI 整理，請自行判斷輕重。</p>
                                </section>
                                @foreach (['terms' => '和你的條件比對', 'prepare' => '接下來可以準備'] as $key => $title)
                                    @if ($interview->assessment[$key])
                                        <section>
                                            <h2 class="text-lg font-bold">{{ $title }}</h2>
                                            <ul class="mt-2 flex list-[square] flex-col gap-1.5 ps-5 marker:text-accent">
                                                @foreach ($interview->assessment[$key] as $line)<li>{{ $line }}</li>@endforeach
                                            </ul>
                                        </section>
                                    @endif
                                @endforeach
                            @endif
                            <div class="flex flex-wrap gap-2">
                                @if ($fields && $hasAi)<flux:button size="sm" wire:click="assess({{ $interview->id }})">{{ $interview->assessment ? '重新分析' : '分析媒合程度' }}</flux:button>@endif
                                @if ($talk->has('question') && $hasAi && $user->ai_edits_notes)<flux:button size="sm" :href="route('assistant', ['interview' => $interview->id])" wire:navigate>請助理補強這些回答</flux:button>@endif
                                <flux:button size="sm" variant="ghost" wire:click="confirmDelete({{ $interview->id }})">刪除記錄</flux:button>
                            </div>
                        </div>

                        <div class="flex flex-col gap-8">
                            @if ($fields)
                                <section>
                                    <h2 class="text-lg font-bold">職缺</h2>
                                    <dl class="mt-2">
                                        @foreach (Interview::VACANCY_FIELDS as $field => $label)
                                            <div class="border-t py-3">
                                                <dt class="text-sm text-muted">{{ $label }}</dt>
                                                <dd class="whitespace-pre-line [overflow-wrap:anywhere]">{{ $fields[$field] ?? (in_array($field, $interview->vacancy['declined'], true) ? '不便透露' : '沒有說明') }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </section>
                            @endif
                            @foreach (['question' => '對方的提問', 'vacancy' => '職缺說明原文'] as $kind => $title)
                                @if ($talk->has($kind))
                                    <section>
                                        <h2 class="text-lg font-bold">{{ $title }}</h2>
                                        @foreach ($talk[$kind] as $entry)
                                            <div class="mt-2 border-t pt-3">
                                                <p class="font-medium whitespace-pre-line [overflow-wrap:anywhere]">{{ $entry['question'] }}</p>
                                                @if ($kind === 'question')
                                                    <div class="markdown mt-1 text-muted">{{ App\Helpers\MarkdownHelper::toHtml($entry['answer']) }}</div>
                                                @else
                                                    <p class="mt-1 whitespace-pre-line text-muted [overflow-wrap:anywhere]">{{ $entry['answer'] }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </section>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </details>
            </li>
        @empty
            <li class="border-y py-8">
                <p class="font-medium">還沒有訪談記錄</p>
                <p class="text-muted">可以先自己扮演面試官試一次，之後再刪除記錄。</p>
            </li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $interviews->links() }}</div>

    <flux:modal name="delete-interview" class="max-w-md">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">刪除這筆訪談記錄？</flux:heading>
                <flux:text class="mt-2">問答、職缺說明和媒合分析都會刪除，無法復原。</flux:text>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">取消</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="delete">刪除</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
