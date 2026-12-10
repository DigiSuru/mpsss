<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id'           => (int)$_SESSION['user_id'],
        'username'     => $_SESSION['username'] ?? '',
        'display_name' => $_SESSION['display_name'] ?? 'Admin',
        'role'         => $_SESSION['role'] ?? 'teacher',
    ];
}

function isAdmin(): bool {
    return (($_SESSION['role'] ?? '') === 'admin');
}

/** Sirf admin ke liye page — teacher aaye to dashboard par bhej do. */
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php?denied=1');
        exit;
    }
}

/** Teacher ki class IDs (admin ke liye null = sab classes). */
function allowedClassIds(): ?array {
    if (isAdmin()) return null;
    $st = db()->prepare('SELECT class_id FROM teacher_classes WHERE user_id = ?');
    $st->execute([(int)$_SESSION['user_id']]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Kya current user is class ko dekh/edit kar sakta hai? */
function canAccessClass(int $classId): bool {
    $allowed = allowedClassIds();
    return $allowed === null || in_array($classId, $allowed, true);
}

/** Class list jo current user ko dikhni chahiye. */
function visibleClasses(): array {
    $allowed = allowedClassIds();
    if ($allowed === null) {
        return db()->query('SELECT * FROM classes ORDER BY sort_order, class_name')->fetchAll();
    }
    if (!$allowed) return [];
    $in = implode(',', array_fill(0, count($allowed), '?'));
    $st = db()->prepare(
        "SELECT * FROM classes WHERE id IN ($in) ORDER BY sort_order, class_name");
    $st->execute($allowed);
    return $st->fetchAll();
}

function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfCheck(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Session expired — page refresh karke dobara try karo.');
    }
}
