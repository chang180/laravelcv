<?php

namespace App\Support\Ai;

use Illuminate\Http\Client\PendingRequest;

/**
 * The Responses API as ChatGPT plan usage allows it: streamed, and with tools in a namespace.
 */
class ChatGptClient extends OpenAiClient
{
    public function models(array $secret): array
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withToken($secret['access_token'])->get(self::URL.'/models'), 20);

        return collect($response->json('models'))->where('visibility', 'list')->pluck('display_name', 'slug')->all();
    }

    public function send(array $secret, string $model, string $instructions, array $transcript, array $tools): AiTurn
    {
        $response = $this->request(fn (PendingRequest $http) => $http->withToken($secret['access_token'])->accept('text/event-stream')->post(self::URL.'/responses', [
            'model' => $model,
            'instructions' => $instructions,
            'input' => $transcript,
            ...($tools === [] ? [] : ['tools' => [[
                'type' => 'namespace',
                'name' => 'career',
                'description' => 'Read and edit the user\'s résumé and portfolio draft.',
                'tools' => $this->functions($tools),
            ]]]),
            'store' => false,
            'stream' => true,
        ]));

        return $this->readStream($response->body());
    }

    private function readStream(string $body): AiTurn
    {
        $items = [];

        foreach (preg_split('/\r?\n\r?\n/', $body) ?: [] as $block) {
            if (! preg_match('/^data: ?(.+)$/m', $block, $data) || ! is_object($event = json_decode($data[1]))) {
                continue;
            }

            switch ($event->type ?? null) {
                case 'response.output_item.done':
                    $items[] = $event->item;
                    break;
                case 'response.completed':
                    return $this->turn($items ?: ($event->response->output ?? []), 'completed');
                case 'response.incomplete':
                    return $this->turn($items, 'incomplete');
                case 'response.failed':
                case 'error':
                    $code = (string) ($event->response->error->code ?? $event->error->code ?? $event->code ?? '');

                    throw new AiException(str_contains($code, 'usage')
                        ? 'ChatGPT 方案額度已達上限，可到 ChatGPT 設定查看用量。'
                        : 'ChatGPT 沒有完成這次回覆，請再試一次。');
            }
        }

        throw new AiException('ChatGPT 的回覆中斷了，請再試一次。');
    }
}
