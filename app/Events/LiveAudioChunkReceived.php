<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast an audio chunk to the admin panel in real-time.
 * ShouldBroadcastNow skips the queue so chunks are delivered immediately.
 */
class LiveAudioChunkReceived implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $sessionId;
    public string $audioChunk;   // base64-encoded audio data
    public string $mimeType;     // e.g. "audio/webm;codecs=opus"
    public int    $sequence;     // chunk sequence number (for ordering)
    public string $userId;       // sales user who is streaming

    public function __construct(
        string $sessionId,
        string $audioChunk,
        string $mimeType,
        int    $sequence,
        string $userId
    ) {
        $this->sessionId  = $sessionId;
        $this->audioChunk = $audioChunk;
        $this->mimeType   = $mimeType;
        $this->sequence   = $sequence;
        $this->userId     = $userId;
    }

    /**
     * Broadcast on a private channel scoped to the session.
     * Admin panel subscribes to `private-live.{sessionId}`.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("live.{$this->sessionId}"),
        ];
    }

    /**
     * Custom event name the JS Echo listener uses.
     */
    public function broadcastAs(): string
    {
        return 'audio.chunk';
    }

    /**
     * Only broadcast the necessary fields (omit internal state).
     */
    public function broadcastWith(): array
    {
        return [
            'session_id' => $this->sessionId,
            'chunk'      => $this->audioChunk,
            'mime_type'  => $this->mimeType,
            'sequence'   => $this->sequence,
            'user_id'    => $this->userId,
        ];
    }
}
