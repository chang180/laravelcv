<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Something happened outside the pages the user has open, such as an agent saving or a recruiter
 * opening an interview link, so those pages can catch up. $agent names who did it.
 *
 * It goes through the user's own WebSocket host and never carries the content itself.
 * Saving must not fail when that host is down, hence ShouldRescue.
 */
class CareerChanged implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    /**
     * @param  'notes'|'career'|'link-read'|'interview-started'  $section
     */
    public function __construct(private readonly User $user, private readonly string $section, private readonly string $agent) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("users.{$this->user->id}");
    }

    public function broadcastAs(): string
    {
        return 'career.changed';
    }

    /**
     * @return array{section: string, agent: string}
     */
    public function broadcastWith(): array
    {
        return ['section' => $this->section, 'agent' => $this->agent];
    }
}
