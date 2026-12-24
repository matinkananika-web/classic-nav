// «نمایش › صفحه‌ی اصلی»: جابه‌جا کردن بخش‌ها، انتخاب کالا و قصه، انتخاب تصویر.
(() => {
  const form = document.getElementById('cnh-form');
  if (!form) return;
  const { ajax, nonce } = window.CNS_HOME;
  const $ = (s, root = form) => root.querySelector(s);
  let dirty = false;
  const changed = () => { dirty = true; $('.cnh-dirty').hidden = false; };
  form.addEventListener('input', changed);
  form.addEventListener('change', changed);
  addEventListener('beforeunload', event => { if (dirty) event.preventDefault(); });
  form.addEventListener('submit', event => {
    const ask = event.submitter?.dataset.confirm;
    if (ask && !confirm(ask)) { event.preventDefault(); return; }
    // ترتیب بخش‌ها از جای هر کدام در صفحه خوانده می‌شود.
    [...form.querySelectorAll('.cnh-section')].forEach((box, i) => box.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace(/^home\[\d+\]/, `home[${i}]`); }));
    dirty = false;
  });

  if (window.jQuery?.fn.sortable) {
    window.jQuery('.cnh-list').sortable({ handle: '.cnh-head .cnh-move', items: '> :not([data-fixed])', axis: 'y', update: changed });
    window.jQuery('[data-sort] tbody').sortable({ handle: '.cnh-move', axis: 'y', update: changed });
  }

  // تاریخ شمسی کنار تاریخ انتخاب‌شده
  const jalali = field => {
    const out = field.parentElement.querySelector('[data-jalali]');
    if (out) out.textContent = field.value ? new Date(field.value).toLocaleString('fa-IR-u-ca-persian', { dateStyle: 'full', timeStyle: 'short' }) : '';
  };
  form.querySelectorAll('[type=datetime-local]').forEach(field => { jalali(field); field.addEventListener('input', () => jalali(field)); });

  let frame, target;
  function chooseImage(box) {
    target = box;
    if (!frame) {
      frame = window.wp.media({ title: 'انتخاب تصویر', library: { type: 'image' }, multiple: false, button: { text: 'همین تصویر' } });
      frame.on('select', () => {
        const image = frame.state().get('selection').first().toJSON();
        setImage(target, image.id, image.sizes?.thumbnail?.url || image.url);
      });
    }
    frame.open();
  }
  function setImage(box, id, url) {
    $('input', box).value = id;
    const img = $('img', box);
    img.src = url; img.hidden = !id;
    $('[data-clear]', box).hidden = !id;
    changed();
  }

  form.addEventListener('click', event => {
    const on = selector => event.target.closest(selector);
    const image = on('[data-image]');
    if (image && on('[data-choose]')) return chooseImage(image);
    if (image && on('[data-clear]')) return setImage(image, 0, '');
    const step = on('[data-up], [data-down]');
    if (step) {
      const row = step.closest('li'), up = step.hasAttribute('data-up');
      const next = up ? row.previousElementSibling : row.nextElementSibling;
      if (next && !next.matches('[data-fixed]')) { up ? next.before(row) : next.after(row); step.focus(); changed(); }
      return;
    }
    if (on('[data-drop]')) { on('li, tr').remove(); changed(); return; }
    const add = on('[data-add]');
    if (add) {
      const field = add.closest('.cnh-field');
      const row = $('[data-row]', field).content.cloneNode(true);
      row.querySelectorAll('[name]').forEach(input => { input.name = input.name.replace('__i__', Date.now()); });
      $('tbody', field).append(row);
      changed();
    }
  });

  // «زیر ذره‌بین»: جای هر نکته با کلیک روی عکس
  form.querySelectorAll('[data-spots]').forEach(area => {
    const photo = $('.cnh-photo', area), rows = [...area.querySelectorAll('.cnh-spot')];
    if (!photo) return;
    const marks = [...photo.querySelectorAll('i')];
    const show = () => rows.forEach((row, i) => {
      marks[i].hidden = !$('[type=text]', row).value;
      marks[i].textContent = (i + 1).toLocaleString('fa-IR');
      marks[i].style.left = $('[data-x]', row).value + '%';
      marks[i].style.top = $('[data-y]', row).value + '%';
    });
    photo.addEventListener('click', event => {
      const box = photo.getBoundingClientRect(), row = rows.find(r => $('[type=radio]', r).checked);
      $('[data-x]', row).value = ((event.clientX - box.left) / box.width * 100).toFixed(1);
      $('[data-y]', row).value = ((event.clientY - box.top) / box.height * 100).toFixed(1);
      show(); changed();
    });
    area.addEventListener('input', show);
    area.addEventListener('focusin', event => { const row = event.target.closest('.cnh-spot'); if (row) $('[type=radio]', row).checked = true; });
    show();
  });

  form.querySelectorAll('[data-pick]').forEach(pick => {
    const list = $('ul', pick), input = $('input[type=search]', pick), found = $('.cnh-found', pick), max = +pick.dataset.max;
    const chosen = () => [...list.children].map(li => +li.dataset.id);
    const refresh = () => { input.hidden = max > 1 && chosen().length >= max; };
    const cell = (item, tag) => {
      const box = document.createElement(tag), img = document.createElement('img'), text = document.createElement('span'), note = document.createElement('small');
      img.src = item.image; img.alt = ''; text.textContent = item.name; note.textContent = item.note; text.append(note); box.append(img, text);
      return box;
    };
    function choose(item) {
      const li = cell(item, 'li');
      li.dataset.id = item.id;
      const hidden = Object.assign(document.createElement('input'), { type: 'hidden', name: pick.dataset.name, value: item.id });
      li.prepend(hidden);
      li.insertAdjacentHTML('beforeend', '<button type="button" class="button-link" data-up aria-label="بالاتر">↑</button><button type="button" class="button-link button-link-delete" data-drop>برداشتن</button>');
      if (max === 1) list.replaceChildren();
      list.append(li);
      input.value = ''; found.hidden = true; refresh(); changed();
    }
    let timer, request;
    async function search() {
      request?.abort(); request = new AbortController();
      const url = `${ajax}?${new URLSearchParams({ action: 'cns_home_find', _ajax_nonce: nonce, q: input.value.trim(), kind: pick.dataset.pick })}`;
      try {
        const answer = await (await fetch(url, { credentials: 'same-origin', signal: request.signal })).json();
        const items = (answer.data || []).filter(item => !chosen().includes(item.id));
        found.replaceChildren(...items.map(item => { const b = cell(item, 'button'); b.type = 'button'; b.addEventListener('click', () => choose(item)); return b; }));
        if (!items.length) found.textContent = 'چیزی پیدا نشد.';
        found.hidden = false;
      } catch (error) { if (error.name !== 'AbortError') { found.textContent = 'جست‌وجو انجام نشد. دوباره امتحان کنید.'; found.hidden = false; } }
    }
    input.addEventListener('focus', search);
    input.addEventListener('input', event => { event.stopPropagation(); clearTimeout(timer); timer = setTimeout(search, 250); });
    input.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); if (event.key === 'Escape') found.hidden = true; });
    document.addEventListener('click', event => { if (!pick.contains(event.target)) found.hidden = true; });
    new MutationObserver(refresh).observe(list, { childList: true });
    refresh();
  });
})();
