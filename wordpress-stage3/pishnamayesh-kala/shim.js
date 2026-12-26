// فقط برای پیش‌نمایش: به‌جای سرور پاسخ نمونه می‌دهد. در سایت نصب نمی‌شود.
(() => {
  if (window !== parent && innerWidth < 700) document.documentElement.style.scrollbarWidth = 'none';
  try { window.localStorage.setItem('cnp', '1'); } catch {
    const data = new Map();
    Object.defineProperty(window, 'localStorage', { value: { getItem: k => data.get(k) ?? null, setItem: (k, v) => data.set(k, String(v)), removeItem: k => data.delete(k) } });
  }
  const bag = () => { try { return JSON.parse(sessionStorage.getItem('cnp-bag') || '[]'); } catch { return []; } };
  const config = window.CLASSIC_NAV;
  if (config) config.bag = bag();

  let note, timer, items;
  function say(text, time = 3200) {
    if (!note) {
      note = document.createElement('p');
      note.setAttribute('role', 'status');
      note.style.cssText = 'position:fixed;z-index:99999;inset-inline:16px;top:76px;margin:0 auto;width:fit-content;max-width:min(calc(100% - 32px),520px);padding:12px 18px;border-radius:14px;background:#1a1314;color:#fff;font-size:14px;line-height:1.8;text-align:center';
      document.body.append(note);
    }
    note.textContent = text; note.hidden = false;
    clearTimeout(timer); timer = setTimeout(() => { note.hidden = true; }, time);
  }
  const digits = s => s.replace(/[۰-۹٠-٩]/g, c => c.charCodeAt(0) % 16);
  const plain = s => digits(s).replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/[ۀهٔة]/g, 'ه').replace(/[أإآ]/g, 'ا').replace(/[\u200c\u064b-\u0655]/g, '').toLowerCase();
  const real = window.fetch.bind(window);
  const answer = data => new Response(JSON.stringify(data), { headers: { 'Content-Type': 'application/json' } });
  window.fetch = async (input, options) => {
    const query = new URL(input.url || input, location.href).searchParams, ajax = query.get('wc-ajax');
    if (options?.body?.get?.('action') === 'cns_wanted') {
      if (options.body.get('do') === 'cancel') {
        if (!options.body.get('code')) return answer({ state: 'code', message: 'پیش‌نمایش است و پیامکی نمی‌رود. در سایت کدی به همان شماره پیامک می‌شود. این‌جا هر عددی بنویسید.' });
        return answer({ state: 'off', message: 'درخواست لغو شد. (پیش‌نمایش)' });
      }
      const ok = /^(0|\+?98|0098)?9\d{9}$/.test(digits(options.body.get('phone')).replace(/[\s()-]/g, ''));
      return answer({ ok, message: ok ? 'پیش‌نمایش است و چیزی ثبت نشد. در سایت همین‌جا نوشته می‌شود: ثبت شد، با همین شماره خبر می‌دهیم.' : 'شماره‌ی موبایل درست نیست. مثل ۰۹۱۲۳۴۵۶۷۸۹ بنویسید.' });
    }
    if (ajax === 'cn_items') {
      items ??= await (await real('items.json')).json();
      const words = plain(query.get('q') || '').split(/\s+/).filter(Boolean);
      const found = query.has('ids') ? query.get('ids').split(',').filter(id => items[id]) : Object.keys(items).filter(id => words.every(w => plain(items[id].words).includes(w))).slice(0, 8);
      return answer({ html: found.map(id => items[id][query.get('recent') ? 'recent' : 'row']).join('') });
    }
    if (ajax === 'cn_bag') {
      const id = options.body.get('id'), list = [...new Set([...bag(), id])];
      try { sessionStorage.setItem('cnp-bag', JSON.stringify(list)); } catch { /* حافظه بسته است. */ }
      return answer({ ok: true, bag: list });
    }
    return real(input, options);
  };
  document.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link) return;
    const url = new URL(link.href, location.href), stop = text => { event.preventDefault(); event.stopPropagation(); say(text, 7000); };
    if (url.host === 'wa.me') stop('پیش‌نمایش است و واتس‌اپ باز نمی‌شود. پیام آماده در سایت: ' + (url.searchParams.get('text') || 'بدون متن'));
    else if (url.host === 't.me' || url.host.endsWith('instagram.com')) stop('در سایت، همین دکمه صفحه‌ی کلاسیک ناو را باز می‌کند.');
    else if (link.hasAttribute('data-off')) stop('این صفحه در پیش‌نمایش نیست؛ این‌جا فقط چند صفحه‌ی کالا باز می‌شود.');
    else if (link.origin !== location.origin && /^http/.test(link.href)) { link.target = '_blank'; link.rel = 'noopener'; }
  }, true);
  document.addEventListener('submit', event => { if (event.target.matches('[data-off]')) { event.preventDefault(); say('این فرم در پیش‌نمایش فرستاده نمی‌شود.'); } });
})();
