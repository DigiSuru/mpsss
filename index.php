<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = db();
$counts = [
    'Classes'  => (int)$pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn(),
    'Students' => (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn(),
    'Subjects' => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'Exams'    => (int)$pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
];

$classes = $pdo->query(
    "SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id AND s.status='active') AS strength
     FROM classes c ORDER BY c.sort_order, c.class_name"
)->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="grid" style="margin-bottom:18px">
    <?php foreach ($counts as $label => $n): ?>
    <div class="stat"><div class="num"><?= $n ?></div><div class="lbl"><?= e($label) ?></div></div>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2>Classes</h2>
    <table class="register">
        <thead><tr><th>Class</th><th>Section</th><th>Students</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($classes as $c): ?>
            <tr>
                <td class="name"><?= e($c['class_name']) ?></td>
                <td><?= e($c['section']) ?></td>
                <td><?= (int)$c['strength'] ?></td>
                <td>
                    <a class="btn small" href="marks_entry.php?class_id=<?= (int)$c['id'] ?>">Marks Entry</a>
                    <a class="btn small ghost" href="register.php?class_id=<?= (int)$c['id'] ?>">Register</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$classes): ?><tr><td colspan="4">Koi class nahi hai — Setup me add karo.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
