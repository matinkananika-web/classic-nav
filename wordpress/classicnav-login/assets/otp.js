// خانه‌های کد ورود.
// کد غلط: خانه‌ها قرمز می‌شوند و از چپ مثل دومینو روی هم می‌افتند، آخری با ضربه برق می‌زند و کارت می‌لرزد،
// رقم‌ها پایین می‌ریزند، بعد خانه‌ها از راست یکی‌یکی بلند می‌شوند.
// کد درست: خانه‌ها سبز می‌شوند و به هم می‌چسبند، نوار بالا می‌پرد، پایین می‌کوبد و کارت سبز می‌درخشد.
// خود ورودی یکی است (برای پر شدن خودکار کد پیامک) و نامرئی روی خانه‌ها می‌نشیند.
window.OtpBoxes = function OtpBoxes(input, { length = 6, card = null } = {}) {
  const wrap = document.createElement('div');
  wrap.className = 'otp';
  const row = document.createElement('div');
  row.className = 'otp-row';
  row.setAttribute('aria-hidden', 'true');
  const boxes = Array.from({ length }, () => { const b = document.createElement('b'); row.append(b); return b; });
  const spill = document.createElement('div');
  spill.className = 'otp-spill';
  spill.setAttribute('aria-hidden', 'true');
  input.before(wrap);
  wrap.append(input, row, spill);
  input.classList.add('otp-input');

  const still = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
  const wait = ms => new Promise(r => setTimeout(r, still() ? Math.min(ms, 150) : ms));
  let busy = false;

  function paint() {
    const v = input.value;
    if (v && wrap.classList.contains('is-wrong') && !busy) wrap.classList.remove('is-wrong');
    boxes.forEach((b, i) => {
      const d = v[i] || '';
      if (b.dataset.d !== d) { b.dataset.d = d; b.innerHTML = d ? `<i>${d}</i>` : ''; }
      b.classList.toggle('is-active', !busy && document.activeElement === input && i === Math.min(v.length, length - 1));
    });
  }
  ['input', 'focus', 'blur', 'keyup', 'click'].forEach(e => input.addEventListener(e, paint));
  input.addEventListener('select', () => { if (input.selectionStart !== input.value.length) input.setSelectionRange(input.value.length, input.value.length); });

  const anim = (el, frames, opts) => still() ? null : el.animate(frames, { fill: 'forwards', ...opts });

  async function fail() {
    busy = true; paint();
    wrap.classList.remove('is-right');
    wrap.classList.add('is-wrong');
    if (still()) { await wait(400); return reset(true); }

    // زمان‌بندی از روی ویدیوی نمونه (۳۰ فریم در ثانیه): هر خانه ۳ فریم بعد از قبلی می‌افتد.
    const step = 95, fall = 170, lean = 34;
    const rowBox = row.getBoundingClientRect();
    boxes.forEach((b, k) => {
      b.style.transformOrigin = '100% 100%';
      const last = k === length - 1;
      const start = k * step;
      // خانه وقتی ضربه می‌خورد یک لحظه روشن می‌شود، بعد می‌افتد.
      anim(b, [
        { transform: 'rotate(0deg)', background: '#ffd6da', boxShadow: 'inset 0 0 0 1.5px #fff, 0 0 26px 2px #ff6b78' },
        { transform: 'rotate(0deg)', offset: .22 },
        { background: '#ff47571f', boxShadow: 'inset 0 0 0 1.5px #ff4757, 0 0 16px -2px #ff4757aa', offset: .5 },
        { transform: `rotate(${last ? lean - 8 : lean}deg)`, background: '#ff47571f', boxShadow: 'inset 0 0 0 1.5px #ff4757, 0 0 16px -2px #ff4757aa' },
      ], { duration: fall + 70, delay: start, easing: 'cubic-bezier(.6,0,.9,.5)' });
      // رقم بالا می‌پرد و با چرخش پایین می‌افتد.
      const digit = b.querySelector('i');
      if (digit) {
        const r = digit.getBoundingClientRect();
        const ghost = digit.cloneNode(true);
        ghost.style.left = `${r.left - rowBox.left}px`;
        ghost.style.top = `${r.top - rowBox.top}px`;
        spill.append(ghost);
        digit.style.opacity = '0';
        const dx = 6 + Math.random() * 22, up = 26 + Math.random() * 16, down = 64 + Math.random() * 14, rot = 120 + Math.random() * 200;
        anim(ghost, [
          { transform: 'translate(0,0) rotate(0)', opacity: 1, easing: 'cubic-bezier(.2,.7,.4,1)' },
          { transform: `translate(${dx * .4}px,${-up}px) rotate(${rot * .35}deg)`, opacity: 1, offset: .3, easing: 'cubic-bezier(.5,0,.9,.4)' },
          { transform: `translate(${dx}px,${down}px) rotate(${rot}deg)`, opacity: 1, offset: .78 },
          { transform: `translate(${dx}px,${down}px) rotate(${rot}deg)`, opacity: 0 },
        ], { duration: 900, delay: start, fill: 'both' });
      }
    });
    // آخرین خانه که می‌افتد، کارت می‌لرزد.
    const hit = (length - 1) * step + fall;
    setTimeout(() => {
      if (card) anim(card, [
        { transform: 'none' }, { transform: 'translate(6px,-2px) rotate(.8deg)' }, { transform: 'translate(-5px,1px) rotate(-.6deg)' },
        { transform: 'translate(3px,0) rotate(.3deg)' }, { transform: 'none' },
      ], { duration: 300, easing: 'ease-out', fill: 'none' });
    }, hit);

    // نیم ثانیه کج می‌مانند، بعد همه با هم (از راست، کمی پشت هم) بلند می‌شوند.
    await wait(hit + 520);
    boxes.slice().reverse().forEach((b, k) => {
      const now = getComputedStyle(b).transform;
      b.getAnimations().forEach(a => a.cancel());
      anim(b, [{ transform: now === 'none' ? 'none' : now }, { transform: 'rotate(0deg)' }],
        { duration: 230, delay: k * 22, easing: 'cubic-bezier(.3,1.35,.6,1)', fill: 'none' });
    });
    await wait((length - 1) * 22 + 230);
    reset(true);
  }

  function reset(keepWrong = false) {
    boxes.forEach(b => { b.getAnimations().forEach(a => a.cancel()); b.style.transform = ''; b.style.transformOrigin = ''; });
    row.getAnimations().forEach(a => a.cancel());
    spill.replaceChildren();
    input.value = ''; input.disabled = false;
    wrap.classList.remove('is-right');
    wrap.classList.toggle('is-wrong', keepWrong);
    card?.classList.remove('is-verified');
    busy = false; paint();
    if (keepWrong) input.focus();
  }

  async function succeed() {
    busy = true; paint();
    input.disabled = true;
    wrap.classList.remove('is-wrong');
    wrap.classList.add('is-right');
    await wait(240);
    // نوار سبز بالا می‌پرد، کج می‌شود، پایین می‌کوبد و سر جایش می‌نشیند.
    anim(row, [
      { transform: 'none', offset: 0 },
      { transform: 'translateY(-16px) rotate(-6deg)', offset: .22, easing: 'cubic-bezier(.3,0,.6,1)' },
      { transform: 'translateY(-10px) rotate(-5deg)', offset: .34, easing: 'cubic-bezier(.5,0,1,.6)' },
      { transform: 'translateY(10px) rotate(1.5deg)', offset: .52, easing: 'cubic-bezier(.2,.8,.4,1)' },
      { transform: 'translateY(-4px) rotate(-.6deg)', offset: .7 },
      { transform: 'none', offset: 1 },
    ], { duration: 720, fill: 'none' });
    setTimeout(() => card?.classList.add('is-verified'), still() ? 0 : 360);
    await wait(900);
  }

  return { wrap, paint, fail, succeed, reset };
};
