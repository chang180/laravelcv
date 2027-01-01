<?php

namespace App\Livewire;

use App\Models\Interview;
use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\VacancyAnalyst;
use App\Support\InterviewMode;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Who asked what, and how the vacancy compares with the résumé. Only the owner sees this.
 */
#[Layout('components.layouts.app', ['title' => '訪談記錄'])]
class Interviews extends Component
{
    use WithPagination;

    public const QUESTION_LIMITS = [10, 20, 30, 50];

    public const THANKS_DAYS = [3, 7, 14, 30];

    public string $mode = '';

    public int $questionsPerInterview = 20;

    public string $thanksAfterDays = '';

    #[Locked]
    public ?int $deletingId = null;

    public function mount(): void
    {
        $this->mode = $this->user()->interview_mode->value;
        $this->questionsPerInterview = $this->user()->questions_per_interview;
        $this->thanksAfterDays = (string) $this->user()->thanks_after_days;
    }

    /**
     * A recruiter did something (see CareerChanged); rendering again is enough.
     */
    #[On('career-changed')]
    public function catchUp(): void {}

    public function updatedMode(): void
    {
        $this->validate(['mode' => ['required', Rule::enum(InterviewMode::class)]]);
        $this->user()->update(['interview_mode' => $this->mode]);
        Flux::toast('已儲存', variant: 'success');
    }

    public function updatedQuestionsPerInterview(): void
    {
        $this->validate(['questionsPerInterview' => ['required', Rule::in(self::QUESTION_LIMITS)]]);
        $this->user()->update(['questions_per_interview' => $this->questionsPerInterview]);
        Flux::toast('已儲存', variant: 'success');
    }

    public function updatedThanksAfterDays(): void
    {
        $this->validate(['thanksAfterDays' => ['nullable', Rule::in(self::THANKS_DAYS)]]);
        $this->user()->update(['thanks_after_days' => $this->thanksAfterDays === '' ? null : (int) $this->thanksAfterDays]);
        Flux::toast('已儲存，之後的訪談會照這個設定', variant: 'success');
    }

    public function toggleReplied(int $interviewId): void
    {
        $interview = $this->interview($interviewId);
        $interview->update(['replied_at' => $interview->replied_at ? null : now()]);
    }

    public function assess(int $interviewId): void
    {
        $interview = $this->interview($interviewId);

        if ($interview->vacancy['fields'] === []) {
            return;
        }

        set_time_limit(180);

        try {
            (new VacancyAnalyst($this->user()))->assess($interview);
        } catch (AiException $exception) {
            Flux::toast($exception->getMessage(), variant: 'danger');
        }
    }

    public function confirmDelete(int $interviewId): void
    {
        $this->deletingId = $this->interview($interviewId)->id;
        Flux::modal('delete-interview')->show();
    }

    public function delete(): void
    {
        $this->interview((int) $this->deletingId)->delete();
        $this->deletingId = null;
        Flux::modal('delete-interview')->close();
        Flux::toast('已刪除', variant: 'success');
    }

    public function render(): View
    {
        return view('livewire.interviews', [
            'user' => $this->user(),
            'missingTopics' => count($this->user()->missingInterviewTopics()),
            'hasAi' => $this->user()->aiCredential()->exists(),
            'interviews' => $this->user()->interviews()->with('link')->latest('id')->paginate(20),
        ]);
    }

    private function interview(int $interviewId): Interview
    {
        return $this->user()->interviews()->findOrFail($interviewId);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
