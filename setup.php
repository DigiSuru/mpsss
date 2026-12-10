<?php
require_once __DIR__ . '/includes/auth.php';
requireAdmin();
$pdo = db();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_class') {
            $name = trim($_POST['class_name'] ?? '');
            $section = trim($_POST['section'] ?? 'A') ?: 'A';
            if ($name === '') throw new Exception('Class name khaali hai.');
            $pdo->prepare('INSERT INTO classes (class_name, section, sort_order) VALUES (?,?,?)')
                ->execute([$name, $section, (int)($_POST['sort_order'] ?? 0)]);
            $msg = "Class $name-$section add ho gayi.";
        } elseif ($action === 'add_subject') {
            $name = trim($_POST['subject_name'] ?? '');
            if ($name === '') throw new Exception('Subject name khaali hai.');
            $pdo->prepare('INSERT INTO subjects (subject_name, sort_order) VALUES (?,?)')
                ->execute([$name, (int)($_POST['sort_order'] ?? 0)]);
            $msg = "Subject $name add ho gaya.";
        } elseif ($action === 'class_subjects') {
            $classId = (int)$_POST['class_id'];
            $ids = array_map('intval', $_POST['subject_ids'] ?? []);
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM class_subjects WHERE class_id = ?')->execute([$classId]);
            $ins = $pdo->prepare('INSERT INTO class_subjects (class_id, subject_id) VALUES (?,?)');
            foreach ($ids as $sid) $ins->execute([$classId, $sid]);
            $pdo->commit();
            $msg = 'Class ke subjects save ho gaye.';
        } elseif ($action === 'add_exam') {
            $name = trim($_POST['exam_name'] ?? '');
            if ($name === '') throw new Exception('Exam name khaali hai.');
            $pdo->prepare('INSERT INTO exams (exam_name, session, sort_order) VALUES (?,?,?)')
                ->execute([$name, CURRENT_SESSION, (int)($_POST['sort_order'] ?? 0)]);
            $msg = "Exam $name add ho gaya.";
        } elseif ($action === 'exam_max_marks') {
            $examId = (int)$_POST['exam_id'];
            $pdo->beginTransaction();
            $up = $pdo->prepare(
                'INSERT INTO exam_subjects (exam_id, subject_id, max_marks) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks)');
            foreach (($_POST['max_marks'] ?? []) as $sid => $max) {
                if ($max === '' || $max === null) continue;
                $up->execute([$examId, (int)$sid, (float)$max]);
            }
            $pdo->commit();
            $msg = 'Max marks save ho gaye.';
        } elseif ($action === 'add_students') {
            // Ek line = ek student:  RollNo, Name, Father Name (father optional)
            $classId = (int)$_POST['class_id'];
            $lines = preg_split('/\r\n|\r|\n/', trim($_POST['student_list'] ?? ''));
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
            $msg = "$n student(s) save ho gaye.";
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = $ex->getMessage();
    }
}

$classes  = $pdo->query('SELECT * FROM classes ORDER BY sort_order, class_name')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY sort_order, subject_name')->fetchAll();
$exams    = $pdo->query('SELECT * FROM exams ORDER BY sort_order, id')->fetchAll();

