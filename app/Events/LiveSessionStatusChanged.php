<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Notify the admin panel when a live mic session starts or stops.
 */
class LiveSessionStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $sessionId;
    public string $status;      // 'started' | 'stopped'
    public string $userId;
    public string $userName;

    public function __construct(
        string $sessionId,
        string $status,
        string $userId,
        string $userName
    ) {
        $this->sessionId = $sessionId;
        $this->status    = $status;
        $this->userId    = $userId;
        $this->userName  = $userName;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("live.{$this->sessionId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'session.status';
    }

    public function broadcastWith(): array
    {
        return [
            'session_id' => $this->sessionId,
            'status'     => $this->status,
            'user_id'    => $this->userId,
            'user_name'  => $this->userName,
        ];
    }
}
