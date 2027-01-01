<?php

namespace App\Support\Ai;

use Illuminate\Http\Client\PendingRequest;

class OpenAiClient extends AiClient
{
    protected const URL = 'https://api.openai.com/v1';

    public function models(array $secret): array
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withToken($secret['key'])->get(self::URL.'/models'), 20);

        return collect($response->json('data'))
            ->pluck('id')
            ->filter(fn (string $id): bool => preg_match('/^gpt-[5-9]/', $id) === 1 && preg_match('/audio|realtime|image|transcribe|tts|search/', $id) === 0)
            ->sortDesc()
            ->mapWithKeys(fn (string $id): array => [$id => $id])
            ->all();
    }

    public function send(array $secret, string $model, string $instructions, array $transcript, array $tools): AiTurn
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withToken($secret['key'])->post(self::URL.'/responses', [
            'model' => $model,
            'instructions' => $instructions,
            'input' => $transcript,
            'store' => false,
            'include' => ['reasoning.encrypted_content'],
            ...($tools === [] ? [] : ['tools' => $this->functions($tools)]),
        ]))->object();

        return $this->turn($response->output ?? [], $response->status ?? 'completed');
    }

    public function userMessage(string $text): object
    {
        return (object) ['role' => 'user', 'content' => $text];
    }

    public function toolResults(array $results): array
    {
        return array_map(fn (array $result): object => (object) [
            'type' => 'function_call_output',
            'call_id' => $result['id'],
            'output' => ($result['isError'] ? '錯誤：' : '').$result['content'],
        ], $results);
    }

    /**
     * @param  list<object>  $output
     */
    protected function turn(array $output, string $status): AiTurn
    {
        $items = collect($output);
        $parts = $items->where('type', 'message')->flatMap(fn (object $item): array => $item->content ?? []);
        $calls = $items->where('type', 'function_call')->map(fn (object $item): array => [
            'id' => $item->call_id,
            'name' => $item->name,
            'input' => $this->decodeArguments($item->arguments ?? null),
        ])->values()->all();

        return new AiTurn(
            messages: $items->values()->all(),
            texts: $parts->where('type', 'output_text')->pluck('text')->filter()->values()->all(),
            toolCalls: $calls,
            outcome: match (true) {
                $status === 'incomplete' => AiTurn::TooLong,
                $parts->contains('type', 'refusal') => AiTurn::Refused,
                $calls !== [] => AiTurn::Tools,
                default => AiTurn::Done,
            },
        );
    }

    /**
     * @param  list<array<string, mixed>>  $tools
     * @return list<array<string, mixed>>
     */
    protected function functions(array $tools): array
    {
        return array_map(fn (array $tool): array => [
            'type' => 'function',
            'name' => $tool['name'],
            'description' => $tool['description'],
            'parameters' => $tool['inputSchema'],
            'strict' => false,
        ], $tools);
    }
}
