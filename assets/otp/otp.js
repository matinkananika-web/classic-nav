// خانه‌های کد ورود: هر رقم در خانه‌ی خودش. کد غلط: خانه‌ها مثل دومینو پشت هم می‌افتند و رقم‌ها می‌ریزند.
// کد درست: خانه‌ها به هم می‌چسبند و یک نوار سبز «تأیید شد» می‌شوند.
// خود ورودی یکی است (برای پر شدن خودکار کد پیامک) و نامرئی روی خانه‌ها می‌نشیند.
window.OtpBoxes = function OtpBoxes(input, length = 6) {
  const wrap = document.createElement('div');
  wrap.className = 'otp';
  wrap.setAttribute('aria-hidden', 'true');
  const boxes = Array.from({ length }, (_, i) => {
    const b = document.createElement('b');
    b.style.setProperty('--i', i);
    wrap.append(b);
    return b;
  });
  const done = document.createElement('span');
  done.className = 'otp-done';
  done.textContent = 'تأیید شد';
  wrap.append(done);
  input.before(wrap);
  wrap.prepend(input);
  input.classList.add('otp-input');

  let busy = false;
  const still = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
  function paint() {
    const v = input.value;
    boxes.forEach((b, i) => {
      const d = v[i] || '';
      if (b.dataset.d !== d) {
        b.dataset.d = d;
        b.innerHTML = d ? `<i>${d}</i>` : '';
      }
      b.classList.toggle('is-active', document.activeElement === input && i === Math.min(v.length, length - 1) && !busy);
    });
  }
  ['input', 'focus', 'blur', 'keyup', 'click'].forEach(e => input.addEventListener(e, paint));
  // جای مکان‌نما همیشه آخر کد است.
  input.addEventListener('select', () => { if (input.selectionStart !== input.value.length) input.setSelectionRange(input.value.length, input.value.length); });

  return {
    wrap,
    paint,
    fail(after) {
      busy = true; paint();
      boxes.forEach(b => {
        const i = b.querySelector('i');
        if (i) {
          i.style.setProperty('--dx', `${Math.round((Math.random() - .5) * 90)}px`);
          i.style.setProperty('--dy', `${Math.round(40 + Math.random() * 60)}px`);
          i.style.setProperty('--r', `${Math.round((Math.random() - .5) * 240)}deg`);
        }
      });
      wrap.classList.remove('is-wrong'); void wrap.offsetWidth;
      wrap.classList.add('is-wrong');
      setTimeout(() => {
        input.value = '';
        wrap.classList.remove('is-wrong');
        busy = false; paint();
        input.focus();
        after?.();
      }, still() ? 600 : 1250);
    },
    succeed() {
      busy = true; paint();
      wrap.classList.add('is-right');
      input.disabled = true;
      return new Promise(r => setTimeout(r, still() ? 200 : 900));
    },
    reset() {
      busy = false; input.disabled = false;
      wrap.classList.remove('is-right', 'is-wrong');
      paint();
    },
  };
};
