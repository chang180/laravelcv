<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('set_background')]
#[Title('設定學歷、證照與語言')]
#[Description('Replace the education, certification or language list. Each list you send replaces that whole list; lists you leave out stay as they are. Dates are YYYY-MM-DD.')]
class SetBackground extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'education' => $schema->array()->items($schema->object([
                'school' => $schema->string()->required(),
                'degree' => $schema->string(),
                'field' => $schema->string(),
                'start_date' => $schema->string(),
                'end_date' => $schema->string(),
                'description' => $schema->string(),
            ])),
            'certifications' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'issuer' => $schema->string(),
                'issued_at' => $schema->string(),
                'url' => $schema->string(),
            ])),
            'languages' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'level' => $schema->string(),
            ])),
        ];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        if (isset($input['education'])) {
            $document->setEducation((array) $input['education']);
        }

        if (isset($input['certifications'])) {
            $document->setCertifications((array) $input['certifications']);
        }

        if (isset($input['languages'])) {
            $document->setLanguages((array) $input['languages']);
        }

        return [];
    }
}
