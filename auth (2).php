<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user_id(): ?int
{
    $id = $_SESSION['user_id'] ?? null;
    return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
}

function require_auth(): int
{
    $userId = current_user_id();
    if (!$userId) {
        json_response(['ok' => false, 'error' => 'Unauthorized'], 401);
    }
    return $userId;
}
