<?php
// public/products.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login($pdo);
ensure_cart_exists();

$csrf = generate_csrf_token();

// Handle Add-to-Cart via POST → PRG pattern
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    validate_csrf($_POST['csrf_token'] ?? '');
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if ($id && $id > 0) {
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
    } else {
        $_SESSION['cart_error'] = 'Invalid product selected.';
    }

    header('Location: cart.php');
    exit;
}

// Fetch products
$stmt = $pdo->query('SELECT id, name, price, image_url FROM products');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Optional image overrides
$imageMap = [
    1 => 'https://tearbird.com/wp-content/uploads/2023/10/RED.png',
    2 => 'https://img.freepik.com/premium-photo/blue-jeans-isolated-white_196038-19020.jpg?w=2000',
    3 => 'https://wallpapers.com/images/hd/leather-wallets-stacked-hq6xo9yj4rcap0wg.png',
    4 => 'https://footwearnews.com/wp-content/uploads/2023/03/sneakers-2023.jpg',
    5 => 'https://cdn11.bigcommerce.com/s-v99b1mh/images/stencil/1280x1280/products/3132/9195/mlb350h_p2305_m_p2305_z360__38437.1698688079.jpg?c=2',
    6 => 'https://tse3.mm.bing.net/th/id/OIP.4qMWuEytjEl9cWb-hKu-3AAAAA?pid=ImgDet&w=191&h=128&c=7&o=7&rm=3',
    7 => 'https://i.pinimg.com/originals/80/b2/ff/80b2ffe9d6f373d2cec371ce57c75a80.jpg',
    8 => 'https://robots.net/wp-content/uploads/2023/08/what-are-bluetooth-speakers-1691315804.jpg',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1"/>
    <title>SmartRetail – Products</title>
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="css/styles.css?v=7"/>
    <style>
      /* Minimal header/cart styles — move these to your main CSS as needed */
      .header-with-cart {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
      }
      .header-cart-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 6px 10px;
        background: #ff7a18;
        color: #fff;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(0,0,0,0.08);
      }
      .header-cart-link:focus { outline: 3px solid rgba(255,255,255,0.25); }
      @media (max-width:640px) {
        .header-with-cart { flex-direction: column; align-items: stretch; }
        .header-cart-link { justify-content: center; width: 100%; }
      }
    </style>
</head>
<body>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main id="main-content" class="main-content" tabindex="-1">
        <header class="page-header header-with-cart" id="page-header">
            <h1 id="page-title"><u>Products</u></h1>
            <!-- placeholder: real cart link will be moved here by JS -->
            <div id="header-cart-placeholder" aria-hidden="true"></div>
        </header>

        <?php if (!empty($_SESSION['cart_error'])): ?>
            <div class="error-text"><?= htmlspecialchars($_SESSION['cart_error'], ENT_QUOTES) ?></div>
            <?php unset($_SESSION['cart_error']); ?>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <p class="empty">No products available right now.</p>
        <?php else: ?>
            <section class="product-grid" aria-live="polite">
                <?php foreach ($products as $p):
                    $imgSrc = $imageMap[$p['id']] ?? $p['image_url'];
                ?>
                    <article class="product-card" tabindex="0">
                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES) ?>"
                             alt="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='https://via.placeholder.com/300x200?text=No+Image';"/>

                        <h2><?= htmlspecialchars($p['name'], ENT_QUOTES) ?></h2>
                        <p class="price">R<?= number_format($p['price'], 2) ?></p>

                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>"/>
                            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"/>
                            <button type="submit" class="btn primary">Add to Cart</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>

<script>
/*
  Move the REAL Cart link into the header (right of H1).
  - Expects sidebar.php to either have an anchor with id="sidebar-cart-link" OR not.
  - If sidebar link exists, it will be removed from the sidebar and moved into header placeholder.
  - If it does not exist, a new accessible link will be created and inserted.
  - Call window.updateHeaderCartCount(count) after client-side cart changes to keep counts in sync.
*/

(function () {
  const SIDEBAR_ID = 'sidebar-cart-link';          // server-side id if present
  const PLACEHOLDER_ID = 'header-cart-placeholder';
  const HEADER_LINK_ID = 'header-cart-link';

  function createFallbackLink(countText) {
    const a = document.createElement('a');
    a.id = HEADER_LINK_ID;
    a.href = 'cart.php';
    a.className = 'header-cart-link';
    a.setAttribute('aria-label', 'Open cart');
    a.innerHTML = `Cart (<span id="header-cart-count">${countText || '0'}</span>)`;
    return a;
  }

  function obtainAndMoveLink() {
    // If server printed the link in the sidebar and assigned id 'sidebar-cart-link', move that node.
    const sidebarLink = document.getElementById(SIDEBAR_ID);
    let linkEl;

    if (sidebarLink) {
      // move the actual node
      linkEl = sidebarLink;
      linkEl.id = HEADER_LINK_ID;
      linkEl.classList.remove('active');
      linkEl.classList.add('header-cart-link');
      // ensure accessible label and focusable
      linkEl.setAttribute('aria-label', 'Open cart');
      // remove from sidebar
      sidebarLink.parentNode && sidebarLink.parentNode.removeChild(sidebarLink);
    } else {
      // try to derive count from any server-rendered #cart-count span
      const serverCount = document.getElementById('cart-count');
      const countText = serverCount ? serverCount.textContent.trim() : '0';
      linkEl = createFallbackLink(countText);
    }

    // Insert into header placeholder
    const placeholder = document.getElementById(PLACEHOLDER_ID);
    if (placeholder) {
      placeholder.setAttribute('aria-hidden', 'false');
      placeholder.innerHTML = '';
      placeholder.appendChild(linkEl);
    } else {
      // fallback: insert after H1
      const h1 = document.getElementById('page-title') || document.querySelector('h1');
      if (h1 && h1.parentNode) h1.parentNode.insertBefore(linkEl, h1.nextSibling);
      else document.body.appendChild(linkEl);
    }

    // ensure header link has a span for count
    let headerCount = document.querySelector('#' + HEADER_LINK_ID + ' span');
    if (!headerCount) {
      const span = document.createElement('span');
      span.id = 'header-cart-count';
      headerCount = span;
      linkEl.appendChild(document.createTextNode(' ('));
      linkEl.appendChild(span);
      linkEl.appendChild(document.createTextNode(')'));
    }
  }

  // Sync helper exposed globally
  window.updateHeaderCartCount = function (count) {
    const headerCount = document.getElementById('header-cart-count');
    if (headerCount) headerCount.textContent = String(count);
    // Also update any server-rendered count if you kept it elsewhere
    const serverCount = document.getElementById('cart-count');
    if (serverCount) serverCount.textContent = String(count);
  };

  // Move the link on DOM ready
  document.addEventListener('DOMContentLoaded', function moveNow() {
    // If DOMContentLoaded already fired, this still runs — no harm
    obtainAndMoveLink();
    // Remove listener (no-op if already fired)
    document.removeEventListener('DOMContentLoaded', moveNow);
  });

  // If the product page already loaded and script runs after DOM ready, run immediately
  if (document.readyState === 'interactive' || document.readyState === 'complete') {
    obtainAndMoveLink();
  }
})();
</script>

</body>
</html>
