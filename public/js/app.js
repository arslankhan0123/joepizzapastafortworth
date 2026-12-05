(function () {
  const R = window.RESTAURANT.routes;
  const token = document.querySelector('meta[name="csrf-token"]').content;
  const $ = (id) => document.getElementById(id);
  const cartEl = $('cart');
  let addrTimer;

  async function api(url, method = 'GET', body) {
    const res = await fetch(url, {
      method,
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || 'Something went wrong. Please try again.');
    return data;
  }

  function showError(msg) {
    const el = $('cart-error');
    el.textContent = msg || '';
    el.hidden = !msg;
  }

  function render(c) {
    $('cart-count').textContent = c.count;
    $('cart-estimate').textContent = (c.mode === 'delivery' ? 'Delivery' : 'Pickup') + ' estimate: ' + c.estimate;
    document.querySelectorAll('.mode-toggle button').forEach((b) => b.classList.toggle('active', b.dataset.mode === c.mode));
    $('address-field').hidden = c.mode !== 'delivery';
    if (document.activeElement !== $('cart-address')) $('cart-address').value = c.address || '';

    const ul = $('cart-lines');
    ul.replaceChildren();
    c.lines.forEach((l) => {
      const li = document.createElement('li');
      const name = document.createElement('span');
      name.textContent = l.name;
      const total = document.createElement('span');
      total.textContent = l.line;
      const qty = document.createElement('span');
      qty.className = 'qty';
      [['-', l.quantity - 1], [String(l.quantity), null], ['+', l.quantity + 1]].forEach(([label, q]) => {
        if (q === null) { const s = document.createElement('span'); s.textContent = label; qty.append(s); return; }
        const b = document.createElement('button');
        b.type = 'button'; b.textContent = label; b.setAttribute('aria-label', label === '+' ? 'Increase' : 'Decrease');
        b.addEventListener('click', () => update(l.id, q));
        qty.append(b);
      });
      li.append(name, total, qty);
      if (!l.available) { const w = document.createElement('em'); w.className = 'error'; w.textContent = l.reason; li.append(w); }
      ul.append(li);
    });

    $('cart-empty').hidden = c.count > 0;
    $('t-subtotal').textContent = c.subtotal;
    $('t-discount').textContent = '-' + c.discount;
    $('t-tax').textContent = c.tax;
    $('t-fee').textContent = c.fee;
    $('row-fee').hidden = c.fee_cents === 0;
    $('t-total').textContent = c.total;
    $('checkout-btn').setAttribute('aria-disabled', c.count === 0 ? 'true' : 'false');
  }

  async function run(fn) {
    try { showError(''); render(await fn()); } catch (e) { showError(e.message); cartEl.classList.contains('open') || cartEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
  }
  const update = (id, q) => run(() => api(R.items + '/' + id, 'PATCH', { quantity: q }));

  document.querySelectorAll('.add-btn').forEach((b) =>
    b.addEventListener('click', () => run(() => api(R.add, 'POST', { menu_item_id: Number(b.dataset.id) })))
  );
  document.querySelectorAll('.mode-toggle button').forEach((b) =>
    b.addEventListener('click', () => run(() => api(R.prefs, 'PUT', { mode: b.dataset.mode })))
  );
  $('cart-address').addEventListener('input', (e) => {
    clearTimeout(addrTimer);
    addrTimer = setTimeout(() => api(R.prefs, 'PUT', { address: e.target.value }).catch(() => {}), 500);
  });

  $('cart-toggle').addEventListener('click', () => cartEl.classList.add('open'));
  $('cart-close').addEventListener('click', () => cartEl.classList.remove('open'));
  $('start-order').addEventListener('click', () => {
    if (window.matchMedia('(max-width: 860px)').matches) cartEl.classList.add('open');
    else document.getElementById('menu').scrollIntoView({ behavior: 'smooth' });
  });

  const nav = $('main-nav'), toggle = document.querySelector('.menu-toggle');
  toggle.addEventListener('click', () => toggle.setAttribute('aria-expanded', nav.classList.toggle('open')));
  nav.addEventListener('click', () => { nav.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); });

  $('checkout-btn').addEventListener('click', (e) => {
    if (e.currentTarget.getAttribute('aria-disabled') === 'true') e.preventDefault();
  });

  const clock = $('fw-clock');
  if (clock) {
    const fmt = new Intl.DateTimeFormat('en-US', { timeZone: window.RESTAURANT.tz, hour: 'numeric', minute: '2-digit', timeZoneName: 'short' });
    const tick = () => { clock.textContent = fmt.format(new Date()); };
    tick();
    setInterval(tick, 15000);
  }

  run(() => api(R.cart));
})();
