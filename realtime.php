<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_pdo();
$userId = require_auth();

$notifStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
$notifStmt->execute(['user_id' => $userId]);
$unread = (int) $notifStmt->fetchColumn();

$streak = calculate_streak($pdo, $userId);

$recentStmt = $pdo->prepare("
    SELECT id, title, status, updated_at
    FROM tasks
    WHERE user_id = :user_id
    ORDER BY updated_at DESC
    LIMIT 5
");
$recentStmt->execute(['user_id' => $userId]);

json_response([
    'ok' => true,
    'realtime' => [
        'unread_notifications' => $unread,
        'streak' => $streak,
        'recent_tasks' => $recentStmt->fetchAll(),
    ],
]);
