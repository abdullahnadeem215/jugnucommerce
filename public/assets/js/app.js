import { money, primeCsrf, request, updateCsrf } from './api.js';
import { mountJugnu } from './jugnu.js';

const main = document.querySelector('#main');
const state = { user: null, categories: [], cart: [], products: [], order: null };
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);
const image = (url, alt, cls = '') => `<img class="${cls}" src="${escapeHtml(url)}" alt="${escapeHtml(alt)}" width="640" height="800" loading="lazy" decoding="async">`;
const icon = name => `<svg class="icon" aria-hidden="true"><use href="/assets/img/icons.svg#icon-${name}"></use></svg>`;
const productCard = product => `
  <article class="product-card">
    <a class="product-image" href="/product/${Number(product.id)}" aria-label="View ${escapeHtml(product.name)}">${image(product.image_url, product.name)}</a>
    <div class="product-card-body">
      <span class="eyebrow">${escapeHtml(product.brand || product.category || 'Smart Commerce')}</span>
      <a class="product-name" href="/product/${Number(product.id)}">${escapeHtml(product.name)}</a>
      <div class="product-card-bottom"><strong>${money(product.price)}</strong><span class="${Number(product.stock) > 0 ? 'stock-in' : 'stock-out'}">${Number(product.stock) > 0 ? 'In stock' : 'Out of stock'}</span></div>
      <button class="button button-small button-outline add-cart" data-product-id="${Number(product.id)}" ${Number(product.stock) < 1 ? 'disabled' : ''}>${icon('bag')} Add to cart</button>
    </div>
  </article>`;

document.querySelector('#year').textContent = String(new Date().getFullYear());
document.addEventListener('error', event => {
  const failedImage = event.target;
  if (failedImage instanceof HTMLImageElement && !failedImage.dataset.fallback) {
    failedImage.dataset.fallback = 'true';
    failedImage.src = '/assets/img/product-placeholder.svg';
  }
}, true);
mountJugnu({
  request,
  addToCart: id => addToCart(id),
  navigate: path => navigate(path),
  user: () => state.user,
  toast
});

function toast(message, type = 'success') {
  const region = document.querySelector('#toast-region');
  const node = document.createElement('div');
  node.className = `toast toast-${type}`;
  node.setAttribute('role', type === 'error' ? 'alert' : 'status');
  node.textContent = message;
  region.append(node);
  window.setTimeout(() => node.remove(), 3500);
}

