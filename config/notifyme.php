<?php

return [

    /*
    |--------------------------------------------------------------------------
    | NotifyMe base URL
    |--------------------------------------------------------------------------
    |
    | Root URL of your NotifyMe instance (without /api/v1).
    | Example: https://test.upfine.app
    |
    */

    'base_url' => rtrim(env('NOTIFYME_BASE_URL', 'https://test.upfine.app'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Project credentials
    |--------------------------------------------------------------------------
    |
    | Create a project in the NotifyMe dashboard and copy both values.
    | The API secret is shown only once — store it in .env, never commit it.
    |
    */

    'api_key' => env('NOTIFYME_API_KEY'),

    'api_secret' => env('NOTIFYME_API_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    |
    | Retries apply only to transient failures — connection errors, 429 and
    | 5xx. Rejected credentials or failed validation fail immediately, since
    | repeating them changes nothing.
    |
    */

    'timeout' => (int) env('NOTIFYME_TIMEOUT', 10),

    'retries' => (int) env('NOTIFYME_RETRIES', 3),

    'retry_delay' => (int) env('NOTIFYME_RETRY_DELAY', 200),

];
