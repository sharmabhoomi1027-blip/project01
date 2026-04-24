<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = get_pdo();
$action = $_GET['action'] ?? '';

if ($action === 'signup') {
    require_method('POST');
    $data = parse_request_data();
    $name = trim((string) ($data['name'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $password = (string) ($data['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        json_response(['ok' => false, 'error' => 'All fields are required'], 422);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'error' => 'Invalid email address'], 422);
    }

    if (strlen($password) < 8) {
        json_response(['ok' => false, 'error' => 'Password must be at least 8 characters'], 422);
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        json_response(['ok' => false, 'error' => 'Email already in use'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, avatar_style, avatar_color)
        VALUES (:name, :email, :password_hash, 'circle', '#0f766e')
    ");
    $insert->execute([
        'name' => $name,
        'email' => $email,
        'password_hash' => $hash,
    ]);

    $_SESSION['user_id'] = (int) $pdo->lastInsertId();
    json_response(['ok' => true]);
}

if ($action === 'login') {
    require_method('POST');
    $data = parse_request_data();
    $email = trim((string) ($data['email'] ?? ''));
    $password = (string) ($data['password'] ?? '');

    if ($email === '' || $password === '') {
        json_response(['ok' => false, 'error' => 'Email and password are required'], 422);
    }

    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        json_response(['ok' => false, 'error' => 'Invalid credentials'], 401);
    }

    $_SESSION['user_id'] = (int) $user['id'];
    json_response(['ok' => true]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_response(['ok' => true]);
}

if ($action === 'session') {
    $userId = current_user_id();
    if (!$userId) {
        json_response(['ok' => true, 'authenticated' => false]);
    }

    $stmt = $pdo->prepare('SELECT id, name, email, avatar_style, avatar_color, dark_mode FROM users WHERE id = :id');
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();
    json_response(['ok' => true, 'authenticated' => (bool) $user, 'user' => $user]);
}

json_response(['ok' => false, 'error' => 'Unknown action'], 404);
