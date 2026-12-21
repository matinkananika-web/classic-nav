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
  // راه‌های ارتباط: واتس‌اپ و تلگرام هر دو با همان شماره.
  const PHONE = '989125251251';
  const waLink = text => `https://wa.me/${PHONE}${text ? '?text=' + encodeURIComponent(text) : ''}`;
  const tgLink = 'https://t.me/classicnav';
  const waIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.2 20l1.1-4A8.6 8.6 0 1 1 8.6 19z"/><path d="M9 8.4c.2-.5.7-.6 1-.3l.8 1.6c.1.3 0 .6-.3.9l-.4.4a6 6 0 0 0 2.9 2.9l.4-.4c.3-.3.6-.4.9-.3l1.6.8c.3.3.2.8-.3 1-1.2.8-3.3.3-5.1-1.5S8.2 9.6 9 8.4z"/></svg>';
  const tgIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M21 4 3 11.2l6.4 2.2L18 7.6l-6.6 7.2 6 4.6z"/><path d="M9.4 13.4 10 19l2.6-3"/></svg>';
  window.CLASSIC_NAV_CONTACT = { waLink, tgLink };
  const dm = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9.1"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r=".8" fill="currentColor" stroke="none"/></svg>';
  const findIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="7.2"/><path d="m16.2 16.2 4.7 4.7"/></svg>';
  const savedIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5.2 20.8V4.7A1.7 1.7 0 0 1 7 3h10a1.7 1.7 0 0 1 1.8 1.7v16.1L12 16.6Z"/></svg>';

  const readSaved = () => {
    try { return JSON.parse(localStorage.getItem('classic-nav-saved') || '[]'); }
    catch { return []; }
  };
  const saved = new Set(readSaved());
  const save = () => {
    try { localStorage.setItem('classic-nav-saved', JSON.stringify([...saved])); }
    catch { /* Saving is optional if browser storage is disabled. */ }
  };

  const page = document.body.dataset.page || 'home';
  const nav = [
    ['ویترین', 'shop.html', 'shop'], ['قصه‌ها', 'story.html', 'story'],
    ['راهنمای اصالت', 'guide.html', 'guide'], ['درباره‌ی ما', 'about.html', 'about']
  ];
  // دسته‌های ویترین برای منوی کشویی؛ تعداد هر دسته از خود فهرست کالاها می‌آید.
  const stock = (window.CLASSIC_NAV_PRODUCTS || []).filter(p => !p.archive);
  const shopGroups = [
    ['همه‌ی کالاها', 'all'], ['سکه‌ها', 'coin'], ['اسکناس‌ها', 'banknote'],
    ['مدال‌ها', 'medal'], ['مجموعه‌ها', 'set'], ['خطای ضرب', 'error']
  ].map(([title, key]) => {
    const count = stock.filter(p => key === 'all' || p.category === key || (key === 'coin' && ['set', 'error'].includes(p.category))).length;
    return { title, href: key === 'all' ? 'shop.html' : `shop.html?category=${key}`, count };
  }).filter(g => g.count);
  const faNum = n => new Intl.NumberFormat('fa-IR').format(n);
  const shopMenu = shopGroups.map((g, i) => `<a href="${g.href}" style="--i:${i}"><span>${g.title}</span><small>${faNum(g.count)}</small></a>`).join('');
  const navLink = ([title, href, key]) => {
    const link = `<a href="${href}"${page === key ? ' aria-current="page"' : ''}>${title}</a>`;
    if (key !== 'shop' || !shopGroups.length) return link;
    return `<div class="nav-drop">${link.replace('>' + title + '<', ` aria-haspopup="true">${title}<svg class="nav-caret" aria-hidden="true" viewBox="0 0 12 12"><path d="M3 4.5 6 7.5 9 4.5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg><`)}<div class="nav-menu" aria-label="دسته‌های ویترین">${shopMenu}</div></div>`;
  };
  const mobileShop = shopGroups.length ? `<div class="mobile-groups">${shopGroups.map(g => `<a href="${g.href}">${g.title}</a>`).join('')}</div>` : '';
  const header = `<header class="site-header"><div class="wrap header-inner">
    <button class="icon-button mobile-menu-button" type="button" aria-label="باز کردن فهرست" aria-expanded="false" aria-controls="mobile-nav" data-menu-toggle><span class="hamburger"><i></i><i></i><i></i></span></button>
    <nav class="main-nav" aria-label="فهرست اصلی">${nav.map(navLink).join('')}</nav>
    <a class="brand" href="index.html" aria-label="کلاسیک ناو، صفحه‌ی اصلی"><img src="assets/coin-scene/logo.webp" alt="" width="900" height="253"></a>
    <div class="header-actions"><a class="icon-button account-link" aria-label="حساب کاربری" href="account.html"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20.5c1.2-3.6 4-5.4 7.5-5.4s6.3 1.8 7.5 5.4"/></svg></a><a class="icon-button bag" aria-label="سبد خرید" href="cart.html?v=live21"> <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 7h16l1 14H3zM8 9V6a4 4 0 0 1 8 0v3"/></svg><small id="bagCount" aria-hidden="true" hidden></small></a><button class="icon-button" type="button" aria-label="جست‌وجو" data-open-search>${findIcon}</button><button class="icon-button saved-trigger" type="button" aria-label="علاقه‌مندی‌ها" data-open-saved>${savedIcon}<span data-save-count aria-label="تعداد ذخیره‌شده">${saved.size || ''}</span></button></div>
  </div><div id="mobile-nav" class="mobile-nav" data-mobile-nav hidden>${nav.map(([title, href, key]) => `<a href="${href}"${page === key ? ' aria-current="page"' : ''}>${title}<span>←</span></a>${key === 'shop' ? mobileShop : ''}`).join('')}</div></header>
  <div id="bagAnnouncement" class="visually-hidden" role="status" aria-atomic="true"></div>
  <aside id="bagMessage" aria-label="وضعیت سبد خرید" hidden><span></span><a href="cart.html?v=live21">دیدن سبد خرید</a><button type="button" aria-label="بستن پیام">×</button></aside>
  <dialog class="site-dialog" data-search-dialog aria-labelledby="search-title"><form method="dialog" class="dialog-top"><strong id="search-title">جست‌وجو در ویترین</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form><label class="search-field">${findIcon}<input type="search" aria-label="نام، دوره، سریال یا کد کالا" placeholder="نام، دوره، سریال یا کد کالا…" autocomplete="off" data-search-input></label><div class="search-results" data-search-results></div><a class="dialog-footer-link" href="shop.html">مشاهده‌ی همه‌ی کالاها ←</a></dialog>
  <dialog class="site-dialog saved-dialog" data-saved-dialog aria-labelledby="saved-title"><form method="dialog" class="dialog-top"><strong id="saved-title">علاقه‌مندی‌ها</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form><div class="saved-results" data-saved-results></div></dialog>`;
  const footer = `<footer class="site-footer"><div class="wrap footer-top"><a class="footer-brand" href="index.html"><img src="assets/coin-scene/logo.webp" alt="کلاسیک ناو، سکه و اسکناس ایران" width="900" height="253"></a><p>نقره <i>·</i> اسکناس <i>·</i> سکه <i>·</i> کلکسیونی <i>·</i> آنتیک</p><div class="footer-social"><a href="https://www.instagram.com/classic.nav/" target="_blank" rel="noopener noreferrer" aria-label="اینستاگرام کلاسیک ناو">${dm}</a><a href="${waLink()}" target="_blank" rel="noopener noreferrer" aria-label="واتس‌اپ کلاسیک ناو">${waIcon}</a><a href="${tgLink}" target="_blank" rel="noopener noreferrer" aria-label="تلگرام کلاسیک ناو">${tgIcon}</a></div></div><div class="wrap footer-nav">${nav.map(([title, href]) => `<a href="${href}">${title}</a>`).join('')}</div><div class="wrap footer-bottom"><p>کلاسیک ناو فقط فروشنده است و از مردم سکه نمی‌خرد.</p><span>قصه‌ی هر قطعه، بخشی از ارزش آن است.</span></div></footer>`;
  $('[data-site-header]')?.insertAdjacentHTML('beforeend', header);
  $('[data-site-footer]')?.insertAdjacentHTML('beforeend', footer);

  const availablePrice = p => Number.isFinite(p.price) && p.price > 0;
  const priceLabel = p => p.archive ? 'آرشیو' : availablePrice(p) ? `${money(p.price)} تومان` : 'استعلام قیمت';
  const canBuy = p => availablePrice(p) && p.checkout;
  const storyUrl = p => `story.html?id=${encodeURIComponent(p.id)}`;
  const photoUrl = (product, side, small = false) => `assets/products/${product.id}-${side}${small ? '-small' : ''}.webp?v=clean26`;
  function thumbnail(product, decorative = false) {
    if (product.photos?.length) return `<img class="collectible-image product-photo" src="${photoUrl(product, product.photos[0], true)}" alt="${decorative ? '' : product.name}" loading="lazy" decoding="async">`;
    return '<span class="collectible-image missing-photo">عکس در دسترس نیست</span>';
  }
  function card(product) {
    const active = saved.has(product.id);
    return `<article class="product-card" data-category="${product.category}" data-price="${product.price}" data-era="${product.era}" data-ruler="${product.ruler}" data-name="${searchText(product)}">
      <a class="card-image-link" href="product.html?id=${encodeURIComponent(product.id)}" aria-label="جزئیات ${product.name}">${thumbnail(product)}</a>
      <button type="button" class="save-button${active ? ' is-saved' : ''}" data-save="${product.id}" aria-label="${active ? 'حذف از' : 'افزودن به'} علاقه‌مندی‌ها" aria-pressed="${active}">${savedIcon}</button>
      <div class="card-meta"><span>${product.era}</span><i></i><span>${product.year}</span></div><h3><a href="product.html?id=${encodeURIComponent(product.id)}">${product.name}</a></h3>
      ${product.serial ? `<p class="card-serial">سریال <bdi>${product.serial}</bdi></p>` : ''}
      <div class="card-purchase"><div class="card-price"><strong>${priceLabel(product)}</strong></div>${canBuy(product) ? `<button type="button" class="buy" data-buy="${product.id}">افزودن به سبد خرید</button>` : `<a class="buy" href="product.html?id=${product.id}">${availablePrice(product) ? 'مشاهدهٔ کالا' : 'استعلام قیمت'}</a>`}</div>
    </article>`;
  }

  const featured = $('[data-featured]');
  if (featured) featured.innerHTML = products.filter(p => !p.archive && availablePrice(p) && p.photos.length).slice(-Number(featured.dataset.featured)).reverse().map(card).join('');
  const shop = $('[data-shop-grid]');
  if (shop) {
    shop.innerHTML = products.filter(p => !p.archive).map(card).join('');
    const url = new URL(location.href);
    const buttons = $$('[data-filter]');
    let activeFilter = buttons.find(b => b.dataset.filter === url.searchParams.get('category'))?.dataset.filter || 'all';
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

  function renderProduct() {
    const params = new URLSearchParams(location.search);
    const product = params.has('id') ? products.find(item => item.id === params.get('id')) : products[0];
    if (!product) {
      document.title = 'کالا پیدا نشد | کلاسیک ناو';
      $('#main-content').innerHTML = '<div class="not-found-product"><h1>این کالا پیدا نشد</h1><a class="button button-dark" href="shop.html">بازگشت به ویترین</a></div>';
      return;
    }
    document.title = `${product.name} | کلاسیک ناو`;
    const title = $('[data-detail-title]'); if (title) title.textContent = product.name;
    const description = $('[data-detail-description]'); if (description) description.textContent = product.description;
    const period = $('[data-detail-period]'); if (period) period.textContent = product.year;
    const era = $('[data-detail-era]'); if (era) era.textContent = `${product.era} · ${product.year}`;
    const price = $('[data-detail-price]'); if (price) price.textContent = priceLabel(product);
    const orderButton = $('.order-button');
    if (canBuy(product)) orderButton.dataset.buy = product.id;
    else {
      orderButton.hidden = true;
      $('.availability').textContent = product.archive ? 'فروشی نیست' : 'استعلام موجودی از فروشگاه';
      const inquiry = $('.detail-info > p.shipping-note');
      if (product.archive) inquiry.hidden = true;
      else inquiry.innerHTML = `<a class="text-link" href="${waLink(`سلام، قیمت و موجودی «${product.name}» (کد ${product.id.toUpperCase()}) را می‌خواستم.`)}" target="_blank" rel="noopener noreferrer">استعلام قیمت در واتس‌اپ ←</a>`;
    }
    // پرسیدن درباره‌ی همین کالا؛ پیام آماده اسم و کد کالا را دارد.
    if (!product.archive) {
      const ask = document.createElement('div');
      ask.className = 'ask-row';
      const note = `سلام، درباره‌ی «${product.name}» (کد ${product.id.toUpperCase()}) سؤال دارم.\n${location.href}`;
      ask.innerHTML = `<span>سؤال درباره‌ی این کالا</span><a href="${waLink(note)}" target="_blank" rel="noopener noreferrer">${waIcon}واتس‌اپ</a><a href="${tgLink}" target="_blank" rel="noopener noreferrer">${tgIcon}تلگرام</a>`;
      $('.detail-info > p.shipping-note')?.after(ask);
    }
    const orderCode = $('[data-order-code]');
    if (orderCode) {
      orderCode.textContent = product.id.toUpperCase();
      orderCode.parentElement.hidden = false;
      $('[data-copy-code]').addEventListener('click', async () => {
        const status = $('[data-code-status]');
        try {
          await navigator.clipboard.writeText(orderCode.textContent);
          status.textContent = 'کد کالا کپی شد.';
        } catch {
          status.textContent = 'کد کالا را انتخاب و کپی کنید.';
        }
      });
    }
    const breadcrumb = $('[data-breadcrumb-product]'); if (breadcrumb) breadcrumb.textContent = product.type;
    const spec = $('[data-spec-list]');
    const facts = new Map([
      ['کشور', product.country], ['دوره', product.era],
      ...(product.ruler ? [['شاه', product.ruler]] : []),
      ...product.specs.map(([label, value]) => [label === 'تاریخ تقریبی' ? 'سال' : label, value]),
      ['درجه', 'نیازمند استعلام'], ['وضعیت ظاهری', 'نیازمند استعلام'],
      ...(canBuy(product) ? [['سقف سفارش', 'یک عدد از این نمونه']] : [])
    ]);
    if (!facts.has('سال') && /[۰-۹]/.test(product.year)) facts.set('سال', product.year);
    if (!facts.has('سال')) facts.set('سال', 'نیازمند استعلام');
    if (product.id === 'series-five-rial') facts.set('ارزش اسمی', '۵ ریال برای هر سکه');
    if (product.id === 'coin-error') facts.set('ارزش اسمی', '۵ ریال');
    if (spec) spec.innerHTML = [...facts].map(([label, value]) => `<div><dt>${label}</dt><dd>${value}</dd></div>`).join('');
    const image = $('[data-coin-image]');
    const photo = $('[data-product-photo]');
    const controls = $('.gallery-controls');
    const caption = $('.image-caption');
    const flip = $('[data-flip]');
    const zoom = $('[data-zoom]');
    const dialog = $('#photo-viewer');
    const enlarged = $('img', dialog);
    const labels = {'front':'رو', 'back':'پشت', 'front-2':'روی نمونهٔ دوم', 'back-2':'پشت نمونهٔ دوم', 'coin-2':'سکهٔ دوم', 'coin-3':'سکهٔ سوم', 'coin-4':'سکهٔ چهارم', 'reverse-sample':'پشت یکی از سکه‌ها', 'edge-sample':'لبهٔ یکی از سکه‌ها'};
    const label = side => product.id === 'series-five-rial' && side === 'front' ? 'سکهٔ اول' : labels[side];
    let selected = 0;
    function showSide(index) {
      selected = index;
      const side = product.photos[index];
      photo.src = photoUrl(product, side);
      photo.alt = `${label(side)} — ${product.name}`;
      caption.textContent = product.photos.length === 1 ? `${label(side)} · یک عکس در دسترس` : label(side);
      $$('button', controls).forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
    }
    image.classList.toggle('has-photo', product.photos.length > 0);
    image.classList.toggle('no-product-photo', !product.photos.length);
    const photoNote = $('.product-image-note');
    if (product.photoNote) photoNote.textContent = product.photoNote;
    else photoNote.hidden = product.photos.includes('back') || !product.photos.length;
    photo.hidden = !product.photos.length;
    zoom.hidden = !product.photos.length;
    flip.hidden = product.photos.length < 2;
    controls.replaceChildren();
    if (product.photos.length) {
      for (const [index, side] of product.photos.entries()) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'gallery-side';
        button.innerHTML = `<img src="${photoUrl(product, side, true)}" alt=""> <span>${label(side)}</span>`;
        button.addEventListener('click', () => showSide(index));
        controls.append(button);
      }
      showSide(0);
      flip.addEventListener('click', () => showSide((selected + 1) % product.photos.length));
      zoom.addEventListener('click', () => {
        enlarged.src = photo.src;
        enlarged.alt = photo.alt;
        enlarged.classList.remove('enlarged');
        $('[data-enlarge]').setAttribute('aria-pressed', 'false');
        dialog.showModal();
      });
      $('[data-enlarge]').addEventListener('click', event => {
        event.currentTarget.setAttribute('aria-pressed', String(enlarged.classList.toggle('enlarged')));
      });
    } else caption.textContent = 'عکس این نمونه در دسترس نیست';
    const story = $('.detail-story');
    story.innerHTML = `<div><h2>${product.story.title}</h2><p>${product.story.text.split('.')[0]}.</p>
      <a class="text-link" href="${storyUrl(product)}">خواندن قصهٔ کامل ←</a></div>`;
  }
  if (page === 'product') renderProduct();
  const storyContent = $('[data-stories]');
  if (storyContent) {
    const id = new URLSearchParams(location.search).get('id');
    const p = products.find(entry => entry.id === id);
    if (p) {
      document.title = `${p.story.title} | کلاسیک ناو`;
      storyContent.innerHTML = `<article class="story-reader"><a class="text-link" href="story.html">← همهٔ قصه‌ها</a><h1>${p.story.title}</h1>
        ${p.photos.length ? `<img class="product-photo" src="${photoUrl(p, p.photos[0])}" alt="${p.name}">` : ''}
        ${p.story.text.split('\n\n').map(paragraph => `<p>${paragraph}</p>`).join('')}
        ${p.story.sources?.map(([title, url]) => `<p><a class="text-link" href="${url}">${title} ←</a></p>`).join('') || ''}
        <a class="button button-dark" href="product.html?id=${p.id}">${p.archive ? 'مشاهده در آرشیو' : 'بازگشت به کالا'}</a></article>`;
    } else {
      storyContent.innerHTML = `<h1>${id ? 'قصه پیدا نشد' : 'قصه‌های سکه و اسکناس'}</h1><div class="product-grid">
        ${products.map(p => `<article class="product-card story-card"><a class="card-image-link" href="${storyUrl(p)}">${thumbnail(p, true)}<h2>${p.story.title}</h2></a><p>${p.name}</p></article>`).join('')}</div>`;
    }
  }
  const browse = $('[data-ruler-links]');
  if (browse) {
    const rulers = [...new Map(products.filter(p => p.ruler).map(p => [p.ruler, p.era]))];
    browse.innerHTML = rulers.map(([ruler, era]) => `<a class="browse-link" href="shop.html?${new URLSearchParams({ruler, era})}">${ruler}</a>`).join('');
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
    if (area) area.innerHTML = products.filter(p => saved.has(p.id)).map(p => `<a class="saved-item" href="product.html?id=${encodeURIComponent(p.id)}">${thumbnail(p, true)}<span>${p.name}<small>${priceLabel(p)}</small></span><i>←</i></a>`).join('') || '<p class="dialog-empty">هنوز کالایی ذخیره نکرده‌اید. با نشانِ روی هر کارت، آن را به این فهرست اضافه کنید.</p>';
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
    if (searchResults) searchResults.innerHTML = hits.map(p => `<a class="search-item" href="product.html?id=${encodeURIComponent(p.id)}"><span>${p.name}<small>${p.era} · ${p.year}</small></span><strong>${priceLabel(p)}</strong></a>`).join('') || '<p class="dialog-empty">کالایی با این عبارت پیدا نشد.</p>';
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
  $('[data-share]')?.addEventListener('click', async event => {
    const button = event.currentTarget;
    try { await navigator.share({ title: document.title, url: location.href }); }
    catch { try { await navigator.clipboard.writeText(location.href); button.textContent = 'پیوند کپی شد ✓'; } catch { button.textContent = 'نشانی صفحه را از نوار بالای مرورگر کپی کنید'; } }
  });
})();

