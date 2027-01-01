<?php

namespace App\Support\Ai;

use App\Models\CareerNote;
use App\Models\User;
use App\Support\InterviewTopic;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Changes to the user's notes that the assistant proposed and the user has not applied yet.
 *
 * Each change is stored under "topic:<topic>", the id of a note, or "new-<n>", with the text it replaces.
 */
class MemoryDraft
{
    /**
     * @param  array<int|string, array{before: string, after: string}>  $changes
     */
    public function __construct(private readonly User $user, private array $changes = []) {}

    /**
     * @return array<int|string, array{before: string, after: string}>|null
     */
    public function toArray(): ?array
    {
        return $this->changes ?: null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function save(array $input): array
    {
        $notes = $this->notes();
        $hasTopic = filled($input['topic'] ?? null);
        $data = Validator::make($input, [
            'topic' => ['nullable', Rule::enum(InterviewTopic::class)],
            'id' => ['nullable', 'string', Rule::in(array_keys(array_diff_key($notes, $this->topicKeys())))],
            'content' => ['present', 'nullable', 'string', 'max:'.($hasTopic ? CareerNote::MAX_ANSWER_LENGTH : CareerNote::MAX_LENGTH)],
        ])->validate();
        $content = trim((string) $data['content']);

        if ($blank = CareerNote::unfilledBlank($content)) {
            throw ValidationException::withMessages(['content' => "{$blank} is a blank. Ask the user for the missing fact."]);
        }

        $isNew = ! $hasTopic && blank($data['id'] ?? null);

        if ($isNew && $content === '') {
            throw ValidationException::withMessages(['content' => 'A new note needs content.']);
        }

        if ($isNew && count(array_filter(array_diff_key($notes, $this->topicKeys()))) >= CareerNote::MAX_PER_USER) {
            throw ValidationException::withMessages(['content' => 'The user has the maximum number of notes. Merge or remove some first.']);
        }

        $key = match (true) {
            $hasTopic => "topic:{$data['topic']}",
            $isNew => 'new-'.(count(array_filter(array_keys($this->changes), fn (int|string $key): bool => str_starts_with((string) $key, 'new-'))) + 1),
            default => $data['id'],
        };
        $this->changes[$key] = ['before' => $this->changes[$key]['before'] ?? $notes[$key] ?? '', 'after' => $content];

        return ['id' => $key];
    }

    /**
     * What the assistant should know: the notes as they would be, and the questions still without an answer.
     *
     * @return array{notes: list<array<string, string>>, unanswered: list<array{topic: string, question: string, required: bool, hint: string}>}
     */
    public function describe(): array
    {
        $notes = $this->notes();
        $described = [];
        $unanswered = [];

        foreach (InterviewTopic::cases() as $topic) {
            $answer = $notes["topic:{$topic->value}"] ?? '';

            if ($answer === '') {
                $unanswered[] = ['topic' => $topic->value, 'question' => $topic->question(), 'required' => $topic->isRequired(), 'hint' => $topic->hint()];
            } else {
                $described[] = ['topic' => $topic->value, 'question' => $topic->question(), 'content' => $answer];
            }
        }

        foreach (array_filter(array_diff_key($notes, $this->topicKeys())) as $id => $content) {
            $described[] = ['id' => (string) $id, 'content' => $content];
        }

        return ['notes' => $described, 'unanswered' => $unanswered];
    }

    /**
     * In the format of CareerDocument::diff().
     *
     * @return list<array<string, mixed>>
     */
    public function diff(): array
    {
        $diff = [];

        foreach ($this->changes as $key => ['before' => $before, 'after' => $after]) {
            if ($before !== $after) {
                $diff[] = [
                    'section' => 'AI 記憶',
                    'title' => $this->topic($key)?->question() ?? '其他記憶',
                    'kind' => $before === '' ? 'added' : ($after === '' ? 'removed' : 'updated'),
                    'fields' => [['label' => '內容', 'before' => $before, 'after' => $after]],
                ];
            }
        }

        return $diff;
    }

    /**
     * True when the user changed one of the notes after the assistant did.
     */
    public function isOutdated(): bool
    {
        $saved = $this->savedNotes();

        foreach ($this->changes as $key => $change) {
            if (($saved[$key] ?? '') !== $change['before']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int|string, string> The ids of the saved notes that have no topic.
     */
    public function apply(): array
    {
        $ids = [];

        foreach ($this->changes as $key => $change) {
            $topic = $this->topic($key);
            $note = match (true) {
                $topic !== null => $this->user->careerNotes()->firstOrNew(['topic' => $topic]),
                str_starts_with((string) $key, 'new-') => $this->user->careerNotes()->make(),
                default => $this->user->careerNotes()->findOrFail($key),
            };

            if ($change['after'] !== '') {
                $note->fill(['content' => $change['after']])->save();

                if ($topic === null) {
                    $ids[$key] = (string) $note->id;
                }
            } elseif ($note->exists) {
                $note->delete();
            }
        }

        return $ids;
    }

    /**
     * @return array<int|string, string>
     */
    private function notes(): array
    {
        return array_replace($this->savedNotes(), array_map(fn (array $change): string => $change['after'], $this->changes));
    }

    /**
     * @return array<int|string, string>
     */
    private function savedNotes(): array
    {
        return $this->user->careerNotes()->oldest('id')->get()
            ->mapWithKeys(fn (CareerNote $note): array => [$note->topic === null ? $note->id : "topic:{$note->topic->value}" => $note->content])
            ->all();
    }

    /**
     * @return array<string, true>
     */
    private function topicKeys(): array
    {
        return array_fill_keys(array_map(fn (InterviewTopic $topic): string => "topic:{$topic->value}", InterviewTopic::cases()), true);
    }

    private function topic(int|string $key): ?InterviewTopic
    {
        return str_starts_with((string) $key, 'topic:') ? InterviewTopic::from(substr((string) $key, 6)) : null;
    }
}
