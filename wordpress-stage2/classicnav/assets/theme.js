// رفتار صفحه‌ها؛ برگرفته از site.js سایت اصلی. ساختار صفحه را وردپرس می‌سازد و اینجا فقط زنده می‌شود.
(() => {
  const products = window.CLASSIC_NAV_PRODUCTS || [];
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const money = n => new Intl.NumberFormat('fa-IR').format(n);
  const normalize = value => value.toLocaleLowerCase('fa-IR')
    .replace(/[۰-۹٠-٩]/g, digit => String(digit.charCodeAt(0) % 16))
    .replace(/[٬,‌\s]/g, '').replace(/ي/g, 'ی').replace(/ك/g, 'ک');
  const searchText = product => normalize([
    product.name, product.ruler, product.era, product.year, product.serial, product.type, product.description, product.id
  ].join(' '));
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

  const availablePrice = p => Number.isFinite(p.price) && p.price > 0;
  const priceLabel = p => p.archive ? 'آرشیو' : availablePrice(p) ? `${money(p.price)} تومان` : 'استعلام قیمت';
  function thumbnail(product, decorative = false) {
    if (product.thumb) return `<img class="collectible-image product-photo" src="${product.thumb}" alt="${decorative ? '' : product.name}" loading="lazy" decoding="async">`;
    return '<span class="collectible-image missing-photo">عکس در دسترس نیست</span>';
  }
  const shop = $('[data-shop-grid]');
  if (shop) {
    const url = new URL(location.href);
    const buttons = $$('[data-filter]');
    let activeFilter = buttons.find(b => b.dataset.filter === (url.searchParams.get('category') || shop.dataset.category))?.dataset.filter || 'all';
    const inGroup = category => activeFilter === 'all' || category === activeFilter || (activeFilter === 'coin' && ['set','error'].includes(category));
    const sort = $('#sort-products');
    const queryInput = $('[data-catalog-search]');
    const eraFilter = $('[data-era-filter]');
    const rulerFilter = $('[data-ruler-filter]');
    const minInput = $('[data-price-min]');
    const maxInput = $('[data-price-max]');
    const resultCount = $('[data-result-count]');
    function selectGroup(era) {
      const eras = [...new Set(products.filter(p=>inGroup(p.category)).map(p=>p.era))];
      eraFilter.replaceChildren(new Option('همه‌ی دوره‌ها','all'), ...eras.map(e=>new Option(e,e)));
      eraFilter.value = eras.includes(era) ? era : 'all';
      buttons.forEach(b=>{
        const current = b.dataset.filter === activeFilter;
        b.classList.toggle('active',current);
        b.setAttribute('aria-pressed',String(current));
      });
    }
    function selectRulers(selected) {
      const rulers = [...new Set(products.filter(p => !p.archive && inGroup(p.category) && (eraFilter.value === 'all' || p.era === eraFilter.value)).map(p => p.ruler).filter(Boolean))];
      rulerFilter.replaceChildren(new Option('همهٔ شاهان', 'all'), ...rulers.map(r => new Option(r, r)));
      rulerFilter.value = rulers.includes(selected) ? selected : 'all';
    }
    selectGroup(url.searchParams.get('era'));
    selectRulers(url.searchParams.get('ruler'));
    for (const [key,field] of Object.entries({q:queryInput,min:minInput,max:maxInput,sort})) {
      if(url.searchParams.has(key)) field.value = url.searchParams.get(key);
    }
    let previousResults = '';
    function arrange() {
      const direction = sort?.value || 'featured';
      const query = normalize(queryInput.value);
      const era = eraFilter?.value || 'all';
      const minimum = minInput?.value === '' ? 0 : Number(minInput.value);
      const maximum = maxInput?.value === '' ? Infinity : Number(maxInput.value);
      for(const [key,value] of Object.entries({category:activeFilter,era,ruler:rulerFilter.value,q:queryInput.value,min:minInput.value,max:maxInput.value,sort:direction})) {
        if(!value || (key==='sort' && value==='featured') || (['category','era','ruler'].includes(key) && value==='all')) url.searchParams.delete(key);
        else url.searchParams.set(key,value);
      }
      if(location.href!==url.href) history.replaceState(null,'',url);
      try { sessionStorage.setItem('classic-nav-shop', url.search); } catch { /* Optional. */ }
      const currentOrder = $$('.product-card', shop);
      const cards = [...currentOrder];
      cards.sort((a, b) => direction !== 'featured' && (a.dataset.price === 'null' || b.dataset.price === 'null')
        ? Number(a.dataset.price === 'null') - Number(b.dataset.price === 'null')
        : direction === 'low' ? Number(a.dataset.price) - Number(b.dataset.price) : direction === 'high' ? Number(b.dataset.price) - Number(a.dataset.price) : products.findIndex(p => p.id === a.querySelector('[data-save]').dataset.save) - products.findIndex(p => p.id === b.querySelector('[data-save]').dataset.save));
      cards.forEach(el => {
        const matches = inGroup(el.dataset.category)
          && (!query || el.dataset.name.includes(query))
          && (era === 'all' || el.dataset.era === era)
          && (rulerFilter.value === 'all' || el.dataset.ruler === rulerFilter.value)
          && ((minInput.value === '' && maxInput.value === '') ||
            (el.dataset.price !== 'null' && Number(el.dataset.price) >= minimum && Number(el.dataset.price) <= maximum));
        el.hidden = !matches;
      });
      if (cards.some((card, index) => card !== currentOrder[index])) shop.append(...cards);
      const visible = cards.filter(card => !card.hidden);
      const resultKey = visible.map(card => $('[data-save]', card).dataset.save).join(',');
      if (resultKey !== previousResults) {
        animate(shop, [{ opacity: .8 }, { opacity: 1 }], 180);
        previousResults = resultKey;
      }
      const count = visible.length;
      const extra = [era !== 'all', rulerFilter.value !== 'all', minInput.value !== '' || maxInput.value !== ''].filter(Boolean).length;
      const filterCount = $('[data-filter-count]');
      if (filterCount) filterCount.textContent = extra ? ` (${money(extra)})` : '';
      $('[data-clear]').hidden = !extra && activeFilter === 'all' && !queryInput.value;
      if (resultCount) resultCount.textContent = minimum > maximum ? "حداقل قیمت باید کمتر از حداکثر یا برابر با آن باشد." : `${money(count)} کالا`;
      const empty = $('[data-empty]'); if (empty) empty.hidden = count > 0;
    }
    buttons.forEach(button => button.addEventListener('click', () => {
      activeFilter = button.dataset.filter;
      selectGroup(eraFilter.value);
      selectRulers(rulerFilter.value);
      arrange();
    }));
    $('[data-clear]').addEventListener('click',()=>{
      activeFilter='all';
      queryInput.value=minInput.value=maxInput.value='';
      sort.value='featured';
      selectGroup('all');
      selectRulers('all');
      arrange();
    });
    sort?.addEventListener('change', arrange);
    const more = $('.catalog-more');
    document.addEventListener('click', event => { if (more?.open && !more.contains(event.target)) more.open = false; });
    more?.addEventListener('keydown', event => { if (event.key === 'Escape') { more.open = false; $('summary', more).focus(); } });
    queryInput?.addEventListener('input', arrange);
    eraFilter.addEventListener('change', () => { selectRulers(rulerFilter.value); arrange(); });
    rulerFilter.addEventListener('change', arrange);
    minInput?.addEventListener('input', arrange);
    maxInput?.addEventListener('input', arrange);
    arrange();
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
      const { src, label } = sides[index].dataset;
      photo.src = src;
      photo.alt = `${label} — ${name}`;
      caption.textContent = sides.length === 1 ? `${label} · یک عکس در دسترس` : label;
      sides.forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
    }
    sides.forEach((button, index) => button.addEventListener('click', () => showSide(index)));
    $('[data-flip]').addEventListener('click', () => showSide((selected + 1) % sides.length));
    $('[data-zoom]').addEventListener('click', () => {
      enlarged.src = photo.src;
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
    $$('[data-open-saved]').forEach(el => el.hidden = !saved.size);
    $$('[data-save]').forEach(button => {
      const on = saved.has(button.dataset.save);
      button.classList.toggle('is-saved', on); button.setAttribute('aria-pressed', String(on));
      button.setAttribute('aria-label', `${on ? 'حذف از' : 'افزودن به'} علاقه‌مندی‌ها`);
    });
    const area = $('[data-saved-results]');
    if (area) area.innerHTML = products.filter(p => saved.has(p.id)).map(p => `<a class="saved-item" href="${p.url}">${thumbnail(p, true)}<span>${p.name}<small>${priceLabel(p)}</small></span><i>←</i></a>`).join('') || '<p class="dialog-empty">هنوز کالایی ذخیره نکرده‌اید. با نشانِ روی هر کارت، آن را به این فهرست اضافه کنید.</p>';
  }
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-save]');
    if (button) { const id = button.dataset.save; saved.has(id) ? saved.delete(id) : saved.add(id); save(); refreshSaved(); animate(button, [{ scale: .88 }, { scale: 1.12 }, { scale: 1 }], 230); }
  });
  refreshSaved();

  const searchDialog = $('[data-search-dialog]');
  const searchInput = $('[data-search-input]');
  const searchResults = $('[data-search-results]');
  function renderSearch(query = '') {
    const q = normalize(query);
    const hits = products.filter(p => searchText(p).includes(q)).slice(0, 5);
    if (searchResults) searchResults.innerHTML = hits.map(p => `<a class="search-item" href="${p.url}"><span>${p.name}<small>${p.era} · ${p.year}</small></span><strong>${priceLabel(p)}</strong></a>`).join('') || '<p class="dialog-empty">کالایی با این عبارت پیدا نشد.</p>';
  }
  $('[data-open-search]')?.addEventListener('click', () => { renderSearch(searchInput.value); searchDialog.showModal(); searchInput.focus(); });
  searchInput?.addEventListener('input', () => renderSearch(searchInput.value));
  const savedDialog = $('[data-saved-dialog]');
  $('[data-open-saved]')?.addEventListener('click', () => { refreshSaved(); savedDialog?.showModal(); });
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

// سبد خرید: همان سبد ووکامرس است؛ دکمه‌ها فوری واکنش نشان می‌دهند و سرور پشت صحنه ثبت می‌کند.
;(() => {
  const products = window.CLASSIC_NAV_PRODUCTS || [], config = window.CLASSIC_NAV || {};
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
    const product = products.find(item => item.checkout && item.id === button?.dataset.buy);
    if (!product) return;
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
  // برگشت با دکمه‌ی «عقب» مرورگر صفحه‌ی قدیمی را نشان می‌دهد؛ تازه شود تا سبد درست باشد.
  addEventListener('pageshow', event => { if (event.persisted) location.reload(); });

  const basket = el('basket'), flow = el('flow');
  if (!basket) return;
  let shopUrl = config.shop;
  try {
    const search = sessionStorage.getItem('classic-nav-shop');
    if (search?.startsWith('?') && !shopUrl.includes('?')) shopUrl += search;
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
    const product = products.find(item => item.id === button.dataset.remove);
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
      announce(`${product?.name || 'کالا'} از سبد حذف شد. ${total()} کالا در سبد خرید.`);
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
