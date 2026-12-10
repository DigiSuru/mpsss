<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pdo = db();
$msg = ''; $err = '';

$classes = visibleClasses();
$exams   = $pdo->query('SELECT * FROM exams ORDER BY sort_order, id')->fetchAll();
$classId = (int)($_REQUEST['class_id'] ?? ($classes[0]['id'] ?? 0));
if ($classId && !canAccessClass($classId)) $classId = (int)($classes[0]['id'] ?? 0);
$examId  = (int)($_REQUEST['exam_id'] ?? ($exams[0]['id'] ?? 0));

// Class ke subjects + is exam ke max marks
$subjects = [];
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
}
$maxBySubject = [];
foreach ($subjects as $s) $maxBySubject[(int)$s['id']] = (float)$s['max_marks'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_marks') {
    csrfCheck();
    try {
        $pdo->beginTransaction();
        $up = $pdo->prepare(
            'INSERT INTO marks (student_id, exam_id, subject_id, marks_obtained, is_absent)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), is_absent = VALUES(is_absent)');
        // Security: sirf is class ke students ke marks save hon
        $submittedIds = array_map('intval', array_keys($_POST['marks'] ?? []));
        if ($submittedIds) {
            $in = implode(',', array_fill(0, count($submittedIds), '?'));
            $chk = $pdo->prepare("SELECT COUNT(*) FROM students WHERE id IN ($in) AND class_id = ?");
            $chk->execute([...$submittedIds, $classId]);
            if ((int)$chk->fetchColumn() !== count($submittedIds)) {
                throw new Exception('Kuch students is class ke nahi hain — page refresh karke dobara try karo.');
            }
        }
        $saved = 0;
        foreach (($_POST['marks'] ?? []) as $studentId => $bySubject) {
            foreach ($bySubject as $subjectId => $raw) {
                $raw = trim((string)$raw);
                if ($raw === '') continue;                       // khaali = chhodo
                if ($raw === '-' || strtoupper($raw) === 'A') {  // absent
                    $up->execute([(int)$studentId, $examId, (int)$subjectId, null, 1]);
                    $saved++;
                    continue;
                }
                if (!is_numeric($raw)) throw new Exception("Galat value '$raw' — sirf number ya '-' (absent) daalo.");
                $val = (float)$raw;
                $max = $maxBySubject[(int)$subjectId] ?? 100;
                if ($val < 0 || $val > $max) {
                    throw new Exception("Marks $val max marks $max se zyada/ kam hai — theek karke save karo.");
                }
                $up->execute([(int)$studentId, $examId, (int)$subjectId, $val, 0]);
                $saved++;
            }
        }
        $pdo->commit();
        $msg = "Marks save ho gaye ($saved entries).";
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $ex->getMessage();
    }
}

$students = [];
$existing = [];
if ($classId && $examId) {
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
        $existing[(int)$r['student_id']][(int)$r['subject_id']] = $r;
    }
}

$pageTitle = 'Marks Entry';
require __DIR__ . '/includes/header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h2>Marks Entry</h2>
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
    </form>
    <p style="color:#5b6b7c;font-size:13px">Absent ke liye <b>-</b> type karo. Tab dabate hue aage badho.
       Max marks se zyada value laal ho jayegi aur save nahi hogi.</p>

    <?php if (!$subjects): ?>
        <div class="msg err">Is class ke subjects set nahi hain — pehle Setup me class ke subjects chuno.</div>
    <?php elseif (!$students): ?>
        <div class="msg err">Is class me students nahi hain — Setup se add karo.</div>
    <?php else: ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="save_marks">
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <input type="hidden" name="exam_id" value="<?= $examId ?>">
        <div style="overflow-x:auto">
        <table class="entry">
            <thead>
                <tr>
                    <th>Roll</th><th style="text-align:left">Student Name</th>
                    <?php foreach ($subjects as $s): ?>
                    <th><?= e($s['subject_name']) ?><br>
                        <small style="font-weight:400">/ <?= e(fmtMarks($s['max_marks'], 0)) ?></small></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $stu): ?>
                <tr>
                    <td><?= (int)$stu['roll_no'] ?></td>
                    <td class="name"><?= e($stu['student_name']) ?></td>
                    <?php foreach ($subjects as $s):
                        $m = $existing[(int)$stu['id']][(int)$s['id']] ?? null;
                        $val = $m ? fmtMarks($m['marks_obtained'], $m['is_absent']) : '';
                    ?>
                    <td><input name="marks[<?= (int)$stu['id'] ?>][<?= (int)$s['id'] ?>]"
                               value="<?= e($val) ?>" data-max="<?= e($s['max_marks']) ?>"
                               class="mark-input" autocomplete="off"></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <button class="btn gold" style="margin-top:14px">Save Marks</button>
        <a class="btn ghost" href="register.php?class_id=<?= $classId ?>&exam_id=<?= $examId ?>">Register Dekho</a>
    </form>
    <?php endif; ?>
</div>
<script>
document.querySelectorAll('.mark-input').forEach(function(inp){
  function check(){
    var v = inp.value.trim();
    inp.classList.toggle('absent', v === '-' || v.toUpperCase() === 'A');
    var n = parseFloat(v);
    inp.classList.toggle('over', v !== '' && v !== '-' && (!isNaN(n)) && n > parseFloat(inp.dataset.max));
  }
  inp.addEventListener('input', check); check();
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
