// کمک‌کارهای مرورگر برای آزمون مسیر خرید: درگاه زیبال ساختگی و پر کردن فرم.
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://127.0.0.1:8135';
const phone = { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true };
const desk = { viewport: { width: 1440, height: 900 } };
async function context(browser, options = {}) {
  const c = await browser.newContext({ locale: 'fa-IR', timezoneId: 'Asia/Tehran', ...options });
  // نشانی رسمی درگاه به صفحه‌ی ساختگی روی همین دستگاه می‌رود؛ هیچ درخواستی به زیبال نمی‌رسد.
  await c.route('https://gateway.zibal.ir/**', r => r.fulfill({ status: 302, headers: { location: `${BASE}/?zbm=${r.request().url().split('/').pop()}` } }));
  await c.route(u => !u.href.startsWith(BASE) && !u.href.startsWith('data:') && !u.href.startsWith('blob:') && !u.href.includes('gateway.zibal.ir'), r => r.abort());
  return c;
}
const ajax = (page, op, id, qty = 1) => page.evaluate(([op, id, qty]) => fetch(CLASSIC_NAV.ajax, { method: 'POST', body: new URLSearchParams({ op, id, qty }) }).then(r => r.json()), [op, id, qty]);
async function fill(page, more = {}) {
  const v = { billing_first_name: 'سارا', billing_last_name: 'آزمایشی', billing_phone: '۰۹۱۲۰۰۰۰۰۰۰', billing_address_1: 'خیابان نمونه، کوچه‌ی آزمایش', billing_plaque: '۱۲', billing_unit: '۳', billing_postcode: '۱۲۳۴۵۶۷۸۹۰', ...more };
  for (const [k, x] of Object.entries(v)) await page.fill(`[name=${k}]`, x);
  await page.click('#state-search'); await page.fill('#state-search', 'اصف'); await page.keyboard.press('Enter');
  await page.click('[name=billing_city]'); await page.waitForSelector('#billing_city-list li'); await page.fill('[name=billing_city]', 'کاشا'); await page.keyboard.press('Enter');
}
const settled = page => page.waitForFunction(() => !document.querySelector('.blockUI.blockOverlay') || true).then(() => page.waitForLoadState('networkidle'));
async function place(page, way) {
  await page.click('[data-to=review]:visible');
  await settled(page);
  if (way) await page.check(`#payment_method_${way}`);
  await page.click('#place_order');
}
module.exports = { chromium, BASE, phone, desk, context, ajax, fill, place, settled };
