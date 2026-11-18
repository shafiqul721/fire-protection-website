<?php
/**
 * Job openings shown on the public site (index.php teaser + job.php).
 * They are now managed in  Admin Panel > Careers  and stored in the `careers` table.
 *
 * Usage (unchanged):  $openings = require __DIR__ . '/includes/job-openings.php';
 * Returns only OPEN careers, newest first. Each item has:
 *   id, title, type, location, duration, salary, description, requirements (array of lines)
 */
if (!isset($pdo) || !($pdo instanceof PDO)) {
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    } else {
        require_once __DIR__ . '/../config/db.php';
    }
}

$__rows = [];
try {
    $__rows = $pdo->query("SELECT * FROM careers WHERE is_active = 1 ORDER BY created_at DESC, id DESC")->fetchAll();
} catch (PDOException $e) {
    // Table not created yet (first run): create + seed it, then try once more.
    try {
        require_once __DIR__ . '/../admin/includes/ensure-schema.php';
        ensure_careers_table($pdo);
        $__rows = $pdo->query("SELECT * FROM careers WHERE is_active = 1 ORDER BY created_at DESC, id DESC")->fetchAll();
    } catch (Throwable $e2) {
        error_log('job-openings.php: ' . $e2->getMessage());
        $__rows = [];
    }
}

return array_map(function (array $r): array {
    $reqs = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($r['requirements'] ?? ''))), fn($l) => $l !== ''));
    return [
        'id'           => (int) $r['id'],
        'title'        => $r['title'],
        'type'         => $r['type'],
        'location'     => $r['location'],
        'duration'     => $r['duration'] !== '' ? $r['duration'] : '—',
        'salary'       => $r['salary'],
        'description'  => (string) ($r['description'] ?? ''),
        'requirements' => $reqs,
    ];
}, $__rows);
