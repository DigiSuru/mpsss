<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if ($u && (int)($u['is_active'] ?? 1) === 1 && password_verify($password, $u['password_hash'])) {
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['username'] = $u['username'];
        $_SESSION['display_name'] = $u['display_name'];
        $_SESSION['role'] = $u['role'] ?? 'teacher';
        header('Location: index.php');
        exit;
    }
    $error = 'Galat username ya password.';
}

$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:420px;margin:40px auto">
    <h2>Login</h2>
    <?php if ($error): ?><div class="msg err"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <div style="margin-bottom:12px">
            <label>Username</label>
            <input name="username" required autofocus>
        </div>
        <div style="margin-bottom:16px">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button class="btn" style="width:100%">Login</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
