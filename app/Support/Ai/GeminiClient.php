<?php

namespace App\Support\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Str;

/**
 * Gemini through Google's OpenAI-compatible endpoint. Assistant messages are replayed
 * unchanged because they carry the thought signatures Gemini checks.
 */
class GeminiClient extends AiClient
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/openai';

    public function models(array $secret): array
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withToken($secret['key'])->get(self::URL.'/models'), 20);

        return collect($response->json('data'))
            ->map(fn (array $model): string => Str::after($model['id'], 'models/'))
            ->filter(fn (string $id): bool => str_starts_with($id, 'gemini') && preg_match('/embedding|image|tts|audio|live/', $id) === 0)
            ->sortDesc()
            ->mapWithKeys(fn (string $id): array => [$id => $id])
            ->all();
    }

    public function send(array $secret, string $model, string $instructions, array $transcript, array $tools): AiTurn
    {
        $choice = $this->request(fn (PendingRequest $http) => $http->withToken($secret['key'])->post(self::URL.'/chat/completions', [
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
