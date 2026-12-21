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

    const step = 85, fall = 240, lean = 34;
    const rowBox = row.getBoundingClientRect();
    boxes.forEach((b, k) => {
      b.style.transformOrigin = '100% 100%';
      const last = k === length - 1;
      anim(b, [{ transform: 'rotate(0deg)' }, { transform: `rotate(${last ? lean - 10 : lean}deg)` }],
        { duration: fall, delay: k * step, easing: 'cubic-bezier(.55,0,1,.45)' });
      // رقم از خانه جدا می‌شود و با چرخش پایین می‌افتد.
      const digit = b.querySelector('i');
      if (digit) {
        const r = digit.getBoundingClientRect();
        const ghost = digit.cloneNode(true);
        ghost.style.left = `${r.left - rowBox.left}px`;
        ghost.style.top = `${r.top - rowBox.top}px`;
        spill.append(ghost);
        digit.style.opacity = '0';
        const dx = (Math.random() - .3) * 26, dy = 62 + Math.random() * 18, rot = (Math.random() - .5) * 320;
        anim(ghost, [
          { transform: 'translate(0,0) rotate(0)', opacity: 1 },
          { transform: `translate(${dx}px,${dy}px) rotate(${rot}deg)`, opacity: 1, offset: .55 },
          { transform: `translate(${dx * 1.1}px,${dy - 6}px) rotate(${rot * 1.08}deg)`, opacity: 1, offset: .68 },
          { transform: `translate(${dx * 1.15}px,${dy}px) rotate(${rot * 1.1}deg)`, opacity: 1, offset: .8 },
          { transform: `translate(${dx * 1.15}px,${dy}px) rotate(${rot * 1.1}deg)`, opacity: 0 },
        ], { duration: 1500, delay: 60 + k * step, easing: 'cubic-bezier(.45,0,.9,.6)' });
      }
    });
    // ضربه به آخرین خانه: برق و لرزش کارت.
    const hit = (length - 1) * step + fall - 30;
    setTimeout(() => {
      boxes[length - 1].classList.add('is-hit');
      setTimeout(() => boxes[length - 1].classList.remove('is-hit'), 180);
      if (card) anim(card, [
        { transform: 'none' }, { transform: 'translate(7px,-2px) rotate(.9deg)' }, { transform: 'translate(-6px,1px) rotate(-.7deg)' },
        { transform: 'translate(4px,0) rotate(.4deg)' }, { transform: 'translate(-2px,0)' }, { transform: 'none' },
      ], { duration: 380, easing: 'ease-out', fill: 'none' });
    }, hit);

    // خانه‌ها کمی می‌مانند، بعد از راست یکی‌یکی بلند می‌شوند.
    await wait(hit + 950);
    boxes.slice().reverse().forEach((b, k) => {
      const now = getComputedStyle(b).transform;
      b.getAnimations().forEach(a => a.cancel());
      anim(b, [{ transform: now === 'none' ? 'none' : now }, { transform: 'rotate(0deg)' }],
        { duration: 420, delay: k * 70, easing: 'cubic-bezier(.34,1.56,.64,1)', fill: 'none' });
    });
    await wait((length - 1) * 70 + 420);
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
    await wait(320);
    // نوار سبز بالا می‌پرد، کج می‌شود، پایین می‌کوبد و سر جایش می‌نشیند.
    anim(row, [
      { transform: 'none', offset: 0 },
      { transform: 'translateY(-16px) rotate(-6deg)', offset: .22, easing: 'cubic-bezier(.3,0,.6,1)' },
      { transform: 'translateY(-10px) rotate(-5deg)', offset: .34, easing: 'cubic-bezier(.5,0,1,.6)' },
      { transform: 'translateY(10px) rotate(1.5deg)', offset: .52, easing: 'cubic-bezier(.2,.8,.4,1)' },
      { transform: 'translateY(-4px) rotate(-.6deg)', offset: .7 },
      { transform: 'none', offset: 1 },
    ], { duration: 950, fill: 'none' });
    setTimeout(() => card?.classList.add('is-verified'), still() ? 0 : 480);
    await wait(1150);
  }

  return { wrap, paint, fail, succeed, reset };
};
