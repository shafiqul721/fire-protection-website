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

<div class="cal-quickadd">
  <input type="date" id="qa-date" class="cal-qa-date">
  <input type="text" id="qa-title" class="cal-qa-title" placeholder="Type a task and hit Add — no need to click into the grid" maxlength="120">
  <div class="cal-picker" id="qa-priority">
    <button type="button" class="cal-cta cta-urgent" data-pick-label="Urgent"><i></i> High</button>
    <button type="button" class="cal-cta cta-medium active" data-pick-label="Medium"><i></i> Medium</button>
    <button type="button" class="cal-cta cta-low" data-pick-label="Low"><i></i> Low</button>
  </div>
  <button type="button" class="abtn abtn-primary" onclick="quickAddNote()">+ Add</button>
</div>

<div class="cal-legend">
  <span class="cal-legend-title">Show priority:</span>
  <button type="button" class="cal-cta active" data-cal-filter="all" onclick="calSetFilter('all')">All</button>
  <button type="button" class="cal-cta cta-urgent" data-cal-filter="Urgent" onclick="calSetFilter('Urgent')"><i></i> High Priority</button>
  <button type="button" class="cal-cta cta-medium" data-cal-filter="Medium" onclick="calSetFilter('Medium')"><i></i> Medium Priority</button>
  <button type="button" class="cal-cta cta-low" data-cal-filter="Low" onclick="calSetFilter('Low')"><i></i> Low Priority</button>
</div>

<div id="cal-month-view"></div>
<div id="cal-week-view" style="display:none;"></div>

<div class="form-note" style="margin-top:14px;">
  Events are pulled live from the Appointments queue. Hover a day (month view) or a day column (week view) and click the small <strong>+</strong> to add a personal reminder — saved in your browser only (not shared with other staff, not stored in the database).
</div>

<script>window.CALENDAR_EVENTS = <?= json_encode($events) ?>;</script>
<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<!-- Sticky-note form (single reusable modal, populated by JS for both add and edit) -->
<div class="modal-overlay" id="modal-note-form">
  <div class="admin-modal">
    <div class="modal-head"><h3 id="note-form-heading">Add Reminder</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <div class="mfield"><label>Date</label><div class="value-box" id="note-form-date"></div></div>
    <div class="mfield"><label>Title</label><input type="text" id="note-form-title" placeholder="e.g. Call back Apex Logistics"></div>
    <div class="mfield"><label>Priority</label>
      <select id="note-form-priority" hidden>
        <option value="Urgent">High</option>
        <option value="Medium" selected>Medium</option>
        <option value="Low">Low</option>
      </select>
      <div class="cal-picker">
        <button type="button" class="cal-cta cta-urgent" data-pick-label="Urgent"><i></i> High Priority</button>
        <button type="button" class="cal-cta cta-medium" data-pick-label="Medium"><i></i> Medium Priority</button>
        <button type="button" class="cal-cta cta-low" data-pick-label="Low"><i></i> Low Priority</button>
      </div>
    </div>
    <div class="mfield"><label>Description</label><textarea id="note-form-description" rows="3" placeholder="Optional details..."></textarea></div>
    <div class="modal-actions">
      <button type="button" class="abtn abtn-danger" id="note-form-delete" style="display:none;" onclick="calDeleteFromForm()">Remove</button>
      <button type="button" class="abtn" data-modal-close>Cancel</button>
      <button type="button" class="abtn abtn-primary" onclick="calSaveNoteForm()">Save Reminder</button>
    </div>
  </div>
</div>