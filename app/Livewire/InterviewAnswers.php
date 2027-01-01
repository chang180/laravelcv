<?php

namespace App\Livewire;

use App\Models\CareerNote;
use App\Models\User;
use App\Support\InterviewTopic;
use Closure;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * The owner's own answers to common interview questions, kept as career notes with a topic.
 */
class InterviewAnswers extends Component
{
    /** Whether the assistant may edit notes, so that it is offered here. */
    #[Reactive]
    public bool $hasAssistant = true;

    /** @var array<string, string> */
    public array $answers = [];

    /** @var array<string, string> The stored answers this page knows about, to recognise unsaved text. */
    #[Locked]
    public array $stored = [];

    /** @var list<string> Topics changed elsewhere while there is unsaved text here. */
    #[Locked]
    public array $conflicts = [];

    public function mount(): void
    {
        $this->stored = $this->answers = $this->storedAnswers();
    }

    /**
     * A connected agent saved something (see CareerChanged). Unsaved text stays.
     */
    #[On('career-changed')]
    public function catchUp(): void
    {
        foreach ($this->storedAnswers() as $topic => $answer) {
            if ($answer === $this->stored[$topic]) {
                continue;
            }

            $own = trim($this->answers[$topic] ?? '');

            if ($own === $this->stored[$topic] || $own === $answer) {
                $this->answers[$topic] = $answer;
            } elseif (! in_array($topic, $this->conflicts, true)) {
                $this->conflicts[] = $topic;
            }

            $this->stored[$topic] = $answer;
        }
    }

    public function useStored(string $topic): void
    {
        $topic = (InterviewTopic::tryFrom($topic) ?? abort(404))->value;
        $this->stored[$topic] = $this->answers[$topic] = $this->storedAnswers()[$topic];
        $this->settle($topic);
    }

    public function save(string $topic): void
    {
        $topic = InterviewTopic::tryFrom($topic) ?? abort(404);
        $field = "answers.{$topic->value}";
        $this->validate([
            $field => [
                'nullable', 'string', 'max:'.CareerNote::MAX_ANSWER_LENGTH,
                function (string $attribute, string $value, Closure $fail): void {
                    if ($blank = CareerNote::unfilledBlank($value)) {
                        $fail("{$blank}還沒換成你自己的內容。");
                    }
                },
            ],
        ], ["{$field}.max" => '一題最多 '.CareerNote::MAX_ANSWER_LENGTH.' 字，請留下最重要的部分。']);

        $answer = trim($this->answers[$topic->value] ?? '');
        $note = $this->user()->careerNotes()->where('topic', $topic)->first();

        if ($answer === '') {
            if ($note === null) {
                $this->addError($field, '請先寫下你的回答。');

                return;
            }

            $note->delete();
            $this->stored[$topic->value] = '';
            $this->settle($topic->value);
            Flux::toast('已清除這一題');

            return;
        }

        ($note ?? $this->user()->careerNotes()->make(['topic' => $topic]))
            ->fill(['content' => $answer])
            ->save();
        $this->stored[$topic->value] = $answer;
        $this->settle($topic->value);
        $missing = $this->user()->missingInterviewTopics();
        $this->dispatch('answer-saved', topic: $topic->value, next: $missing === [] ? null : $missing[0]->value);
        Flux::toast($missing === [] || ! $topic->isRequired() ? '已儲存' : '已儲存，還有 '.count($missing).' 題必答', variant: 'success');
    }

    public function render(): View
    {
        return view('livewire.interview-answers', [
            'prepared' => $this->prepared(),
            'missing' => $this->user()->missingInterviewTopics(),
        ]);
    }

    private function settle(string $topic): void
    {
        $this->conflicts = array_values(array_diff($this->conflicts, [$topic]));
    }

    /**
     * @return array<string, string>
     */
    private function storedAnswers(): array
    {
        $notes = $this->prepared();

        return collect(InterviewTopic::cases())
            ->mapWithKeys(fn (InterviewTopic $topic): array => [$topic->value => $notes[$topic->value]->content ?? ''])
            ->all();
    }

    /**
     * @return array<string, CareerNote>
     */
    private function prepared(): array
    {
        return $this->user()->careerNotes()->whereNotNull('topic')->get()->keyBy(fn (CareerNote $note): string => $note->topic->value)->all();
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
