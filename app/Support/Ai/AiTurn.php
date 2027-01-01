<?php

namespace App\Support\Ai;

/**
 * One model response, in a shape shared by all providers.
 */
final readonly class AiTurn
{
    public const Done = 'done';

    public const Tools = 'tools';

    public const Refused = 'refused';

    public const TooLong = 'too-long';

    /**
     * @param  list<object>  $messages  The raw provider messages, to be replayed unchanged.
     * @param  list<string>  $texts
     * @param  list<array{id: string, name: string, input: array<string, mixed>|null}>  $toolCalls
     */
    public function __construct(
        public array $messages,
        public array $texts,
        public array $toolCalls,
        public string $outcome,
    ) {}
}
