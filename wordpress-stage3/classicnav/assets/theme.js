// رفتار صفحه‌ها؛ برگرفته از site.js سایت اصلی. ساختار صفحه را وردپرس می‌سازد و اینجا فقط زنده می‌شود.
(() => {
  const config = window.CLASSIC_NAV || {};
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const money = n => new Intl.NumberFormat('fa-IR').format(n);
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  function animate(element, frames, options) {
    if (!reduceMotion.matches) return element?.animate?.(frames, options);
  }
  const readSaved = () => {
    try { return JSON.parse(localStorage.getItem('classic-nav-saved') || '[]'); }
    catch { return []; }
  };
  const saved = new Set(readSaved());
  const save = () => {
    try { localStorage.setItem('classic-nav-saved', JSON.stringify([...saved])); }
    catch { /* Saving is optional if browser storage is disabled. */ }
  };

  // صفحه را سرور می‌سازد؛ اینجا فقط بخش‌های data-part بدون بارگذاری دوباره عوض می‌شوند. اگر نشد، همان نشانی باز می‌شود.
  async function fetchPart(url, pages = 1, signal) {
    const address = new URL(url, location.href);
    address.searchParams.set('cn_part', '1');
    if (pages > 1) address.searchParams.set('cn_pages', pages);
    const response = await fetch(address, { credentials: 'same-origin', signal });
    if (!response.ok) throw Error();
    return $('main', new DOMParser().parseFromString(await response.text(), 'text/html'));
  }
  const part = (name, root = document) => $(`[data-part="${name}"]`, root);
  const swap = (name, next) => { const now = part(name); if (now && part(name, next)) now.replaceChildren(...part(name, next).childNodes); };
  const cardsChanged = () => { refreshSaved(); document.dispatchEvent(new Event('cn-cards')); };

  // «نمایش بیشتر» در ویترین و قصه‌ها
  const grid = part('grid');
  if (grid) {
    // با «عقب» برگشتن، همان تعداد کالا و همان جای صفحه را برمی‌گرداند.
    if (history.state?.cnPages > 1) {
      const { cnPages, cnY } = history.state;
      fetchPart(location.href, cnPages).then(next => {
        swap('grid', next); swap('more', next); cardsChanged();
        scrollTo({ top: cnY || 0, behavior: 'instant' });
      }).catch(() => {});
    }
    addEventListener('pagehide', () => { if (history.state?.cnPages > 1) history.replaceState({ ...history.state, cnY: scrollY }, ''); });
    document.addEventListener('click', async event => {
      const more = event.target.closest('[data-more]');
      if (!more || event.metaKey || event.ctrlKey || event.shiftKey) return;
      event.preventDefault();
      if (more.hasAttribute('aria-busy')) return;
      more.setAttribute('aria-busy', 'true');
      try {
        const next = await fetchPart(more.href);
        if (!more.isConnected) return; // در این فاصله فیلتر عوض شده است.
        const cards = [...part('grid', next).children];
        grid.append(...cards);
        swap('more', next);
        history.replaceState({ ...history.state, cnPages: (history.state?.cnPages || 1) + 1 }, '');
        cardsChanged();
        cards.forEach(card => animate(card, [{ opacity: 0 }, { opacity: 1 }], 260));
        $('a', cards[0])?.focus({ preventScroll: true });
      } catch { location.href = more.href; }
    });
  }

  // دسته، جست‌وجو، فیلتر و مرتب‌سازی ویترین
  const form = $('[data-shop-form]');
  if (form) {
    const queryInput = $('[data-catalog-search]');
    const remember = () => { try { sessionStorage.setItem('classic-nav-shop', location.pathname + location.search); } catch { /* Optional. */ } };
    remember();
    let request, timer;
    async function show(url, { category = false } = {}) {
      clearTimeout(timer);
      request?.abort();
      const mine = request = new AbortController();
      grid.setAttribute('aria-busy', 'true');
      try {
        const next = await fetchPart(url, 1, mine.signal);
        const focused = form.contains(document.activeElement) && document.activeElement.name;
        ['title', 'used', 'selects', 'before', 'count', 'clear', 'grid', 'more'].forEach(name => swap(name, next));
        $('[data-empty]').hidden = $('[data-empty]', next).hidden;
        const links = $$('.filter', next);
        $$('.filter').forEach((link, i) => {
          const on = links[i]?.classList.contains('active');
          link.classList.toggle('active', on);
          on ? link.setAttribute('aria-current', 'page') : link.removeAttribute('aria-current');
        });
        form.action = $('[data-shop-form]', next).action;
        if (category) for (const name of ['q', 'min', 'max', 'sort']) form.elements[name].value = $('[data-shop-form]', next).elements[name].value;
        if (focused && !form.contains(document.activeElement)) form.elements[focused]?.focus();
        document.title = next.dataset.title;
        history[category ? 'pushState' : 'replaceState'](null, '', url);
        remember();
        cardsChanged();
        animate(grid, [{ opacity: .8 }, { opacity: 1 }], 180);
      } catch (error) {
        if (error.name !== 'AbortError') location.href = url;
      } finally {
        if (request === mine) grid.removeAttribute('aria-busy');
      }
    }
    function address() {
      const url = new URL(form.action);
      for (const [name, value] of new FormData(form)) if (value.trim()) url.searchParams.set(name, value.trim());
      return url.href;
    }
    const typed = event => { if (event.target.matches('input')) { clearTimeout(timer); timer = setTimeout(() => show(address()), 300); } };
    form.addEventListener('input', typed);
    form.addEventListener('change', event => {
      if (event.target.matches('[data-subcategory]')) show(event.target.value, { category: true });
      else if (event.target.matches('select')) show(address());
    });
    form.addEventListener('submit', event => { event.preventDefault(); show(address()); });
    $('.filters').addEventListener('click', event => {
      const link = event.target.closest('a');
      if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
      event.preventDefault();
      // جست‌وجو، بازه‌ی قیمت و ترتیب با رفتن به دسته‌ی دیگر می‌مانند؛ فیلترهای خود دسته نه.
      const url = new URL(link.href);
      for (const name of ['q', 'min', 'max', 'sort']) if (form.elements[name].value.trim()) url.searchParams.set(name, form.elements[name].value.trim());
      for (const name of ['era', 'ruler']) if (form.elements[name]?.value) url.searchParams.set(name, form.elements[name].value);
      show(url.href, { category: true });
    });
    $('.catalog-status').addEventListener('click', event => { if (event.target.closest('[data-clear]')) show(form.dataset.home, { category: true }); });
    addEventListener('popstate', () => location.reload());
    const more = $('.catalog-more');
    document.addEventListener('click', event => { if (more.open && event.target.isConnected && !more.contains(event.target)) more.open = false; });
    more.addEventListener('keydown', event => { if (event.key === 'Escape') { more.open = false; $('summary', more).focus(); } });
  }

  // گالری صفحه‌ی کالا
  const photo = $('[data-product-photo]');
  if (photo) {
    const name = $('[data-detail-title]').textContent;
    const caption = $('.image-caption');
    const sides = $$('.gallery-side');
    const dialog = $('#photo-viewer');
    const enlarged = $('img', dialog);
    let selected = 0;
    function showSide(index) {
      selected = index;
      const { src, srcset, label } = sides[index].dataset;
      photo.srcset = srcset;
      photo.src = src;
      photo.alt = `${label} — ${name}`;
      caption.textContent = sides.length === 1 ? `${label} · یک عکس در دسترس` : label;
      sides.forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
    }
    sides.forEach((button, index) => button.addEventListener('click', () => showSide(index)));
    $('[data-flip]').addEventListener('click', () => showSide((selected + 1) % sides.length));
    $('[data-zoom]').addEventListener('click', () => {
      enlarged.src = sides[selected].dataset.src; // فایل اصلی، فقط برای نمای بزرگ
      enlarged.alt = photo.alt;
      enlarged.classList.remove('enlarged');
      $('[data-enlarge]').setAttribute('aria-pressed', 'false');
      dialog.showModal();
    });
    $('[data-enlarge]').addEventListener('click', event => {
      event.currentTarget.setAttribute('aria-pressed', String(enlarged.classList.toggle('enlarged')));
    });
    $('[data-copy-code]').addEventListener('click', async () => {
      const code = $('[data-order-code]'), status = $('[data-code-status]');
      try {
        await navigator.clipboard.writeText(code.textContent);
        status.textContent = 'کد کالا کپی شد.';
      } catch {
        status.textContent = 'کد کالا را انتخاب و کپی کنید.';
      }
    });
  }

  function refreshSaved() {
    $$('[data-save-count]').forEach(el => el.textContent = saved.size ? money(saved.size) : '');
    $$('.saved-trigger:not([data-stay])').forEach(el => el.hidden = !saved.size);
    $$('[data-save]').forEach(button => {
      const on = saved.has(button.dataset.save);
      button.classList.toggle('is-saved', on); button.setAttribute('aria-pressed', String(on));
      button.setAttribute('aria-label', `${on ? 'حذف از' : 'افزودن به'} علاقه‌مندی‌ها`);
    });
  }
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-save]');
    if (button) { const id = button.dataset.save; saved.has(id) ? saved.delete(id) : saved.add(id); save(); refreshSaved(); animate(button, [{ scale: .88 }, { scale: 1.12 }, { scale: 1 }], 230); }
  });
  refreshSaved();

  // جست‌وجو و علاقه‌مندی‌ها: فقط همان چند کالا، وقتی پنجره باز می‌شود از سرور می‌آیند.
  const fill = async (area, params, empty, signal) => {
    try {
      const response = await fetch(`${config.items}&${new URLSearchParams(params)}`, { credentials: 'same-origin', signal });
      if (!response.ok) throw Error();
      area.innerHTML = (await response.json()).html || `<p class="dialog-empty">${empty}</p>`;
    } catch (error) {
      if (error.name !== 'AbortError') area.innerHTML = '<p class="dialog-empty">پاسخ فروشگاه دریافت نشد. دوباره تلاش کنید.</p>';
    }
  };
  const searchDialog = $('[data-search-dialog]');
  const searchInput = $('[data-search-input]');
  const searchResults = $('[data-search-results]');
  let searching, searchTimer;
  function renderSearch(delay = 0) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      searching?.abort();
      searching = new AbortController();
      fill(searchResults, { q: searchInput.value.trim() }, 'کالایی با این عبارت پیدا نشد.', searching.signal);
    }, delay);
  }
  $$('[data-open-search]').forEach(button => button.addEventListener('click', () => { renderSearch(); searchDialog.showModal(); searchInput.focus(); }));
  searchInput?.addEventListener('input', () => renderSearch(250));
  const savedDialog = $('[data-saved-dialog]');
  $$('[data-open-saved]').forEach(button => button.addEventListener('click', () => {
    fill($('[data-saved-results]'), { ids: [...saved].join(',') }, 'هنوز کالایی ذخیره نکرده‌اید. با نشانِ روی هر کارت، آن را به این فهرست اضافه کنید.');
    savedDialog?.showModal();
  }));
  for (const dialog of [searchDialog, savedDialog]) dialog?.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });

  $('[data-menu-toggle]')?.addEventListener('click', event => {
    const button = event.currentTarget, menu = $('[data-mobile-nav]');
    const open = button.getAttribute('aria-expanded') !== 'true';
    button.setAttribute('aria-expanded', String(open)); button.setAttribute('aria-label', open ? 'بستن فهرست' : 'باز کردن فهرست');
    menu.getAnimations().forEach(animation => animation.cancel());
    if (open) menu.hidden = false;
    menu.inert = !open;
    const entered = { opacity: 1, translate: '0 0' };
    const exited = { opacity: 0, translate: '0 -5px' };
    const animation = animate(menu, open ? [exited, entered] : [entered, exited], {
      duration: 150, easing: 'ease-out', fill: 'both'
    });
    if (animation) animation.onfinish = () => { menu.hidden = !open; animation.cancel(); };
    else menu.hidden = !open;
  });
  // منوی ویترین: Escape می‌بندد تا موس یا فوکوس از آن بیرون برود.
  document.querySelectorAll('.nav-drop').forEach(drop => {
    drop.addEventListener('keydown', event => { if (event.key === 'Escape') { drop.classList.add('is-shut'); drop.querySelector('a').focus(); } });
    const reopen = () => drop.classList.remove('is-shut');
    drop.addEventListener('mouseleave', reopen);
    drop.addEventListener('focusout', event => { if (!drop.contains(event.relatedTarget)) reopen(); });
  });
  document.addEventListener('keydown', event => {
    const toggle = $('[data-menu-toggle][aria-expanded="true"]');
    if (event.key === 'Escape' && toggle && !$('dialog[open]')) {
      toggle.click();
      toggle.focus();
    }
  });
})();

