<?php
require_once __DIR__ . '/_common.php';
$user = apiUser();
$pdo = db();

$classId = (int)($_GET['class_id'] ?? 0);
$examId  = (int)($_GET['exam_id'] ?? 0);
if (!$classId || !$examId) jsonErr('class_id aur exam_id chahiye.', 422);
if (!apiCanAccessClass($user, $classId)) jsonErr('Is class ka access nahi hai.', 403);

$st = $pdo->prepare(
    'SELECT s.id AS subject_id, s.subject_name, es.max_marks
     FROM class_subjects cs
     JOIN subjects s ON s.id = cs.subject_id
     JOIN exam_subjects es ON es.subject_id = s.id AND es.exam_id = ?
     WHERE cs.class_id = ? ORDER BY s.sort_order, s.subject_name');
$st->execute([$examId, $classId]);
$subjects = $st->fetchAll();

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
        $marks[(int)$m['student_id']][(int)$m['subject_id']] = $m;
    }
}

$grandMax = array_sum(array_map(fn($s) => (float)$s['max_marks'], $subjects));
$rows = [];
foreach ($students as $stu) {
    $sid = (int)$stu['id'];
    $total = 0.0; $entered = 0; $cells = [];
    foreach ($subjects as $sub) {
        $m = $marks[$sid][(int)$sub['subject_id']] ?? null;
        if ($m === null) {
            $cells[] = null;
        } elseif ((int)$m['is_absent'] === 1) {
            $cells[] = 'ABS';
            $entered++;
        } else {
            $cells[] = (float)$m['marks_obtained'];
            $total += (float)$m['marks_obtained'];
            $entered++;
        }
    }
    $percent = $grandMax > 0 ? round($total / $grandMax * 100, 2) : 0;
    $rows[] = [
        'roll_no' => (int)$stu['roll_no'],
        'student_name' => $stu['student_name'],
        'father_name' => $stu['father_name'],
        'cells' => $cells,
        'total' => $total,
        'percent' => $percent,
        'grade' => gradeFor($percent),
        'result' => $entered === 0 ? '—' : ($percent >= PASS_PERCENT ? 'Pass' : 'Fail'),
        'complete' => $entered === count($subjects),
    ];
}
// Rank (ties same rank)
$sorted = $rows;
usort($sorted, fn($a, $b) => $b['total'] <=> $a['total']);
$rankOf = [];
$rank = 0; $prev = null;
foreach ($sorted as $i => $r) {
    if ($prev === null || $r['total'] < $prev) $rank = $i + 1;
    $rankOf[$r['roll_no']] = $rank;
    $prev = $r['total'];
}
foreach ($rows as &$r) $r['rank'] = $rankOf[$r['roll_no']];

$cls = $pdo->prepare('SELECT class_name, section FROM classes WHERE id = ?');
$cls->execute([$classId]);
$exam = $pdo->prepare('SELECT exam_name, session FROM exams WHERE id = ?');
$exam->execute([$examId]);

jsonOut([
    'class' => $cls->fetch(),
    'exam' => $exam->fetch(),
    'subjects' => $subjects,
    'grand_max' => $grandMax,
    'rows' => $rows,
]);
