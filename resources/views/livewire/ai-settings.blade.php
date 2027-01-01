<x-settings.layout heading="AI 與代理" subheading="讓 AI 幫你維護履歷。「外部代理」從別處連進來修改履歷；「網站使用的 AI 服務」負責站內助理和回答面試官。兩者分開設定。">
    <div class="flex flex-col gap-14">
        <section>
            <h3 class="text-lg font-bold">連結外部代理</h3>
            <p class="mt-1 text-muted">用你在對方那邊的帳號與額度，這裡不需要金鑰。把這個網址加進代理的 MCP 設定，再依畫面登入授權。</p>
            <x-copy-line :text="$endpoint" class="mt-4" />

            <div class="mt-5">
                @foreach ([
                    'Claude（網頁、桌面、手機）' => ['到「設定」的「連接器」，選擇新增自訂連接器，貼上網址後按連線。', null],
                    'ChatGPT 與 Dots' => ['在 ChatGPT 的應用程式或連接器設定新增自訂 MCP，貼上網址，驗證方式選 OAuth。能不能修改資料，取決於你的 ChatGPT 方案。', null],
                    'Grok Bot' => ['在對話中貼上這句話，再按它給的連線按鈕。', "Add the remote MCP server {$endpoint}"],
                    'Claude Code，以及 Orca 裡的 Claude Code' => ['在終端機執行，再用 /mcp 登入。', "claude mcp add --transport http laravelcv {$endpoint}"],
                    'Codex，以及 Orca 裡的 Codex' => ['在終端機依序執行新增與登入（codex mcp login laravelcv）。', "codex mcp add laravelcv --url {$endpoint}"],
                    'Cursor 與其他用戶端' => ['加進 mcp.json 後，依提示登入。', json_encode(['mcpServers' => ['laravelcv' => ['url' => $endpoint]]], JSON_UNESCAPED_SLASHES)],
                ] as $name => [$steps, $command])
                    <details class="border-t last:border-b">
                        <summary class="cursor-pointer py-3 font-medium hover:text-accent">{{ $name }}</summary>
                        <div class="pb-5">
                            <p class="text-muted">{{ $steps }}</p>
                            @if ($command)<x-copy-line :text="$command" class="mt-3" />@endif
                        </div>
                    </details>
                @endforeach
            </div>
            @if (str_ends_with((string) parse_url($endpoint, PHP_URL_HOST), '.test'))
                <p class="mt-3 text-sm text-muted">這是本機網址，只有這台電腦上的代理連得到。Claude 網頁版、ChatGPT、Grok Bot 等雲端代理，要用正式網站的網址。</p>
            @endif

            <h4 class="mt-8 font-bold">已連結的代理</h4>
            <ul class="mt-2">
                @forelse ($connections as $connection)
                    <li wire:key="connection-{{ $connection->id }}" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-t py-3 last:border-b">
                        <div>
                            <p class="font-medium">{{ $connection->client?->name ?? '未知的代理' }}</p>
                            <p class="text-sm text-muted">{{ $connection->last_used_at ? $connection->last_used_at->locale('zh_TW')->diffForHumans().'使用' : '尚未使用' }}</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <flux:switch :checked="$connection->can_write" wire:change="setAgentAccess({{ $connection->id }}, $event.target.checked)" label="可修改" align="left" />
                            <flux:button size="sm" wire:click="disconnectAgent({{ $connection->id }})">中斷</flux:button>
                        </div>
                    </li>
                @empty
                    <li class="border-y py-3 text-muted">還沒有連結任何代理。</li>
                @endforelse
            </ul>
        </section>

        <section id="ai-service" class="scroll-mt-20 border-t-2 border-ink pt-5">
            <h3 class="text-lg font-bold">網站使用的 AI 服務</h3>
            @if ($credential)
                <p class="mt-1 text-muted">使用 {{ $credential->provider->label() }}@if ($credential->hint)，金鑰末四碼 {{ $credential->hint }}@endif</p>
                <form wire:submit="saveModel" class="mt-4 flex flex-wrap items-end gap-3">
                    @if ($models)
                        <div class="w-full sm:w-80">
                            <flux:select wire:model="model" label="模型" description="更換後會開始新的對話。">
                                @foreach ($models as $id => $name)
                                    <flux:select.option :value="$id">{{ $name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:button type="submit" variant="primary">儲存模型</flux:button>
                    @else
                        <p class="me-3">目前的模型：<span class="font-medium">{{ $credential->model }}</span></p>
                        <flux:button wire:click="loadModels">更換模型</flux:button>
                    @endif
                    <flux:button variant="ghost" wire:click="removeCredential">移除{{ $credential->provider === App\Support\Ai\AiProvider::ChatGpt ? '連結' : '金鑰' }}</flux:button>
                </form>
                <flux:error name="model" class="mt-2" />
            @else
                <p class="mt-1 text-muted">站內助理、面試官提問和媒合分析都靠它，由你自己的帳號付費。上面的外部代理不能代替。金鑰會加密保存，只用來呼叫你選的服務，你的履歷內容也只會送到那裡。</p>
                <form wire:submit="saveKey" class="mt-5 flex max-w-xl flex-col gap-5">
                    <flux:radio.group wire:model.live="provider" label="服務">
                        @foreach ($providers as $option)
                            <flux:radio :value="$option->value" :label="$option->label()" />
                        @endforeach
                    </flux:radio.group>
                    <flux:input wire:model="apiKey" type="password" label="API 金鑰" autocomplete="off" />
                    <div class="flex flex-wrap items-center gap-5">
                        <flux:button type="submit" variant="primary">檢查並儲存</flux:button>
                        <a class="text-link text-sm" href="{{ App\Support\Ai\AiProvider::from($provider)->keyUrl() }}" target="_blank" rel="noopener">到哪裡建立金鑰</a>
                    </div>
                </form>

                @if ($canUseChatGptPlan)
                    <div class="mt-8 border-t pt-4">
                        <h4 class="font-bold">使用 ChatGPT 方案額度</h4>
                        <p class="mt-1 text-muted">OpenAI 允許在自己電腦上執行的開源程式，以 ChatGPT 登入並使用方案額度。在專案目錄執行，再依指示登入：</p>
                        <x-copy-line text="php artisan chatgpt:connect {{ auth()->id() }}" class="mt-3" />
                    </div>
                @endif
                <p class="mt-6 text-sm text-muted">Anthropic 不開放第三方網站用 Claude 帳號登入。Claude 訂閱可以用在上面的「連結外部代理」來維護履歷，但回答面試官仍然需要 API 金鑰。</p>
            @endif
        </section>

        <section class="border-t-2 border-ink pt-5">
            <h3 class="text-lg font-bold">個人權杖</h3>
            <p class="mt-1 text-muted">給不支援 OAuth 登入的代理或自動化程式。以 Authorization: Bearer 標頭送出，一年後到期。</p>

            @if ($newToken)
                <div class="mt-4 border-s-3 border-accent ps-4">
                    <p class="font-medium">現在就複製，離開後不會再顯示。</p>
                    <x-copy-line :text="$newToken" class="mt-3" />
                    <div class="mt-3"><flux:button size="sm" wire:click="dismissToken">我已經複製</flux:button></div>
                </div>
            @endif

            <form wire:submit="createToken" class="mt-5 flex max-w-xl flex-col gap-4">
                <flux:input wire:model="tokenName" label="名稱" placeholder="例如：家裡的自動化" />
                <flux:checkbox wire:model="tokenCanWrite" label="允許修改" />
                <div><flux:button type="submit">建立權杖</flux:button></div>
            </form>

            @if ($tokens->isNotEmpty())
                <ul class="mt-6">
                    @foreach ($tokens as $token)
                        <li wire:key="token-{{ $token->id }}" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 border-t py-3 last:border-b">
                            <div>
                                <p class="font-medium">{{ $token->name }}</p>
                                <p class="text-sm text-muted">{{ $token->can(App\Support\AgentAccess::WRITE_SCOPE) ? '可修改' : '唯讀' }}，{{ $token->expires_at->format('Y.m.d') }} 到期</p>
                            </div>
                            <flux:button size="sm" wire:click="revokeToken('{{ $token->id }}')">撤銷</flux:button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-settings.layout>