// مشتری ثابت: کالاهای دیده‌شده و زمان بازدید قبلی فقط در مرورگر خودش می‌ماند. سایت فقط زمان انتشار کالاهای تازه را می‌فرستد
// و شمردن همین‌جا انجام می‌شود. (تا صفحه‌ی اصلی تازه روشن نشود، چیزی ذخیره نمی‌شود.)
;(() => {
  const { fresh, seen } = window.CLASSIC_NAV || {};
  if (!fresh) return;
  const read = (name, empty) => JSON.parse(localStorage.getItem(name) || empty);
  try {
    if (seen) {
      const list = read('classic-nav-seen', '[]').filter(id => id !== seen);
      localStorage.setItem('classic-nav-seen', JSON.stringify([seen, ...list].slice(0, 12)));
    }
    // نیم ساعت بی‌کاری یعنی بازدید تازه؛ تا پایان همین بازدید، تعداد ثابت می‌ماند.
    const now = Date.now() / 1000, visit = read('classic-nav-visit', '{}');
    if (visit.last && now - visit.last > 1800) visit.before = visit.last;
    visit.last = now;
    localStorage.setItem('classic-nav-visit', JSON.stringify(visit));
    const count = visit.before ? fresh.filter(time => time > visit.before).length : 0;
    if (!count) return;
    const number = count.toLocaleString('fa-IR');
    document.querySelectorAll('[data-since]').forEach(link => {
      link.innerHTML = `${number} قطعه‌ی تازه<span> از آخرین بازدید شما</span>`;
      link.setAttribute('aria-label', `${number} قطعه‌ی تازه از آخرین بازدید شما`);
      link.hidden = false;
    });
    document.querySelectorAll('[data-since-count]').forEach(badge => {
      badge.textContent = number;
      badge.hidden = false;
      const link = badge.closest('a');
      link.setAttribute('aria-label', `ویترین، ${number} قطعه‌ی تازه`);
      link.search = '?sort=new';
    });
  } catch { /* بدون حافظه‌ی مرورگر، فقط این شمارش نیست. */ }
})();

