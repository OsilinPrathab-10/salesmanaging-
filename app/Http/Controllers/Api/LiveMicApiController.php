<?php

namespace App\Http\Controllers\Api;

use App\Events\LiveAudioChunkReceived;
use App\Http\Controllers\Controller;
use App\Models\LiveMicSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LiveMicApiController extends Controller
{
    /**
     * POST /api/live-mic/chunk
     * Mobile app calls this for every recorded audio chunk.
     *
     * Expected payload:
     * {
     *   "session_id": "uuid",
     *   "chunk":      "base64-encoded audio data",
     *   "mime_type":  "audio/webm;codecs=opus",   // optional
     *   "sequence":   42                           // optional chunk index
     * }
     */
    public function receiveChunk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|string|max:64',
            'chunk' => 'required|string',   // base64 audio
            'mime_type' => 'nullable|string|max:80',
            'sequence' => 'nullable|integer',
        ]);

        // Verify session exists and is still active
        $session = LiveMicSession::where('session_id', $validated['session_id'])
            ->where('status', 'active')
            ->first();

        if (!$session) {
            return response()->json([
                'success' => false,
                'message' => 'Session not found or already stopped.',
            ], 404);
        }

        // Only the assigned user may push chunks
        if ($request->user()->id !== $session->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $mimeType = $validated['mime_type'] ?? 'audio/webm;codecs=opus';
        $sequence = (int) ($validated['sequence'] ?? $session->chunk_count);

        // Broadcast the chunk immediately via Reverb (skips queue)
        broadcast(new LiveAudioChunkReceived(
            sessionId: $validated['session_id'],
            audioChunk: $validated['chunk'],
            mimeType: $mimeType,
            sequence: $sequence,
            userId: (string) $request->user()->id,
        ));

        // Increment counter (non-blocking)
        $session->incrementChunks();

        return response()->json([
            'success' => true,
            'sequence' => $sequence,
        ]);
    }

    /**
     * GET /api/live-mic/session/{sessionId}/status
     * Mobile polls this to know if the session is still active.
     */
    public function sessionStatus(string $sessionId): JsonResponse
    {
        $session = LiveMicSession::where('session_id', $sessionId)->first();

        if (!$session) {
            return response()->json(['active' => false, 'message' => 'Session not found.'], 404);
        }

        return response()->json([
            'active' => $session->status === 'active',
            'status' => $session->status,
            'chunk_count' => $session->chunk_count,
        ]);
    }
}
