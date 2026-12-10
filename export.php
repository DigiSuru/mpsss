<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pdo = db();

$classId = (int)($_GET['class_id'] ?? 0);
$examId  = (int)($_GET['exam_id'] ?? 0);
if (!$classId || !$examId) { http_response_code(422); exit('class_id aur exam_id chahiye.'); }
if (!canAccessClass($classId)) { http_response_code(403); exit('Is class ka access nahi hai.'); }

$st = $pdo->prepare('SELECT * FROM classes WHERE id = ?'); $st->execute([$classId]);
$class = $st->fetch();
$st = $pdo->prepare('SELECT * FROM exams WHERE id = ?'); $st->execute([$examId]);
$exam = $st->fetch();
if (!$class || !$exam) { http_response_code(404); exit('Class/exam nahi mila.'); }

$st = $pdo->prepare(
    'SELECT s.id, s.subject_name, COALESCE(es.max_marks, 100) AS max_marks
     FROM class_subjects cs
     JOIN subjects s ON s.id = cs.subject_id
     LEFT JOIN exam_subjects es ON es.subject_id = s.id AND es.exam_id = ?
     WHERE cs.class_id = ? ORDER BY s.sort_order, s.subject_name');
$st->execute([$examId, $classId]);
$subjects = $st->fetchAll();

$st = $pdo->prepare("SELECT * FROM students WHERE class_id = ? AND status='active' ORDER BY roll_no");
$st->execute([$classId]);
$students = $st->fetchAll();

$st = $pdo->prepare(
    'SELECT m.student_id, m.subject_id, m.marks_obtained, m.is_absent
     FROM marks m JOIN students s ON s.id = m.student_id
     WHERE m.exam_id = ? AND s.class_id = ?');
$st->execute([$examId, $classId]);
$marksMap = [];
foreach ($st->fetchAll() as $r) $marksMap[(int)$r['student_id']][(int)$r['subject_id']] = $r;

$grandMax = 0;
foreach ($subjects as $s) $grandMax += (float)$s['max_marks'];

$filename = 'marks_' . preg_replace('/[^A-Za-z0-9]+/', '_', $class['class_name'] . '_' . $exam['exam_name']) . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // Excel me Hindi/UTF-8 sahi khule

$head = ['Roll No', 'Student Name', 'Father Name'];
foreach ($subjects as $s) $head[] = $s['subject_name'] . ' / ' . fmtMarks($s['max_marks'], 0);
array_push($head, 'Total / ' . fmtMarks($grandMax, 0), 'Percentage', 'Grade', 'Result');
fputcsv($out, $head);

foreach ($students as $stu) {
    $row = [$stu['roll_no'], $stu['student_name'], $stu['father_name'] ?? ''];
    $total = 0; $entered = 0;
    foreach ($subjects as $s) {
        $m = $marksMap[(int)$stu['id']][(int)$s['id']] ?? null;
        $row[] = $m ? fmtMarks($m['marks_obtained'], $m['is_absent']) : '';
        if ($m) { $entered++; if ((int)$m['is_absent'] !== 1) $total += (float)$m['marks_obtained']; }
    }
    $percent = ($grandMax > 0 && $entered > 0) ? round($total / $grandMax * 100, 2) : null;
    $row[] = $entered ? fmtMarks($total, 0) : '';
    $row[] = $percent !== null ? fmtMarks($percent, 0) : '';
    $row[] = gradeFor($percent);
    $row[] = $percent === null ? '' : ($percent >= PASS_PERCENT ? 'Pass' : 'Fail');
    fputcsv($out, $row);
}
fclose($out);
