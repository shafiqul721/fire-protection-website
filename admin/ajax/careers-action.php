<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_once __DIR__ . '/../includes/ensure-schema.php';
require_admin_login();            // admin AND staff may manage careers
ensure_careers_table($pdo);

$action = $_POST['action'] ?? '';
$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'careers.php';
$me = current_admin();

/** Reads + validates the add/edit form. Returns [data|null, error|null]. */
function career_from_post(): array {
    $clean = fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($_POST[$k] ?? ''))), 0, $max);
    $d = [
        'title'    => $clean('title', 150),
        'type'     => $clean('type', 60),
        'location' => $clean('location', 150),
        'duration' => $clean('duration', 80),
        'salary'   => $clean('salary', 80),
        'description' => mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 3000),
    ];
    // requirements: one per line, blank lines dropped
    $lines = array_filter(array_map('trim', preg_split('/\R/', (string) ($_POST['requirements'] ?? ''))), fn($l) => $l !== '');
    $d['requirements'] = mb_substr(implode("\n", $lines), 0, 3000);

    if ($d['title'] === '')    return [null, 'Please enter a job title.'];
    if ($d['type'] === '')     return [null, 'Please enter the job type (e.g. Full-Time).'];
    if ($d['location'] === '') return [null, 'Please enter the job location.'];
    if ($d['salary'] === '')   $d['salary'] = 'Negotiable';
    return [$d, null];
}

function career_title_taken(PDO $pdo, string $title, int $exceptId = 0): bool {
    $st = $pdo->prepare('SELECT COUNT(*) FROM careers WHERE LOWER(title) = LOWER(?) AND id <> ?');
    $st->execute([$title, $exceptId]);
    return (int) $st->fetchColumn() > 0;
}

if ($action === 'add') {
    [$d, $err] = career_from_post();
    if ($err) {
        admin_flash_set('error', $err);
    } elseif (career_title_taken($pdo, $d['title'])) {
        admin_flash_set('error', 'A career called "' . $d['title'] . '" already exists. Edit it instead, or choose a different title.');
    } else {
        $pdo->prepare('INSERT INTO careers (title, type, location, duration, salary, description, requirements, is_active, created_by)
                       VALUES (?,?,?,?,?,?,?,1,?)')
            ->execute([$d['title'], $d['type'], $d['location'], $d['duration'], $d['salary'], $d['description'], $d['requirements'], $me['id']]);
        admin_flash_set('success', '"' . $d['title'] . '" is now live on the public Careers section.');
    }

} elseif ($action === 'edit') {
    $id = (int) ($_POST['career_id'] ?? 0);
    [$d, $err] = career_from_post();
    if (!$id) {
        admin_flash_set('error', 'Career not found.');
    } elseif ($err) {
        admin_flash_set('error', $err);
    } elseif (career_title_taken($pdo, $d['title'], $id)) {
        admin_flash_set('error', 'Another career already uses the title "' . $d['title'] . '".');
    } else {
        $pdo->prepare('UPDATE careers SET title=?, type=?, location=?, duration=?, salary=?, description=?, requirements=? WHERE id=?')
            ->execute([$d['title'], $d['type'], $d['location'], $d['duration'], $d['salary'], $d['description'], $d['requirements'], $id]);
        admin_flash_set('success', 'Career updated.');
    }

} elseif ($action === 'toggle') {
    $id = (int) ($_POST['career_id'] ?? 0);
    $pdo->prepare('UPDATE careers SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    $st = $pdo->prepare('SELECT title, is_active FROM careers WHERE id = ?');
    $st->execute([$id]);
    if ($row = $st->fetch()) {
        admin_flash_set('success', '"' . $row['title'] . '" is now ' . ($row['is_active'] ? 'open and visible on the website.' : 'closed and hidden from the website.'));
    }

} elseif ($action === 'delete') {
    $id = (int) ($_POST['career_id'] ?? 0);
    $st = $pdo->prepare('SELECT title FROM careers WHERE id = ?');
    $st->execute([$id]);
    if ($row = $st->fetch()) {
        $pdo->prepare('DELETE FROM careers WHERE id = ?')->execute([$id]);
        admin_flash_set('success', '"' . $row['title'] . '" deleted. Past applications for it are kept under Applicants.');
    } else {
        admin_flash_set('error', 'Career not found.');
    }
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;
