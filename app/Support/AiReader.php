<?php

namespace App\Support;

/**
 * Recognises the AI services that open a page when someone gives them its address.
 */
class AiReader
{
    private const NAMES = [
        'ChatGPT' => 'ChatGPT',
        'OAI-SearchBot' => 'ChatGPT',
        'GPTBot' => 'ChatGPT',
        'Claude' => 'Claude',
        'Perplexity' => 'Perplexity',
        'Gemini' => 'Gemini',
        'Google-Extended' => 'Gemini',
        'MistralAI' => 'Mistral',
        'DeepSeek' => 'DeepSeek',
        'Grok' => 'Grok',
        'meta-externalfetcher' => 'Meta AI',
    ];

    public static function name(string $userAgent): ?string
    {
        foreach (self::NAMES as $needle => $name) {
            if (stripos($userAgent, $needle) !== false) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Chat apps and search engines fetch a link without anyone reading it.
     */
    public static function isOtherBot(string $userAgent): bool
    {
        return preg_match('/bot|crawl|spider|preview|externalhit/i', $userAgent) === 1;
    }
}
