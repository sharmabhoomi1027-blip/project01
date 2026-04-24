<?php
declare(strict_types=1);

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $parsed = json_decode($raw, true);
    return is_array($parsed) ? $parsed : [];
}

function require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        json_response(['ok' => false, 'error' => 'Invalid method'], 405);
    }
}

function parse_request_data(): array
{
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        return get_json_input();
    }
    return $_POST;
}

function calculate_streak(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("
        SELECT DATE(completed_at) AS completed_day
        FROM tasks
        WHERE user_id = :user_id
          AND status = 'done'
          AND completed_at IS NOT NULL
        GROUP BY DATE(completed_at)
        ORDER BY completed_day DESC
    ");
    $stmt->execute(['user_id' => $userId]);
    $days = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!$days) {
        return 0;
    }

    $today = new DateTimeImmutable('today');
    $streak = 0;

    foreach ($days as $index => $day) {
        $completedDate = new DateTimeImmutable((string) $day);
        $target = $today->sub(new DateInterval('P' . $index . 'D'));
        if ($completedDate->format('Y-m-d') !== $target->format('Y-m-d')) {
            break;
        }
        $streak++;
    }

    return $streak;
}
