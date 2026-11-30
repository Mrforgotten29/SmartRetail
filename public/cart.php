<?php
// public/cart.php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

ensure_cart_exists();
$csrf = generate_csrf_token();

/* Handle POST actions (remove item) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf($_POST['csrf_token'] ?? '');
    if (isset($_POST['remove_id'])) {
        $rid = (int)$_POST['remove_id'];
        remove_from_cart($rid);
    }
    header('Location: cart.php');
    exit;
}

/* Normalize cart into qtyMap */
$cart = $_SESSION['cart'] ?? [];
$qtyMap = [];
foreach ($cart as $k => $v) {
    if (is_array($v) && isset($v['qty'])) {
        $id = (int)($v['id'] ?? $k);
        $qtyMap[$id] = max(0, (int)$v['qty']);
    } else {
        $id = (int)$k;
        $qtyMap[$id] = max(0, (int)$v);
    }
}
$ids = array_keys($qtyMap);

/* Fetch product details */
$details = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, image_url FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/* Build rows + subtotal */
$subtotal = 0.0;
$rows = [];
foreach ($details as $item) {
    $id = (int)($item['id'] ?? 0);
    $price = isset($item['price']) && is_numeric($item['price']) ? (float)$item['price'] : 0.0;
    $qty = $qtyMap[$id] ?? 0;
    if ($qty <= 0) continue;

    $lineTotal = $price * $qty;
    $subtotal += $lineTotal;

    $rows[] = [
        'id' => $id,
        'name' => (string)($item['name'] ?? ''),
        'price' => $price,
        'qty' => $qty,
        'line_total' => $lineTotal,
        'image' => $item['image_url'] ?? '',
    ];
}

/* Currency helper */
function format_zar(float $n): string {
    return 'R' . number_format($n, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Your Shopping Cart – SmartRetail</title>
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/styles.css"/>
</head>
<body>
<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main id="main-content" class="main-content" tabindex="-1">
    <header class="page-header">
      <h1><u>Your Shopping Cart</u></h1>
    </header>

    <?php if (empty($rows)): ?>
      <p class="empty">Your cart is empty.</p>
      <p><a href="products.php" class="btn secondary">Continue Shopping</a></p>
    <?php else: ?>
      <table class="cart-table" role="table" aria-label="Shopping cart items">
        <thead>
          <tr>
            <th scope="col">Product</th>
            <th scope="col">Image</th>
            <th scope="col">Qty</th>
            <th scope="col">Unit Price</th>
            <th scope="col">Line Total</th>
            <th scope="col">Remove</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $item): ?>
            <tr>
              <td><?= esc($item['name']) ?></td>
              <td>
                <img src="<?= esc($item['image'] ?: 'https://via.placeholder.com/60?text=No+Image') ?>"
                     alt="<?= esc($item['name']) ?>"
                     width="60"
                     loading="lazy"
                     onerror="this.onerror=null;this.src='https://via.placeholder.com/60?text=No+Image';"/>
              </td>
              <td><?= (int)$item['qty'] ?></td>
              <td><?= format_zar($item['price']) ?></td>
              <td><?= format_zar($item['line_total']) ?></td>
              <td>
                <form method="post" style="display:inline" onsubmit="return confirm('Remove this item from your cart?');">
                  <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>"/>
                  <input type="hidden" name="remove_id" value="<?= (int)$item['id'] ?>"/>
                  <button type="submit" class="btn small secondary" aria-label="Remove <?= esc($item['name']) ?>">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="cart-summary" aria-live="polite">
        <p><strong>Subtotal:</strong> <?= format_zar($subtotal) ?></p>
        <div class="form-actions">
          <a href="products.php" class="btn secondary">Continue Shopping</a>
          <a href="checkout.php" class="btn primary">Proceed to Checkout</a>
        </div>
      </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
