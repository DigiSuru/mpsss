<?php
/**
 * API common — CORS, JSON, token auth.
 * Frontend (Vercel) alag domain par hai, isliye cookie session ki jagah
 * Bearer token use hota hai. Token DB me hash karke rakha jata hai.
 */
require_once __DIR__ . '/../includes/db.php';

// Frontend ka domain yahan dalo (Vercel wala). '*' sirf testing ke liye hai —
// live par apna domain hi rakho, jaise 'https://mpsss.dpdns.org'
define('FRONTEND_ORIGIN', '*');

header('Access-Control-Allow-Origin: ' . FRONTEND_ORIGIN);
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function jsonOut($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonErr(string $msg, int $code = 400): void {
    jsonOut(['error' => $msg], $code);
}

function body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Bearer token se user nikalo; nahi mile to 401. */
function apiUser(): array {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
        jsonErr('Login chahiye.', 401);
    }
    $hash = hash('sha256', trim($m[1]));
    $st = db()->prepare(
        'SELECT u.id, u.username, u.display_name, u.role, u.is_active
         FROM api_tokens t JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ? AND t.expires_at > NOW()');
    $st->execute([$hash]);
    $u = $st->fetch();
    if (!$u || (int)$u['is_active'] !== 1) {
        jsonErr('Session khatam — dobara login karo.', 401);
    }
    $u['id'] = (int)$u['id'];
    return $u;
}

function apiAdmin(): array {
    $u = apiUser();
    if ($u['role'] !== 'admin') jsonErr('Ye sirf Admin ke liye hai.', 403);
    return $u;
}

/** Teacher ki class IDs; admin ke liye null (sab). */
function apiAllowedClassIds(array $user): ?array {
    if ($user['role'] === 'admin') return null;
    $st = db()->prepare('SELECT class_id FROM teacher_classes WHERE user_id = ?');
    $st->execute([$user['id']]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function apiCanAccessClass(array $user, int $classId): bool {
    $allowed = apiAllowedClassIds($user);
    return $allowed === null || in_array($classId, $allowed, true);
}

function apiVisibleClasses(array $user): array {
    $allowed = apiAllowedClassIds($user);
    if ($allowed === null) {
        return db()->query('SELECT id, class_name, section FROM classes ORDER BY sort_order, class_name')->fetchAll();
    }
    if (!$allowed) return [];
    $in = implode(',', array_fill(0, count($allowed), '?'));
    $st = db()->prepare("SELECT id, class_name, section FROM classes WHERE id IN ($in) ORDER BY sort_order, class_name");
    $st->execute($allowed);
    return $st->fetchAll();
}
