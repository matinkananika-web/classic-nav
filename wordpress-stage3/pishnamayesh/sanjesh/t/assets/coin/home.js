// بخش‌های صفحه‌ی اصلی تازه: سربرگ روی مخمل، ذره‌بین، فهرست‌های ویترین منتخب و دیده‌شده‌ها. هیچ‌کدام جلوی اسکرول را نمی‌گیرد.
(() => {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

  // سربرگ تا وقتی روی سکه است زمینه ندارد.
  const hero = $('[data-coin-hero]');
  if (hero) new IntersectionObserver(([entry]) => document.documentElement.classList.toggle('over-hero', entry.isIntersecting), { rootMargin: '-84px 0px 0px' }).observe(hero);

  /* زیر ذره‌بین */
  const photo = $('[data-loupe]');
  if (photo) {
    const image = $('img', photo), spots = $$('[data-spot]');
    const move = (x, y) => { photo.style.setProperty('--x', x.toFixed(2)); photo.style.setProperty('--y', y.toFixed(2)); };
    const mark = spot => spots.forEach(other => other.setAttribute('aria-pressed', String(other === spot)));
    const show = () => { photo.style.setProperty('--photo', `url("${image.currentSrc || image.src}")`); photo.classList.add('is-ready'); };
    if (image.complete && image.naturalWidth) show();
    else image.addEventListener('load', show, { once: true });
    spots.forEach(spot => spot.addEventListener('click', () => {
      photo.classList.add('is-moving');
      move(...spot.dataset.spot.split(',').map(Number));
      mark(spot);
    }));
    // جای انگشت یا موس روی عکس، به درصد. حرکت عمودی انگشت مال اسکرول صفحه است (touch-action: pan-y).
    const place = event => {
      const box = image.getBoundingClientRect(), part = (v, size) => Math.min(Math.max(v / size * 100, 4), 96);
      move(part(event.clientX - box.left, box.width), part(event.clientY - box.top, box.height));
      mark(null);
    };
    photo.addEventListener('pointermove', event => {
      if (event.pointerType !== 'mouse' && !event.buttons) return;
      photo.classList.remove('is-moving');
      place(event);
    });
    photo.addEventListener('click', event => { photo.classList.add('is-moving'); place(event); });
  }

  /* ویترین منتخب */
  $$('[data-tabs]').forEach(box => {
    const tabs = $$('[role=tab]', box);
    const panel = tab => document.getElementById(tab.getAttribute('aria-controls'));
    const open = (tab, focus) => {
      tabs.forEach(other => {
        const on = other === tab;
        other.setAttribute('aria-selected', String(on));
        other.classList.toggle('active', on);
        other.tabIndex = on ? 0 : -1;
        panel(other).hidden = !on;
      });
      if (focus) tab.focus();
      if (!matchMedia('(prefers-reduced-motion: reduce)').matches) panel(tab).animate([{ opacity: .4 }, { opacity: 1 }], 220);
    };
    tabs.forEach((tab, i) => {
      tab.addEventListener('click', () => open(tab));
      tab.addEventListener('keydown', event => {
        const step = { ArrowLeft: 1, ArrowRight: -1 }[event.key];
        const next = step ? tabs[(i + step + tabs.length) % tabs.length] : { Home: tabs[0], End: tabs[tabs.length - 1] }[event.key];
        if (next) { event.preventDefault(); open(next, true); }
      });
    });
  });

  /* اخیراً دیده‌اید */
  const recent = $('[data-recent]');
  if (recent) {
    let seen = [];
    try { seen = JSON.parse(localStorage.getItem('classic-nav-seen') || '[]'); } catch { /* Optional. */ }
    if (Array.isArray(seen) && seen.length) {
      const fill = async () => {
        try {
          const response = await fetch(`${window.CLASSIC_NAV.items}&${new URLSearchParams({ recent: 1, ids: seen.slice(0, 12).join() })}`, { credentials: 'same-origin' });
          const { html } = await response.json();
          if (html) { $('[data-recent-list]', recent).innerHTML = html; recent.hidden = false; }
        } catch { /* بدون پاسخ سرور، این بخش پنهان می‌ماند. */ }
      };
      // خود بخش هنوز پنهان است، پس نزدیک شدن به بخش قبلی نشانه است؛ فهرست پیش از دیده شدن می‌رسد و صفحه نمی‌پرد.
      const watch = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) { watch.disconnect(); fill(); } }, { rootMargin: '900px 0px' });
      watch.observe(recent.previousElementSibling || document.body);
    }
    $('[data-recent-clear]', recent).addEventListener('click', () => {
      try { localStorage.setItem('classic-nav-seen', '[]'); } catch { /* Optional. */ }
      recent.hidden = true;
    });
  }
})();
