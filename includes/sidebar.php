<?php
declare(strict_types=1);

// sidebar.php
// Sidebar for SmartRetail with adjusted spacing and consistent icons.

// Helpers fallback checks (helpers.php should define sr_icon() and esc())
if (!function_exists('is_active')) {
    function is_active(string $file): bool
    {
        $current = basename($_SERVER['PHP_SELF'] ?? '');
        return strcasecmp($current, $file) === 0;
    }
}

if (!function_exists('get_cart_count')) {
    function get_cart_count(): int
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) return 0;
        $total = 0;
        foreach ($cart as $it) {
            if (is_array($it)) {
                $qty = $it['qty'] ?? $it['quantity'] ?? 0;
            } elseif (is_int($it) || (is_string($it) && is_numeric($it))) {
                $qty = (int)$it;
            } else {
                $qty = 0;
            }
            $total += max(0, (int)$qty);
        }
        return $total;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        return !empty($_SESSION['user_id']);
    }
}

$cartCount = (int) get_cart_count();
$escapedLogo = htmlspecialchars('SmartRetail', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

/* helper to output an icon (use sr_icon if provided) */
function output_icon(string $name, int $size = 18): string {
    if (function_exists('sr_icon')) {
        return sr_icon($name, $size);
    }
    // fallback cart icon
    if ($name === 'cart') {
        return '<svg class="sr-icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 4h-2l-1 2H2v2h1l3.6 7.59-1.35 2.44A1 1 0 0 0 5 19h14v-2H6.42a.25.25 0 0 1-.23-.14L6.1 16h9.45a1 1 0 0 0 .93-.64l2-5A1 1 0 0 0 18.55 8H7.21L6.27 6H7V4zM7 20a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>';
    }
    // generic placeholder
    return '<svg class="sr-icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><rect width="24" height="24" fill="currentColor"/></svg>';
}
?>
<aside class="sidebar" role="complementary" aria-label="Main sidebar">
  <style>
    /* Local preview styles — move to css/styles.css */
    .main-nav .nav-products { margin-top: 14px; }   /* pushes Products down */
    .main-nav .nav-logout   { margin-top: 12px; }   /* pushes Logout down */

    /* visually-hidden utility (keeps accessible) */
    .visually-hidden {
      position: absolute !important;
      height: 1px; width: 1px;
      overflow: hidden; clip: rect(1px, 1px, 1px, 1px);
      white-space: nowrap; border: 0; padding: 0; margin: -1px;
    }

    /* icon & badge defaults */
    .nav-link { display: inline-flex; align-items: center; gap: .5rem; text-decoration: none; color: inherit; }
    .sr-icon { width: 1.1em; height: 1.1em; vertical-align: middle; fill: currentColor; }
    .nav-badge { background:#ff7a18;color:#fff;border-radius:999px;padding:0 6px;font-weight:700;font-size:.85rem; }
  </style>

  <div class="logo"><?= $escapedLogo ?></div>

  <nav class="main-nav" aria-label="Primary">
    <ul>
      <li class="nav-products">
        <a href="products.php" class="nav-link <?= is_active('products.php') ? 'active' : '' ?>">
          <?= output_icon('products', 18) ?>
          <span class="nav-label">Products</span>
        </a>
      </li>

      <!-- Hidden accessible cart link (moved to header by JS). Contains icon + count -->
      <li class="visually-hidden" aria-hidden="false">
        <a id="sidebar-cart-link" href="cart.php" class="nav-link <?= is_active('cart.php') ? 'active' : '' ?>" aria-label="Open cart">
          <?= output_icon('cart', 18) ?>
          <span id="cart-count" class="nav-badge" aria-live="polite"><?= $cartCount ?></span>
        </a>
      </li>

      <?php if (is_logged_in()): ?>
        <li class="nav-logout">
          <a href="logout.php" class="nav-link">
            <?= output_icon('checkout', 18) ?>
            <span class="nav-label">Logout</span>
          </a>
        </li>
      <?php else: ?>
        <li>
          <a href="index.php" class="nav-link <?= is_active('index.php') ? 'active' : '' ?>">
            <?= output_icon('checkout', 18) ?>
            <span class="nav-label">Login</span>
          </a>
        </li>
        <li>
          <a href="register.php" class="nav-link <?= is_active('register.php') ? 'active' : '' ?>">
            <span class="nav-label">Register</span>
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
</aside>
