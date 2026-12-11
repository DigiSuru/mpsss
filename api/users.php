<?php
require_once __DIR__ . '/_common.php';
$admin = apiAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $users = $pdo->query('SELECT id, username, display_name, role, is_active FROM users ORDER BY role, display_name')->fetchAll();
    $assign = [];
    foreach ($pdo->query('SELECT user_id, class_id FROM teacher_classes')->fetchAll() as $r) {
        $assign[(int)$r['user_id']][] = (int)$r['class_id'];
    }
    foreach ($users as &$u) {
        $u['id'] = (int)$u['id'];
        $u['is_active'] = (int)$u['is_active'];
        $u['class_ids'] = $assign[$u['id']] ?? [];
    }
    jsonOut([
        'users' => $users,
        'classes' => $pdo->query('SELECT id, class_name, section FROM classes ORDER BY sort_order, class_name')->fetchAll(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = body();
    $action = $b['action'] ?? '';
    try {
        if ($action === 'create') {
            $username = trim($b['username'] ?? '');
            $name = trim($b['display_name'] ?? '');
            $role = ($b['role'] ?? 'teacher') === 'admin' ? 'admin' : 'teacher';
            $password = $b['password'] ?? '';
            if ($username === '' || $name === '' || strlen($password) < 6) {
                jsonErr('Username, naam aur kam-se-kam 6 character ka password chahiye.', 422);
            }
            $pdo->prepare('INSERT INTO users (username, password_hash, role, display_name) VALUES (?,?,?,?)')
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $name]);
            jsonOut(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }
        if ($action === 'assign') {
            $userId = (int)($b['user_id'] ?? 0);
            $ids = array_map('intval', $b['class_ids'] ?? []);
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM teacher_classes WHERE user_id = ?')->execute([$userId]);
            $ins = $pdo->prepare('INSERT INTO teacher_classes (user_id, class_id) VALUES (?,?)');
            foreach ($ids as $cid) $ins->execute([$userId, $cid]);
            $pdo->commit();
            jsonOut(['ok' => true]);
        }
        if ($action === 'reset_password') {
            $userId = (int)($b['user_id'] ?? 0);
            $password = $b['password'] ?? '';
            if (strlen($password) < 6) jsonErr('Password kam-se-kam 6 character ka ho.', 422);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $pdo->prepare('DELETE FROM api_tokens WHERE user_id = ?')->execute([$userId]);
            jsonOut(['ok' => true]);
        }
        if ($action === 'toggle_active') {
            $userId = (int)($b['user_id'] ?? 0);
            if ($userId === $admin['id']) jsonErr('Apna khud ka account band nahi kar sakte.', 422);
            $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$userId]);
            jsonOut(['ok' => true]);
        }
        jsonErr('Unknown action', 422);
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        jsonErr('Database error — username pehle se ho sakta hai.', 422);
    }
}

jsonErr('Method not allowed', 405);
