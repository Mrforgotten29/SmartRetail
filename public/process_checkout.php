<?php
// public/process_checkout.php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Ensure the user is logged in
require_login($pdo);
ensure_cart_exists();

// Only allow POST requests with items in the cart
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['cart'])) {
    $_SESSION['checkout_error'] = 'Your cart is empty or invalid request.';
    header('Location: checkout.php');
    exit;
}

// CSRF protection
validate_csrf($_POST['csrf_token'] ?? '');

// Shipping address validation
$shipAddr = trim($_POST['shipping_address'] ?? '');
if ($shipAddr === '') {
    $_SESSION['checkout_error'] = 'Please provide a shipping address.';
    header('Location: checkout.php');
    exit;
}

// Load products and compute total
$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));

$stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
$stmt->execute(array_values($ids));
$products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

if (empty($products)) {
    $_SESSION['checkout_error'] = 'No valid products found in your cart.';
    header('Location: checkout.php');
    exit;
}

$total = 0.0;
foreach ($products as $p) {
    $pid = (int)$p['id'];
    $qty = (int)($_SESSION['cart'][$pid] ?? 0);
    if ($qty > 0) {
        $total += ((float)$p['price']) * $qty;
    }
}

try {
    $pdo->beginTransaction();

    // Insert order with status = pending
    $ordStmt = $pdo->prepare(
        'INSERT INTO orders (customer_id, shipping_address, total, status) 
         VALUES (:cid, :addr, :tot, :status)'
    );
    $ordStmt->execute([
        ':cid'    => $_SESSION['user_id'],
        ':addr'   => $shipAddr,
        ':tot'    => $total,
        ':status' => 'pending',
    ]);

    $orderId = (int)$pdo->lastInsertId();

    // Insert each line item
    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, quantity, price)
         VALUES (:oid, :pid, :qty, :pr)'
    );

    foreach ($products as $p) {
        $pid = (int)$p['id'];
        $qty = (int)($_SESSION['cart'][$pid] ?? 0);
        if ($qty <= 0) {
            continue;
        }
        $itemStmt->execute([
            ':oid' => $orderId,
            ':pid' => $pid,          // goes into order_items.product_id
            ':qty' => $qty,
            ':pr'  => (float)$p['price'],
        ]);
    }

    $pdo->commit();

    // Do not clear cart yet — wait until payment succeeds
    header("Location: payment.php?order_id={$orderId}");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['checkout_error'] = 'Checkout failed. Please try again.';
    exit('Checkout failed: ' . htmlspecialchars($e->getMessage()));
}
