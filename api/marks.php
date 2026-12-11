<?php
require_once __DIR__ . '/_common.php';
$user = apiUser();
$pdo = db();

function classSubjects(PDO $pdo, int $classId, int $examId): array {
    $st = $pdo->prepare(
        'SELECT s.id AS subject_id, s.subject_name, es.max_marks
         FROM class_subjects cs
         JOIN subjects s ON s.id = cs.subject_id
         JOIN exam_subjects es ON es.subject_id = s.id AND es.exam_id = ?
         WHERE cs.class_id = ?
         ORDER BY s.sort_order, s.subject_name');
    $st->execute([$examId, $classId]);
    return $st->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $classId = (int)($_GET['class_id'] ?? 0);
    $examId  = (int)($_GET['exam_id'] ?? 0);
    if (!$classId || !$examId) jsonErr('class_id aur exam_id chahiye.', 422);
    if (!apiCanAccessClass($user, $classId)) jsonErr('Is class ka access nahi hai.', 403);

    $subjects = classSubjects($pdo, $classId, $examId);
    $st = $pdo->prepare("SELECT id, roll_no, student_name, father_name FROM students
                         WHERE class_id = ? AND status = 'active' ORDER BY roll_no");
    $st->execute([$classId]);
    $students = $st->fetchAll();

    $marks = [];
    if ($students) {
        $ids = array_map(fn($s) => (int)$s['id'], $students);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT student_id, subject_id, marks_obtained, is_absent
                             FROM marks WHERE exam_id = ? AND student_id IN ($in)");
        $st->execute([$examId, ...$ids]);
        foreach ($st->fetchAll() as $m) {
            $marks[(int)$m['student_id']][(int)$m['subject_id']] = [
                'marks' => $m['marks_obtained'] === null ? null : (float)$m['marks_obtained'],
                'absent' => (int)$m['is_absent'] === 1,
            ];
        }
    }
    jsonOut(['subjects' => $subjects, 'students' => $students, 'marks' => $marks]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = body();
    $classId = (int)($b['class_id'] ?? 0);
    $examId  = (int)($b['exam_id'] ?? 0);
    if (!$classId || !$examId) jsonErr('class_id aur exam_id chahiye.', 422);
    if (!apiCanAccessClass($user, $classId)) jsonErr('Is class ka access nahi hai.', 403);

    $subjects = classSubjects($pdo, $classId, $examId);
    $maxBySubject = [];
    foreach ($subjects as $s) $maxBySubject[(int)$s['subject_id']] = (float)$s['max_marks'];

    $input = $b['marks'] ?? [];
    // Security: sirf is class ke students
    $submittedIds = array_map('intval', array_keys(is_array($input) ? $input : []));
    if ($submittedIds) {
        $in = implode(',', array_fill(0, count($submittedIds), '?'));
        $chk = $pdo->prepare("SELECT COUNT(*) FROM students WHERE id IN ($in) AND class_id = ?");
        $chk->execute([...$submittedIds, $classId]);
        if ((int)$chk->fetchColumn() !== count($submittedIds)) {
            jsonErr('Kuch students is class ke nahi hain.', 422);
        }
    }

    $pdo->beginTransaction();
    try {
        $upsert = $pdo->prepare(
            'INSERT INTO marks (student_id, exam_id, subject_id, marks_obtained, is_absent)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), is_absent = VALUES(is_absent)');
        $delete = $pdo->prepare('DELETE FROM marks WHERE student_id = ? AND exam_id = ? AND subject_id = ?');
        $saved = 0;
        foreach ($input as $studentId => $bySubject) {
            foreach ((array)$bySubject as $subjectId => $val) {
                $subjectId = (int)$subjectId;
                if (!isset($maxBySubject[$subjectId])) continue;
                $val = trim((string)$val);
                if ($val === '') {
                    $delete->execute([(int)$studentId, $examId, $subjectId]);
                    continue;
                }
                if (strtoupper($val) === 'A' || $val === '-') {
                    $upsert->execute([(int)$studentId, $examId, $subjectId, null, 1]);
                    $saved++;
                    continue;
                }
                if (!is_numeric($val)) throw new Exception("Galat marks: '$val' (number ya A likho)");
                $num = (float)$val;
                if ($num < 0 || $num > $maxBySubject[$subjectId]) {
                    throw new Exception("Marks max se zyada hain ($val > {$maxBySubject[$subjectId]})");
                }
                $upsert->execute([(int)$studentId, $examId, $subjectId, $num, 0]);
                $saved++;
            }
        }
        $pdo->commit();
        jsonOut(['ok' => true, 'saved' => $saved]);
    } catch (Throwable $ex) {
        $pdo->rollBack();
        jsonErr($ex->getMessage(), 422);
    }
}

jsonErr('Method not allowed', 405);
