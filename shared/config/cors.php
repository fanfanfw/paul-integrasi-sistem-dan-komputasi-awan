<?php

$port = env('PUBLIC_RESERVATION_PORT', 8001);

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PATCH', 'OPTIONS'],
    'allowed_origins' => ["http://localhost:$port", "http://127.0.0.1:$port"],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type'],
    'exposed_headers' => [],
    'max_age' => 300,
    'supports_credentials' => false,
];
