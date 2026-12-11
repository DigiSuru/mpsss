<?php
require_once __DIR__ . '/_common.php';
$pdo = db();
$b = body();
$username = trim($b['username'] ?? '');
$password = $b['password'] ?? '';

$st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
$st->execute([$username]);
$u = $st->fetch();

if (!$u || (int)$u['is_active'] !== 1 || !password_verify($password, $u['password_hash'])) {
    jsonErr('Username ya password galat hai.', 401);
}

$token = bin2hex(random_bytes(32));
$pdo->prepare('INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))')
    ->execute([(int)$u['id'], hash('sha256', $token)]);

jsonOut([
    'token' => $token,
    'user' => [
        'id' => (int)$u['id'],
        'username' => $u['username'],
        'display_name' => $u['display_name'],
        'role' => $u['role'],
    ],
    'school' => ['name' => SCHOOL_NAME, 'tagline' => SCHOOL_TAGLINE, 'session' => CURRENT_SESSION],
]);
