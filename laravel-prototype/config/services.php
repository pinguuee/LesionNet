<?php

return [
    'lesion_classifier' => [
        'api_url' => env('LESION_API_URL', 'http://127.0.0.1:5000'),
        'timeout' => (int) env('LESION_API_TIMEOUT', 180),
    ],
];
