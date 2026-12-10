<?php
// =====================================================================
// School Marks System — Configuration
// Hosting par daalne se pehle sirf neeche wali 4 values badlo.
// =====================================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'marks_system');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SCHOOL_NAME', 'Modern Public Sr. Sec. School, Makrana');
define('SCHOOL_TAGLINE', 'Marks Register System');
define('CURRENT_SESSION', '2026-27');

// Grade bands: percentage => grade (upar se neeche check hota hai)
define('GRADE_BANDS', [
    91 => 'A1', 81 => 'A2', 71 => 'B1', 61 => 'B2',
    51 => 'C1', 41 => 'C2', 33 => 'D', 0 => 'E',
]);

define('PASS_PERCENT', 33);
