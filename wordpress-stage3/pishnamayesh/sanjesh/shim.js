// فقط برای پیش‌نمایش: به‌جای سرور، پاسخ‌های نمونه می‌دهد. در سایت نصب نمی‌شود.
(() => {
  // گوشی نوار اسکرول پهن ندارد؛ در قاب گوشی هم پنهان می‌شود تا عرض صفحه همان ۳۹۰ بماند.
  if (window !== parent && innerWidth < 700) document.documentElement.style.scrollbarWidth = 'none';
  const shell = document.currentScript?.hasAttribute('data-shell');
  const [design, page] = shell ? location.hash.slice(1).split('/') : [location.pathname.split('/').pop().split('-')[0]];
  const wanted = (location.hash.match(/^#v-(new|back)$/) || [])[1];
  let store;
  try { store = window.localStorage; store.setItem('cnp', '1'); } catch {
    const data = new Map();
    store = { getItem: k => data.get(k) ?? null, setItem: (k, v) => data.set(k, String(v)), removeItem: k => data.delete(k) };
    Object.defineProperty(window, 'localStorage', { value: store });
  }
  // مشتری ثابت نمونه: ده روز پیش آمده و پنج کالا دیده است. بازدیدکننده‌ی تازه: هیچ.
  if (wanted || !store.getItem('cnp-visitor')) {
    const visitor = wanted === 'new' ? 'new' : 'back';
    if (store.getItem('cnp-visitor') !== visitor) {
      store.setItem('cnp-visitor', visitor);
      store.setItem('classic-nav-seen', visitor === 'back' ? '["coin-thaler","note-young-shah","medal-cyrus","coin-naser","gold-mashhad"]' : '[]');
      store.setItem('classic-nav-visit', visitor === 'back' ? JSON.stringify({ last: Date.now() / 1000 - 864000 }) : '{}');
    }
  }
  const config = window.CLASSIC_NAV;
  if (config?.fresh) config.fresh = config.fresh.map((_, i) => Date.now() / 1000 - (i < 5 ? 2 : 60) * 86400); // پنج کالا «تازه»
  const bag = () => { try { return JSON.parse(sessionStorage.getItem('cnp-bag') || '[]'); } catch { return []; } };
  if (config) config.bag = bag();

  let note, timer, data;
  const own = text => text.replaceAll('page.html#@', `page.html#${design}`).replaceAll('"@-', `"${design}-`);
  function say(text) {
    if (!note) {
      note = document.createElement('p');
      note.setAttribute('role', 'status');
      note.style.cssText = 'position:fixed;z-index:99999;inset-inline:16px;top:76px;margin:0 auto;width:fit-content;max-width:calc(100% - 32px);padding:12px 18px;border-radius:14px;background:#1a1314;color:#fff;font-size:14px;line-height:1.7;text-align:center';
      document.body.append(note);
    }
    note.textContent = text; note.hidden = false;
    clearTimeout(timer); timer = setTimeout(() => { note.hidden = true; }, 2600);
  }
  const plain = s => s.replace(/[۰-۹]/g, c => c.charCodeAt(0) % 16).replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/[ۀهٔة]/g, 'ه').replace(/[أإآ]/g, 'ا').replace(/[\u200c\u064b-\u0655]/g, '').toLowerCase();
  let items;
  const real = window.fetch.bind(window);
  const answer = data => new Response(JSON.stringify(data), { headers: { 'Content-Type': 'application/json' } });
  window.fetch = async (input, options) => {
    const url = new URL(input.url || input, location.href), q = url.searchParams, ajax = q.get('wc-ajax');
    if (ajax === 'cn_items') {
      items ??= await (await real('items.json')).json();
      const kind = q.get('recent') ? 'recent' : 'row';
      const words = plain(q.get('q') || '').split(/\s+/).filter(Boolean);
      const found = q.has('ids') ? q.get('ids').split(',').filter(id => items[id]) : Object.keys(items).filter(id => words.every(w => plain(items[id].words).includes(w))).slice(0, 8);
      return answer({ html: found.map(id => items[id][kind].replaceAll('page.html#@', `page.html#${design}`)).join('') });
    }
    if (ajax === 'cn_bag') {
      const list = [...new Set([...bag(), options.body.get('id')])];
      try { sessionStorage.setItem('cnp-bag', JSON.stringify(list)); } catch { /* Optional. */ }
      return answer({ ok: true, bag: list });
    }
    if (q.has('cn_part')) {
      const other = [...q.keys()].some(k => !['cn_part', 'cn_pages'].includes(k) && q.get(k)), next = data?.pages[url.hash.split('/')[1]];
      if (other || !next) { say('این فیلتر در پیش‌نمایش کار نمی‌کند؛ در خود سایت کار می‌کند.'); return new Promise(() => {}); }
      return new Response(own(next.m));
    }
    return real(input, options);
  };
  for (const name of ['pushState', 'replaceState']) {
    const original = history[name].bind(history);
    history[name] = (...args) => { try { original(...args); } catch { /* قاب پیش‌نمایش */ } };
  }
  document.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link) return;
    if (shell && /page\.html#/.test(link.href) && !link.closest('[data-more], .category-links, .filters')) { event.preventDefault(); event.stopPropagation(); go(link.href); }
    else if (link.hasAttribute('data-off')) { event.preventDefault(); event.stopPropagation(); say('این صفحه در پیش‌نمایش نیست؛ در سایت آزمایشی کار می‌کند.'); }
    else if (link.search === '?sort=new') { event.preventDefault(); event.stopPropagation(); go(`page.html#${design}/shop-new`); }
    else if (link.origin !== location.origin && /^http/.test(link.href)) { link.target = '_blank'; link.rel = 'noopener'; }
  }, true);
  document.addEventListener('submit', event => { if (event.target.matches('[data-off]')) { event.preventDefault(); say('این فرم در پیش‌نمایش فرستاده نمی‌شود.'); } });

  // بقیه‌ی صفحه‌ها: یک پوسته، متن از pages.json
  function go(href) { location.href = href; if (shell && href.includes('page.html')) location.reload(); }
  if (design === 'a') { document.querySelector('.cn-dock')?.remove(); document.body.classList.remove('has-dock'); }
  if (!shell) return;
  addEventListener('popstate', () => { if (location.hash.slice(1) !== `${design}/${page}`) location.reload(); });
  real('pages.json').then(r => r.json()).then(all => {
    data = all;
    const one = all.pages[page] || all.pages.shop, body = document.body;
    document.title = one.t;
    document.head.insertAdjacentHTML('beforeend', one.x);
    body.className = design === 'a' ? one.c.replace(' has-dock', '') : one.c;
    body.dataset.page = one.k;
    document.querySelectorAll('header a[href], .cn-dock a[href]').forEach(a => { a.href = a.getAttribute('href').replace(/^b-/, `${design}-`).replace('#b/', `#${design}/`); a.removeAttribute('aria-current'); });
    document.querySelector('main').outerHTML = own(one.m);
    document.querySelector('main').insertAdjacentHTML('afterend', own(all.ends[one.e]));
    if (design === 'a') document.querySelector('.cn-dock')?.remove();
    config.seen = one.s;
    const script = document.createElement('script');
    script.src = 't/assets/theme.js';
    document.body.append(script);
  });
})();
