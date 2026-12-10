<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pdo = db();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([(int)$_SESSION['user_id']]);
    $hash = $st->fetchColumn();
    if (!$hash || !password_verify($current, $hash)) {
        $err = 'Current password galat hai.';
    } elseif (strlen($new) < 6) {
        $err = 'Naya password kam-se-kam 6 character ka ho.';
    } elseif ($new !== $confirm) {
        $err = 'Naya password aur confirm password match nahi kar rahe.';
    } else {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['user_id']]);
        $msg = 'Password badal gaya.';
    }
}

$pageTitle = 'Change Password';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:460px;margin:30px auto">
    <h2>Password Badlo</h2>
    <?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <label>Current Password</label>
        <input type="password" name="current_password" required>
        <label style="margin-top:10px">Naya Password</label>
        <input type="password" name="new_password" required>
        <label style="margin-top:10px">Naya Password (dobara)</label>
        <input type="password" name="confirm_password" required>
        <button class="btn" style="margin-top:16px;width:100%">Password Badlo</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
