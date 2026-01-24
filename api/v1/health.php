<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_json([
    'ok' => true,
    'data' => [
        'service' => 'food-delivery-api',
        'time' => date('c'),
        'hosting_hint' => 'If your host blocks non-browser clients, set a standard User-Agent and enable redirects in your HTTP client.',
    ],
]);
