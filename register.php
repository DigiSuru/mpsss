<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pdo = db();

$classes = visibleClasses();
$exams   = $pdo->query('SELECT * FROM exams ORDER BY sort_order, id')->fetchAll();
$classId = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
if ($classId && !canAccessClass($classId)) $classId = (int)($classes[0]['id'] ?? 0);
$examId  = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 0));

$class = null; $exam = null;
foreach ($classes as $c) if ((int)$c['id'] === $classId) $class = $c;
foreach ($exams as $ex) if ((int)$ex['id'] === $examId) $exam = $ex;

$subjects = []; $students = []; $marksMap = [];
if ($classId && $examId) {
    $st = $pdo->prepare(
        'SELECT s.id, s.subject_name, COALESCE(es.max_marks, 100) AS max_marks
         FROM class_subjects cs
         JOIN subjects s ON s.id = cs.subject_id
         LEFT JOIN exam_subjects es ON es.subject_id = s.id AND es.exam_id = ?
         WHERE cs.class_id = ?
         ORDER BY s.sort_order, s.subject_name');
    $st->execute([$examId, $classId]);
    $subjects = $st->fetchAll();

    $st = $pdo->prepare(
        "SELECT * FROM students WHERE class_id = ? AND status = 'active' ORDER BY roll_no");
    $st->execute([$classId]);
    $students = $st->fetchAll();

    $st = $pdo->prepare(
        'SELECT m.student_id, m.subject_id, m.marks_obtained, m.is_absent
         FROM marks m JOIN students s ON s.id = m.student_id
         WHERE m.exam_id = ? AND s.class_id = ?');
    $st->execute([$examId, $classId]);
    foreach ($st->fetchAll() as $r) {
        $marksMap[(int)$r['student_id']][(int)$r['subject_id']] = $r;
    }
}

// Totals / percentage / rank
$grandMax = 0;
foreach ($subjects as $s) $grandMax += (float)$s['max_marks'];
$rows = [];
foreach ($students as $stu) {
    $total = 0; $entered = 0; $absent = 0;
    foreach ($subjects as $s) {
        $m = $marksMap[(int)$stu['id']][(int)$s['id']] ?? null;
        if ($m) {
            $entered++;
            if ((int)$m['is_absent'] === 1) $absent++;
            else $total += (float)$m['marks_obtained'];
        }
    }
    $percent = ($grandMax > 0 && $entered > 0) ? round($total / $grandMax * 100, 2) : null;
    $rows[] = ['stu' => $stu, 'total' => $total, 'percent' => $percent,
               'entered' => $entered, 'absent' => $absent];
}
$sorted = $rows;
usort($sorted, fn($a, $b) => ($b['percent'] ?? -1) <=> ($a['percent'] ?? -1));
$rankByStudent = [];
$rank = 0; $prev = null;
foreach ($sorted as $i => $r) {
    if ($r['percent'] === null) continue;
    if ($prev === null || $r['percent'] < $prev) { $rank = $i + 1; $prev = $r['percent']; }
    $rankByStudent[(int)$r['stu']['id']] = $rank;
}

$pageTitle = 'Result Register';
require __DIR__ . '/includes/header.php';
?>
<div class="card no-print">
    <h2>Result Register</h2>
    <form method="get" class="row">
        <div><label>Class</label>
            <select name="class_id" onchange="this.form.submit()">
                <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['class_name'] . '-' . $c['section']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>Exam</label>
            <select name="exam_id" onchange="this.form.submit()">
                <?php foreach ($exams as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= $examId === (int)$ex['id'] ? 'selected' : '' ?>>
                    <?= e($ex['exam_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="flex:0 0 auto">
            <button type="button" class="btn gold" onclick="window.print()">Print</button>
            <a class="btn ghost" href="export.php?class_id=<?= $classId ?>&exam_id=<?= $examId ?>">Excel (CSV)</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="reg-title">
        <div class="school"><?= e(SCHOOL_NAME) ?></div>
        <div class="exam"><?= e($exam['exam_name'] ?? '') ?> — Result Register</div>
        <div class="meta">Class: <?= e(($class['class_name'] ?? '') . '-' . ($class['section'] ?? '')) ?>
            · Session: <?= e(CURRENT_SESSION) ?></div>
    </div>
    <?php if (!$subjects || !$students): ?>
        <div class="msg err">Subjects ya students set nahi hain — Setup check karo.</div>
    <?php else: ?>
    <div style="overflow-x:auto">
    <table class="register">
        <thead>
            <tr>
                <th rowspan="2">Roll</th>
                <th rowspan="2" style="text-align:left">Student Name</th>
                <th colspan="<?= count($subjects) ?>">Subjects</th>
                <th rowspan="2">Total<br><small>/ <?= e(fmtMarks($grandMax, 0)) ?></small></th>
                <th rowspan="2">%</th>
                <th rowspan="2">Grade</th>
                <th rowspan="2">Rank</th>
                <th rowspan="2">Result</th>
            </tr>
            <tr>
                <?php foreach ($subjects as $s): ?>
                <th class="sub"><?= e($s['subject_name']) ?><br>
                    <small>/ <?= e(fmtMarks($s['max_marks'], 0)) ?></small></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): $stu = $r['stu']; ?>
            <tr>
                <td><?= (int)$stu['roll_no'] ?></td>
                <td class="name"><?= e($stu['student_name']) ?></td>
                <?php foreach ($subjects as $s):
                    $m = $marksMap[(int)$stu['id']][(int)$s['id']] ?? null;
                    $isAbs = $m && (int)$m['is_absent'] === 1;
                ?>
                <td class="<?= $isAbs ? 'absent' : '' ?>"><?= $m ? e(fmtMarks($m['marks_obtained'], $m['is_absent'])) : '' ?></td>
                <?php endforeach; ?>
                <td class="total"><?= $r['entered'] ? e(fmtMarks($r['total'], 0)) : '' ?></td>
                <td><?= $r['percent'] !== null ? e(fmtMarks($r['percent'], 0)) : '' ?></td>
                <td><?= e(gradeFor($r['percent'])) ?></td>
                <td><?= $rankByStudent[(int)$stu['id']] ?? '' ?></td>
                <td class="<?= ($r['percent'] !== null && $r['percent'] < PASS_PERCENT) ? 'fail' : '' ?>">
                    <?= $r['percent'] === null ? '' : ($r['percent'] >= PASS_PERCENT ? 'Pass' : 'Fail') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
