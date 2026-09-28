<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

$active_page = 'inventory';
$page_title = 'Maintenance & Inventory';
$successMsg = admin_flash_get('success');
$errorMsg = admin_flash_get('error');

$totalSkus = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock > 0 AND stock <= reorder_level')->fetchColumn();
$outOfStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock = 0')->fetchColumn();
$openTicketsCount = (int) $pdo->query("SELECT COUNT(*) FROM maintenance_tickets WHERE status != 'resolved'")->fetchColumn();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

// products grouped by category, in one query, bucketed in PHP
$allProducts = $pdo->query('SELECT * FROM products ORDER BY name')->fetchAll();
$productsByCategory = [];
foreach ($allProducts as $p) {
    $key = $p['category_id'] ?? 'uncategorized';
    $productsByCategory[$key][] = $p;
}

$tickets = $pdo->query("
  SELECT mt.*, p.name AS product_name FROM maintenance_tickets mt
  LEFT JOIN products p ON p.id = mt.product_id
  ORDER BY mt.status = 'resolved', mt.created_at DESC LIMIT 15
")->fetchAll();

function stock_status(array $p): array {
    $status = $p['stock'] == 0 ? 'out' : ($p['stock'] <= $p['reorder_level'] ? 'low' : 'ok');
    $label = ['out' => 'Out', 'low' => 'Low', 'ok' => 'OK'][$status];
    return [$status, $label];
}

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Maintenance &amp; Inventory</h2>
  <div class="actions">
    <button class="abtn" data-modal-open="log-maint"><?= admin_icon('wrench', 15) ?> Log Maintenance</button>
    <?php if (current_admin()['role'] === 'admin'): ?>
      <button class="abtn" data-modal-open="manage-categories"><?= admin_icon('box', 15) ?> Manage Categories</button>
    <?php endif; ?>
    <button class="abtn abtn-primary" data-modal-open="add-item"><?= admin_icon('plus', 15) ?> Add Item</button>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card"><h3>Total SKUs</h3><div class="big"><?= $totalSkus ?></div></div>
  <div class="stat-card"><h3>Low Stock</h3><div class="big"><?= $lowStockCount ?> Items</div></div>
  <div class="stat-card"><h3>Out of Stock</h3><div class="big"><?= $outOfStockCount ?> Item<?= $outOfStockCount == 1 ? '' : 's' ?></div></div>
  <div class="stat-card"><h3>Open Maint. Tickets</h3><div class="big"><?= $openTicketsCount ?></div></div>
</div>

<div class="panel" style="margin-bottom:18px;">
  <h3>Inventory List — by Category</h3>

  <?php foreach ($categories as $cat): $items = $productsByCategory[$cat['id']] ?? []; if (empty($items)) continue; ?>
    <div style="margin-bottom:22px;">
      <div style="font-family:var(--font-head); font-weight:700; font-size:14px; margin-bottom:8px; padding-bottom:6px; border-bottom:2px solid var(--color-border);"><?= htmlspecialchars($cat['name']) ?></div>
      <table>
        <tr><th>Item</th><th>Stock</th><th>Status</th><th></th></tr>
        <?php foreach ($items as $p): [$status, $statusLabel] = stock_status($p); ?>
          <tr>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= (int)$p['stock'] ?></td>
            <td><span class="status-pill status-<?= $status ?>"><?= $statusLabel ?></span></td>
            <td style="display:flex; gap:6px;">
              <?php if ($status !== 'ok'): ?>
                <form method="POST" action="ajax/inventory-action.php" style="display:inline;">
                  <input type="hidden" name="action" value="reorder">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <input type="hidden" name="qty" value="20">
                  <input type="hidden" name="redirect" value="inventory.php">
                  <button type="submit" class="abtn abtn-sm">Reorder +20</button>
                </form>
              <?php endif; ?>
              <button type="button" class="abtn abtn-sm" data-modal-open="qty-<?= $p['id'] ?>">Update Qty</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endforeach; ?>

  <?php if (!empty($productsByCategory['uncategorized'])): ?>
    <div style="margin-bottom:22px;">
      <div style="font-family:var(--font-head); font-weight:700; font-size:14px; margin-bottom:8px; padding-bottom:6px; border-bottom:2px solid var(--color-border);">Uncategorized</div>
      <table>
        <tr><th>Item</th><th>Stock</th><th>Status</th><th></th></tr>
        <?php foreach ($productsByCategory['uncategorized'] as $p): [$status, $statusLabel] = stock_status($p); ?>
          <tr>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= (int)$p['stock'] ?></td>
            <td><span class="status-pill status-<?= $status ?>"><?= $statusLabel ?></span></td>
            <td style="display:flex; gap:6px;">
              <?php if ($status !== 'ok'): ?>
                <form method="POST" action="ajax/inventory-action.php" style="display:inline;">
                  <input type="hidden" name="action" value="reorder">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <input type="hidden" name="qty" value="20">
                  <input type="hidden" name="redirect" value="inventory.php">
                  <button type="submit" class="abtn abtn-sm">Reorder +20</button>
                </form>
              <?php endif; ?>
              <button type="button" class="abtn abtn-sm" data-modal-open="qty-<?= $p['id'] ?>">Update Qty</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>

  <?php if (empty($allProducts)): ?><p class="form-note">No items yet — click "Add Item" to create your first one.</p><?php endif; ?>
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

<!-- Add Item -->
<div class="modal-overlay" id="modal-add-item">
  <div class="admin-modal">
    <div class="modal-head"><h3>Add Inventory Item</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <?php if (empty($categories)): ?>
      <p class="form-note">Create a category first (use "Manage Categories") before adding an item.</p>
    <?php else: ?>
      <form method="POST" action="ajax/inventory-action.php">
        <input type="hidden" name="action" value="add_item">
        <input type="hidden" name="redirect" value="inventory.php">
        <div class="mfield"><label>Item Name</label><input type="text" name="name" required></div>
        <div class="mfield"><label>Category</label>
          <select name="category_id" required>
            <?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mfield"><label>Price (RM)</label><input type="number" step="0.01" min="0" name="price" required></div>
        <div class="mfield"><label>Starting Stock</label><input type="number" min="0" name="stock" value="0" required></div>
        <div class="mfield"><label>Reorder Level</label><input type="number" min="0" name="reorder_level" value="5" required></div>
        <div class="modal-actions">
          <button type="button" class="abtn" data-modal-close>Cancel</button>
          <button type="submit" class="abtn abtn-primary">Add Item</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- Manage Categories: create new + list/delete existing -->
<div class="modal-overlay" id="modal-manage-categories">
  <div class="admin-modal">
    <div class="modal-head"><h3>Manage Categories</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>

    <form method="POST" action="ajax/inventory-action.php" style="display:flex; gap:8px; margin-bottom:20px;">
      <input type="hidden" name="action" value="add_category">
      <input type="hidden" name="redirect" value="inventory.php">
      <input type="text" name="category_name" placeholder="New category name" required style="flex:1; padding:10px 13px; border-radius:6px; border:1px solid var(--color-border);">
      <button type="submit" class="abtn abtn-primary">Add</button>
    </form>

    <label style="display:block; font-size:11.5px; text-transform:uppercase; letter-spacing:.05em; color:var(--color-text-muted); margin-bottom:8px; font-weight:600;">Existing Categories</label>
    <?php if (empty($categories)): ?>
      <p class="form-note">No categories yet.</p>
    <?php else: foreach ($categories as $cat): $itemCount = count($productsByCategory[$cat['id']] ?? []); ?>
      <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--color-border);">
        <span><?= htmlspecialchars($cat['name']) ?> <span style="color:var(--color-text-muted); font-size:12px;">(<?= $itemCount ?> item<?= $itemCount == 1 ? '' : 's' ?>)</span></span>
        <form method="POST" action="ajax/inventory-action.php" onsubmit="return confirm('Delete category &quot;<?= htmlspecialchars(addslashes($cat['name'])) ?>&quot;?');">
          <input type="hidden" name="action" value="delete_category">
          <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
          <input type="hidden" name="redirect" value="inventory.php">
          <button type="submit" class="abtn abtn-sm abtn-danger" <?= $itemCount > 0 ? 'title="Move or delete its items first"' : '' ?>><?= admin_icon('trash', 13) ?></button>
        </form>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<!-- Log Maintenance -->
<div class="modal-overlay" id="modal-log-maint">
  <div class="admin-modal">
    <div class="modal-head"><h3>Log Maintenance Ticket</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/inventory-action.php">
      <input type="hidden" name="action" value="log_maintenance">
      <input type="hidden" name="redirect" value="inventory.php">
      <div class="mfield"><label>Related Item (optional)</label>
        <select name="product_id">
          <option value="">-- None --</option>
          <?php foreach ($allProducts as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?>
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

<!-- Per-product Update Quantity modals -->
<?php foreach ($allProducts as $p): ?>
<div class="modal-overlay" id="modal-qty-<?= $p['id'] ?>">
  <div class="admin-modal">
    <div class="modal-head"><h3>Update Stock — <?= htmlspecialchars($p['name']) ?></h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/inventory-action.php">
      <input type="hidden" name="action" value="update_stock">
      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <input type="hidden" name="redirect" value="inventory.php">
      <div class="mfield"><label>Current Stock</label><div class="value-box"><?= (int)$p['stock'] ?> units</div></div>
      <div class="mfield"><label>New Stock Level</label><input type="number" name="new_stock" min="0" value="<?= (int)$p['stock'] ?>" required autofocus></div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Save</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>
