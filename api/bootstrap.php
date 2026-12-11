<?php
require_once __DIR__ . '/_common.php';
$user = apiUser();
jsonOut([
    'user' => $user,
    'classes' => apiVisibleClasses($user),
    'exams' => db()->query('SELECT id, exam_name, session FROM exams ORDER BY id')->fetchAll(),
    'school' => ['name' => SCHOOL_NAME, 'tagline' => SCHOOL_TAGLINE, 'session' => CURRENT_SESSION],
]);
