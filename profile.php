<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_pdo();
$userId = require_auth();
$action = $_GET['action'] ?? 'get';

if ($action === 'get') {
    $stmt = $pdo->prepare('SELECT id, name, email, avatar_style, avatar_color, dark_mode FROM users WHERE id = :id');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();
    json_response(['ok' => true, 'profile' => $user]);
}

if ($action === 'update') {
    require_method('POST');
    $data = parse_request_data();
    $name = trim((string) ($data['name'] ?? ''));
    $avatarStyle = trim((string) ($data['avatar_style'] ?? 'circle'));
    $avatarColor = trim((string) ($data['avatar_color'] ?? '#0f766e'));
    $darkMode = !empty($data['dark_mode']) ? 1 : 0;

    if ($name === '') {
        json_response(['ok' => false, 'error' => 'Name is required'], 422);
    }

    $allowedStyles = ['circle', 'square', 'diamond'];
    if (!in_array($avatarStyle, $allowedStyles, true)) {
        $avatarStyle = 'circle';
    }

    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $avatarColor)) {
        $avatarColor = '#0f766e';
    }

    $stmt = $pdo->prepare("
        UPDATE users
        SET name = :name, avatar_style = :avatar_style, avatar_color = :avatar_color, dark_mode = :dark_mode
        WHERE id = :id
    ");
    $stmt->execute([
        'name' => $name,
        'avatar_style' => $avatarStyle,
        'avatar_color' => $avatarColor,
        'dark_mode' => $darkMode,
        'id' => $userId,
    ]);

    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 404);
