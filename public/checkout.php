<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login($pdo);
ensure_cart_exists();

if (empty($_SESSION['cart'])) {
    $_SESSION['checkout_error'] = 'Your cart is empty.';
    header('Location: cart.php');
    exit;
}

// Normalize cart
$cart   = $_SESSION['cart'] ?? [];
$qtyMap = [];
foreach ($cart as $k => $v) {
    $id = (int)$k;
    $qtyMap[$id] = max(0, (int)$v);
}
$ids = array_keys($qtyMap);

// Fetch products
$products = [];
if ($ids) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT id, name, price, stock_qty, image_url
        FROM products
        WHERE id IN ($placeholders)
    ");
    $stmt->execute(array_values($ids));
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as $r) {
        $pid   = (int)$r['id'];
        $price = (float)$r['price'];
        $qty   = $qtyMap[$pid] ?? 0;
        if ($qty <= 0) continue;

        // ✅ Ensure stock is not exceeded
        $stock = (int)$r['stock_qty'];
        if ($qty > $stock) {
            $qty = $stock; // cap at stock
        }

        $products[] = [
            'id'    => $pid,
            'name'  => (string)$r['name'],
            'price' => $price,
            'qty'   => $qty,
            'line'  => $price * $qty,
            'stock' => $stock,
            'image' => (string)($r['image_url'] ?? ''),
        ];
    }
}

if (empty($products)) {
    $_SESSION['checkout_error'] = 'No valid products found in your cart.';
    header('Location: cart.php');
    exit;
}

$subtotal = array_sum(array_column($products, 'line'));

$error = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);
session_write_close();

$csrf = generate_csrf_token();

function format_zar(float $n): string {
    return 'R' . number_format($n, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Checkout – SmartRetail</title>
  <link rel="stylesheet" href="css/styles.css?v=16"/>
  <style>
    .error-text { color:#c0392b; margin-bottom:1rem; }
    .checkout-section { margin-bottom:1.5rem; }
    .checkout-section h2 { margin-bottom:.5rem; font-size:1.2rem; }
    .cart-table { width:100%; border-collapse:collapse; margin-top:1rem; }
    .cart-table th, .cart-table td { border:1px solid #ddd; padding:0.5rem; text-align:center; }
    .cart-table th { background:#fafafa; }
    .form-actions { margin-top:20px; display:flex; gap:1rem; }
    .cart-table img { max-width:60px; border-radius:4px; }
  </style>
</head>
<body>
<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main id="main-content" class="main-content" tabindex="-1">
    <header class="page-header">
      <h1><u>Checkout</u></h1>
    </header>

    <?php if ($error): ?>
      <div class="error-text" role="alert"><?= esc($error) ?></div>
    <?php endif; ?>

    <form method="post" action="process_checkout.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>"/>

      <section class="checkout-section">
        <h2>Shipping Information</h2>
        <div class="form-group">
          <label for="shipping_address">Address</label>
          <textarea id="shipping_address" name="shipping_address" rows="4" required
            placeholder="Street, City, Postal Code"><?= esc($_SESSION['shipping_address'] ?? '') ?></textarea>
        </div>
      </section>

      <section class="checkout-section">
        <h2>Order Summary</h2>
        <table class="cart-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Image</th>
              <th>Qty</th>
              <th>Price (R)</th>
              <th>Line Total (R)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td><?= esc($p['name']) ?></td>
                <td>
                  <img src="<?= esc($p['image'] ?: 'https://via.placeholder.com/60?text=No+Image') ?>"
                       alt="<?= esc($p['name']) ?>"
                       onerror="this.onerror=null;this.src='https://via.placeholder.com/60?text=No+Image';"/>
                </td>
                <td><?= (int)$p['qty'] ?></td>
                <td><?= format_zar($p['price']) ?></td>
                <td><?= format_zar($p['line']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="4"><strong>Total</strong></td>
              <td><strong><?= format_zar($subtotal) ?></strong></td>
            </tr>
          </tfoot>
        </table>
      </section>

      <div class="form-actions">
        <button type="submit" class="btn primary">Place Order</button>
        <a href="cart.php" class="btn secondary">Back to Cart</a>
      </div>
    </form>
  </main>
</div>
</body>
</html>
