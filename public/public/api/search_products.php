<?php
// public/api/search_products.php

require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if ($q === '') {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, name 
     FROM products 
     WHERE name LIKE :q 
     ORDER BY name 
     LIMIT 5'
);

$stmt->execute([':q' => "%{$q}%"]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
