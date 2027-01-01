<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('update_basics')]
#[Title('更新基本資料')]
#[Description('Change the résumé title, headline, summary, template or public contact details. Only the fields you send are changed.')]
class UpdateBasics extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Name shown at the top of the résumé.'),
            'headline' => $schema->string()->description('One-line professional positioning, for example the role and main stack.'),
            'summary' => $schema->string()->description('Short professional summary in Markdown.'),
            'template' => $schema->string()->enum(['classic', 'modern', 'compact'])->description('classic: balanced. modern: skills and projects first. compact: dense, prints on fewer pages.'),
            'contact' => $schema->object([
                'location' => $schema->string(),
                'email' => $schema->string()->description('Shown publicly. Only set it when the user gives it for this purpose.'),
                'website' => $schema->string(),
                'github' => $schema->string(),
                'cake' => $schema->string()->description('Cake (cake.me) résumé or profile link.'),
                'linkedin' => $schema->string(),
            ])->description('Public contact details. Links are full http(s) URLs. An empty string removes one.'),
        ];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        $document->updateBasics($input);

        return [];
    }
}
