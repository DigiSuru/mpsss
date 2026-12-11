<?php
require_once __DIR__ . '/_common.php';
$user = apiUser();
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
    db()->prepare('DELETE FROM api_tokens WHERE token_hash = ?')
        ->execute([hash('sha256', trim($m[1]))]);
}
jsonOut(['ok' => true]);
