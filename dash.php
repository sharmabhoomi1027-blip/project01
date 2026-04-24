<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_pdo();
$userId = require_auth();

$counts = $pdo->prepare("
    SELECT
        COUNT(*) AS total_tasks,
        SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_tasks,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_tasks,
        SUM(CASE WHEN status = 'todo' THEN 1 ELSE 0 END) AS todo_tasks
    FROM tasks
    WHERE user_id = :user_id
");
$counts->execute(['user_id' => $userId]);
$summary = $counts->fetch() ?: [];

$weekly = $pdo->prepare("
    SELECT DATE(created_at) AS day, COUNT(*) AS created_count
    FROM tasks
    WHERE user_id = :user_id
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
");
$weekly->execute(['user_id' => $userId]);
$weeklyRows = $weekly->fetchAll();

$chartMap = [];
foreach ($weeklyRows as $row) {
    $chartMap[$row['day']] = (int) $row['created_count'];
}

$labels = [];
$values = [];
for ($i = 6; $i >= 0; $i--) {
    $day = (new DateTimeImmutable('today'))->sub(new DateInterval('P' . $i . 'D'))->format('Y-m-d');
    $labels[] = $day;
    $values[] = $chartMap[$day] ?? 0;
}

$streak = calculate_streak($pdo, $userId);
$totalTasks = (int) ($summary['total_tasks'] ?? 0);
$doneTasks = (int) ($summary['done_tasks'] ?? 0);
$completionRate = $totalTasks > 0 ? round(($doneTasks / $totalTasks) * 100, 1) : 0;

json_response([
    'ok' => true,
    'stats' => [
        'total_tasks' => $totalTasks,
        'done_tasks' => $doneTasks,
        'in_progress_tasks' => (int) ($summary['in_progress_tasks'] ?? 0),
        'todo_tasks' => (int) ($summary['todo_tasks'] ?? 0),
        'streak' => $streak,
        'completion_rate' => $completionRate,
    ],
    'chart' => [
        'labels' => $labels,
        'values' => $values,
    ],
]);