function navigate(path) {
  if (path === window.location.pathname + window.location.search) return;
  window.history.pushState({}, '', path);
  renderRoute();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function initialize() {
  const results = await Promise.allSettled([
    primeCsrf(),
    request('/api/auth/me'),
    request('/api/categories'),
    request('/api/cart')
  ]);
  if (results[1].status === 'fulfilled') state.user = results[1].value.user;
  if (results[2].status === 'fulfilled') state.categories = results[2].value.data;
  if (results[3].status === 'fulfilled') state.cart = results[3].value.data;
  renderHeader();
  renderRoute();
}

function renderHeader() {
  const nav = document.querySelector('#category-nav');
  nav.innerHTML = state.categories.map(category => `<a href="/category/${encodeURIComponent(category.slug)}">${escapeHtml(category.name)}</a>`).join('');
  const count = state.cart.reduce((sum, item) => sum + Number(item.quantity), 0);
  document.querySelector('#cart-count').textContent = String(count);
  document.querySelector('.cart-link')?.setAttribute('aria-label', `Cart, ${count} item${count === 1 ? '' : 's'}`);
}

async function refreshCart() {
  const result = await request('/api/cart');
  state.cart = result.data;
  renderHeader();
}

async function addToCart(id) {
  try {
    const activeButton = document.querySelector(`.add-cart[data-product-id="${Number(id)}"]`);
    const quantity = Math.max(1, Number(document.querySelector('#detail-quantity')?.value || activeButton?.dataset.quantity || 1));
    await request('/api/cart/items', { method: 'POST', body: { product_id: Number(id), quantity } });
    await refreshCart();
    toast('Added to your cart.');
  } catch (error) {
    toast(error.message, 'error');
  }
}

async function renderRoute() {
  const path = window.location.pathname;
  document.body.dataset.page = path;
  renderSkeleton();
  try {
    if (path === '/') return await renderHome();
    if (path === '/products' || path.startsWith('/category/')) return await renderListing(path);
    if (/^\/product\/\d+$/.test(path)) return await renderProduct(Number(path.split('/')[2]));
    if (path === '/cart') return await renderCart();
    if (path === '/checkout') return await renderCheckout();
    if (path === '/orders') return await renderOrders();
    if (/^\/orders\/\d+$/.test(path)) return await renderOrder(Number(path.split('/')[2]));
    if (/^\/order-confirmation\/\d+$/.test(path)) return await renderConfirmation(Number(path.split('/')[2]));
    if (path === '/login' || path === '/register') return renderAuth(path === '/register');
    if (path === '/profile') return renderProfile();
    if (path === '/admin') return await renderAdmin();
    renderNotFound();
  } catch (error) {
    renderFailure(error.message);
  }
}

async function renderHome() {
  const response = await request('/api/products?sort=newest&limit=8');
  state.products = response.data;
  main.innerHTML = `
    <section class="hero">
      <div class="hero-copy"><span class="eyebrow">Good things, thoughtfully picked</span><h1>Find your<br><em>everyday.</em></h1>
      <p>Useful tech, feel-good home finds and more — all in one place, at prices that make sense.</p>
      <div class="hero-actions"><a class="button button-accent" href="/products">Explore the collection ${icon('arrow')}</a><a class="button button-hero-secondary" href="/category/phones">Shop phones</a></div>
      <div class="hero-note"><span class="hero-dot"></span>Free delivery on orders over Rs 5,000</div></div>
      <div class="hero-art"><div class="hero-shape"></div>${image('/assets/img/hero-workspace.svg', 'Illustrated laptop and leafy workspace', 'hero-image')}<span class="hero-tag">Make space for good finds</span></div>
    </section>
    <section class="value-props" aria-label="Shopping details">
      <div class="value-prop"><span class="value-prop-icon">${icon('truck')}</span><span><strong>Careful delivery</strong><small>Free over Rs 5,000</small></span></div>
      <div class="value-prop"><span class="value-prop-icon">${icon('shield')}</span><span><strong>Secure checkout</strong><small>Protected account flow</small></span></div>
      <div class="value-prop"><span class="value-prop-icon">${icon('package')}</span><span><strong>Clear product details</strong><small>Specs and stock up front</small></span></div>
      <div class="value-prop"><span class="value-prop-icon">${icon('spark')}</span><span><strong>Shopping help</strong><small>Ask Jugnu anytime</small></span></div>
    </section>
    <section class="section category-section"><div class="section-heading"><div><span class="eyebrow">Browse your way</span><h2>Shop by category</h2></div><a class="text-link" href="/products">View everything <span>→</span></a></div>
      <div class="category-grid">${state.categories.map((cat, index) => `<a class="category-tile tile-${index % 4}" href="/category/${encodeURIComponent(cat.slug)}"><span class="category-icon" aria-hidden="true">${icon(['package','home','star','clock'][index % 4])}</span><strong>${escapeHtml(cat.name)}</strong><span class="category-arrow">${icon('arrow')}</span></a>`).join('')}</div>
    </section>
    <section class="section featured-section"><div class="section-heading"><div><span class="eyebrow">Fresh on the shelves</span><h2>Featured finds</h2></div><a class="text-link" href="/products">See all products <span>→</span></a></div>
      <div class="product-grid product-rail">${state.products.slice(0, 4).map(productCard).join('')}</div></section>
    <section class="promise-banner"><span class="promise-mark">${icon('spark')}</span><div><span class="eyebrow">Shopping should feel simple</span><h2>Good picks. No guesswork.</h2><p>Clear prices, helpful details, and a real person’s care in every order.</p></div><a class="button button-light" href="/products">Find your next favorite</a></section>
    <div class="brand-strip" aria-label="Brands in the collection"><span class="brand-strip-label">A few names you’ll find</span>${[...new Set(state.products.map(product => product.brand).filter(Boolean))].slice(0, 5).map(brand => `<span class="brand-strip-name">${escapeHtml(brand)}</span>`).join('')}</div>
    ${state.products.length > 4 ? `<section class="section featured-section"><div class="section-heading"><div><span class="eyebrow">More to explore</span><h2>Little upgrades, big delight</h2></div><a class="text-link" href="/products">Browse all ${icon('arrow')}</a></div><div class="product-grid product-rail">${state.products.slice(4, 8).map(productCard).join('')}</div></section>` : ''}`;
}

async function renderListing(path) {
  const params = new URLSearchParams(window.location.search);
  let categoryId = params.get('category') || '';
  if (path.startsWith('/category/')) {
    const slug = decodeURIComponent(path.slice('/category/'.length));
    const category = state.categories.find(item => item.slug === slug);
    categoryId = category ? String(category.id) : '';
  }
  const query = params.get('q') || '';
  const queryArgs = new URLSearchParams({ q: query, sort: params.get('sort') || 'newest', page: params.get('page') || '1', limit: '12' });
  if (categoryId) queryArgs.set('category', categoryId);
  if (params.get('min_price')) queryArgs.set('min_price', params.get('min_price'));
  if (params.get('max_price')) queryArgs.set('max_price', params.get('max_price'));
  const [response, categoryResponse] = await Promise.all([
    request('/api/products?' + queryArgs.toString()),
    request('/api/categories')
  ]);
  state.products = response.data;
  const activeCategory = categoryResponse.data.find(item => String(item.id) === categoryId);
  const pageHref = page => {
    const pageArgs = new URLSearchParams(queryArgs);
    pageArgs.set('page', String(page));
    return `?${pageArgs}`;
  };
  const clearFilterHref = key => {
    const filterArgs = new URLSearchParams(queryArgs);
    filterArgs.delete(key);
    filterArgs.delete('page');
    return `/products?${filterArgs}`;
  };
  main.innerHTML = `<section class="page-wrap listing-page">
    <div class="breadcrumbs"><a href="/">Home</a><span>/</span><span>${escapeHtml(activeCategory?.name || 'All products')}</span></div>
    <div class="listing-title"><div><span class="eyebrow">${response.pagination.total} thoughtful finds</span><h1>${escapeHtml(activeCategory?.name || (query ? `Results for “${query}”` : 'Shop all products'))}</h1></div><label class="sort-control">Sort by <select id="sort-products"><option value="newest">Newest</option><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="name">Name</option></select></label></div>
    <button class="filter-toggle" id="filter-toggle" type="button" aria-expanded="false" aria-controls="filter-panel">${icon('menu')} Filters</button>
    <div class="listing-layout"><aside class="filter-panel" id="filter-panel"><h2>Filter finds</h2><label>Category<select id="filter-category"><option value="">All categories</option>${categoryResponse.data.map(item => `<option value="${Number(item.id)}" ${String(item.id) === categoryId ? 'selected' : ''}>${escapeHtml(item.name)}</option>`).join('')}</select></label><div class="filter-price"><label>Min price<input id="min-price" type="number" min="0" value="${escapeHtml(params.get('min_price') || '')}" placeholder="Rs 0"></label><label>Max price<input id="max-price" type="number" min="0" value="${escapeHtml(params.get('max_price') || '')}" placeholder="No limit"></label></div><button class="button button-primary filter-apply" id="apply-filters">Apply filters</button><a class="filter-reset" href="/products">Clear filters</a></aside>
      <div class="listing-results">${query || params.has('min_price') || params.has('max_price') || activeCategory ? `<div class="active-filters">${query ? `<a class="filter-chip" href="${clearFilterHref('q')}">Search: ${escapeHtml(query)} <span aria-hidden="true">×</span></a>` : ''}${params.has('min_price') ? `<a class="filter-chip" href="${clearFilterHref('min_price')}">Min ${money(params.get('min_price'))} <span aria-hidden="true">×</span></a>` : ''}${params.has('max_price') ? `<a class="filter-chip" href="${clearFilterHref('max_price')}">Max ${money(params.get('max_price'))} <span aria-hidden="true">×</span></a>` : ''}${activeCategory ? `<a class="filter-chip" href="/products">Category: ${escapeHtml(activeCategory.name)} <span aria-hidden="true">×</span></a>` : ''}</div>` : ''}
      ${state.products.length ? `<div class="product-grid">${state.products.map(productCard).join('')}</div>` : `<div class="empty-state"><span class="empty-icon">${icon('search')}</span><h2>No matches just yet</h2><p>Try a different search or clear a filter to see more finds.</p><a class="button button-outline" href="/products">Browse all products</a></div>`}
      ${response.pagination.pages > 1 ? `<nav class="pagination" aria-label="Product pages">${Array.from({ length: response.pagination.pages }, (_, index) => index + 1).map(page => `<a class="${page === response.pagination.page ? 'active' : ''}" href="${pageHref(page)}" aria-current="${page === response.pagination.page ? 'page' : 'false'}">${page}</a>`).join('')}</nav>` : ''}</div></div></section>`;
  const sort = document.querySelector('#sort-products');
  sort.value = params.get('sort') || 'newest';
  sort.addEventListener('change', () => {
    params.set('sort', sort.value);
    params.set('page', '1');
    navigate(`${path}?${params}`);
  });
  document.querySelector('#filter-toggle').addEventListener('click', event => {
    const button = event.currentTarget;
    const open = button.getAttribute('aria-expanded') !== 'true';
    button.setAttribute('aria-expanded', String(open));
    document.querySelector('#filter-panel').classList.toggle('filter-panel-open', open);
  });
  document.querySelector('#apply-filters').addEventListener('click', () => {
    const next = new URLSearchParams({ sort: sort.value });
    const category = document.querySelector('#filter-category').value;
    const min = document.querySelector('#min-price').value;
    const max = document.querySelector('#max-price').value;
    if (query) next.set('q', query);
    if (category) next.set('category', category);
    if (min) next.set('min_price', min);
    if (max) next.set('max_price', max);
    navigate(`/products?${next}`);
  });
}

async function renderProduct(id) {
  const { data: product } = await request(`/api/products/${id}`);
  main.innerHTML = `<section class="page-wrap product-detail-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><a href="/products">Products</a><span>/</span><span>${escapeHtml(product.name)}</span></div>
    <div class="product-detail"><div class="detail-image-wrap">${image(product.image_url, product.name, 'detail-image')}</div><div class="detail-copy"><span class="eyebrow">${escapeHtml(product.brand)} · ${escapeHtml(product.category)}</span><h1>${escapeHtml(product.name)}</h1><div class="detail-price">${money(product.price)}</div><p class="detail-description">${escapeHtml(product.description)}</p><p class="${Number(product.stock) > 0 ? 'stock-in' : 'stock-out'}">${Number(product.stock) > 0 ? `${Number(product.stock)} available` : 'Currently out of stock'}</p>
    ${Number(product.stock) > 0 ? `<div class="detail-purchase"><label for="detail-quantity">Quantity</label><div class="quantity-control"><button type="button" data-quantity-action="-1" aria-label="Decrease quantity">−</button><input id="detail-quantity" type="number" min="1" max="${Number(product.stock)}" value="1" aria-label="Quantity"><button type="button" data-quantity-action="1" aria-label="Increase quantity">+</button></div></div>` : ''}
    <div class="detail-actions"><button class="button button-primary add-cart" data-product-id="${Number(product.id)}" ${Number(product.stock) < 1 ? 'disabled' : ''}>${icon('bag')} Add to cart</button><a class="button button-outline" href="/cart">View cart</a></div>
    <div class="detail-meta"><span>${icon('shield')} Secure checkout</span><span>${icon('truck')} Careful delivery</span></div></div></div>
    <section class="detail-section">
      <div class="detail-tabs" role="tablist" aria-label="Product information">
        <button class="detail-tab" type="button" id="tab-description" role="tab" aria-selected="true" aria-controls="panel-description">Description</button>
        <button class="detail-tab" type="button" id="tab-specs" role="tab" aria-selected="false" aria-controls="panel-specs" tabindex="-1">Specifications</button>
        <button class="detail-tab" type="button" id="tab-reviews" role="tab" aria-selected="false" aria-controls="panel-reviews" tabindex="-1">Reviews (${product.reviews.length})</button>
      </div>
      <div class="detail-panel" id="panel-description" role="tabpanel" aria-labelledby="tab-description"><p>${escapeHtml(product.description)}</p></div>
      <div class="detail-panel" id="panel-specs" role="tabpanel" aria-labelledby="tab-specs" hidden><dl class="spec-list">${Object.entries(product.specs || {}).map(([key, value]) => `<div><dt>${escapeHtml(key.replaceAll('_', ' '))}</dt><dd>${escapeHtml(value)}</dd></div>`).join('') || '<div><dt>Specifications</dt><dd>Details are not available for this product.</dd></div>'}</dl></div>
      <div class="detail-panel" id="panel-reviews" role="tabpanel" aria-labelledby="tab-reviews" hidden>${product.reviews.length ? product.reviews.map(review => `<article class="review-card"><div class="review-top"><strong>${escapeHtml(review.name)}</strong><span aria-label="${Number(review.rating)} out of 5 stars">${'★'.repeat(Number(review.rating))}${'☆'.repeat(5 - Number(review.rating))}</span></div><p>${escapeHtml(review.body)}</p></article>`).join('') : '<div class="empty-inline">No reviews yet.</div>'}</div>
    </section></section>`;
}

async function renderCart() {
  await refreshCart();
  if (state.cart.length === 0) {
    main.innerHTML = `<section class="page-wrap"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><span>Cart</span></div><div class="empty-state cart-empty"><span class="empty-icon">◌</span><h1>Your cart is taking a breather</h1><p>There’s nothing here yet. Let’s find something you’ll love.</p><a class="button button-primary" href="/products">Browse products</a></div></section>`;
    return;
  }
  const total = state.cart.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);
  main.innerHTML = `<section class="page-wrap cart-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><span>Cart</span></div><div class="page-heading"><div><span class="eyebrow">${state.cart.length} item type${state.cart.length === 1 ? '' : 's'}</span><h1>Your cart</h1></div><button id="clear-cart" class="text-button">Clear cart</button></div><div class="cart-layout"><div class="cart-lines">${state.cart.map(item => `<article class="cart-line"><a class="cart-thumb" href="/product/${Number(item.id)}">${image(item.image_url, item.name)}</a><div class="cart-info"><a href="/product/${Number(item.id)}"><strong>${escapeHtml(item.name)}</strong></a><span>${escapeHtml(item.brand)}</span><strong>${money(item.price)}</strong></div><div class="quantity-control"><button data-cart-action="decrease" data-product-id="${Number(item.id)}" aria-label="Decrease quantity">−</button><span>${Number(item.quantity)}</span><button data-cart-action="increase" data-product-id="${Number(item.id)}" aria-label="Increase quantity">+</button></div><button class="remove-item" data-cart-action="remove" data-product-id="${Number(item.id)}" aria-label="Remove ${escapeHtml(item.name)}">×</button></article>`).join('')}</div><aside class="order-summary"><h2>Order summary</h2><div class="summary-row"><span>Subtotal</span><strong>${money(total)}</strong></div><div class="summary-row"><span>Delivery</span><span>${total >= 5000 ? 'Complimentary' : 'Calculated at checkout'}</span></div><div class="summary-total"><span>Total</span><strong>${money(total)}</strong></div><a class="button button-primary button-full" href="/checkout">Continue to checkout</a><p class="summary-note">Taxes, if applicable, are included in displayed prices.</p></aside></div></section>`;
}

