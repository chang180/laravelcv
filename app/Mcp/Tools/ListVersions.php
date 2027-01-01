<?php

namespace App\Mcp\Tools;

use App\Models\ResumeVersion;
use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_versions')]
#[Title('列出歷史版本')]
#[Description('List the 20 most recent saved versions, newest first, with the id restore_version needs.')]
#[IsReadOnly]
class ListVersions extends Tool
{
    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Response::json($user->resume->versions()->latest('id')->limit(20)->get()
            ->map(fn (ResumeVersion $version): array => [
                'id' => $version->id,
                'saved_at' => $version->created_at->toIso8601String(),
                'source' => $version->label(),
            ])->all());
    }
}
