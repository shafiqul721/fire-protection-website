<?php
/**
 * Session cart helpers. Cart only stores product_id + qty;
 * price/name/image are always re-fetched from the DB so a user
 * can never manipulate prices from the client side.
 */

function cart_get(): array {
    return $_SESSION['cart'] ?? [];
}

function cart_add(int $productId, int $qty = 1): void {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$productId] = ['qty' => $qty];
    }
}

function cart_update(int $productId, int $qty): void {
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
    } elseif (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['qty'] = $qty;
    }
}

function cart_remove(int $productId): void {
    unset($_SESSION['cart'][$productId]);
}

function cart_clear(): void {
    $_SESSION['cart'] = [];
}

/**
 * Resolves the session cart against live DB rows and returns a full
 * breakdown (line items + subtotal + delivery + tax + total).
 */
function cart_summary(PDO $pdo): array {
    $cart = cart_get();
    $items = [];
    $subtotal = 0.0;

    if (!empty($cart)) {
        $ids = array_map('intval', array_keys($cart));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($in)");
        $stmt->execute($ids);
        $products = [];
        foreach ($stmt->fetchAll() as $p) { $products[$p['id']] = $p; }

        foreach ($cart as $pid => $line) {
            if (!isset($products[$pid])) continue;
            $p = $products[$pid];
            $lineTotal = $p['price'] * $line['qty'];
            $subtotal += $lineTotal;
            $items[] = [
                'id' => (int)$pid,
                'name' => $p['name'],
                'image' => $p['image'],
                'price' => (float)$p['price'],
                'qty' => (int)$line['qty'],
                'line_total' => $lineTotal,
            ];
        }
    }

    $delivery = $subtotal > 0 ? DELIVERY_FEE : 0;
    $tax = round($subtotal * SST_RATE, 2);
    $total = $subtotal + $delivery + $tax;

    return [
        'items' => $items,
        'count' => array_sum(array_column($items, 'qty')),
        'subtotal' => round($subtotal, 2),
        'delivery' => round($delivery, 2),
        'tax' => $tax,
        'total' => round($total, 2),
    ];
}
