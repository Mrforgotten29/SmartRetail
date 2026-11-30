<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Fetch recent orders with customer name
    $stmt = $pdo->query(
        'SELECT
            o.order_id,
            c.name AS customer,
            o.status,
            o.total,
            o.order_date
         FROM orders o
         JOIN customers c ON o.customer_id = c.customer_id
         ORDER BY o.order_date DESC'
    );

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    validate_csrf($_POST['csrf_token'] ?? '');

    $action = $_POST['action'] ?? '';
    $order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

    if (!$order_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid order_id']);
        exit;
    }

    switch ($action) {
        case 'update_status':
            $status = $_POST['status'] ?? '';
            $allowed = ['Pending', 'Processing', 'Shipped', 'Cancelled'];

            if (!in_array($status, $allowed, true)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid status']);
                exit;
            }

            $stmt = $pdo->prepare('UPDATE orders SET status = :st WHERE order_id = :id');
            $stmt->execute([':st' => $status, ':id' => $order_id]);

            echo json_encode(['success' => true]);
            exit;

        case 'delete':
            $stmt = $pdo->prepare('DELETE FROM orders WHERE order_id = :id');
            $stmt->execute([':id' => $order_id]);

            echo json_encode(['success' => true]);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Unknown action']);
            exit;
    }
}

// Method not allowed
http_response_code(405);
echo json_encode(['error' => 'Method Not Allowed']);
