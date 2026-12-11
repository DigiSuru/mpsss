<?php
require_once __DIR__ . '/_common.php';
$admin = apiAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $classes  = $pdo->query('SELECT id, class_name, section, sort_order FROM classes ORDER BY sort_order, class_name')->fetchAll();
    $subjects = $pdo->query('SELECT id, subject_name, sort_order FROM subjects ORDER BY sort_order, subject_name')->fetchAll();
    $exams    = $pdo->query('SELECT id, exam_name, session FROM exams ORDER BY sort_order, id')->fetchAll();
    $classSubjects = [];
    foreach ($pdo->query('SELECT class_id, subject_id FROM class_subjects')->fetchAll() as $r) {
        $classSubjects[(int)$r['class_id']][] = (int)$r['subject_id'];
    }
    $examMax = [];
    foreach ($pdo->query('SELECT exam_id, subject_id, max_marks FROM exam_subjects')->fetchAll() as $r) {
        $examMax[(int)$r['exam_id']][(int)$r['subject_id']] = (float)$r['max_marks'];
    }
    jsonOut([
        'classes' => $classes, 'subjects' => $subjects, 'exams' => $exams,
        'class_subjects' => $classSubjects, 'exam_max' => $examMax,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = body();
    $action = $b['action'] ?? '';
    try {
        if ($action === 'add_class') {
            $name = trim($b['class_name'] ?? '');
            $section = trim($b['section'] ?? 'A') ?: 'A';
            if ($name === '') jsonErr('Class name khaali hai.', 422);
            $pdo->prepare('INSERT INTO classes (class_name, section, sort_order) VALUES (?,?,?)')
                ->execute([$name, $section, (int)($b['sort_order'] ?? 0)]);
            jsonOut(['ok' => true, 'message' => "Class $name-$section add ho gayi."]);
        }
        if ($action === 'add_subject') {
            $name = trim($b['subject_name'] ?? '');
            if ($name === '') jsonErr('Subject name khaali hai.', 422);
            $pdo->prepare('INSERT INTO subjects (subject_name, sort_order) VALUES (?,?)')
                ->execute([$name, (int)($b['sort_order'] ?? 0)]);
            jsonOut(['ok' => true, 'message' => "Subject $name add ho gaya."]);
        }
        if ($action === 'class_subjects') {
            $classId = (int)($b['class_id'] ?? 0);
            $ids = array_map('intval', $b['subject_ids'] ?? []);
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM class_subjects WHERE class_id = ?')->execute([$classId]);
            $ins = $pdo->prepare('INSERT INTO class_subjects (class_id, subject_id) VALUES (?,?)');
            foreach ($ids as $sid) $ins->execute([$classId, $sid]);
            $pdo->commit();
            jsonOut(['ok' => true, 'message' => 'Class ke subjects save ho gaye.']);
        }
        if ($action === 'add_exam') {
            $name = trim($b['exam_name'] ?? '');
            if ($name === '') jsonErr('Exam name khaali hai.', 422);
            $pdo->prepare('INSERT INTO exams (exam_name, session, sort_order) VALUES (?,?,?)')
                ->execute([$name, CURRENT_SESSION, (int)($b['sort_order'] ?? 0)]);
            jsonOut(['ok' => true, 'message' => "Exam $name add ho gaya."]);
        }
        if ($action === 'exam_max_marks') {
            $examId = (int)($b['exam_id'] ?? 0);
            $pdo->beginTransaction();
            $up = $pdo->prepare(
                'INSERT INTO exam_subjects (exam_id, subject_id, max_marks) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks)');
            foreach (($b['max_marks'] ?? []) as $sid => $max) {
                if ($max === '' || $max === null) continue;
                $up->execute([$examId, (int)$sid, (float)$max]);
            }
            $pdo->commit();
            jsonOut(['ok' => true, 'message' => 'Max marks save ho gaye.']);
        }
        if ($action === 'add_students') {
            $classId = (int)($b['class_id'] ?? 0);
            $lines = preg_split('/\r\n|\r|\n/', trim($b['student_list'] ?? ''));
            $ins = $pdo->prepare(
                'INSERT INTO students (class_id, roll_no, student_name, father_name) VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE student_name = VALUES(student_name), father_name = VALUES(father_name)');
            $n = 0;
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') continue;
                $parts = array_map('trim', explode(',', $line));
                if (count($parts) < 2 || !is_numeric($parts[0])) continue;
                $ins->execute([$classId, (int)$parts[0], $parts[1], $parts[2] ?? null]);
                $n++;
            }
            jsonOut(['ok' => true, 'message' => "$n student(s) save ho gaye."]);
        }
        jsonErr('Unknown action', 422);
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        jsonErr('Database error — ye pehle se ho sakta hai.', 422);
    }
}

jsonErr('Method not allowed', 405);
