<?php

namespace App\Mcp\Tools;

use App\Events\CareerChanged;
use App\Models\CareerNote;
use App\Models\User;
use App\Support\AgentAccess;
use App\Support\Ai\MemoryDraft;
use App\Support\InterviewTopic;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

/**
 * Connected agents save at once. The built-in assistant only takes the schema from here and
 * puts the change in a draft the user reviews first.
 */
#[Name('save_memory')]
#[Title('整理記憶')]
#[Description('Add, rewrite or remove one of the user\'s notes, or their prepared answer to a common interview question.')]
class SaveMemory extends Tool
{
    public const TURNED_OFF = '使用者沒有開放 AI 整理記憶。請使用者到「AI 記憶」頁開啟。';

    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->ai_edits_notes) {
            return Response::error(self::TURNED_OFF);
        }

        if (! AgentAccess::canWrite($user)) {
            return Response::error(AgentAccess::READ_ONLY);
        }

        $memory = new MemoryDraft($user);
        $key = $memory->save($request->all())['id'];
        $changes = $memory->diff();
        $saved = $memory->apply();

        if ($changes !== []) {
            CareerChanged::dispatch($user, 'notes', AgentAccess::label($user));
        }

        return Response::json([
            'id' => $saved[$key] ?? null,
            'saved' => $changes !== [],
            'changes' => $changes,
            'required_questions_left' => array_column($user->missingInterviewTopics(), 'value'),
        ]);
    }

    public function shouldRegister(Request $request): bool
    {
        return (bool) $request->user()?->ai_edits_notes && AgentAccess::canWrite($request->user());
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()->enum(array_column(InterviewTopic::cases(), 'value'))->description('The interview question this answers. Leave out for any other note.'),
            'id' => $schema->string()->description('Id of an existing note without a topic, to rewrite or remove it. Leave out to add one.'),
            'content' => $schema->string()->required()->description('The complete new text, at most '.CareerNote::MAX_ANSWER_LENGTH.' characters with a topic and '.CareerNote::MAX_LENGTH.' without. Empty removes the note.'),
        ];
    }
}
