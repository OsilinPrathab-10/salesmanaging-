<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Firebase Cloud Messaging (FCM) integration.
    | Used for sending push notifications to mobile devices.
    |
    */

    'credentials_path' => storage_path('app/firebase/firebase-credentials.json'),

    'project_id' => env('FCM_PROJECT_ID', ''),

    'server_key' => env('FCM_SERVER_KEY', ''), // Legacy server key (fallback)

    'enabled' => env('FCM_ENABLED', true),

    'default_priority' => 'high',

    'retry_attempts' => 3,

    'retry_delay' => 1000, // milliseconds

    'timeout' => 30, // seconds
];
