document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('.nav-toggle');
    const mainNav = document.querySelector('.main-nav');
    const searchInput = document.getElementById('product-search');
    const searchList = document.getElementById('search-list');
    const productGrid = document.getElementById('product-grid');
    const cartCountEl = document.getElementById('cart-count');

    // Toggle mobile navigation
    navToggle.addEventListener('click', () => {
        const expanded = navToggle.getAttribute('aria-expanded') === 'true';
        navToggle.setAttribute('aria-expanded', String(!expanded));
        mainNav.classList.toggle('open');
    });

    // Initial load
    updateCartCount();
    loadProducts();

    // Debounced autocomplete for product search
    let timeout;
    searchInput.addEventListener('input', e => {
        clearTimeout(timeout);
        const term = e.target.value.trim();
        if (!term) return hideSearchList();

        timeout = setTimeout(async () => {
            try {
                const res = await fetch(`api/search_products.php?q=${encodeURIComponent(term)}`);
                const items = await res.json();
                if (!items.length) return hideSearchList();

                searchList.innerHTML = items
                    .map(it => `<li data-id="${it.id}" role="option">${it.name}</li>`)
                    .join('');
                searchList.style.display = 'block';
            } catch (err) {
                console.error(err);
            }
        }, 300);
    });

    // Hide search list when clicking outside
    document.addEventListener('click', e => {
        if (!searchInput.contains(e.target) && !searchList.contains(e.target)) {
            hideSearchList();
        }
    });

    // Select product from autocomplete list
    searchList.addEventListener('click', e => {
        if (e.target.matches('li')) {
            searchInput.value = e.target.textContent;
            hideSearchList();
            fetchProductById(e.target.dataset.id);
        }
    });

    function hideSearchList() {
        searchList.innerHTML = '';
        searchList.style.display = 'none';
    }

    // Update cart count display
    async function updateCartCount() {
        try {
            const res = await fetch('api/cart_count.php');
            const { count } = await res.json();
            cartCountEl.textContent = count;
        } catch (err) {
            console.error(err);
        }
    }

    // Load all products
    async function loadProducts() {
        try {
            const res = await fetch('api/list_products.php');
            const items = await res.json();
            renderProducts(items);
        } catch (err) {
            console.error(err);
        }
    }

    // Fetch a single product by ID
    async function fetchProductById(id) {
        try {
            const res = await fetch(`api/get_product.php?id=${id}`);
            const item = await res.json();
            renderProducts(item ? [item] : []);
        } catch (err) {
            console.error(err);
        }
    }

    // Render products into the grid
    function renderProducts(items) {
        productGrid.innerHTML = items.map(p => `
            <article class="product-card" 
                     data-id="${p.id}" 
                     data-stock="${p.stock_qty}" 
                     tabindex="0" 
                     aria-labelledby="product-${p.id}-name">
                <h3 id="product-${p.id}-name">${p.name}</h3>
                <p class="sku">SKU: ${p.sku}</p>
                <p class="price">$${parseFloat(p.price).toFixed(2)}</p>
                <p class="stock">In stock: <span>${p.stock_qty}</span></p>
                <form method="post" action="cart_action.php">
                    <input type="hidden" name="csrf_token" value="${sessionStorage.getItem('csrf') || ''}" />
                    <input type="hidden" name="product_id" value="${p.id}" />
                    <button type="submit" class="btn primary" ${p.stock_qty === 0 ? 'disabled' : ''}>
                        Add to Cart
                    </button>
                </form>
            </article>
        `).join('');
    }
});
'use strict';

// Page elements
const pages = document.querySelectorAll('.page');
const navLinks = document.querySelectorAll('[data-page]');
const menuBtn = document.getElementById('menu-btn');
const navLinksContainer = document.getElementById('nav-links');
const collapseBtn = document.querySelector('.collapse-btn');
const filterPanel = document.getElementById('filter-panel');

// App state
let cart = {};

// Sample product catalog
const products = [
  { id: '101', name: 'Wireless Headphones', price: 99.99, stock: 5, category: 'Electronics' },
  { id: '102', name: 'Smartphone', price: 599.99, stock: 10, category: 'Electronics' },
  { id: '103', name: 'Leather Wallet', price: 49.99, stock: 8, category: 'Accessories' },
  { id: '104', name: 'Laptop Sleeve', price: 29.99, stock: 12, category: 'Accessories' },
  { id: '105', name: 'Bluetooth Speaker', price: 79.99, stock: 3, category: 'Electronics' },
  { id: '106', name: 'Desk Lamp', price: 39.99, stock: 7, category: 'Accessories' }
];

// Render products on storefront
function renderProducts() {
  const grid = document.querySelector('.product-grid');
  if (!grid) return;

  grid.innerHTML = '';

  products.forEach(p => {
    const card = document.createElement('article');
    card.className = 'product-card';
    card.tabIndex = 0;
    card.dataset.id = p.id;
    card.dataset.stock = String(p.stock);

    card.innerHTML = `
      <img src="https://placehold.co/300x140" alt="${p.name}" />
      <h3>${p.name}</h3>
      <p class="category">${p.category}</p>
      <p class="price">$${p.price.toFixed(2)}</p>
      <button class="btn add-to-cart" ${p.stock === 0 ? 'disabled' : ''} aria-label="Add ${p.name} to cart">
        Add to Cart
      </button>
    `;

    grid.appendChild(card);
  });
}

