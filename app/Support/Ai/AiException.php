<?php

namespace App\Support\Ai;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * A provider problem, worded for the user. Never contains the key.
 */
class AiException extends RuntimeException
{
    public static function fromResponse(Response $response): self
    {
        $detail = $response->json('error.message') ?? $response->json('0.error.message');
        $message = match (true) {
            in_array($response->status(), [401, 403], true) => 'AI 服務拒絕了這組憑證，請到設定頁重新設定。',
            $response->status() === 402 => 'AI 服務的帳號餘額不足，請先到該服務儲值。',
            $response->status() === 429 => 'AI 服務的用量或額度已達上限，請稍後再試。',
            $response->serverError() => 'AI 服務暫時無法使用，請稍後再試。',
            default => 'AI 服務無法處理這個請求。',
        };

        return new self($message.(is_string($detail) && $response->status() === 400 ? '（'.mb_substr($detail, 0, 300).'）' : ''));
    }
}