async function renderCheckout() {
  await refreshCart();
  if (!state.user) {
    main.innerHTML = `<section class="page-wrap"><div class="empty-state"><span class="eyebrow">One quick step</span><h1>Sign in to complete your order</h1><p>Your cart will be waiting when you return.</p><a class="button button-primary" href="/login">Sign in</a></div></section>`;
    return;
  }
  if (state.cart.length === 0) return navigate('/cart');
  const total = state.cart.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);
  main.innerHTML = `<section class="page-wrap checkout-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><a href="/cart">Cart</a><span>/</span><span>Checkout</span></div><div class="page-heading"><div><span class="eyebrow">Almost there</span><h1>Delivery & payment</h1></div></div>
    <ol class="checkout-steps" aria-label="Checkout progress"><li class="checkout-step" data-checkout-indicator="address" aria-current="step"><span class="checkout-step-number">1</span>Delivery</li><li class="checkout-step" data-checkout-indicator="payment"><span class="checkout-step-number">2</span>Payment</li><li class="checkout-step" data-checkout-indicator="review"><span class="checkout-step-number">3</span>Review</li></ol>
    <form id="checkout-form" class="checkout-layout" data-current-step="address"><div class="checkout-fields">
      <section class="form-card checkout-panel" data-checkout-panel="address"><h2>Where should we deliver?</h2><div class="form-grid"><label>Full name<input name="name" autocomplete="name" required value="${escapeHtml(state.user.name)}"></label><label>Phone number<input name="phone" type="tel" autocomplete="tel" required placeholder="03xx xxxxxxx"></label><label class="wide-field">Street address<input name="line1" autocomplete="street-address" required></label><label>City<input name="city" autocomplete="address-level2" required></label><label>Postal code<input name="postal_code" autocomplete="postal-code" required></label></div><button class="button button-primary" type="button" data-checkout-next>Continue to payment</button></section>
      <section class="form-card checkout-panel" data-checkout-panel="payment" hidden><h2>Choose payment</h2><label class="payment-choice"><input type="radio" name="payment_method" value="cod" checked><span><strong>Cash on Delivery</strong><small>Pay when your order arrives</small></span></label><label class="payment-choice"><input type="radio" name="payment_method" value="card"><span><strong>Mock card flow</strong><small>Demo authorization only — no real payment is made</small></span></label><p class="form-note">For your safety, this demo never asks for real card details.</p><div class="checkout-actions"><button class="button button-outline" type="button" data-checkout-back>Back</button><button class="button button-primary" type="button" data-checkout-next>Review order</button></div></section>
      <section class="form-card checkout-panel" data-checkout-panel="review" hidden><h2>Review delivery details</h2><div class="checkout-review"><p><strong>${escapeHtml(state.user.name)}</strong></p><p data-review-address></p><p data-review-payment>Cash on Delivery</p></div><p class="form-note">Your order total is <strong>${money(total)}</strong>. Please check the details before placing your order.</p><div class="checkout-actions"><button class="button button-outline" type="button" data-checkout-back>Back</button><button class="button button-primary" type="submit">Place order</button></div></section>
    </div><aside class="order-summary"><h2>Your order</h2>${state.cart.map(item => `<div class="summary-row"><span>${escapeHtml(item.name)} × ${Number(item.quantity)}</span><strong>${money(Number(item.price) * Number(item.quantity))}</strong></div>`).join('')}<div class="summary-total"><span>Total</span><strong>${money(total)}</strong></div><p class="summary-note">By placing your order, you agree to our delivery and returns policy.</p></aside></form></section>`;
  const form = document.querySelector('#checkout-form');
  const setStep = step => {
    form.dataset.currentStep = step;
    form.querySelectorAll('[data-checkout-panel]').forEach(panel => {
      panel.hidden = panel.dataset.checkoutPanel !== step;
    });
    form.querySelectorAll('[data-checkout-indicator]').forEach(indicator => {
      if (indicator.dataset.checkoutIndicator === step) indicator.setAttribute('aria-current', 'step');
      else indicator.removeAttribute('aria-current');
    });
    if (step === 'review') {
      const values = new FormData(form);
      form.querySelector('[data-review-address]').textContent = [values.get('line1'), values.get('city'), values.get('postal_code'), values.get('phone')].filter(Boolean).join(', ');
      form.querySelector('[data-review-payment]').textContent = values.get('payment_method') === 'cod' ? 'Cash on Delivery' : 'Mock card authorization';
    }
  };
  form.addEventListener('click', event => {
    if (event.target.closest('[data-checkout-next]')) {
      if (form.dataset.currentStep === 'address') {
        const addressFields = [...form.querySelectorAll('[data-checkout-panel="address"] input')];
        const invalid = addressFields.find(field => !field.checkValidity());
        if (invalid) {
          invalid.reportValidity();
          return;
        }
        setStep('payment');
      } else {
        setStep('review');
      }
    }
    if (event.target.closest('[data-checkout-back]')) {
      setStep(form.dataset.currentStep === 'review' ? 'payment' : 'address');
    }
  });
}

