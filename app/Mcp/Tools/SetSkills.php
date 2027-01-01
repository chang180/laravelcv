<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('set_skills')]
#[Title('設定技能')]
#[Description('Replace the whole skill list with named groups. Include existing skills that should stay.')]
class SetSkills extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'groups' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required()->description('Group name, for example 後端.'),
                'items' => $schema->array()->items($schema->string())->required()->description('One skill per item.'),
            ]))->required(),
        ];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        $document->setSkills((array) ($input['groups'] ?? []));

        return [];
    }
}
