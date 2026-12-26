// سبد، مشخصات گیرنده، مرور، صفحه‌ی سفارش و پیگیری. قیمت، موجودی، مهلت و پرداخت همیشه در سرور تصمیم گرفته می‌شود.
;(() => {
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const $ = (selector, root = document) => root.querySelector(selector);
  const bag = window.cnBag, config = window.CLASSIC_NAV || {};
  const fa = n => n.toLocaleString('fa-IR');
  const digits = s => s.replace(/[۰-۹٠-٩]/g, c => c.charCodeAt(0) % 16);
  const store = (kind, key, value) => {
    try {
      const box = window[kind];
      if (value === undefined) return box.getItem(key);
      value === null ? box.removeItem(key) : box.setItem(key, value);
    } catch { /* بدون حافظه‌ی مرورگر هم خرید کار می‌کند. */ }
    return null;
  };
  const toast = $('#notice');
  let hide;
  function say(message, action) {
    if (!toast) return;
    clearTimeout(hide);
    toast.replaceChildren(message, ...(action ? [action] : []));
    toast.hidden = !message;
    if (message && !action) hide = setTimeout(() => { toast.hidden = true; }, 6000);
  }
  document.addEventListener('cn-say', event => say(event.detail));
  $$('[data-js]').forEach(node => { node.hidden = false; });

  /* ---- سبد ---- */
  const basket = $('#basket');
  if (basket) {
    const shop = store('sessionStorage', 'classic-nav-shop');
    const savedIds = () => { try { return JSON.parse(store('localStorage', 'classic-nav-saved') || '[]'); } catch { return []; } };
    function dress() {
      const link = $('[data-empty-shop]', basket);
      if (link && shop?.startsWith('/') && !shop.startsWith('//')) link.href = shop;
      const saved = $('[data-show-saved]', basket);
      if (saved) saved.hidden = !savedIds().length;
    }
    function put(result) {
      bag.set(result.bag);
      basket.innerHTML = result.basket;
      dress();
    }
    dress();
    document.addEventListener('cn-basket', ({ detail }) => {
      basket.innerHTML = detail.html;
      dress();
      const box = bag.stepper(detail.id);
      ($(`[data-step="${detail.step}"]:not(:disabled)`, box) || $('[data-step]:not(:disabled)', box))?.focus();
    });
    async function take(button, id, keep) {
      const row = button.closest('.bag-item'), link = $('[data-remove]', row);
      const at = $$('.bag-item', basket).indexOf(row), { title, count } = link.dataset;
      row.classList.add('is-busy');
      try {
        put(await bag.send('remove', id));
      } catch { row.classList.remove('is-busy'); say('تغییر سبد ذخیره نشد. دوباره تلاش کنید.'); return; }
      if (keep) document.dispatchEvent(new CustomEvent('cn-save', { detail: id }));
      const undo = document.createElement('button');
      undo.type = 'button';
      undo.textContent = 'بازگرداندن';
      undo.onclick = async () => {
        undo.disabled = true;
        try {
          const back = await bag.send('add', id, count);
          put(back);
          say(back.ok ? `«${title}» به سبد برگشت.` : `«${title}» دیگر موجود نیست.`);
        } catch { undo.disabled = false; }
      };
      say(keep ? `«${title}» به علاقه‌مندی‌ها رفت.` : `«${title}» از سبد حذف شد.`, undo);
      bag.announce(toast.textContent);
      const rows = $$('.bag-item', basket);
      (rows.length ? $('[data-remove]', rows[Math.min(at, rows.length - 1)]) : $('[data-empty-shop]', basket))?.focus({ preventScroll: true });
    }
    basket.addEventListener('click', event => {
      const remove = event.target.closest('[data-remove]'), keep = event.target.closest('[data-keep]');
      if (remove) { event.preventDefault(); take(remove, remove.dataset.remove); }
      if (keep) take(keep, keep.dataset.keep, true);
      if (event.target.closest('[data-show-saved]')) $('[data-open-saved]')?.click();
      const off = event.target.closest('[data-uncoupon]');
      if (off) bag.send('uncoupon', off.dataset.uncoupon).then(put).catch(() => say('تغییر ذخیره نشد. دوباره تلاش کنید.'));
      const next = event.target.closest('#next[aria-disabled]');
      if (next) { event.preventDefault(); $('.cn-alert', basket)?.scrollIntoView({ block: 'center' }); say('اول وضعیت کالای ناموجود را روشن کنید.'); }
    });
    basket.addEventListener('submit', async event => {
      if (!event.target.matches('[data-coupon]')) return;
      event.preventDefault();
      const code = event.target.elements.coupon.value.trim();
      if (!code) return;
      try {
        const result = await bag.send('coupon', code);
        if (result.ok) put(result);
        say(result.ok ? 'کد تخفیف ثبت شد.' : result.say);
      } catch { say('پاسخ فروشگاه دریافت نشد. دوباره تلاش کنید.'); }
    });
  }

  /* ---- فهرست جست‌وجوپذیر ---- */
  const plain = s => s.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[آأإ]/g, 'ا').replace(/[\s‌‐-]/g, '');
  /** @param options () => [string]، @param pick (string) => void */
  function combo(input, options, pick) {
    const list = document.createElement('ul');
    list.className = 'combo-list';
    list.id = `${input.id || input.name}-list`;
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    input.after(list);
    for (const [name, value] of Object.entries({ role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': list.id, autocomplete: 'off' })) input.setAttribute(name, value);
    let at = -1;
    const items = () => $$('[role=option]', list);
    const open = on => { list.hidden = !on; input.setAttribute('aria-expanded', String(on)); if (!on) { at = -1; input.removeAttribute('aria-activedescendant'); } };
    function draw(all) {
      const typed = all ? '' : plain(input.value);
      const found = options().filter(name => plain(name).includes(typed)).sort((a, b) => plain(b).startsWith(typed) - plain(a).startsWith(typed));
      list.replaceChildren(...found.map((name, i) => Object.assign(document.createElement('li'), { id: `${list.id}-${i}`, textContent: name, role: 'option' })));
      items().forEach(node => { node.setAttribute('role', 'option'); node.setAttribute('aria-selected', String(node.textContent === input.value)); });
      open(found.length > 0);
      if (all) $('[aria-selected=true]', list)?.scrollIntoView({ block: 'nearest' });
    }
    function choose(name) { input.value = name; open(false); pick(name); }
    input.addEventListener('focus', () => { input.select(); draw(true); });
    input.addEventListener('click', () => list.hidden && draw(true));
    input.addEventListener('input', () => { at = -1; draw(); });
    input.addEventListener('blur', () => { open(false); pick(input.value.trim()); });
    input.addEventListener('keydown', event => {
      const all = items();
      if (event.key === 'Escape') { open(false); return; }
      if (event.key === 'Enter' && !list.hidden && (at >= 0 || all.length === 1)) { event.preventDefault(); choose(all[Math.max(at, 0)].textContent); return; }
      if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
      event.preventDefault();
      if (list.hidden) draw(true);
      else {
        at = (at + (event.key === 'ArrowDown' ? 1 : -1) + all.length) % all.length;
        all.forEach((node, i) => node.classList.toggle('is-at', i === at));
        all[at].scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', all[at].id);
      }
    });
    // پیش از blur، تا انتخاب گم نشود.
    list.addEventListener('pointerdown', event => event.preventDefault());
    list.addEventListener('click', event => { const node = event.target.closest('li'); if (node) choose(node.textContent); });
  }

  /* ---- فرم گیرنده و مرور ---- */
  const form = $('form.checkout');
  if (form) {
    const field = name => form.elements[name], value = name => (field(name)?.value || '').trim();
    const parts = Object.fromEntries($$('[data-part]', form).map(node => [node.dataset.part, node]));
    const draft = 'cn-form';

    const other = field('cns_other'), otherBox = $('[data-other]', form);
    const showOther = () => { otherBox.hidden = !other.checked; };
    other.addEventListener('change', showOther);

    // استان: همان select فرم می‌ماند و خانه‌ی جست‌وجو فقط مقدارش را عوض می‌کند.
    const select = field('billing_state'), city = field('billing_city');
    const stateInput = Object.assign(document.createElement('input'), { id: 'state-search', type: 'text', placeholder: 'نام استان' });
    stateInput.setAttribute('aria-describedby', 'billing_state-error');
    select.before(stateInput);
    select.hidden = true;
    const states = $$('option[value]:not([value=""])', select);
    const stateName = () => (select.value && select.selectedOptions[0]?.textContent) || '';
    let cities = null;
    const loadCities = () => cities ??= fetch(form.dataset.cities).then(r => r.json()).catch(() => ({}));
    let known = {};
    const refresh = () => window.jQuery?.(document.body).trigger('update_checkout');
    combo(stateInput, () => states.map(o => o.textContent), name => {
      const match = states.find(o => plain(o.textContent) === plain(name));
      const before = select.value;
      select.value = match?.value || '';
      if (match) stateInput.value = match.textContent;
      if (select.value !== before) { if (before) city.value = ''; clear('billing_state'); keep(); refresh(); }
      loadCities().then(all => { known = all; });
    });
    combo(city, () => known[select.value] || [], name => {
      const match = (known[select.value] || []).find(one => plain(one) === plain(name));
      if (match) city.value = match;
      if (name) clear('billing_city');
      keep();
    });
    city.addEventListener('focus', () => loadCities().then(all => { known = all; if (document.activeElement === city) city.dispatchEvent(new Event('click')); }));

    // پیش‌نویس: با تازه شدن صفحه یا قطع اینترنت نوشته‌ها نمی‌پرد؛ فقط در همین زبانه می‌ماند.
    const names = () => [...form.elements].filter(node => /^(billing_|cns_(other|to_|save)|order_comments)/.test(node.name) && node.type !== 'hidden');
    function keep() { store('sessionStorage', draft, JSON.stringify(Object.fromEntries(names().map(node => [node.name, node.type === 'checkbox' ? node.checked : node.value])))); }
    let old = {};
    try { old = JSON.parse(store('sessionStorage', draft) || '{}'); } catch { /* پیش‌نویس خراب نادیده گرفته می‌شود. */ }
    for (const node of names()) {
      if (!(node.name in old)) continue;
      if (node.type === 'checkbox') node.checked = old[node.name] === true;
      else if (!node.value) node.value = old[node.name];
    }
    form.addEventListener('input', keep);
    form.addEventListener('change', keep);

    stateInput.value = stateName();
    showOther();

    /* بررسی خانه‌ها؛ همین بررسی در سرور هم هست. */
    const mobile = text => digits(text).replace(/[\s()+-]/g, '').replace(/^(0098|98)?0?(?=9\d{9}$)/, '0');
    const phone = name => { field(name).value = mobile(field(name).value); return /^09\d{9}$/.test(value(name)); };
    const rules = {
      billing_first_name: ['نام را بنویسید.', () => value('billing_first_name')],
      billing_last_name: ['نام خانوادگی را بنویسید.', () => value('billing_last_name')],
      billing_phone: ['شماره موبایل ۱۱ رقمی را بررسی کنید.', () => phone('billing_phone')],
      cns_to_first: ['نام گیرنده را بنویسید.', () => !other.checked || value('cns_to_first')],
      cns_to_last: ['نام خانوادگی گیرنده را بنویسید.', () => !other.checked || value('cns_to_last')],
      cns_to_phone: ['شماره موبایل ۱۱ رقمی گیرنده را بررسی کنید.', () => !other.checked || phone('cns_to_phone')],
      billing_state: ['استان را انتخاب کنید.', () => select.value],
      billing_city: ['شهر را انتخاب کنید.', () => value('billing_city').length > 1 && !/\d/.test(digits(value('billing_city')))],
      billing_address_1: ['نشانی کامل را بنویسید.', () => value('billing_address_1').length > 5],
      billing_plaque: ['پلاک را بنویسید؛ اگر ندارد بنویسید «ندارد».', () => value('billing_plaque')],
      billing_postcode: ['کد پستی ۱۰ رقمی را بررسی کنید.', () => { field('billing_postcode').value = digits(value('billing_postcode')).replace(/[\s-]/g, ''); return /^[1-9]\d{9}$/.test(value('billing_postcode')) && !/^(\d)\1{9}$/.test(value('billing_postcode')); }],
    };
    const shown = name => name === 'billing_state' ? stateInput : field(name);
    function mark(name, message) {
      const box = $(`#${name}-error`);
      if (box) box.textContent = message;
      shown(name)?.setAttribute('aria-invalid', String(!!message));
      shown(name)?.closest('.field')?.classList.toggle('is-bad', !!message);
    }
    function clear(name) { if (rules[name]) mark(name, ''); }
    const check = name => { const good = rules[name][1](); mark(name, good ? '' : rules[name][0]); return !!good; };
    for (const name of Object.keys(rules)) {
      if (name === 'billing_state' || name === 'billing_city') continue;
      field(name).addEventListener('input', () => field(name).closest('.is-bad') && clear(name));
      field(name).addEventListener('blur', () => value(name) && check(name));
    }
    function valid() {
      const bad = Object.keys(rules).filter(name => !check(name));
      if (bad[0]) shown(bad[0]).focus();
      return !bad.length;
    }

    // نشانی‌های ذخیره‌شده
    const book = $('[data-book]', form);
    if (book) {
      book.hidden = false;
      const fill = radio => {
        const a = JSON.parse(radio.dataset.address || '{}');
        const set = (name, text) => { field(name).value = text || ''; clear(name); };
        other.checked = !!a.to_first;
        for (const [name, key] of [['cns_to_first', 'to_first'], ['cns_to_last', 'to_last'], ['cns_to_phone', 'to_phone'], ['billing_state', 'state'], ['billing_city', 'city'], ['billing_address_1', 'address'], ['billing_plaque', 'plaque'], ['billing_unit', 'unit'], ['billing_postcode', 'postcode']]) set(name, a[key]);
        stateInput.value = stateName();
        showOther(); keep(); refresh();
      };
      book.addEventListener('change', event => fill(event.target));
      const first = $('input[data-address]', book);
      if (first && !value('billing_address_1')) { first.checked = true; fill(first); }
    }

    /* رفتن میان دو بخش، با کار کردن دکمه‌ی «عقب» مرورگر */
    const steps = $$('.flow-steps li');
    function paint() {
      const now = parts.review.hidden ? 2 : 3;
      steps.forEach(li => {
        const n = +li.dataset.step;
        li.className = n < now ? 'is-done' : n === now ? 'is-now' : '';
        n === now ? li.setAttribute('aria-current', 'step') : li.removeAttribute('aria-current');
      });
    }
    const persian = s => s.replace(/\d/g, c => fa(+c));
    function review() {
      const name = `${value('billing_first_name')} ${value('billing_last_name')}`;
      const to = other.checked ? `${value('cns_to_first')} ${value('cns_to_last')}، ${value('cns_to_phone')}` : '';
      $('[data-review-who]', form).textContent = persian(to ? `تحویل‌گیرنده: ${to}. سفارش‌دهنده: ${name}، ${value('billing_phone')}` : `${name}، ${value('billing_phone')}`);
      $('[data-review-where]', form).textContent = persian([stateName() === value('billing_city') ? '' : stateName(), value('billing_city'), value('billing_address_1'), `پلاک ${value('billing_plaque')}`, value('billing_unit') && `واحد ${value('billing_unit')}`, `کد پستی ${value('billing_postcode')}`].filter(Boolean).join('، '));
      const note = $('[data-review-note]', form);
      note.hidden = !value('order_comments');
      note.textContent = `توضیح: ${value('order_comments')}`;
    }
    function show(part, focus = true) {
      if (part === 'review') review();
      parts.who.hidden = part !== 'who';
      parts.review.hidden = part !== 'review';
      paint();
      if (!focus) return;
      scrollTo({ top: 0 });
      $('.step-title, h1', parts[part])?.focus({ preventScroll: true });
    }
    function go(part) {
      if (part === 'review' && !valid()) return;
      show(part);
      if (part === 'review') history.pushState({ cn: 'review' }, '', '#review');
      else if (location.hash === '#review') history.replaceState(null, '', location.pathname + location.search);
    }
    show('who', false);
    if (location.hash === '#review') history.replaceState(null, '', location.pathname + location.search);
    addEventListener('popstate', () => show(location.hash === '#review' && valid() ? 'review' : 'who'));
    form.addEventListener('click', event => {
      const to = event.target.closest('[data-to]');
      if (to) go(to.dataset.to);
    });
    form.addEventListener('keydown', event => { // اینتر در خانه‌ها یعنی مرحله‌ی بعد، نه ثبت سفارش.
      if (event.key === 'Enter' && !event.defaultPrevented && event.target.matches('input') && !parts.who.hidden) { event.preventDefault(); go('review'); }
    });

    const jq = window.jQuery;
    if (jq) {
      const warn = message => { const box = $('#warn'); if (box) box.textContent = message; };
      const busy = on => {
        const button = $('#place_order');
        if (!button) return;
        button.setAttribute('aria-busy', String(on));
        button.textContent = on ? 'در حال ثبت سفارش…' : $('[name=payment_method]:checked', form)?.dataset.order_button_text || button.dataset.value;
      };
      jq(form).on('checkout_place_order', () => {
        if (!valid()) { show('who'); valid(); return false; }
        warn(''); busy(true);
        return true;
      });
      jq(document.body).on('checkout_error', () => {
        busy(false);
        const lines = $$('.woocommerce-NoticeGroup-checkout li, .woocommerce-error li', form);
        const wrong = lines.filter(li => rules[li.dataset.id]);
        const text = lines.filter(li => !rules[li.dataset.id]).map(li => li.textContent.replace(/\s+/g, ' ').trim()).join(' ') || ($('.woocommerce-NoticeGroup-checkout', form)?.textContent || '').trim();
        $$('.woocommerce-NoticeGroup-checkout, .woocommerce-error', form).forEach(node => node.remove());
        if (wrong.length) {
          if (parts.who.hidden) history.replaceState(null, '', location.pathname);
          show('who');
          wrong.forEach(li => mark(li.dataset.id, li.textContent.trim()));
          shown(wrong[0].dataset.id).focus();
        } else {
          const lost = Object.assign(document.createElement('i'), { innerHTML: window.wc_checkout_params?.i18n_checkout_error || '' }).textContent.replace(/\s+/g, ' ').trim(); // همان پیام عمومی ووکامرس وقتی جوابی نرسیده
          warn(/[آ-ی]/.test(text) && !(lost && text.includes(lost)) ? text : 'پاسخ فروشگاه دریافت نشد. اینترنت را بررسی کنید و دوباره دکمه را بزنید؛ سفارش دوباره‌ای ساخته نمی‌شود.');
          $('#warn')?.scrollIntoView({ block: 'center' });
        }
      });
      jq(document.body).on('updated_checkout', () => { if ($('#place_order')?.getAttribute('aria-busy') !== 'true') busy(false); });
      jq(document.body).on('payment_method_selected', () => busy(false));
    }
  }

  /* ---- صفحه‌ی سفارش ---- */
  const last = $('[data-last-order]');
  if (last) { store('localStorage', 'navLastOrder', last.dataset.lastOrder); store('sessionStorage', 'cn-form', null); }
  $('[data-refresh]')?.addEventListener('click', () => location.reload());
  if ($('[data-wait]')) { // نتیجه‌ی بانک هنوز نرسیده: چند بار، با فاصله‌ی بیشتر و بیشتر، خودش تازه می‌شود.
    const tried = +(store('sessionStorage', 'cn-wait') || 0);
    if (tried < 6) setTimeout(() => { store('sessionStorage', 'cn-wait', String(tried + 1)); location.reload(); }, 8000 * 1.6 ** tried);
  } else store('sessionStorage', 'cn-wait', null);

  document.addEventListener('click', async event => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;
    const label = button.dataset.label ??= button.textContent;
    try {
      await navigator.clipboard.writeText(button.dataset.copy);
      button.textContent = 'کپی شد';
      say(button.dataset.copied);
      setTimeout(() => { button.textContent = label; }, 2000);
    } catch { say(`کپی نشد. این را بنویسید: ${button.dataset.copy}`); }
  });
  $$('form[data-once]').forEach(one => one.addEventListener('submit', event => {
    if (one.dataset.sent) { event.preventDefault(); return; }
    one.dataset.sent = 1;
    setTimeout(() => { delete one.dataset.sent; }, 8000);
  }));

  const clock = $('[data-due]');
  if (clock) {
    const end = Date.now() + (clock.dataset.due - clock.dataset.now) * 1000, left = $('[data-left]', clock); // ساعت گوشی مهم نیست؛ فاصله از سرور می‌آید.
    left.removeAttribute('role');
    const two = n => fa(n).padStart(2, '۰');
    (function tick() {
      const s = Math.max(0, Math.round((end - Date.now()) / 1000)), h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60;
      left.textContent = h ? `${fa(h)} ساعت${m ? ` و ${fa(m)} دقیقه` : ''}` : `${two(m)}:${two(s % 60)}`;
      clock.classList.toggle('is-long', h > 0);
      clock.classList.toggle('is-near', s < 300);
      if (s) { setTimeout(tick, h ? 20000 : 1000 - (Date.now() % 1000 || 1)); return; }
      left.textContent = 'تمام شد';
      const key = `cn-end-${clock.dataset.due}`;
      if (!store('sessionStorage', key) && !$('[data-receipt] [data-preview]:not([hidden])')) { store('sessionStorage', key, '1'); setTimeout(() => location.reload(), 7000); }
    })();
  }

  /* ---- رسید: دوربین یا گالری، پیش‌نمایش، عوض کردن، پیشرفت ---- */
  const receipt = $('[data-receipt]');
  if (receipt) {
    const main = $('input[name=cncr_file]', receipt), pick = $('[data-pick]', receipt), view = $('[data-preview]', receipt), image = $('img', view);
    const error = $('[data-file-error]', receipt), progress = $('[data-progress]', receipt), submit = $('[type=submit]', receipt), camera = $('[data-camera]', receipt);
    let file = null, sending = false;
    const wrong = text => { error.textContent = text; error.hidden = !text; };
    if (matchMedia('(pointer: coarse)').matches) camera.hidden = false;
    submit.disabled = true;
    const size = n => n > 1048576 ? `${fa(Math.round(n / 104857.6) / 10)} مگابایت` : `${fa(Math.max(1, Math.round(n / 1024)))} کیلوبایت`;
    /** عکس دوربین چند مگابایت است؛ پیش از فرستادن کوچک می‌شود تا با اینترنت ضعیف هم برسد. */
    async function lighter(given) {
      if (!/^image\/(jpeg|png|webp)$/.test(given.type) || given.size < 1.5 * 1048576) return given;
      try {
        const bitmap = await createImageBitmap(given), scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height));
        const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });
        const pen = canvas.getContext('2d');
        pen.fillStyle = '#fff'; pen.fillRect(0, 0, canvas.width, canvas.height);
        pen.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(done => canvas.toBlob(done, 'image/jpeg', .86));
        return blob && blob.size < given.size ? new File([blob], given.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : given;
      } catch { return given; }
    }
    function drop() {
      file = null; main.value = '';
      if (image.src) URL.revokeObjectURL(image.src);
      image.removeAttribute('src');
      view.hidden = true; pick.hidden = false; submit.disabled = true; wrong('');
    }
    async function choose(given) {
      if (!given) return;
      wrong('');
      if (!/^(image\/(jpeg|png|webp|heic|heif)|application\/pdf)$/.test(given.type) && !/\.(jpe?g|png|webp|heic|heif|pdf)$/i.test(given.name)) { wrong('عکس JPG، PNG، WebP، HEIC یا فایل PDF انتخاب کنید.'); return; }
      file = await lighter(given);
      if (file.size > +receipt.dataset.max) { file = null; wrong(`حجم فایل باید کمتر از ${fa(receipt.dataset.max / 1048576)} مگابایت باشد.`); return; }
      $('[data-file-name]', view).textContent = given.name;
      $('[data-file-size]', view).textContent = size(file.size);
      image.hidden = true;
      if (file.type.startsWith('image/')) { image.onload = () => { image.hidden = false; }; image.src = URL.createObjectURL(file); }
      pick.hidden = true; view.hidden = false; submit.disabled = false;
      submit.focus({ preventScroll: true });
    }
    $$('input[type=file]', receipt).forEach(input => input.addEventListener('change', () => { const given = input.files[0]; if (input !== main) input.value = ''; choose(given); }));
    $('[data-file-drop]', receipt).addEventListener('click', drop);
    $('[data-file-swap]', receipt).addEventListener('click', () => main.click());
    receipt.addEventListener('submit', event => {
      event.preventDefault();
      if (!file || sending) return;
      sending = true; wrong(''); submit.disabled = true; progress.hidden = false;
      const data = new FormData(receipt), bar = $('progress', progress), percent = $('[data-percent]', progress);
      data.set('cncr_file', file, file.name);
      const request = new XMLHttpRequest();
      const failed = () => { sending = false; submit.disabled = false; progress.hidden = true; wrong('رسید فرستاده نشد. اینترنت را بررسی کنید و دوباره «ارسال رسید» را بزنید؛ عکس شما همین‌جا مانده است.'); };
      request.upload.onprogress = e => { const n = e.lengthComputable ? Math.round(e.loaded / e.total * 100) : 0; bar.value = n; percent.textContent = n < 100 ? `${fa(n)}٪` : 'در حال ثبت…'; };
      request.onload = () => { const to = request.responseURL.split('#')[0]; if (request.status < 400 && /[?&]cncr=/.test(to)) location.replace(to + (/cncr=ok/.test(to) ? '' : '#receipt')); else failed(); };
      request.onerror = request.ontimeout = failed;
      request.timeout = 90000;
      request.open('POST', receipt.getAttribute('action')); // خانه‌ای به نام action در همین فرم هست و receipt.action را می‌پوشاند.
      request.send(data);
    });
  }
})();
