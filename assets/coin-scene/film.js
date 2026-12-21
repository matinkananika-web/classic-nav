// فیلم صفحه‌ی اول: اسکرول، سکه را جابه‌جا می‌کند و فصل‌های داستان را یکی‌یکی می‌آورد.
(() => {
  const root = document.documentElement;
  const track = document.querySelector('[data-film]');
  const chapters = [...document.querySelectorAll('[data-chapter]')];
  const spin = document.querySelector('[data-coin-spin]');
  const price = document.querySelector('[data-price-of]');
  const product = price && (window.CLASSIC_NAV_PRODUCTS || []).find(p => p.id === price.dataset.priceOf);
  if (product?.price) price.textContent = `${new Intl.NumberFormat('fa-IR').format(product.price)} تومان`;

  // جای سکه در هر فصل: x و y نسبت به قاب، r نسبت به واحد قاب، turn دورهای چرخش.
  const wide = [
    { x: .5, y: .47, r: .33, turn: 0 },
    { x: .27, y: .53, r: .36, turn: 1 },
    { x: .87, y: .56, r: .62, turn: 2 },
    { x: .17, y: .74, r: .52, turn: 3 },
    { x: .5, y: 1.04, r: .56, turn: 4 }
  ];
  const tall = [
    { x: .5, y: .43, r: .39, turn: 0 },
    { x: .5, y: .33, r: .36, turn: 1 },
    { x: .82, y: .27, r: .62, turn: 2 },
    { x: .16, y: .29, r: .54, turn: 3 },
    { x: .5, y: .96, r: .62, turn: 4 }
  ];
  const last = chapters.length - 1;
  const clamp = (v, a, b) => Math.min(Math.max(v, a), b);
  const smooth = v => v * v * v * (v * (v * 6 - 15) + 10);
  let current = 0, frame = 0, previous = 0;
  const active = () => root.classList.contains('film');
  const target = () => {
    const box = track.getBoundingClientRect();
    return clamp(-box.top / Math.max(box.height - innerHeight, 1), 0, 1) * last;
  };
  const HOLD = .24;

  window.coinPose = (w, h) => {
    if (!active()) return null;
    const list = w > h * 1.05 ? wide : tall;
    const unit = w > h * 1.05 ? Math.min(h, w * .6) : Math.min(w, h * .56);
    const i = Math.min(Math.floor(current), last - 1);
    const t = smooth(clamp((current - i - HOLD) / (1 - HOLD * 2), 0, 1));
    const a = list[i], b = list[i + 1], mix = k => a[k] + (b[k] - a[k]) * t;
    const pose = { x: mix('x'), y: mix('y'), r: mix('r') * unit, turn: mix('turn') };
    spin.style.transform = `translate(${pose.x * w - pose.r}px, ${pose.y * h - pose.r}px)`;
    spin.style.width = spin.style.height = `${pose.r * 2}px`;
    return pose;
  };

  function paint() {
    chapters.forEach((chapter, i) => {
      const d = current - i;
      const reach = Math.abs(d);
      const seen = smooth(clamp((.5 - reach) / .2, 0, 1));
      // متن از پایین می‌آید و به بالا می‌رود؛ تیتر جلوتر از توضیح.
      [...chapter.children].filter(part => part.tagName !== 'IMG').forEach((part, k) => {
        part.style.opacity = i === 0 && d <= 0 ? 1 : smooth(clamp((.5 - reach - k * .025) / .2, 0, 1));
        part.style.transform = `translate3d(0, ${(-d * (56 + k * 34)).toFixed(2)}px, 0)`;
      });
      if (i === 0) {
        const [first, second] = chapter.querySelectorAll('h1 span');
        const part = clamp(d, 0, .6);
        first.style.transform = `translate3d(${part * 60}%, 0, 0)`;
        second.style.transform = `translate3d(${-part * 60}%, 0, 0)`;
      }
      chapter.classList.toggle('is-here', seen > .5);
    });
  }
  function step(now) {
    const dt = clamp((now - previous) / 1000, 0, .05); previous = now;
    const to = target();
    current += (to - current) * (1 - Math.exp(-dt * 9));
    if (Math.abs(to - current) < .0004) current = to;
    paint();
    frame = current === to ? 0 : requestAnimationFrame(step);
  }
  function wake() {
    root.classList.toggle('past-film', track.getBoundingClientRect().bottom < 90);
    if (!frame && active()) { previous = performance.now(); frame = requestAnimationFrame(step); }
  }
  const goTo = (i, behavior = 'smooth') => {
    const box = track.getBoundingClientRect();
    scrollTo({ top: scrollY + box.top + (box.height - innerHeight) * i / last, behavior });
  };

  document.querySelector('[data-film-next]').addEventListener('click', event => {
    if (!active()) return;
    event.preventDefault(); goTo(1);
  });
  // با Tab هم فصلِ همان پیوند دیده شود.
  chapters.forEach((chapter, i) => chapter.addEventListener('focusin', event => {
    if (active() && event.target.matches(':focus-visible') && Math.abs(target() - i) > .3) goTo(i, 'instant');
  }));
  addEventListener('scroll', wake, { passive: true });
  addEventListener('resize', wake);
  // بدون فیلم، همه‌ی فصل‌ها باید ساده و خوانا زیر هم دیده شوند.
  function setFilm(on) {
    cancelAnimationFrame(frame); frame = 0;
    root.classList.toggle('film', on);
    if (!on) chapters.forEach(c => c.querySelectorAll('*').forEach(e => { e.style.opacity = e.style.transform = ''; }));
    wake();
  }
  matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', event => setFilm(!event.matches && root.classList.contains('scene-on')));
  addEventListener('coin-scene-off', () => setFilm(false));
  if (active()) { current = target(); paint(); }
  wake();
})();