// Update cart display
function updateCartDisplay() {
  const ul = document.querySelector('.cart-items');
  if (!ul) return;

  ul.innerHTML = '';
  let subtotal = 0;

  Object.values(cart).forEach(item => {
    subtotal += item.qty * item.price;

    const li = document.createElement('li');
    li.className = 'cart-item';
    li.dataset.productId = item.id;
    li.innerHTML = `
      <span class="item-name">${item.name}</span>
      <input type="number" min="1" max="${item.stock}" value="${item.qty}" aria-label="Quantity for ${item.name}" />
      <span class="item-price">$${(item.price * item.qty).toFixed(2)}</span>
      <button class="remove-item" aria-label="Remove ${item.name}">×</button>
    `;

    ul.appendChild(li);
  });

  const subtotalEl = document.getElementById('cart-subtotal');
  if (subtotalEl) subtotalEl.textContent = `$${subtotal.toFixed(2)}`;

  const countEl = document.getElementById('cart-count');
  if (countEl) countEl.textContent = String(Object.keys(cart).length);
}

// Switch visible page
function switchPage(targetId) {
  pages.forEach(p => {
    if (p.id === targetId) {
      p.classList.remove('hidden');
      p.focus();
    } else {
      p.classList.add('hidden');
    }
  });

  navLinks.forEach(link => {
    if ((link.dataset.page || '') === targetId) {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });

  // Close mobile menu
  if (navLinksContainer) navLinksContainer.classList.add('hidden');
  if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
}

// Event listeners: navigation
navLinks.forEach(link => {
  link.addEventListener('click', e => {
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

// Add to cart (delegated)
document.body.addEventListener('click', e => {
  const btn = e.target;
  if (!btn.classList || !btn.classList.contains('add-to-cart')) return;

  const card = btn.closest('.product-card');
  if (!card) return;

  const id = card.dataset.id;
  const product = products.find(p => p.id === id);
  if (!product) return;

  if ((cart[id]?.qty || 0) + 1 > product.stock) {
    alert('Exceeds available stock');
    return;
  }

  cart[id] = {
    id,
    name: product.name,
    price: product.price,
    qty: (cart[id]?.qty || 0) + 1,
    stock: product.stock
  };

  updateCartDisplay();
});

// Cart quantity changes (delegated)
const cartItemsEl = document.querySelector('.cart-items');
if (cartItemsEl) {
  cartItemsEl.addEventListener('input', e => {
    const input = e.target;
    if (!input.matches('input[type="number"]')) return;

    const li = input.closest('.cart-item');
    if (!li) return;

    const id = li.dataset.productId;
    let val = parseInt(input.value, 10);
    if (Number.isNaN(val) || val < 1) val = 1;

    if (val > cart[id].stock) {
      alert('Exceeds available stock');
      val = cart[id].stock;
      input.value = String(val);
    }

    cart[id].qty = val;
    updateCartDisplay();
  });

  cartItemsEl.addEventListener('click', e => {
    if (!e.target.classList || !e.target.classList.contains('remove-item')) return;
    const li = e.target.closest('.cart-item');
    if (!li) return;
    const id = li.dataset.productId;
    delete cart[id];
    updateCartDisplay();
  });
}

// Proceed to checkout
const proceedBtn = document.getElementById('proceed-checkout');
if (proceedBtn) {
  proceedBtn.addEventListener('click', () => switchPage('checkout'));
}

// Checkout form submission (stub)
const checkoutForm = document.getElementById('checkout-form');
if (checkoutForm) {
  checkoutForm.addEventListener('submit', e => {
    e.preventDefault();
    alert('Order placed! (stub)');
    cart = {};
    updateCartDisplay();
    switchPage('storefront');
  });
}

// Modal open/close
document.querySelectorAll('[data-open]').forEach(btn => {
  btn.addEventListener('click', () => {
    const modalId = btn.dataset.open;
    const modal = document.getElementById(modalId);
    if (!modal) return;
    modal.classList.remove('hidden');
    const focusable = modal.querySelector('input, button, select, textarea');
    if (focusable) focusable.focus();
  });
});

document.querySelectorAll('.modal-close').forEach(btn => {
  btn.addEventListener('click', () => {
    const modal = btn.closest('.modal');
    if (!modal) return;
    modal.classList.add('hidden');
  });
});

// Login/Register form stubs
const loginForm = document.getElementById('login-form');
if (loginForm) {
  loginForm.addEventListener('submit', e => {
    e.preventDefault();
    alert('Logged in! (stub)');
    const modal = document.getElementById('login-modal');
    if (modal) modal.classList.add('hidden');
  });
}

const registerForm = document.getElementById('register-form');
if (registerForm) {
  registerForm.addEventListener('submit', e => {
    e.preventDefault();
    alert('Account created! (stub)');
    const modal = document.getElementById('register-modal');
    if (modal) modal.classList.add('hidden');
  });
}

// Initialize app
renderProducts();
updateCartDisplay();
switchPage('storefront');

