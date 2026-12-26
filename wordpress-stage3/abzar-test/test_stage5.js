// رفتار صفحه‌ی کالا در مرورگر، با لمس واقعی (CDP). اجرا: node test_stage5.js نشانی coin=شناسه,note=…,ask=…,sold=…,none=…,many=…
const { chromium } = require('playwright');
const [, , site, list, shots] = process.argv;
const id = Object.fromEntries(list.split(',').map(x => x.split('=')));
let bad = 0, n = 0;
const ok = (name, pass, more = '') => { n++; if (!pass) bad++; console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${pass ? '' : ' ' + JSON.stringify(more)}`); };
const phone = { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 };
(async () => {
  const browser = await chromium.launch();
  const errors = [];
  const open = async (key, options = phone) => {
    const context = await browser.newContext({ locale: 'fa-IR', ...options });
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    const page = await context.newPage();
    page.on('pageerror', e => errors.push(`${key}: ${e.message}`));
    page.on('console', m => m.type() === 'error' && errors.push(`${key}: ${m.text()}`));
    await page.goto(`${site}/?p=${id[key]}`);
    await page.waitForLoadState('load');
    page.cdp = await context.newCDPSession(page);
    page.touch = (type, points) => page.cdp.send('Input.dispatchTouchEvent', { type, touchPoints: points.map(([x, y], i) => ({ x, y, id: i })) });
    page.drag = async (from, to, steps = 8) => {
      await page.touch('touchStart', from);
      for (let i = 1; i <= steps; i++) { await page.touch('touchMove', from.map((p, k) => [p[0] + (to[k][0] - p[0]) * i / steps, p[1] + (to[k][1] - p[1]) * i / steps])); await page.waitForTimeout(16); }
      await page.touch('touchEnd', []);
    };
    page.snap = name => shots && page.screenshot({ path: `${shots}/${name}.png` });
    return page;
  };
  const attr = (page, sel, name) => page.locator(sel).first().getAttribute(name);

  { // گالری با انگشت
    const page = await open('coin');
    ok('یک H1', await page.locator('h1').count() === 1);
    ok('عکس اول زودهنگام و بقیه تنبل', await attr(page, '[data-slide] img', 'fetchpriority') === 'high' && await page.locator('[data-slide] img[loading=lazy]').count() === await page.locator('[data-slide]').count() - 1);
    const strip = await page.locator('[data-strip]').boundingBox(), y = strip.y + strip.height / 2;
    await page.drag([[100, y]], [[320, y]]);
    await page.waitForTimeout(700);
    ok('کشیدن انگشت به راست، عکس بعدی در صفحه‌ی راست‌چین', await page.locator('[data-side]').nth(1).getAttribute('aria-pressed') === 'true' && await page.locator('[data-caption]').textContent() === 'پشت');
    await page.locator('[data-side]').first().click(); await page.waitForTimeout(700);
    ok('دکمه‌ی کوچک عکس را برمی‌گرداند', await page.locator('[data-caption]').textContent() === 'رو');
    await page.locator('[data-flip]').click(); await page.waitForTimeout(700);
    ok('دکمه‌ی روی دیگر', await page.locator('[data-caption]').textContent() === 'پشت');
    await page.locator('[data-flip]').click(); await page.waitForTimeout(700);
    // ذره‌بین
    await page.locator('[data-loupe-toggle]').click(); await page.waitForTimeout(500);
    ok('ذره‌بین روشن', await page.locator('.loupe-lens.is-on').count() === 1);
    const lens = () => page.locator('[data-lens]').evaluate(e => [e.style.transform, e.style.backgroundImage, getComputedStyle(e).filter]);
    const a = await lens();
    await page.drag([[150, y]], [[230, y + 40]]); await page.waitForTimeout(100);
    const b = await lens();
    ok('ذره‌بین دنبال انگشت می‌رود و عکس عوض نمی‌شود', a[0] !== b[0] && await page.locator('[data-caption]').textContent() === 'رو', [a, b]);
    ok('ذره‌بین خود فایل را بدون فیلتر نشان می‌دهد', b[1].includes(await attr(page, '[data-slide]', 'data-full')) && b[2] === 'none', b);
    await page.snap('loupe');
    await page.locator('[data-loupe-toggle]').click();
    // نمای بزرگ
    await page.locator('[data-slide]').first().click(); await page.waitForTimeout(400);
    ok('نمای بزرگ باز شد و تمام صفحه است', await page.locator('#photo-viewer').evaluate(e => e.open && e.offsetWidth === innerWidth && e.offsetHeight === innerHeight));
    ok('فایل نمای بزرگ همان فایل اصلی', await attr(page, '.viewer-stage img', 'src') === await attr(page, '[data-slide]', 'data-full'));
    ok('بدون فیلتر روی عکس', await page.locator('.viewer-stage img').evaluate(e => { const s = getComputedStyle(e); return s.filter === 'none' && s.mixBlendMode === 'normal' && s.opacity === '1'; }));
    const scale = () => page.locator('.viewer-stage img').evaluate(e => new DOMMatrix(getComputedStyle(e).transform).a);
    const one = await scale();
    await page.snap('viewer');
    await page.drag([[170, 420], [220, 420]], [[90, 420], [300, 420]]); await page.waitForTimeout(80);
    const two = await scale();
    ok('بزرگ‌نمایی با دو انگشت', two / one > 2, [one, two]);
    ok('خود صفحه بزرگ نشد', await page.evaluate(() => visualViewport.scale) === 1);
    await page.snap('pinch');
    const shift = () => page.locator('.viewer-stage img').evaluate(e => { const m = new DOMMatrix(getComputedStyle(e).transform); return [m.e, m.f]; });
    const s1 = await shift(); await page.drag([[200, 420]], [[260, 470]]); const s2 = await shift();
    ok('جابه‌جایی عکس بزرگ با انگشت', Math.abs(s2[0] - s1[0]) > 30 && Math.abs(s2[1] - s1[1]) > 20, [s1, s2]);
    await page.touch('touchStart', [[200, 420]]); await page.touch('touchEnd', []); await page.waitForTimeout(60); await page.touch('touchStart', [[200, 420]]); await page.touch('touchEnd', []); await page.waitForTimeout(400);
    ok('دو ضربه به اندازه‌ی کامل برمی‌گرداند', Math.abs(await scale() - one) < .001, await scale());
    await page.drag([[90, 420]], [[300, 420]]); await page.waitForTimeout(400);
    ok('کشیدن در نمای بزرگ، عکس بعدی', await page.locator('[data-viewer-label]').textContent() === 'پشت' && (await page.locator('[data-viewer-count]').textContent()).startsWith('۲'));
    await page.locator('[data-viewer-in]').click(); await page.waitForTimeout(350);
    ok('دکمه‌ی بزرگ‌نمایی', await scale() / one > 1.5);
    await page.locator('[data-viewer-close]').click(); await page.waitForTimeout(200);
    ok('با بستن، گالری روی همان عکس می‌ماند', !(await page.locator('#photo-viewer').evaluate(e => e.open)) && await page.locator('[data-caption]').textContent() === 'پشت');
    ok('اندازه‌ی لمس دکمه‌ها دست‌کم ۴۴', await page.evaluate(() => [...document.querySelectorAll('.cn-product button, .item-actions *:is(a,button), .cn-buybar .button')].filter(e => e.offsetParent && !e.closest('.product-grid')).every(e => e.offsetHeight >= 44)));
    ok('صفحه از پهلو بیرون نمی‌زند', await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    // کپی کد، ذخیره، پیوند
    await page.locator('[data-copy-code]').click();
    ok('کد کالا کپی شد', await page.evaluate(() => navigator.clipboard.readText()) === (await page.locator('[data-order-code]').textContent()));
    await page.locator('.item-actions [data-save]').click();
    ok('ذخیره در علاقه‌مندی‌ها', await attr(page, '.item-actions [data-save]', 'aria-pressed') === 'true' && await page.locator('.when-on').isVisible());
    await page.evaluate(() => { navigator.share = async data => { window.shared = data; }; });
    await page.locator('[data-share]').click();
    ok('اشتراک‌گذاری نشانی همین کالا', (await page.evaluate(() => window.shared?.url)) === await attr(page, 'link[rel=canonical]', 'href'));
    // نوار خرید
    const bar = () => page.locator('[data-buybar]').evaluate(e => ({ on: e.classList.contains('is-on'), inert: e.inert, box: e.getBoundingClientRect().toJSON(), dock: document.querySelector('.cn-dock')?.getBoundingClientRect().top }));
    ok('نوار خرید تا دکمه دیده می‌شود پنهان است', !(await bar()).on && (await bar()).inert);
    await page.locator('.cn-similar').scrollIntoViewIfNeeded(); await page.waitForTimeout(600);
    let now = await bar();
    ok('بعد از رد شدن از دکمه می‌آید و روی منوی پایین نمی‌افتد', now.on && !now.inert && Math.abs(now.box.bottom - now.dock) < 1, now);
    ok('قیمت نوار همان قیمت صفحه', await page.locator('.cn-buybar strong').textContent() === await page.locator('[data-detail-price]').textContent());
    await page.snap('bar');
    await page.locator('.cn-buybar [data-buy]').click(); await page.waitForTimeout(900);
    ok('خرید از نوار: سبد یک کالا دارد', (await page.locator('#bagCount').textContent()) === '۱' && (await page.locator('.cn-buybar [data-buy]').textContent()) === 'در سبد خرید');
    ok('پیام سبد روی نوار نمی‌افتد', await page.evaluate(() => document.querySelector('#bagMessage').getBoundingClientRect().bottom <= document.querySelector('.cn-buybar').getBoundingClientRect().top));
    await page.snap('bag');
    await page.evaluate(() => { const i = document.createElement('input'); i.id = 'probe'; document.querySelector('.cn-similar').prepend(i); i.focus({ preventScroll: true }); }); await page.waitForTimeout(100);
    ok('هنگام نوشتن (صفحه‌کلید باز) نوار و منو کنار می‌روند', await page.evaluate(() => getComputedStyle(document.querySelector('.cn-buybar')).visibility === 'hidden' && getComputedStyle(document.querySelector('.cn-dock')).display === 'none'));
    await page.evaluate(() => { document.activeElement.blur(); scrollTo({ top: 0, behavior: 'instant' }); }); await page.waitForTimeout(600);
    ok('با برگشت به بالا نوار می‌رود', !(await bar()).on);
    ok('ته صفحه زیر نوارها پنهان نمی‌ماند', await page.evaluate(async () => { scrollTo({ top: 1e6, behavior: 'instant' }); await new Promise(r => setTimeout(r, 500)); return document.querySelector('.site-footer').getBoundingClientRect().bottom <= document.querySelector('.cn-buybar').getBoundingClientRect().top + 1; }));
    await page.context().close();
  }
  { // استعلامی
    const page = await open('ask');
    ok('استعلامی: دکمه‌ی خرید نیست، پیوند واتس‌اپ هست', await page.locator('.cn-product .detail-info [data-buy]').count() === 0 && (await attr(page, '.item-buy a', 'href')).startsWith('https://wa.me/'));
    await page.locator('.cn-similar').scrollIntoViewIfNeeded(); await page.waitForTimeout(500);
    ok('نوار استعلام', await page.locator('.cn-buybar.is-on').count() === 1 && (await page.locator('.cn-buybar .button').textContent()).trim() === 'استعلام');
    await page.snap('ask-bar');
    await page.context().close();
  }
  { // فروخته‌شده
    const page = await open('sold');
    ok('فروخته‌شده: نشان، بدون قیمت و بدون خرید', await page.locator('.sold-mark').count() === 1 && await page.locator('[data-detail-price]').count() === 0 && await page.locator('.item-buy [data-buy], .cn-buybar [data-buy]').count() === 0);
    ok('مشابه‌های موجود هست', await page.locator('.cn-similar .product-card').count() > 0);
    await page.locator('.cn-similar').scrollIntoViewIfNeeded(); await page.waitForTimeout(600);
    await page.snap('sold-bar');
    await page.locator('.cn-buybar a').click(); await page.waitForTimeout(900);
    ok('نوار فروخته‌شده به فرم می‌برد', await page.evaluate(() => document.activeElement?.name === 'phone' && document.activeElement.getBoundingClientRect().top > 0 && document.activeElement.getBoundingClientRect().bottom < innerHeight));
    await page.waitForTimeout(1600);
    await page.fill('[name=phone]', '123'); await page.locator('[data-wanted-phone] button').click(); await page.locator('.wanted-status:not(:empty)').waitFor({ timeout: 8000 }).catch(() => {});
    ok('شماره‌ی غلط پیام دارد', (await page.locator('.wanted-status').textContent()).includes('درست نیست'));
    await page.fill('[name=phone]', '۰۹۱۲۰۰۰۰۰۰۰'); await page.locator('[data-wanted-phone] button').click(); await page.locator('.wanted-status.is-ok').waitFor({ timeout: 8000 }).catch(() => {});
    ok('درخواست با رقم فارسی ثبت شد', await page.locator('.wanted-status.is-ok').count() === 1, await page.locator('.wanted-status').textContent());
    await page.snap('wanted');
    await page.context().close();
  }
  { // بدون عکس
    const page = await open('none');
    ok('بدون عکس: تصویر جایگزین و بدون دکمه‌ی بزرگ‌نمایی', await page.locator('.no-photo svg').count() === 1 && await page.locator('[data-zoom], #photo-viewer').count() === 0);
    await page.context().close();
  }
  { // کالای کامل، دسکتاپ
    const page = await open('many', { viewport: { width: 1280, height: 860 } });
    ok('عکس جزئیات و ایراد با نام خودشان', (await page.locator('[data-side]').allTextContents()).map(s => s.trim()).join() === 'رو,پشت,جزئیات,ایراد لبه');
    await page.locator('[data-show-photo]').click(); await page.waitForTimeout(700);
    ok('پیوند ایراد همان عکس را می‌آورد', await page.locator('[data-caption]').textContent() === 'ایراد لبه');
    ok('ادامه‌ی متن بسته است و باز می‌شود', !(await page.locator('.read-more p').first().isVisible()) && (await page.locator('.read-more summary').first().click(), await page.locator('.read-more p').first().isVisible()));
    ok('نوار گوشی در کامپیوتر نیست', !(await page.locator('.cn-buybar').isVisible()));
    await page.locator('[data-side]').first().click(); await page.waitForTimeout(700);
    await page.locator('[data-loupe-toggle]').click();
    const box = await page.locator('[data-strip]').boundingBox();
    await page.mouse.move(box.x + box.width * .55, box.y + box.height * .4); await page.mouse.move(box.x + box.width * .56, box.y + box.height * .42); await page.waitForTimeout(300);
    ok('ذره‌بین با موس', await page.locator('.loupe-lens.is-on').count() === 1);
    await page.snap('desktop-loupe');
    await page.locator('[data-loupe-toggle]').click();
    await page.locator('[data-zoom]').click(); await page.waitForTimeout(300);
    const w = () => page.locator('.viewer-stage img').evaluate(e => new DOMMatrix(getComputedStyle(e).transform).a);
    const before = await w(); await page.mouse.move(640, 430); await page.mouse.wheel(0, -300); await page.waitForTimeout(100);
    ok('بزرگ‌نمایی با چرخ موس', await w() > before);
    await page.snap('desktop-viewer');
    await page.keyboard.press('ArrowLeft'); await page.waitForTimeout(300);
    ok('کلیدهای جهت', await page.locator('[data-viewer-label]').textContent() === 'پشت');
    await page.keyboard.press('Escape'); await page.waitForTimeout(200);
    ok('Escape می‌بندد', !(await page.locator('#photo-viewer').evaluate(e => e.open)));
    await page.context().close();
  }
  for (const [w, h] of [[320, 568], [360, 740], [430, 932], [768, 1024], [1024, 768], [1920, 1080]]) for (const key of ['many', 'sold']) {
    const page = await open(key, { viewport: { width: w, height: h } });
    ok(`${w}×${h} ${key} بدون بیرون‌زدگی`, await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth && [...document.querySelectorAll('.cn-product .button, .cn-product h1, .cn-buybar p strong')].filter(e => e.offsetParent).every(e => e.scrollWidth <= e.clientWidth + 1)));
    await page.context().close();
  }
  { // بدون جاوااسکریپت
    const page = await open('sold', { javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
    ok('بدون جاوااسکریپت فرم و همه‌ی متن‌ها هست', await page.locator('form.wanted').count() === 1 && await page.locator('.detail-story').count() === 1);
    await page.context().close();
  }
  ok('هیچ خطایی در کنسول', errors.length === 0, errors);
  console.log(`\n${n - bad} از ${n} درست`);
  await browser.close();
  process.exit(bad ? 1 : 0);
})();
