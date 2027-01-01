<?php

namespace App\Support\Ai;

/**
 * Reasoning defaults to high, which costs more and keeps the interviewer waiting.
 */
class DeepSeekClient extends ChatCompletionsClient
{
    protected const URL = 'https://api.deepseek.com';

    protected const OPTIONS = ['reasoning_effort' => 'low'];
}
