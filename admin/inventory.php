<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin_login();

// Make sure categories / category_id / reorder_level exist (prevents PHP warnings leaking into the page)
require_once __DIR__ . '/includes/ensure-schema.php';
try {
    ensure_admin_schema($pdo);
} catch (PDOException $e) {
    http_response_code(500);
    die('<p style="font-family:sans-serif;padding:24px;">Database setup problem: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

$isAdmin = is_admin_role(); // staff may only update quantities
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
    $status = $p['stock'] == 0 ? 'out' : ($p['stock'] <= ($p['reorder_level'] ?? 5) ? 'low' : 'ok');
    $label = ['out' => 'Out', 'low' => 'Low', 'ok' => 'OK'][$status];
    return [$status, $label];
}

function product_img_url(?string $path): ?string {
    $path = trim((string) $path);
    if ($path === '') return null;
    // Photos uploaded from this page are stored as "uploads/products/xxx.jpg".
    // The original shop products only store a file name; those images live in assets/images/products/.
    if (strpos($path, '/') === false) $path = 'assets/images/products/' . $path;
    return '../' . htmlspecialchars($path);
}

// Renders a drag-and-drop image field (the file input covers the zone, so dropping a file on it works natively)
function img_drop_field(string $id, ?string $current = null): string {
    $img = $current ? '<img src="../' . htmlspecialchars($current) . '" alt="">' : '';
    return '<div class="img-drop" id="' . $id . '-zone">' . $img .
        '<div class="img-drop-hint"' . ($current ? ' style="display:none"' : '') . '>' . admin_icon('box', 26) .
        '<span><strong>Drag &amp; drop</strong> a photo or click to browse<br><small>JPG, PNG or WEBP · max 3 MB</small></span></div>' .
        '<input type="file" name="image" id="' . $id . '" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></div>';
}

$groups = [];
foreach ($categories as $cat) {
    if (!empty($productsByCategory[$cat['id']])) $groups[] = ['id' => (string)$cat['id'], 'name' => $cat['name'], 'items' => $productsByCategory[$cat['id']]];
}
if (!empty($productsByCategory['uncategorized'])) $groups[] = ['id' => 'uncategorized', 'name' => 'Uncategorized', 'items' => $productsByCategory['uncategorized']];

include __DIR__ . '/includes/admin-head.php';
include __DIR__ . '/includes/admin-shell-open.php';
?>

<div class="admin-page-header">
  <h2>Maintenance &amp; Inventory</h2>
  <div class="actions">
    <?php if (current_admin()['role'] === 'admin'): ?>
      <button class="abtn" data-modal-open="manage-categories">...Manage Categories</button>
      <button class="abtn abtn-primary" data-modal-open="add-item">...Add Item</button>
    <?php endif; ?>
  </div>
</div>

<?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
<?php if ($errorMsg): ?><div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

<div class="stat-row">
  <div class="stat-card"><h3>Total Items</h3><div class="big"><?= $totalSkus ?></div></div>
  <div class="stat-card"><h3>Available Items</h3><div class="big"><?= max(0, $totalSkus - $lowStockCount - $outOfStockCount) ?></div></div>
  <div class="stat-card"><h3>Low Stock Items</h3><div class="big"><?= $lowStockCount ?></div></div>
  <div class="stat-card"><h3>Out of Stock Items</h3><div class="big"><?= $outOfStockCount ?></div></div>
</div>

<div class="panel" style="margin-bottom:18px;">
  <h3>Inventory — by Category</h3>

  <!-- Filter toolbar -->
  <div class="inv-toolbar">
    <input type="search" id="inv-search" class="inv-search" placeholder="Search item name...">
    <select id="inv-cat" class="inv-select">
      <option value="all">All Categories</option>
      <?php foreach ($categories as $cat): $n = count($productsByCategory[$cat['id']] ?? []); ?>
        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?> (<?= $n ?>)</option>
      <?php endforeach; ?>
      <?php if (!empty($productsByCategory['uncategorized'])): ?><option value="uncategorized">Uncategorized</option><?php endif; ?>
    </select>
    <select id="inv-avail" class="inv-select">
      <option value="all">All Availability</option>
      <option value="ok">Available</option>
      <option value="low">Low Stock</option>
      <option value="out">Out of Stock</option>
    </select>
    <button type="button" class="abtn abtn-primary" id="inv-apply">Apply</button>
    <button type="button" class="abtn" id="inv-reset">Reset</button>
  </div>

  <?php foreach ($groups as $g): ?>
    <section class="inv-group" data-group="<?= htmlspecialchars($g['id']) ?>">
      <div class="inv-group-title"><?= htmlspecialchars($g['name']) ?> <span><?= count($g['items']) ?> item<?= count($g['items']) == 1 ? '' : 's' ?></span></div>
      <div class="inv-grid">
        <?php foreach ($g['items'] as $p): [$status, $statusLabel] = stock_status($p); $img = product_img_url($p['image'] ?? null); ?>
          <div class="inv-card" data-cat="<?= htmlspecialchars($g['id']) ?>" data-status="<?= $status ?>" data-name="<?= htmlspecialchars(strtolower($p['name'])) ?>">
            <div class="inv-card-img">
              <?php if ($img): ?><img src="<?= $img ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy"><?php else: ?><?= admin_icon('box', 34) ?><?php endif; ?>
              <span class="status-pill status-<?= $status ?> inv-card-status"><?= $statusLabel ?></span>
            </div>
            <div class="inv-card-body">
              <div class="inv-card-cat"><?= htmlspecialchars($g['name']) ?></div>
              <div class="inv-card-name"><?= htmlspecialchars($p['name']) ?></div>
              <?php if (!empty($p['description'])): ?><div class="inv-card-desc"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
              <div class="inv-card-meta"><span>RM <?= number_format((float)$p['price'], 2) ?></span><span><?= (int)$p['stock'] ?> in stock</span></div>
              <div class="inv-card-actions">
                <?php if ($isAdmin): ?>
                <button type="button" class="abtn abtn-sm abtn-primary" data-modal-open="edit-item"
                        data-product="<?= htmlspecialchars(json_encode([
                          'id' => (int)$p['id'], 'name' => $p['name'], 'category_id' => $p['category_id'] ?? null,
                          'description' => $p['description'] ?? '', 'price' => $p['price'], 'stock' => (int)$p['stock'],
                          'reorder_level' => (int)($p['reorder_level'] ?? 5), 'image' => $img
                        ]), ENT_QUOTES) ?>">Edit</button>
                <?php endif; ?>
                <button type="button" class="abtn abtn-sm<?= $isAdmin ? '' : ' abtn-primary' ?>" data-modal-open="qty-<?= $p['id'] ?>">Update Qty</button>
                <?php if ($isAdmin): ?>
                <form method="POST" action="ajax/inventory-action.php" style="display:inline;" id="remove-form-<?= $p['id'] ?>">
                  <input type="hidden" name="action" value="delete_item">
                  <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                  <input type="hidden" name="redirect" value="inventory.php">
                  <button type="button" class="abtn abtn-sm abtn-danger"
                          onclick="confirmRemoveItem('remove-form-<?= $p['id'] ?>', <?= htmlspecialchars(json_encode($p['name']), ENT_QUOTES) ?>)">Remove</button>
                </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <p class="form-note" id="inv-empty" style="display:none;">No items match this filter.</p>
  <?php if (empty($allProducts)): ?><p class="form-note">No items yet — click "Add Item" to create your first one.</p><?php endif; ?>
