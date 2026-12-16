=<?php
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin_login();
require_once __DIR__ . '/../includes/ensure-schema.php';
ensure_admin_schema($pdo);


const PRODUCT_IMG_MAX = 3 * 1024 * 1024; // 3 MB
const PRODUCT_IMG_DIR = __DIR__ . '/../../uploads/products';

/** Validates + stores an uploaded product photo. Returns [relativePath|null, errorMessage|null]. */
function save_product_image(?array $file): array {
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Image upload failed. Please try again.'];
    if ($file['size'] > PRODUCT_IMG_MAX) return [null, 'Image is too large (max 3 MB).'];

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || !@getimagesize($file['tmp_name'])) return [null, 'Only JPG, PNG or WEBP images are allowed.'];

    if (!is_dir(PRODUCT_IMG_DIR) && !mkdir(PRODUCT_IMG_DIR, 0755, true)) return [null, 'Could not create the upload folder.'];
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], PRODUCT_IMG_DIR . '/' . $name)) return [null, 'Could not save the image.'];
    return ['uploads/products/' . $name, null];
}

/** Deletes an old product photo, but only if it lives inside uploads/products. */
function delete_product_image(?string $relPath): void {
    if (!$relPath) return;
    $dir = realpath(PRODUCT_IMG_DIR);
    $file = realpath(__DIR__ . '/../../' . $relPath);
    if ($dir && $file && strpos($file, $dir . DIRECTORY_SEPARATOR) === 0 && is_file($file)) @unlink($file);
}

$action = $_POST['action'] ?? '';

// ---- Role rules: staff may ONLY change quantities (update_stock / reorder). Everything else is Admin-only. ----
$staffAllowed = ['update_stock', 'reorder', 'resolve_ticket'];
if (!is_admin_role() && !in_array($action, $staffAllowed, true)) {
    admin_flash_set('error', 'Staff accounts can only update stock quantities. Ask an Admin to add, edit or remove items.');
    header('Location: ../inventory.php');
    exit;
}

$redirect = preg_match('/^[a-zA-Z0-9_\-\.\/\?=&]+$/', $_POST['redirect'] ?? '') ? $_POST['redirect'] : 'inventory.php';

