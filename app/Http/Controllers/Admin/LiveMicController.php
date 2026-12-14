<?php

namespace App\Http\Controllers\Admin;

use App\Events\LiveSessionStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\LiveMicSession;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LiveMicController extends Controller
{
    public function __construct(private readonly FcmService $fcm) {}

    public function index()
    {
        $salesUsers = User::orderBy('name')->get(['id', 'name']);
        $recentSessions = LiveMicSession::with(['user:id,name', 'startedBy:id,name'])->latest()->limit(10)->get();
        return view('admin.live-mic.index', compact('salesUsers', 'recentSessions'));
    }

    /**
     * POST /admin/live-mic/start
     * Trigger session and send FCM with WS credentials to Flutter.
     */
    public function start(Request $request): JsonResponse
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        $targetUser = User::findOrFail($request->user_id);
        $admin = Auth::user();

        // 1. Verify User has an active mobile device
        $deviceToken = $targetUser->deviceTokens()->where('is_active', true)->first()?->device_token;
        if (!$deviceToken) {
            return response()->json([
                'success' => false, 
                'message' => 'This user has no active mobile device. They must log in on the app first.'
            ], 422);
        }

        // 1. cleanup old active session for this user
        LiveMicSession::active()->where('user_id', $targetUser->id)->each(fn(LiveMicSession $s) => $s->stop());

        // 3. Create new session
        $sessionId = Str::uuid()->toString();
        $session = LiveMicSession::create([
            'session_id' => $sessionId,
            'user_id'    => $targetUser->id,
            'started_by' => $admin->id,
            'status'     => 'active',
            'started_at' => now(),
        ]);

        // 4. Prepare Websocket credentials for Bala (Flutter)
        // Dynamically detect current request host
        $currentHost = $request->getHost();
        $wssUrl = $request->getScheme() . '://' . $currentHost . ':' . env('REVERB_PORT', '8080');

        // If using Pusher (SaaS), provide the official Pusher WebSocket URL
        $cluster = env('PUSHER_APP_CLUSTER', 'mt1');
        $appKey = env('REVERB_APP_KEY', env('PUSHER_APP_KEY'));
        $pusherUrl = "wss://ws-{$cluster}.pusher.com/app/{$appKey}?protocol=7&client=js&version=8.3.0&flash=false";

        $fcmData = [
            'action'     => 'start_live_mic',
            'session_id' => $sessionId,
            'wss_url'    => (env('BROADCAST_CONNECTION') === 'pusher') ? $pusherUrl : $wssUrl,
            'app_key'    => $appKey,
            'cluster'    => $cluster,
            'channel'    => "private-live.{$sessionId}",
            'event'      => "client-audio-chunk",
        ];

        // 5. Send FCM as a "Data-Only" message (no title/body)
        // This allows the app to wake up silently in the background.
        $fcmResult = $this->fcm->sendDataMessage(
            $deviceToken,
            $fcmData,
            null, // Removed the 'notification' object
            'high'
        );

        // 6. Broadcast Session Start
        broadcast(new LiveSessionStatusChanged($sessionId, 'started', (string)$targetUser->id, $targetUser->name));

        return response()->json([
            'success'    => true,
            'session_id' => $sessionId,
            'user'       => ['id' => $targetUser->id, 'name' => $targetUser->name],
            'message'    => 'Session triggered successfully.',
        ]);
    }

    public function stop(Request $request): JsonResponse
    {
        $request->validate(['session_id' => 'required|string']);
        
        $session = LiveMicSession::where('session_id', $request->session_id)->first();
        if (!$session) return response()->json(['success' => false, 'message' => 'Session not found.']);

        $session->stop();
        
        // Notify mobile app to stop recording
        $this->fcm->sendStopLiveMic($session->user_id, $session->session_id);
        
        broadcast(new LiveSessionStatusChanged($session->session_id, 'stopped', (string)$session->user_id, $session->user->name));
        
        return response()->json(['success' => true, 'message' => 'Session stopped.']);
    }

    public function sessions(): JsonResponse
    {
        $data = LiveMicSession::with(['user:id,name', 'startedBy:id,name'])->latest()->limit(20)->get()
            ->map(fn($s) => [
                'session_id'  => $s->session_id,
                'user_name'   => $s->user->name ?? '—',
                'status'      => $s->status,
                'started_at'  => $s->started_at?->diffForHumans(),
            ]);
        return response()->json(['success' => true, 'data' => $data]);
    }
}
