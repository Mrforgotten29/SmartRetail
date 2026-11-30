<?php
// public/cart-remove.php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

// Ensure the cart exists
ensure_cart_exists();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

// Validate CSRF token
validate_csrf($_POST['csrf_token'] ?? '');

// Get product ID from POST
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

if ($id && $id > 0) {
    // Remove item from cart
    remove_from_cart($id);
}

// Redirect back to cart page
header('Location: cart.php');
exit;
