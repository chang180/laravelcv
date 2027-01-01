<?php

namespace App\Support\Ai;

class GeminiClient extends ChatCompletionsClient
{
    protected const URL = 'https://generativelanguage.googleapis.com/v1beta/openai';
}
