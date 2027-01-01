<?php

namespace App\Support\Ai;

use Illuminate\Http\Client\PendingRequest;

class AnthropicClient extends AiClient
{
    private const URL = 'https://api.anthropic.com/v1';

    public function models(array $secret): array
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withHeaders($this->headers($secret))->get(self::URL.'/models', ['limit' => 100]), 20);

        return collect($response->json('data'))->pluck('display_name', 'id')->all();
    }

    public function send(array $secret, string $model, string $instructions, array $transcript, array $tools): AiTurn
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withHeaders($this->headers($secret))->post(self::URL.'/messages', [
            'model' => $model,
            'max_tokens' => 16000,
            'cache_control' => ['type' => 'ephemeral'],
            'system' => $instructions,
            'messages' => $transcript,
            ...($tools === [] ? [] : ['tools' => array_map(fn (array $tool): array => [
                'name' => $tool['name'],
                'description' => $tool['description'],
                'input_schema' => $tool['inputSchema'],
            ], $tools)]),
        ]))->object();

        $content = collect($response->content ?? []);

        return new AiTurn(
            messages: [(object) ['role' => 'assistant', 'content' => $content->all()]],
            texts: $content->where('type', 'text')->pluck('text')->filter()->values()->all(),
            toolCalls: $content->where('type', 'tool_use')->map(fn (object $block): array => [
                'id' => $block->id,
                'name' => $block->name,
                'input' => json_decode((string) json_encode($block->input), true),
            ])->values()->all(),
            outcome: match ($response->stop_reason ?? null) {
                'tool_use' => AiTurn::Tools,
                'refusal' => AiTurn::Refused,
                'max_tokens', 'model_context_window_exceeded' => AiTurn::TooLong,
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
        return [(object) ['role' => 'user', 'content' => array_map(fn (array $result): object => (object) [
            'type' => 'tool_result',
            'tool_use_id' => $result['id'],
            'content' => $result['content'],
            'is_error' => $result['isError'],
        ], $results)]];
    }

    /**
     * @param  array<string, mixed>  $secret
     * @return array<string, string>
     */
    private function headers(array $secret): array
    {
        return ['x-api-key' => $secret['key'], 'anthropic-version' => '2026-10-21'];
    }
}
