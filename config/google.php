<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Google Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application. This value is used when the
    | framework needs to display the application name in Google API requests.
    |
    */
    'application_name' => env('GOOGLE_APPLICATION_NAME', 'DRL System'),

    /*
    |--------------------------------------------------------------------------
    | Google Calendar API Credentials
    |--------------------------------------------------------------------------
    |
    | Path to the Google Service Account credentials JSON file.
    | You can get this file from Google Cloud Console.
    |
    */
    'credentials_path' => env('GOOGLE_APPLICATION_CREDENTIALS'),

    /*
    |--------------------------------------------------------------------------
    | Google Calendar ID
    |--------------------------------------------------------------------------
    |
    | The Calendar ID where events will be created.
    | Usually this is the email of the service account or 'primary' for user's main calendar.
    |
    */
    'calendar_id' => env('GOOGLE_CALENDAR_ID', 'primary'),

    /*
    |--------------------------------------------------------------------------
    | Google Service Account Email
    |--------------------------------------------------------------------------
    |
    | The email address of the service account.
    | This is used for creating events on behalf of the service account.
    |
    */
    'service_account_email' => env('GOOGLE_SERVICE_ACCOUNT_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Google Calendar API Scopes
    |--------------------------------------------------------------------------
    |
    | The scopes required for Google Calendar API access.
    |
    */
    'scopes' => [
        'https://www.googleapis.com/auth/calendar',
        'https://www.googleapis.com/auth/calendar.events',
    ],
];