</div>

<div class="panel">
  <h3>Stock Update Log</h3>
  <table>
    <tr><th>Item</th><th>Change</th><th>Updated By</th><th>Date</th><?php if ($isAdmin): ?><th></th><?php endif; ?></tr>
    <?php if (empty($tickets)): ?>
      <tr><td colspan="<?= $isAdmin ? 5 : 4 ?>" class="form-note">No stock changes logged yet — this fills in automatically whenever someone uses "Update Qty".</td></tr>
    <?php else: foreach ($tickets as $t): ?>
      <tr>
        <td><?= htmlspecialchars($t['product_name'] ?? '—') ?></td>
        <td><?= htmlspecialchars($t['title']) ?></td>
        <td><?= htmlspecialchars($t['updated_by_name'] ?? '—') ?></td>
        <td><?= date('M j, Y g:i A', strtotime($t['created_at'])) ?></td>
        <?php if ($isAdmin): ?>
        <td>
          <form method="POST" action="ajax/inventory-action.php" style="display:inline;" id="delete-log-form-<?= $t['id'] ?>">
            <input type="hidden" name="action" value="delete_ticket">
            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
            <input type="hidden" name="redirect" value="inventory.php">
            <button type="button" class="abtn abtn-sm abtn-danger" onclick="confirmDeleteLog('delete-log-form-<?= $t['id'] ?>')">Delete</button>
          </form>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<?php include __DIR__ . '/includes/admin-shell-close.php'; ?>