function renderAuth(register) {
  main.innerHTML = `<section class="auth-page"><div class="auth-illustration"><span class="auth-asterisk">✳</span><span class="eyebrow">Make room for good finds</span><h2>Your next favorite<br>is just around the corner.</h2><p>Sign in to see your orders, save your cart and make checkout a little quicker.</p></div><div class="auth-card"><span class="eyebrow">${register ? 'Join the neighborhood' : 'Welcome back'}</span><h1>${register ? 'Create your account' : 'Sign in'}</h1><p>${register ? 'A few details and you’re all set.' : 'Good to have you back.'}</p><form id="auth-form" data-mode="${register ? 'register' : 'login'}">${register ? '<label>Your name<input name="name" autocomplete="name" required minlength="2"></label>' : ''}<label>Email address<input name="email" type="email" autocomplete="email" required></label><label>Password<input name="password" type="password" autocomplete="${register ? 'new-password' : 'current-password'}" minlength="8" required></label><button class="button button-primary button-full" type="submit">${register ? 'Create account' : 'Sign in'}</button></form><p class="auth-switch">${register ? 'Already have an account?' : 'New around here?'} <a href="${register ? '/login' : '/register'}">${register ? 'Sign in' : 'Create an account'}</a></p><div class="demo-hint"><strong>Demo accounts</strong><span>ayesha@example.com · Demo123!</span><span>admin@example.com · Admin123!</span></div></div></section>`;
}

