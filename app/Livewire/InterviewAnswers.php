<?php

namespace App\Livewire;

use App\Models\CareerNote;
use App\Models\User;
use App\Support\InterviewTopic;
use Closure;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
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

    public function mount(): void
    {
        $notes = $this->prepared();

        foreach (InterviewTopic::cases() as $topic) {
            $this->answers[$topic->value] = $notes[$topic->value]->content ?? '';
        }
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
            Flux::toast('已清除這一題');

            return;
        }

        ($note ?? $this->user()->careerNotes()->make(['topic' => $topic]))
            ->fill(['content' => $answer])
            ->save();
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
