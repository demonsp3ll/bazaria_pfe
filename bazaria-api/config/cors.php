<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    // Using Bearer tokens, not Sanctum SPA cookies
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Set FRONTEND_ORIGIN in .env if you need a different one
'allowed_origins' => explode(',', env('FRONTEND_ORIGINS', 'http://localhost:5173,https://localhost:5173')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // Bearer tokens -> no cookies
    'supports_credentials' => false,

];
