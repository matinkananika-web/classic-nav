// کلاسیک ناو: فهرست موبایل، جست‌وجو و گالری کالا.
(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  const toggle = $('[data-menu-toggle]');
  const mobile = $('[data-mobile-nav]');
  toggle?.addEventListener('click', () => {
    const open = toggle.getAttribute('aria-expanded') !== 'true';
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'بستن فهرست' : 'باز کردن فهرست');
    mobile.hidden = !open;
  });

  const search = $('[data-search-dialog]');
  $('[data-open-search]')?.addEventListener('click', () => {
    search.showModal();
    $('input[type=search]', search)?.focus();
  });

  // گالری صفحه‌ی کالا
  const gallery = $('[data-gallery]');
  if (gallery) {
    const photo = $('[data-product-photo]', gallery);
    const caption = $('.image-caption', gallery);
    const sides = $$('[data-side-src]');
    const viewer = $('#photo-viewer');
    const big = viewer && $('img', viewer);
    let current = 0;
    const show = i => {
      current = i;
      const b = sides[i];
      photo.src = b.dataset.sideSrc;
      photo.alt = b.dataset.sideAlt;
      caption.textContent = b.dataset.sideLabel;
      sides.forEach((s, j) => s.setAttribute('aria-pressed', String(j === i)));
    };
    sides.forEach((b, i) => b.addEventListener('click', () => show(i)));
    $('[data-flip]', gallery)?.addEventListener('click', () => sides.length && show((current + 1) % sides.length));
    $('[data-zoom]', gallery)?.addEventListener('click', () => {
      big.src = sides[current]?.dataset.sideFull || photo.src;
      big.alt = photo.alt;
      big.classList.remove('enlarged');
      $('[data-enlarge]', viewer).setAttribute('aria-pressed', 'false');
      viewer.showModal();
    });
    $('[data-enlarge]', viewer)?.addEventListener('click', e => {
      e.currentTarget.setAttribute('aria-pressed', String(big.classList.toggle('enlarged')));
    });
  }

  // مرتب‌سازی ویترین بدون دکمه
  $$('select[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form.requestSubmit()));

  // فیلدهای خالی در نشانی صفحه نیایند و پنل فیلتر با کلیک بیرون یا Escape بسته شود.
  const catalog = $('[data-catalog-form]');
  catalog?.addEventListener('submit', () => {
    const search = $('[name=s]', catalog);
    const empty = $$('[name]', catalog).filter(field => !field.value.trim());
    if (!search.value.trim()) empty.push($('[name=post_type]', catalog));
    empty.forEach(field => { field.disabled = true; });
    setTimeout(() => empty.forEach(field => { field.disabled = false; }));
  });
  const more = $('.catalog-more');
  document.addEventListener('click', event => { if (more?.open && !more.contains(event.target)) more.open = false; });
  more?.addEventListener('keydown', event => {
    if (event.key === 'Escape') { more.open = false; $('summary', more).focus(); }
  });
})();
