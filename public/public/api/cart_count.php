<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cart = $_SESSION['cart'] ?? [];

// Support two common cart shapes:
// 1) map: [ productId => qty, ... ]
// 2) list: [ ['id'=>..., 'qty'=>...], ... ]
$count = 0;

if (is_array($cart)) {
    $allValuesAreInt = true;
    foreach ($cart as $k => $v) {
        if (!is_int($v)) { $allValuesAreInt = false; break; }
    }

    if ($allValuesAreInt && !empty($cart)) {
        foreach ($cart as $q) { $count += max(0, $q); }
    } else {
        foreach ($cart as $item) {
            if (is_array($item) && array_key_exists('qty', $item)) {
                $count += max(0, (int)$item['qty']);
            }
        }
    }
}

echo json_encode(['count' => $count], JSON_UNESCAPED_UNICODE);
