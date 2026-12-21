// حساب مشتری: ورود و ثبت‌نام با کد یک‌بارمصرف (پیامک یا ایمیل) و پنل سفارش، علاقه‌مندی، آدرس و اطلاعات.
// سرور: Supabase. ورود با /auth/v1/otp و /auth/v1/verify؛ داده‌ها با REST و سیاست‌های RLS.
(() => {
  const SB = 'https://mhymsicwiyulbifdpoqn.supabase.co';
  const KEY = 'sb_publishable_jkH4Avr93J-2o0btct1gbg_Fzf7lgbr';
  const STORE = 'classic-nav-session';
  // فقط برای دیدن ظاهر پنل روی رایانه‌ی سازنده، بدون سرور.
  const DEMO = location.hostname === 'localhost' && new URLSearchParams(location.search).has('demo');

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fa = n => new Intl.NumberFormat('fa-IR').format(n);
  const latin = v => String(v || '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // ۰۹۱۲… یا ۹۱۲… یا +98912… → +98912…
  function normalPhone(v) {
    let p = latin(v).replace(/[\s()-]/g, '');
    if (p.startsWith('0098')) p = '+' + p.slice(2);
    else if (p.startsWith('98') && p.length === 12) p = '+' + p;
    else if (p.startsWith('09')) p = '+98' + p.slice(1);
    else if (p.startsWith('9') && p.length === 10) p = '+98' + p;
    return /^\+989\d{9}$/.test(p) ? p : '';
  }
  const normalEmail = v => { const e = String(v || '').trim().toLowerCase(); return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(e) ? e : ''; };
  const showPhone = p => p ? '0' + String(p).replace(/^\+?98/, '').replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3') : '';

  // ---- سرور
  let session = null;
  try { session = JSON.parse(localStorage.getItem(STORE)); } catch { session = null; }
  const save = s => { session = s; if (s) localStorage.setItem(STORE, JSON.stringify(s)); else localStorage.removeItem(STORE); };

  async function call(path, { method = 'GET', body, auth = true, prefer } = {}) {
    const headers = { apikey: KEY, 'Content-Type': 'application/json' };
    if (auth && session) headers.Authorization = `Bearer ${session.access_token}`;
    if (prefer) headers.Prefer = prefer;
    const r = await fetch(SB + path, { method, headers, body: body && JSON.stringify(body) });
    const data = r.status === 204 ? null : await r.json().catch(() => null);
    if (!r.ok) throw Object.assign(new Error(data?.msg || data?.message || data?.error_description || r.statusText), { status: r.status, code: data?.error_code || data?.code });
    return data;
  }
  async function fresh() {
    if (!session) return null;
    if (session.expires_at * 1000 - Date.now() > 60e3) return session;
    try {
      const s = await call('/auth/v1/token?grant_type=refresh_token', { method: 'POST', auth: false, body: { refresh_token: session.refresh_token } });
      save(s); return s;
    } catch { save(null); return null; }
  }
  const sendCode = target => call('/auth/v1/otp', { method: 'POST', auth: false, body: { ...target, create_user: true } });
  async function verify(target, token) {
    const s = await call('/auth/v1/verify', { method: 'POST', auth: false, body: { ...target, token, type: target.phone ? 'sms' : 'email' } });
    save(s); return s;
  }

  // ---- ورود
  const auth = $('[data-auth]'), panel = $('[data-panel]');
  const sendForm = $('[data-send-form]'), verifyForm = $('[data-verify-form]');
  const message = $('[data-auth-message]');
  let method = 'phone', target = null, timer = 0;
  const say = (box, text, ok = false) => { box.textContent = text; box.classList.toggle('is-ok', ok); };
  const why = error => error.status === 429 || /rate/i.test(error.message) ? 'چند دقیقه صبر کنید و دوباره امتحان کنید.'
    : /expired|invalid/i.test(error.message) ? 'کد درست نیست یا وقتش تمام شده. دوباره بفرستید.'
    : error.status === 400 && /provider|disabled|unsupported/i.test(error.message) ? 'ورود با این روش هنوز فعال نشده. از روش دیگر استفاده کنید.'
    : 'ارتباط برقرار نشد. اینترنت را بررسی کنید و دوباره امتحان کنید.';

  $$('.auth-tabs [role=tab]').forEach(tab => tab.addEventListener('click', () => pick(tab.dataset.method)));
  $('.auth-tabs').addEventListener('keydown', event => {
    if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    pick(method === 'phone' ? 'email' : 'phone'); $(`[data-method=${method}]`).focus();
  });
  function pick(next) {
    method = next;
    $$('.auth-tabs [role=tab]').forEach(t => { const on = t.dataset.method === next; t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; });
    $('.auth-tabs').dataset.on = next;
    sendForm.setAttribute('aria-labelledby', `tab-${next}`);
    $('[data-phone-field]').hidden = next !== 'phone';
    $('[data-email-field]').hidden = next !== 'email';
    say(message, '');
  }

  function countdown(seconds) {
    const again = $('[data-resend]'), label = $('[data-timer]');
    clearInterval(timer); again.disabled = true;
    const tick = () => {
      label.textContent = seconds > 0 ? `(${fa(seconds)})` : '';
      if (seconds-- <= 0) { clearInterval(timer); again.disabled = false; }
    };
    tick(); timer = setInterval(tick, 1000);
  }

  async function send() {
    const button = $('button[type=submit]', sendForm);
    button.disabled = true;
    try {
      if (!DEMO) await sendCode(target);
      $('[data-sent-to]').textContent = target.phone ? showPhone(target.phone) : target.email;
      sendForm.hidden = true; $('.auth-tabs').hidden = true; verifyForm.hidden = false;
      say(message, ''); countdown(60);
      $('.auth-code').value = ''; $('.auth-code').focus();
    } catch (error) { say(message, why(error)); }
    finally { button.disabled = false; }
  }
  sendForm.addEventListener('submit', event => {
    event.preventDefault();
    if (method === 'phone') {
      const phone = normalPhone(sendForm.phone.value);
      if (!phone) { say(message, 'شماره‌ی موبایل را درست وارد کنید؛ مثل ۰۹۱۲۳۴۵۶۷۸۹.'); sendForm.phone.focus(); return; }
      target = { phone: phone.slice(1) };
    } else {
      const email = normalEmail(sendForm.email.value);
      if (!email) { say(message, 'ایمیل را درست وارد کنید؛ مثل name@example.com.'); sendForm.email.focus(); return; }
      target = { email };
    }
    send();
  });
  $('[data-resend]').addEventListener('click', send);
  $('[data-change]').addEventListener('click', () => {
    clearInterval(timer); verifyForm.hidden = true; sendForm.hidden = false; $('.auth-tabs').hidden = false; say(message, '');
  });
  const codeInput = $('.auth-code');
  codeInput.addEventListener('input', () => {
    codeInput.value = latin(codeInput.value).replace(/\D/g, '').slice(0, 6);
    if (codeInput.value.length === 6) verifyForm.requestSubmit();
  });
  verifyForm.addEventListener('submit', async event => {
    event.preventDefault();
    const code = codeInput.value;
    if (code.length !== 6) { say(message, 'کد ۶ رقمی را وارد کنید.'); return; }
    const button = $('button[type=submit]', verifyForm);
    button.disabled = true;
    try {
      if (DEMO) save({ access_token: 'demo', expires_at: Date.now() / 1000 + 3600, user: { id: 'demo', ...target } });
      else await verify(target, code);
      clearInterval(timer); open();
    } catch (error) { say(message, why(error)); codeInput.select(); }
    finally { button.disabled = false; }
  });

  // ---- پنل
  const panelMessage = $('[data-panel-message]');
  const products = window.CLASSIC_NAV_PRODUCTS || [];
  const demoData = { profile: { full_name: '', phone: '', email: '' }, addresses: [], orders: [] };
  let profile = {};

  function tab(name) {
    $$('[data-tab]').forEach(a => { if (a.dataset.tab === name) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    $$('[data-pane]').forEach(p => { p.hidden = p.dataset.pane !== name; });
    say(panelMessage, '');
    if (name === 'saved') renderSaved();
  }
  $$('[data-tab]').forEach(a => a.addEventListener('click', event => { event.preventDefault(); history.replaceState(null, '', '#' + a.dataset.tab); tab(a.dataset.tab); }));

  async function open() {
    if (!DEMO && !(await fresh())) { auth.hidden = false; panel.hidden = true; return; }
    auth.hidden = true; panel.hidden = false;
    const user = session.user || {};
    const first = ['orders', 'saved', 'addresses', 'profile'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'orders';
    tab(first);
    renderSavedCount();
    try {
      profile = DEMO ? demoData.profile : (await call(`/rest/v1/profiles?id=eq.${user.id}&select=*`))[0] || {};
    } catch { profile = {}; }
    profile.phone ||= user.phone ? '+' + user.phone.replace(/^\+/, '') : '';
    profile.email ||= user.email || '';
    $('[data-hello-name]').textContent = profile.full_name ? `، ${profile.full_name.split(' ')[0]}` : '';
    $('[data-hello-id]').innerHTML = `<bdi dir="ltr">${esc(profile.phone ? showPhone(profile.phone) : profile.email)}</bdi>`;
    const form = $('[data-profile-form]');
    form.full_name.value = profile.full_name || '';
    form.phone.value = profile.phone ? showPhone(profile.phone) : '';
    form.email.value = profile.email || '';
    // اگر با شماره آمده، شماره عوض نمی‌شود؛ اگر با ایمیل، ایمیل.
    form.phone.readOnly = Boolean(user.phone); form.email.readOnly = Boolean(user.email);
    if (!profile.full_name) { tab('profile'); say(panelMessage, 'خوش آمدید! اسمتان را بنویسید تا سفارش‌ها به نام شما ثبت شود.', true); form.full_name.focus(); }
    renderOrders(); renderAddresses();
  }

  // سفارش‌ها با همان شماره‌ی پیگیری‌ای خوانده می‌شوند که سبد خرید در این مرورگر نگه داشته است.
  const status = { pending: 'در انتظار تأیید موجودی', pay: 'در انتظار پرداخت', review: 'رسید در حال بررسی', approved: 'در حال آماده‌سازی', sent: 'ارسال شد', cancelled: 'لغو شد' };
  const tokens = () => { try { const all = JSON.parse(localStorage.navOrders || '[]'); return localStorage.navLast && !all.includes(localStorage.navLast) ? [localStorage.navLast, ...all] : all; } catch { return []; } };
  const lookup = t => fetch(SB + '/rest/v1/rpc/nav_checkout', { method: 'POST', headers: { apikey: KEY, 'Content-Type': 'application/json' }, body: JSON.stringify({ t }) }).then(r => r.ok ? r.json() : null).catch(() => null);
  async function renderOrders() {
    const box = $('[data-orders]');
    box.innerHTML = '<p class="panel-empty">در حال بارگذاری…</p>';
    const orders = DEMO ? demoData.orders : (await Promise.all(tokens().slice(0, 20).map(lookup))).filter(Boolean);
    if (!orders.length) { box.innerHTML = '<div class="panel-empty"><p>هنوز سفارشی از این دستگاه ثبت نشده.</p><a class="button button-dark" href="shop.html">رفتن به ویترین</a></div>'; return; }
    box.innerHTML = orders.map(o => `<article class="order">
      <header><strong>سفارش <bdi dir="ltr">${esc(o.code)}</bdi></strong><span class="order-status is-${esc(o.status)}">${status[o.status] || esc(o.status)}</span></header>
      ${o.total ? `<p>${fa(o.total)} تومان</p>` : ''}
      <ul>${(o.items || []).map(id => { const p = products.find(x => x.id === id); return `<li><a href="product.html?id=${encodeURIComponent(id)}">${esc(p?.name || id)}</a></li>`; }).join('')}</ul>
      ${o.tracking ? `<p class="order-track">کد رهگیری پست: <bdi dir="ltr">${esc(o.tracking)}</bdi></p>` : ''}
      ${['pay', 'review', 'pending'].includes(o.status) ? '<a class="text-link" href="cart.html">پیگیری و پرداخت در سبد خرید <span>←</span></a>' : ''}
    </article>`).join('') + '<p class="panel-note">سفارش‌هایی که از این مرورگر ثبت شده‌اند اینجا دیده می‌شوند.</p>';
  }

  const savedIds = () => { try { return JSON.parse(localStorage.getItem('classic-nav-saved') || '[]'); } catch { return []; } };
  function renderSavedCount() { const n = savedIds().length; $('[data-saved-count]').textContent = n ? fa(n) : ''; }
  function renderSaved() {
    const ids = savedIds();
    const list = products.filter(p => ids.includes(p.id));
    $('[data-saved]').innerHTML = list.length ? list.map(p => `<a class="saved-card" href="product.html?id=${encodeURIComponent(p.id)}">
      ${p.photos?.length ? `<img src="assets/products/${p.id}-${p.photos[0]}-small.webp?v=clean26" alt="" loading="lazy">` : '<span></span>'}
      <strong>${esc(p.name)}</strong><small>${p.price ? fa(p.price) + ' تومان' : 'استعلام قیمت'}</small></a>`).join('')
      : '<div class="panel-empty"><p>هنوز چیزی ذخیره نکرده‌اید. با نشان قلب روی هر کالا، آن را اینجا نگه دارید.</p><a class="button button-dark" href="shop.html">رفتن به ویترین</a></div>';
  }

  let addresses = [];
  async function renderAddresses() {
    try { addresses = DEMO ? demoData.addresses : await call('/rest/v1/addresses?select=*&order=created_at.desc'); } catch { addresses = []; }
    $('[data-address-list]').innerHTML = addresses.map(a => `<article class="address">
      <div><strong>${esc(a.name)}</strong> · <bdi dir="ltr">${esc(showPhone(normalPhone(a.phone)) || a.phone)}</bdi><p>${esc(a.province)}، ${esc(a.city)}، ${esc(a.line)}</p><small>کد پستی <bdi dir="ltr">${esc(a.postal)}</bdi></small></div>
      <button type="button" data-remove="${esc(a.id)}">حذف</button></article>`).join('');
    $$('[data-remove]').forEach(b => b.addEventListener('click', async () => {
      try { if (!DEMO) await call(`/rest/v1/addresses?id=eq.${b.dataset.remove}`, { method: 'DELETE' }); else demoData.addresses = demoData.addresses.filter(a => a.id !== b.dataset.remove); renderAddresses(); }
      catch { say(panelMessage, 'حذف نشد. دوباره امتحان کنید.'); }
    }));
  }
  $('[data-address-form]').addEventListener('submit', async event => {
    event.preventDefault();
    const f = event.currentTarget;
    const row = Object.fromEntries(['name', 'phone', 'province', 'city', 'line', 'postal'].map(k => [k, latin(f[k].value).trim()]));
    if (Object.values(row).some(v => !v)) { say(panelMessage, 'همه‌ی خانه‌ها را پر کنید.'); return; }
    if (!normalPhone(row.phone)) { say(panelMessage, 'شماره‌ی گیرنده درست نیست.'); f.phone.focus(); return; }
    if (!/^\d{10}$/.test(row.postal)) { say(panelMessage, 'کد پستی ۱۰ رقم است.'); f.postal.focus(); return; }
    try {
      if (DEMO) demoData.addresses.unshift({ ...row, id: String(Date.now()) });
      else await call('/rest/v1/addresses', { method: 'POST', body: { ...row, user_id: session.user.id }, prefer: 'return=minimal' });
      f.reset(); say(panelMessage, 'آدرس ذخیره شد.', true); renderAddresses();
    } catch { say(panelMessage, 'ذخیره نشد. دوباره امتحان کنید.'); }
  });

  $('[data-profile-form]').addEventListener('submit', async event => {
    event.preventDefault();
    const f = event.currentTarget;
    const phoneRaw = f.phone.value.trim(), phone = phoneRaw ? normalPhone(phoneRaw) : '';
    const emailRaw = f.email.value.trim(), email = emailRaw ? normalEmail(emailRaw) : '';
    if (phoneRaw && !phone) { say(panelMessage, 'شماره‌ی موبایل درست نیست.'); f.phone.focus(); return; }
    if (emailRaw && !email) { say(panelMessage, 'ایمیل درست نیست.'); f.email.focus(); return; }
    const row = { id: session.user.id, full_name: f.full_name.value.trim(), phone: phone || null, email: email || null };
    try {
      if (DEMO) Object.assign(demoData.profile, row);
      else await call('/rest/v1/profiles', { method: 'POST', body: row, prefer: 'resolution=merge-duplicates,return=minimal' });
      say(panelMessage, 'ذخیره شد.', true);
      $('[data-hello-name]').textContent = row.full_name ? `، ${row.full_name.split(' ')[0]}` : '';
    } catch { say(panelMessage, 'ذخیره نشد. دوباره امتحان کنید.'); }
  });

  $('[data-logout]').addEventListener('click', async () => {
    try { if (!DEMO) await call('/auth/v1/logout', { method: 'POST' }); } catch { /* خروج محلی کافی است. */ }
    save(null); location.hash = ''; location.reload();
  });

  pick('phone');
  if (session) open();
})();
