(() => {
  const products = window.CLASSIC_NAV_PRODUCTS || [];
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const money = n => new Intl.NumberFormat('fa-IR').format(n);
  const dm = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9.1"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r=".8" fill="currentColor" stroke="none"/></svg>';
  const findIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="7.2"/><path d="m16.2 16.2 4.7 4.7"/></svg>';
  const savedIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5.2 20.8V4.7A1.7 1.7 0 0 1 7 3h10a1.7 1.7 0 0 1 1.8 1.7v16.1L12 16.6Z"/></svg>';
  const userIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.3"/><path d="M5.2 20.2c.4-3.6 3.2-5.7 6.8-5.7s6.4 2.1 6.8 5.7"/></svg>';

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
    ['خانه', 'index.html', 'home'], ['ویترین کالاها', 'shop.html', 'shop'],
    ['قصه‌ها', 'story.html', 'story'], ['راهنمای اصالت', 'guide.html', 'guide'],
    ['درباره‌ی ما', 'about.html', 'about'], ['ورود', 'login.html', 'login']
  ];
  const header = `<header class="site-header"><div class="wrap header-inner">
    <button class="icon-button mobile-menu-button" type="button" aria-label="باز کردن فهرست" aria-expanded="false" data-menu-toggle><span class="hamburger"><i></i><i></i><i></i></span></button>
    <a class="brand" href="index.html" aria-label="کلاسیک ناو، صفحه‌ی اصلی"><img src="assets/logo.svg" alt="کلاسیک ناو · سکه و اسکناس ایران"></a>
    <nav class="main-nav" aria-label="فهرست اصلی">${nav.map(([title, href, key]) => `<a href="${href}"${page === key ? ' aria-current="page"' : ''}>${title}</a>`).join('')}</nav>
    <div class="header-actions"><a class="icon-button bag" aria-label="سبد خرید" href="cart.html?v=live20"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 7h16l1 14H3zM8 9V6a4 4 0 0 1 8 0v3"/></svg><small id="bagCount"></small></a><button class="icon-button" type="button" aria-label="جست‌وجو" data-open-search>${findIcon}</button><button class="icon-button saved-trigger" type="button" aria-label="علاقه‌مندی‌ها" data-open-saved>${savedIcon}<span data-save-count aria-label="تعداد ذخیره‌شده">${saved.size || ''}</span></button><a class="icon-button login-trigger" href="login.html" aria-label="ورود به حساب کاربری">${userIcon}</a><a class="header-insta" href="https://www.instagram.com/classic.nav/" target="_blank" rel="noopener noreferrer" aria-label="صفحه‌ی کلاسیک ناو در اینستاگرام">${dm}<span>اینستاگرام</span></a></div>
  </div><div class="mobile-nav" data-mobile-nav hidden>${nav.map(([title, href, key]) => `<a href="${href}"${page === key ? ' aria-current="page"' : ''}>${title}<span>←</span></a>`).join('')}</div></header>
  <dialog class="site-dialog" data-search-dialog aria-labelledby="search-title"><form method="dialog" class="dialog-top"><strong id="search-title">جست‌وجو در ویترین</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form><label class="search-field">${findIcon}<input type="search" placeholder="نام سکه، اسکناس یا دوره را بنویسید…" autocomplete="off" data-search-input></label><div class="search-results" data-search-results></div><a class="dialog-footer-link" href="shop.html">مشاهده‌ی همه‌ی کالاها ←</a></dialog>
  <dialog class="site-dialog saved-dialog" data-saved-dialog aria-labelledby="saved-title"><form method="dialog" class="dialog-top"><strong id="saved-title">علاقه‌مندی‌ها</strong><button class="icon-button" aria-label="بستن" value="close">×</button></form><div class="saved-results" data-saved-results></div></dialog>`;
  const footer = `<footer class="site-footer"><div class="wrap footer-top"><a class="footer-brand" href="index.html"><img src="assets/logo.svg" alt="کلاسیک ناو · سکه و اسکناس ایران"></a><p>نقره <i>·</i> اسکناس <i>·</i> سکه <i>·</i> کلکسیونی <i>·</i> آنتیک</p><div class="footer-social"><a href="https://www.instagram.com/classic.nav/" target="_blank" rel="noopener noreferrer" aria-label="اینستاگرام کلاسیک ناو">${dm}</a></div></div><div class="wrap footer-nav">${nav.map(([title, href]) => `<a href="${href}">${title}</a>`).join('')}</div><div class="wrap footer-bottom"><p>کلاسیک ناو فقط فروشنده است و از مردم سکه نمی‌خرد.</p><span>قصه‌ی هر قطعه، بخشی از ارزش آن است.</span></div></footer>`;
  $('[data-site-header]')?.insertAdjacentHTML('beforeend', header);
  $('[data-site-footer]')?.insertAdjacentHTML('beforeend', footer);

  function imageClass(product) {
    if (product.id === 'coin-reza' || product.id === 'series-five-rial') return 'visual-coin';
    if (product.visual === 'error') return 'visual-error';
    return `visual-${product.visual}`;
  }
  const photoUrl = (product, side) => `assets/products/${product.id}-${side}.webp`;
  function thumbnail(product, decorative = false) {
    if (product.photos) return `<img class="collectible-image product-photo" src="${photoUrl(product, product.photos[0])}" alt="${decorative ? '' : product.name}" loading="lazy" decoding="async">`;
    return `<span class="collectible-image ${imageClass(product)}"${decorative ? '' : ` role="img" aria-label="بازآفرینی هوش‌مصنوعی از ${product.type}"`}></span>`;
  }
  function card(product) {
    const active = saved.has(product.id);
    return `<article class="product-card" data-category="${product.category}" data-price="${product.price}" data-era="${product.era}" data-name="${product.name} ${product.era} ${product.year} ${product.serial || ''}">
      <a class="card-image-link" href="product.html?id=${encodeURIComponent(product.id)}" aria-label="جزئیات ${product.name}">${thumbnail(product)}<span class="sample-label">${product.photos ? 'عکس کالا' : 'تصویر بازسازی‌شده'}</span></a>
      <button type="button" class="save-button${active ? ' is-saved' : ''}" data-save="${product.id}" aria-label="${active ? 'حذف از' : 'افزودن به'} علاقه‌مندی‌ها" aria-pressed="${active}">${savedIcon}</button>
      <div class="card-meta"><span>${product.era}</span><i></i><span>${product.year}</span></div><h3><a href="product.html?id=${encodeURIComponent(product.id)}">${product.name}</a></h3>
      ${product.serial ? `<p class="card-serial">سریال <bdi>${product.serial}</bdi></p>` : ''}<div class="card-price"><strong>${money(product.price)}</strong><span>تومان</span></div><button type="button" class="buy" data-buy="${product.id}">افزودن به سبد خرید</button>
    </article>`;
  }

  const featured = $('[data-featured]');
  if (featured) featured.innerHTML = products.slice(0, Number(featured.dataset.featured) || 4).map(card).join('');
  const shop = $('[data-shop-grid]');
  if (shop) {
    shop.innerHTML = products.map(card).join('');
    const url = new URL(location.href);
    const buttons = $$('[data-filter]');
    let activeFilter = buttons.find(b => b.dataset.filter === url.searchParams.get('category'))?.dataset.filter || 'all';
    const normalize = value => value.toLowerCase().replace(/[۰-۹٠-٩]/g,d=>String(d.charCodeAt(0)%16)).replace(/[٬,‌\s]/g,'').replace(/ي/g,'ی').replace(/ك/g,'ک');
    const inGroup = category => activeFilter === 'all' || category === activeFilter || (activeFilter === 'coin' && ['set','error'].includes(category));
    const sort = $('#sort-products');
    const queryInput = $('[data-catalog-search]');
    const eraFilter = $('[data-era-filter]');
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
    selectGroup(url.searchParams.get('era'));
    for (const [key,field] of Object.entries({q:queryInput,min:minInput,max:maxInput,sort})) {
      if(url.searchParams.has(key)) field.value = url.searchParams.get(key);
    }
    function arrange() {
      const direction = sort?.value || 'featured';
      const query = queryInput?.value.trim().toLocaleLowerCase('fa-IR') || '';
      const era = eraFilter?.value || 'all';
      const minimum = minInput?.value === '' ? 0 : Number(minInput.value);
      const maximum = maxInput?.value === '' ? Infinity : Number(maxInput.value);
      for(const [key,value] of Object.entries({category:activeFilter,era,q:queryInput.value,min:minInput.value,max:maxInput.value,sort:direction})) {
        if(!value || (key==='sort' && value==='featured') || (['category','era'].includes(key) && value==='all')) url.searchParams.delete(key);
        else url.searchParams.set(key,value);
      }
      if(location.href!==url.href) history.replaceState(null,'',url);
      const cards = $$('.product-card', shop);
      cards.sort((a, b) => direction === 'low' ? Number(a.dataset.price) - Number(b.dataset.price) : direction === 'high' ? Number(b.dataset.price) - Number(a.dataset.price) : products.findIndex(p => p.id === a.querySelector('[data-save]').dataset.save) - products.findIndex(p => p.id === b.querySelector('[data-save]').dataset.save));
      cards.forEach(el => {
        const matches = inGroup(el.dataset.category)
          && (!query || normalize(el.dataset.name).includes(normalize(query)))
          && (era === 'all' || el.dataset.era === era)
          && Number(el.dataset.price) >= minimum && Number(el.dataset.price) <= maximum;
        el.hidden = !matches;
        shop.append(el);
      });
      const count = cards.filter(el => !el.hidden).length;
      if (resultCount) resultCount.textContent = minimum > maximum ? "حداقل قیمت باید کمتر از حداکثر یا برابر با آن باشد." : `${money(count)} کالا نمایش داده می‌شود`;
      const empty = $('[data-empty]'); if (empty) empty.hidden = count > 0;
    }
    buttons.forEach(button => button.addEventListener('click', () => {
      activeFilter = button.dataset.filter;
      selectGroup('all');
      arrange();
    }));
    $('[data-clear]').addEventListener('click',()=>{
      activeFilter='all';
      queryInput.value=minInput.value=maxInput.value='';
      sort.value='featured';
      selectGroup('all');
      arrange();
    });
    sort?.addEventListener('change', arrange);
    queryInput?.addEventListener('input', arrange);
    eraFilter?.addEventListener('change', arrange);
    minInput?.addEventListener('input', arrange);
    maxInput?.addEventListener('input', arrange);
    arrange();
  }

  if (page === 'product') {
    const params = new URLSearchParams(location.search);
    const product = products.find(item => item.id === params.get('id')) || products[0];
    document.title = `${product.name} | کلاسیک ناو`;
    const title = $('[data-detail-title]'); if (title) title.textContent = product.name;
    const description = $('[data-detail-description]'); if (description) description.textContent = product.description;
    const period = $('[data-detail-period]'); if (period) period.textContent = product.year;
    const era = $('[data-detail-era]'); if (era) era.textContent = `${product.era} · ${product.year}`;
    const price = $('[data-detail-price]'); if (price) price.textContent = `${money(product.price)} تومان`;
    if ($('.order-button')) $('.order-button').dataset.buy=product.id;
    const orderCode = $('[data-order-code]');
    if (orderCode) {
      orderCode.textContent = product.id.toUpperCase();
      orderCode.parentElement.hidden = false;
    }
    const breadcrumb = $('[data-breadcrumb-product]'); if (breadcrumb) breadcrumb.textContent = product.type;
    const spec = $('[data-spec-list]');
    if (spec) spec.innerHTML = product.specs.map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join('') + `<div class="spec-extra"><dt>سقف سفارش</dt><dd>یک عدد از این نمونه</dd></div>`;
    const image = $('[data-coin-image]');
    if (image) { image.classList.toggle('note-product', product.category === 'banknote'); image.classList.toggle('collection-product', product.image === 'collection'); image.classList.toggle('error-product', product.visual === 'error'); image.classList.toggle('back-side', false); }
    const sides = $$('[data-side]');
    const flip = $('[data-flip]');
    const photos = product.photos;
    const subject = product.category === 'banknote' ? 'اسکناس' : 'سکه';
    const photo = $('[data-product-photo]');
    if (photos) {
      image.classList.add('has-photo');
      photo.hidden = false;
      $('.image-caption').textContent = 'عکس کالا';
      $('.product-image-note').hidden = true;
      $('.gallery-hint').hidden = true;
    }
    function showSide(side) {
      image.classList.toggle('back-side', side === 'back');
      sides.forEach(button => {
        const active = button.dataset.side === side;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', String(active));
      });
      if (photos) {
        photo.src = photoUrl(product, side);
        photo.alt = photos.length === 1 ? product.name : `${side === 'back' ? 'پشت' : 'روی'} ${product.name}`;
      }
    }
    for (const button of sides) {
      const side = button.dataset.side;
      button.textContent = `${side === 'back' ? 'پشت' : 'روی'} ${subject}`;
      button.addEventListener('click', () => showSide(side));
    }
    flip.setAttribute('aria-label', `نمایش سمت دیگر ${subject}`);
    flip.addEventListener('click', () => showSide(image.classList.contains('back-side') ? 'front' : 'back'));
    if (photos?.length === 1) {
      flip.hidden = true;
      $('.gallery-controls').hidden = true;
    }
    showSide('front');
    if (product.id !== 'coin-reza') { const storyLink = $('.detail-story'); if (storyLink) storyLink.querySelector('h2').textContent = `قصه‌ی ${product.type}`; }
  }

  function refreshSaved() {
    $$('[data-save-count]').forEach(el => el.textContent = saved.size ? money(saved.size) : '');
    $$('[data-save]').forEach(button => {
      const on = saved.has(button.dataset.save);
      button.classList.toggle('is-saved', on); button.setAttribute('aria-pressed', String(on));
      button.setAttribute('aria-label', `${on ? 'حذف از' : 'افزودن به'} علاقه‌مندی‌ها`);
    });
    const area = $('[data-saved-results]');
    if (area) area.innerHTML = products.filter(p => saved.has(p.id)).map(p => `<a class="saved-item" href="product.html?id=${encodeURIComponent(p.id)}">${thumbnail(p, true)}<span>${p.name}<small>${money(p.price)} تومان</small></span><i>←</i></a>`).join('') || '<p class="dialog-empty">هنوز کالایی ذخیره نکرده‌اید. با نشانِ روی هر کارت، آن را به این فهرست اضافه کنید.</p>';
  }
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-save]');
    if (button) { const id = button.dataset.save; saved.has(id) ? saved.delete(id) : saved.add(id); save(); refreshSaved(); }
  });
  refreshSaved();

  const searchDialog = $('[data-search-dialog]');
  const searchInput = $('[data-search-input]');
  const searchResults = $('[data-search-results]');
  function renderSearch(query = '') {
    const q = query.trim().toLocaleLowerCase('fa-IR');
    const hits = products.filter(p => `${p.name} ${p.era} ${p.year} ${p.serial || ''} ${p.type}`.toLocaleLowerCase('fa-IR').includes(q)).slice(0, 5);
    if (searchResults) searchResults.innerHTML = hits.map(p => `<a class="search-item" href="product.html?id=${encodeURIComponent(p.id)}"><span>${p.name}<small>${p.era} · ${p.year}</small></span><strong>${money(p.price)} تومان</strong></a>`).join('') || '<p class="dialog-empty">کالایی با این عبارت پیدا نشد.</p>';
  }
  $('[data-open-search]')?.addEventListener('click', () => { renderSearch(); searchDialog?.showModal(); setTimeout(() => searchInput?.focus(), 30); });
  searchInput?.addEventListener('input', () => renderSearch(searchInput.value));
  const savedDialog = $('[data-saved-dialog]');
  $('[data-open-saved]')?.addEventListener('click', () => { refreshSaved(); savedDialog?.showModal(); });
  for (const dialog of [searchDialog, savedDialog]) dialog?.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });

  $('[data-menu-toggle]')?.addEventListener('click', event => {
    const button = event.currentTarget, menu = $('[data-mobile-nav]');
    const open = button.getAttribute('aria-expanded') !== 'true';
    button.setAttribute('aria-expanded', String(open)); button.setAttribute('aria-label', open ? 'بستن فهرست' : 'باز کردن فهرست');
    if (menu) menu.hidden = !open;
  });
  $('[data-share]')?.addEventListener('click', async event => {
    try { await navigator.share({ title: document.title, url: location.href }); }
    catch { try { await navigator.clipboard.writeText(location.href); event.currentTarget.textContent = 'پیوند کپی شد ✓'; } catch { event.currentTarget.textContent = 'نشانی صفحه را از نوار بالای مرورگر کپی کنید'; } }
  });
})();
﻿
;(()=>{
 const products=window.CLASSIC_NAV_PRODUCTS||[], el=id=>document.getElementById(id);
 const money=n=>n.toLocaleString('fa-IR')+' تومان', key='classic-bag', digits=s=>s.replace(/[۰-۹٠-٩]/g,c=>c.charCodeAt(0)%16);
 function items(){try{const ids=JSON.parse(localStorage.getItem(key)||'[]');return products.filter(p=>ids.includes(p.id))}catch{return []}}
 function save(ids){localStorage.setItem(key,JSON.stringify([...new Set(ids)]));count()}
 function count(){if(el('bagCount'))el('bagCount').textContent=items().length?items().length.toLocaleString('fa-IR'):''}
 window.addEventListener('storage',e=>{if(e.key===key){count();if(el('basket'))render()}});count();window.addEventListener('pageshow',()=>{count();if(el('basket')&&!el('flow').children.length)render()});
 document.addEventListener('click',e=>{
 const b=e.target.closest('[data-buy]');if(!b)return;
 try{save([...items().map(p=>p.id),b.dataset.buy]);const msg=el('bagMessage')||document.body.appendChild(document.createElement('div'));
 msg.id='bagMessage';msg.setAttribute('role','status');msg.textContent='در سبد خرید شماست ✓';msg.hidden=false;
 clearTimeout(msg.timer);msg.timer=setTimeout(()=>msg.hidden=true,2200)}catch{alert('برای استفاده از سبد خرید، ذخیره‌سازی مرورگر را فعال کنید.')}
 });
 const basket=el('basket'),flow=el('flow');if(!basket)return;
 const notify=s=>el('notice').textContent=s;
 function render(){
 flow.replaceChildren();notify('');const list=items();
 basket.innerHTML=list.length?list.map(p=>`<div class="item"><img alt="" src="assets/products/${p.id}-${p.photos[0]}.webp"><div><a href="product.html?id=${p.id}">${p.name}</a><br>${money(p.price)}</div><button class="remove" data-remove="${p.id}" aria-label="حذف ${p.name}">حذف</button></div>`).join('')+`<p>از هر نمونه یک عدد · جمع کالاها <strong>${money(list.reduce((s,p)=>s+p.price,0))}</strong></p><p>مبلغ قابل پرداخت برابر جمع قیمت کالاهاست. برای پیگیری سفارش با همین مرورگر برگردید.</p><button id="next">ادامه سفارش</button>`:'سبد خرید خالی است. <a href="shop.html">دیدن کالاها</a>';
 basket.querySelectorAll('[data-remove]').forEach(b=>b.onclick=()=>{save(list.filter(p=>p.id!==b.dataset.remove).map(p=>p.id));render()});
 if(el('next'))el('next').onclick=()=>{shipping();flow.scrollIntoView({block:'nearest'})};
 if(localStorage.navLast){const b=document.createElement('button');b.textContent='پیگیری آخرین سفارش';b.onclick=()=>request(localStorage.navLast);basket.append(b)}
 }

 function shipping(){
 flow.innerHTML=`<h2>مشخصات گیرنده</h2><form>
 <label>نام<input name="first" autocomplete="given-name" required maxlength="40"></label>
 <label>نام خانوادگی<input name="last" autocomplete="family-name" required maxlength="48"></label>
 <label>استان، شهر، نشانی کامل و پلاک<textarea name="address" autocomplete="street-address" required minlength="12" maxlength="450"></textarea></label>
 <label>کد پستی ۱۰ رقمی<input name="postal" autocomplete="postal-code" inputmode="numeric" required></label>
 <label>شماره موبایل<input name="mobile" autocomplete="tel" inputmode="tel" placeholder="۰۹۱۲…" required></label>
 <p id="warn"></p><button>ادامه به پرداخت</button></form><section id="payment" hidden></section>`;
 el('warn').textContent='با ادامه، سفارش و اطلاعات گیرنده برای ارسال در فروشگاه ثبت می‌شود.';
 const form=flow.querySelector('form'),t=crypto.randomUUID();
 form.onsubmit=e=>{
 e.preventDefault();const d=Object.fromEntries(new FormData(form));
 for(const k in d)d[k]=d[k].trim();
 for(const k of ['mobile','postal'])d[k]=digits(d[k]).replace(/[\s-]/g,'');
 if(!d.first||!d.last||d.address.length<12)return notify('نام، نام خانوادگی و نشانی کامل را وارد کنید.');
 if(!/^09\d{9}$/.test(d.mobile)||!/^\d{10}$/.test(d.postal))return notify('موبایل ۱۱ رقمی و کد پستی ۱۰ رقمی را بررسی کنید.');
 notify('');
 return request(t,{details:{expected:items().reduce((s,p)=>s+p.price,0),recipient:d.first+' '+d.last,address:d.address,mobile:d.mobile,postal:d.postal,items:items().map(p=>p.id)}});

 };
 }
 async function request(t,extra={}){
 const controls=[...flow.querySelectorAll('button'),...basket.querySelectorAll('button')];controls.forEach(b=>b.disabled=true);notify('در حال بررسی…');
 try{
 const r=await fetch('https://mhymsicwiyulbifdpoqn.supabase.co/rest/v1/rpc/nav_checkout',{method:'POST',headers:{apikey:'sb_publishable_jkH4Avr93J-2o0btct1gbg_Fzf7lgbr','Content-Type':'application/json'},body:JSON.stringify({t,...extra})});
 if(!r.ok){if(r.status===400){const msg=(await r.json()).message;notify(msg==='unavailable'?'موجودی یا قیمت تغییر کرده است. ویترین را دوباره بررسی کنید.':msg==='too many'?'سفارش‌های اخیر را بررسی کنید و کمی بعد دوباره تلاش کنید.':'اطلاعات سفارش یا تصویر رسید را بررسی کنید.');return}throw Error()}const o=await r.json();localStorage.navLast=t;if(extra.details){save([]);render()}
 notify('');flow.replaceChildren();const line=(s,tag='p')=>{const x=document.createElement(tag);x.textContent=s;flow.append(x);return x};
 line('سفارش '+o.code,'h2');line(products.filter(p=>o.items.includes(p.id)).map(p=>p.name).join('، '));
 line(({pending:'در انتظار تأیید موجودی و مبلغ ارسال. فعلاً واریز نکنید.',pay:'مبلغ زیر را فقط یک بار به کارت مقصد واریز کنید و رسید را در همین صفحه بفرستید.',review:'رسید دریافت شد و در انتظار بررسی است. دوباره واریز نکنید.',approved:'واریز تأیید شد. سفارش در حال آماده‌سازی است.',sent:'ارسال شد. '+(o.tracking||''),cancelled:'سفارش لغو شد.'})[o.status]);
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
