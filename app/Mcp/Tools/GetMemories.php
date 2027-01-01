<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Support\Ai\MemoryDraft;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_memories')]
#[Title('讀取 AI 記憶')]
#[Description('Read the notes and prepared interview answers that LaravelCV\'s AI uses to answer interviewers for the user, and the interview questions that still have no answer. Call this before save_memory.')]
#[IsReadOnly]
class GetMemories extends Tool
{
    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->ai_edits_notes) {
            return Response::error(SaveMemory::TURNED_OFF);
        }

        return Response::json((new MemoryDraft($user))->describe());
    }

    public function shouldRegister(Request $request): bool
    {
        return (bool) $request->user()?->ai_edits_notes;
    }
}
