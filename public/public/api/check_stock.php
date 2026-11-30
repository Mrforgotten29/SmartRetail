<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

// Accept either product_id or id for compatibility
$pid = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
if (!$pid) {
    $pid = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
}

if (!$pid || $pid < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_product_id', 'stock_qty' => 0]);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, stock_qty FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $pid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'not_found', 'stock_qty' => 0]);
        exit;
    }

    echo json_encode([
        'id' => (int)$row['id'],
        'stock_qty' => (int)$row['stock_qty']
    ]);
} catch (PDOException $ex) {
    if (defined('APP_DEV') && APP_DEV) {
        http_response_code(500);
        echo json_encode(['error' => 'db_error', 'message' => $ex->getMessage()]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'db_error', 'stock_qty' => 0]);
    }
    exit;
}
