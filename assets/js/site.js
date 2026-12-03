/* KARNIK storefront — no dependencies */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const DATA = JSON.parse($('#kn-data')?.textContent || '{}');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fa = (s) => String(s).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
  const money = (n) => fa(Math.round(n).toLocaleString('en-US').replace(/,/g, '٬'));
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const icon = (n) => `<svg class="ic" aria-hidden="true"><use href="#i-${n}"/></svg>`;
  const art = (n) => `<svg class="art" viewBox="0 0 200 200" aria-hidden="true"><use href="#a-${['plug', 'brake', 'wire', 'filter'].includes(n) ? n : 'part'}"/></svg>`;
  const thumb = (l) => (l.image ? `<img src="${esc(l.image)}" alt="" loading="lazy">` : art(l.icon));

  async function api(path, body) {
    const res = await fetch(path, {
      method: body ? 'POST' : 'GET',
      headers: body ? { 'Content-Type': 'application/json', 'X-CSRF': DATA.csrf, Accept: 'application/json' } : { Accept: 'application/json' },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin',
    });
    const json = await res.json().catch(() => ({ ok: false, error: 'پاسخ نامعتبر از سرور' }));
    if (!res.ok && json.ok !== false) json.ok = false;
    return json;
  }

  /* ---------- cart (localStorage) ---------- */
  const KEY = 'kn_cart';
  const cart = {
    get() {
      try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; }
    },
    set(items) {
      try { localStorage.setItem(KEY, JSON.stringify(items.filter((i) => i.qty > 0))); } catch {}
      renderCount(true);
    },
    add(id, qty = 1) {
      const items = cart.get();
      const it = items.find((i) => i.id === id);
      if (it) it.qty = Math.min(999, it.qty + qty); else items.push({ id, qty });
      cart.set(items);
    },
    qty(id, qty) { cart.set(cart.get().map((i) => (i.id === id ? { ...i, qty } : i))); },
    remove(id) { cart.set(cart.get().filter((i) => i.id !== id)); },
    count() { return cart.get().reduce((s, i) => s + i.qty, 0); },
  };
  function renderCount(bump) {
    const n = cart.count();
    $$('[data-cart-count]').forEach((el) => {
      el.textContent = fa(n > 99 ? '99+' : n);
      el.hidden = n === 0;
      if (bump && !reduce) { el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); }
    });
  }
  renderCount(false);
  addEventListener('storage', (e) => e.key === KEY && renderCount(false));

  /* ---------- toasts ---------- */
  function toast(html, ms = 3200) {
    const box = $('[data-toasts]');
    if (!box) return;
    const t = document.createElement('div');
    t.className = 'toast';
    t.innerHTML = html;
    box.append(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, ms);
  }

  function flyToCart(from) {
    if (reduce) return;
    const target = $$('.cart-btn, .tabbar a[href="/cart"]').find((el) => el.offsetParent !== null);
    if (!target) return;
    const a = from.getBoundingClientRect(), b = target.getBoundingClientRect();
    const dot = document.createElement('i');
    dot.className = 'fly';
    dot.style.left = `${a.left + a.width / 2 - 22}px`;
    dot.style.top = `${a.top + a.height / 2 - 22}px`;
    document.body.append(dot);
    const dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    dot.animate([
      { transform: 'translate(0,0) scale(1)', opacity: 1 },
      { transform: `translate(${dx * 0.5}px,${dy * 0.5 - 80}px) scale(.8)`, opacity: 1, offset: 0.55 },
      { transform: `translate(${dx}px,${dy}px) scale(.25)`, opacity: 0.2 },
    ], { duration: 700, easing: 'cubic-bezier(.5,0,.4,1)' }).onfinish = () => dot.remove();
  }

  /* ---------- add to cart / buy now ---------- */
  document.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add]');
    if (add) {
      e.preventDefault();
      const id = +add.dataset.add;
      const input = add.closest('[data-buy]')?.querySelector('[data-qty] input');
      cart.add(id, Math.max(1, +(input?.value || 1)));
      flyToCart(add);
      add.classList.add('done');
      const old = add.innerHTML;
      if (add.classList.contains('add')) add.innerHTML = icon('check');
      setTimeout(() => { add.classList.remove('done'); if (add.classList.contains('add')) add.innerHTML = old; }, 1400);
      toast(`${icon('check')}<span>به سبد خرید اضافه شد</span><a href="/cart">مشاهده سبد</a>`);
      return;
    }
    const now = e.target.closest('[data-buy-now]');
    if (now) {
      const input = now.closest('[data-buy]')?.querySelector('[data-qty] input');
      cart.add(+now.dataset.buyNow, Math.max(1, +(input?.value || 1)));
      location.href = '/checkout';
      return;
    }
    const copy = e.target.closest('[data-copy]');
    if (copy) {
      navigator.clipboard?.writeText(copy.dataset.copy).then(() => toast(`${icon('check')}<span>کپی شد</span>`, 1600));
      return;
    }
    const step = e.target.closest('[data-step]');
    if (step && step.closest('[data-qty]') && !step.closest('[data-line]')) {
      const input = step.closest('[data-qty]').querySelector('input');
      const max = +input.max || 999;
      input.value = Math.min(max, Math.max(1, (+input.value || 1) + +step.dataset.step));
    }
  });

  /* ---------- vehicle dialog ---------- */
  const dlg = $('#carDialog');
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-open-car]') && dlg) {
      e.preventDefault();
      dlg.showModal ? dlg.showModal() : dlg.setAttribute('open', '');
      $('select', dlg)?.focus();
    }
    if (e.target.closest('[data-close]') || e.target === dlg) dlg?.close();
  });

  /* ---------- tabs ---------- */
  $$('[data-tabs]').forEach((root) => {
    const tabs = $$('[role=tab]', root);
    const select = (t, focus) => {
      tabs.forEach((x) => {
        const on = x === t;
        x.setAttribute('aria-selected', on);
        x.tabIndex = on ? 0 : -1;
        const panel = document.getElementById(x.getAttribute('aria-controls'));
        if (panel) panel.hidden = !on;
      });
      if (focus) t.focus();
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => select(t));
      t.addEventListener('keydown', (e) => {
        const d = e.key === 'ArrowLeft' ? 1 : e.key === 'ArrowRight' ? -1 : 0;
        if (d) { e.preventDefault(); select(tabs[(i + d + tabs.length) % tabs.length], true); }
      });
    });
  });

  /* ---------- live search ---------- */
  const sForm = $('[data-search]');
  if (sForm) {
    const input = $('input', sForm), box = $('#suggest');
    let timer, ctrl, sel = -1;
    const close = () => { box.hidden = true; input.setAttribute('aria-expanded', 'false'); sel = -1; };
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) return close();
      timer = setTimeout(async () => {
        ctrl?.abort();
        ctrl = new AbortController();
        try {
          const r = await fetch(`/api/suggest?q=${encodeURIComponent(q)}`, { signal: ctrl.signal }).then((x) => x.json());
          let html = '';
          if (r.vehicles.length) {
            html += '<h4>خودرو</h4>' + r.vehicles.map((v) => `<a role="option" class="s-car" href="/shop?car=${v.id}">${icon('car')}<span class="s-tx"><b>قطعات ${esc(v.label)}</b><small>${esc(v.maker)}</small></span></a>`).join('');
          }
          if (r.products.length) {
            html += '<h4>محصولات</h4>' + r.products.map((p) => `<a role="option" href="${esc(p.url)}">${p.image ? `<img class="s-img" src="${esc(p.image)}" alt="">` : `<span class="s-img">${art(p.icon)}</span>`}<span class="s-tx"><b>${esc(p.name)}</b><small dir="ltr">${esc(p.sku)}</small>${p.fits ? ' <small style="color:var(--ok)">✓ سازگار</small>' : ''}</span><span class="s-pr">${p.in ? esc(p.price) : 'ناموجود'}</span></a>`).join('');
            html += `<a class="s-all" href="/shop?q=${encodeURIComponent(q)}">همه نتایج برای «${esc(q)}»</a>`;
          }
          if (!html) html = `<a class="s-all" href="/shop?q=${encodeURIComponent(q)}">جستجوی «${esc(q)}»</a>`;
          box.innerHTML = html;
          box.hidden = false;
          input.setAttribute('aria-expanded', 'true');
          sel = -1;
        } catch {}
      }, 180);
    });
    input.addEventListener('keydown', (e) => {
      const opts = $$('a', box);
      if (box.hidden || !opts.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + opts.length) % opts.length;
        opts.forEach((o, i) => o.setAttribute('aria-selected', i === sel));
        opts[sel].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter' && sel >= 0) {
        e.preventDefault();
        location.href = opts[sel].href;
      } else if (e.key === 'Escape') close();
    });
    document.addEventListener('click', (e) => !sForm.contains(e.target) && close());
  }

  /* ---------- header shadow + hero scroll motion + journey ---------- */
  const hdr = $('[data-hdr]'), hero = $('[data-hero]'), journey = $('[data-journey]');
  const steps = journey ? $$('.jr-step', journey) : [];
  const rail = journey?.querySelector('.jr-rail');
  let ticking = false;
  function onScroll() {
    ticking = false;
    const y = scrollY, vh = innerHeight;
    hdr?.classList.toggle('scrolled', y > 8);
    if (hero && !reduce) {
      const h = hero.offsetHeight;
      document.documentElement.style.setProperty('--scroll', Math.min(1, y / h).toFixed(4));
    }
    if (journey && steps.length) {
      const r = journey.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, (vh * 0.5 - r.top) / (r.height - vh * 0.3)));
      rail?.style.setProperty('--p', p.toFixed(3));
      let best = steps[0], bestD = Infinity;
      for (const s of steps) {
        const b = s.getBoundingClientRect();
        const d = Math.abs(b.top + b.height / 2 - vh / 2);
        if (d < bestD) { bestD = d; best = s; }
      }
      if (journey.dataset.step !== best.dataset.step) {
        journey.dataset.step = best.dataset.step;
        steps.forEach((s) => s.classList.toggle('active', s === best));
      }
    }
  }
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();

  // Pause hero animations while it is off screen (saves battery on phones).
  if (hero && 'IntersectionObserver' in window) {
    new IntersectionObserver(([en]) => hero.classList.toggle('paused', !en.isIntersecting)).observe(hero);
  }

  /* ---------- reveal on scroll + count-up ---------- */
  const countUp = (el) => {
    const to = +el.dataset.count;
    if (reduce || !to) return;
    const t0 = performance.now(), dur = 1100;
    const tick = (t) => {
      const k = Math.min(1, (t - t0) / dur);
      el.textContent = fa(Math.round(to * (1 - Math.pow(1 - k, 3))));
      if (k < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  };
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver((ents) => ents.forEach((en) => {
      if (!en.isIntersecting) return;
      en.target.classList.add('in');
      $$('[data-count]', en.target).forEach(countUp);
      if (en.target.dataset.count) countUp(en.target);
      io.unobserve(en.target);
    }), { rootMargin: '0px 0px -8% 0px' });
    $$('.rv').forEach((el) => io.observe(el));
    $$('.stat b[data-count]').forEach((el) => { el.textContent = fa(0); io.observe(el); });
  } else {
    $$('.rv').forEach((el) => el.classList.add('in'));
  }

  /* ---------- pointer effects (fine pointers only) ---------- */
  if (matchMedia('(hover: hover) and (pointer: fine)').matches && !reduce) {
    $$('[data-tilt]').forEach((el) => {
      el.addEventListener('pointermove', (e) => {
        const r = el.getBoundingClientRect();
        el.style.setProperty('--ty', `${((e.clientX - r.left) / r.width - 0.5) * 10}deg`);
        el.style.setProperty('--tx', `${-((e.clientY - r.top) / r.height - 0.5) * 10}deg`);
      });
      el.addEventListener('pointerleave', () => { el.style.removeProperty('--tx'); el.style.removeProperty('--ty'); });
    });
    document.addEventListener('pointermove', (e) => {
      const b = e.target.closest?.('.btn.fire');
      if (!b) return;
      const r = b.getBoundingClientRect();
      b.style.setProperty('--mx', `${e.clientX - r.left}px`);
      b.style.setProperty('--my', `${e.clientY - r.top}px`);
    });
  }

  /* ---------- listing filters ---------- */
  $$('[data-autosubmit]').forEach((f) => f.addEventListener('change', () => {
    if (matchMedia('(min-width: 960px)').matches) f.submit();
  }));
  $$('[data-autosubmit-select]').forEach((s) => s.addEventListener('change', () => s.form.submit()));
  const filters = $('[data-filters]');
  let scrim;
  const closeFilters = () => { filters?.classList.remove('open'); scrim?.remove(); };
  $('[data-open-filters]')?.addEventListener('click', () => {
    filters.classList.add('open');
    scrim = Object.assign(document.createElement('div'), { className: 'filter-scrim' });
    scrim.addEventListener('click', closeFilters);
    document.body.append(scrim);
  });
  $('[data-close-filters]')?.addEventListener('click', closeFilters);

  /* ---------- product page ---------- */
  $$('[data-gallery] .pd-thumbs button').forEach((b) => b.addEventListener('click', () => {
    const img = $('.pd-main .pd-img');
    if (img) img.src = b.dataset.src;
    $$('.pd-thumbs button').forEach((x) => x.removeAttribute('aria-current'));
    b.setAttribute('aria-current', 'true');
  }));
  const buybar = $('[data-buybar]'), buyRow = $('[data-buy]');
  if (buybar && buyRow && 'IntersectionObserver' in window) {
    new IntersectionObserver(([en]) => buybar.classList.toggle('show', !en.isIntersecting && en.boundingClientRect.top < 0)).observe(buyRow);
  }
  $$('[data-notify]').forEach((f) => f.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = $('.form-msg', f);
    const r = await api('/api/notify', { product: +f.dataset.notify, phone: f.phone.value });
    msg.textContent = r.ok ? r.message : r.error;
    msg.style.color = r.ok ? 'var(--ok)' : 'var(--bad)';
    if (r.ok) f.phone.value = '';
  }));

  /* ---------- cart page ---------- */
  const cartPage = $('[data-cart-page]');
  async function renderCart() {
    const items = cart.get();
    const lines = $('[data-lines]', cartPage), summary = $('[data-summary]', cartPage);
    if (!items.length) {
      lines.innerHTML = $('#tpl-empty').innerHTML;
      summary.hidden = true;
      return;
    }
    const q = await api('/api/quote', { items });
    if (!q.ok) { lines.innerHTML = `<p class="alert bad">${esc(q.error)}</p>`; return; }
    // Drop products that no longer exist so the cart heals itself.
    const gone = q.lines.filter((l) => l.gone).map((l) => l.id);
    if (gone.length) cart.set(cart.get().filter((i) => !gone.includes(i.id)));
    lines.innerHTML = q.lines.filter((l) => !l.gone).map((l) => `
      <article class="line${l.ok ? '' : ' bad'}" data-line="${l.id}">
        <a class="line-img" href="${esc(l.url)}">${thumb(l)}</a>
        <div>
          <h3><a href="${esc(l.url)}">${esc(l.name)}</a></h3>
          <span class="sku" dir="ltr">${esc(l.sku)}</span>
          ${l.ok ? '' : `<span class="warn-tx">${l.unit <= 0 ? 'قیمت این کالا استعلامی است' : l.stock <= 0 ? 'ناموجود شد' : `فقط ${fa(l.stock)} عدد موجود است`}</span>`}
          <div class="line-foot">
            <div class="qty" data-qty>
              <button type="button" data-step="1" aria-label="افزایش">${icon('plus')}</button>
              <input type="number" inputmode="numeric" min="1" max="${Math.max(1, l.stock)}" value="${l.qty}" aria-label="تعداد">
              <button type="button" data-step="-1" aria-label="کاهش">${icon('minus')}</button>
            </div>
            <b class="line-total">${money(l.total)} <small>تومان</small></b>
            <button class="rm" type="button" data-rm>${icon('x')}حذف</button>
          </div>
        </div>
      </article>`).join('');
    $('[data-subtotal]', summary).textContent = `${money(q.subtotal)} تومان`;
    $('[data-problems]', summary).hidden = !q.problems;
    $('[data-to-checkout]', summary).toggleAttribute('disabled', !!q.problems);
    $('[data-to-checkout]', summary).classList.toggle('disabled', !!q.problems);
    summary.hidden = false;
  }
  if (cartPage) {
    renderCart();
    let deb;
    cartPage.addEventListener('click', (e) => {
      const line = e.target.closest('[data-line]');
      if (!line) return;
      const id = +line.dataset.line;
      if (e.target.closest('[data-rm]')) {
        line.classList.add('leaving');
        cart.remove(id);
        setTimeout(renderCart, reduce ? 0 : 280);
        return;
      }
      const st = e.target.closest('[data-step]');
      if (st) {
        const input = $('input', line);
        const v = Math.max(1, Math.min(+input.max || 999, (+input.value || 1) + +st.dataset.step));
        input.value = v;
        cart.qty(id, v);
        clearTimeout(deb);
        deb = setTimeout(renderCart, 350);
      }
    });
    cartPage.addEventListener('change', (e) => {
      const line = e.target.closest('[data-line]');
      if (line && e.target.matches('input')) { cart.qty(+line.dataset.line, Math.max(1, +e.target.value || 1)); renderCart(); }
    });
    $('[data-to-checkout]', cartPage).addEventListener('click', (e) => e.currentTarget.classList.contains('disabled') && e.preventDefault());
  }

  /* ---------- checkout ---------- */
  const co = $('[data-checkout]');
  if (co) {
    const ADDR = 'kn_addr';
    const fields = ['name', 'phone', 'province', 'city', 'address', 'postal_code'];
    const fe = (k) => co.elements.namedItem(k);
    try {
      const saved = JSON.parse(localStorage.getItem(ADDR) || '{}');
      fields.forEach((k) => { const el = fe(k); if (saved[k] && el && !el.value) el.value = saved[k]; });
    } catch {}
    let shipping = '';
    const payBtn = $('[data-submit]', co);
    const payLabel = () => {
      const m = fe('payment')?.value;
      payBtn.textContent = m === 'online' ? 'پرداخت و ثبت سفارش' : 'ثبت سفارش';
    };
    const setErr = (name, msg) => {
      const em = co.querySelector(`[data-err="${name}"]`);
      if (em) { em.textContent = msg || ''; em.hidden = !msg; }
      fe(name)?.closest?.('.fld')?.classList.toggle('invalid', !!msg);
    };
    async function quote() {
      const items = cart.get();
      if (!items.length) { location.href = '/cart'; return; }
      const province = fe('province').value;
      const q = await api('/api/quote', { items, province, shipping });
      if (!q.ok) return;
      $('[data-mini-lines]', co).innerHTML = q.lines.filter((l) => !l.gone).map((l) => `<li><span class="line-img">${thumb(l)}</span><span>${esc(l.name)} × ${fa(l.qty)}</span><b>${money(l.total)}</b></li>`).join('');
      const opts = $('[data-ship-opts]', co);
      if (province && q.options.length) {
        if (!q.options.some((o) => o.id === shipping)) shipping = q.options[0].id;
        opts.innerHTML = q.options.map((o) => `
          <label class="opt"><input type="radio" name="shipping" value="${esc(o.id)}"${o.id === shipping ? ' checked' : ''}>
            <span class="opt-ic">${icon('truck')}</span>
            <span class="opt-tx"><b>${esc(o.name)}</b><small>${esc(o.eta)}${o.note ? ' — ' + esc(o.note) : ''}</small></span>
            <span class="opt-cost">${o.cod ? 'پس‌کرایه' : o.cost ? money(o.cost) + ' <small>تومان</small>' : 'رایگان'}</span></label>`).join('');
        if (q.method !== shipping) return quote();
      } else if (province) {
        opts.innerHTML = '<p class="muted">برای این سفارش روش ارسالی تعریف نشده است. با پشتیبانی تماس بگیرید.</p>';
      }
      $('[data-subtotal]', co).textContent = `${money(q.subtotal)} تومان`;
      const chosen = q.options.find((o) => o.id === q.method);
      $('[data-shipping]', co).textContent = !chosen ? 'انتخاب استان' : chosen.cod ? 'پس‌کرایه' : chosen.cost ? `${money(chosen.cost)} تومان` : 'رایگان';
      $('[data-total]', co).textContent = `${money(q.total)} تومان`;
      const cartErr = $('[data-err="cart"]', co);
      cartErr.hidden = !q.problems;
      if (q.problems) cartErr.innerHTML = 'موجودی برخی اقلام تغییر کرده است. <a href="/cart">بررسی سبد خرید</a>';
    }
    co.addEventListener('change', (e) => {
      if (e.target.name === 'province') { setErr('province'); quote(); }
      if (e.target.name === 'shipping') { shipping = e.target.value; quote(); }
      if (e.target.name === 'payment') payLabel();
    });
    co.addEventListener('input', (e) => e.target.name && setErr(e.target.name));
    payLabel();
    quote();

    co.addEventListener('submit', async (e) => {
      e.preventDefault();
      fields.concat(['shipping', 'payment', 'cart']).forEach((k) => setErr(k));
      const body = Object.fromEntries(new FormData(co));
      body.items = cart.get();
      body.shipping = shipping;
      payBtn.disabled = true;
      const label = payBtn.textContent;
      payBtn.textContent = 'در حال ثبت…';
      const r = await api('/api/order', body);
      if (r.ok) {
        try { localStorage.setItem(ADDR, JSON.stringify(Object.fromEntries(fields.map((k) => [k, body[k] || ''])))); } catch {}
        cart.set([]);
        location.href = r.redirect;
        return;
      }
      payBtn.disabled = false;
      payBtn.textContent = label;
      if (r.fields) {
        Object.entries(r.fields).forEach(([k, v]) => setErr(k, v));
        const first = co.querySelector('.fld.invalid input, .fld.invalid select, .fld.invalid textarea');
        first?.focus();
        if (!first) toast(`${icon('x')}<span>${esc(Object.values(r.fields)[0])}</span>`);
      } else toast(`${icon('x')}<span>${esc(r.error || 'خطا در ثبت سفارش')}</span>`);
    });
  }
})();