// سبد خرید: همان سبد ووکامرس است؛ دکمه‌ها فوری واکنش نشان می‌دهند و سرور پشت صحنه ثبت می‌کند.
;(() => {
  const config = window.CLASSIC_NAV || {};
  const el = id => document.getElementById(id);
  const digits = s => s.replace(/[۰-۹٠-٩]/g, c => c.charCodeAt(0) % 16);
  const badge = el('bagCount'), feedback = el('bagMessage'), announcement = el('bagAnnouncement');
  let bag = config.bag || [];
  function play(element, frames, duration) {
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) element?.animate?.(frames, duration);
  }
  const announce = message => { if (announcement) announcement.textContent = message; };
  const total = () => bag.length.toLocaleString('fa-IR');
  function count(pulse = false) {
    if (badge) {
      const label = total(), changed = badge.textContent !== label;
      badge.textContent = label;
      badge.hidden = !bag.length;
      badge.parentElement.setAttribute('aria-label', `سبد خرید، ${label} کالا`);
      if (changed && pulse && bag.length) play(badge, [{ scale: .75 }, { scale: 1.17 }, { scale: 1 }], 260);
    }
    document.querySelectorAll('[data-buy]').forEach(button => {
      const included = bag.includes(button.dataset.buy);
      button.textContent = included ? 'در سبد خرید' : 'افزودن به سبد خرید';
      button.classList.toggle('is-in-bag', included);
    });
  }
  // درخواست‌ها پشت سر هم می‌روند تا دو کلیک سریع روی هم ننویسند.
  let queue = Promise.resolve();
  const send = (op, id, qty = 1) => queue = queue.catch(() => {}).then(async () => {
    const response = await fetch(config.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ op, id, qty }) });
    if (!response.ok) throw Error();
    return response.json();
  });
  // تعداد: پیش از افزودن فقط انتخاب است؛ اگر کالا در سبد باشد، سبد هم عوض می‌شود.
  const stepper = id => [...document.querySelectorAll('[data-qty]')].find(box => box.dataset.qty === id);
  const quantity = id => +stepper(id)?.dataset.value || 1;
  function show(box, value) {
    box.dataset.value = value;
    box.querySelector('output').textContent = value.toLocaleString('fa-IR');
    box.querySelector('[data-step="-1"]').disabled = value <= 1;
    box.querySelector('[data-step="1"]').disabled = value >= +box.dataset.max;
  }
  document.addEventListener('click', async event => {
    const step = event.target.closest('[data-step]'), box = step?.closest('[data-qty]');
    if (!box) return;
    const id = box.dataset.qty, before = +box.dataset.value;
    const value = Math.min(+box.dataset.max, Math.max(1, before + +step.dataset.step));
    if (value === before) return;
    show(box, value);
    if (!bag.includes(id)) return;
    const inCart = box.closest('#basket');
    try {
      const result = await send('set', id, value);
      if (!result.ok) throw Error();
      if (inCart && +box.dataset.value === value) document.dispatchEvent(new CustomEvent('cn-basket', { detail: { html: result.basket, id, step: step.dataset.step } }));
    } catch {
      show(box, before);
      if (inCart) el('notice').textContent = 'این تعداد موجود نیست یا تغییر ذخیره نشد.';
      else tell('این تعداد موجود نیست یا تغییر ذخیره نشد.');
    }
  });
  function tell(message, button) {
    feedback.querySelector('span').textContent = message;
    feedback.hidden = false;
    announce(`${message} ${total()} کالا در سبد خرید.`);
    if (button) play(button, [{ scale: .96 }, { scale: 1 }], 180);
    play(feedback, [{ opacity: .5, translate: '0 -5px' }, { opacity: 1, translate: '0 0' }], 200);
  }
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-buy]');
    if (!button) return;
    const product = { id: button.dataset.buy, name: button.dataset.title };
    if (bag.includes(product.id)) { tell(`${product.name} در سبد خرید است.`, button); return; }
    bag = [...bag, product.id];
    count(true);
    tell(`${product.name} به سبد خرید اضافه شد.`, button);
    const undo = message => { bag = bag.filter(id => id !== product.id); count(); tell(message); };
    send('add', product.id, quantity(product.id)).then(result => { if (!result.ok) undo('موجودی یا قیمت تغییر کرده است. ویترین را دوباره بررسی کنید.'); })
      .catch(() => undo('پاسخ فروشگاه دریافت نشد. دوباره تلاش کنید.'));
  });
  feedback?.querySelector('button').addEventListener('click', () => {
    feedback.hidden = true;
    document.querySelector('.bag')?.focus();
  });
  count();
  document.addEventListener('cn-cards', () => count());
  // برگشت با دکمه‌ی «عقب» مرورگر صفحه‌ی قدیمی را نشان می‌دهد؛ تازه شود تا سبد درست باشد.
  addEventListener('pageshow', event => { if (event.persisted) location.reload(); });

  const basket = el('basket'), flow = el('flow');
  if (!basket) return;
  let shopUrl = config.shop;
  try {
    const search = sessionStorage.getItem('classic-nav-shop');
    if (search?.startsWith('/') && !search.startsWith('//')) shopUrl = search;
  } catch { /* Optional. */ }
  document.querySelector('[data-continue-shopping]').href = shopUrl;
  const notify = message => { el('notice').textContent = message; };

  const lastOrder = flow.querySelector('[data-last-order]')?.dataset.lastOrder;
  try { if (lastOrder) localStorage.navLastOrder = lastOrder; } catch { /* Optional. */ }
  function dress() {
    const empty = basket.querySelector('[data-empty-shop]');
    if (empty) empty.href = shopUrl;
    let last = '';
    try { last = localStorage.navLastOrder || ''; } catch { /* Optional. */ }
    if (last.startsWith(location.origin + '/')) {
      const button = document.createElement('button');
      button.textContent = 'پیگیری آخرین سفارش';
      button.onclick = () => { location.href = last; };
      basket.append(button);
    }
  }
  dress();
  const form = () => flow.querySelector('form.checkout');
  document.addEventListener('cn-basket', ({ detail }) => {
    basket.innerHTML = detail.html;
    notify('');
    dress();
    const box = stepper(detail.id);
    (box?.querySelector(`[data-step="${detail.step}"]:not(:disabled)`) || box?.querySelector('[data-step]:not(:disabled)'))?.focus();
  });
  basket.addEventListener('click', async event => {
    if (event.target.closest('#next')) {
      if (form()) { flow.querySelector('input').focus({ preventScroll: true }); flow.scrollIntoView({ block: 'nearest' }); }
      else location.href = config.checkout;
      return;
    }
    const button = event.target.closest('[data-remove]');
    if (!button) return;
    const index = [...basket.querySelectorAll('[data-remove]')].indexOf(button);
    button.disabled = true;
    try {
      const result = await send('remove', button.dataset.remove);
      bag = result.bag;
      basket.innerHTML = result.basket;
      notify('');
      dress(); count();
      if (form()) flow.replaceChildren();
      const buttons = basket.querySelectorAll('[data-remove]');
      (buttons[Math.min(index, buttons.length - 1)] || basket.querySelector('[data-empty-shop]'))?.focus();
      play(basket, [{ opacity: .75 }, { opacity: 1 }], 170);
      announce(`${button.dataset.title || 'کالا'} از سبد حذف شد. ${total()} کالا در سبد خرید.`);
    } catch { button.disabled = false; notify('تغییر سبد ذخیره نشد. دوباره تلاش کنید.'); }
  });

  if (flow.hasAttribute('data-focus')) {
    flow.querySelector('input')?.focus({ preventScroll: true });
    flow.scrollIntoView({ block: 'nearest' });
  }
  flow.querySelector('[data-refresh]')?.addEventListener('click', () => location.reload());
  flow.querySelector('[data-copy-card]')?.addEventListener('click', async event => {
    try { await navigator.clipboard.writeText(event.currentTarget.dataset.copyCard); notify('شماره کارت کپی شد.'); }
    catch { notify('شماره کارت را انتخاب و کپی کنید.'); }
  });

  // فرم گیرنده: بررسی پیش از فرستادن؛ ثبت سفارش با خود ووکامرس است.
  const warn = message => { const box = el('warn'); if (box) box.textContent = message; };
  function invalid() {
    const fields = form().elements, value = name => fields[name].value.trim();
    for (const name of ['billing_postcode', 'billing_phone']) fields[name].value = digits(value(name)).replace(/[\s-]/g, '');
    const first = !value('billing_first_name'), last = !value('billing_last_name');
    if (first || last || value('billing_address_1').length < 12) return ['نام، نام خانوادگی و نشانی کامل را وارد کنید.', first ? 'billing_first_name' : last ? 'billing_last_name' : 'billing_address_1'];
    if (!/^\d{10}$/.test(value('billing_postcode'))) return ['کد پستی ۱۰ رقمی را بررسی کنید.', 'billing_postcode'];
    if (!/^09\d{9}$/.test(value('billing_phone'))) return ['شماره موبایل ۱۱ رقمی را بررسی کنید.', 'billing_phone'];
  }
  if (form() && window.jQuery) {
    const $ = window.jQuery;
    $(form()).on('checkout_place_order', () => {
      const problem = invalid();
      if (problem) { warn(problem[0]); form().elements[problem[1]].focus(); return false; }
      notify('در حال بررسی…');
      return true;
    });
    $(document.body).on('checkout_error', () => {
      const box = form().querySelector('.woocommerce-NoticeGroup-checkout, .woocommerce-error');
      notify('');
      warn(box?.textContent.replace(/\s+/g, ' ').trim() || 'اطلاعات سفارش را بررسی کنید.');
      flow.querySelectorAll('.woocommerce-NoticeGroup-checkout, .woocommerce-error').forEach(node => node.remove());
    });
  }
})();
