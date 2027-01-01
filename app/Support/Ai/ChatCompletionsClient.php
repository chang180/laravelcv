<?php

namespace App\Support\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;

/**
 * Services that speak OpenAI's Chat Completions format. Assistant messages are replayed
 * unchanged because they carry the reasoning that some of these services check.
 */
abstract class ChatCompletionsClient extends AiClient
{
    protected const URL = '';

    /** @var array<string, mixed> Sent with every request. */
    protected const OPTIONS = [];

    public function models(array $secret): array
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withToken($secret['key'])->get(static::URL.'/models'), 20);

        return collect($response->json('data'))
            ->map(fn (array $model): string => Str::after($model['id'], 'models/'))
            ->mapWithKeys(fn (string $id): array => [$id => $id])
            ->all();
    }

    public function send(array $secret, string $model, string $instructions, array $transcript, array $tools): AiTurn
    {
        $choice = $this->request(fn (PendingRequest $http) => $http->withToken($secret['key'])->post(static::URL.'/chat/completions', [
            ...static::OPTIONS,
            'model' => $model,
            'messages' => [['role' => 'system', 'content' => $instructions], ...$transcript],
            ...($tools === [] ? [] : ['tools' => array_map(fn (array $tool): array => ['type' => 'function', 'function' => [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'parameters' => $tool['inputSchema'],
            ]], $tools)]),
        ]))->object()->choices[0] ?? throw new AiException('AI 服務沒有回傳內容，請再試一次。');

        $calls = array_map(fn (object $call): array => [
            'id' => $call->id,
            'name' => $call->function->name,
            'input' => $this->decodeArguments($call->function->arguments ?? null),
        ], $choice->message->tool_calls ?? []);

        return new AiTurn(
            messages: [$choice->message],
            texts: array_values(array_filter([$choice->message->content ?? ''])),
            toolCalls: $calls,
            outcome: match (true) {
                ($choice->finish_reason ?? null) === 'length' => AiTurn::TooLong,
                ($choice->finish_reason ?? null) === 'content_filter' => AiTurn::Refused,
                $calls !== [] => AiTurn::Tools,
                default => AiTurn::Done,
            },
        );
    }

    public function userMessage(string $text): object
    {
        return (object) ['role' => 'user', 'content' => $text];
    }

    public function toolResults(array $results): array
    {
        return array_map(fn (array $result): object => (object) [
            'role' => 'tool',
            'tool_call_id' => $result['id'],
            'content' => ($result['isError'] ? '錯誤：' : '').$result['content'],
        ], $results);
    }
}
