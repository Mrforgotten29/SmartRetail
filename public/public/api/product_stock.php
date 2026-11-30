<?php
declare(strict_types=1);

// public/api/product_stock.php
require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, must-revalidate, max-age=0');

// Validate product_id query parameter
$id = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_product_id', 'stock' => 0], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT stock_qty FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'not_found', 'stock' => 0], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['error' => null, 'stock' => (int)$row['stock_qty']], JSON_UNESCAPED_UNICODE);
    exit;
} catch (PDOException $ex) {
    error_log('product_stock error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'server_error', 'stock' => 0], JSON_UNESCAPED_UNICODE);
    exit;
}
