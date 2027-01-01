<?php

namespace App\Livewire;

use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\Assistant as AssistantSession;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'AI 助理'])]
class Assistant extends Component
{
    public string $message = '';

    /**
     * Other pages can hand over a task. It is only filled in; the user decides to send it.
     */
    public function mount(): void
    {
        $questions = $this->user()->interviews()->find((int) request()->query('interview'))?->questions() ?? [];
        $this->message = match (true) {
            $questions !== [] => "面試官問了這些問題。請對照履歷和我的記憶，找出回答還不夠具體的，一題一題問我，再幫我補進記憶：\n- ".implode("\n- ", $questions),
            request()->query('start') === 'answers' => '請一題一題問我，幫我準備面試基本問答。',
            request()->query('start') === 'notes' => '請看過我所有的記憶和面試問答，合併重複的、改掉和履歷不一致的，再告訴我還缺哪些內容。',
            default => '',
        };
    }

    public function send(): void
    {
        $this->validate(['message' => 'required|string|max:20000'], ['message.required' => '請先輸入內容。', 'message.max' => '內容太長，請縮短到 20,000 字以內。']);

        if ($this->session()->conversation()?->status === AssistantSession::Running) {
            return;
        }

        try {
            $this->session()->ask($this->message);
        } catch (AiException $exception) {
            $this->addError('message', $exception->getMessage());

            return;
        }

        $this->message = '';
        $this->dispatch('assistant-continue');
    }

    /**
     * One model call per request, so that long tasks do not hit the server's time limit.
     */
    public function step(): void
    {
        set_time_limit(180);
        $this->session()->step();

        if ($this->session()->conversation()?->status === AssistantSession::Running) {
            $this->dispatch('assistant-continue');
        }
    }

    public function stop(): void
    {
        $this->session()->stop();
    }

    public function retry(): void
    {
        $this->session()->retry();
        $this->dispatch('assistant-continue');
    }

    public function apply(): void
    {
        if ($this->session()->apply()) {
            Flux::toast('變更已套用', variant: 'success');
        } else {
            Flux::toast('內容已在別處修改過，這份草稿不能直接套用。', variant: 'danger');
        }
    }

    public function discard(): void
    {
        $this->session()->discard();
    }

    public function clear(): void
    {
        $this->session()->reset();
    }

    public function render(): View
    {
        $session = $this->session();
        $conversation = $session->conversation();

        return view('livewire.assistant', [
            'credential' => $this->user()->aiCredential()->first(),
            'entries' => $conversation->entries ?? [],
            'isRunning' => $conversation?->status === AssistantSession::Running,
            'changes' => $session->pendingChanges(),
            'isOutdated' => $session->isOutdated(),
        ]);
    }

    private function session(): AssistantSession
    {
        return new AssistantSession($this->user());
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
