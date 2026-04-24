<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_pdo();
$userId = require_auth();
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $pdo->prepare("
        SELECT id, message, is_read, created_at
        FROM notifications
        WHERE user_id = :user_id
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute(['user_id' => $userId]);
    json_response(['ok' => true, 'notifications' => $stmt->fetchAll()]);
}

if ($action === 'mark_read') {
    require_method('POST');
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $userId]);
    json_response(['ok' => true]);
}

if ($action === 'check_reminders') {
    $stmt = $pdo->prepare("
        SELECT id, title
        FROM tasks
        WHERE user_id = :user_id
          AND reminder_at IS NOT NULL
          AND reminder_at <= NOW()
          AND status != 'done'
        ORDER BY reminder_at ASC
        LIMIT 10
    ");
    $stmt->execute(['user_id' => $userId]);
    $dueReminders = $stmt->fetchAll();

    foreach ($dueReminders as $reminder) {
        $insert = $pdo->prepare('INSERT INTO notifications (user_id, message) VALUES (:user_id, :message)');
        $insert->execute([
            'user_id' => $userId,
            'message' => 'Reminder: ' . $reminder['title'],
        ]);

        $clear = $pdo->prepare('UPDATE tasks SET reminder_at = NULL WHERE id = :id AND user_id = :user_id');
        $clear->execute(['id' => (int) $reminder['id'], 'user_id' => $userId]);
    }

    json_response(['ok' => true, 'triggered' => count($dueReminders)]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 404);
