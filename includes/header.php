<?php
require_once __DIR__ . '/auth.php';
$user = currentUser();
$pageTitle = $pageTitle ?? 'Marks System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> — <?= e(SCHOOL_NAME) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar no-print">
    <div class="brand">
        <div class="brand-name"><?= e(SCHOOL_NAME) ?></div>
        <div class="brand-sub"><?= e(SCHOOL_TAGLINE) ?> · Session <?= e(CURRENT_SESSION) ?>
            <?php if ($user): ?> · <?= $user['role'] === 'admin' ? 'Admin Panel' : 'Teacher Panel' ?><?php endif; ?>
        </div>
    </div>
    <?php if ($user): ?>
    <nav class="nav">
        <a href="index.php">Dashboard</a>
        <a href="marks_entry.php">Marks Entry</a>
        <a href="register.php">Result Register</a>
        <a href="students.php">Students</a>
        <?php if ($user['role'] === 'admin'): ?>
        <a href="setup.php">Setup</a>
        <a href="admin_users.php">Teachers</a>
        <?php endif; ?>
        <a href="change_password.php">Password</a>
        <a href="logout.php">Logout (<?= e($user['display_name']) ?>)</a>
    </nav>
    <?php endif; ?>
</header>
<main class="container">
