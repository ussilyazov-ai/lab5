// Навигация 
const nav = document.querySelector('.nav-links');
const burger = document.querySelector('.hamburger');
if (burger && nav) {
  burger.addEventListener('click', () => nav.classList.toggle('open'));
}

// Индикация активного пункта
document.querySelectorAll('.nav-links a').forEach(a => {
  if (a.getAttribute('href') && location.pathname.endsWith(a.getAttribute('href'))) {
    a.classList.add('active');
  }
});

// Простой слайдер
const slides = document.querySelector('.slides');
if (slides) {
  let idx = 0;
  const dots = document.querySelectorAll('.slider-dots button');
  const move = (i) => {
    idx = i;
    slides.style.transform = `translateX(-${idx * 100}%)`;
    dots.forEach((d, k) => d.classList.toggle('active', k === idx));
  };
  dots.forEach((d, i) => d.addEventListener('click', () => move(i)));
  setInterval(() => move((idx + 1) % dots.length), 5000);
}

// Хранилище корзины
const cartKey = 'bakery_cart_v1';
const cart = {
  read() { return JSON.parse(localStorage.getItem(cartKey) || '[]'); },
  write(items) { localStorage.setItem(cartKey, JSON.stringify(items)); },
  add(item) {
    const items = this.read();
    const ex = items.find(p => p.product_id === item.product_id);
    if (ex) { ex.quantity += item.quantity; } else { items.push(item); }
    this.write(items);
  },
  remove(product_id) {
    const items = this.read().filter(p => p.product_id !== product_id);
    this.write(items);
  },
  clear() { this.write([]); }
};

// Базовый префикс проекта (например, '/Pekarnya') определяется по пути до '/frontend/'
const BASE = (() => {
  const idx = location.pathname.indexOf('/frontend/');
  if (idx >= 0) return location.pathname.slice(0, idx);
  return '';
})();

// Загрузка товаров
async function loadProducts(category) {
  const list = document.querySelector('#product-list');
  if (!list) return;
  list.innerHTML = '<p class="muted">Загрузка...</p>';
  const url = new URL(location.origin + BASE + '/backend/api/products.php');
  if (category) url.searchParams.set('category', category);
  const res = await fetch(url);
  const data = await res.json();
  list.innerHTML = '';
  data.data.forEach(p => {
    const div = document.createElement('div');
    div.className = 'card';
    div.innerHTML = `
      <img src="${BASE}/${p.image}" alt="${p.name}">
      <div class="card-body">
        <div class="row space">
          <strong>${p.name}</strong>
          <span class="price">${p.price.toFixed ? p.price.toFixed(2) : p.price} ₽</span>
        </div>
        <p class="muted">${p.description || ''}</p>
        <div class="row">
          <input type="number" min="1" value="1" aria-label="Количество">
          <button class="btn add">В корзину</button>
        </div>
      </div>`;
    const qty = div.querySelector('input');
    div.querySelector('.add').addEventListener('click', () => {
      cart.add({ product_id: p.id, quantity: parseInt(qty.value || '1', 10) });
      renderCartBadge();
    });
    list.appendChild(div);
  });
}

// Загрузка акций
async function loadPromotions() {
  const list = document.querySelector('#promo-list');
  if (!list) return;
  list.innerHTML = '<p class="muted">Загрузка...</p>';
  const res = await fetch(BASE + '/backend/api/promotions.php');
  const data = await res.json();
  list.innerHTML = '';
  data.data.forEach(p => {
    const div = document.createElement('div');
    div.className = 'card';
    div.innerHTML = `
      <img src="${BASE}/${p.image}" alt="${p.title}">
      <div class="card-body">
        <strong>${p.title}</strong>
        <p class="muted">${p.description || ''}</p>
        <div style="display: flex; gap: 8px; margin-top: 8px;">
          ${p.category ? `<span class="pill">${p.category}</span>` : ''}
          ${p.discount_percent ? `<span class="pill" style="background: var(--primary); color: white;">-${p.discount_percent}%</span>` : ''}
          <span class="pill">${p.start_date || ''} — ${p.end_date || ''}</span>
        </div>
      </div>`;
    list.appendChild(div);
  });
}

