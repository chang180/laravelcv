<div>
    <div class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-3">
        <h1 class="text-3xl font-bold">編輯履歷</h1>
        @if ($user->resume->is_public)
            <a class="text-link text-sm" href="{{ route('resume.public', $user->resume->slug) }}" target="_blank">開啟公開頁面</a>
        @else
            <p class="text-sm text-muted">履歷目前未公開，只有你看得到。</p>
        @endif
    </div>

    <nav class="mt-6 flex flex-wrap gap-x-6 border-b" aria-label="履歷段落">
        @foreach (self::TABS as $tab => $label)
            <button
                type="button"
                wire:click="$set('currentTab', '{{ $tab }}')"
                @if ($currentTab === $tab) aria-current="true" @endif
                class="-mb-px cursor-pointer border-b-3 border-transparent py-2.5 text-muted hover:text-ink aria-[current=true]:border-accent aria-[current=true]:font-semibold aria-[current=true]:text-ink"
            >{{ $label }}</button>
        @endforeach
    </nav>

    <div class="mt-8 grid items-start gap-x-12 gap-y-14 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="min-w-0">
            @if ($currentTab === 'basic')
                <form wire:submit="updateBasicInfo" x-data x-on:input.debounce.1500ms="$wire.autoSaveBasicInfo()" class="flex flex-col gap-6">
                    <flux:input wire:model.live.debounce.400ms="title" label="標題" description="顯示在履歷最上方，留空就顯示姓名。" />
                    <flux:input wire:model.live.debounce.400ms="headline" label="專業定位" description="一句話說明你做什麼，例如職稱和主要技術。" />
                    <flux:textarea wire:model.live.debounce.400ms="summary" label="簡介" description="可以使用 Markdown。" rows="9" />

                    <flux:radio.group wire:model.live="template" x-on:change="$wire.autoSaveBasicInfo()" label="版型">
                        @foreach (App\Support\ResumeTemplates::all() as $option)
                            <flux:radio :value="$option['key']" :label="$option['name']" :description="$option['description']" />
                        @endforeach
                    </flux:radio.group>

                    <fieldset class="flex flex-col gap-5 border-t-2 border-ink pt-4">
                        <legend class="sr-only">公開的聯絡方式</legend>
                        <div>
                            <h2 class="font-bold" aria-hidden="true">公開的聯絡方式</h2>
                            <p class="text-sm text-muted">填寫的項目會顯示在公開履歷上，留空就不顯示。</p>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <flux:input wire:model.live.debounce.400ms="contact.location" label="所在地" />
                            <flux:input wire:model.live.debounce.400ms="contact.email" type="email" label="聯絡信箱" />
                            <flux:input wire:model.live.debounce.400ms="contact.github" type="url" label="GitHub" placeholder="https://github.com/…" />
                            <flux:input wire:model.live.debounce.400ms="contact.cake" type="url" label="Cake 履歷" placeholder="https://www.cake.me/…" />
                            <flux:input wire:model.live.debounce.400ms="contact.linkedin" type="url" label="LinkedIn" placeholder="https://www.linkedin.com/in/…" />
                            <flux:input wire:model.live.debounce.400ms="contact.website" type="url" label="個人網站" placeholder="https://…" />
                        </div>
                    </fieldset>

                    <div class="flex items-center gap-4">
                        <flux:button type="submit" variant="primary">儲存</flux:button>
                        <p class="text-sm text-muted" x-data="{ saved: false }" x-on:auto-saved.window="saved = true; setTimeout(() => saved = false, 2500)">
                            <span x-show="! saved">停止輸入後會自動儲存。</span>
                            <span x-show="saved" x-cloak role="status">已自動儲存</span>
                        </p>
                    </div>
                </form>
            @elseif ($currentTab === 'experience')
                <form wire:submit="updateExperience" class="flex flex-col gap-10">
                    <div><flux:button wire:click="addExperience" icon="plus">新增工作經驗</flux:button></div>
                    @foreach ($experience as $index => $entry)
                        <fieldset wire:key="experience-{{ $entry['id'] ?? 'new-'.$index }}" class="flex flex-col gap-5 border-t-2 border-ink pt-4">
                            <div class="flex items-center justify-between">
                                <legend class="contents font-bold">工作經驗 #{{ $index + 1 }}</legend>
                                <flux:button wire:click="removeEntry('experience', {{ $index }})" variant="ghost" size="sm">移除</flux:button>
                            </div>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <flux:input wire:model.live.debounce.400ms="experience.{{ $index }}.company" label="公司" required />
                                <flux:input wire:model.live.debounce.400ms="experience.{{ $index }}.position" label="職稱" required />
                                <flux:input wire:model.live="experience.{{ $index }}.start_date" type="date" label="開始日期" required />
                                <flux:input wire:model.live="experience.{{ $index }}.end_date" type="date" label="結束日期" :disabled="(bool) $entry['current']" />
                            </div>
                            <flux:checkbox wire:model.live="experience.{{ $index }}.current" label="目前在職" />
                            <flux:textarea wire:model="experience.{{ $index }}.description" label="工作描述" description="描述您的工作內容、主要職責與成果。可以使用 Markdown。" rows="8" />
                            <flux:input wire:model.live.debounce.400ms="experience.{{ $index }}.technologies" label="使用技術" description="用頓號或逗號分隔。" />
                        </fieldset>
                    @endforeach
                    <div><flux:button type="submit" variant="primary">儲存工作經驗</flux:button></div>
                </form>
            @elseif ($currentTab === 'skills')
                <form wire:submit="updateSkills" class="flex flex-col gap-6">
                    <p class="text-muted">把技能分組，例如後端、資料庫、工具。每組用頓號或逗號分隔。</p>
                    @foreach ($skills as $index => $group)
                        <div wire:key="skill-{{ $index }}" class="grid items-end gap-3 border-t pt-4 sm:grid-cols-[10rem_minmax(0,1fr)_auto]">
                            <flux:input wire:model.live.debounce.400ms="skills.{{ $index }}.name" label="分組名稱" />
                            <flux:input wire:model.live.debounce.400ms="skills.{{ $index }}.items" label="技能" />
                            <flux:button wire:click="removeEntry('skills', {{ $index }})" variant="ghost">移除</flux:button>
                        </div>
                    @endforeach
                    <div class="flex gap-3">
                        <flux:button type="submit" variant="primary">儲存技能</flux:button>
                        <flux:button wire:click="addSkillGroup" icon="plus">新增分組</flux:button>
                    </div>
                </form>
            @elseif ($currentTab === 'background')
                <div class="flex flex-col gap-14">
                    <form wire:submit="updateEducation" class="flex flex-col gap-6">
                        <h2 class="text-xl font-bold">學歷</h2>
                        @foreach ($education as $index => $entry)
                            <div wire:key="education-{{ $index }}" class="grid gap-4 border-t pt-4 sm:grid-cols-2">
                                <flux:input wire:model.live.debounce.400ms="education.{{ $index }}.school" label="學校" />
                                <flux:input wire:model.live.debounce.400ms="education.{{ $index }}.field" label="科系" />
                                <flux:input wire:model.live.debounce.400ms="education.{{ $index }}.degree" label="學位" />
                                <div class="grid grid-cols-2 gap-4">
                                    <flux:input wire:model.live="education.{{ $index }}.start_date" type="date" label="開始日期" />
                                    <flux:input wire:model.live="education.{{ $index }}.end_date" type="date" label="結束日期" />
                                </div>
                                <div class="sm:col-span-2"><flux:textarea wire:model.live.debounce.400ms="education.{{ $index }}.description" label="補充說明" rows="2" /></div>
                                <div><flux:button wire:click="removeEntry('education', {{ $index }})" variant="ghost" size="sm">移除</flux:button></div>
                            </div>
                        @endforeach
                        <div class="flex gap-3">
                            <flux:button type="submit" variant="primary">儲存學歷</flux:button>
                            <flux:button wire:click="addEducation" icon="plus">新增學歷</flux:button>
                        </div>
                    </form>

                    <form wire:submit="updateCertifications" class="flex flex-col gap-6">
                        <h2 class="text-xl font-bold">證照</h2>
                        @foreach ($certifications as $index => $entry)
                            <div wire:key="certification-{{ $index }}" class="grid gap-4 border-t pt-4 sm:grid-cols-2">
                                <flux:input wire:model.live.debounce.400ms="certifications.{{ $index }}.name" label="證照名稱" />
                                <flux:input wire:model.live.debounce.400ms="certifications.{{ $index }}.issuer" label="發證單位" />
                                <flux:input wire:model.live="certifications.{{ $index }}.issued_at" type="date" label="取得日期" />
                                <flux:input wire:model.live.debounce.400ms="certifications.{{ $index }}.url" type="url" label="證照網址" />
                                <div><flux:button wire:click="removeEntry('certifications', {{ $index }})" variant="ghost" size="sm">移除</flux:button></div>
                            </div>
                        @endforeach
                        <div class="flex gap-3">
                            <flux:button type="submit" variant="primary">儲存證照</flux:button>
                            <flux:button wire:click="addCertification" icon="plus">新增證照</flux:button>
                        </div>
                    </form>

                    <form wire:submit="updateLanguages" class="flex flex-col gap-6">
                        <h2 class="text-xl font-bold">語言能力</h2>
                        @foreach ($languages as $index => $entry)
                            <div wire:key="language-{{ $index }}" class="grid items-end gap-3 border-t pt-4 sm:grid-cols-[1fr_1fr_auto]">
                                <flux:input wire:model.live.debounce.400ms="languages.{{ $index }}.name" label="語言" />
                                <flux:input wire:model.live.debounce.400ms="languages.{{ $index }}.level" label="程度" placeholder="例如：流利" />
                                <flux:button wire:click="removeEntry('languages', {{ $index }})" variant="ghost">移除</flux:button>
                            </div>
                        @endforeach
                        <div class="flex gap-3">
                            <flux:button type="submit" variant="primary">儲存語言能力</flux:button>
                            <flux:button wire:click="addLanguage" icon="plus">新增語言</flux:button>
                        </div>
                    </form>
                </div>
            @else
                <p class="text-muted">每次儲存都會留下版本，包含履歷與作品集。還原時，之後新增的作品會改為不公開，不會刪除。</p>
                <ul class="mt-6">
                    @foreach ($this->versions as ['version' => $version, 'changes' => $changes, 'summary' => $summary])
                        <li wire:key="version-{{ $version->id }}" class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-6 border-t py-3">
                            <div>
                                <p class="line-clamp-3 font-medium">{{ $summary }}</p>
                                <p class="text-sm text-muted tabular-nums">{{ $version->created_at->timezone('Asia/Taipei')->format('Y.m.d H:i') }}@if ($changes)，{{ $version->label() }}@endif</p>
                            </div>
                            @if ($loop->first)
                                <span class="text-sm text-muted">目前版本</span>
                            @else
                                <flux:button size="sm" wire:click="restoreVersion({{ $version->id }})" aria-label="還原到 {{ $version->created_at->timezone('Asia/Taipei')->format('Y.m.d H:i') }} 的版本">還原</flux:button>
                            @endif
                            @if ($changes)
                                <details class="col-span-2 mt-1">
                                    <summary class="w-fit cursor-pointer text-sm text-muted hover:text-ink">查看差異</summary>
                                    <div class="mt-3 flex flex-col gap-5 bg-surface p-4 text-sm">
                                        @foreach ($changes as $change)
                                            <x-career-change :$change class="first:border-t-0 first:pt-0" />
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </li>
                    @endforeach
                    @if ($this->versions->isEmpty())
                        <li class="border-t py-4 text-muted">還沒有版本紀錄。</li>
                    @endif
                </ul>
            @endif
        </div>

        <aside class="min-w-0 xl:sticky xl:top-6" aria-label="即時預覽">
            <div class="flex items-baseline justify-between">
                <h2 class="font-bold">即時預覽</h2>
            </div>
            <div class="mt-3 border p-6 text-sm xl:max-h-[calc(100vh-7rem)] xl:overflow-y-auto" tabindex="0">
                <x-resume.sheet :data="$preview" :$user :link="false" />
            </div>
        </aside>
    </div>
</div>
