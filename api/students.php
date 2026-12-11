<?php
require_once __DIR__ . '/_common.php';
$user = apiUser();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $classId = (int)($_GET['class_id'] ?? 0);
    if (!$classId) jsonErr('class_id chahiye.', 422);
    if (!apiCanAccessClass($user, $classId)) jsonErr('Is class ka access nahi hai.', 403);
    $st = $pdo->prepare('SELECT id, roll_no, student_name, father_name, status
                         FROM students WHERE class_id = ? ORDER BY status, roll_no');
    $st->execute([$classId]);
    jsonOut(['students' => $st->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($user['role'] !== 'admin') jsonErr('Student edit sirf Admin kar sakta hai.', 403);
    $b = body();
    $action = $b['action'] ?? '';
    if ($action === 'update') {
        $sid = (int)($b['student_id'] ?? 0);
        $name = trim($b['student_name'] ?? '');
        $father = trim($b['father_name'] ?? '');
        $roll = (int)($b['roll_no'] ?? 0);
        if (!$sid || $name === '' || $roll <= 0) jsonErr('Naam aur sahi Roll No chahiye.', 422);
        $pdo->prepare('UPDATE students SET student_name = ?, father_name = ?, roll_no = ? WHERE id = ?')
            ->execute([$name, $father ?: null, $roll, $sid]);
        jsonOut(['ok' => true]);
    }
    if ($action === 'toggle_left') {
        $sid = (int)($b['student_id'] ?? 0);
        $pdo->prepare("UPDATE students SET status = IF(status='active','left','active') WHERE id = ?")
            ->execute([$sid]);
        jsonOut(['ok' => true]);
    }
    jsonErr('Unknown action', 422);
}

jsonErr('Method not allowed', 405);
