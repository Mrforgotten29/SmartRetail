<?php
// public/cart-add.php

declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Ensure the cart exists
ensure_cart_exists();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Validate CSRF token
validate_csrf($_POST['csrf_token'] ?? '');

// Get product ID and quantity from POST
$id  = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
if ($qty === false || $qty < 1) {
    $qty = 1; // default to 1 if not provided
}

if ($id && $id > 0) {
    // Check if product exists and get stock
    $stmt = $pdo->prepare('SELECT stock_qty FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $stock = $stmt->fetchColumn();

    if ($stock !== false) {
        $stock = (int)$stock;

        if ($stock > 0) {
            // Current quantity in cart
            $current = (int)($_SESSION['cart'][$id] ?? 0);

            // Only add up to available stock
            $newQty = min($current + $qty, $stock);

            $_SESSION['cart'][$id] = $newQty;
        } else {
            $_SESSION['checkout_error'] = 'This product is out of stock.';
        }
    } else {
        $_SESSION['checkout_error'] = 'Invalid product selected.';
    }
} else {
    $_SESSION['checkout_error'] = 'Invalid product request.';
}

// Redirect back to cart
header('Location: cart.php');
exit;
