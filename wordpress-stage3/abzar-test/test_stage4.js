// صفحه‌ی اصلی تازه در مرورگر واقعی: پیشخوان، سکه، ذره‌بین، زبانه‌ها، نوار پایین، دیده‌شده‌ها، موزه. node test_stage4.js [site|admin]
const { chromium } = require('playwright'), { execFileSync } = require('child_process');
// S=stage2b B=http://127.0.0.1:8112 برای سایت دوم
const B = process.env.B || 'http://127.0.0.1:8102', only = process.argv[2];
let n = 0, f = 0;
const ok = (t, c, x = '') => { n++; if (!c) f++; console.log(c ? '✓' : '✗ FAIL', t, c ? '' : JSON.stringify(x)); };
const wp = p => execFileSync(`/home/user/${process.env.S || 'stage2'}/wp`, ['new', 'eval', 'wp_set_current_user(1);' + p]).toString().trim();
wp('update_option("blog_public",1);update_option("woocommerce_coming_soon","no");foreach(["COIN-REZA","NOTE-ABADAN"] as $s){$p=wc_get_product(wc_get_product_id_by_sku($s));if($p){$p->set_manage_stock(true);$p->set_stock_quantity(1);$p->update_meta_data("_cn_stock_confirmed","yes");$p->save();}}cns_home_make_pages();wp_update_post(["ID"=>get_page_by_path("museum")->ID,"post_status"=>"publish"]);flush_rewrite_rules();');
const args = ['--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'];
const phone = { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'fa-IR' };

async function admin(b) {
  const raw = wp('$u=get_users(["role"=>"administrator","number"=>1])[0];update_user_meta($u->ID,"_two_factor_totp_key","JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ");update_user_meta($u->ID,"_two_factor_enabled_providers",["Two_Factor_Totp"]);update_user_meta($u->ID,"_two_factor_provider","Two_Factor_Totp");$e=time()+3600;$t=WP_Session_Tokens::get_instance($u->ID)->create($e);echo json_encode([[AUTH_COOKIE,wp_generate_auth_cookie($u->ID,$e,"auth",$t)],[LOGGED_IN_COOKIE,wp_generate_auth_cookie($u->ID,$e,"logged_in",$t)]]);');
  const c = await b.newContext({ viewport: { width: 1366, height: 900 } });
  await c.addCookies(JSON.parse(raw.slice(raw.indexOf('['))).map(([name, value]) => ({ name, value, domain: '127.0.0.1', path: '/' })));
  const p = await c.newPage(), errors = []; p.setDefaultTimeout(15000); p.on('pageerror', e => errors.push(e.message)); p.on('dialog', d => d.accept());
  const U = B + '/wp-admin/themes.php?page=cns-home', box = name => p.locator('.cnh-section', { has: p.locator(`input[type=hidden][value="${name}"]`) });
  const list = () => p.$$eval('.cnh-section > input[type=hidden]', x => x.map(i => i.value));
  await p.goto(U); const before = await list();
  // جابه‌جایی دو بخشی که هر دو دکمه‌ی انتخاب هم‌نام دارند، انتخابشان را عوض نکند
  await box('new').locator('summary').click(); await box('new').locator('input[value=row]').check();
  await box('collections').locator('summary').click(); await box('collections').locator('input[value=small]').check();
  await box('collections').locator('.cnh-head [data-up]').click();
  ok('پیشخوان: بخش با دکمه بالا رفت', (await list()).indexOf('collections') === before.indexOf('collections') - 1, await list());
  ok('پیشخوان: هشدار تغییر ذخیره‌نشده', await p.locator('.cnh-dirty').isVisible());
  await box('stories').locator('.cnh-on input').uncheck();
  const shelf = box('shelf'); await shelf.locator('summary').click(); const had = await shelf.locator('.cnh-pick li').count();
  await shelf.locator('input[type=search]').fill('ناصرالدین'); await shelf.locator('.cnh-found button').first().waitFor(); const name = await shelf.locator('.cnh-found button span').first().evaluate(e => e.firstChild.textContent);
  await shelf.locator('.cnh-found button').first().click(); ok('پیشخوان: کالا با جست‌وجو اضافه شد', await shelf.locator('.cnh-pick li').count() === had + 1);
  await shelf.locator('.cnh-pick li').last().locator('[data-up]').click();
  const loupe = box('loupe'); await loupe.locator('summary').click(); await loupe.locator('.cnh-spot').nth(3).locator('input[type=text]').first().fill('لبه');
  const photo = await loupe.locator('.cnh-photo').boundingBox(); await loupe.locator('.cnh-photo').click({ position: { x: photo.width * .25, y: photo.height * .75 } });
  await p.getByRole('button', { name: 'ذخیره‌ی پیش‌نویس' }).click(); await p.waitForLoadState();
  const now = await list(); ok('پیشخوان: ترتیب ذخیره شد', now.indexOf('collections') === before.indexOf('collections') - 1, now);
  ok('پیشخوان: انتخاب‌های هم‌نام بعد از جابه‌جایی ماندند', await box('new').locator('input[value=row]').isChecked() && await box('collections').locator('input[value=small]').isChecked());
  ok('پیشخوان: بخش خاموش ماند', !(await box('stories').locator('.cnh-on input').isChecked()));
  const names = await box('shelf').locator('.cnh-pick li > span').evaluateAll(x => x.map(e => e.firstChild.textContent)); ok('پیشخوان: کالای تازه یکی مانده به آخر است', names.length === had + 1 && names[had - 1] === name, names);
  const spot = await box('loupe').locator('.cnh-spot').nth(3).locator('[data-x],[data-y]').evaluateAll(x => x.map(e => +e.value)); ok('پیشخوان: جای نکته با کلیک روی عکس', Math.abs(spot[0] - 25) < 2 && Math.abs(spot[1] - 75) < 2, spot);
  await p.goto(B + '/?cn_home=draft'); ok('پیشخوان: پیش‌نمایش همان است', await p.evaluate(() => { const at = s => document.querySelector(s).getBoundingClientRect().top; return at('.cn-shelves') < at('#new') && document.querySelectorAll('[data-spot]').length === 4; }));
  ok('پیشخوان: بدون خطای جاوااسکریپت', !errors.length, errors); await c.close();
}

