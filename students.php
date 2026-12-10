<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pdo = db();
$msg = ''; $err = '';

$classes = visibleClasses();
$classId = (int)($_REQUEST['class_id'] ?? ($classes[0]['id'] ?? 0));
if ($classId && !canAccessClass($classId)) $classId = (int)($classes[0]['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    try {
        if (!isAdmin()) throw new Exception('Student edit sirf Admin kar sakta hai.');
        $action = $_POST['action'] ?? '';
        if ($action === 'update_student') {
            $sid = (int)$_POST['student_id'];
            $name = trim($_POST['student_name'] ?? '');
            $father = trim($_POST['father_name'] ?? '');
            $roll = (int)$_POST['roll_no'];
            if ($name === '' || $roll <= 0) throw new Exception('Naam aur sahi Roll No chahiye.');
            $pdo->prepare('UPDATE students SET student_name = ?, father_name = ?, roll_no = ? WHERE id = ?')
                ->execute([$name, $father ?: null, $roll, $sid]);
            $msg = 'Student update ho gaya.';
        } elseif ($action === 'toggle_left') {
            $sid = (int)$_POST['student_id'];
            $pdo->prepare("UPDATE students SET status = IF(status='active','left','active') WHERE id = ?")
                ->execute([$sid]);
            $msg = 'Student status badal gaya.';
        }
    } catch (Throwable $ex) {
        $err = $ex->getMessage();
    }
}

$students = [];
if ($classId) {
    $st = $pdo->prepare('SELECT * FROM students WHERE class_id = ? ORDER BY status, roll_no');
    $st->execute([$classId]);
    $students = $st->fetchAll();
}

$pageTitle = 'Students';
require __DIR__ . '/includes/header.php';
?>
<?php if ($msg): ?><div class="msg ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>

<div class="card">
    <h2>Students</h2>
    <form method="get" class="row" style="margin-bottom:12px">
        <div><label>Class</label>
            <select name="class_id" onchange="this.form.submit()">
                <?php foreach ($classes as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['class_name'] . '-' . $c['section']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
    <?php if (!$classes): ?>
        <div class="msg err">Tumhe abhi koi class assign nahi hui — Admin se bolo class assign kare.</div>
    <?php elseif (!$students): ?>
        <div class="msg err">Is class me students nahi hain<?= isAdmin() ? ' — Setup se add karo.' : '.' ?></div>
    <?php else: ?>
    <table class="register">
        <thead><tr><th>Roll</th><th style="text-align:left">Student Name</th><th style="text-align:left">Father Name</th><th>Status</th><?php if (isAdmin()): ?><th>Action</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($students as $stu): ?>
            <tr style="<?= $stu['status'] === 'left' ? 'opacity:.5' : '' ?>">
                <?php if (isAdmin()): ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="update_student">
                    <input type="hidden" name="student_id" value="<?= (int)$stu['id'] ?>">
                    <input type="hidden" name="class_id" value="<?= $classId ?>">
                    <td><input name="roll_no" type="number" value="<?= (int)$stu['roll_no'] ?>" style="width:70px;text-align:center"></td>
                    <td><input name="student_name" value="<?= e($stu['student_name']) ?>"></td>
                    <td><input name="father_name" value="<?= e($stu['father_name'] ?? '') ?>"></td>
                    <td><?= $stu['status'] === 'active' ? 'Active' : 'Left' ?></td>
                    <td style="white-space:nowrap">
                        <button class="btn small">Save</button>
                </form>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="toggle_left">
                            <input type="hidden" name="student_id" value="<?= (int)$stu['id'] ?>">
                            <input type="hidden" name="class_id" value="<?= $classId ?>">
                            <button class="btn small ghost"><?= $stu['status'] === 'active' ? 'Left Mark' : 'Wapas Active' ?></button>
                        </form>
                    </td>
                <?php else: ?>
                    <td><?= (int)$stu['roll_no'] ?></td>
                    <td class="name"><?= e($stu['student_name']) ?></td>
                    <td style="text-align:left"><?= e($stu['father_name'] ?? '') ?></td>
                    <td><?= $stu['status'] === 'active' ? 'Active' : 'Left' ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
