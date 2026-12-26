// صفحه‌ی کالا: گالری کشیدنی، ذره‌بین، نمای بزرگ با دو انگشت، نوار خرید گوشی، اشتراک‌گذاری و «خبرم کنید».
(() => {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const fa = n => n.toLocaleString('fa-IR');
  const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
  const clamp = (v, min, max) => Math.min(Math.max(v, min), max);

  /* ---- گالری ---- */
  const gallery = $('[data-gallery]'), strip = $('[data-strip]'), slides = $$('[data-slide]');
  let now = 0;
  if (strip) {
    const caption = $('[data-caption]'), sides = $$('[data-side]'), lens = $('[data-lens]'), toggle = $('[data-loupe-toggle]');
    const mark = index => {
      if (index === now) return;
      now = index;
      caption.textContent = slides[index].dataset.label;
      sides.forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
      const box = sides[index]?.parentElement;
      if (box) box.scrollBy({ left: sides[index].getBoundingClientRect().left - box.getBoundingClientRect().left - (box.clientWidth - sides[index].offsetWidth) / 2, behavior: calm() ? 'instant' : 'smooth' });
      lens.classList.remove('is-on');
    };
    const go = (index, behavior = calm() ? 'instant' : 'smooth') => {
      index = (index + slides.length) % slides.length;
      strip.scrollTo({ left: strip.scrollLeft + slides[index].getBoundingClientRect().left - strip.getBoundingClientRect().left, behavior }); // نه scrollBy: آن روی عکس بعدی می‌ایستد.
      mark(index);
    };
    // اینترنت ضعیف: اول عکس اصلی کامل می‌رسد، بعد نسخه‌ی بزرگ عکس‌های دیگر (با اولین لمس گالری، زودتر).
    const main = $('img', slides[0]);
    const rest = () => slides.forEach(slide => { const image = $('img', slide); if (image.dataset.srcset) { image.srcset = image.dataset.srcset; delete image.dataset.srcset; } });
    if (main.complete) rest(); else ['load', 'error'].forEach(name => main.addEventListener(name, rest, { once: true }));
    gallery.addEventListener('pointerdown', rest, { once: true });
    strip.addEventListener('focus', rest, { once: true });
    // عکسی که بیشترش دیده می‌شود، عکس انتخاب‌شده است؛ چه با انگشت، چه با دکمه.
    let waiting;
    strip.addEventListener('scroll', () => {
      clearTimeout(waiting);
      waiting = setTimeout(() => {
        const middle = strip.getBoundingClientRect().left + strip.clientWidth / 2;
        const far = slides.map(slide => { const box = slide.getBoundingClientRect(); return Math.abs(box.left + box.width / 2 - middle); });
        mark(far.indexOf(Math.min(...far)));
      }, 70);
    }, { passive: true });
    sides.forEach((button, index) => button.addEventListener('click', () => go(index)));
    $('[data-flip]')?.addEventListener('click', () => go(now + 1));
    strip.addEventListener('keydown', event => {
      const step = { ArrowLeft: 1, ArrowRight: -1 }[event.key];
      if (!step || slides.length < 2) return;
      event.preventDefault();
      go(now + step);
    });
    document.addEventListener('click', event => {
      const link = event.target.closest('[data-show-photo]');
      if (!link) return;
      go(+link.dataset.showPhoto, 'instant');
      gallery.scrollIntoView({ block: 'start', behavior: calm() ? 'instant' : 'smooth' });
    });

    /* ذره‌بین: تکه‌ی زیر انگشت یا موس از خود فایل عکس، دست‌کم دو برابر آنچه در صفحه است. */
    const loaded = new Set();
    const place = event => {
      const slide = slides[now], image = $('img', slide), box = image.getBoundingClientRect(), stage = lens.parentElement.getBoundingClientRect();
      const x = clamp((event.clientX - box.left) / box.width, 0, 1), y = clamp((event.clientY - box.top) / box.height, 0, 1);
      const size = lens.offsetWidth, zoom = clamp(loaded.has(slide.dataset.full) ? +image.getAttribute('width') / box.width : 0, 2.2, 2.6);
      const touch = event.pointerType === 'touch'; // شیشه بالای انگشت می‌نشیند تا دست جلوی دید را نگیرد.
      const top = box.top - stage.top + y * box.height - size / 2 - (touch ? size * .62 : 0);
      lens.style.transform = `translate(${clamp(box.left - stage.left + x * box.width - size / 2, 4, stage.width - size - 4)}px,${clamp(top, 4, stage.height - size - 4)}px)`;
      const source = loaded.has(slide.dataset.full) ? slide.dataset.full : image.currentSrc || image.src;
      if (lens.dataset.source !== source) { lens.dataset.source = source; lens.style.backgroundImage = `url("${source}")`; }
      lens.style.backgroundSize = `${box.width * zoom}px ${box.height * zoom}px`;
      lens.style.backgroundPosition = `${size / 2 - x * box.width * zoom}px ${size / 2 - y * box.height * zoom}px`;
      lens.classList.add('is-on');
    };
    const sharpen = () => {
      const url = slides[now].dataset.full;
      if (loaded.has(url)) return;
      const file = new Image();
      file.src = url;
      file.decode().then(() => loaded.add(url)).catch(() => {});
    };
    toggle.addEventListener('click', () => {
      const on = gallery.classList.toggle('is-loupe');
      toggle.setAttribute('aria-pressed', String(on));
      lens.classList.remove('is-on');
      if (!on) return;
      sharpen();
      const box = $('img', slides[now]).getBoundingClientRect();
      place({ clientX: box.left + box.width / 2, clientY: box.top + box.height / 2 });
    });
    ['pointerdown', 'pointermove'].forEach(type => strip.addEventListener(type, event => {
      if (!gallery.classList.contains('is-loupe') || (type === 'pointermove' && event.pointerType !== 'mouse' && !event.buttons)) return;
      if (type === 'pointerdown' && event.pointerType !== 'mouse') strip.setPointerCapture(event.pointerId);
      sharpen();
      place(event);
    }));
    strip.addEventListener('pointerleave', event => { if (event.pointerType === 'mouse') lens.classList.remove('is-on'); });

    /* ---- نمای بزرگ: عکس در مختصات خودش با یک جابه‌جایی و یک بزرگی نشان داده می‌شود ---- */
    const viewer = $('#photo-viewer'), stage = $('[data-viewer-stage]'), image = $('img', stage);
    const label = $('[data-viewer-label]'), counter = $('[data-viewer-count]');
    let at = 0, fit = 1, scale = 1, x = 0, y = 0, width = 1, height = 1, best = 1, wide = false;
    const limit = () => clamp(best * 3 / (fit * devicePixelRatio), 2.5, 12); // تا جایی که جزئیات واقعی هست؛ بیشترش فقط تار می‌شود.
    function draw(smooth) {
      const seenW = width * fit * scale, seenH = height * fit * scale;
      const roomX = Math.max(0, (seenW - stage.clientWidth) / 2), roomY = Math.max(0, (seenH - stage.clientHeight) / 2);
      if (scale <= 1) x = 0; else x = clamp(x, -roomX, roomX);
      y = scale <= 1 ? 0 : clamp(y, -roomY, roomY);
      image.style.transition = smooth && !calm() ? 'transform .28s cubic-bezier(.23,1,.32,1)' : 'none';
      image.style.transform = `translate(${x - seenW / 2}px,${y - seenH / 2}px) scale(${fit * scale})`;
      stage.classList.toggle('is-zoomed', scale > 1.01);
      $('[data-viewer-out]').disabled = scale <= 1.01;
      $('[data-viewer-in]').disabled = scale >= limit() - .01;
      if (scale * fit * devicePixelRatio > 1) original();
    }
    // فایل دست‌نخورده‌ی فروشنده، فقط وقتی کسی بیشتر از اندازه‌ی نسخه‌ی صفحه بزرگ کند.
    function original() {
      const { full, original: url } = slides[at].dataset;
      if (wide || url === full) return;
      wide = true;
      const file = new Image(), mine = at;
      file.src = url;
      file.decode().then(() => { if (mine === at && viewer.open) { image.src = url; best = Math.max(1, file.naturalWidth / width); draw(); } }).catch(() => {});
    }
    function measure() {
      const pad = stage.clientWidth < 700 ? 16 : 60;
      fit = Math.min((stage.clientWidth - pad * 2) / width, (stage.clientHeight - (stage.clientWidth < 700 ? 176 : 190)) / height);
    }
    function open(index, from) {
      at = (index + slides.length) % slides.length;
      const slide = slides[at], small = $('img', slide);
      width = +small.getAttribute('width'); height = +small.getAttribute('height');
      wide = false; best = 1; scale = 1; x = y = 0;
      image.width = width; image.height = height;
      image.alt = small.alt;
      image.src = small.currentSrc || slide.dataset.full; // اول همان که در صفحه بود، بعد فایل کامل
      const full = new Image(), mine = at;
      full.src = slide.dataset.full;
      full.decode().then(() => { if (mine === at && !wide) image.src = slide.dataset.full; }).catch(() => {});
      label.textContent = slide.dataset.label;
      if (counter) counter.textContent = `${fa(at + 1)} از ${fa(slides.length)}`;
      measure(); draw();
      if (from && !calm()) image.animate([{ opacity: 0, translate: `${from * 40}px 0` }, { opacity: 1, translate: '0 0' }], { duration: 240, easing: 'cubic-bezier(.23,1,.32,1)' });
    }
    // نقطه‌ی زیر انگشت‌ها سر جایش می‌ماند.
    function zoom(next, px = 0, py = 0, smooth) {
      next = clamp(next, 1, limit());
      x = px - (px - x) * next / scale;
      y = py - (py - y) * next / scale;
      scale = next;
      draw(smooth);
    }
    const point = event => { const box = stage.getBoundingClientRect(); return [event.clientX - box.left - box.width / 2, event.clientY - box.top - box.height / 2]; };
    const show = () => {
      viewer.showModal();
      open(now);
      if (!calm()) viewer.animate([{ opacity: 0 }, { opacity: 1 }], 180);
    };
    $('[data-zoom]').addEventListener('click', show);
    strip.addEventListener('click', event => { if (!gallery.classList.contains('is-loupe') && event.target.closest('[data-slide]')) show(); });
    $('[data-viewer-close]').addEventListener('click', () => viewer.close());
    viewer.addEventListener('close', () => { go(at, 'instant'); fingers.clear(); $('[data-zoom]').focus({ preventScroll: true }); });
    $('[data-viewer-in]').addEventListener('click', () => zoom(scale * 1.7, 0, 0, true));
    $('[data-viewer-out]').addEventListener('click', () => zoom(scale / 1.7, 0, 0, true));
    $('[data-viewer-next]')?.addEventListener('click', () => open(at + 1, -1));
    $('[data-viewer-prev]')?.addEventListener('click', () => open(at - 1, 1));
    viewer.addEventListener('keydown', event => {
      const act = {
        ArrowLeft: () => slides.length > 1 && open(at + 1, -1), ArrowRight: () => slides.length > 1 && open(at - 1, 1),
        '+': () => zoom(scale * 1.4, 0, 0, true), '=': () => zoom(scale * 1.4, 0, 0, true), '-': () => zoom(scale / 1.4, 0, 0, true), 0: () => zoom(1, 0, 0, true),
      }[event.key];
      if (act && !event.ctrlKey && !event.metaKey) { event.preventDefault(); act(); }
    });
    stage.addEventListener('wheel', event => { event.preventDefault(); zoom(scale * Math.exp(-clamp(event.deltaY, -120, 120) / 320), ...point(event)); }, { passive: false });
    addEventListener('resize', () => { if (viewer.open) { measure(); draw(); } });

    const fingers = new Map();
    let start, tap = 0, tapAt = [0, 0], moved = false;
    const begin = () => {
      const [a, b] = [...fingers.values()];
      start = b ? { gap: Math.hypot(a[0] - b[0], a[1] - b[1]) || 1, mid: [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2], scale, x, y } : a ? { from: a, x, y } : null;
    };
    stage.addEventListener('pointerdown', event => {
      stage.setPointerCapture(event.pointerId);
      if (!fingers.size) moved = false;
      if (fingers.size < 2) fingers.set(event.pointerId, point(event));
      stage.classList.add('is-held');
      begin();
    });
    stage.addEventListener('pointermove', event => {
      if (!fingers.has(event.pointerId)) return;
      fingers.set(event.pointerId, point(event));
      const [a, b] = [...fingers.values()];
      if (b) {
        moved = true;
        const mid = [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
        scale = clamp(start.scale * Math.hypot(a[0] - b[0], a[1] - b[1]) / start.gap, 1, limit());
        x = mid[0] - (start.mid[0] - start.x) * scale / start.scale;
        y = mid[1] - (start.mid[1] - start.y) * scale / start.scale;
        draw();
      } else {
        const dx = a[0] - start.from[0], dy = a[1] - start.from[1];
        if (Math.hypot(dx, dy) > 8) moved = true;
        if (scale > 1.01) { x = start.x + dx; y = start.y + dy; draw(); } else if (slides.length > 1 && moved) {
          image.style.transition = 'none';
          image.style.transform = `translate(${dx - width * fit / 2}px,${-height * fit / 2}px) scale(${fit})`;
        }
      }
    });
    const lift = event => {
      if (!fingers.has(event.pointerId)) return;
      const end = fingers.get(event.pointerId), single = fingers.size === 1, from = start?.from;
      fingers.delete(event.pointerId);
      begin();
      if (!single) return;
      stage.classList.remove('is-held');
      const dx = from ? end[0] - from[0] : 0;
      if (event.type === 'pointercancel') draw(true);
      else if (scale <= 1.01 && moved && from) {
        if (slides.length > 1 && Math.abs(dx) > Math.min(70, stage.clientWidth * .16)) dx > 0 ? open(at + 1, 1) : open(at - 1, -1);
        else draw(true);
      } else if (!moved) {
        // دو ضربه: بزرگ روی همان نقطه، یا برگشت به اندازه‌ی کامل
        if (event.timeStamp - tap < 320 && Math.hypot(end[0] - tapAt[0], end[1] - tapAt[1]) < 40) { tap = 0; scale > 1.01 ? zoom(1, 0, 0, true) : zoom(Math.min(2.6, limit()), ...end, true); } else { tap = event.timeStamp; tapAt = end; }
      }
    };
    stage.addEventListener('pointerup', lift);
    stage.addEventListener('pointercancel', lift);
  }

  /* ---- کد کالا و اشتراک‌گذاری ---- */
  $('[data-copy-code]')?.addEventListener('click', async event => {
    const button = event.currentTarget, status = $('[data-code-status]');
    try {
      await navigator.clipboard.writeText($('[data-order-code]').textContent);
      button.textContent = 'کپی شد';
      status.textContent = 'کد کالا کپی شد.';
      setTimeout(() => { button.textContent = 'کپی'; }, 2200);
    } catch {
      getSelection().selectAllChildren($('[data-order-code]'));
      status.textContent = 'کد کالا را انتخاب و کپی کنید.';
    }
  });
  $('[data-share]')?.addEventListener('click', async event => {
    const { share: url, title } = event.currentTarget.dataset, text = $('span', event.currentTarget);
    if (navigator.share && matchMedia('(pointer: coarse)').matches) {
      try { await navigator.share({ title, url }); return; } catch (error) { if (error.name === 'AbortError') return; }
    }
    try { await navigator.clipboard.writeText(url); text.textContent = 'پیوند کپی شد'; } catch { text.textContent = 'کپی نشد'; }
    setTimeout(() => { text.textContent = 'اشتراک‌گذاری'; }, 2200);
  });

  /* ---- نوار خرید گوشی ---- */
  const bar = $('[data-buybar]'), area = $('[data-buy-area]');
  if (bar && area && 'IntersectionObserver' in window) {
    const set = on => { bar.classList.toggle('is-on', on); bar.inert = !on; };
    new IntersectionObserver(([entry]) => set(!entry.isIntersecting && entry.boundingClientRect.bottom < innerHeight / 2)).observe(area);
    $('[href="#wanted"]', bar)?.addEventListener('click', event => {
      event.preventDefault();
      area.scrollIntoView({ block: 'center', behavior: calm() ? 'instant' : 'smooth' });
      $('input[type=tel]', area)?.focus({ preventScroll: true });
    });
  }

  /* ---- نمونه‌ی مشابه رسید، خبرم کنید ---- */
  // حالت فرم: new (ثبت)، done (ثبت شده)، phone (شماره برای لغو)، code (کد پیامک‌شده برای لغو). نوار پایین گوشی هم از همین پیروی می‌کند.
  const form = $('[data-wanted]');
  if (form) {
    const { phone, code, product } = form.elements, status = $('.wanted-status', form);
    const phoneRow = $('[data-wanted-phone]', form), codeRow = $('[data-wanted-code]', form), links = $('[data-wanted-links]', form), other = $('[data-wanted-other]', form), ask = $('[data-wanted-ask]', form);
    const main = $('button', phoneRow), barButton = bar && $('[href="#wanted"]', bar), barText = bar && $('p span', bar), first = barText?.textContent;
    // فقط شماره‌ی کالا در مرورگر می‌ماند، نه شماره‌ی موبایل؛ تا با برگشتن به صفحه دوباره همان درخواست ثبت نشود.
    const key = 'cn-wanted', kept = () => { try { return JSON.parse(localStorage.getItem(key)) || {}; } catch { return {}; } };
    const keep = on => { const all = kept(); if (on) all[product.value] = 1; else delete all[product.value]; try { localStorage.setItem(key, JSON.stringify(all)); } catch {} };
    let state = '';
    const show = (next, message = '', good = true) => {
      state = next;
      const done = state === 'done';
      phoneRow.hidden = done || state === 'code';
      phone.disabled = done;
      codeRow.hidden = code.disabled = state !== 'code';
      main.textContent = state === 'phone' ? 'فرستادن کد' : 'خبرم کنید';
      links.hidden = !done && state !== 'code' && state !== 'phone';
      $('[data-wanted-cancel]', form).hidden = !done;
      other.hidden = false;
      other.textContent = done ? 'ثبت با شماره‌ی دیگر' : 'برگشت';
      ask.hidden = true;
      status.textContent = message;
      status.classList.toggle('is-ok', good);
      if (barButton) {
        barButton.textContent = state === 'new' ? 'خبرم کنید' : 'ثبت شد';
        barButton.classList.toggle('is-done', state !== 'new');
        barText.textContent = state === 'new' ? first : 'خبرتان می‌کنیم';
      }
    };
    const post = async extra => {
      const body = new URLSearchParams(new FormData(form));
      body.set('json', '1');
      body.set('phone', phone.value);
      Object.entries(extra).forEach(([name, value]) => body.set(name, value));
      const response = await fetch(form.getAttribute('action'), { method: 'POST', credentials: 'same-origin', body });
      if (!response.ok) throw Error();
      return response.json();
    };
    const send = async extra => {
      const buttons = form.querySelectorAll('button');
      buttons.forEach(button => { button.disabled = true; });
      try {
        let result = await post(extra);
        if (result.nonce) { // صفحه مدت زیادی باز مانده بود؛ یک بار با مهر تازه.
          form.elements.nonce.value = result.nonce;
          form.elements.time.value = result.time;
          result = await post(extra);
        }
        return result;
      } catch { return { state: 'lost', message: 'پاسخ فروشگاه دریافت نشد. دوباره تلاش کنید.' }; } finally { buttons.forEach(button => { button.disabled = false; }); }
    };
    const say = result => { status.textContent = result.message; status.classList.remove('is-ok'); };
    const cancel = async extra => {
      status.textContent = '';
      const result = await send({ do: 'cancel', ...extra });
      if (result.state === 'off' || result.state === 'none') {
        keep(false);
        show('new', result.message);
      } else if (result.state === 'code') {
        show('code', result.message);
        code.value = '';
        code.focus({ preventScroll: true });
      } else if (result.state === 'phone' && state === 'done') {
        show('phone', 'شماره‌ای را که با آن ثبت کردید بنویسید تا کد لغو به همان پیامک شود.');
        phone.focus({ preventScroll: true });
      } else {
        say(result);
        ask.hidden = result.state !== 'contact';
        (state === 'code' ? code : phone).focus({ preventScroll: true });
      }
    };
    form.noValidate = true; // پیام خطا را خود فروشگاه به فارسی می‌دهد.
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (state === 'done') return;
      if (state === 'phone') return cancel({ code: '' });
      if (state === 'code') return code.value.trim() ? cancel({}) : code.focus();
      status.textContent = '';
      const result = await send({ do: '' });
      if (result.ok) {
        keep(true);
        show('done', result.message);
      } else {
        say(result);
        phone.focus();
      }
    });
    $('[data-wanted-cancel]', form).addEventListener('click', event => { event.preventDefault(); cancel({ code: '' }); });
    other.addEventListener('click', () => {
      if (state !== 'done') return show('done', form.dataset.mine);
      phone.value = '';
      show('new');
      phone.focus({ preventScroll: true });
    });
    const now = form.dataset.wanted;
    if (now === 'done' || (now === 'new' && kept()[product.value])) show('done', status.textContent || form.dataset.mine);
    else show(now === 'code' ? 'code' : 'new', status.textContent, status.classList.contains('is-ok'));
  }
})();
