<?php

namespace App\Livewire;

use App\Mail\InterviewFinished;
use App\Models\Interview;
use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\Interviewer;
use App\Support\Ai\VacancyAnalyst;
use App\Support\InterviewMode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Lets an interviewer question the résumé while its owner is signed in, after describing the
 * vacancy if the owner wants that. It always uses the signed-in user's own résumé and AI service.
 *
 * Nothing of the owner's private analysis may be rendered here: the interviewer is looking.
 */
class ResumeQuestions extends Component
{
    private const MAX_VACANCY_REPLIES = 10;

    public string $message = '';

    #[Locked]
    public ?int $interviewId = null;

    /** What the AI wants to know about the vacancy; null while the interviewer is the one asking. */
    #[Locked]
    public ?string $vacancyQuestion = null;

    #[Locked]
    public ?int $endedId = null;

    public bool $isLeaving = false;

    public string $contactName = '';

    public string $contactEmail = '';

    public function mount(): void
    {
        if ($this->mode() === InterviewMode::VacancyFirst && ! $this->interview()->isVacancyComplete()) {
            $this->vacancyQuestion = VacancyAnalyst::FIRST_QUESTION;
        }
    }

    public function send(): void
    {
        abort_if($this->mode() === InterviewMode::Off || $this->user()->missingInterviewTopics() !== [], 403);
        $this->validate(['message' => 'required|string|max:12000'], ['message.required' => '請先輸入內容。', 'message.max' => '內容太長，請縮短到 12,000 字以內。']);
        set_time_limit(180);

        $interview = $this->interview();
        $text = trim($this->message);

        if ($this->limitReached($interview) !== null) {
            return;
        }

        try {
            if ($this->isAskingVacancy($interview)) {
                $this->vacancyQuestion = (new VacancyAnalyst($this->user()))->read($interview, $this->vacancyQuestion ?? VacancyAnalyst::FIRST_QUESTION, $text);
            } else {
                $interview->addEntry(['kind' => 'question', ...(new Interviewer($this->user()))->answer($text, $interview)]);
            }
        } catch (AiException $exception) {
            $this->addError('message', $exception->getMessage());

            return;
        }

        $interview->save();
        $this->interviewId = $interview->id;
        $this->message = '';
        $this->dispatch('interview-moved', target: 'entry');
    }

    public function describeVacancy(): void
    {
        $this->resetValidation();
        $this->vacancyQuestion = VacancyAnalyst::FIRST_QUESTION;
    }

    public function skipVacancy(): void
    {
        if ($this->mode() === InterviewMode::Open) {
            $this->resetValidation();
            $this->vacancyQuestion = null;
        }
    }

    /**
     * Ask how the owner can get back to the interviewer before closing.
     */
    public function end(): void
    {
        $this->resetValidation();
        $this->isLeaving = $this->interviewId !== null;
        $this->dispatch('interview-moved', target: 'top');
    }

    public function resume(): void
    {
        $this->resetValidation();
        $this->isLeaving = false;
        $this->dispatch('interview-moved', target: 'entry');
    }

    public function finishWithoutContact(): void
    {
        $this->reset('contactName', 'contactEmail');
        $this->finish();
    }

    public function finish(): void
    {
        $this->validate([
            'contactName' => 'nullable|string|max:60',
            'contactEmail' => 'nullable|required_with:contactName|string|email:rfc|max:255',
        ], ['contactName.*' => '姓名請在 60 字以內。', 'contactEmail.*' => '請填寫正確的電子郵件。']);
        $interview = $this->interview();

        if (! $interview->exists || $interview->ended_at !== null) {
            return;
        }

        $hasContact = $this->contactEmail !== '';
        $days = $this->user()->thanks_after_days;
        $interview->update([
            'ended_at' => now(),
            'contact' => $hasContact ? ['name' => trim($this->contactName), 'email' => $this->contactEmail] : null,
            'thanks_due_at' => $hasContact && $days ? now()->addDays($days) : null,
        ]);
        $this->reset();
        $this->endedId = $interview->id;
        $this->dispatch('interview-ended');
        $this->dispatch('interview-moved', target: 'top');
    }

    /**
     * Runs after the closing message is shown, so that the interviewer does not wait for it.
     */
    public function wrapUp(): void
    {
        $interview = $this->user()->interviews()->find($this->endedId);

        if ($interview === null) {
            return;
        }

        set_time_limit(180);

        if ($interview->assessment === null && $interview->vacancy['fields'] !== []) {
            try {
                (new VacancyAnalyst($this->user()))->assess($interview);
            } catch (AiException) {
                // The owner can run it again from the interview list.
            }
        }

        if ($interview->contact !== null && $interview->notified_at === null) {
            $interview->update(['notified_at' => now()]);

            try {
                Mail::to($this->user())->send(new InterviewFinished($interview));
            } catch (TransportExceptionInterface) {
                $interview->update(['notified_at' => null]);
            }
        }
    }

    public function startOver(): void
    {
        $this->reset();
        $this->mount();
    }

    public function render(): View
    {
        $interview = $this->interview();

        return view('livewire.resume-questions', [
            'mode' => $this->mode(),
            'interview' => $interview,
            'replyDays' => $this->user()->thanks_after_days,
            'limitReached' => $this->limitReached($interview),
            'questionLimit' => $this->user()->questions_per_interview,
            'remainingQuestions' => max(0, $this->user()->questions_per_interview - $interview->countEntries('question')),
            'remainingVacancyReplies' => max(0, self::MAX_VACANCY_REPLIES - $interview->countEntries('vacancy')),
            'passages' => $interview->entries ? (new Interviewer($this->user()))->passages() : [],
        ]);
    }

    /**
     * Keeps an interview within what the AI can take in. Returns what to tell the interviewer at the end.
     */
    private function limitReached(Interview $interview): ?string
    {
        return match (true) {
            $interview->countEntries('question') >= $this->user()->questions_per_interview => '這次訪談的題數已經用完。想進一步了解，歡迎留下聯絡方式，由本人回覆你。',
            $this->isAskingVacancy($interview) && $interview->countEntries('vacancy') >= self::MAX_VACANCY_REPLIES => '職缺說明先到這裡，內容都已經記下來。歡迎留下聯絡方式，由本人回覆你。',
            default => null,
        };
    }

    private function isAskingVacancy(Interview $interview): bool
    {
        return $this->vacancyQuestion !== null || ($this->mode() === InterviewMode::VacancyFirst && ! $interview->isVacancyComplete());
    }

    private function interview(): Interview
    {
        return $this->interviewId === null
            ? $this->user()->interviews()->make(['vacancy' => ['fields' => [], 'declined' => []], 'entries' => []])
            : $this->user()->interviews()->findOrFail($this->interviewId);
    }

    private function mode(): InterviewMode
    {
        return $this->user()->interview_mode;
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user() ?? abort(403);
    }
}
