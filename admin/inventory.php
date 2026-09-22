<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$active_page = 'inventory';
$page_title = 'Maintenance & Inventory';
$successMsg = admin_flash_get('success');

$totalSkus = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= reorder_level')->fetchColumn();
$outOfStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0')->fetchColumn();
$openTicketsCount = (int) $pdo->query("SELECT COUNT(*) FROM maintenance_tickets WHERE status != 'resolved'")->fetchColumn();

$products = $pdo->query('SELECT * FROM products ORDER BY category, name')->fetchAll();
$tickets = $pdo->query("
  SELECT mt.*, p.name AS product_name FROM maintenance_tickets mt
  LEFT JOIN products p ON p.id = mt.product_id
  ORDER BY mt.status = 'resolved', mt.created_at DESC LIMIT 15
")->fetchAll();

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Maintenance &amp; Inventory</h2>
  <div class="actions">
    <button class="abtn" data-modal-open="log-maint"><?= admin_icon('wrench', 15) ?> Log Maintenance</button>
    <button class="abtn abtn-primary" data-modal-open="add-item"><?= admin_icon('plus', 15) ?> Add Item</button>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card"><h3>Total SKUs</h3><div class="big"><?= $totalSkus ?></div></div>
  <div class="stat-card"><h3>Low Stock</h3><div class="big"><?= $lowStockCount ?> Items</div></div>
  <div class="stat-card"><h3>Out of Stock</h3><div class="big"><?= $outOfStockCount ?> Item<?= $outOfStockCount == 1 ? '' : 's' ?></div></div>
  <div class="stat-card"><h3>Open Maint. Tickets</h3><div class="big"><?= $openTicketsCount ?></div></div>
</div>

<div class="panel" style="margin-bottom:18px;">
  <h3>Inventory List</h3>
  <table>
    <tr><th>Item</th><th>Category</th><th>Stock</th><th>Status</th><th></th></tr>
    <?php foreach ($products as $p):
      $status = $p['stock'] == 0 ? 'out' : ($p['stock'] <= $p['reorder_level'] ? 'low' : 'ok');
      $statusLabel = ['out' => 'Out', 'low' => 'Low', 'ok' => 'OK'][$status];
    ?>
      <tr>
        <td><?= htmlspecialchars($p['name']) ?></td>
        <td><?= htmlspecialchars($p['category']) ?></td>
        <td><?= (int)$p['stock'] ?></td>
        <td><span class="status-pill status-<?= $status ?>"><?= $statusLabel ?></span></td>
        <td>
          <?php if ($status !== 'ok'): ?>
            <form method="POST" action="ajax/inventory-action.php" style="display:inline;">
              <input type="hidden" name="action" value="reorder">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
              <input type="hidden" name="qty" value="20">
              <input type="hidden" name="redirect" value="inventory.php">
              <button type="submit" class="abtn abtn-sm">Reorder +20</button>
            </form>
          <?php else: ?>
            <button class="abtn abtn-sm" data-modal-open="log-maint">View</button>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="panel">
  <h3>Maintenance Tickets</h3>
  <table>
    <tr><th>Ticket</th><th>Related Item</th><th>Status</th><th></th></tr>
    <?php if (empty($tickets)): ?>
      <tr><td colspan="4" class="form-note">No maintenance tickets logged yet.</td></tr>
    <?php else: foreach ($tickets as $t): ?>
      <tr>
        <td><?= htmlspecialchars($t['title']) ?></td>
        <td><?= htmlspecialchars($t['product_name'] ?? '—') ?></td>
        <td><span class="status-pill status-<?= $t['status'] ?>"><?= ucfirst(str_replace('_', ' ', $t['status'])) ?></span></td>
        <td>
          <?php if ($t['status'] !== 'resolved'): ?>
            <form method="POST" action="ajax/inventory-action.php" style="display:inline;">
              <input type="hidden" name="action" value="resolve_ticket">
              <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
              <input type="hidden" name="redirect" value="inventory.php">
              <button type="submit" class="abtn abtn-sm">Mark Resolved</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<div class="modal-overlay" id="modal-add-item">
  <div class="admin-modal">
    <div class="modal-head"><h3>Add Inventory Item</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/inventory-action.php">
      <input type="hidden" name="action" value="add_item">
      <input type="hidden" name="redirect" value="inventory.php">
      <div class="mfield"><label>Item Name</label><input type="text" name="name" required></div>
      <div class="mfield"><label>Category</label><input type="text" name="category" placeholder="e.g. Extinguishers" value="General"></div>
      <div class="mfield"><label>Price (RM)</label><input type="number" step="0.01" min="0" name="price" required></div>
      <div class="mfield"><label>Starting Stock</label><input type="number" min="0" name="stock" value="0" required></div>
      <div class="mfield"><label>Reorder Level</label><input type="number" min="0" name="reorder_level" value="5" required></div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Add Item</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="modal-log-maint">
  <div class="admin-modal">
    <div class="modal-head"><h3>Log Maintenance Ticket</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/inventory-action.php">
      <input type="hidden" name="action" value="log_maintenance">
      <input type="hidden" name="redirect" value="inventory.php">
      <div class="mfield"><label>Related Item (optional)</label>
        <select name="product_id">
          <option value="">-- None --</option>
          <?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mfield"><label>Ticket Title</label><input type="text" name="title" required placeholder="e.g. Sprinkler head inspection @ Bldg B"></div>
      <div class="mfield"><label>Description</label><textarea name="description" rows="3"></textarea></div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Log Ticket</button>
      </div>
    </form>
  </div>
</div>
