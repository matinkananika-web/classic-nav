// فیلم صفحه‌ی اول: هر حرکت اسکرول، فقط صحنه‌ی بعدی را شروع می‌کند.
// خود صحنه با زمان ثابت اجرا می‌شود؛ سرعت دست کاربر روی چرخش سکه اثری ندارد.
(() => {
  const SCENE = 2000; // زمان هر صحنه، هزارم ثانیه. عدد بزرگ‌تر یعنی آرام‌تر.

  const root = document.documentElement;
  const track = document.querySelector('[data-film]');
  const chapters = [...document.querySelectorAll('[data-chapter]')];
  const spin = document.querySelector('[data-coin-spin]');
  // در موزه صفحه آزاد اسکرول می‌شود و صحنه دنبال آن می‌آید؛ هیچ چرخ، لمس یا کلیدی گرفته نمی‌شود.
  const free = track.hasAttribute('data-free');

  // جای سکه در هر فصل: x و y نسبت به قاب، r نسبت به واحد قاب، turn دورهای چرخش.
  const wide = [
    { x: .5, y: .47, r: .33, turn: 0 },
    { x: .27, y: .53, r: .36, turn: 1 },
    { x: .87, y: .56, r: .62, turn: 2 },
    { x: .17, y: .74, r: .52, turn: 3 },
    { x: .5, y: .52, r: .42, turn: 4 }
  ];
  const tall = [
    { x: .5, y: .43, r: .39, turn: 0 },
    { x: .5, y: .33, r: .36, turn: 1 },
    { x: .82, y: .27, r: .62, turn: 2 },
    { x: .16, y: .29, r: .54, turn: 3 },
    { x: .5, y: .47, r: .44, turn: 4 }
  ];
  const last = chapters.length - 1;
  const clamp = (v, a, b) => Math.min(Math.max(v, a), b);
  const smooth = v => v * v * v * (v * (v * 6 - 15) + 10);
  const clock = () => performance.now();
  const active = () => root.classList.contains('film');

  // ---- نمایش: current جای فیلم است؛ عدد درست یعنی یک فصل، بین دو عدد یعنی در راه.
  let current = 0;
  window.coinPose = (w, h) => {
    if (!active()) return null;
    const list = w > h * 1.05 ? wide : tall;
    const unit = w > h * 1.05 ? Math.min(h, w * .6) : Math.min(w, h * .56);
    const i = Math.min(Math.floor(current), last - 1);
    const t = smooth(clamp((current - i - .03) / .94, 0, 1));
    const a = list[i], b = list[i + 1], mix = k => a[k] + (b[k] - a[k]) * t;
    const pose = { x: mix('x'), y: mix('y'), r: mix('r') * unit, turn: mix('turn') };
    spin.style.transform = `translate(${pose.x * w - pose.r}px, ${pose.y * h - pose.r}px)`;
    spin.style.width = spin.style.height = `${pose.r * 2}px`;
    return pose;
  };
  // شعاع سکه در هر فصل، تا scene.js برای هر اندازه‌ی نمایشگر فایل هم‌اندازه بگیرد.
  window.coinRadius = (i, w, h) => (w > h * 1.05 ? wide[i].r * Math.min(h, w * .6) : tall[i].r * Math.min(w, h * .56));
  // متن هر فصل کلمه به کلمه می‌آید؛ پیوندها و دکمه‌ها هر کدام یک «کلمه»‌اند.
  function splitWords(el) {
    [...el.childNodes].forEach(node => {
      if (node.nodeType === 1) { if (!node.matches('a, .w')) splitWords(node); return; }
      if (node.nodeType !== 3 || !node.textContent.trim()) return;
      const frag = document.createDocumentFragment();
      node.textContent.split(/(\s+)/).forEach(bit => {
        if (!bit) return;
        if (/^\s+$/.test(bit)) { frag.append(bit); return; }
        const w = document.createElement('span'); w.className = 'w'; w.textContent = bit; frag.append(w);
      });
      node.replaceWith(frag);
    });
  }
  const words = chapters.map(chapter => {
    chapter.querySelectorAll('h1, h2, p').forEach(splitWords);
    return [...chapter.querySelectorAll('.w, a')];
  });

  // فقط چیزی که واقعاً عوض شده نوشته می‌شود؛ فصل‌های دور کاری به مرورگر نمی‌دهند.
  const written = new WeakMap();
  function dress(el, opacity, transform) {
    const was = written.get(el) || {};
    if (opacity !== undefined && was.opacity !== opacity) el.style.opacity = was.opacity = opacity;
    if (transform !== undefined && was.transform !== transform) el.style.transform = was.transform = transform;
    written.set(el, was);
  }
  const parts = chapters.map(chapter => [...chapter.children].filter(part => part.tagName !== 'IMG'));
  const title = [...chapters[0].querySelectorAll('h1 > span')];

  function paint() {
    chapters.forEach((chapter, i) => {
      const d = current - i, reach = Math.abs(d);
      const coming = i === goal;
      // فصلی که می‌رود، یکجا محو می‌شود و بالا می‌رود.
      const out = coming ? 1 : smooth(clamp((.2 - reach) / .18, 0, 1));
      parts[i].forEach((part, k) => dress(part, out, coming ? '' : out ? `translate3d(0, ${(-d * (130 + k * 50)).toFixed(2)}px, 0)` : undefined));
      // فصلی که می‌آید: از همان لحظه‌ای که سکه شروع به چرخیدن می‌کند، کلمه‌ها یکی‌یکی ظاهر می‌شوند.
      const shown = coming ? 1 - reach : 1;
      const list = words[i], n = list.length;
      list.forEach((w, j) => {
        const start = .16 + .66 * j / Math.max(n - 1, 1);
        const v = smooth(clamp((shown - start) / .16, 0, 1));
        // پیوندی که خودش یک بخش فصل است، محو شدن فصل را هم با خود دارد.
        const part = w.parentElement === chapter;
        dress(w, part ? out * v : v, coming || !part ? (v === 1 ? '' : `translate3d(0, ${((1 - v) * .35).toFixed(3)}em, 0)`) : undefined);
      });
      if (i === 0) {
        const part = clamp(d * 1.7, 0, .7);
        dress(title[0], undefined, `translate3d(${part * 60}%, 0, 0)`);
        dress(title[1], undefined, `translate3d(${-part * 60}%, 0, 0)`);
      }
      chapter.classList.toggle('is-here', reach < .2);
    });
  }

  // ---- پخش صحنه با زمان ثابت
  let goal = 0, from = 0, began = 0, length = 0, frame = 0;
  const playing = () => current !== goal;
  function play(i) {
    i = clamp(i, 0, last);
    if (i === goal) return;
    goal = i; from = current; began = clock();
    length = SCENE * Math.max(1, Math.abs(goal - from)) ** .6;
    if (!frame) frame = requestAnimationFrame(step);
  }
  function step() {
    const t = clamp((clock() - began) / length, 0, 1);
    current = t === 1 ? goal : from + (goal - from) * t;
    paint();
    frame = playing() ? requestAnimationFrame(step) : 0;
  }

  // ---- اسکرول: قاب چسبان است، پس جابه‌جایی فوری اسکرول روی صفحه دیده نمی‌شود.
  const box = () => track.getBoundingClientRect();
  const inside = b => b.top <= 1 && b.bottom >= innerHeight - 1;
  const spot = i => scrollY + box().top + (box().height - innerHeight) * i / last;
  const pin = i => scrollTo({ top: spot(i), behavior: 'instant' });
  const nearest = () => { const b = box(); return Math.round(clamp(-b.top / Math.max(b.height - innerHeight, 1), 0, 1) * last); };
  const busy = () => document.querySelector('dialog[open], [data-menu-toggle][aria-expanded=true]');
  let gestureAt = -1e9; // آخرین چرخ یا لمس

  // برمی‌گرداند: آیا این حرکت را فیلم گرفت؟
  function nudge(dir) {
    if (!active() || busy() || !inside(box())) return false;
    if (playing()) return true;
    const next = goal + dir;
    if (next < 0 || next > last) return false;
    play(next); pin(next);
    return true;
  }

  if (!free) {
  let wheelAt = -1e9, wheelSize = 0, spent = false;
  addEventListener('wheel', event => {
    if (event.ctrlKey || !active() || busy() || Math.abs(event.deltaY) <= Math.abs(event.deltaX)) return;
    const now = clock(), size = Math.abs(event.deltaY), dir = Math.sign(event.deltaY);
    // دنباله‌ی لغزش تاچ‌پد حرکت تازه نیست؛ مکث، شتاب دوباره یا تیکِ موس حرکت تازه است.
    const fresh = now - wheelAt > 130 || size > wheelSize * 1.35 + 4 || (size >= 80 && size === wheelSize);
    wheelAt = gestureAt = now; wheelSize = size;
    if (!inside(box())) { spent = false; return; }
    if (playing()) { spent = true; event.preventDefault(); return; }
    if (spent && !fresh) { event.preventDefault(); return; }
    spent = false;
    if (nudge(dir)) { spent = true; event.preventDefault(); }
  }, { passive: false });

  let touchY = 0, touchX = 0, taken = false, native = false;
  addEventListener('touchstart', event => {
    touchY = event.touches[0].clientY; touchX = event.touches[0].clientX;
    taken = false; native = event.touches.length > 1;
  }, { passive: true });
  addEventListener('touchmove', event => {
    if (native || !active() || busy() || event.touches.length > 1) return;
    gestureAt = clock();
    const dy = touchY - event.touches[0].clientY, dx = touchX - event.touches[0].clientX;
    if (!inside(box())) return;
    if (!taken && !playing()) {
      const next = goal + Math.sign(dy);
      if (Math.abs(dx) > Math.abs(dy) || (dy && (next < 0 || next > last))) { native = true; return; }
    }
    if (event.cancelable) event.preventDefault();
    if (!taken && Math.abs(dy) > 24 && nudge(Math.sign(dy))) taken = true;
  }, { passive: false });

  addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest?.('input, textarea, select')) return;
    const space = event.key === ' ' && !event.target.closest?.('a, button');
    const dir = event.key === 'ArrowDown' || event.key === 'PageDown' || (space && !event.shiftKey) ? 1
      : event.key === 'ArrowUp' || event.key === 'PageUp' || (space && event.shiftKey) ? -1 : 0;
    if (dir && nudge(dir)) event.preventDefault();
  });
  }

  // هر اسکرولی که از راه‌های بالا نیامده: لغزش لمسی، نوار اسکرول، کلید Home، برگشت از پایین صفحه.
  let wasInside = true;
  function scrolled() {
    const b = box(), now = inside(b);
    root.classList.toggle('past-film', b.bottom < 90);
    if (!active()) return;
    if (free) { play(b.bottom < innerHeight - 1 ? last : nearest()); return; }
    if (now) {
      const byHand = clock() - gestureAt < 900;
      if (!wasInside && b.top < -1) { if (byHand) { spent = true; play(last); pin(last); } else play(nearest()); }
      else if (nearest() !== goal) { if (byHand) pin(goal); else play(nearest()); }
    } else if (b.bottom < innerHeight - 1) play(last);
    wasInside = now;
  }
  addEventListener('scroll', scrolled, { passive: true });
  addEventListener('resize', () => { if (active() && !free && inside(box())) pin(goal); });

  document.querySelector('[data-film-next]').addEventListener('click', event => {
    if (!active()) return;
    event.preventDefault(); play(1); pin(1);
  });
  // با Tab هم فصلِ همان پیوند دیده شود.
  chapters.forEach((chapter, i) => chapter.addEventListener('focusin', event => {
    if (active() && event.target.matches(':focus-visible') && goal !== i) { play(i); pin(i); }
  }));

  // بدون فیلم، همه‌ی فصل‌ها باید ساده و خوانا زیر هم دیده شوند.
  function setFilm(on) {
    cancelAnimationFrame(frame); frame = 0;
    root.classList.toggle('film', on);
    if (on) { current = goal = nearest(); paint(); }
    else chapters.forEach(c => c.querySelectorAll('*').forEach(e => { written.delete(e); e.style.opacity = e.style.transform = ''; }));
    scrolled();
  }
  matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', event => setFilm(!event.matches && root.classList.contains('scene-on')));
  addEventListener('coin-scene-off', () => setFilm(false));
  addEventListener('coin-scene-on', () => { if (!active()) setFilm(true); });
  if (active()) setFilm(true); else scrolled();
})();
