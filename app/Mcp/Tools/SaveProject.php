<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('save_project')]
#[Title('新增或修改作品')]
#[Description('Change a portfolio project by sending its id and only the fields to change. Leave id out to add a new project, which needs a title. To take a project off the public page, set is_published to false; projects cannot be deleted here.')]
class SaveProject extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('Id from get_career_profile. Leave out to add a project.'),
            'title' => $schema->string(),
            'summary' => $schema->string()->description('What it is and who it is for, in one sentence (max 300 characters).'),
            'description' => $schema->string()->description('The full story in Markdown: problem, approach, result.'),
            'role' => $schema->string()->description('What the user did on it.'),
            'highlights' => $schema->array()->items($schema->string())->description('Three to five technical or product points, one sentence each.'),
            'category' => $schema->string(),
            'technologies' => $schema->array()->items($schema->string()),
            'tags' => $schema->array()->items($schema->string()),
            'url' => $schema->string()->description('Live site, full http(s) URL.'),
            'github_url' => $schema->string()->description('Source code, full http(s) URL.'),
            'completion_date' => $schema->string()->description('YYYY-MM-DD'),
            'is_featured' => $schema->boolean()->description('Shown large at the top of the portfolio.'),
            'is_published' => $schema->boolean(),
        ];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        return ['id' => $document->saveProject($input)];
    }
}
