<?php

namespace App\Mcp\Tools;

use App\Support\CareerDocument;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

#[Name('restore_version')]
#[Title('還原歷史版本')]
#[Description('Restore the résumé and portfolio to a version from list_versions. Projects added after that version are hidden, not deleted, and the current state stays in the history.')]
class RestoreVersion extends CareerTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['version_id' => $schema->integer()->required()];
    }

    public function apply(CareerDocument $document, array $input): array
    {
        $document->restoreVersion((int) ($input['version_id'] ?? 0));

        return [];
    }
}
