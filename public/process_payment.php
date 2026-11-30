<?php
// public/process_payment.php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login($pdo);

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// CSRF protection
validate_csrf($_POST['csrf_token'] ?? '');

// Sanitize inputs
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$cvv     = trim($_POST['cvv'] ?? '');

if (!$orderId) {
    $_SESSION['checkout_error'] = 'Invalid order request.';
    header('Location: index.php');
    exit;
}

// Simulate payment failure if CVV is "000"
if ($cvv === '000') {
    $_SESSION['checkout_error'] = 'Payment failed. Please try again.';
    header("Location: payment.php?order_id={$orderId}");
    exit;
}

try {
    // Verify order belongs to this user and is still pending
    $checkStmt = $pdo->prepare(
        'SELECT status FROM orders WHERE order_id = :oid AND customer_id = :cid LIMIT 1'
    );
    $checkStmt->execute([
        ':oid' => $orderId,
        ':cid' => $_SESSION['user_id']
    ]);
    $order = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $_SESSION['checkout_error'] = 'Invalid order or permission denied.';
        header('Location: index.php');
        exit;
    }

    if ($order['status'] !== 'pending') {
        $_SESSION['checkout_error'] = 'Order is not in a payable state.';
        header('Location: index.php');
        exit;
    }

    // Mark order as paid
    $stmt = $pdo->prepare(
        'UPDATE orders 
         SET status = :st 
         WHERE order_id = :oid AND customer_id = :cid'
    );
    $stmt->execute([
        ':st'  => 'paid',
        ':oid' => $orderId,
        ':cid' => $_SESSION['user_id']
    ]);

    // Clear cart after successful payment
    unset($_SESSION['cart']);

    // Redirect to confirmation
    header("Location: order_confirmation.php?order_id={$orderId}");
    exit;

} catch (PDOException $ex) {
    $_SESSION['checkout_error'] = 'Payment processing failed. Please try again.';
    exit('Payment processing failed: ' . htmlspecialchars($ex->getMessage()));
}