// Корзина на странице заказа
async function renderOrderPage() {
  const table = document.querySelector('#cart-table');
  if (!table) return;
  const items = cart.read();
  if (items.length === 0) {
    table.innerHTML = '<tr><td class="muted">Корзина пуста</td></tr>';
    document.querySelector('#order-total').textContent = '0.00';
    return;
  }
  // Получить цены из API, чтобы подсчитать сумму
  const res = await fetch(BASE + '/backend/api/products.php');
  const data = await res.json();
  const priceById = new Map(data.data.map(p => [p.id, parseFloat(p.price)]));

  let total = 0;
  table.innerHTML = '';
  for (const it of items) {
    const price = priceById.get(it.product_id) || 0;
    const line = price * it.quantity;
    total += line;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>#${it.product_id}</td>
      <td>${it.quantity}</td>
      <td>${price.toFixed(2)} ₽</td>
      <td>${line.toFixed(2)} ₽</td>
      <td><button class="btn subtle rm">Удалить</button></td>`;
    tr.querySelector('.rm').addEventListener('click', () => { cart.remove(it.product_id); renderOrderPage(); renderCartBadge(); });
    table.appendChild(tr);
  }
  document.querySelector('#order-total').textContent = total.toFixed(2);
}

function renderCartBadge() {
  const badge = document.querySelector('#cart-badge');
  if (!badge) return;
  const count = cart.read().reduce((s, i) => s + i.quantity, 0);
  badge.textContent = count > 0 ? String(count) : '';
}

// Отправка заказа
async function submitOrderForm(e) {
  e.preventDefault();
  const form = e.currentTarget;
  const items = cart.read();
  if (items.length === 0) return alert('Корзина пуста');
  const payload = {
    customer_name: form.name.value.trim(),
    email: form.email.value.trim(),
    phone: form.phone.value.trim(),
    address: form.delivery.value === 'delivery' ? form.address.value.trim() : '',
    items
  };
  // простые маски-проверки
  const emailOk = /.+@.+\..+/.test(payload.email);
  const phoneOk = /^[+0-9 ()-]{6,}$/.test(payload.phone);
  if (!payload.customer_name || !emailOk || !phoneOk) {
    alert('Проверьте корректность данных');
    return;
  }
  const res = await fetch(BASE + '/backend/api/order.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const data = await res.json();
  if (data.success) {
    cart.clear();
    renderCartBadge();
    alert(`Заказ оформлен! №${data.order_id}`);
    location.href = BASE + '/frontend/index.html';
  } else {
    alert(data.message || 'Ошибка оформления заказа');
  }
}


document.addEventListener('DOMContentLoaded', () => {
  console.log('DOM loaded, BASE:', BASE); // отладка
  renderCartBadge();
  updateAuthNav();
  if (document.querySelector('#product-list')) {
    const filter = document.querySelector('#category-filter');
    if (filter) filter.addEventListener('change', () => loadProducts(filter.value || undefined));
    loadProducts();
  }
  if (document.querySelector('#promo-list')) {
    loadPromotions();
  }
  if (document.querySelector('#cart-table')) {
    renderOrderPage();
    const form = document.querySelector('#order-form');
    if (form) form.addEventListener('submit', submitOrderForm);
    const deliverySelect = document.querySelector('select[name="delivery"]');
    const addressWrap = document.querySelector('#address-wrap');
    if (deliverySelect && addressWrap) {
      const toggle = () => addressWrap.classList.toggle('hidden', deliverySelect.value !== 'delivery');
      deliverySelect.addEventListener('change', toggle);
      toggle();
    }
    const fillBtn = document.querySelector('#fill-from-profile');
    if (fillBtn) {
      fillBtn.addEventListener('click', async () => {
        try {
          const me = await (await fetch(BASE + '/backend/api/auth_me.php', { credentials: 'same-origin', cache: 'no-store' })).json();
          if (!me.authenticated) { alert('Сначала войдите в аккаунт'); return; }
          const profRes = await fetch(BASE + '/backend/api/account_profile.php', { credentials: 'same-origin', cache: 'no-store' });
          const prof = await profRes.json();
          if (!prof.success) { alert('Не удалось получить профиль'); return; }
          form.name.value = (prof.data && prof.data.full_name) || me.username || form.name.value;
          form.email.value = (prof.data && prof.data.email) || form.email.value;
          form.phone.value = (prof.data && prof.data.phone) || form.phone.value;
          alert('Данные подставлены');
        } catch (e) {
          alert('Ошибка подстановки данных');
        }
      });
    }
  }
});

// Динамическое меню: вход/кабинет/выход
async function updateAuthNav() {
  const navLinks = document.querySelector('.nav-links');
  if (!navLinks) return;
  try {
    const res = await fetch(BASE + '/backend/api/auth_me.php', { cache: 'no-store', credentials: 'same-origin' });
    const me = await res.json();
    console.log('Auth check:', me); // отладка
    // Удалить существующие элементы вход/кабинет/выход, чтобы не дублировать
    navLinks.querySelectorAll('a[data-auth-link]')?.forEach(a => a.remove());
    // Удалить статическую ссылку входа, если есть
    navLinks.querySelectorAll('a').forEach(a => {
      const href = a.getAttribute('href') || '';
      if (href.endsWith('login.html') || href === BASE + '/frontend/login.html' || href.endsWith('account.html') || href === BASE + '/frontend/account.html') {
        a.remove();
      }
    });
    if (me.authenticated) {
      const account = document.createElement('a');
      account.href = BASE + '/frontend/account.html';
      account.textContent = 'Кабинет';
      account.setAttribute('data-auth-link', '1');
      const logout = document.createElement('a');
      logout.href = '#';
      logout.textContent = 'Выйти';
      logout.setAttribute('data-auth-link', '1');
      logout.addEventListener('click', async (e) => {
        e.preventDefault();
        await fetch(BASE + '/backend/api/auth_logout.php', { cache: 'no-store', credentials: 'same-origin' });
        updateAuthNav();
        location.href = BASE + '/frontend/index.html';
      });
      navLinks.appendChild(account);
      navLinks.appendChild(logout);
    } else {
      const login = document.createElement('a');
      login.href = BASE + '/frontend/login.html';
      login.textContent = 'Вход';
      login.setAttribute('data-auth-link', '1');
      navLinks.appendChild(login);
    }
  } catch (e) {
    console.error('Auth nav error:', e); // отладка
  }
}


