<?php

return [
    // Firebase Cloud Messaging — push notifications (SRS §2.9.1.4).
    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY'),
        'project_id' => env('FCM_PROJECT_ID'),
        'endpoint' => env('FCM_ENDPOINT', 'https://fcm.googleapis.com/fcm/send'),
    ],

    // Mapping SDK — delivery navigation & tracking.
    'maps' => [
        'provider' => env('MAPS_PROVIDER', 'google'),
        'google_key' => env('GOOGLE_MAPS_API_KEY'),
    ],
];
