<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pdo = db();
$user = currentUser();
$classes = visibleClasses();

$counts = [];
if (isAdmin()) {
    $counts = [
        'Classes'  => (int)$pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn(),
        'Students' => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn(),
        'Teachers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher' AND is_active=1")->fetchColumn(),
        'Exams'    => (int)$pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
    ];
} else {
    $myIds = array_map(fn($c) => (int)$c['id'], $classes);
    $myStudents = 0;
    if ($myIds) {
        $in = implode(',', array_fill(0, count($myIds), '?'));
        $st = $pdo->prepare("SELECT COUNT(*) FROM students WHERE status='active' AND class_id IN ($in)");
        $st->execute($myIds);
        $myStudents = (int)$st->fetchColumn();
    }
    $counts = [
        'Meri Classes' => count($classes),
        'Mere Students' => $myStudents,
        'Exams' => (int)$pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
    ];
}

$strength = [];
foreach ($classes as $c) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class_id = ? AND status='active'");
    $st->execute([(int)$c['id']]);
    $strength[(int)$c['id']] = (int)$st->fetchColumn();
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<?php if (isset($_GET['denied'])): ?>
<div class="msg err">Wo page sirf Admin ke liye hai.</div>
<?php endif; ?>

<div class="grid" style="margin-bottom:18px">
    <?php foreach ($counts as $label => $n): ?>
    <div class="stat"><div class="num"><?= $n ?></div><div class="lbl"><?= e($label) ?></div></div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2><?= isAdmin() ? 'Sab Classes' : 'Meri Classes' ?></h2>
    <?php if (!$classes): ?>
        <div class="msg err">Tumhe abhi koi class assign nahi hui — Admin se bolo class assign kare.</div>
    <?php else: ?>
    <table class="register">
        <thead><tr><th>Class</th><th>Section</th><th>Students</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($classes as $c): ?>
            <tr>
                <td class="name"><?= e($c['class_name']) ?></td>
                <td><?= e($c['section']) ?></td>
                <td><?= $strength[(int)$c['id']] ?></td>
                <td>
                    <a class="btn small" href="marks_entry.php?class_id=<?= (int)$c['id'] ?>">Marks Entry</a>
                    <a class="btn small ghost" href="register.php?class_id=<?= (int)$c['id'] ?>">Register</a>
                    <a class="btn small ghost" href="students.php?class_id=<?= (int)$c['id'] ?>">Students</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