<?php if ($isAdmin): ?>
<!-- Add Item -->
<div class="modal-overlay" id="modal-add-item">
  <div class="admin-modal">
    <div class="modal-head"><h3>Add Inventory Item</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <?php if (empty($categories)): ?>
      <p class="form-note">Create a category first (use "Manage Categories") before adding an item.</p>
    <?php else: ?>
      <form method="POST" action="ajax/inventory-action.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="add_item">
        <input type="hidden" name="redirect" value="inventory.php">
        <div class="mfield"><label>Item Name</label><input type="text" name="name" required></div>
        <div class="mfield"><label>Category</label>
          <select name="category_id" required>
            <?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mfield"><label>Description</label><textarea name="description" rows="3" maxlength="300" required placeholder="One or two sentences: what it is and where it is used."></textarea></div>
        <div class="mfield"><label>Photo (optional)</label><?= img_drop_field('add-img') ?></div>
        <div class="mfield"><label>Price (RM)</label><input type="number" step="0.01" min="0" name="price" required></div>
        <div class="mfield"><label>Starting Stock</label><input type="number" min="0" name="stock" value="0" required></div>
        <div class="modal-actions">
          <button type="button" class="abtn" data-modal-close>Cancel</button>
          <button type="submit" class="abtn abtn-primary">Add Item</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- Manage Categories: create new + list/delete existing -->
