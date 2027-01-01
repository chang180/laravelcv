<?php

namespace App\Support\Ai;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

abstract class AiClient
{
    /**
     * List the models this credential can use. Doubles as a check that it works.
     *
     * @param  array<string, mixed>  $secret
     * @return array<string, string> Model id to display name.
     */
    abstract public function models(array $secret): array;

    /**
     * @param  array<string, mixed>  $secret
     * @param  list<object>  $transcript
     * @param  list<array{name: string, description: string, inputSchema: array<string, mixed>}>  $tools
     */
    abstract public function send(array $secret, string $model, string $instructions, array $transcript, array $tools): AiTurn;

    abstract public function userMessage(string $text): object;

    /**
     * @param  list<array{id: string, name: string, content: string, isError: bool}>  $results
     * @return list<object>
     */
    abstract public function toolResults(array $results): array;

    /**
     * @param  Closure(PendingRequest): Response  $call
     */
    protected function request(Closure $call, int $timeout = 150): Response
    {
        try {
            $response = $call(Http::acceptJson()->connectTimeout(10)->timeout($timeout));
        } catch (ConnectionException) {
            throw new AiException('連不上 AI 服務，或等候逾時，請再試一次。');
        }

        if ($response->failed()) {
            throw AiException::fromResponse($response);
        }

        return $response;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeArguments(mixed $arguments): ?array
    {
        $decoded = json_decode(is_string($arguments) && $arguments !== '' ? $arguments : '{}', true);

        return is_array($decoded) ? $decoded : null;
    }
}
