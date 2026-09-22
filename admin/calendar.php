<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$active_page = 'calendar';
$page_title = 'Calendar';

// Pull confirmed/pending appointments as calendar events
$rows = $pdo->query("
  SELECT a.created_at, a.service_type, u.name AS client_name
  FROM appointments a JOIN users u ON u.id = a.user_id
  WHERE a.status IN ('pending','confirmed')
")->fetchAll();

$events = array_map(function ($r) {
    $dt = new DateTime($r['created_at']);
    return [
        'date' => $dt->format('Y-m-d'),
        'time' => $dt->format('H:i'),
        'label' => $r['client_name'] . ' — ' . $r['service_type'],
    ];
}, $rows);

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Calendar</h2>
</div>

<div class="cal-toolbar">
  <div class="cal-nav">
    <button class="abtn abtn-sm" onclick="calToday()">Today</button>
    <button class="abtn abtn-sm" onclick="calShift(-1)"><?= admin_icon('chevron-left', 15) ?></button>
    <button class="abtn abtn-sm" onclick="calShift(1)"><?= admin_icon('chevron-right', 15) ?></button>
    <div class="cal-title" id="cal-title"></div>
  </div>
  <div class="cal-view-toggle">
    <button class="active" id="btn-view-month" onclick="setCalView('month')">Month</button>
    <button id="btn-view-week" onclick="setCalView('week')">Week</button>
  </div>
</div>

<div id="cal-month-view"></div>
<div id="cal-week-view" style="display:none;"></div>

<div class="form-note" style="margin-top:14px;">
  Events are pulled live from the Appointments queue. Hover a day (month view) or a day column (week view) and click the small <strong>+</strong> to drop a sticky note — a personal reminder saved in your browser only (not shared with other staff, not stored in the database).
</div>

<script>window.CALENDAR_EVENTS = <?= json_encode($events) ?>;</script>
<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>