function renderProfile() {
  if (!state.user) return renderAuth(false);
  main.innerHTML = `<section class="page-wrap profile-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><span>Account</span></div><div class="page-heading"><div><span class="eyebrow">Your details</span><h1>Profile</h1></div><button id="logout" class="button button-outline">Sign out</button></div><div class="profile-card"><div class="profile-avatar">${escapeHtml(state.user.name.charAt(0).toUpperCase())}</div><div><h2>${escapeHtml(state.user.name)}</h2><p>${escapeHtml(state.user.email)}</p><span class="eyebrow">${state.user.role === 'admin' ? 'Store administrator' : 'Smart Commerce member'}</span></div></div><form id="profile-form" class="form-card profile-form"><h2>Update your name</h2><label>Display name<input name="name" required minlength="2" value="${escapeHtml(state.user.name)}"></label><button class="button button-primary" type="submit">Save changes</button></form><div class="profile-links"><a class="button button-outline" href="/orders">View your orders →</a>${state.user.role === 'admin' ? '<a class="button button-outline" href="/admin">Open admin panel →</a>' : ''}</div></section>`;
}

async function renderOrders() {
  if (!state.user) return renderAuth(false);
  const result = await request('/api/orders');
  main.innerHTML = `<section class="page-wrap orders-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><span>Orders</span></div><div class="page-heading"><div><span class="eyebrow">The good stuff is on its way</span><h1>Your orders</h1></div></div>${result.data.length ? `<div class="order-list">${result.data.map(order => `<a class="order-row" href="/orders/${Number(order.id)}"><span class="order-number">Order #${Number(order.id)}<small>${new Date(order.created_at).toLocaleDateString()}</small></span><span class="status-pill status-${escapeHtml(order.status)}">${escapeHtml(order.status)}</span><strong>${money(order.total)}</strong><span aria-hidden="true">→</span></a>`).join('')}</div>` : `<div class="empty-state"><span class="empty-icon">◷</span><h2>No orders just yet</h2><p>Your first good find is waiting.</p><a class="button button-primary" href="/products">Start exploring</a></div>`}</section>`;
}

