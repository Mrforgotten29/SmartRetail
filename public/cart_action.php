<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();
validate_csrf($_POST['csrf_token'] ?? '');

$action = $_POST['action'] ?? '';
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$cart = &$_SESSION['cart'];

if (!$id) {
    header('Location: cart.php');
    exit;
}

switch ($action) {
    case 'update_qty':
        $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_INT);
        if ($qty && isset($cart[$id])) {
            // Ensure quantity stays within 1 and stock limit
            $cart[$id]['qty'] = max(1, min($qty, $cart[$id]['stock']));
        }
        break;

    case 'remove':
        unset($cart[$id]);
        break;

    case '':
        // Default “add to cart” from product listing
        $stmt = $pdo->prepare('SELECT name, price, stock_qty FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $p = $stmt->fetch();

        if ($p && $p['stock_qty'] > 0) {
            $cart[$id]['id'] = $id;
            $cart[$id]['name'] = $p['name'];
            $cart[$id]['price'] = $p['price'];
            $cart[$id]['stock'] = $p['stock_qty'];
            $cart[$id]['qty'] = ($cart[$id]['qty'] ?? 0) + 1;

            // Prevent exceeding stock
            if ($cart[$id]['qty'] > $p['stock_qty']) {
                $cart[$id]['qty'] = $p['stock_qty'];
            }
        }
        break;
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;
