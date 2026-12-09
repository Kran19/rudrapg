<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ActiveSessionsUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public array $payload;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('super-admin.sessions'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'sessions.updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
