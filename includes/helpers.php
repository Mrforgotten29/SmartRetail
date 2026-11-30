<?php
declare(strict_types=1);

/**
 * includes/helpers.php
 * Defensive helpers: safe session handling, robust cart utils, CSRF, auth, rate-limits, icons.
 */

/* ---------------------------
   Session helper
   --------------------------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* ---------------------------
   Escaping
   --------------------------- */
if (!function_exists('esc')) {
    function esc(string $s): string {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/* ---------------------------
   Reusable inline SVG icon helper
   --------------------------- */
if (!function_exists('sr_icon')) {
    /**
     * Return an inline SVG that uses currentColor so styling is consistent.
     * $name: 'cart'|'products'|'checkout'
     * $size: px
     */
    function sr_icon(string $name, int $size = 20): string {
        $icons = [
            'cart' => '<svg class="sr-icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 4h-2l-1 2H2v2h1l3.6 7.59-1.35 2.44A1 1 0 0 0 5 19h14v-2H6.42a.25.25 0 0 1-.23-.14L6.1 16h9.45a1 1 0 0 0 .93-.64l2-5A1 1 0 0 0 18.55 8H7.21L6.27 6H7V4zM7 20a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>',
            'products' => '<svg class="sr-icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3 6h18v2H3zM5 10h14v8H5z"/></svg>',
            'checkout' => '<svg class="sr-icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2L3 6v6c0 5 3.8 9.7 9 10 5.2-.3 9-5 9-10V6l-9-4z"/></svg>',
        ];
        return $icons[$name] ?? $icons['cart'];
    }
}

/* ---------------------------
   CSRF
   --------------------------- */
if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            try {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                // fallback to a less-strong but working token
                $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32) ?: uniqid('', true));
            }
        }
        return (string)$_SESSION['csrf_token'];
    }
}

if (!function_exists('validate_csrf')) {
    function validate_csrf(?string $token): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $stored = (string)($_SESSION['csrf_token'] ?? '');
        if (!$token || !is_string($token) || !hash_equals($stored, $token)) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }
    }
}

/* ---------------------------
   Auth
   --------------------------- */
if (!function_exists('login_user')) {
    function login_user(array $user): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)($user['id'] ?? 0);
        $_SESSION['user_email'] = (string)($user['email'] ?? '');
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return !empty($_SESSION['user_id']);
    }
}

if (!function_exists('require_login')) {
    function require_login(PDO $pdo): void {
        if (!is_logged_in()) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            $_SESSION['return_to'] = $_SERVER['REQUEST_URI'] ?? 'index.php';
            header('Location: index.php');
            exit;
        }
    }
}

/* ---------------------------
   Rate limiting (session-based)
   --------------------------- */
if (!function_exists('auth_rate_limit_check')) {
    function auth_rate_limit_check(string $key, int $maxAttempts, int $windowSeconds): bool {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $bucketKey = "{$key}_{$ip}";
        $now = time();

        if (!isset($_SESSION['rate_limits']) || !is_array($_SESSION['rate_limits'])) {
            $_SESSION['rate_limits'] = [];
        }

        $bucket = $_SESSION['rate_limits'][$bucketKey] ?? ['count' => 0, 'reset' => $now + $windowSeconds];

        if (($bucket['reset'] ?? 0) <= $now) {
            $bucket = ['count' => 0, 'reset' => $now + $windowSeconds];
        }

        $bucket['count'] = (int)($bucket['count'] ?? 0) + 1;
        $_SESSION['rate_limits'][$bucketKey] = $bucket;

        return $bucket['count'] <= $maxAttempts;
    }
}

/* ---------------------------
   Cart helpers (supports two shapes)
   --------------------------- */
if (!function_exists('ensure_cart_exists')) {
    function ensure_cart_exists(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }
}

if (!function_exists('get_cart_count')) {
    function get_cart_count(): int {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart) || empty($cart)) return 0;

        $total = 0;
        foreach ($cart as $item) {
            if (is_array($item)) {
                $qty = $item['qty'] ?? $item['quantity'] ?? 0;
            } elseif (is_int($item) || (is_string($item) && is_numeric($item))) {
                $qty = (int)$item;
            } else {
                $qty = 0;
            }
            $total += max(0, (int)$qty);
        }
        return $total;
    }
}

if (!function_exists('add_to_cart')) {
    function add_to_cart(int $productId, int $qty = 1): void {
        if ($qty <= 0) return;
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        ensure_cart_exists();
        $current = $_SESSION['cart'][$productId] ?? null;
        if (is_array($current)) {
            $currentQty = (int)($current['qty'] ?? 0);
            $current['qty'] = $currentQty + $qty;
            $_SESSION['cart'][$productId] = $current;
        } else {
            $existingQty = is_int($current) || (is_string($current) && is_numeric($current)) ? (int)$current : 0;
            $_SESSION['cart'][$productId] = $existingQty + $qty;
        }
    }
}

if (!function_exists('remove_from_cart')) {
    function remove_from_cart(int $productId): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
        }
    }
}

if (!function_exists('calculate_subtotal')) {
    /**
     * $cartDetails expects items with ['price'=>float, 'qty'=>int].
     * This helper is defensive: it will ignore items missing price/qty.
     */
    function calculate_subtotal(array $cartDetails): float {
        $sum = 0.0;
        foreach ($cartDetails as $item) {
            $price = 0.0;
            $qty = 0;

            if (is_array($item)) {
                $price = isset($item['price']) && is_numeric($item['price']) ? (float)$item['price'] : 0.0;
                $qty   = isset($item['qty']) && is_numeric($item['qty']) ? (int)$item['qty'] : 0;
            } elseif (is_object($item)) {
                $price = isset($item->price) && is_numeric($item->price) ? (float)$item->price : 0.0;
                $qty   = isset($item->qty) && is_numeric($item->qty) ? (int)$item->qty : 0;
            }

            $sum += $price * max(0, $qty);
        }
        return $sum;
    }
}

/* ---------------------------
   Sidebar active link (robust)
   --------------------------- */
if (!function_exists('is_active')) {
    function is_active(string $path): bool {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $basename = basename(parse_url($uri, PHP_URL_PATH) ?? '');
        return strcasecmp($basename, $path) === 0 || stripos($uri, $path) !== false;
    }
}
