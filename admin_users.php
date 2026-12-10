<?php
require_once __DIR__ . '/includes/auth.php';
requireAdmin();
$pdo = db();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create_user') {
            $username = trim($_POST['username'] ?? '');
            $name     = trim($_POST['display_name'] ?? '');
            $role     = ($_POST['role'] ?? 'teacher') === 'admin' ? 'admin' : 'teacher';
            $password = $_POST['password'] ?? '';
            if ($username === '' || $name === '' || strlen($password) < 6) {
                throw new Exception('Username, naam aur kam-se-kam 6 character ka password chahiye.');
            }
            $pdo->prepare('INSERT INTO users (username, password_hash, role, display_name) VALUES (?,?,?,?)')
                ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $name]);
            $msg = "User '$username' ($role) ban gaya.";
        } elseif ($action === 'assign_classes') {
            $userId = (int)$_POST['user_id'];
            $ids = array_map('intval', $_POST['class_ids'] ?? []);
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM teacher_classes WHERE user_id = ?')->execute([$userId]);
            $ins = $pdo->prepare('INSERT INTO teacher_classes (user_id, class_id) VALUES (?,?)');
            foreach ($ids as $cid) $ins->execute([$userId, $cid]);
            $pdo->commit();
            $msg = 'Teacher ki classes save ho gayin.';
        } elseif ($action === 'reset_password') {
            $userId = (int)$_POST['user_id'];
            $password = $_POST['password'] ?? '';
            if (strlen($password) < 6) throw new Exception('Password kam-se-kam 6 character ka ho.');
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $msg = 'Password reset ho gaya.';
        } elseif ($action === 'toggle_active') {
            $userId = (int)$_POST['user_id'];
            if ($userId === (int)$_SESSION['user_id']) {
                throw new Exception('Apna khud ka account band nahi kar sakte.');
            }
            $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$userId]);
            $msg = 'Account status badal gaya.';
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $ex->getMessage();
    }
}

$users = $pdo->query('SELECT * FROM users ORDER BY role, display_name')->fetchAll();
$classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order, class_name')->fetchAll();
$assignMap = [];
foreach ($pdo->query('SELECT user_id, class_id FROM teacher_classes')->fetchAll() as $r) {
    $assignMap[(int)$r['user_id']][] = (int)$r['class_id'];
}
$className = [];
foreach ($classes as $c) $className[(int)$c['id']] = $c['class_name'] . '-' . $c['section'];

$pageTitle = 'Teachers & Users';
require __DIR__ . '/includes/header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h2>Naya Teacher / Admin Banao</h2>
    <form method="post" class="row">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="create_user">
        <div><label>Naam</label><input name="display_name" placeholder="Ramesh Sir" required></div>
        <div><label>Username</label><input name="username" placeholder="ramesh" required></div>
        <div><label>Password</label><input name="password" type="text" placeholder="kam se kam 6 character" required></div>
        <div><label>Role</label>
            <select name="role"><option value="teacher">Teacher</option><option value="admin">Admin</option></select>
        </div>
        <div style="flex:0 0 auto"><button class="btn">Create</button></div>
    </form>
</div>

<div class="card">
    <h2>Users</h2>
    <table class="register">
        <thead><tr><th style="text-align:left">Naam</th><th>Username</th><th>Role</th><th>Classes</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td class="name"><?= e($u['display_name']) ?></td>
                <td><?= e($u['username']) ?></td>
                <td><?= $u['role'] === 'admin' ? '<b>Admin</b>' : 'Teacher' ?></td>
                <td><?= $u['role'] === 'admin' ? 'Sab classes' :
                    e(implode(', ', array_map(fn($id) => $className[$id] ?? $id, $assignMap[(int)$u['id']] ?? [])) ?: '—') ?></td>
                <td><?= (int)$u['is_active'] === 1 ? 'Active' : '<span style="color:#b3261e">Band</span>' ?></td>
                <td>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_active">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <button class="btn small ghost"><?= (int)$u['is_active'] === 1 ? 'Band Karo' : 'Chalu Karo' ?></button>
                    </form>
                </td>
            </tr>
            <?php if ($u['role'] === 'teacher'): ?>
            <tr>
                <td colspan="6" style="text-align:left;background:#fbfcfe">
                    <form method="post" class="row" style="align-items:center">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="action" value="assign_classes">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <span style="font-weight:700;color:#1e3a5f"><?= e($u['display_name']) ?> ki classes:</span>
                        <?php foreach ($classes as $c): ?>
                        <label style="flex:0 0 auto;font-weight:500">
                            <input type="checkbox" name="class_ids[]" value="<?= (int)$c['id'] ?>"
                                   <?= in_array((int)$c['id'], $assignMap[(int)$u['id']] ?? [], true) ? 'checked' : '' ?>
                                   style="width:auto"> <?= e($c['class_name'] . '-' . $c['section']) ?>
                        </label>
                        <?php endforeach; ?>
                        <button class="btn small">Save</button>
                    </form>
                    <form method="post" class="row" style="align-items:center;margin-top:8px">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <div style="max-width:240px"><input name="password" type="text" placeholder="Naya password"></div>
                        <button class="btn small ghost">Password Reset</button>
                    </form>
                </td>
            </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