$selClass = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$classSubjectIds = [];
if ($selClass) {
    $st = $pdo->prepare('SELECT subject_id FROM class_subjects WHERE class_id = ?');
    $st->execute([$selClass]);
    $classSubjectIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
$selExam = (int)($_GET['exam_id'] ?? ($exams[0]['id'] ?? 0));
$examMax = [];
if ($selExam) {
    $st = $pdo->prepare('SELECT subject_id, max_marks FROM exam_subjects WHERE exam_id = ?');
    $st->execute([$selExam]);
    foreach ($st->fetchAll() as $r) $examMax[(int)$r['subject_id']] = $r['max_marks'];
}

$pageTitle = 'Setup';
require __DIR__ . '/includes/header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="grid">
    <div class="card">
        <h2>Add Class</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="add_class">
            <label>Class Name</label><input name="class_name" placeholder="3rd" required>
            <label style="margin-top:8px">Section</label><input name="section" value="A">
            <label style="margin-top:8px">Order</label><input name="sort_order" type="number" value="0">
            <button class="btn" style="margin-top:12px">Add Class</button>
        </form>
    </div>
    <div class="card">
        <h2>Add Subject</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="add_subject">
            <label>Subject Name</label><input name="subject_name" placeholder="Hindi" required>
            <label style="margin-top:8px">Order</label><input name="sort_order" type="number" value="0">
            <button class="btn" style="margin-top:12px">Add Subject</button>
        </form>
    </div>
    <div class="card">
        <h2>Add Exam</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="add_exam">
            <label>Exam Name</label><input name="exam_name" placeholder="1st Unit Test" required>
            <label style="margin-top:8px">Order</label><input name="sort_order" type="number" value="0">
            <button class="btn" style="margin-top:12px">Add Exam</button>
        </form>
    </div>
</div>

<div class="card">
    <h2>Class ke Subjects</h2>
    <form method="get" class="row" style="margin-bottom:12px">
        <div><label>Class chuno</label>
            <select name="class_id" onchange="this.form.submit()">
                <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $selClass === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['class_name'] . '-' . $c['section']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="class_subjects">
        <input type="hidden" name="class_id" value="<?= $selClass ?>">
        <div class="row">
            <?php foreach ($subjects as $s): ?>
            <label style="flex:0 0 auto;font-weight:500">
                <input type="checkbox" name="subject_ids[]" value="<?= (int)$s['id'] ?>"
                       <?= in_array((int)$s['id'], $classSubjectIds, true) ? 'checked' : '' ?>
                       style="width:auto"> <?= e($s['subject_name']) ?>
            </label>
            <?php endforeach; ?>
        </div>
        <button class="btn" style="margin-top:12px">Save Subjects</button>
    </form>
</div>

<div class="card">
    <h2>Exam ke Max Marks (subject-wise)</h2>
    <form method="get" class="row" style="margin-bottom:12px">
        <div><label>Exam chuno</label>
            <select name="exam_id" onchange="this.form.submit()">
                <?php foreach ($exams as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= $selExam === (int)$ex['id'] ? 'selected' : '' ?>>
                    <?= e($ex['exam_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="exam_max_marks">
        <input type="hidden" name="exam_id" value="<?= $selExam ?>">
        <div class="row">
            <?php foreach ($subjects as $s): ?>
            <div style="min-width:130px">
                <label><?= e($s['subject_name']) ?></label>
                <input name="max_marks[<?= (int)$s['id'] ?>]" type="number" step="any" min="0"
                       value="<?= e($examMax[(int)$s['id']] ?? '') ?>" placeholder="100">
            </div>
            <?php endforeach; ?>
        </div>
        <button class="btn" style="margin-top:12px">Save Max Marks</button>
    </form>
</div>

<div class="card">
    <h2>Students Add Karo (bulk paste)</h2>
    <p style="color:#5b6b7c;font-size:13px">Ek line me ek student: <code>RollNo, Student Name, Father Name</code>
       — Sheet se copy karke yahan paste kar sakte ho (comma lagana hoga). Same roll dobara paste karne se naam update ho jayega.</p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add_students">
        <label>Class</label>
        <select name="class_id">
            <?php foreach ($classes as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= e($c['class_name'] . '-' . $c['section']) ?></option>
            <?php endforeach; ?>
        </select>
        <label style="margin-top:10px">Student list</label>
        <textarea name="student_list" rows="10" placeholder="1, Aarav Kumar, Ramesh Kumar&#10;2, Priya Sharma, Suresh Sharma"></textarea>
        <button class="btn" style="margin-top:12px">Save Students</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
