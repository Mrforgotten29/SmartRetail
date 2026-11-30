<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

// Only allow GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

// Accept either product_id or id for compatibility
$id = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
if (!$id) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
}

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_product_id', 'stock_qty' => 0]);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT stock_qty FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $val = $stmt->fetchColumn();
    $stock = ($val === false) ? 0 : (int)$val;

    echo json_encode(['id' => $id, 'stock_qty' => $stock]);
} catch (PDOException $ex) {
    if (defined('APP_DEV') && APP_DEV) {
        http_response_code(500);
        echo json_encode(['error' => 'db_error', 'message' => $ex->getMessage(), 'stock_qty' => 0]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'db_error', 'stock_qty' => 0]);
    }
    exit;
}