;(()=>{
 const products=window.CLASSIC_NAV_PRODUCTS||[], el=id=>document.getElementById(id);
 const money=n=>n.toLocaleString('fa-IR')+' تومان', key='classic-bag', digits=s=>s.replace(/[۰-۹٠-٩]/g,c=>c.charCodeAt(0)%16);
 const bag = el('bagCount');
 const feedback = el('bagMessage');
 const announcement = el('bagAnnouncement');
 let basketVersion;
 function items() {
   try {
     const ids = JSON.parse(localStorage.getItem(key) || '[]');
     return Array.isArray(ids) ? products.filter(product => product.checkout && ids.includes(product.id)) : [];
   } catch { return []; }
 }
 function save(ids) {
   localStorage.setItem(key, JSON.stringify([...new Set(ids)]));
   count(true);
 }
 function count(pulse = false) {
   const list = items();
   const total = list.length;
   const label = total.toLocaleString('fa-IR');
   if (bag) {
     const changed = bag.textContent !== label;
     bag.textContent = label;
     bag.hidden = total === 0;
     bag.parentElement.setAttribute('aria-label', `سبد خرید، ${label} کالا`);
     if (changed && pulse && total) play(bag, [{ scale: .75 }, { scale: 1.17 }, { scale: 1 }], 260);
   }
   document.querySelectorAll('[data-buy]').forEach(button => {
     const included = list.some(product => product.id === button.dataset.buy);
     button.textContent = included ? 'در سبد خرید' : 'افزودن به سبد خرید';
     button.classList.toggle('is-in-bag', included);
   });
 }
 function play(element, frames, duration) {
   if (!matchMedia('(prefers-reduced-motion: reduce)').matches) element?.animate?.(frames, duration);
 }
 function announce(message) {
   announcement.textContent = message;
 }
 document.addEventListener('click', event => {
   const button = event.target.closest('[data-buy]');
   const product = products.find(item => item.checkout && item.id === button?.dataset.buy);
   if (!product) return;
   const list = items();
   const included = list.some(item => item.id === product.id);
   try {
     if (!included) save([...list.map(item => item.id), product.id]);
     const message = `${product.name} ${included ? 'در سبد خرید است.' : 'به سبد خرید اضافه شد.'}`;
     feedback.querySelector('span').textContent = message;
     feedback.hidden = false;
     announce(`${message} ${items().length.toLocaleString('fa-IR')} کالا در سبد خرید.`);
     play(button, [{ scale: .96 }, { scale: 1 }], 180);
     play(feedback, [{ opacity: .5, translate: '0 -5px' }, { opacity: 1, translate: '0 0' }], 200);
   } catch {
     announce('ذخیره‌سازی سبد خرید در مرورگر در دسترس نیست.');
     alert(announcement.textContent);
   }
 });
 feedback?.querySelector('button').addEventListener('click', () => {
   feedback.hidden = true;
   document.querySelector('.bag')?.focus();
 });
 const basket = el('basket'), flow = el('flow');
 function sync() {
   count();
   if (basket && basketVersion !== items().map(item => item.id).join(',')) render();
 }
 window.addEventListener('storage', event => { if (!event.key || event.key === key) sync(); });
 window.addEventListener('pageshow', sync);
 count();
 if (!basket) return;
 let shopUrl = 'shop.html';
 try {
   const search = sessionStorage.getItem('classic-nav-shop');
   if (search?.startsWith('?')) shopUrl += search;
 } catch { /* Optional. */ }
 document.querySelector('[data-continue-shopping]').href = shopUrl;
 const notify=s=>el('notice').textContent=s;
 function render(){
 flow.replaceChildren();notify('');const list=items();
 basketVersion=list.map(item=>item.id).join(',');
 basket.innerHTML=list.length?list.map(p=>`<div class="item">${p.photos.length ? `<img alt="" src="assets/products/${p.id}-${p.photos[0]}-small.webp?v=clean26">` : ''}<div><a href="product.html?id=${p.id}">${p.name}</a><br><span>۱ عدد · ${money(p.price)}</span></div><button class="remove" data-remove="${p.id}" aria-label="حذف ${p.name}">حذف</button></div>`).join('')+`<p>جمع کالاها <strong>${money(list.reduce((s,p)=>s+p.price,0))}</strong></p><p>ارسال با پست پیشتاز رایگان است. پرداخت پس از تأیید موجودی انجام می‌شود.</p><button id="next">ادامه سفارش</button>`:'<p>سبد خرید خالی است.</p><a data-empty-shop href="shop.html">ادامه خرید از ویترین</a>';
 const emptyLink = basket.querySelector('[data-empty-shop]');
 if (emptyLink) emptyLink.href = shopUrl;
 basket.querySelectorAll('[data-remove]').forEach((button, index) => button.onclick = () => {
   const product = list.find(item => item.id === button.dataset.remove);
   try { save(items().filter(item => item.id !== product.id).map(item => item.id)); }
   catch { notify('تغییر سبد ذخیره نشد. دوباره تلاش کنید.'); return; }
   render();
   const buttons = basket.querySelectorAll('[data-remove]');
   (buttons[Math.min(index, buttons.length - 1)] || basket.querySelector('[data-empty-shop]'))?.focus();
   play(basket, [{ opacity: .75 }, { opacity: 1 }], 170);
   announce(`${product.name} از سبد حذف شد. ${items().length.toLocaleString('fa-IR')} کالا در سبد خرید.`);
 });
 if(el('next'))el('next').onclick=()=>{shipping();flow.querySelector('input').focus({preventScroll:true});flow.scrollIntoView({block:'nearest'})};
 if(localStorage.navLast){const b=document.createElement('button');b.textContent='پیگیری آخرین سفارش';b.onclick=()=>request(localStorage.navLast);basket.append(b)}
 }

 function shipping(){
 notify('');
 flow.innerHTML=`<h2>مشخصات گیرنده</h2><form>
 <label>نام<input name="first" autocomplete="given-name" required maxlength="40"></label>
 <label>نام خانوادگی<input name="last" autocomplete="family-name" required maxlength="48"></label>
 <label>استان، شهر، نشانی کامل و پلاک<textarea name="address" autocomplete="street-address" required minlength="12" maxlength="450"></textarea></label>
 <label>کد پستی ۱۰ رقمی<input name="postal" autocomplete="postal-code" inputmode="numeric" required></label>
 <label>شماره موبایل<input name="mobile" autocomplete="tel" inputmode="tel" placeholder="۰۹۱۲…" required></label>
 <p id="warn" role="status"></p><button>ادامه به پرداخت</button></form>`;
 el('warn').textContent='با ادامه، سفارش و اطلاعات گیرنده برای ارسال در فروشگاه ثبت می‌شود.';
 const form=flow.querySelector('form'),t=crypto.randomUUID();
 function showError(message, field) {
   el('warn').textContent = message;
   form.elements[field].focus();
 }
 form.onsubmit=e=>{
 e.preventDefault();const d=Object.fromEntries(new FormData(form));
 for(const k in d)d[k]=d[k].trim();
 for(const k of ['mobile','postal'])d[k]=digits(d[k]).replace(/[\s-]/g,'');
 if(!d.first||!d.last||d.address.length<12)return showError('نام، نام خانوادگی و نشانی کامل را وارد کنید.', !d.first ? 'first' : !d.last ? 'last' : 'address');
 if(!/^\d{10}$/.test(d.postal)) return showError('کد پستی ۱۰ رقمی را بررسی کنید.', 'postal');
 if(!/^09\d{9}$/.test(d.mobile)) return showError('شماره موبایل ۱۱ رقمی را بررسی کنید.', 'mobile');
 const list = items();
 if (!list.length) { render(); return; }
 notify('');
 return request(t,{details:{expected:list.reduce((s,p)=>s+p.price,0),recipient:d.first+' '+d.last,address:d.address,mobile:d.mobile,postal:d.postal,items:list.map(p=>p.id)}});

 };
 }
 async function request(t,extra={}){
 const controls=[...flow.querySelectorAll('button'),...basket.querySelectorAll('button')];controls.forEach(b=>b.disabled=true);notify('در حال بررسی…');
 try{
 const r=await fetch('https://mhymsicwiyulbifdpoqn.supabase.co/rest/v1/rpc/nav_checkout',{method:'POST',headers:{apikey:'sb_publishable_jkH4Avr93J-2o0btct1gbg_Fzf7lgbr','Content-Type':'application/json'},body:JSON.stringify({t,...extra})});
 if(!r.ok){if(r.status===400){const msg=(await r.json()).message;notify(msg==='unavailable'?'موجودی یا قیمت تغییر کرده است. ویترین را دوباره بررسی کنید.':msg==='too many'?'سفارش‌های اخیر را بررسی کنید و کمی بعد دوباره تلاش کنید.':'اطلاعات سفارش یا تصویر رسید را بررسی کنید.');return}throw Error()}const o=await r.json();localStorage.navLast=t;try{const all=JSON.parse(localStorage.navOrders||"[]");if(!all.includes(t))localStorage.navOrders=JSON.stringify([t,...all].slice(0,20))}catch{}if(extra.details){save(items().filter(item=>!extra.details.items.includes(item.id)).map(item=>item.id));render()}
 notify('');flow.replaceChildren();const line=(s,tag='p')=>{const x=document.createElement(tag);x.textContent=s;flow.append(x);return x};
 line('سفارش '+o.code,'h2');line(products.filter(p=>o.items.includes(p.id)).map(p=>p.name).join('، '));
 line(({pending:'در انتظار تأیید موجودی. فعلاً واریز نکنید.',pay:'مبلغ زیر را فقط یک بار به کارت مقصد واریز کنید و رسید را در همین صفحه بفرستید.',review:'رسید دریافت شد و در انتظار بررسی است. دوباره واریز نکنید.',approved:'واریز تأیید شد. سفارش در حال آماده‌سازی است.',sent:'ارسال شد. '+(o.tracking||''),cancelled:'سفارش لغو شد.'})[o.status]);
 if(o.total)line(money(o.total));if(o.status==='review')line('برای پیگیری، شماره سفارش را نگه دارید و با همین مرورگر به سبد خرید برگردید.');
 if(o.status==='pay'){
 line('پرداخت کارت‌به‌کارت','h3');if(o.holder)line(o.holder);const card=line(o.card.match(/.{4}/g).join(' '),'bdi');card.dir='ltr';
 const copy=line('کپی شماره کارت','button');copy.onclick=async()=>{try{await navigator.clipboard.writeText(o.card);notify('شماره کارت کپی شد.')}catch{notify('شماره کارت را انتخاب و کپی کنید.')}};
 line('عکس رسید را بدون اطلاعات اضافی کارت انتخاب کنید. اگر قبلاً پرداخت کرده‌اید فقط رسید را دوباره بفرستید.');
 const file=document.createElement('input');file.type='file';file.accept='image/jpeg,image/png,image/webp';file.setAttribute('aria-label','عکس رسید');flow.append(file);
 const send=line('ارسال رسید','button');send.onclick=async()=>{const f=file.files[0];if(!f||f.size>8000000||!/^image\/(jpeg|png|webp)$/.test(f.type))return notify('عکس JPG، PNG یا WebP تا ۸ مگابایت انتخاب کنید.');
 try{send.disabled=true;const img=await createImageBitmap(f),c=document.createElement('canvas'),s=Math.min(1,1500/Math.max(img.width,img.height));c.width=img.width*s;c.height=img.height*s;c.getContext('2d').drawImage(img,0,0,c.width,c.height);img.close();const photo=c.toDataURL('image/jpeg',.78).split(',')[1];if(photo.length>1500000)throw Error();await request(t,{photo})}catch{notify('یک تصویر کوچک‌تر و خوانا انتخاب کنید.')}finally{send.disabled=false}};
 }
 line('به‌روزرسانی وضعیت','button').onclick=()=>request(t);flow.scrollIntoView({block:'nearest'});
 }catch{notify('پاسخ فروشگاه دریافت نشد. دوباره وضعیت را بررسی کنید و پرداخت را تکرار نکنید.')}finally{controls.forEach(b=>b.disabled=false)}
 }
 render();
})();
