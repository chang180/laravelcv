<?php

namespace App\Support\Ai;

/**
 * Reasoning defaults to the maximum, which costs more and keeps the interviewer waiting.
 */
class MiniMaxClient extends ChatCompletionsClient
{
    protected const URL = 'https://api.minimax.io/v1';

    protected const OPTIONS = ['reasoning_effort' => 'low'];
}
