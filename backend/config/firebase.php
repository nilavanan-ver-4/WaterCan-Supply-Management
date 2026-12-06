<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Firebase (FCM + Realtime Database)
    |--------------------------------------------------------------------------
    |
    | FCM is used for push notifications on every order status change.
    | Realtime Database is optional — the public app also supports polling
    | the REST tracking endpoint, so the API works without Firebase.
    |
    */

    'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
    'project_id' => env('FIREBASE_PROJECT_ID'),
    'database_url' => env('FIREBASE_DATABASE_URL'),
    'messaging_enabled' => env('FIREBASE_MESSAGING_ENABLED', true),

];
