<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('save_experience')]
#[Title('新增或修改工作經驗')]
#[Description('Change a job by sending its id and only the fields to change. Leave id out to add a new job, which needs company, position and start_date.')]
class SaveExperience extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('Id from get_career_profile. Leave out to add a job.'),
            'company' => $schema->string(),
            'position' => $schema->string(),
            'start_date' => $schema->string()->description('YYYY-MM-DD'),
            'end_date' => $schema->string()->description('YYYY-MM-DD, or an empty string for a current job.'),
            'current' => $schema->boolean(),
            'description' => $schema->string()->description('Responsibilities and results in Markdown, usually a list.'),
            'technologies' => $schema->array()->items($schema->string()),
        ];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        return ['id' => $document->saveExperience($input)];
    }
}
