<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('reorder_projects')]
#[Title('調整作品順序')]
#[Description('Put these projects first, in this order. Projects you leave out follow in their current order.')]
class ReorderProjects extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['ids' => $schema->array()->items($schema->string())->required()->description('Project ids from get_career_profile.')];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        $document->reorderProjects(array_map(strval(...), (array) ($input['ids'] ?? [])));

        return [];
    }
}
