<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_pdo();
$userId = require_auth();
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $date = trim((string) ($_GET['date'] ?? ''));

    $sql = "
        SELECT t.id, t.title, t.description, t.status, t.due_date, t.reminder_at, t.completed_at,
               c.id AS category_id, c.name AS category_name
        FROM tasks t
        LEFT JOIN categories c ON c.id = t.category_id
        WHERE t.user_id = :user_id
    ";
    $params = ['user_id' => $userId];

    if ($date !== '') {
        $sql .= " AND DATE(t.created_at) = :date ";
        $params['date'] = $date;
    }

    $sql .= " ORDER BY t.status ASC, t.due_date ASC, t.created_at DESC ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(['ok' => true, 'tasks' => $stmt->fetchAll()]);
}

if ($action === 'create') {
    require_method('POST');
    $data = parse_request_data();
    $title = trim((string) ($data['title'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
    $dueDate = trim((string) ($data['due_date'] ?? ''));
    $reminderAt = trim((string) ($data['reminder_at'] ?? ''));

    if ($title === '') {
        json_response(['ok' => false, 'error' => 'Task title is required'], 422);
    }

    if ($categoryId) {
        $c = $pdo->prepare('SELECT id FROM categories WHERE id = :id AND user_id = :user_id');
        $c->execute(['id' => $categoryId, 'user_id' => $userId]);
        if (!$c->fetch()) {
            $categoryId = null;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO tasks (user_id, category_id, title, description, due_date, reminder_at, status)
        VALUES (:user_id, :category_id, :title, :description, :due_date, :reminder_at, 'todo')
    ");
    $stmt->execute([
        'user_id' => $userId,
        'category_id' => $categoryId,
        'title' => $title,
        'description' => $description ?: null,
        'due_date' => $dueDate ?: null,
        'reminder_at' => $reminderAt ?: null,
    ]);

    $notif = $pdo->prepare('INSERT INTO notifications (user_id, message) VALUES (:user_id, :message)');
    $notif->execute(['user_id' => $userId, 'message' => 'New task added: ' . $title]);

    json_response(['ok' => true, 'task_id' => (int) $pdo->lastInsertId()]);
}

if ($action === 'update_status') {
    require_method('POST');
    $data = parse_request_data();
    $taskId = (int) ($data['task_id'] ?? 0);
    $status = (string) ($data['status'] ?? '');
    $allowed = ['todo', 'in_progress', 'done'];

    if ($taskId <= 0 || !in_array($status, $allowed, true)) {
        json_response(['ok' => false, 'error' => 'Invalid task update payload'], 422);
    }

    $completedAt = $status === 'done' ? date('Y-m-d H:i:s') : null;
    $stmt = $pdo->prepare("
        UPDATE tasks
        SET status = :status, completed_at = :completed_at
        WHERE id = :id AND user_id = :user_id
    ");
    $stmt->execute([
        'status' => $status,
        'completed_at' => $completedAt,
        'id' => $taskId,
        'user_id' => $userId,
    ]);

    if ($status === 'done') {
        $notif = $pdo->prepare('INSERT INTO notifications (user_id, message) VALUES (:user_id, :message)');
        $notif->execute(['user_id' => $userId, 'message' => 'Task completed! Keep your streak alive.']);
    }

    json_response(['ok' => true]);
}

if ($action === 'delete') {
    require_method('POST');
    $data = parse_request_data();
    $taskId = (int) ($data['task_id'] ?? 0);
    if ($taskId <= 0) {
        json_response(['ok' => false, 'error' => 'Invalid task id'], 422);
    }

    $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :user_id');
    $stmt->execute(['id' => $taskId, 'user_id' => $userId]);
    json_response(['ok' => true]);
}

if ($action === 'categories') {
    $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE user_id = :user_id ORDER BY name ASC');
    $stmt->execute(['user_id' => $userId]);
    json_response(['ok' => true, 'categories' => $stmt->fetchAll()]);
}

if ($action === 'add_category') {
    require_method('POST');
    $data = parse_request_data();
    $name = trim((string) ($data['name'] ?? ''));
    if ($name === '') {
        json_response(['ok' => false, 'error' => 'Category name is required'], 422);
    }

    $stmt = $pdo->prepare('INSERT INTO categories (user_id, name) VALUES (:user_id, :name)');
    $stmt->execute(['user_id' => $userId, 'name' => $name]);
    json_response(['ok' => true, 'category_id' => (int) $pdo->lastInsertId()]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 404);