async function renderOrder(id) {
  if (!state.user) return renderAuth(false);
  const { data: order } = await request(`/api/orders/${id}`);
  const items = typeof order.items === 'string' ? JSON.parse(order.items) : order.items;
  const address = typeof order.shipping_address === 'string' ? JSON.parse(order.shipping_address) : order.shipping_address;
  const stages = ['placed', 'packed', 'shipped', 'delivered'];
  const currentStage = stages.indexOf(order.status);
  const timeline = order.status === 'cancelled'
    ? '<li class="is-complete">Order cancelled</li>'
    : stages.map((stage, index) => `<li class="${index <= currentStage ? 'is-complete' : ''}">${stage[0].toUpperCase() + stage.slice(1)}</li>`).join('');
  main.innerHTML = `<section class="page-wrap order-detail-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><a href="/orders">Orders</a><span>/</span><span>Order #${Number(order.id)}</span></div><div class="page-heading"><div><span class="eyebrow">Placed ${new Date(order.created_at).toLocaleDateString()}</span><h1>Order #${Number(order.id)}</h1></div><span class="status-pill status-${escapeHtml(order.status)}">${escapeHtml(order.status)}</span></div><div class="order-detail-layout"><section class="form-card"><h2>Items in your order</h2>${items.map(item => `<div class="order-item">${image(item.image_url, item.name)}<span><strong>${escapeHtml(item.name)}</strong><small>Qty ${Number(item.quantity)}</small></span><strong>${money(Number(item.price) * Number(item.quantity))}</strong></div>`).join('')}<div class="summary-total"><span>Total</span><strong>${money(order.total)}</strong></div></section><aside class="form-card"><h2>Delivery details</h2><p>${escapeHtml(address.name)}<br>${escapeHtml(address.line1)}<br>${escapeHtml(address.city)} ${escapeHtml(address.postal_code)}<br>${escapeHtml(address.phone)}</p><hr><p><strong>Payment:</strong> ${order.payment_method === 'cod' ? 'Cash on Delivery' : 'Mock card authorization'}</p><p><strong>Status:</strong> ${escapeHtml(order.status)}</p><h2>Order progress</h2><ol class="tracking-timeline" aria-label="Order progress">${timeline}</ol></aside></div></section>`;
}

async function renderConfirmation(id) {
  try {
    const { data } = await request(`/api/orders/${id}`);
    const items = typeof data.items === 'string' ? JSON.parse(data.items) : data.items;
    main.innerHTML = `<section class="page-wrap"><div class="confirmation-card"><span class="confirmation-check">✓</span><span class="eyebrow">Nicely done</span><h1>Order placed</h1><p>Thanks, ${escapeHtml(state.user?.name || 'friend')}! Your order <strong>#${Number(data.id)}</strong> is confirmed. We’ll take good care of it.</p><div class="confirmation-total"><span>Order total</span><strong>${money(data.total)}</strong></div><div class="confirmation-actions"><a class="button button-primary" href="/orders/${Number(data.id)}">View order details</a><a class="button button-outline" href="/products">Keep browsing</a></div><ul class="confirmation-items">${items.map(item => `<li>${escapeHtml(item.name)} × ${Number(item.quantity)}</li>`).join('')}</ul></div></section>`;
  } catch (error) {
    renderFailure(error.message);
  }
}

