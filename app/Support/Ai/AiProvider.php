<?php

namespace App\Support\Ai;

enum AiProvider: string
{
    case Anthropic = 'anthropic';
    case OpenAi = 'openai';
    case Gemini = 'gemini';
    case ChatGpt = 'chatgpt';

    public function label(): string
    {
        return match ($this) {
            self::Anthropic => 'Claude（Anthropic API）',
            self::OpenAi => 'OpenAI API',
            self::Gemini => 'Gemini API',
            self::ChatGpt => 'ChatGPT 方案額度',
        };
    }

    /**
     * Where the user creates an API key for this provider.
     */
    public function keyUrl(): ?string
    {
        return match ($this) {
            self::Anthropic => 'https://platform.claude.com/settings/keys',
            self::OpenAi => 'https://platform.openai.com/api-keys',
            self::Gemini => 'https://aistudio.google.com/apikey',
            self::ChatGpt => null,
        };
    }

    /**
     * Preselected when the account has it; otherwise the first model listed is used.
     */
    public function preferredModel(): string
    {
        return match ($this) {
            self::Anthropic => 'claude-opus-5-6',
            self::OpenAi, self::ChatGpt => 'gpt-6.3-astra',
            self::Gemini => 'gemini-helium',
        };
    }

    public function client(): AiClient
    {
        return app(match ($this) {
            self::Anthropic => AnthropicClient::class,
            self::OpenAi => OpenAiClient::class,
            self::Gemini => GeminiClient::class,
            self::ChatGpt => ChatGptClient::class,
        });
    }

    /**
     * @return list<self>
     */
    public static function withApiKey(): array
    {
        return [self::Anthropic, self::OpenAi, self::Gemini];
    }
}