<!-- Confirm Remove Item (shared modal used by every card's Remove button) -->
<div class="modal-overlay" id="modal-confirm-remove">
  <div class="admin-modal" style="max-width:380px;">
    <div class="modal-head"><h3>Remove Item?</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <p style="margin:0 0 22px; color:var(--color-text-muted); font-size:14px;">
      Are you sure you want to remove <strong id="confirm-remove-name">this item</strong> from inventory?
      This cannot be undone — if you change your mind you'll need to add it again.
    </p>
    <div class="modal-actions">
      <button type="button" class="abtn" data-modal-close>Cancel</button>
      <button type="button" class="abtn abtn-danger" id="confirm-remove-btn">Yes, Remove It</button>
    </div>
  </div>
</div>

<!-- Confirm Delete Log Entry (shared modal used by every Stock Update Log row's Delete button) -->
<div class="modal-overlay" id="modal-confirm-delete-log">
  <div class="admin-modal" style="max-width:380px;">
    <div class="modal-head"><h3>Delete Log Entry?</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <p style="margin:0 0 22px; color:var(--color-text-muted); font-size:14px;">
      Are you sure you want to delete this stock update record? This cannot be undone.
    </p>
    <div class="modal-actions">
      <button type="button" class="abtn" data-modal-close>Cancel</button>
      <button type="button" class="abtn abtn-danger" id="confirm-delete-log-btn">Yes, Delete It</button>
    </div>
  </div>
</div>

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
      <div class="cat-row" id="cat-row-<?= $cat['id'] ?>" style="padding:10px 0; border-bottom:1px solid var(--color-border);">
        <!-- view mode -->
        <div class="cat-row-view" style="display:flex; align-items:center; justify-content:space-between;">
          <span class="cat-row-name"><?= htmlspecialchars($cat['name']) ?> <span style="color:var(--color-text-muted); font-size:12px;">(<?= $itemCount ?> item<?= $itemCount == 1 ? '' : 's' ?>)</span></span>
          <div style="display:flex; gap:6px;">
            <button type="button" class="abtn abtn-sm" onclick="catEditToggle(<?= $cat['id'] ?>, true)" title="Rename category"><?= admin_icon('edit', 13) ?></button>
            <form method="POST" action="ajax/inventory-action.php" onsubmit="return confirm('Delete category &quot;<?= htmlspecialchars(addslashes($cat['name'])) ?>&quot;?');">
              <input type="hidden" name="action" value="delete_category">
              <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
              <input type="hidden" name="redirect" value="inventory.php">
              <button type="submit" class="abtn abtn-sm abtn-danger" <?= $itemCount > 0 ? 'title="Move or delete its items first"' : '' ?>><?= admin_icon('trash', 13) ?></button>
            </form>
          </div>
        </div>
        <!-- edit mode (hidden until Edit is clicked) -->
        <form class="cat-row-edit" method="POST" action="ajax/inventory-action.php" style="display:none; gap:8px; align-items:center;">
          <input type="hidden" name="action" value="rename_category">
          <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
          <input type="hidden" name="redirect" value="inventory.php">
          <input type="text" name="category_name" value="<?= htmlspecialchars($cat['name']) ?>" required
                 style="flex:1; padding:8px 12px; border-radius:6px; border:1px solid var(--color-border);">
          <button type="submit" class="abtn abtn-sm abtn-primary">Save</button>
          <button type="button" class="abtn abtn-sm" onclick="catEditToggle(<?= $cat['id'] ?>, false)">Cancel</button>
        </form>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<script>
function catEditToggle(id, editing) {
  const row = document.getElementById('cat-row-' + id);
  if (!row) return;
  row.querySelector('.cat-row-view').style.display = editing ? 'none' : 'flex';
  const editForm = row.querySelector('.cat-row-edit');
  editForm.style.display = editing ? 'flex' : 'none';
  if (editing) editForm.querySelector('input[name="category_name"]').select();
}
</script>

<script>
let __pendingRemoveFormId = null;
function confirmRemoveItem(formId, name) {
  __pendingRemoveFormId = formId;
  document.getElementById('confirm-remove-name').textContent = name;
  document.getElementById('modal-confirm-remove').classList.add('active');
}
document.getElementById('confirm-remove-btn').addEventListener('click', function () {
  if (__pendingRemoveFormId) document.getElementById(__pendingRemoveFormId).submit();
});

let __pendingDeleteLogFormId = null;
function confirmDeleteLog(formId) {
  __pendingDeleteLogFormId = formId;
  document.getElementById('modal-confirm-delete-log').classList.add('active');
}
document.getElementById('confirm-delete-log-btn').addEventListener('click', function () {
  if (__pendingDeleteLogFormId) document.getElementById(__pendingDeleteLogFormId).submit();
});
</script>


<!-- Edit Item (shared modal, filled from the card's data-product) -->
<div class="modal-overlay" id="modal-edit-item">
  <div class="admin-modal">
    <div class="modal-head"><h3>Edit Item</h3><button class="modal-close" data-modal-close><?= admin_icon('x', 16) ?></button></div>
    <form method="POST" action="ajax/inventory-action.php" enctype="multipart/form-data" id="edit-item-form">
      <input type="hidden" name="action" value="edit_item">
      <input type="hidden" name="redirect" value="inventory.php">
      <input type="hidden" name="product_id" id="edit-id">
      <input type="hidden" name="remove_image" id="edit-remove-image" value="0">
      <div class="mfield"><label>Photo</label><?= img_drop_field('edit-img') ?>
        <button type="button" class="abtn abtn-sm abtn-danger" id="edit-remove-btn" style="margin-top:8px; display:none;">Remove photo</button>
      </div>
      <div class="mfield"><label>Item Name</label><input type="text" name="name" id="edit-name" required></div>
      <div class="mfield"><label>Category</label>
        <select name="category_id" id="edit-category" required>
          <?php foreach ($categories as $cat): ?><option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mfield"><label>Description</label><textarea name="description" id="edit-description" rows="3" maxlength="300" required placeholder="One or two sentences: what it is and where it is used."></textarea></div>
      <div class="mfield"><label>Price (RM)</label><input type="number" step="0.01" min="0" name="price" id="edit-price" required></div>
      <div class="mfield"><label>Stock</label><input type="number" min="0" name="stock" id="edit-stock" required></div>
      <div class="modal-actions">
        <button type="button" class="abtn" data-modal-close>Cancel</button>
        <button type="submit" class="abtn abtn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<?php endif; // admin-only modals ?>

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

<script>
(function () {
  // ---------- Filters: search + category + availability (Apply / Reset) ----------
  const cards = document.querySelectorAll('.inv-card'), groups = document.querySelectorAll('.inv-group');
  const elQ = document.getElementById('inv-search'), elCat = document.getElementById('inv-cat'), elAv = document.getElementById('inv-avail');
  function applyFilter() {
    const q = elQ.value.trim().toLowerCase(), cat = elCat.value, av = elAv.value;
    let shown = 0;
    cards.forEach(c => {
      const vis = (cat === 'all' || c.dataset.cat === cat) && (av === 'all' || c.dataset.status === av) && c.dataset.name.includes(q);
      c.style.display = vis ? '' : 'none'; if (vis) shown++;
    });
    groups.forEach(g => { g.style.display = g.querySelector('.inv-card:not([style*="none"])') ? '' : 'none'; });
    const empty = document.getElementById('inv-empty'); if (empty) empty.style.display = (shown || !cards.length) ? 'none' : '';
  }
  document.getElementById('inv-apply')?.addEventListener('click', applyFilter);
  elQ?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); applyFilter(); } });
  document.getElementById('inv-reset')?.addEventListener('click', () => { elQ.value = ''; elCat.value = 'all'; elAv.value = 'all'; applyFilter(); });

  // ---------- Image drop zones (preview) ----------
  function bindZone(id, onChange) {
    const input = document.getElementById(id), zone = document.getElementById(id + '-zone');
    if (!input) return;
    input.addEventListener('change', () => {
      const f = input.files[0]; if (!f) return;
      if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size > 3 * 1024 * 1024) {
        alert('Please choose a JPG, PNG or WEBP image under 3 MB.'); input.value = ''; return;
      }
      setPreview(zone, URL.createObjectURL(f)); onChange && onChange(true);
    });
    ['dragenter', 'dragover'].forEach(t => input.addEventListener(t, () => zone.classList.add('over')));
    ['dragleave', 'drop'].forEach(t => input.addEventListener(t, () => zone.classList.remove('over')));
  }
  function setPreview(zone, url) {
    let img = zone.querySelector('img');
    if (url) { if (!img) { img = document.createElement('img'); zone.prepend(img); } img.src = url; }
    else if (img) img.remove();
    zone.querySelector('.img-drop-hint').style.display = url ? 'none' : '';
  }
  <?php if ($isAdmin): ?>
  bindZone('add-img');

  // ---------- Edit modal ----------
  const rmBtn = document.getElementById('edit-remove-btn'), rmFlag = document.getElementById('edit-remove-image');
  bindZone('edit-img', () => { rmFlag.value = '0'; rmBtn.style.display = ''; });
  rmBtn.addEventListener('click', () => {
    rmFlag.value = '1'; document.getElementById('edit-img').value = '';
    setPreview(document.getElementById('edit-img-zone'), null); rmBtn.style.display = 'none';
  });
  document.querySelectorAll('[data-modal-open="edit-item"]').forEach(btn => btn.addEventListener('click', () => {
    const p = JSON.parse(btn.dataset.product);
    document.getElementById('edit-id').value = p.id;
    document.getElementById('edit-name').value = p.name;
    document.getElementById('edit-category').value = p.category_id || '';
    document.getElementById('edit-description').value = p.description || '';
    document.getElementById('edit-price').value = p.price;
    document.getElementById('edit-stock').value = p.stock;
    document.getElementById('edit-img').value = ''; rmFlag.value = '0';
    setPreview(document.getElementById('edit-img-zone'), p.image);
    rmBtn.style.display = p.image ? '' : 'none';
  }));
  <?php endif; ?>
})();
</script>