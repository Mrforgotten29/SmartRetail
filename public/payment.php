<?php
// public/payment.php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Ensure user is logged in
require_login($pdo);

// Grab order_id from query
$orderId = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);
if (!$orderId) {
    header('Location: index.php');
    exit;
}

// Fetch order to confirm it belongs to this user and is still pending
$stmt = $pdo->prepare(
    'SELECT order_id, total, status 
     FROM orders 
     WHERE order_id = :oid AND customer_id = :cid 
     LIMIT 1'
);
$stmt->execute([':oid' => $orderId, ':cid' => $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || $order['status'] !== 'pending') {
    $_SESSION['checkout_error'] = 'Invalid or already processed order.';
    header('Location: index.php');
    exit;
}

// Grab any previous error message
$error = $_SESSION['checkout_error'] ?? '';
unset($_SESSION['checkout_error']);

$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>Payment – SmartRetail</title>
  <link rel="stylesheet" href="css/styles.css"/>
  <style>
    .form-container { max-width: 420px; margin: 2rem auto; padding: 1.5rem; background: #fff; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
    .form-group { margin-bottom: 1rem; }
    label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
    input { width: 100%; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; }
    .error-text { color: red; margin-bottom: 1rem; }
    .btn.primary { background: #ff6600; color: #fff; padding: 0.6rem 1.2rem; border: none; border-radius: 4px; cursor: pointer; }
    .btn.primary:hover { background: #e65c00; }
  </style>
</head>
<body>
  <main class="form-container">
    <h1>Payment</h1>
    <p>Order #<?= (int)$orderId ?> — Total: <strong>R<?= number_format((float)$order['total'], 2) ?></strong></p>

    <?php if ($error): ?>
      <div class="error-text"><?= esc($error) ?></div>
    <?php endif; ?>

    <form method="post" action="process_payment.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= esc($csrf) ?>"/>
      <input type="hidden" name="order_id" value="<?= (int)$orderId ?>"/>

      <div class="form-group">
        <label for="card_number">Card Number</label>
        <input type="text" id="card_number" name="card_number" 
               pattern="\d{16}" maxlength="16" placeholder="1234567812345678" required/>
      </div>

      <div class="form-group">
        <label for="expiry">Expiry (MM/YY)</label>
        <input type="text" id="expiry" name="expiry" 
               pattern="(0[1-9]|1[0-2])\/\d{2}" placeholder="MM/YY" required/>
      </div>

      <div class="form-group">
        <label for="cvv">CVV</label>
        <input type="password" id="cvv" name="cvv" 
               pattern="\d{3}" maxlength="3" placeholder="123" required/>
      </div>

      <button type="submit" class="btn primary">Pay Now</button>
    </form>
  </main>
</body>
</html>
