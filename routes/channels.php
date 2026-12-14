<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\LiveMicSession;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/*
|--------------------------------------------------------------------------
| Live Mic Audio Channel
|--------------------------------------------------------------------------
| Public channel — anyone with the session_id can subscribe.
| The admin panel uses this to receive audio chunks in real-time.
| The session_id acts as a secret token (UUID) that only the admin knows.
|
| Channel: live.{sessionId}
| Events:  audio.chunk, session.status
*/
Broadcast::channel('live.{sessionId}', function () {
    // Public channel — open to authenticated listeners.
    // The UUID session_id provides sufficient secrecy.
    return true;
});
