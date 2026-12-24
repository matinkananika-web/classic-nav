// سنجش صفحه‌ی فعلی، طرح A، طرح B و موزه از روی نسخه‌ی ایستا (پوشه‌ی sanjesh). چیزی منتشر یا فرستاده نمی‌شود.
// node measure.js OUT [lighthouse|motion|all]   ماژول‌ها: playwright-core و lighthouse (NODE_PATH یا پوشه‌ی measure)
const http = require('http'), fs = require('fs'), path = require('path'), zlib = require('zlib'), { pathToFileURL } = require('url');
const OUT = path.resolve(process.argv[2] || 'result'), what = process.argv[3] || 'all', RUNS = +process.env.RUNS || 3;
const ROOT = path.join(__dirname, 'sanjesh'), PORT = 8151, MODS = process.env.MODS || '';
const need = name => require(MODS ? path.join(MODS, name) : name);
const TYPES = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.json': 'application/json', '.svg': 'image/svg+xml', '.webp': 'image/webp', '.woff2': 'font/woff2' };
const PAGES = { now: 'now-home.html', a: 'a-home.html', b: 'b-home.html', museum: 'b-museum.html' };
const packed = new Map();
const server = http.createServer((q, r) => {
  const file = path.join(ROOT, decodeURIComponent(q.url.split('?')[0])), type = TYPES[path.extname(file)];
  if (!file.startsWith(ROOT) || !type || !fs.existsSync(file)) { r.writeHead(404).end(); return; }
  const text = /text|json|svg/.test(type);
  if (!packed.has(file)) packed.set(file, text ? zlib.brotliCompressSync(fs.readFileSync(file)) : fs.readFileSync(file));
  r.writeHead(200, { 'Content-Type': type, 'Cache-Control': 'max-age=31536000', ...(text ? { 'Content-Encoding': 'br' } : {}) }).end(packed.get(file));
});
const middle = list => [...list].sort((x, y) => x - y)[Math.floor(list.length / 2)];
const GPU = process.env.SOFT ? ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist', '--no-sandbox'] : [];
const chrome = process.env.CHROME ? { executablePath: process.env.CHROME } : { channel: 'chrome' };

async function lighthouse(result) {
  const { chromium } = need('playwright-core'), entry = path.join(MODS || path.join(__dirname, 'node_modules'), 'lighthouse/core/index.js');
  const { default: run, desktopConfig } = await import(pathToFileURL(entry));
  const b = await chromium.launch({ ...chrome, args: [...GPU, '--remote-debugging-port=9333'] });
  for (const [form, config] of [['phone', undefined], ['desktop', desktopConfig]]) for (const [name, file] of Object.entries(PAGES)) {
    const got = [];
    for (let i = 0; i < RUNS; i++) {
      const { lhr } = await run(`http://127.0.0.1:${PORT}/${file}`, { port: 9333, onlyCategories: ['performance', 'accessibility'], logLevel: 'error' }, config);
      const v = id => lhr.audits[id].numericValue;
      got.push({ score: Math.round(lhr.categories.performance.score * 100), access: Math.round(lhr.categories.accessibility.score * 100), fcp: v('first-contentful-paint'), lcp: v('largest-contentful-paint'), tbt: v('total-blocking-time'), cls: v('cumulative-layout-shift'), bytes: v('total-byte-weight') });
    }
    const m = Object.fromEntries(Object.keys(got[0]).map(k => [k, +middle(got.map(x => x[k])).toFixed(3)]));
    (result.lighthouse[form] ??= {})[name] = { ...m, scores: got.map(x => x.score) }; console.log(form, name, JSON.stringify(m));
  }
  await b.close();
}

