<?php
// public/order_confirmation.php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Validate login
require_login($pdo);

// Fetch and validate order_id from query
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
if (!$orderId) {
    header('Location: index.php');
    exit;
}

// Pull order header + customer name + status, ensuring it belongs to this user
$stmt = $pdo->prepare(
    'SELECT o.order_date, o.shipping_address, o.total, o.status, c.name AS customer_name
     FROM orders AS o
     JOIN customers AS c ON o.customer_id = c.customer_id
     WHERE o.order_id = :oid AND o.customer_id = :cid
     LIMIT 1'
);
$stmt->execute([
    ':oid' => $orderId,
    ':cid' => $_SESSION['user_id']
]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['checkout_error'] = 'Order not found or access denied.';
    header('Location: index.php');
    exit;
}

// Pull line items
$stmt = $pdo->prepare(
    'SELECT oi.quantity, oi.price, p.name
     FROM order_items AS oi
     JOIN products AS p ON oi.product_id = p.id
     WHERE oi.order_id = :oid'
);
$stmt->execute([':oid' => $orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper: format status nicely
function format_status(string $status): string {
    switch (strtolower($status)) {
        case 'paid': return 'Payment Successful';
        case 'pending': return 'Awaiting Payment';
        case 'shipped': return 'Shipped';
        case 'cancelled': return 'Cancelled';
        default: return ucfirst($status);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Order Confirmation – SmartRetail</title>
  <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="css/styles.css?v=12"/>
  <style>
    body { background:#f9f9f9; color:#333; font-family:sans-serif; }
    .banner {
      background: var(--color-accent, #ff8800);
      color: #fff;
      padding: 1rem;
      text-align: center;
    }
    .banner .logo-text {
      font-family: 'Pacifico', cursive;
      font-size: 2rem;
    }
    .confirmation {
      background:#fff;
      padding:2rem;
      border-radius:8px;
      box-shadow:0 2px 8px rgba(0,0,0,0.1);
      max-width:800px;
      margin:2rem auto;
    }
    .confirmation-header {
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:1rem;
    }
    .confirmation-header h1 {
      margin:0;
      font-size:1.6rem;
      line-height:1.3;
    }
    .confirmation-header .subline {
      display:block;
      font-size:1rem;
      font-weight:normal;
      color:#555;
      margin-top:.25rem;
    }
    .confirmation-icon svg { stroke:#4CAF50; }
    .order-status { font-weight:bold; margin:1rem 0; }
    h2 { margin-top:1.5rem; font-size:1.2rem; border-bottom:2px solid #eee; padding-bottom:.25rem; }
    .cart-table { width:100%; border-collapse:collapse; margin-top:.5rem; }
    .cart-table th, .cart-table td {
      border:1px solid #ddd; padding:.5rem; text-align:center;
    }
    .cart-table th { background:#fafafa; }
    .shipping-info { margin-top:1rem; }
    .order-date { margin-top:1rem; font-size:.9rem; color:#555; }
    .confirmation-actions { margin-top:2rem; text-align:center; }
    .btn.primary {
      background: var(--color-accent, #ff8800);
      color:#fff; padding:.75rem 1.5rem;
      border:none; border-radius:6px;
      text-decoration:none; font-weight:bold;
      cursor:pointer;
    }
    @media(max-width:600px){
      .confirmation-header { flex-direction:column; align-items:flex-start; }
      .confirmation-icon { margin-top:.5rem; }
    }
  </style>
</head>
<body>
  <div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main id="main-content" class="main-content" tabindex="-1">

      <!-- Full-width banner -->
      <div class="banner">
        <span class="logo-text"><u>SmartRetail</u></span>
      </div>

      <section class="confirmation">
        <div class="confirmation-header">
          <h1><u>Thank You, <?= htmlspecialchars($order['customer_name'], ENT_QUOTES) ?>!</u>
            <span class="subline">Your order <strong>#<?= (int)$orderId ?></strong> has been placed.</span>
          </h1>
          <div class="confirmation-icon" aria-hidden="true">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 6L9 17l-5-5"/>
            </svg>
          </div>
        </div>

        <p class="order-status"><u>Status: </u><?= format_status($order['status']) ?></p>

        <div class="order-details">
          <h2><u>Order Summary</u></h2>
          <?php if (!empty($items)): ?>
          <table class="cart-table">
            <thead>
              <tr>
                <th><u>Product</u></th>
                <th><u>Qty</u></th>
                <th><u>Price (R)</u></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $item): ?>
              <tr>
                <td><?= htmlspecialchars($item['name'], ENT_QUOTES) ?></td>
                <td><?= (int)$item['quantity'] ?></td>
                <td>R<?= number_format((float)$item['price'], 2) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="2"><strong>Total</strong></td>
                <td><strong>R<?= number_format((float)$order['total'], 2) ?></strong></td>
              </tr>
            </tfoot>
          </table>
          <?php else: ?>
            <p>No items found for this order.</p>
          <?php endif; ?>

          <div class="shipping-info">
            <h2><u>Shipping Address</u></h2>
            <p><?= nl2br(htmlspecialchars($order['shipping_address'], ENT_QUOTES)) ?></p>
          </div>

          <p class="order-date">
            Placed on: <?= date('F j, Y \a\t g:i A', strtotime($order['order_date'])) ?>
          </p>
        </div>

        <div class="confirmation-actions">
          <a href="products.php" class="btn primary">Continue Shopping</a>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
