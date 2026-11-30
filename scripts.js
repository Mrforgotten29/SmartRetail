(() => {
  const pages = Array.from(document.querySelectorAll('.page'));
  const navLinks = Array.from(document.querySelectorAll('[data-page]'));
  const menuBtn = document.getElementById('menu-btn');
  const navLinksContainer = document.getElementById('nav-links');
  const collapseBtn = document.querySelector('.collapse-btn');
  const filterPanel = document.getElementById('filter-panel');
  const productGrid = document.querySelector('.product-grid');
  const cartItemsEl = document.querySelector('.cart-items');
  const cartSubtotalEl = document.getElementById('cart-subtotal');
  const cartCountEl = document.getElementById('cart-count');
  const proceedCheckoutBtn = document.getElementById('proceed-checkout');
  const checkoutForm = document.getElementById('checkout-form');

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const ENDPOINTS = {
    add: 'cart-add.php',
    action: 'cart_action.php',
    count: 'api/cart_count.php'
  };

  let products = [];
  let cart = {};

  const noop = () => {};
  const log = (...args) => console.debug('[SR]', ...args);

  function safeQuery(sel) {
    try { return document.querySelector(sel); } catch (e) { return null; }
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, ch => ({
      '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
    }[ch]));
  }

  function formatCurrency(n) {
    return 'R' + Number(n || 0).toFixed(2);
  }

  function setText(el, txt) { if (el) el.textContent = txt; }
  function show(node) { if (node) node.classList.remove('hidden'); }
  function hide(node) { if (node) node.classList.add('hidden'); }

  async function postJson(url, data) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(data)
      });
      const json = await res.json();
      if (!res.ok) throw new Error(json.error || 'Request failed');
      return json;
    } catch (err) {
      log('postJson error', err);
      throw err;
    }
  }

  async function getJson(url) {
    try {
      const res = await fetch(url, { credentials: 'same-origin' });
      return await res.json();
    } catch (err) {
      log('getJson error', err);
      throw err;
    }
  }

  function renderProducts(localProducts = []) {
    if (!productGrid) return;
    products = Array.isArray(localProducts) && localProducts.length ? localProducts : products;
    productGrid.innerHTML = '';

    products.forEach(p => {
      const card = document.createElement('article');
      card.className = 'product-card';
      card.tabIndex = 0;
      card.dataset.id = String(p.id);
      card.dataset.stock = String(p.stock_qty ?? p.stock ?? 0);

      const img = escapeHtml(p.image_url || 'https://placehold.co/300x140');
      const name = escapeHtml(p.name || 'Unnamed product');
      const category = escapeHtml(p.category || '');
      const price = formatCurrency(p.price ?? p.price_display ?? 0);
      const disabled = (Number(card.dataset.stock) <= 0) ? 'disabled' : '';

      card.innerHTML = `
        <img src="${img}" alt="${name}" onerror="this.onerror=null;this.src='https://via.placeholder.com/300x140?text=No+Image'"/>
        <h3>${name}</h3>
        <p class="category">${category}</p>
        <p class="price">${price}</p>
        <form class="add-cart-form" data-product-id="${escapeHtml(String(p.id))}">
          <input type="hidden" name="csrf_token" value="${CSRF}" />
          <input type="hidden" name="product_id" value="${escapeHtml(String(p.id))}" />
          <button type="submit" class="btn add-to-cart" ${disabled} aria-label="Add ${name} to cart">Add to Cart</button>
        </form>
      `;

      productGrid.appendChild(card);
    });
  }

  function updateCartDisplayFromLocal() {
    if (!cartItemsEl || !cartSubtotalEl || !cartCountEl) return;
    cartItemsEl.innerHTML = '';
    const items = Object.values(cart);
    if (!items.length) {
      const li = document.createElement('li');
      li.className = 'cart-empty';
      li.textContent = 'Your cart is empty.';
      cartItemsEl.appendChild(li);
      setText(cartSubtotalEl, formatCurrency(0));
      setText(cartCountEl, '0');
      return;
    }

    let subtotal = 0;
    items.forEach(it => {
      subtotal += (it.qty || 0) * (Number(it.price) || 0);
      const li = document.createElement('li');
      li.className = 'cart-item';
      li.dataset.productId = String(it.id);
      li.innerHTML = `
        <span class="item-name">${escapeHtml(it.name)}</span>
        <input class="item-qty" type="number" min="1" max="${escapeHtml(String(it.stock||0))}" value="${escapeHtml(String(it.qty||1))}" />
        <span class="item-price">${formatCurrency((it.qty||0) * Number(it.price||0))}</span>
        <button class="remove-item btn small secondary" aria-label="Remove ${escapeHtml(it.name)}">×</button>
      `;
      cartItemsEl.appendChild(li);
    });

    setText(cartSubtotalEl, formatCurrency(subtotal));
    setText(cartCountEl, String(items.length));
  }

  async function refreshCartCount() {
    if (!cartCountEl) return;
    try {
      const data = await getJson(ENDPOINTS.count);
      setText(cartCountEl, String(data.count ?? 0));
    } catch (err) {
      log('refreshCartCount failed', err);
    }
  }

  async function addToCartServer(productId) {
    try {
      const res = await postJson(ENDPOINTS.add, { product_id: productId, csrf_token: CSRF });
      if (res.success) {
        await refreshCartCount();
        if (res.item) {
          cart[String(res.item.id)] = {
            id: res.item.id,
            name: res.item.name,
            price: Number(res.item.price),
            qty: Number(res.item.qty),
            stock: Number(res.item.stock_qty ?? res.item.stock ?? 0)
          };
          updateCartDisplayFromLocal();
        } else {
          const pid = String(productId);
          if (!cart[pid]) {
            const prod = products.find(x => String(x.id) === pid) || {};
            cart[pid] = { id: pid, name: prod.name || 'Item', price: Number(prod.price || 0), qty: 1, stock: prod.stock ?? 0 };
          } else {
            cart[pid].qty = (cart[pid].qty || 0) + 1;
          }
          updateCartDisplayFromLocal();
        }
      } else {
        alert(res.error || 'Could not add to cart');
      }
    } catch (err) {
      alert(err.message || 'Failed to add to cart');
    }
  }

  async function cartActionServer(action, productId, qty) {
    try {
      const payload = { action, product_id: productId, csrf_token: CSRF };
      if (typeof qty !== 'undefined') payload.qty = qty;
      const res = await postJson(ENDPOINTS.action, payload);
      if (res.success) {
        await refreshCartCount();
        if (res.cart) {
          cart = {};
          res.cart.forEach(it => {
            cart[String(it.id)] = { id: it.id, name: it.name, price: Number(it.price), qty: Number(it.qty), stock: Number(it.stock_qty ?? it.stock ?? 0) };
          });
          updateCartDisplayFromLocal();
        } else {
          const pid = String(productId);
          switch (action) {
            case 'remove':
              delete cart[pid];
              break;
            case 'update_qty':
              if (cart[pid]) cart[pid].qty = Number(qty);
              break;
            default:
              if (!cart[pid]) cart[pid] = { id: pid, name: 'Item', price: 0, qty: 1, stock: 0 };
              else cart[pid].qty = (cart[pid].qty || 0) + 1;
          }
          updateCartDisplayFromLocal();
        }
      } else {
        alert(res.error || 'Cart action failed');
      }
    } catch (err) {
      alert(err.message || 'Failed to update cart');
    }
  }

  document.body.addEventListener('submit', (e) => {
    const form = e.target;
    if (form && form.classList && form.classList.contains('add-cart-form')) {
      e.preventDefault();
      const pid = form.dataset.productId || form.querySelector('input[name="product_id"]')?.value;
      if (!pid) return;
      const btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
      addToCartServer(pid).finally(() => {
        if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
      });
      return;
    }
  });

  document.body.addEventListener('click', (e) => {
    const tgt = e.target;
    if (tgt && tgt.classList && tgt.classList.contains('remove-item')) {
      const li = tgt.closest('.cart-item');
      const pid = li?.dataset?.productId;
      if (!pid) return;
      cartActionServer('remove', pid);
      return;
    }
    if (tgt && tgt.id === 'proceed-checkout') {
      e.preventDefault();
      if (pages.some(p => p.id === 'checkout')) switchPage('checkout');
      return;
    }
  });

  if (cartItemsEl) {
    cartItemsEl.addEventListener('input', (e) => {
      const input = e.target;
      if (!input || !input.matches('input.item-qty')) return;
      const li = input.closest('.cart-item');
      const pid = li?.dataset?.productId;
      if (!pid) return;
      let val = parseInt(input.value, 10);
      if (isNaN(val) || val < 1) val = 1;
      const max = parseInt(input.getAttribute('max') || '0', 10);
      if (max > 0 && val > max) {
        alert('Exceeds available stock');
        val = max;
        input.value = String(val);
      }
      if (input._timeout) clearTimeout(input._timeout);
      input._timeout = setTimeout(() => {
        cartActionServer('update_qty', pid, val);
      }, 300);
    });
  }

  navLinks.forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      const target = link.dataset.page;
      if (target) switchPage(target);
    });
  });

  if (menuBtn && navLinksContainer) {
    menuBtn.addEventListener('click', () => {
      const expanded = menuBtn.getAttribute('aria-expanded') === 'true';
      menuBtn.setAttribute('aria-expanded', String(!expanded));
      navLinksContainer.classList.toggle('hidden');
    });
  }

  if (collapseBtn && filterPanel) {
    collapseBtn.addEventListener('click', () => {
      const expanded = collapseBtn.getAttribute('aria-expanded') === 'true';
      collapseBtn.setAttribute('aria-expanded', String(!expanded));
      filterPanel.classList.toggle('hidden');
    });
  }

  document.querySelectorAll('[data-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.open;
      const modal = document.getElementById(id);
      if (!modal) return;
      modal.classList.remove('hidden');
      const focusable = modal.querySelector('input, button, select, textarea, [tabindex]');
      if (focusable) focusable.focus();
    });
  });
  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal');
      if (modal) modal.classList.add('hidden');
    });
  });

  if (checkoutForm) {
    checkoutForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const addr = checkoutForm.querySelector('[name="shipping_address"]');
      if (!addr || !addr.value.trim()) {
        alert('Please enter a shipping address.');
        addr?.focus();
        return;
      }
      checkoutForm.querySelector('input[name="csrf_token"]')?.value ?? CSRF;
      checkoutForm.submit();
    });
  }

  function switchPage(targetId) {
    pages.forEach(p => p.id === targetId ? p.classList.remove('hidden') : p.classList.add('hidden'));
    navLinks.forEach(link => link.dataset.page === targetId ? link.classList.add('active') : link.classList.remove('active'));
    if (navLinksContainer) navLinksContainer.classList.add('hidden');
    if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
    const main = document.getElementById('main-content');
    if (main) { main.setAttribute('tabindex', '-1'); main.focus(); }
  }

  (function init() {
    const prodScript = document.getElementById('sr-products');
    if (prodScript) {
      try { products = JSON.parse(prodScript.textContent || '[]'); } catch (e) { log('Failed to parse sr-products', e); }
    }

    renderProducts();

    refreshCartCount().catch(noop);

    const cartScript = document.getElementById('sr-cart');
    if (cartScript) {
      try {
        const snapshot = JSON.parse(cartScript.textContent || '{}');
        cart = {};
        (Array.isArray(snapshot.items) ? snapshot.items : []).forEach(it => {
          cart[String(it.id)] = { id: it.id, name: it.name, price: Number(it.price), qty: Number(it.qty), stock: Number(it.stock_qty ?? it.stock ?? 0) };
        });
      } catch (e) { log('Failed to parse sr-cart', e); }
    }

    updateCartDisplayFromLocal();

    if (pages.some(p => p.id === 'storefront')) switchPage('storefront');
  })();

  window.SR = { cart, refreshCartCount, renderProducts };
})();
```