async function motion(result) {
  const { chromium } = need('playwright-core'), b = await chromium.launch({ ...chrome, args: GPU });
  for (const [form, view, slow] of [['phone', { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true }, 4], ['desktop', { viewport: { width: 1536, height: 864 }, deviceScaleFactor: 1.25 }, 1]]) for (const [name, file] of Object.entries(PAGES)) {
    const c = await b.newContext(view), p = await c.newPage(), cdp = await c.newCDPSession(p), bytes = { all: 0 }, asked = [];
    await cdp.send('Network.enable'); cdp.on('Network.loadingFinished', e => { bytes.all += e.encodedDataLength; }); p.on('request', r => asked.push(r.url()));
    await p.addInitScript(() => { window.__long = []; new PerformanceObserver(l => window.__long.push(...l.getEntries().map(e => e.duration))).observe({ type: 'longtask', buffered: true }); window.__event = []; new PerformanceObserver(l => window.__event.push(...l.getEntries().map(e => e.duration))).observe({ type: 'event', durationThreshold: 16, buffered: true }); });
    await cdp.send('Emulation.setCPUThrottlingRate', { rate: slow });
    await p.goto(`http://127.0.0.1:${PORT}/${file}`, { waitUntil: 'load' }); await p.waitForTimeout(3500);
    const first = bytes.all, long = await p.evaluate(() => window.__long.reduce((a, x) => a + Math.max(0, x - 50), 0));
    const frames = async act => { await p.evaluate(() => { window.__f = []; let last = performance.now(); const step = t => { window.__f.push(t - last); last = t; window.__r = requestAnimationFrame(step); }; window.__r = requestAnimationFrame(step); window.__long.length = 0; }); await act(); const [f, l] = await p.evaluate(() => { cancelAnimationFrame(window.__r); return [window.__f.slice(2), window.__long.slice()]; }); const s = [...f].sort((x, y) => x - y); return { fps: Math.round(1000 * f.length / f.reduce((a, x) => a + x, 0)), p95: Math.round(s[Math.floor(s.length * .95)]), late: +(100 * f.filter(x => x > 34).length / f.length).toFixed(1), long: Math.round(l.reduce((a, x) => a + x, 0)) }; };
    const w = view.viewport.width, h = view.viewport.height, kind = form === 'phone' ? 'touch' : 'mouse', row = { firstKB: Math.round(first / 1024), blocked: Math.round(long) };
    row.gl = await p.evaluate(() => { const g = document.createElement('canvas').getContext('webgl'), e = g?.getExtension('WEBGL_debug_renderer_info'); return e ? g.getParameter(e.UNMASKED_RENDERER_WEBGL) : String(!!g); });
    // گوشی: پنج بار کشیدن انگشت، مثل خواندن معمولی صفحه؛ کامپیوتر: چرخ موس
    const swipe = async () => { for (let n = 0; n < 5; n++) { const at = y => ({ touchPoints: [{ x: w * .5, y }] }); await cdp.send('Input.dispatchTouchEvent', { type: 'touchStart', ...at(h * .8) }); for (let i = 1; i <= 20; i++) { await cdp.send('Input.dispatchTouchEvent', { type: 'touchMove', ...at(h * .8 - i * 24) }); await p.waitForTimeout(10); } await cdp.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] }); await p.waitForTimeout(450); } };
    const wheel = async () => { for (let i = 0; i < 26; i++) { await p.mouse.move(w * .5, h * .6); await p.mouse.wheel(0, 100); await p.waitForTimeout(90); } await p.waitForTimeout(400); };
    row.scroll = await frames(kind === 'touch' ? swipe : wheel);
    row.scrolled = Math.round(await p.evaluate(() => scrollY));
    if (name === 'a' || name === 'b') {
      await p.evaluate(() => scrollTo({ top: 0, behavior: 'instant' })); await p.waitForTimeout(500);
      const box = await p.locator('.coin-spin').boundingBox(), x = box.x + box.width * .75, y = box.y + box.height / 2;
      row.drag = await frames(async () => {
        const send = (type, px) => kind === 'touch' ? cdp.send('Input.dispatchTouchEvent', { type: { d: 'touchStart', m: 'touchMove', u: 'touchEnd' }[type], touchPoints: type === 'u' ? [] : [{ x: px, y }] }) : cdp.send('Input.dispatchMouseEvent', { type: { d: 'mousePressed', m: 'mouseMoved', u: 'mouseReleased' }[type], x: px, y, button: 'left', buttons: 1, clickCount: 1 });
        await send('d', x); for (let i = 1; i <= 24; i++) { await send('m', x - i * box.width / 48); await p.waitForTimeout(14); } await send('u', x - box.width / 2); await p.waitForTimeout(1800);
      });
      row.side = await p.locator('[data-coin-side]').innerText();
      row.museumFiles = asked.filter(u => /coin-scene\/(film|scene)\.js|relief|face-/.test(u)).length;
    }
    row.event = await p.evaluate(() => Math.round(Math.max(0, ...window.__event)));
    (result.motion[form] ??= {})[name] = row; console.log(form, name, JSON.stringify(row)); await c.close();
  }
  await b.close();
}

(async () => {
  await new Promise(done => server.listen(PORT, '127.0.0.1', done)); fs.mkdirSync(OUT, { recursive: true });
  const file = path.join(OUT, 'result.json'), result = { lighthouse: {}, motion: {} };
  if (what !== 'motion') await lighthouse(result);
  if (what !== 'lighthouse') await motion(result);
  result.at = new Date().toISOString(); fs.writeFileSync(file, JSON.stringify(result, null, 1)); server.close(); console.log('done', file);
})().catch(e => { console.error(e); process.exit(1); });