async function site(b) {
  wp('update_option(CNS_HOME,["use"=>"own"]+cns_home_preset("b"));');
  const c = await b.newContext(phone), p = await c.newPage(), errors = [], heavy = []; p.setDefaultTimeout(6000);
  p.on('pageerror', e => errors.push(e.message)); p.on('request', r => { if (/coin-scene\/(film|scene)\.js|coin-scene\/(relief|normal|coin-height)/.test(r.url())) heavy.push(r.url()); });
  const id = wp('echo wc_get_product_id_by_sku("COIN-TAJ-MAHAL");');
  await p.goto(`${B}/?p=${id}`); await p.waitForTimeout(400); await p.goto(B + '/'); await p.waitForTimeout(1500);
  const hero = await p.locator('.coin-hero').boundingBox(), coin = await p.locator('.coin-spin').boundingBox();
  ok('سکه: ۶۰ تا ۷۰ درصد نمای اول گوشی', coin.height / 844 >= .3 && hero.height / 844 <= .95 && hero.height / 844 >= .6, [hero.height / 844, coin.height / 844]);
  ok('دکمه‌ی ویترین بدون اسکرول دیده می‌شود', await p.locator('.coin-foot .film-button').evaluate(e => { const r = e.getBoundingClientRect(), d = document.querySelector('.cn-dock').getBoundingClientRect(); return r.bottom <= d.top; }));
  ok('اسکرول عمودی روی سکه آزاد است', await p.locator('.coin-spin').evaluate(e => getComputedStyle(e).touchAction) === 'pan-y');
  const side = () => p.locator('[data-coin-side]').innerText(); await p.locator('.coin-spin').tap(); await p.waitForTimeout(2600); const one = await side(); await p.locator('.coin-spin').tap(); await p.waitForTimeout(2600); const two = await side();
  ok('سکه با لمس پشت و رو می‌شود', one !== two && /سکه/.test(one + two), [one, two]);
  ok('هیچ فایل موزه‌ای در صفحه‌ی اصلی نمی‌آید', !heavy.length, heavy);
  await p.locator('[data-recent]').scrollIntoViewIfNeeded().catch(() => 0); await p.evaluate(() => document.querySelector('.cn-museum').scrollIntoView()); await p.locator('.recent-item').first().waitFor({ state: 'attached' }).catch(() => 0);
  ok('اخیراً دیده‌اید: همان کالایی که دیده شد', await p.locator('.recent-item').count() === 1 && await p.locator('[data-recent]').isVisible()); await p.locator('[data-recent-clear]').click(); ok('و با یک دکمه پاک می‌شود', !(await p.locator('[data-recent]').isVisible()) && !(await p.evaluate(() => localStorage.getItem('classic-nav-seen') || '').then(x => /\d/.test(x))));
  const tab = p.locator('[data-tabs] [role=tab]'); await tab.nth(0).focus(); await p.keyboard.press('ArrowLeft'); ok('زبانه‌ها با صفحه‌کلید', await tab.nth(1).getAttribute('aria-selected') === 'true' && await p.locator('[data-tabs] [role=tabpanel]:visible').count() === 1);
  const spot = p.locator('[data-spot]').nth(1); await spot.click(); ok('ذره‌بین به نقطه‌ی دوم رفت', await spot.getAttribute('aria-pressed') === 'true' && +(await p.locator('[data-loupe]').evaluate(e => e.style.getPropertyValue('--x'))) === 79);
  ok('سرریز افقی ندارد', await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
  // بازدید بعدی: کالایی تازه‌تر از بازدید قبل
  await p.evaluate(() => { const k = 'classic-nav-visit', v = JSON.parse(localStorage.getItem(k) || 'null'); window.__v = v; }); const visit = await p.evaluate(() => localStorage.getItem('classic-nav-visit')); ok('زمان بازدید فقط در مرورگر است', !!visit && !(await c.cookies()).some(x => /visit|seen/.test(x.name)), visit);
  await p.evaluate(() => { const old = Math.floor(Date.now() / 1000) - 86400 * 400; localStorage.setItem('classic-nav-visit', JSON.stringify(typeof JSON.parse(localStorage.getItem('classic-nav-visit')) === 'object' ? Object.fromEntries(Object.entries(JSON.parse(localStorage.getItem('classic-nav-visit'))).map(([k]) => [k, old])) : old)); });
  await p.goto(B + '/'); await p.waitForTimeout(500); ok('شمار تازه‌ها از بازدید قبل', await p.locator('[data-since]').first().isVisible() && /[۰-۹]/.test(await p.locator('[data-since]').first().innerText()), await p.locator('[data-since]').first().evaluate(e => e.outerHTML));
  await p.locator('.cn-dock [data-search], .cn-dock button').first().click(); await p.waitForTimeout(400); ok('جست‌وجو از نوار پایین باز می‌شود', await p.evaluate(() => !!document.activeElement?.matches('input[type=search], input[name=q]')), await p.evaluate(() => document.activeElement?.outerHTML.slice(0, 200)));
  for (const w of [320, 360, 768]) { await p.setViewportSize({ width: w, height: 740 }); await p.goto(B + '/'); ok(`عرض ${w}: بدون سرریز`, await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth)); }
  await p.setViewportSize(phone.viewport); await p.goto(B + '/museum/'); await p.waitForTimeout(1200); ok('موزه: فایل‌های فیلم همان‌جا می‌آیند', heavy.length > 0); await p.mouse.move(200, 400); await p.mouse.wheel(0, 333); await p.waitForTimeout(700); const y = await p.evaluate(() => scrollY); ok('موزه: اسکرول آزاد، بدون پرش فصل', Math.abs(y - 333) < 40, y);
  ok('بدون خطای جاوااسکریپت', !errors.length, errors); await c.close();
  // بدون WebGL و بدون حرکت
  for (const [t, o, a] of [['بدون کارت گرافیک', {}, ['--disable-gpu', '--disable-3d-apis']], ['حرکت کم', { reducedMotion: 'reduce' }, args]]) { const x = await chromium.launch({ args: a }), q = await (await x.newContext({ ...phone, ...o })).newPage(), e2 = []; q.on('pageerror', e => e2.push(e.message)); await q.goto(B + '/'); await q.waitForTimeout(900); ok(`${t}: عکس سکه دیده می‌شود`, !e2.length && await q.locator('[data-coin-photo]').evaluate(i => i.complete && i.naturalWidth > 0), e2); const s = () => q.locator('.coin-hint').innerText(); await q.locator('.coin-spin').tap(); await q.waitForTimeout(1600); const s1 = await s(); await q.locator('.coin-spin').tap(); await q.waitForTimeout(1600); ok(`${t}: پشت و رو کار می‌کند`, s1 !== await s(), s1); await x.close(); }
}
(async () => { const b = await chromium.launch({ args }); const jobs = { admin, site }; for (const k of only ? [only] : ['site', 'admin']) { console.log('==', k); await jobs[k](b); } await b.close(); console.log(n - f, '/', n); process.exit(f ? 1 : 0); })().catch(e => { console.log('✗ FAIL', e.message.slice(0, 700)); process.exit(1); });
