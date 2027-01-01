<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Support\CareerDocument;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_career_profile')]
#[Title('讀取履歷與作品集')]
#[Description('Read the user\'s complete résumé and portfolio, including hidden projects and the ids other tools need. Call this before changing anything.')]
#[IsReadOnly]
class GetCareerProfile extends Tool
{
    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Response::json(self::describe($user, CareerDocument::fromUser($user)));
    }

    /**
     * @return array<string, mixed>
     */
    public static function describe(User $user, CareerDocument $document): array
    {
        return [
            'name' => $user->name,
            'resume_is_public' => $user->resume->is_public,
            'resume_url' => route('resume.public', $user->resume->slug),
            'portfolio_url' => route('portfolio.public', $user->slug),
            ...$document->toArray(),
        ];
    }
}
