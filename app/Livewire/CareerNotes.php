<?php

namespace App\Livewire;

use App\Models\CareerNote;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Things the AI should know that are not on the résumé. Only shown here.
 */
#[Layout('components.layouts.app', ['title' => 'AI 記憶'])]
class CareerNotes extends Component
{
    public string $content = '';

    public string $canBeTold = '0';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public function save(): void
    {
        $this->content = trim($this->content);
        $this->validate([
            'content' => 'required|string|max:'.CareerNote::MAX_LENGTH,
            'canBeTold' => 'required|in:0,1',
        ], [
            'content.required' => '請先寫下內容。',
            'content.max' => '一則記憶最多 2,000 字，可以拆成幾則。',
        ]);

        $note = $this->editingId ? $this->note($this->editingId) : $this->user()->careerNotes()->make();

        if (! $note->exists && $this->user()->careerNotes()->count() >= CareerNote::MAX_PER_USER) {
            $this->addError('content', '最多可以存 50 則，請先刪除或合併用不到的記憶。');

            return;
        }

        $note->fill(['content' => $this->content, 'can_be_told' => $this->canBeTold === '1'])->save();
        $this->cancel();
        Flux::toast('已儲存', variant: 'success');
    }

    public function edit(int $noteId): void
    {
        $note = $this->note($noteId);
        $this->resetValidation();
        $this->editingId = $note->id;
        $this->content = $note->content;
        $this->canBeTold = $note->can_be_told ? '1' : '0';
    }

    public function cancel(): void
    {
        $this->reset('content', 'canBeTold', 'editingId');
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
        return view('livewire.career-notes', ['notes' => $this->user()->careerNotes()->latest('id')->get()]);
    }

    private function note(int $noteId): CareerNote
    {
        return $this->user()->careerNotes()->findOrFail($noteId);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
