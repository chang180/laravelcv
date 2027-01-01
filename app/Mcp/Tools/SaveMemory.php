<?php

namespace App\Mcp\Tools;

use App\Models\CareerNote;
use App\Support\InterviewTopic;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

/**
 * Only for the built-in assistant, which puts the change in a draft (see MemoryDraft).
 * It is not registered with the MCP server: connected agents have no access to the notes.
 */
#[Name('save_memory')]
#[Title('整理記憶')]
#[Description('Add, rewrite or remove one of the user\'s notes, or their prepared answer to a common interview question.')]
class SaveMemory extends Tool
{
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
