<?php
declare(strict_types=1);
// public/api/get_product.php

require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, must-revalidate');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_id', 'product' => null], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare('
        SELECT p.id, p.sku, p.name, p.price, p.stock_qty, p.image_url, p.category_id, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.id = :id
        LIMIT 1
    ');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'not_found', 'product' => null], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $product = [
        'id' => (int)$row['id'],
        'sku' => (string)($row['sku'] ?? ''),
        'name' => (string)($row['name'] ?? ''),
        'price' => isset($row['price']) ? (float)$row['price'] : 0.0,
        'stock_qty' => isset($row['stock_qty']) ? (int)$row['stock_qty'] : 0,
        'image_url' => (string)($row['image_url'] ?? ''),
        'category_id' => isset($row['category_id']) ? (int)$row['category_id'] : null,
        'category_name' => isset($row['category_name']) ? (string)$row['category_name'] : null,
    ];

    echo json_encode(['error' => null, 'product' => $product], JSON_UNESCAPED_UNICODE);
    exit;
} catch (PDOException $ex) {
    error_log('get_product error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'server_error', 'product' => null], JSON_UNESCAPED_UNICODE);
    exit;
}