if ($action === 'add_item') {
    $name = trim($_POST['name'] ?? '');
    $categoryId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $stock = (int) ($_POST['stock'] ?? 0);
    $reorderLevel = 5; // fixed default (field removed from the form); only drives the Low badge

    if ($name !== '' && $categoryId && $description === '') {
        admin_flash_set('error', 'Please add a short description so customers know what the item is.');
    } elseif ($name !== '' && $categoryId) {
        [$imgPath, $imgErr] = save_product_image($_FILES['image'] ?? null);
        if ($imgErr) {
            admin_flash_set('error', $imgErr);
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (name, category_id, description, price, stock, reorder_level, image) VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$name, $categoryId, $description, $price, $stock, $reorderLevel, $imgPath]);
            admin_flash_set('success', 'Item added to inventory.');
        }
    } else {
        admin_flash_set('error', 'Please provide an item name and choose a category.');
    }

} elseif ($action === 'edit_item') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $categoryId = !empty($_POST['category_id']) ? (int) $_POST['category_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $price = max(0, (float) ($_POST['price'] ?? 0));
    $stock = max(0, (int) ($_POST['stock'] ?? 0));

    $cur = $pdo->prepare('SELECT image FROM products WHERE id = ?');
    $cur->execute([$productId]);
    $existing = $cur->fetch();

    if (!$existing || $name === '' || !$categoryId) {
        admin_flash_set('error', 'Please provide an item name and choose a category.');
    } elseif ($description === '') {
        admin_flash_set('error', 'Please add a short description so customers know what the item is.');
    } else {
        [$newImg, $imgErr] = save_product_image($_FILES['image'] ?? null);
        if ($imgErr) {
            admin_flash_set('error', $imgErr);
        } else {
            $imagePath = $existing['image'];
            if ($newImg) {                                   // replaced with a new photo
                delete_product_image($imagePath);
                $imagePath = $newImg;
            } elseif (($_POST['remove_image'] ?? '0') === '1') { // photo removed
                delete_product_image($imagePath);
                $imagePath = null;
            }
            $pdo->prepare('UPDATE products SET name=?, category_id=?, description=?, price=?, stock=?, image=? WHERE id=?')
                ->execute([$name, $categoryId, $description, $price, $stock, $imagePath, $productId]);
            admin_flash_set('success', 'Item updated.');
        }
    }

} elseif ($action === 'delete_item') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $cur = $pdo->prepare('SELECT image, name FROM products WHERE id = ?');
    $cur->execute([$productId]);
    $existing = $cur->fetch();

    if (!$existing) {
        admin_flash_set('error', 'Item not found.');
    } else {
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
            delete_product_image($existing['image']);
            admin_flash_set('success', htmlspecialchars($existing['name']) . ' removed from inventory.');
        } catch (PDOException $e) {
            error_log('inventory delete_item failed: ' . $e->getMessage());
            admin_flash_set('error', 'Could not remove this item. It may still be referenced elsewhere.');
        }
    }

} elseif ($action === 'reorder') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 20));
    $stmt = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    $stmt->execute([$qty, $productId]);
    admin_flash_set('success', 'Stock replenished (+' . $qty . ').');

} elseif ($action === 'update_stock') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $newStock = $_POST['new_stock'] ?? '';

    if ($productId && $newStock !== '' && (int) $newStock >= 0) {
        $newStock = (int) $newStock;
        $cur = $pdo->prepare('SELECT name, stock FROM products WHERE id = ?');
        $cur->execute([$productId]);
        $product = $cur->fetch();

        if (!$product) {
            admin_flash_set('error', 'Item not found.');
        } else {
            $oldStock = (int) $product['stock'];
            $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$newStock, $productId]);

            // Auto-log who changed the quantity and by how much (replaces manual "Log Maintenance" tickets)
            if ($newStock !== $oldStock) {
                $admin = current_admin();
                $direction = $newStock > $oldStock ? 'increased' : 'decreased';
                $title = 'Stock ' . $direction . ': ' . $oldStock . ' → ' . $newStock . ' units';
                $pdo->prepare("INSERT INTO maintenance_tickets (product_id, title, status, updated_by_id, updated_by_name) VALUES (?,?,'resolved',?,?)")
                    ->execute([$productId, $title, $admin['id'] ?? null, $admin['name'] ?? 'Unknown']);
            }
            admin_flash_set('success', 'Stock level updated.');
        }
    } else {
        admin_flash_set('error', 'Please enter a valid stock quantity (0 or more).');
    }

} elseif ($action === 'delete_ticket') {
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM maintenance_tickets WHERE id = ?');
    $stmt->execute([$ticketId]);
    admin_flash_set('success', 'Log entry deleted.');

} elseif ($action === 'resolve_ticket') {
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE maintenance_tickets SET status = 'resolved' WHERE id = ?");
    $stmt->execute([$ticketId]);
    admin_flash_set('success', 'Ticket marked resolved.');

} elseif ($action === 'add_category') {
    require_admin_role(); // category management is Admin-only

    $name = trim($_POST['category_name'] ?? '');
    if ($name === '') {
        admin_flash_set('error', 'Please enter a category name.');
    } else {
        $exists = $pdo->prepare('SELECT id FROM categories WHERE name = ?');
        $exists->execute([$name]);
        if ($exists->fetch()) {
            admin_flash_set('error', 'That category already exists.');
        } else {
            $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
            admin_flash_set('success', 'Category "' . $name . '" created.');
        }
    }

} elseif ($action === 'rename_category') {
    require_admin_role(); // category management is Admin-only

    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $name = trim($_POST['category_name'] ?? '');

    if ($name === '') {
        admin_flash_set('error', 'Please enter a category name.');
    } else {
        $dupe = $pdo->prepare('SELECT id FROM categories WHERE name = ? AND id != ?');
        $dupe->execute([$name, $categoryId]);
        if ($dupe->fetch()) {
            admin_flash_set('error', 'Another category already has that name.');
        } else {
            $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $categoryId]);
            admin_flash_set('success', 'Category renamed to "' . $name . '".');
        }
    }

} elseif ($action === 'delete_category') {
    require_admin_role(); // category management is Admin-only

    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
    $countStmt->execute([$categoryId]);
    $itemCount = (int) $countStmt->fetchColumn();

    if ($itemCount > 0) {
        admin_flash_set('error', "Can't delete this category — $itemCount item(s) still use it. Move or delete those items first.");
    } else {
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$categoryId]);
        admin_flash_set('success', 'Category deleted.');
    }
}

header('Location: ../' . ltrim(str_replace('..', '', $redirect), '/')); // handlers live in admin/ajax/, pages in admin/
exit;