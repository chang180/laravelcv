<?php

namespace App\Livewire;

use App\Models\CareerNote;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Things the AI should know that are not on the résumé. Only shown here.
 */
#[Layout('components.layouts.app', ['title' => 'AI 記憶'])]
class CareerNotes extends Component
{
    public const AGENT_REQUEST = '請用 LaravelCV 的 get_memories 看我還有哪些面試問答沒準備，再用你記得的、我的工作經歷幫我補齊。不確定或不記得的先問我，內容給我看過、我同意後再用 save_memory 存進去。';

    public string $content = '';

    public bool $aiEditsNotes = true;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public function mount(): void
    {
        $this->aiEditsNotes = $this->user()->ai_edits_notes;
    }

    public function updatedAiEditsNotes(): void
    {
        $this->user()->update(['ai_edits_notes' => $this->aiEditsNotes]);
        Flux::toast('已儲存', variant: 'success');
    }

    /**
     * A connected agent saved something (see CareerChanged).
     */
    #[On('career-changed')]
    public function catchUp(): void
    {
        // The note being edited may be gone. Keep the text, which then becomes a new note.
        if ($this->editingId !== null && $this->user()->careerNotes()->whereKey($this->editingId)->doesntExist()) {
            $this->editingId = null;
        }
    }

    public function save(): void
    {
        $this->content = trim($this->content);
        $this->validate([
            'content' => 'required|string|max:'.CareerNote::MAX_LENGTH,
        ], [
            'content.required' => '請先寫下內容。',
            'content.max' => '一則記憶最多 2,000 字，可以拆成幾則。',
        ]);

        $note = $this->editingId ? $this->note($this->editingId) : $this->user()->careerNotes()->make();

        if (! $note->exists && $this->user()->careerNotes()->whereNull('topic')->count() >= CareerNote::MAX_PER_USER) {
            $this->addError('content', '最多可以存 50 則，請先刪除或合併用不到的記憶。');

            return;
        }

        $note->fill(['content' => $this->content])->save();
        $this->cancel();
        Flux::toast('已儲存', variant: 'success');
    }

    public function edit(int $noteId): void
    {
        $note = $this->note($noteId);
        $this->resetValidation();
        $this->editingId = $note->id;
        $this->content = $note->content;
    }

    public function cancel(): void
    {
        $this->reset('content', 'editingId');
        $this->resetValidation();
    }

    public function confirmDelete(int $noteId): void
    {
        $this->deletingId = $this->note($noteId)->id;
        Flux::modal('delete-note')->show();
    }

    public function delete(): void
    {
        $note = $this->note((int) $this->deletingId);

        if ($this->editingId === $note->id) {
            $this->cancel();
        }

        $note->delete();
        $this->deletingId = null;
        Flux::modal('delete-note')->close();
        Flux::toast('已刪除', variant: 'success');
    }

    public function render(): View
    {
        return view('livewire.career-notes', [
            'notes' => $this->user()->careerNotes()->whereNull('topic')->latest('id')->get(),
            'hasNotes' => $this->user()->careerNotes()->exists(),
            'hasAgent' => $this->user()->agentConnections()->exists(),
        ]);
    }

    private function note(int $noteId): CareerNote
    {
        return $this->user()->careerNotes()->whereNull('topic')->findOrFail($noteId);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