async function renderAdmin() {
  if (!state.user) return renderAuth(false);
  if (state.user.role !== 'admin') {
    main.innerHTML = `<section class="page-wrap"><div class="empty-state"><h1>Access not available</h1><p>This area is for store administrators.</p><a class="button button-primary" href="/">Back to the store</a></div></section>`;
    return;
  }
  const [products, orders, categories] = await Promise.all([
    request('/api/admin/products'), request('/api/admin/orders'), request('/api/categories')
  ]);
  const stockCount = products.data.reduce((sum, item) => sum + Number(item.stock), 0);
  main.innerHTML = `<section class="page-wrap admin-page"><div class="breadcrumbs"><a href="/">Home</a><span>/</span><span>Admin</span></div><div class="page-heading"><div><span class="eyebrow">Store tools</span><h1>Admin panel</h1></div></div>
    <div class="admin-stats"><div class="admin-stat"><span>Products</span><strong>${products.data.length}</strong></div><div class="admin-stat"><span>Orders</span><strong>${orders.data.length}</strong></div><div class="admin-stat"><span>Units in stock</span><strong>${stockCount.toLocaleString()}</strong></div><div class="admin-stat"><span>Order value</span><strong>${money(orders.data.reduce((sum, order) => sum + Number(order.total), 0))}</strong></div></div>
    <div class="admin-columns"><form id="admin-product-form" class="form-card"><h2 id="admin-form-title">Add a product</h2><input type="hidden" name="id"><label>Product name<input name="name" required maxlength="180"></label><label>Brand<input name="brand" required maxlength="100"></label><label>Category<select name="category_id" required>${categories.data.map(cat => `<option value="${Number(cat.id)}">${escapeHtml(cat.name)}</option>`).join('')}</select></label><div class="form-grid"><label>Price (Rs)<input name="price" type="number" min="0" step="1" required></label><label>Stock<input name="stock" type="number" min="0" step="1" required></label></div><label>Image URL<input name="image_url" type="url" required></label><label>Description<textarea name="description" rows="3" required maxlength="5000"></textarea></label><label>Specs (JSON)<textarea name="specs" rows="3" placeholder='{"color":"Midnight"}'>{}</textarea></label><div class="button-row"><button class="button button-primary" type="submit">Save product</button><button class="button button-outline" id="reset-product-form" type="button">Reset</button></div></form><section class="form-card admin-table-wrap"><h2>Products (${products.data.length})</h2><div class="admin-table"><div class="admin-table-head"><span>Product</span><span>Price</span><span>Stock</span><span>Actions</span></div>${products.data.map(item => `<div class="admin-table-row"><span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.brand)} · ${item.active ? 'Active' : 'Hidden'}</small></span><span>${money(item.price)}</span><span>${Number(item.stock)}</span><span><button class="text-button admin-edit" data-id="${Number(item.id)}">Edit</button><button class="text-button danger admin-delete" data-id="${Number(item.id)}">Hide</button></span></div>`).join('')}</div></section></div><section class="form-card admin-orders"><h2>Recent orders (${orders.data.length})</h2><div class="admin-table"><div class="admin-table-head"><span>Order / customer</span><span>Total</span><span>Status</span><span>Update status</span></div>${orders.data.map(order => `<div class="admin-table-row"><span><strong>#${Number(order.id)} · ${escapeHtml(order.customer_name)}</strong><small>${escapeHtml(order.email)}</small></span><span>${money(order.total)}</span><span class="status-pill status-${escapeHtml(order.status)}">${escapeHtml(order.status)}</span><span><select class="admin-order-status" data-id="${Number(order.id)}">${['placed','packed','shipped','delivered','cancelled'].map(status => `<option value="${status}" ${status === order.status ? 'selected' : ''}>${status}</option>`).join('')}</select></span></div>`).join('')}</div></section></section>`;
  const productMap = new Map(products.data.map(item => [String(item.id), item]));
  document.querySelector('#admin-product-form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form).entries());
    const id = values.id;
    try {
      values.category_id = Number(values.category_id);
      values.price = Number(values.price);
      values.stock = Number(values.stock);
      values.specs = JSON.parse(values.specs || '{}');
      await request(id ? `/api/admin/products/${id}` : '/api/admin/products', { method: id ? 'PUT' : 'POST', body: values });
      toast('Product saved.');
      await renderAdmin();
    } catch (error) {
      toast(error instanceof SyntaxError ? 'Specs must be valid JSON.' : error.message, 'error');
    }
  });
  document.querySelector('#reset-product-form').addEventListener('click', () => {
    document.querySelector('#admin-product-form').reset();
    document.querySelector('[name="id"]').value = '';
    document.querySelector('#admin-form-title').textContent = 'Add a product';
  });
  document.querySelectorAll('.admin-edit').forEach(button => button.addEventListener('click', () => {
    const item = productMap.get(button.dataset.id);
    if (!item) return;
    const form = document.querySelector('#admin-product-form');
    for (const [key, value] of Object.entries(item)) {
      if (form.elements.namedItem(key)) form.elements.namedItem(key).value = key === 'specs' ? (typeof value === 'string' ? value : JSON.stringify(value)) : value;
    }
    form.elements.namedItem('id').value = item.id;
    document.querySelector('#admin-form-title').textContent = `Edit ${item.name}`;
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }));
  document.querySelectorAll('.admin-delete').forEach(button => button.addEventListener('click', async () => {
    if (!window.confirm('Hide this product from the storefront?')) return;
    try {
      await request(`/api/admin/products/${button.dataset.id}`, { method: 'DELETE' });
      toast('Product hidden.');
      await renderAdmin();
    } catch (error) {
      toast(error.message, 'error');
    }
  }));
  document.querySelectorAll('.admin-order-status').forEach(select => select.addEventListener('change', async () => {
    try {
      await request(`/api/admin/orders/${select.dataset.id}`, { method: 'PATCH', body: { status: select.value } });
      toast('Order status updated.');
    } catch (error) {
      toast(error.message, 'error');
      await renderAdmin();
    }
  }));
}

function renderNotFound() {
  main.innerHTML = `<section class="page-wrap"><div class="empty-state not-found"><span class="eyebrow">404 · wrong turn</span><h1>This page wandered off</h1><p>Let’s get you back to something good.</p><a class="button button-primary" href="/">Back home</a></div></section>`;
}

function renderSkeleton() {
  main.innerHTML = `<section class="page-wrap loading-page" aria-label="Loading page" aria-busy="true"><div class="skeleton skeleton-title"></div><div class="skeleton-grid">${Array.from({ length: 4 }, () => '<div class="skeleton-card"><div class="skeleton skeleton-image"></div><div class="skeleton skeleton-line"></div><div class="skeleton skeleton-line short"></div></div>').join('')}</div></section>`;
}

function renderFailure(message) {
  main.innerHTML = `<section class="page-wrap"><div class="empty-state error-state"><span class="empty-icon">!</span><h1>We hit a small snag</h1><p>${escapeHtml(message || 'The store could not load that right now.')}</p><button class="button button-primary" id="retry-page">Try again</button></div></section>`;
  document.querySelector('#retry-page')?.addEventListener('click', () => renderRoute());
}

