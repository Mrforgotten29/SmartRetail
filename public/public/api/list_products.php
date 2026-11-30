<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Fetch all products
    $stmt = $pdo->query(
        'SELECT id, sku, name, price, stock_qty 
         FROM products 
         ORDER BY name'
    );
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf($_POST['csrf_token'] ?? '');
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'update_stock':
            $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
            $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

            if (!$id || $stock === false) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid input']);
                exit;
            }

            $stmt = $pdo->prepare(
                'UPDATE products SET stock_qty = :s WHERE id = :id'
            );
            $stmt->execute([':s' => $stock, ':id' => $id]);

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
