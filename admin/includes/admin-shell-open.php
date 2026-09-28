<?php
/**
 * Sidebar + topbar chrome, shared by every admin page.
 * Expects $active_page (e.g. 'dashboard') and $page_title to be set before include.
 */
require_once __DIR__ . '/icons.php';
$admin = current_admin();
 
$nav_items = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'dashboard', 'href' => 'dashboard.php'],
    'staff' => ['label' => 'Staff Management', 'icon' => 'staff', 'href' => 'staff.php'],
    'inventory' => ['label' => 'Maintenance & Inventory', 'icon' => 'inventory', 'href' => 'inventory.php'],
    'calendar' => ['label' => 'Calendar', 'icon' => 'calendar', 'href' => 'calendar.php'],
    'sales' => ['label' => 'Sales & Order', 'icon' => 'sales', 'href' => 'sales.php'],
    'appointments' => ['label' => 'Appointments', 'icon' => 'appointments', 'href' => 'appointments.php'],
    'applicants' => ['label' => 'Applicants', 'icon' => 'applicants', 'href' => 'applicants.php'],
];
 
// live counts for the notification bell
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE fulfillment_status = 'pending' AND status = 'paid'")->fetchColumn();
$pendingAppts = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();
$notifCount = $pendingOrders + $pendingAppts;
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
        <div class="admin-icon-btn" title="Notifications">
          <?= admin_icon('bell', 18) ?>
          <?php if ($notifCount > 0): ?><span class="admin-badge"><?= $notifCount ?></span><?php endif; ?>
        </div>
        <div class="admin-user-chip">
          <div class="avatar"><?= strtoupper(substr($admin['name'], 0, 1)) ?></div>
          <div class="who"><?= htmlspecialchars($admin['name']) ?><span class="role"><?= htmlspecialchars($admin['role']) ?></span></div>
        </div>
      </div>
    </header>
    <div class="admin-content">
 
