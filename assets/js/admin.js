/* KARNIK admin panel — vanilla JS, hash routing */
(() => {
  'use strict';
  const D = JSON.parse(document.getElementById('admin-data').textContent);
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fa = (s) => String(s ?? '').replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
  const en = (s) => String(s ?? '').replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  const num = (s) => +en(s).replace(/[^\d]/g, '') || 0;
  const money = (n) => fa(Math.round(n || 0).toLocaleString('en-US').replace(/,/g, '٬'));
  const ICON = {
    dash: '<path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 9h8V3h-8z"/>',
    box: '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
    sheet: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 9h16M4 15h16M10 3v18"/>',
    cart: '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H6"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2 20a7 7 0 0 1 14 0M16 4.5a3.5 3.5 0 0 1 0 7M18 13.5a6 6 0 0 1 4 6"/>',
    bell: '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21a2 2 0 0 0 4 0"/>',
    car: '<path d="M3 17v-4l2.2-5.2A2 2 0 0 1 7 6.5h10a2 2 0 0 1 1.8 1.3L21 13v4h-2M5 17H3M9 17h6"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
    cog: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
    eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    out: '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h10"/>',
    plus: '<path d="M12 5v14M5 12h14"/>', x: '<path d="M6 6l12 12M18 6 6 18"/>', edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13 7 4 4"/>',
    check: '<path d="m5 12 5 5 9-10"/>', up: '<path d="M12 19V5M6 11l6-6 6 6"/>', upload: '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>', down: '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
    print: '<path d="M6 9V3h12v6M6 17H4v-6h16v6h-2"/><rect x="6" y="14" width="12" height="7"/>', phone: '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2"/>',
    percent: '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>', img: '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
  };
  const ic = (n) => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">${ICON[n] || ''}</svg>`;
  let META = null;

  /* ---------- infra ---------- */
  async function api(action, body) {
    const opt = body === undefined || (typeof body === 'object' && body.__get)
      ? { method: 'GET' }
      : { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': D.csrf }, body: JSON.stringify(body) };
    const qs = body && body.__get ? '?' + new URLSearchParams(Object.entries(body).filter(([k, v]) => k !== '__get' && v !== '' && v != null)) : '';
    const res = await fetch(`/admin/api/${action}${qs}`, { ...opt, credentials: 'same-origin' });
    if (res.status === 401) { location.reload(); throw new Error('auth'); }
    const j = await res.json().catch(() => ({ ok: false, error: 'پاسخ نامعتبر از سرور' }));
    if (!res.ok) { toast(j.error || 'خطا', 'bad'); throw Object.assign(new Error(j.error), { data: j }); }
    return j;
  }
  const get = (action, params = {}) => api(action, { ...params, __get: 1 });
  function toast(msg, kind = 'ok') {
    const t = document.createElement('div');
    t.className = `toast ${kind}`;
    t.textContent = msg;
    $('#toasts').append(t);
    setTimeout(() => t.remove(), 3500);
  }
  async function meta(force) {
    if (!META || force) META = await get('meta');
    return META;
  }
  function modal(html, { wide } = {}) {
    const m = document.createElement('div');
    m.className = 'modal';
    m.innerHTML = `<div class="modal-card${wide ? ' wide' : ''}" role="dialog" aria-modal="true">${html}</div>`;
    document.body.append(m);
    document.body.classList.add('locked');
    const close = () => { m.remove(); document.body.classList.toggle('locked', !!$('.modal')); };
    m.addEventListener('click', (e) => { if (e.target === m || e.target.closest('[data-x]')) close(); });
    m.addEventListener('keydown', (e) => e.key === 'Escape' && close());
    setTimeout(() => $('input,select,textarea,button', m)?.focus(), 30);
    return { el: m.firstElementChild, close };
  }
  const confirmBox = (msg) => window.confirm(msg);
  const opt = (v, label, sel) => `<option value="${esc(v)}"${String(v) === String(sel) ? ' selected' : ''}>${esc(label)}</option>`;
  const statusChip = (s) => `<span class="st s-${esc(s)}">${esc(META?.statuses?.[s] || s)}</span>`;
  const pager = (total, per, page, go) => {
    const pages = Math.ceil(total / per);
    if (pages <= 1) return '';
    return `<div class="pager">${page > 1 ? `<button data-page="${page - 1}">قبلی</button>` : ''}<span>صفحه ${fa(page)} از ${fa(pages)}</span>${page < pages ? `<button data-page="${page + 1}">بعدی</button>` : ''}</div>`;
  };

  /* ---------- shell ---------- */
  const NAV = [
    ['', 'dash', 'داشبورد'], ['products', 'box', 'محصولات'], ['import', 'sheet', 'ورود از اکسل'], ['orders', 'cart', 'سفارش‌ها'],
    ['customers', 'users', 'همکاران'], ['alerts', 'bell', 'درخواست موجودی'], ['catalog', 'car', 'دسته‌ها و خودروها'], ['settings', 'cog', 'تنظیمات'],
  ];
  $('#app').innerHTML = `
    <aside class="side">
      <a class="brand" href="#/"><img src="/assets/img/favicon.svg" alt="" width="34" height="34"><b>${esc(D.site)}</b><small>مدیریت</small></a>
      <nav>${NAV.map(([h, i, t]) => `<a href="#/${h}" data-nav="${h}">${ic(i)}<span>${t}</span><i class="pill" data-badge="${h}" hidden></i></a>`).join('')}</nav>
      <div class="side-foot">
        <a href="/" target="_blank">${ic('eye')}<span>مشاهده سایت</span></a>
        <form method="post" action="/admin/logout"><input type="hidden" name="_csrf" value="${esc(D.csrf)}"><button>${ic('out')}<span>خروج</span></button></form>
      </div>
    </aside>
    <main class="main" id="view"></main>
    <div id="toasts" class="toasts" aria-live="polite"></div>`;
  const view = $('#view');

  const routes = {};
  async function route() {
    const [name, arg] = location.hash.replace(/^#\/?/, '').split('/');
    $$('[data-nav]').forEach((a) => a.classList.toggle('on', a.dataset.nav === (name || '')));
    view.innerHTML = '<div class="loading"></div>';
    await meta();
    try { await (routes[name || ''] || routes[''])(arg); } catch (e) { if (e.message !== 'auth') console.error(e); }
    view.focus({ preventScroll: true });
  }
  addEventListener('hashchange', route);

  /* ---------- dashboard ---------- */
  routes[''] = async () => {
    const d = await get('dashboard');
    const badge = (k, n) => { const b = $(`[data-badge="${k}"]`); if (b) { b.textContent = fa(n); b.hidden = !n; } };
    badge('orders', d.toHandle); badge('customers', d.wholesalePending); badge('alerts', d.alerts);
    view.innerHTML = `
      <h1>داشبورد</h1>
      <div class="cards">
        <a class="kpi" href="#/orders"><span>سفارش‌های امروز</span><b>${fa(d.today)}</b></a>
        <a class="kpi" href="#/orders"><span>نیازمند رسیدگی</span><b class="${d.toHandle ? 'hot' : ''}">${fa(d.toHandle)}</b></a>
        <div class="kpi"><span>فروش ۳۰ روز اخیر</span><b>${money(d.revenue30)}<small> تومان</small></b></div>
        <a class="kpi" href="#/products"><span>محصولات / ناموجود</span><b>${fa(d.products)} <small>/ ${fa(d.outOfStock)}</small></b></a>
        <a class="kpi" href="#/customers"><span>درخواست همکاری</span><b class="${d.wholesalePending ? 'hot' : ''}">${fa(d.wholesalePending)}</b></a>
        <a class="kpi" href="#/alerts"><span>درخواست «خبرم کن»</span><b>${fa(d.alerts)}</b></a>
      </div>
      <div class="two">
        <section class="box"><h2>آخرین سفارش‌ها</h2>
          ${d.recent.length ? `<table class="tbl"><tbody>${d.recent.map((o) => `<tr data-order="${o.id}" class="click"><td dir="ltr">${esc(o.code)}</td><td>${esc(o.name)}</td><td>${money(o.total)}</td><td>${statusChip(o.status)}</td></tr>`).join('')}</tbody></table>` : '<p class="muted">هنوز سفارشی ثبت نشده است.</p>'}
        </section>
        <section class="box"><h2>موجودی رو به اتمام</h2>
          ${d.low.length ? `<table class="tbl"><tbody>${d.low.map((p) => `<tr><td>${esc(p.name)}<small dir="ltr">${esc(p.sku)}</small></td><td class="${p.stock <= 0 ? 'bad' : 'warn'}">${p.stock <= 0 ? 'ناموجود' : fa(p.stock) + ' عدد'}</td><td><button class="lnk" data-edit="${p.id}">ویرایش</button></td></tr>`).join('')}</tbody></table>` : '<p class="muted">همه محصولات موجودی کافی دارند.</p>'}
        </section>
      </div>
      <section class="box tips"><h2>کارهای سریع</h2>
        <div class="quick">
          <button class="btn" data-new>${ic('plus')}محصول جدید</button>
          <a class="btn soft" href="#/import">${ic('sheet')}به‌روزرسانی قیمت و موجودی با اکسل</a>
          <button class="btn soft" data-adjust>${ic('percent')}افزایش/کاهش گروهی قیمت</button>
        </div>
      </section>`;
  };

  /* ---------- products ---------- */
  const P = { q: '', cat: '', stock: '', state: '', page: 1, sel: new Set() };
  routes.products = async () => {
    view.innerHTML = `
      <div class="head"><h1>محصولات</h1>
        <div class="actions"><button class="btn soft" data-adjust>${ic('percent')}تغییر گروهی قیمت</button><button class="btn" data-new>${ic('plus')}محصول جدید</button></div></div>
      <div class="filters">
        <input type="search" placeholder="جستجوی نام، برند یا کد فنی…" value="${esc(P.q)}" data-f="q">
        <select data-f="cat"><option value="">همه دسته‌ها</option>${META.categories.map((c) => opt(c.id, c.name, P.cat)).join('')}</select>
        <select data-f="stock">${opt('', 'همه موجودی‌ها', P.stock)}${opt('out', 'ناموجود', P.stock)}${opt('low', 'کم‌موجودی (۱ تا ۵)', P.stock)}</select>
        <select data-f="state">${opt('', 'همه', P.state)}${opt('off', 'غیرفعال', P.state)}${opt('noimg', 'بدون تصویر', P.state)}</select>
      </div>
      <div class="bulk" hidden><span></span>
        <button class="btn sm soft" data-bulk="activate">فعال</button><button class="btn sm soft" data-bulk="deactivate">غیرفعال</button>
        <button class="btn sm soft" data-adjust-sel>${ic('percent')}تغییر قیمت</button><button class="btn sm danger" data-bulk="delete">حذف</button></div>
      <div id="plist"><div class="loading"></div></div>
      <p class="hint">برای تغییر سریع، قیمت یا موجودی را در جدول عوض کنید؛ با خروج از خانه، خودکار ذخیره می‌شود.</p>`;
    let t;
    $$('[data-f]', view).forEach((el) => el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', () => {
      clearTimeout(t);
      t = setTimeout(() => { P[el.dataset.f] = el.value; P.page = 1; loadProducts(); }, el.tagName === 'INPUT' ? 300 : 0);
    }));
    loadProducts();
  };
  async function loadProducts() {
    const box = $('#plist');
    if (!box) return;
    const r = await get('products', { q: P.q, cat: P.cat, stock: P.stock, state: P.state, page: P.page });
    P.sel.clear();
    syncBulk();
    if (!r.items.length) { box.innerHTML = '<div class="empty">محصولی پیدا نشد.</div>'; return; }
    box.innerHTML = `<div class="tbl-wrap"><table class="tbl prod">
      <thead><tr><th><input type="checkbox" data-all aria-label="انتخاب همه"></th><th></th><th>محصول</th><th>دسته</th><th>قیمت (تومان)</th><th>قیمت همکار</th><th>موجودی</th><th>فعال</th><th></th></tr></thead>
      <tbody>${r.items.map((p) => `<tr data-id="${p.id}" class="${p.active ? '' : 'off'}">
        <td><input type="checkbox" data-sel aria-label="انتخاب"></td>
        <td>${p.image ? `<img class="th" src="${esc(p.image)}" alt="">` : `<span class="th none">${ic('img')}</span>`}</td>
        <td class="nm"><b>${esc(p.name)}</b><small dir="ltr">${esc(p.sku)}</small>${p.brand ? `<small>${esc(p.brand)}</small>` : ''}</td>
        <td>${esc(p.category)}</td>
        <td><input class="cell" inputmode="numeric" data-patch="price" value="${money(p.price)}"></td>
        <td><input class="cell" inputmode="numeric" data-patch="wholesale_price" value="${money(p.wholesale_price)}"></td>
        <td><input class="cell sm ${p.stock <= 0 ? 'bad' : p.stock <= 5 ? 'warn' : ''}" inputmode="numeric" data-patch="stock" value="${fa(p.stock)}"></td>
        <td><label class="sw"><input type="checkbox" data-patch="active"${p.active ? ' checked' : ''}><i></i></label></td>
        <td class="row-act"><button class="icon" data-edit="${p.id}" aria-label="ویرایش">${ic('edit')}</button><a class="icon" href="/p/${encodeURIComponent(p.slug)}" target="_blank" aria-label="مشاهده">${ic('eye')}</a></td>
      </tr>`).join('')}</tbody></table></div>${pager(r.total, r.per, r.page)}<p class="muted">${fa(r.total)} محصول</p>`;
  }
  function syncBulk() {
    const b = $('.bulk');
    if (!b) return;
    b.hidden = !P.sel.size;
    $('span', b).textContent = `${fa(P.sel.size)} مورد انتخاب شده`;
  }
  view.addEventListener('change', async (e) => {
    const el = e.target;
    if (el.matches('[data-patch]')) {
      const tr = el.closest('tr');
      const field = el.dataset.patch;
      const value = el.type === 'checkbox' ? el.checked : num(el.value);
      try {
        const r = await api('product_patch', { id: +tr.dataset.id, field, value });
        if (el.type !== 'checkbox') el.value = field === 'stock' ? fa(r.value) : money(r.value);
        if (field === 'stock') el.className = `cell sm ${r.value <= 0 ? 'bad' : r.value <= 5 ? 'warn' : ''}`;
        if (field === 'active') tr.classList.toggle('off', !r.value);
        el.classList.add('saved');
        setTimeout(() => el.classList.remove('saved'), 900);
      } catch { el.classList.add('err'); }
    }
    if (el.matches('[data-sel]')) { el.checked ? P.sel.add(+el.closest('tr').dataset.id) : P.sel.delete(+el.closest('tr').dataset.id); syncBulk(); }
    if (el.matches('[data-all]')) { $$('[data-sel]').forEach((c) => { c.checked = el.checked; el.checked ? P.sel.add(+c.closest('tr').dataset.id) : P.sel.delete(+c.closest('tr').dataset.id); }); syncBulk(); }
  });
  view.addEventListener('focusin', (e) => { if (e.target.matches('input.cell')) e.target.select(); });
  view.addEventListener('keydown', (e) => {
    if (e.target.matches('input.cell') && e.key === 'Enter') {
      e.preventDefault();
      // Enter moves down the column, like a spreadsheet.
      const td = e.target.closest('td'), tr = td.parentElement, idx = [...tr.children].indexOf(td);
      const next = tr.nextElementSibling?.children[idx]?.querySelector('input');
      e.target.blur();
      next?.focus();
    }
  });

  document.addEventListener('click', async (e) => {
    const t = e.target.closest('button,a,tr');
    if (!t) return;
    if (t.matches('[data-new]')) return editProduct(null);
    if (t.matches('[data-edit]')) return editProduct(+t.dataset.edit);
    if (t.matches('[data-adjust]')) return adjustPrices(null);
    if (t.matches('[data-adjust-sel]')) return adjustPrices([...P.sel]);
    if (t.matches('[data-order]')) return openOrder(+t.dataset.order);
    if (t.matches('[data-page]') && t.closest('#plist')) { P.page = +t.dataset.page; return loadProducts(); }
    if (t.matches('[data-page]') && t.closest('#olist')) { O.page = +t.dataset.page; return loadOrders(); }
    if (t.matches('[data-bulk]')) {
      const op = t.dataset.bulk;
      if (op === 'delete' && !confirmBox(`${fa(P.sel.size)} محصول برای همیشه حذف شود؟`)) return;
      await api('products_bulk', { ids: [...P.sel], op });
      toast('انجام شد');
      loadProducts();
    }
  });

  /* ---------- product editor ---------- */
  const SPEC_PRESETS = {
    plug: ['نوع الکترود', 'فاصله دهانه (گپ)', 'رزوه', 'آچارخور', 'عمر مفید تقریبی'],
    brake: ['محور', 'جنس لنت', 'نشانگر سایش', 'تعداد در بسته'],
    wire: ['جنس عایق', 'تعداد رشته', 'تحمل حرارت'],
    filter: ['نوع', 'دوره تعویض'],
  };
  async function editProduct(id) {
    const p = id ? await get('product', { id }) : { active: 1, images: [], specs: [], vehicles: [], category_id: META.categories[0]?.id };
    const vsel = new Set((p.vehicles || []).map(Number));
    let images = [...(p.images || [])];
    const makers = {};
    META.vehicles.forEach((v) => (makers[v.maker] ||= []).push(v));
    const m = modal(`
      <form class="editor" novalidate>
        <div class="m-head"><h2>${id ? 'ویرایش محصول' : 'محصول جدید'}</h2><button type="button" class="icon" data-x aria-label="بستن">${ic('x')}</button></div>
        <div class="m-body">
          <div class="grid2">
            <label class="f wide">نام محصول *<input name="name" required value="${esc(p.name)}" placeholder="مثلاً لنت ترمز جلو پژو ۴۰۵ سرامیکی"></label>
            <label class="f">کد فنی *<input name="sku" required dir="ltr" value="${esc(p.sku)}" placeholder="BKR6E-11"></label>
            <label class="f">دسته‌بندی<select name="category_id">${META.categories.map((c) => opt(c.id, c.name, p.category_id)).join('')}</select></label>
            <label class="f">برند<input name="brand" list="brands" value="${esc(p.brand)}"><datalist id="brands">${META.brands.map((b) => `<option value="${esc(b)}">`).join('')}</datalist></label>
            <label class="f">کشور سازنده<input name="origin" value="${esc(p.origin)}" list="origins"><datalist id="origins">${['ایران', 'چین', 'ژاپن', 'آلمان', 'کره جنوبی', 'فرانسه', 'ایتالیا', 'ترکیه', 'آمریکا'].map((o) => `<option value="${o}">`).join('')}</datalist></label>
            <label class="f">قیمت مصرف‌کننده (تومان)<input name="price" inputmode="numeric" data-money value="${p.price ? money(p.price) : ''}"></label>
            <label class="f">قیمت همکار (تومان)<input name="wholesale_price" inputmode="numeric" data-money value="${p.wholesale_price ? money(p.wholesale_price) : ''}"></label>
            <label class="f">قیمت قبل از تخفیف<input name="old_price" inputmode="numeric" data-money value="${p.old_price ? money(p.old_price) : ''}" placeholder="اختیاری"></label>
            <label class="f">موجودی<input name="stock" inputmode="numeric" value="${fa(p.stock || 0)}"></label>
            <label class="f">وزن (گرم)<input name="weight" inputmode="numeric" value="${p.weight ? fa(p.weight) : ''}" placeholder="برای محاسبه هزینه ارسال"></label>
            <div class="f checks"><label class="ck"><input type="checkbox" name="active"${p.active ? ' checked' : ''}> نمایش در سایت</label><label class="ck"><input type="checkbox" name="featured"${+p.featured ? ' checked' : ''}> پیشنهاد ویژه صفحه اول</label></div>
          </div>

          <fieldset><legend>تصاویر</legend>
            <div class="imgs" data-imgs></div>
            <label class="drop small">${ic('upload')}<span>انتخاب یا رها کردن تصویر (چند تصویر مجاز است)</span><input type="file" accept="image/*" multiple data-upload hidden></label>
          </fieldset>

          <fieldset><legend>خودروهای سازگار <small data-vcount></small></legend>
            <input type="search" placeholder="جستجوی خودرو…" data-vsearch>
            <div class="vgroups">${Object.entries(makers).map(([mk, list]) => `
              <div class="vg" data-maker="${esc(mk)}"><div class="vg-h"><b>${esc(mk)}</b><button type="button" class="lnk" data-vall>همه</button></div>
                ${list.map((v) => `<label class="vchip" data-vname="${esc((mk + ' ' + v.label).toLowerCase())}"><input type="checkbox" value="${v.id}"${vsel.has(+v.id) ? ' checked' : ''}><span>${esc(v.label)}</span></label>`).join('')}
              </div>`).join('')}</div>
          </fieldset>

          <fieldset><legend>مشخصات فنی</legend>
            <div class="specs" data-specs></div>
            <div class="row"><button type="button" class="btn sm soft" data-spec-add>${ic('plus')}ردیف جدید</button><button type="button" class="btn sm soft" data-spec-preset>پر کردن عنوان‌های پیشنهادی</button></div>
          </fieldset>

          <label class="f">توضیحات<textarea name="description" rows="4">${esc(p.description)}</textarea></label>
        </div>
        <div class="m-foot">
          <p class="err" data-err></p>
          ${id ? `<a class="btn soft" href="/p/${encodeURIComponent(p.slug)}" target="_blank">${ic('eye')}مشاهده</a>` : ''}
          <button type="submit" class="btn" data-save>ذخیره</button>
          ${id ? '' : '<button type="submit" class="btn soft" data-save-new>ذخیره و محصول بعدی</button>'}
        </div>
      </form>`, { wide: true });
    const f = $('form', m.el);
    const renderImgs = () => {
      $('[data-imgs]', f).innerHTML = images.map((u, i) => `<div class="im${i === 0 ? ' main' : ''}"><img src="${esc(u)}" alt=""><div>${i ? `<button type="button" data-im-first="${i}" title="تصویر اصلی">${ic('up')}</button>` : '<span>اصلی</span>'}<button type="button" data-im-rm="${i}" title="حذف">${ic('x')}</button></div></div>`).join('');
    };
    const specRow = (k = '', v = '') => `<div class="spec"><input placeholder="عنوان" value="${esc(k)}"><input placeholder="مقدار" value="${esc(v)}"><button type="button" class="icon" data-spec-rm>${ic('x')}</button></div>`;
    $('[data-specs]', f).innerHTML = (p.specs.length ? p.specs : [['', '']]).map(([k, v]) => specRow(k, v)).join('');
    const vcount = () => { $('[data-vcount]', f).textContent = `(${fa($$('.vchip input:checked', f).length)} انتخاب‌شده)`; };
    renderImgs();
    vcount();

    f.addEventListener('input', (e) => {
      if (e.target.matches('[data-money]')) { const n = num(e.target.value); e.target.value = n ? money(n) : ''; }
      if (e.target.matches('[data-vsearch]')) {
        const q = e.target.value.trim().toLowerCase();
        $$('.vchip', f).forEach((c) => { c.hidden = q && !c.dataset.vname.includes(q); });
        $$('.vg', f).forEach((g) => { g.hidden = !$$('.vchip', g).some((c) => !c.hidden); });
      }
    });
    f.addEventListener('change', async (e) => {
      if (e.target.closest('.vchip')) vcount();
      if (e.target.matches('[data-upload]')) {
        await uploadFiles([...e.target.files], (u) => { images.push(u); renderImgs(); });
        e.target.value = '';
      }
    });
    const drop = $('.drop', f);
    ['dragover', 'dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, async (e) => {
      e.preventDefault();
      drop.classList.toggle('over', ev === 'dragover');
      if (ev === 'drop') await uploadFiles([...e.dataTransfer.files].filter((x) => x.type.startsWith('image/')), (u) => { images.push(u); renderImgs(); });
    }));
    f.addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (!b) return;
      if (b.dataset.imFirst) { const i = +b.dataset.imFirst; images.unshift(images.splice(i, 1)[0]); renderImgs(); }
      if (b.dataset.imRm !== undefined) { images.splice(+b.dataset.imRm, 1); renderImgs(); }
      if (b.matches('[data-spec-add]')) $('[data-specs]', f).insertAdjacentHTML('beforeend', specRow());
      if (b.matches('[data-spec-rm]')) b.closest('.spec').remove();
      if (b.matches('[data-spec-preset]')) {
        const cat = META.categories.find((c) => +c.id === +f.category_id.value);
        const have = $$('.spec input:first-child', f).map((i) => i.value.trim());
        $$('.spec', f).forEach((s) => { if (!$('input', s).value.trim()) s.remove(); });
        (SPEC_PRESETS[cat?.icon] || []).filter((k) => !have.includes(k)).forEach((k) => $('[data-specs]', f).insertAdjacentHTML('beforeend', specRow(k, '')));
      }
      if (b.matches('[data-vall]')) {
        const boxes = $$('.vchip:not([hidden]) input', b.closest('.vg'));
        const on = boxes.some((x) => !x.checked);
        boxes.forEach((x) => { x.checked = on; });
        vcount();
      }
    });
    f.addEventListener('submit', async (e) => {
      e.preventDefault();
      const again = e.submitter?.matches('[data-save-new]');
      const fd = new FormData(f);
      const body = {
        id: id || undefined,
        name: fd.get('name'), sku: en(fd.get('sku')), category_id: +fd.get('category_id'), brand: fd.get('brand'), origin: fd.get('origin'),
        price: num(fd.get('price')), wholesale_price: num(fd.get('wholesale_price')), old_price: num(fd.get('old_price')),
        stock: num(fd.get('stock')), weight: num(fd.get('weight')), active: fd.has('active'), featured: fd.has('featured'),
        description: fd.get('description'), images,
        vehicles: $$('.vchip input:checked', f).map((x) => +x.value),
        specs: $$('.spec', f).map((s) => $$('input', s).map((i) => i.value.trim())).filter(([k, v]) => k && v),
      };
      try {
        await api('product_save', body);
        toast('ذخیره شد');
        META = null;
        m.close();
        if (location.hash.startsWith('#/products')) { await meta(); loadProducts(); }
        if (again) editProduct(null);
      } catch (err) { $('[data-err]', f).textContent = err.message; }
    });
  }

  async function toDataURL(file, max = 1400) {
    try {
      const bmp = await createImageBitmap(file);
      const k = Math.min(1, max / Math.max(bmp.width, bmp.height));
      const c = document.createElement('canvas');
      c.width = Math.round(bmp.width * k);
      c.height = Math.round(bmp.height * k);
      c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
      const webp = c.toDataURL('image/webp', 0.86);
      return webp.startsWith('data:image/webp') ? webp : c.toDataURL('image/jpeg', 0.86);
    } catch {
      return new Promise((ok, no) => { const r = new FileReader(); r.onload = () => ok(r.result); r.onerror = no; r.readAsDataURL(file); });
    }
  }
  async function uploadFiles(files, onDone) {
    for (const file of files) {
      try {
        const r = await api('upload', { data: await toDataURL(file) });
        onDone(r.url, file);
      } catch {}
    }
  }

  /* ---------- bulk price change ---------- */
  function adjustPrices(ids) {
    const m = modal(`
      <form class="editor" novalidate>
        <div class="m-head"><h2>تغییر گروهی قیمت</h2><button type="button" class="icon" data-x>${ic('x')}</button></div>
        <div class="m-body">
          <label class="f">محدوده
            <select name="scope">${ids ? opt('ids', `${fa(ids.length)} محصول انتخاب‌شده`, 'ids') : ''}${opt('all', 'همه محصولات')}${opt('category', 'یک دسته‌بندی')}${opt('brand', 'یک برند')}</select></label>
          <label class="f" data-for="category" hidden>دسته‌بندی<select name="category_id">${META.categories.map((c) => opt(c.id, c.name)).join('')}</select></label>
          <label class="f" data-for="brand" hidden>برند<select name="brand">${META.brands.map((b) => opt(b, b)).join('')}</select></label>
          <div class="grid2">
            <label class="f">نوع تغییر<select name="mode">${opt('percent', 'درصدی')}${opt('amount', 'مبلغ ثابت (تومان)')}</select></label>
            <label class="f">مقدار (منفی برای کاهش)<input name="value" inputmode="decimal" placeholder="مثلاً ۱۵ یا -۵" required></label>
            <label class="f">روی<select name="field">${opt('both', 'قیمت مصرف‌کننده و همکار')}${opt('price', 'فقط قیمت مصرف‌کننده')}${opt('wholesale_price', 'فقط قیمت همکار')}</select></label>
            <label class="f">گرد کردن به<select name="round">${opt(1000, '۱٬۰۰۰ تومان')}${opt(10000, '۱۰٬۰۰۰ تومان')}${opt(100, '۱۰۰ تومان')}</select></label>
          </div>
          <p class="hint">قیمت‌های صفر (استعلامی) تغییر نمی‌کنند. پیش از تغییرات بزرگ، از «ورود از اکسل» خروجی پشتیبان بگیرید.</p>
        </div>
        <div class="m-foot"><p class="err" data-err></p><button class="btn" type="submit">اعمال</button></div>
      </form>`);
    const f = $('form', m.el);
    const sync = () => $$('[data-for]', f).forEach((el) => { el.hidden = el.dataset.for !== f.scope.value; });
    f.scope.addEventListener('change', sync);
    sync();
    f.addEventListener('submit', async (e) => {
      e.preventDefault();
      const v = parseFloat(en(f.value.value).replace(/[^\d.\-]/g, ''));
      if (!v) { $('[data-err]', f).textContent = 'مقدار را وارد کنید.'; return; }
      if (!confirmBox('قیمت‌ها تغییر کنند؟')) return;
      const r = await api('price_adjust', { scope: f.scope.value, ids, category_id: f.category_id.value, brand: f.brand.value, mode: f.mode.value, value: v, field: f.field.value, round: +f.round.value });
      toast(`قیمت ${fa(r.count)} محصول به‌روز شد`);
      m.close();
      if (location.hash.startsWith('#/products')) loadProducts();
    });
  }

  /* ---------- Excel import / export ---------- */
  const COLS = [
    ['sku', 'کد فنی', ['sku', 'کد', 'کد قطعه', 'part number', 'partnumber']],
    ['name', 'نام محصول', ['name', 'نام', 'عنوان', 'نام کالا']],
    ['category', 'دسته‌بندی', ['category', 'دسته', 'دسته بندی']],
    ['brand', 'برند', ['brand', 'مارک', 'برند']],
    ['origin', 'کشور سازنده', ['origin', 'کشور', 'ساخت']],
    ['price', 'قیمت (تومان)', ['price', 'قیمت', 'قیمت مصرف کننده', 'قیمت فروش']],
    ['wholesale_price', 'قیمت همکار (تومان)', ['wholesale_price', 'قیمت همکار', 'قیمت عمده']],
    ['old_price', 'قیمت قبل از تخفیف', ['old_price', 'قیمت قبلی']],
    ['stock', 'موجودی', ['stock', 'تعداد', 'موجودی انبار']],
    ['weight', 'وزن (گرم)', ['weight', 'وزن']],
    ['vehicles', 'خودروهای سازگار', ['vehicles', 'خودرو', 'خودروها', 'سازگار با']],
    ['specs', 'مشخصات فنی', ['specs', 'مشخصات']],
    ['description', 'توضیحات', ['description', 'توضیح']],
    ['images', 'تصاویر (لینک)', ['images', 'تصویر', 'تصاویر']],
    ['active', 'فعال', ['active', 'وضعیت', 'نمایش']],
    ['featured', 'پیشنهاد ویژه', ['featured', 'ویژه']],
  ];
  const normH = (s) => en(s).replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/‌/g, ' ').replace(/\(.*?\)|\*/g, '').trim().toLowerCase().replace(/\s+/g, ' ');
  const colKey = (h) => { const n = normH(h); return COLS.find(([k, label, al]) => n === normH(label) || al.some((a) => normH(a) === n))?.[0]; };

  function download(rows, name, withHelp) {
    const ws = XLSX.utils.aoa_to_sheet([COLS.map((c) => c[1]), ...rows.map((r) => COLS.map(([k]) => r[k] ?? ''))]);
    ws['!cols'] = COLS.map(([k]) => ({ wch: ['name', 'vehicles', 'specs', 'description'].includes(k) ? 40 : 16 }));
    const wb = XLSX.utils.book_new();
    wb.Workbook = { Views: [{ RTL: true }] };
    XLSX.utils.book_append_sheet(wb, ws, 'محصولات');
    if (withHelp) {
      const help = XLSX.utils.aoa_to_sheet([
        ['ستون', 'توضیح'],
        ['کد فنی', 'الزامی. کلید هر محصول است؛ اگر کد قبلاً ثبت شده باشد، همان محصول به‌روز می‌شود.'],
        ['نام محصول', 'برای محصول جدید الزامی است.'],
        ['دسته‌بندی', 'نام دسته دقیقاً مانند سایت: ' + META.categories.map((c) => c.name).join('، ')],
        ['قیمت‌ها', 'به تومان، بدون واحد. صفر یعنی «استعلام قیمت».'],
        ['خودروهای سازگار', 'نام مدل‌ها با ویرگول جدا شوند، مثلاً: پژو ۴۰۵، پژو پارس، سمند'],
        ['مشخصات فنی', 'به شکل «عنوان: مقدار» و جدا شده با | مثلاً: محور: جلو | جنس لنت: سرامیکی'],
        ['تصاویر', 'نشانی کامل تصویر. ساده‌تر: تصاویر را با نام کد فنی (مثلاً BKR6E-11.jpg) در بخش بارگذاری گروهی تصاویر آپلود کنید.'],
        ['فعال / پیشنهاد ویژه', 'بله یا خیر'],
        ['نکته', 'برای به‌روزرسانی سریع قیمت و موجودی، کافی است فقط ستون‌های «کد فنی»، «قیمت» و «موجودی» را داشته باشید. خانه‌های خالی تغییری ایجاد نمی‌کنند.'],
      ]);
      help['!cols'] = [{ wch: 20 }, { wch: 100 }];
      XLSX.utils.book_append_sheet(wb, help, 'راهنما');
    }
    XLSX.writeFile(wb, name);
  }

  routes.import = async () => {
    view.innerHTML = `
      <h1>ورود و خروج اطلاعات با اکسل</h1>
      <div class="steps3">
        <section class="box"><h2><span class="n">۱</span>فایل را آماده کنید</h2>
          <p>فایل نمونه را بگیرید یا از محصولات فعلی خروجی بگیرید، در اکسل ویرایش کنید و ذخیره کنید.</p>
          <div class="row"><button class="btn soft" data-tpl>${ic('down')}فایل نمونه</button><button class="btn soft" data-export>${ic('down')}خروجی همه محصولات</button></div>
        </section>
        <section class="box"><h2><span class="n">۲</span>فایل را بارگذاری کنید</h2>
          <label class="drop" data-xdrop>${ic('upload')}<span>فایل اکسل (xlsx) یا CSV را اینجا رها کنید یا کلیک کنید</span><input type="file" accept=".xlsx,.xls,.csv" hidden data-xfile></label>
          <p class="hint">قبل از ثبت، پیش‌نمایش تغییرات و خطاها نمایش داده می‌شود.</p>
        </section>
      </div>
      <div id="xreport"></div>
      <section class="box"><h2>${ic('img')} بارگذاری گروهی تصاویر</h2>
        <p>نام هر فایل را کد فنی محصول بگذارید (مثلاً <code dir="ltr">BKR6E-11.jpg</code>؛ برای تصویر دوم <code dir="ltr">BKR6E-11-2.jpg</code>). تصاویر خودکار فشرده و به محصول مربوط وصل می‌شوند.</p>
        <label class="drop" data-idrop>${ic('upload')}<span>تصاویر را اینجا رها کنید یا کلیک کنید</span><input type="file" accept="image/*" multiple hidden data-ifile></label>
        <ul class="ilog" data-ilog></ul>
      </section>`;
    let rows = [];
    $('[data-tpl]', view).onclick = () => download([
      { sku: 'BKR6E-11', name: 'شمع موتور NGK نیکل', category: META.categories.find((c) => c.icon === 'plug')?.name || '', brand: 'NGK', origin: 'ژاپن', price: 210000, wholesale_price: 185000, stock: 50, weight: 60, vehicles: 'پژو ۴۰۵، پژو پارس، سمند', specs: 'نوع الکترود: نیکل | فاصله دهانه (گپ): ۱٫۱ میلی‌متر', active: 'بله' },
      { sku: 'BP-405F', name: 'لنت ترمز جلو پژو ۴۰۵', category: META.categories.find((c) => c.icon === 'brake')?.name || '', brand: 'TRW', origin: 'آلمان', price: 1450000, wholesale_price: 1300000, stock: 20, weight: 1400, vehicles: 'پژو ۴۰۵، پژو پارس', specs: 'محور: جلو | جنس لنت: سرامیکی', active: 'بله' },
    ], 'karnik-products-template.xlsx', true);
    $('[data-export]', view).onclick = async () => {
      const r = await get('export');
      download(r.rows, `karnik-products-${new Date().toISOString().slice(0, 10)}.xlsx`, true);
    };
    const handleSheet = async (file) => {
      if (!file) return;
      const rep = $('#xreport');
      rep.innerHTML = '<div class="loading"></div>';
      try {
        const wb = XLSX.read(await file.arrayBuffer(), { type: 'array' });
        const aoa = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, raw: false, defval: '' });
        const hi = aoa.findIndex((r) => r.some((c) => colKey(c) === 'sku'));
        if (hi < 0) { rep.innerHTML = '<p class="alert bad">ستون «کد فنی» در فایل پیدا نشد. از فایل نمونه استفاده کنید.</p>'; return; }
        const keys = aoa[hi].map(colKey);
        const ignored = aoa[hi].filter((h, i) => h && !keys[i]);
        rows = aoa.slice(hi + 1).filter((r) => r.some((c) => String(c).trim())).map((r) => Object.fromEntries(keys.map((k, i) => [k, r[i]]).filter(([k]) => k)));
        const res = await api('import', { rows });
        renderReport(res, keys.filter(Boolean), ignored);
      } catch (e) {
        rep.innerHTML = `<p class="alert bad">خواندن فایل ممکن نشد: ${esc(e.message)}</p>`;
      }
    };
    const renderReport = (res, keys, ignored) => {
      const c = res.counts;
      const labels = { create: 'جدید', update: 'به‌روزرسانی', error: 'خطا' };
      $('#xreport').innerHTML = `
        <section class="box report">
          <h2>${res.committed ? 'نتیجه ثبت' : 'پیش‌نمایش تغییرات'}</h2>
          <div class="cards small"><div class="kpi"><span>محصول جدید</span><b>${fa(c.create)}</b></div><div class="kpi"><span>به‌روزرسانی</span><b>${fa(c.update)}</b></div><div class="kpi"><span>خطا</span><b class="${c.error ? 'hot' : ''}">${fa(c.error)}</b></div></div>
          ${!res.committed ? `<p class="muted">ستون‌های شناسایی‌شده: ${keys.map((k) => COLS.find((x) => x[0] === k)[1]).join('، ')}${ignored.length ? ` — ستون‌های نادیده گرفته‌شده: ${ignored.map(esc).join('، ')}` : ''}</p>` : ''}
          <div class="tbl-wrap"><table class="tbl"><thead><tr><th>ردیف</th><th>کد فنی</th><th>نام</th><th>عملیات</th><th>پیام‌ها</th></tr></thead><tbody>
            ${res.report.map((r) => `<tr class="${r.action}"><td>${fa(r.row)}</td><td dir="ltr">${esc(r.sku)}</td><td>${esc(r.name)}</td><td><span class="st a-${r.action}">${labels[r.action]}</span></td><td>${[...r.errors.map((m) => `<div class="bad">${esc(m)}</div>`), ...r.warnings.map((m) => `<div class="warn">${esc(m)}</div>`)].join('')}</td></tr>`).join('')}
          </tbody></table></div>
          ${res.committed ? '<a class="btn" href="#/products">مشاهده محصولات</a>' : `<div class="row"><button class="btn" data-commit ${c.create + c.update ? '' : 'disabled'}>${ic('check')}ثبت ${fa(c.create + c.update)} ردیف${c.error ? ' (ردیف‌های خطادار رد می‌شوند)' : ''}</button></div>`}
        </section>`;
      const btn = $('[data-commit]');
      if (btn) btn.onclick = async () => {
        btn.disabled = true;
        btn.textContent = 'در حال ثبت…';
        const r = await api('import', { rows, commit: 1 });
        META = null;
        await meta();
        renderReport(r, keys, ignored);
        toast('اطلاعات ثبت شد');
      };
    };
    const xfile = $('[data-xfile]', view), xdrop = $('[data-xdrop]', view);
    xfile.onchange = () => handleSheet(xfile.files[0]);
    const ifile = $('[data-ifile]', view), idrop = $('[data-idrop]', view), ilog = $('[data-ilog]', view);
    const handleImages = async (files) => {
      for (const file of files) {
        const li = document.createElement('li');
        li.textContent = `${file.name} …`;
        ilog.prepend(li);
        try {
          const up = await api('upload', { data: await toDataURL(file) });
          await api('attach_image', { filename: file.name, url: up.url });
          li.className = 'ok';
          li.textContent = `✓ ${file.name}`;
        } catch (e) {
          li.className = 'bad';
          li.textContent = `✗ ${file.name}: ${e.message}`;
        }
      }
    };
    ifile.onchange = () => handleImages([...ifile.files]);
    [[xdrop, (f) => handleSheet(f[0])], [idrop, (f) => handleImages(f.filter((x) => x.type.startsWith('image/')))]].forEach(([el, fn]) => {
      ['dragover', 'dragleave', 'drop'].forEach((ev) => el.addEventListener(ev, (e) => {
        e.preventDefault();
        el.classList.toggle('over', ev === 'dragover');
        if (ev === 'drop') fn([...e.dataTransfer.files]);
      }));
    });
  };

  /* ---------- orders ---------- */
  const O = { status: '', q: '', page: 1 };
  routes.orders = async (id) => {
    view.innerHTML = `
      <h1>سفارش‌ها</h1>
      <div class="tabs" data-otabs></div>
      <div class="filters"><input type="search" placeholder="جستجوی کد سفارش، نام یا موبایل…" value="${esc(O.q)}" data-oq></div>
      <div id="olist"><div class="loading"></div></div>`;
    let t;
    $('[data-oq]', view).addEventListener('input', (e) => { clearTimeout(t); t = setTimeout(() => { O.q = e.target.value; O.page = 1; loadOrders(); }, 300); });
    $('[data-otabs]', view).addEventListener('click', (e) => { const b = e.target.closest('[data-st]'); if (b) { O.status = b.dataset.st; O.page = 1; loadOrders(); } });
    await loadOrders();
    if (id) openOrder(+id);
  };
  async function loadOrders() {
    const r = await get('orders', O);
    const all = Object.values(r.counts).reduce((a, b) => a + +b, 0);
    $('[data-otabs]').innerHTML = [['', 'همه', all], ...Object.entries(META.statuses).map(([k, v]) => [k, v, r.counts[k] || 0])]
      .map(([k, v, n]) => `<button data-st="${k}" class="${O.status === k ? 'on' : ''}">${esc(v)} <i>${fa(n)}</i></button>`).join('');
    const box = $('#olist');
    if (!r.items.length) { box.innerHTML = '<div class="empty">سفارشی پیدا نشد.</div>'; return; }
    const pay = { online: 'آنلاین', card: 'کارت به کارت', call: 'تلفنی' };
    box.innerHTML = `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>کد</th><th>تاریخ</th><th>مشتری</th><th>استان</th><th>مبلغ</th><th>پرداخت</th><th>وضعیت</th></tr></thead><tbody>
      ${r.items.map((o) => `<tr class="click" data-order="${o.id}"><td dir="ltr">${esc(o.code)}</td><td>${esc(o.date)}</td><td>${esc(o.name)}${o.wholesale ? ' <span class="tag">همکار</span>' : ''}<small dir="ltr">${esc(fa(o.phone))}</small></td><td>${esc(o.province)}</td><td>${money(o.total)}</td><td>${pay[o.payment] || esc(o.payment)}</td><td>${statusChip(o.status)}</td></tr>`).join('')}
    </tbody></table></div>${pager(r.total, r.per, r.page)}`;
  }
  async function openOrder(id) {
    const o = await get('order', { id });
    const pay = { online: 'پرداخت آنلاین', card: 'کارت به کارت', call: 'هماهنگی تلفنی' };
    const m = modal(`
      <form class="editor">
        <div class="m-head"><h2>سفارش <span dir="ltr">${esc(o.code)}</span> ${statusChip(o.status)}</h2><button type="button" class="icon" data-x>${ic('x')}</button></div>
        <div class="m-body">
          <div class="grid2">
            <div class="box flat"><h3>مشتری</h3><p><b>${esc(o.name)}</b>${+o.wholesale ? ' <span class="tag">همکار</span>' : ''}<br><a href="tel:${esc(o.phone)}" dir="ltr">${ic('phone')} ${esc(fa(o.phone))}</a></p>
              <p>${esc(o.province)}، ${esc(o.city)}<br>${esc(o.address)}${o.postal_code ? `<br>کد پستی: <span dir="ltr">${esc(fa(o.postal_code))}</span>` : ''}</p>
              ${o.note ? `<p class="note">یادداشت مشتری: ${esc(o.note)}</p>` : ''}</div>
            <div class="box flat"><h3>پرداخت و ارسال</h3><p>${esc(o.date)}<br>روش پرداخت: ${pay[o.payment_method] || esc(o.payment_method)}${o.payment_ref ? `<br>کد پیگیری بانک: <span dir="ltr">${esc(o.payment_ref)}</span>` : ''}<br>ارسال: ${esc(o.shipping_name)} — وزن تقریبی ${fa((o.weight / 1000).toFixed(1))} کیلوگرم</p></div>
          </div>
          <table class="tbl"><thead><tr><th>کالا</th><th>تعداد</th><th>فی</th><th>جمع</th></tr></thead><tbody>
            ${o.items.map((i) => `<tr><td>${esc(i.name)}<small dir="ltr">${esc(i.sku)}</small></td><td>${fa(i.qty)}</td><td>${money(i.unit)}</td><td>${money(i.total)}</td></tr>`).join('')}
          </tbody><tfoot><tr><td colspan="3">جمع کالاها</td><td>${money(o.subtotal)}</td></tr><tr><td colspan="3">ارسال</td><td>${o.shipping_method === 'freight' ? 'پس‌کرایه' : money(o.shipping_cost)}</td></tr><tr class="sum"><td colspan="3">مبلغ کل (تومان)</td><td>${money(o.total)}</td></tr></tfoot></table>
          <div class="grid2">
            <label class="f">وضعیت<select name="status">${Object.entries(META.statuses).map(([k, v]) => opt(k, v, o.status)).join('')}</select></label>
            <label class="f">کد رهگیری مرسوله<input name="tracking_code" dir="ltr" value="${esc(o.tracking_code)}"></label>
            <label class="f wide">یادداشت داخلی<textarea name="admin_note" rows="2">${esc(o.admin_note)}</textarea></label>
          </div>
          <p class="hint">با تغییر وضعیت به «پرداخت‌شده» یا بعد از آن، موجودی انبار خودکار کم می‌شود؛ با «لغوشده» برمی‌گردد.</p>
        </div>
        <div class="m-foot">
          <a class="btn soft" href="/admin/invoice/${o.id}" target="_blank">${ic('print')}فاکتور</a>
          <a class="btn soft" href="${esc(o.url)}" target="_blank">${ic('eye')}صفحه مشتری</a>
          <button class="btn" type="submit">ذخیره</button>
        </div>
      </form>`, { wide: true });
    $('form', m.el).addEventListener('submit', async (e) => {
      e.preventDefault();
      const f = e.target;
      await api('order_status', { id, status: f.status.value, tracking_code: f.tracking_code.value, admin_note: f.admin_note.value });
      toast('سفارش به‌روز شد');
      m.close();
      if ($('#olist')) loadOrders(); else route();
    });
  }

  /* ---------- wholesale customers ---------- */
  routes.customers = async () => {
    const list = await get('customers');
    const st = { pending: 'در انتظار', approved: 'تأییدشده', rejected: 'ردشده' };
    view.innerHTML = `<h1>همکاران (عمده‌فروشان و تعمیرکاران)</h1>
      <p class="muted">همکار تأییدشده پس از ورود، «قیمت همکار» را به‌جای قیمت مصرف‌کننده می‌بیند.</p>
      ${list.length ? `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>نام</th><th>فروشگاه / شهر</th><th>موبایل</th><th>وضعیت</th><th></th></tr></thead><tbody>
      ${list.map((c) => `<tr data-cid="${c.id}"><td>${esc(c.name)}</td><td>${esc(c.shop)}<small>${esc(c.city)}</small></td><td><a href="tel:${esc(c.phone)}" dir="ltr">${esc(fa(c.phone))}</a></td>
        <td><span class="st c-${c.status}">${st[c.status]}</span></td>
        <td class="row-act">${c.status !== 'approved' ? '<button class="btn sm" data-cs="approved">تأیید</button>' : ''}${c.status !== 'rejected' ? '<button class="btn sm soft" data-cs="rejected">رد</button>' : ''}</td></tr>`).join('')}
      </tbody></table></div>` : '<div class="empty">هنوز درخواستی ثبت نشده است. لینک درخواست: <a href="/wholesale" target="_blank">/wholesale</a></div>'}`;
    view.onclick = async (e) => {
      const b = e.target.closest('[data-cs]');
      if (!b) return;
      await api('customer_status', { id: +b.closest('tr').dataset.cid, status: b.dataset.cs });
      toast('ذخیره شد');
      routes.customers();
    };
  };

  /* ---------- stock alerts ---------- */
  routes.alerts = async () => {
    const list = await get('alerts');
    view.innerHTML = `<h1>درخواست‌های «موجود شد خبرم کن»</h1>
      <p class="muted">ردیف‌های سبز یعنی کالا دوباره موجود شده؛ با مشتری تماس بگیرید و «انجام شد» را بزنید.</p>
      ${list.length ? `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>محصول</th><th>موجودی فعلی</th><th>موبایل</th><th></th></tr></thead><tbody>
      ${list.map((a) => `<tr class="${+a.done ? 'off' : a.stock > 0 ? 'ready' : ''}" data-aid="${a.id}"><td>${esc(a.name)}<small dir="ltr">${esc(a.sku)}</small></td><td>${fa(a.stock)}</td>
        <td><a href="tel:${esc(a.phone)}" dir="ltr">${esc(fa(a.phone))}</a></td><td>${+a.done ? 'انجام شد' : '<button class="btn sm soft" data-done>انجام شد</button>'}</td></tr>`).join('')}
      </tbody></table></div>` : '<div class="empty">درخواستی وجود ندارد.</div>'}`;
    view.onclick = async (e) => {
      const b = e.target.closest('[data-done]');
      if (!b) return;
      await api('alert_done', { id: +b.closest('tr').dataset.aid });
      routes.alerts();
    };
  };

  /* ---------- categories & vehicles ---------- */
  routes.catalog = async () => {
    await meta(true);
    const icons = { brake: 'لنت/ترمز', plug: 'شمع', wire: 'وایر', filter: 'فیلتر', part: 'عمومی' };
    const makers = [...new Set(META.vehicles.map((v) => v.maker))];
    view.onclick = null;
    view.innerHTML = `<h1>دسته‌ها و خودروها</h1>
      <section class="box"><h2>دسته‌بندی‌ها</h2>
        <div class="tbl-wrap"><table class="tbl cat-tbl"><thead><tr><th>نام</th><th>نامک (آدرس)</th><th>آیکن</th><th>معرفی کوتاه</th><th>ترتیب</th><th>فعال</th><th></th></tr></thead><tbody>
        ${[...META.categories, { id: '', name: '', slug: '', icon: 'part', intro: '', sort: 9, active: 1 }].map((c) => `<tr data-cat="${c.id}">
          <td><input name="name" value="${esc(c.name)}" placeholder="${c.id ? '' : 'دسته جدید…'}"></td><td><input name="slug" dir="ltr" value="${esc(c.slug)}" placeholder="brake-pads"></td>
          <td><select name="icon">${Object.entries(icons).map(([k, v]) => opt(k, v, c.icon)).join('')}</select></td>
          <td><input name="intro" value="${esc(c.intro)}"></td><td><input name="sort" class="xs" inputmode="numeric" value="${fa(c.sort)}"></td>
          <td><label class="sw"><input type="checkbox" name="active"${+c.active ? ' checked' : ''}><i></i></label></td>
          <td class="row-act"><button class="btn sm" data-cat-save>${c.id ? 'ذخیره' : 'افزودن'}</button>${c.id ? `<button class="icon" data-cat-del aria-label="حذف">${ic('x')}</button>` : ''}</td></tr>`).join('')}
        </tbody></table></div></section>
      <section class="box"><h2>خودروها</h2>
        <form class="row add-v" data-vadd>
          <input name="maker" list="makers" placeholder="سازنده (مثلاً ایران‌خودرو)" required><datalist id="makers">${makers.map((m) => `<option value="${esc(m)}">`).join('')}</datalist>
          <input name="model" placeholder="مدل (مثلاً پژو ۴۰۵)" required><input name="engine" dir="ltr" placeholder="موتور (اختیاری)">
          <button class="btn">${ic('plus')}افزودن خودرو</button></form>
        ${makers.map((mk) => `<div class="vlist"><h3>${esc(mk)}</h3>${META.vehicles.filter((v) => v.maker === mk).map((v) => `
          <div class="vrow" data-vid="${v.id}"><input name="maker" value="${esc(v.maker)}"><input name="model" value="${esc(v.model)}"><input name="engine" dir="ltr" value="${esc(v.engine)}" placeholder="موتور">
            <input name="sort" class="xs" inputmode="numeric" value="${fa(v.sort)}"><button class="btn sm soft" data-v-save>ذخیره</button><button class="icon" data-v-del aria-label="حذف">${ic('x')}</button></div>`).join('')}</div>`).join('')}
      </section>`;
    view.onclick = async (e) => {
      const b = e.target.closest('button');
      if (!b) return;
      const tr = b.closest('[data-cat]'), vr = b.closest('[data-vid]');
      const val = (el, n) => $(`[name="${n}"]`, el);
      if (b.matches('[data-cat-save]')) {
        await api('category_save', { id: tr.dataset.cat, name: val(tr, 'name').value, slug: val(tr, 'slug').value, icon: val(tr, 'icon').value, intro: val(tr, 'intro').value, sort: num(val(tr, 'sort').value), active: val(tr, 'active').checked });
        toast('ذخیره شد');
        routes.catalog();
      }
      if (b.matches('[data-cat-del]') && confirmBox('این دسته حذف شود؟')) { await api('category_delete', { id: tr.dataset.cat }); routes.catalog(); }
      if (b.matches('[data-v-save]')) {
        await api('vehicle_save', { id: vr.dataset.vid, maker: val(vr, 'maker').value, model: val(vr, 'model').value, engine: val(vr, 'engine').value, sort: num(val(vr, 'sort').value) });
        toast('ذخیره شد');
      }
      if (b.matches('[data-v-del]') && confirmBox('این خودرو و ارتباطش با محصولات حذف شود؟')) { await api('vehicle_delete', { id: vr.dataset.vid }); routes.catalog(); }
    };
    $('[data-vadd]', view).addEventListener('submit', async (e) => {
      e.preventDefault();
      const f = e.target;
      await api('vehicle_save', { maker: f.maker.value, model: f.model.value, engine: f.engine.value, sort: 999 });
      toast('خودرو اضافه شد');
      routes.catalog();
    });
  };

  /* ---------- settings ---------- */
  routes.settings = async () => {
    const s = await get('settings');
    view.onclick = null;
    const site = s.site, pay = s.payment, sh = s.shipping;
    const field = (k, label, extra = '') => `<label class="f">${label}<input name="${k}" value="${esc(site[k])}" ${extra}></label>`;
    view.innerHTML = `<h1>تنظیمات</h1>
      <form class="box" data-site><h2>اطلاعات فروشگاه</h2>
        <div class="grid2">
          ${field('name', 'نام فروشگاه')}${field('brand', 'نام لاتین', 'dir="ltr"')}${field('legal_name', 'نام حقوقی شرکت')}${field('tagline', 'شعار کوتاه')}
          ${field('phone', 'تلفن ثابت', 'dir="ltr"')}${field('mobile', 'موبایل پشتیبانی', 'dir="ltr"')}${field('whatsapp', 'واتساپ', 'dir="ltr"')}${field('telegram', 'آیدی تلگرام', 'dir="ltr"')}
          ${field('instagram', 'آیدی اینستاگرام', 'dir="ltr"')}${field('email', 'ایمیل', 'dir="ltr"')}${field('hours', 'ساعات کاری')}
          <label class="f wide">نشانی<input name="address" value="${esc(site.address)}"></label>
          <label class="f wide">درباره ما<textarea name="about" rows="3">${esc(site.about)}</textarea></label>
          <label class="f wide">قوانین و شرایط (خالی = متن پیش‌فرض)<textarea name="terms" rows="4">${esc(site.terms)}</textarea></label>
          <label class="f wide">کد نماد اعتماد (اینماد) — کد HTML دریافتی از enamad.ir<textarea name="enamad" rows="2" dir="ltr">${esc(site.enamad)}</textarea></label>
        </div><button class="btn">ذخیره</button></form>

      <form class="box" data-pay><h2>پرداخت</h2>
        <div class="grid2">
          <label class="f">مرچنت‌کد زرین‌پال<input name="zarinpal_merchant" dir="ltr" value="${esc(pay.zarinpal_merchant)}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></label>
          <div class="f checks"><label class="ck"><input type="checkbox" name="zarinpal_sandbox"${pay.zarinpal_sandbox ? ' checked' : ''}> حالت آزمایشی (Sandbox)</label></div>
          <div class="f checks wide"><label class="ck"><input type="checkbox" name="card_enabled"${pay.card_enabled ? ' checked' : ''}> کارت به کارت</label><label class="ck"><input type="checkbox" name="call_enabled"${pay.call_enabled ? ' checked' : ''}> ثبت سفارش و هماهنگی تلفنی</label></div>
          <label class="f">شماره کارت<input name="card_number" dir="ltr" value="${esc(site.card_number)}"></label>
          <label class="f">نام صاحب کارت<input name="card_holder" value="${esc(site.card_holder)}"></label>
          <label class="f">بانک<input name="card_bank" value="${esc(site.card_bank)}"></label>
        </div>
        <p class="hint">پرداخت آنلاین فقط وقتی نمایش داده می‌شود که مرچنت‌کد وارد شده باشد. تا دریافت اینماد و درگاه، «کارت به کارت» و «هماهنگی تلفنی» فعال بمانند.</p>
        <button class="btn">ذخیره</button></form>

      <form class="box" data-ship><h2>ارسال</h2>
        <p class="muted">هزینه = پایه + (هر کیلوگرم اضافه × نرخ هر کیلو). استان‌ها در سه منطقه قیمتی قرار می‌گیرند.</p>
        <label class="f half">ارسال رایگان برای سفارش‌های بالای (تومان، صفر = غیرفعال)<input name="free_over" inputmode="numeric" value="${money(sh.free_over)}" data-money></label>
        <div class="tbl-wrap"><table class="tbl ship"><thead><tr><th>فعال</th><th>نام روش</th><th>زمان تحویل</th><th>پس‌کرایه</th><th>سقف وزن (kg)</th><th>پایه منطقه ۱/۲/۳</th><th>هر کیلو اضافه ۱/۲/۳</th></tr></thead><tbody>
          ${sh.methods.map((m) => `<tr data-m="${esc(m.id)}"><td><label class="sw"><input type="checkbox" name="active"${m.active ? ' checked' : ''}><i></i></label></td>
            <td><input name="name" value="${esc(m.name)}"><input name="note" value="${esc(m.note || '')}" placeholder="توضیح (اختیاری)"></td><td><input name="eta" value="${esc(m.eta)}"></td>
            <td><label class="sw"><input type="checkbox" name="cod"${m.cod ? ' checked' : ''}><i></i></label></td><td><input class="xs" name="max_kg" inputmode="numeric" value="${fa(m.max_kg || 0)}"></td>
            <td class="tri">${[0, 1, 2].map((z) => `<input name="base${z}" inputmode="numeric" data-money value="${money(m.base[z])}">`).join('')}</td>
            <td class="tri">${[0, 1, 2].map((z) => `<input name="kg${z}" inputmode="numeric" data-money value="${money(m.per_kg[z])}">`).join('')}</td></tr>`).join('')}
        </tbody></table></div>
        <h3>منطقه‌بندی استان‌ها</h3>
        <div class="zones">${s.provinces.map((p) => `<label>${esc(p)}<select name="z:${esc(p)}">${[1, 2, 3].map((z) => opt(z, 'منطقه ' + fa(z), sh.zones[p] || 3)).join('')}</select></label>`).join('')}</div>
        <button class="btn">ذخیره</button></form>

      <form class="box" data-pw><h2>تغییر رمز مدیر</h2>
        <div class="grid2"><label class="f">رمز فعلی<input type="password" name="current" required autocomplete="current-password"></label><label class="f">رمز جدید (حداقل ۸ کاراکتر)<input type="password" name="new" required minlength="8" autocomplete="new-password"></label></div>
        <button class="btn">تغییر رمز</button></form>`;
    view.addEventListener('input', (e) => { if (e.target.matches('[data-money]')) { const n = num(e.target.value); e.target.value = n ? money(n) : '۰'; } });
    const fd = (f) => Object.fromEntries(new FormData(f));
    $('[data-site]', view).onsubmit = async (e) => { e.preventDefault(); await api('settings_save', { site: fd(e.target) }); toast('ذخیره شد'); };
    $('[data-pay]', view).onsubmit = async (e) => {
      e.preventDefault();
      const f = e.target;
      await api('settings_save', {
        payment: { zarinpal_merchant: f.zarinpal_merchant.value, zarinpal_sandbox: f.zarinpal_sandbox.checked, card_enabled: f.card_enabled.checked, call_enabled: f.call_enabled.checked },
        site: { card_number: en(f.card_number.value), card_holder: f.card_holder.value, card_bank: f.card_bank.value },
      });
      toast('ذخیره شد');
    };
    $('[data-ship]', view).onsubmit = async (e) => {
      e.preventDefault();
      const f = e.target;
      const methods = $$('[data-m]', f).map((tr) => {
        const v = (n) => $(`[name="${n}"]`, tr);
        return { id: tr.dataset.m, name: v('name').value, note: v('note').value, eta: v('eta').value, active: v('active').checked, cod: v('cod').checked, max_kg: num(v('max_kg').value),
          base: [0, 1, 2].map((z) => num(v('base' + z).value)), per_kg: [0, 1, 2].map((z) => num(v('kg' + z).value)) };
      });
      const zones = Object.fromEntries($$('[name^="z:"]', f).map((s) => [s.name.slice(2), +s.value]));
      await api('settings_save', { shipping: { free_over: num(f.free_over.value), methods, zones } });
      toast('ذخیره شد');
    };
    $('[data-pw]', view).onsubmit = async (e) => {
      e.preventDefault();
      await api('password', fd(e.target));
      e.target.reset();
      toast('رمز تغییر کرد');
    };
  };

  view.tabIndex = -1;
  route();
  get('dashboard').then((d) => {
    const set = (k, n) => { const b = $(`[data-badge="${k}"]`); if (b) { b.textContent = fa(n); b.hidden = !n; } };
    set('orders', d.toHandle); set('customers', d.wholesalePending); set('alerts', d.alerts);
  }).catch(() => {});
})();
