<?php

namespace App\Mcp\Tools;

use App\Events\CareerChanged;
use App\Models\User;
use App\Support\AgentAccess;
use App\Support\CareerDocument;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * A change to the career document. Connected agents save it at once (with a version to
 * go back to); the built-in assistant applies it to a draft the user reviews first.
 */
abstract class CareerTool extends Tool
{
    /**
     * Change the document and describe the result.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    abstract public function apply(CareerDocument $document, array $input): array;

    public function handle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! AgentAccess::canWrite($user)) {
            return Response::error(AgentAccess::READ_ONLY);
        }

        $document = CareerDocument::fromUser($user);
        $before = $document->toArray();
        $result = $this->apply($document, $request->all());
        $changes = CareerDocument::diff($before, $document->toArray());

        if ($changes === []) {
            return Response::json([...$result, 'saved' => false, 'message' => '內容與目前相同，沒有變更。']);
        }

        $position = array_search($result['id'] ?? null, array_column($document->toArray()['projects'], 'id'), true);
        $version = $document->save('agent:'.AgentAccess::label($user));

        CareerChanged::dispatch($user, 'career', AgentAccess::label($user));

        // A new project only gets its real id when it is saved.
        if ($position !== false) {
            $result['id'] = $document->toArray()['projects'][$position]['id'];
        }

        return Response::json([...$result, 'saved' => true, 'version_id' => $version->id, 'changes' => $changes]);
    }

    public function shouldRegister(Request $request): bool
    {
        return AgentAccess::canWrite($request->user());
    }
}
