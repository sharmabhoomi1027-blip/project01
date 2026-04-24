<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_method('POST');
$pdo = get_pdo();
$userId = require_auth();
$data = parse_request_data();
$message = trim((string) ($data['message'] ?? ''));

if ($message === '') {
    json_response(['ok' => false, 'error' => 'Message is required'], 422);
}

$store = $pdo->prepare('INSERT INTO chat_messages (user_id, sender, message) VALUES (:user_id, :sender, :message)');
$store->execute(['user_id' => $userId, 'sender' => 'user', 'message' => $message]);

$statsStmt = $pdo->prepare("
    SELECT
      COUNT(*) AS total_tasks,
      SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_tasks,
      SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END) AS todo_tasks
    FROM tasks
    WHERE user_id = :user_id
");
$statsStmt->execute(['user_id' => $userId]);
$stats = $statsStmt->fetch() ?: ['total_tasks' => 0, 'done_tasks' => 0, 'todo_tasks' => 0];

$suggestion = 'Nice momentum. Keep your focus block short and clear.';
if ((int) $stats['todo_tasks'] > 5) {
    $suggestion = 'You have many pending tasks. Pick one high-impact task and finish it before adding new ones.';
} elseif ((int) $stats['done_tasks'] === 0 && (int) $stats['total_tasks'] > 0) {
    $suggestion = 'Start with a quick win task to trigger your streak and build motivation.';
} elseif (str_contains(strtolower($message), 'streak')) {
    $suggestion = 'To keep streaks alive, complete at least one task daily and set a reminder for your usual work window.';
}

$botReply = 'Smart suggestion: ' . $suggestion;
$store->execute(['user_id' => $userId, 'sender' => 'bot', 'message' => $botReply]);

$historyStmt = $pdo->prepare("
    SELECT sender, message, created_at
    FROM chat_messages
    WHERE user_id = :user_id
    ORDER BY created_at DESC
    LIMIT 20
");
$historyStmt->execute(['user_id' => $userId]);
$history = array_reverse($historyStmt->fetchAll());

json_response(['ok' => true, 'reply' => $botReply, 'messages' => $history]);
