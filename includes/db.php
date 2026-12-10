<?php
require_once __DIR__ . '/../config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function e($v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Percentage se grade (config GRADE_BANDS). */
function gradeFor(?float $percent): string {
    if ($percent === null) return '-';
    foreach (GRADE_BANDS as $min => $grade) {
        if ($percent >= $min) return $grade;
    }
    return 'E';
}

/** Marks display: absent = '-', khaali = '', warna number (bina faltu decimal). */
function fmtMarks($marks, $isAbsent): string {
    if ((int)$isAbsent === 1) return '-';
    if ($marks === null || $marks === '') return '';
    $n = (float)$marks;
    return (floor($n) === $n) ? (string)(int)$n : rtrim(rtrim(number_format($n, 2), '0'), '.');
}
