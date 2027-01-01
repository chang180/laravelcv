<?php

namespace App\Livewire;

use App\Models\InterviewLink;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Temporary links that let a recruiter, or their AI, read and question the résumé without signing in.
 */
class InterviewLinks extends Component
{
    public const DAYS = [1, 3, 7, 14, 30];

    public string $label = '';

    public int $days = 7;

    public bool $showsAnswers = true;

    #[Locked]
    public ?int $revokingId = null;

    /**
     * Someone opened a link (see CareerChanged); rendering again is enough.
     */
    #[On('career-changed')]
    public function catchUp(): void {}

    public function create(): void
    {
        $this->label = trim($this->label);
        $this->validate([
            'label' => 'nullable|string|max:60',
            'days' => ['required', Rule::in(self::DAYS)],
        ], ['label.max' => '請在 60 字以內。']);

        if ($this->user()->missingInterviewTopics() !== []) {
            $this->addError('label', '請先準備好面試基本問答的必答題。');

            return;
        }

        if ($this->user()->interviewLinks()->count() >= InterviewLink::MAX_PER_USER) {
            $this->addError('label', '最多保留 '.InterviewLink::MAX_PER_USER.' 個連結，請先撤銷用不到的。');

            return;
        }

        $this->user()->interviewLinks()->create([
            'label' => $this->label ?: null,
            'shows_answers' => $this->showsAnswers,
            'expires_at' => now()->addDays($this->days),
        ]);
        $this->reset('label');
        Flux::toast('連結建立好了，複製後傳給對方', variant: 'success');
    }

    public function confirmRevoke(int $linkId): void
    {
        $this->revokingId = $this->link($linkId)->id;
        Flux::modal('revoke-link')->show();
    }

    public function revoke(): void
    {
        $this->link((int) $this->revokingId)->delete();
        $this->revokingId = null;
        Flux::modal('revoke-link')->close();
        Flux::toast('已撤銷，這個連結不能再用了', variant: 'success');
    }

    public function render(): View
    {
        return view('livewire.interview-links', [
            'links' => $this->user()->interviewLinks()->withCount('interviews')->latest('id')->get(),
            'missingTopics' => count($this->user()->missingInterviewTopics()),
        ]);
    }

    private function link(int $linkId): InterviewLink
    {
        return $this->user()->interviewLinks()->findOrFail($linkId);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