document.addEventListener('click', async event => {
  const menuToggle = event.target.closest('#mobile-menu-toggle');
  if (menuToggle) {
    const nav = document.querySelector('#category-nav');
    const open = menuToggle.getAttribute('aria-expanded') !== 'true';
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Close shop menu' : 'Open shop menu');
    nav.classList.toggle('category-nav-open', open);
    return;
  }
  const tab = event.target.closest('.detail-tab');
  if (tab) {
    const tablist = tab.closest('[role="tablist"]');
    tablist.querySelectorAll('[role="tab"]').forEach(item => {
      const selected = item === tab;
      item.setAttribute('aria-selected', String(selected));
      item.tabIndex = selected ? 0 : -1;
      document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
    });
  }
  const quantityButton = event.target.closest('[data-quantity-action]');
  if (quantityButton) {
    const quantity = document.querySelector('#detail-quantity');
    const max = Number(quantity.max) || Number.MAX_SAFE_INTEGER;
    quantity.value = String(Math.max(1, Math.min(max, Number(quantity.value) + Number(quantityButton.dataset.quantityAction))));
    document.querySelector('.detail-copy .add-cart').dataset.quantity = quantity.value;
  }
  const anchor = event.target.closest('a[href]');
  if (anchor && anchor.origin === window.location.origin && !(anchor.hash && anchor.pathname === window.location.pathname && anchor.search === window.location.search) && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && anchor.target !== '_blank') {
    event.preventDefault();
    navigate(anchor.pathname + anchor.search + anchor.hash);
    const nav = document.querySelector('#category-nav');
    nav.classList.remove('category-nav-open');
    const menuButton = document.querySelector('#mobile-menu-toggle');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.setAttribute('aria-label', 'Open shop menu');
    return;
  }
  const addButton = event.target.closest('.add-cart');
  if (addButton) await addToCart(addButton.dataset.productId);
  if (event.target.closest('#clear-cart')) {
    try {
      await request('/api/cart/items', { method: 'DELETE' });
      await refreshCart();
      await renderCart();
      toast('Your cart is clear.');
    } catch (error) { toast(error.message, 'error'); }
  }
  const cartButton = event.target.closest('[data-cart-action]');
  if (cartButton) {
    const item = state.cart.find(entry => Number(entry.id) === Number(cartButton.dataset.productId));
    if (!item) return;
    const action = cartButton.dataset.cartAction;
    const quantity = action === 'remove' ? 0 : Number(item.quantity) + (action === 'increase' ? 1 : -1);
    try {
      await request('/api/cart/items', { method: 'PATCH', body: { product_id: Number(item.id), quantity } });
      await renderCart();
    } catch (error) { toast(error.message, 'error'); }
  }
  if (event.target.closest('#logout')) {
    try {
      await request('/api/auth/logout', { method: 'POST' });
      state.user = null;
      updateCsrf('');
      await primeCsrf();
      toast('You’re signed out.');
      navigate('/');
    } catch (error) { toast(error.message, 'error'); }
  }
});

document.addEventListener('keydown', event => {
  if (event.key === 'Escape') {
    const nav = document.querySelector('#category-nav');
    nav.classList.remove('category-nav-open');
    const menuButton = document.querySelector('#mobile-menu-toggle');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.setAttribute('aria-label', 'Open shop menu');
  }
  const tab = event.target.closest?.('.detail-tab');
  if (tab && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
    event.preventDefault();
    const tabs = [...tab.closest('[role="tablist"]').querySelectorAll('[role="tab"]')];
    const next = tabs[(tabs.indexOf(tab) + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
    next.focus();
    next.click();
  }
});

document.querySelector('#header-search').addEventListener('submit', event => {
  event.preventDefault();
  const query = new FormData(event.currentTarget).get('q').toString().trim();
  navigate('/products' + (query ? `?q=${encodeURIComponent(query)}` : ''));
});

document.addEventListener('submit', async event => {
  if (event.target.id === 'auth-form') {
    event.preventDefault();
    const form = event.target;
    const values = Object.fromEntries(new FormData(form).entries());
    try {
      const endpoint = form.dataset.mode === 'register' ? '/api/auth/register' : '/api/auth/login';
      const result = await request(endpoint, { method: 'POST', body: values });
      state.user = result.user;
      updateCsrf(result.csrfToken);
      await refreshCart();
      toast(`Welcome${state.user.name ? `, ${state.user.name.split(' ')[0]}` : ''}!`);
      navigate(state.user.role === 'admin' ? '/admin' : '/profile');
    } catch (error) { toast(error.message, 'error'); }
  }
  if (event.target.id === 'checkout-form') {
    event.preventDefault();
    if (event.target.dataset.currentStep !== 'review') {
      if (event.target.dataset.currentStep === 'address') {
        event.target.querySelector('[data-checkout-next]').click();
      } else {
        event.target.querySelector('[data-checkout-panel="payment"] [data-checkout-next]').click();
      }
      return;
    }
    const values = Object.fromEntries(new FormData(event.target).entries());
    const { name, line1, city, postal_code, phone, payment_method } = values;
    try {
      const result = await request('/api/checkout', { method: 'POST', body: { address: { name, line1, city, postal_code, phone }, payment_method } });
      await refreshCart();
      navigate(`/order-confirmation/${Number(result.order.id)}`);
    } catch (error) { toast(error.message, 'error'); }
  }
  if (event.target.id === 'profile-form') {
    event.preventDefault();
    try {
      const result = await request('/api/auth/profile', { method: 'PUT', body: Object.fromEntries(new FormData(event.target).entries()) });
      state.user = result.user;
      toast('Your profile is updated.');
      await renderProfile();
    } catch (error) { toast(error.message, 'error'); }
  }
});

window.addEventListener('popstate', renderRoute);
initialize().catch(error => renderFailure(error.message));
