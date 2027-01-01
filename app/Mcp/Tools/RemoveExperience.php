<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('remove_experience')]
#[Title('移除工作經驗')]
#[Description('Remove a job from the résumé. Only do this when the user asks for it.')]
#[IsDestructive]
class RemoveExperience extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->string()->required()->description('Id from get_career_profile.')];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        $document->removeExperience((string) ($input['id'] ?? ''));

        return [];
    }
}
