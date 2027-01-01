<?php

namespace App\Support\Ai;

enum AiProvider: string
{
    case Anthropic = 'anthropic';
    case OpenAi = 'openai';
    case DeepSeek = 'deepseek';
    case MiniMax = 'minimax';
    case MiniMaxChina = 'minimax-cn';
    case Gemini = 'gemini';
    case ChatGpt = 'chatgpt';

    public function label(): string
    {
        return match ($this) {
            self::Anthropic => 'Claude（Anthropic API）',
            self::OpenAi => 'OpenAI API',
            self::DeepSeek => 'DeepSeek',
            self::MiniMax => 'MiniMax 國際版',
            self::MiniMaxChina => 'MiniMax 中國版',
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
            self::DeepSeek => 'https://platform.deepseek.com/api_keys',
            self::MiniMax => 'https://platform.minimax.io/user-center/basic-information/interface-key',
            self::MiniMaxChina => 'https://platform.minimaxi.com/user-center/basic-information/interface-key',
            self::Gemini => 'https://aistudio.google.com/apikey',
            self::ChatGpt => null,
        };
    }

    /**
     * The model used for everything. Users do not choose: this is the one that does the job
     * for the least money, so look again when a provider changes its models or prices.
     */
    public function model(): string
    {
        return match ($this) {
            self::Anthropic => 'claude-haiku-5-5',
            self::OpenAi, self::ChatGpt => 'gpt-6-luna',
            self::DeepSeek => 'deepseek-flash',
            self::MiniMax, self::MiniMaxChina => 'MiniMax-M3.1-Flash',
            self::Gemini => 'gemini-3.1-flash-lite',
        };
    }

    /**
     * List price of the model when it was chosen, in January 2027, with anything worth knowing first.
     */
    public function pricing(): string
    {
        $price = fn (string $input, string $output): string => "每百萬 token 輸入 US\${$input}、輸出 US\${$output}。";

        return match ($this) {
            self::Anthropic, self::OpenAi => $price('0.10', '0.50'),
            self::DeepSeek => $price('0.15', '0.60').'平日 9 至 12 點、14 至 18 點加倍。由中國公司提供。',
            self::MiniMax => $price('0.15', '0.60').'由中國公司提供。',
            self::MiniMaxChina => '價格以中國版平台公告為準。由中國公司提供。',
            self::Gemini => $price('0.25', '1.50').'免費額度的內容會被 Google 用來改進產品。',
            self::ChatGpt => '使用 ChatGPT 方案額度，不另外收費。',
        };
    }

    public function client(): AiClient
    {
        return app(match ($this) {
            self::Anthropic => AnthropicClient::class,
            self::OpenAi => OpenAiClient::class,
            self::DeepSeek => DeepSeekClient::class,
            self::MiniMax => MiniMaxClient::class,
            self::MiniMaxChina => MiniMaxChinaClient::class,
            self::Gemini => GeminiClient::class,
            self::ChatGpt => ChatGptClient::class,
        });
    }

    /**
     * @return list<self>
     */
    public static function withApiKey(): array
    {
        return array_values(array_filter(self::cases(), fn (self $provider): bool => $provider !== self::ChatGpt));
    }
}
