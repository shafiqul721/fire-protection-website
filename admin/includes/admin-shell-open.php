<?php
/**
 * Sidebar + topbar chrome, shared by every admin page.
 * Expects $active_page (e.g. 'dashboard') and $page_title to be set before include.
 */
require_once __DIR__ . '/icons.php';
$admin = current_admin();

$isAdminRole = ($admin['role'] ?? '') === 'admin';

$nav_items = [
    'dashboard' => ['label' => $isAdminRole ? 'Dashboard' : 'My Dashboard', 'icon' => 'dashboard', 'href' => $isAdminRole ? 'dashboard.php' : 'my-dashboard.php'],
    'staff' => ['label' => 'Staff Management', 'icon' => 'staff', 'href' => 'staff.php', 'admin_only' => true],
    'inventory' => ['label' => 'Maintenance & Inventory', 'icon' => 'inventory', 'href' => 'inventory.php'],
    'calendar' => ['label' => 'Calendar', 'icon' => 'calendar', 'href' => 'calendar.php'],
    'sales' => ['label' => 'Sales & Order', 'icon' => 'sales', 'href' => 'sales.php'],
    'appointments' => ['label' => 'Appointments', 'icon' => 'appointments', 'href' => 'appointments.php'],
    'applicants' => ['label' => 'Applicants', 'icon' => 'applicants', 'href' => 'applicants.php'],
    'careers' => ['label' => 'Careers', 'icon' => 'careers', 'href' => 'careers.php'],
];
// staff never see admin-only items, so filter them out
$nav_items = array_filter($nav_items, fn($i) => $isAdminRole || empty($i['admin_only']));

// live counts for the notification bell
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status = 'pending' AND status = 'paid'")->fetchColumn();
$notifApptCount = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();
$notifCount = $pendingOrders + $notifApptCount;

// items listed inside the bell dropdown (latest 5 of each)
$notifOrders = $pdo->query("SELECT o.id, o.total, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id
    WHERE o.fulfillment_status = 'pending' AND o.status = 'paid' ORDER BY o.created_at DESC LIMIT 5")->fetchAll();
$notifAppts = $pdo->query("SELECT id, name, service_type FROM appointments WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<div class="admin-app">
  <aside class="admin-sidebar">
    <div class="admin-logo">
      <img src="../assets/images/logo.png" alt="logo">
      <span><?= htmlspecialchars(SITE_NAME) ?><br><small style="font-weight:400;opacity:.6;">Admin Panel</small></span>
    </div>
    <nav class="admin-nav">
      <?php foreach ($nav_items as $key => $item): ?>
        <a href="<?= $item['href'] ?>" class="<?= $active_page === $key ? 'active' : '' ?>">
          <?= admin_icon($item['icon']) ?> <?= htmlspecialchars($item['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-nav-bottom">
      <a href="logout.php"><?= admin_icon('logout') ?> Log Out</a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <h1><?= htmlspecialchars($page_title ?? 'Dashboard') ?></h1>
      <div class="admin-top-icons">
        <!-- notif-bell v3 -->
        <div class="admin-notif" id="admin-notif">
          <button type="button" class="admin-icon-btn" id="admin-notif-btn" title="Notifications" aria-haspopup="true" aria-expanded="false">
            <?= admin_icon('bell', 18) ?>
            <?php if ($notifCount > 0): ?><span class="admin-badge"><?= $notifCount ?></span><?php endif; ?>
          </button>
          <div class="admin-notif-panel" id="admin-notif-panel" hidden>
            <div class="admin-notif-head">Notifications</div>
            <?php if (!$notifOrders && !$notifAppts): ?>
              <div class="admin-notif-empty">You're all caught up.</div>
            <?php endif; ?>
            <?php foreach ($notifOrders as $n): ?>
              <a class="admin-notif-item" href="sales.php">
                <span class="notif-tag">Order</span>
                <span><strong><?= sprintf('#ORD-%04d', $n['id']) ?></strong> from <?= htmlspecialchars($n['customer']) ?> · RM <?= number_format((float) $n['total'], 2) ?> awaiting review</span>
              </a>
            <?php endforeach; ?>
            <?php foreach ($notifAppts as $n): ?>
              <a class="admin-notif-item" href="appointments.php">
                <span class="notif-tag">Booking</span>
                <span><strong><?= htmlspecialchars($n['name']) ?></strong> requested <?= htmlspecialchars($n['service_type']) ?></span>
              </a>
            <?php endforeach; ?>
            <?php if ($pendingOrders > 5 || $notifApptCount > 5): ?>
              <div class="admin-notif-more">Showing the latest 5 of each. Open Sales or Appointments to see all.</div>
            <?php endif; ?>
          </div>
        </div>
        <style>
          .admin-notif { position: relative; display: flex; align-items: center; }
          .admin-notif .admin-icon-btn { font: inherit; padding: 0; }
          .admin-notif-panel { position: absolute; right: 0; top: 50px; width: 340px; max-width: 90vw; background: #fff; border: 1px solid #e7e4e1; border-radius: 12px; box-shadow: 0 18px 40px rgba(0,0,0,.18); z-index: 300; overflow: hidden; text-align: left; }
          .admin-notif-panel[hidden] { display: none !important; }
          .admin-notif-head { padding: 12px 16px; font-weight: 700; font-size: 13.5px; border-bottom: 1px solid #e7e4e1; }
          .admin-notif-item { display: flex; gap: 10px; padding: 12px 16px; font-size: 13px; border-bottom: 1px solid #e7e4e1; line-height: 1.45; }
          .admin-notif-item:hover { background: #f5f4f2; }
          .admin-notif-empty, .admin-notif-more { padding: 16px; font-size: 12.5px; color: #6f6e74; }
        </style>
        <script>
          (function () {
            var btn = document.getElementById('admin-notif-btn'), wrap = document.getElementById('admin-notif');
            if (!btn || !wrap) return;
            var panel = document.getElementById('admin-notif-panel');
            function setOpen(open) { wrap.classList.toggle('open', open); panel.hidden = !open; }
            btn.addEventListener('click', function (e) { e.stopPropagation(); setOpen(panel.hidden); });
            document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) setOpen(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
          })();
        </script>
        <div class="admin-user-chip">
          <div class="avatar"><?= strtoupper(substr($admin['name'], 0, 1)) ?></div>
          <div class="who"><?= htmlspecialchars($admin['name']) ?><span class="role"><?= htmlspecialchars($admin['role']) ?></span></div>
        </div>
      </div>
    </header>
    <div class="admin-content">