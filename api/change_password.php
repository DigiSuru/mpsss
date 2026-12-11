<?php
require_once __DIR__ . '/_common.php';
$user = apiUser();
$pdo = db();
$b = body();

$st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
$st->execute([$user['id']]);
$hash = $st->fetchColumn();

if (!$hash || !password_verify($b['current_password'] ?? '', $hash)) {
    jsonErr('Current password galat hai.', 422);
}
$new = $b['new_password'] ?? '';
if (strlen($new) < 6) jsonErr('Naya password kam-se-kam 6 character ka ho.', 422);

$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
    ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
jsonOut(['ok' => true]);
