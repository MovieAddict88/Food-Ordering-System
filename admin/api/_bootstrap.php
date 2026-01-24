<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

admin_require_login();

header('Content-Type: application/json; charset=utf-8');

function admin_api_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
