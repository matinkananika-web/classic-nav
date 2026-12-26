// یک نصب تازه از فایل‌های نصب، و مسیر واقعی خرید با کلیک: صفحه‌ی اصلی، ویترین، محصول، سبد، ثبت سفارش، پرداخت آنلاین (گوشی) و کارت به کارت (کامپیوتر)، فاکتور، ارسال و تحویل.
// پیامک و ایمیل ساختگی‌اند و هیچ درخواستی از این دستگاه بیرون نمی‌رود. اجرا: node test_yekja.js نشانی مسیرwp نام‌پایگاه [پوشه‌ی عکس]
// پیش از اجرا: yekja.sh نصب را از صفر می‌سازد.
const { chromium } = require('playwright'), { execFileSync } = require('child_process'), crypto = require('crypto'), fs = require('fs');
const [, , site, wpPath, db, shots] = process.argv; process.env.BASE = site; const F = require('./flow.js');
const KEY = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ';
const wp = code => execFileSync(wpPath, ['eval', code], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
let bad = 0, n = 0;
const ok = (name, pass, more = '') => { n++; if (!pass) bad++; console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${pass ? '' : ' ' + JSON.stringify(more)}`); };
const totp = () => {
  let bits = ''; for (const c of KEY) bits += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'.indexOf(c).toString(2).padStart(5, '0');
  const step = Buffer.alloc(8); step.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
  const mac = crypto.createHmac('sha1', Buffer.from(bits.match(/.{8}/g).map(x => parseInt(x, 2)))).update(step).digest(), at = mac[19] & 15;
  return String((mac.readUInt32BE(at) & 0x7fffffff) % 1e6).padStart(6, '0');
};
const errors = [], outside = new Set();
const watch = (page, who) => {
  page.on('pageerror', e => errors.push(`${who}: ${e.message}`));
  page.on('console', m => m.type() === 'error' && errors.push(`${who}: ${m.text()} ${m.location().url || ''}`));
  page.on('response', r => r.status() >= 400 && errors.push(`${who}: ${r.status()} ${r.url()}`));
  page.on('request', r => /^https?:/.test(r.url()) && !r.url().startsWith(site) && !r.url().startsWith('https://gateway.zibal.ir/start/') && outside.add(r.url().split('?')[0]));
};
const boss = async browser => {
  wp(`update_user_meta(1,"_two_factor_totp_key","${KEY}");update_user_meta(1,"_two_factor_enabled_providers",["Two_Factor_Totp"]);update_user_meta(1,"_two_factor_provider","Two_Factor_Totp");delete_user_meta(1,"_two_factor_totp_last_successful_login");`);
  const page = await (await browser.newContext({ viewport: { width: 1400, height: 1000 } })).newPage();
  page.on('dialog', d => d.accept());
  await page.goto(`${site}/wp-login.php`);
  await page.fill('#user_login', 'admin'); await page.fill('#user_pass', 'admin'); await page.click('#wp-submit');
  await page.locator('[name=authcode]').first().pressSequentially(totp());
  await page.waitForURL(/wp-admin/, { timeout: 5000 }).catch(() => page.locator('input[type=submit],button[type=submit]').first().click().then(() => page.waitForURL(/wp-admin/)));
  return page;
};
const orderDo = async (admin, id, act) => { await admin.goto(`${site}/wp-admin/admin.php?page=wc-orders&action=edit&id=${id}`); await act(admin); await admin.waitForLoadState('load'); };
const setStatus = (admin, id, status) => orderDo(admin, id, async p => { await p.evaluate(s => { const e = document.querySelector('#order_status'); e.value = s; e.dispatchEvent(new Event('change', { bubbles: true })); }, status); await Promise.all([p.waitForNavigation(), p.locator('.save_order').first().click()]); });
const state = id => wp(`$o=wc_get_order(${id});echo json_encode([$o->get_status(),(int)$o->get_total(),$o->get_date_paid()?1:0]);`);
const stock = id => wp(`$p=wc_get_product(${id});echo $p->get_stock_quantity(),"|",cns_status($p);`);

(async () => {
  const browser = await chromium.launch();
  const snap = (page, name, full = false) => shots && page.screenshot({ path: `${shots}/${name}.png`, fullPage: full });

  const facts = JSON.parse(wp('$a=[];foreach(get_plugins() as $f=>$p)$a[dirname($f)]=[$p["Version"],is_plugin_active($f)];$t=wp_get_theme();echo json_encode([$a,$t->get_stylesheet()." ".$t->get("Version"),$GLOBALS["wp_version"]]);'));
  console.log('     ', JSON.stringify(facts));
  ok('همه‌ی افزونه‌های فروشگاه در همین یک نصب روشن‌اند', ['woocommerce', 'two-factor', 'classicnav-shop', 'classicnav-card-receipt', 'classicnav-zibal', 'classicnav-invoice', 'classicnav-login', 'classicnav-security', 'classicnav-import'].every(p => facts[0][p]?.[1]), facts[0]);
  ok('۳۶ کالا وارد شده و نمایه کامل است', wp('$d=cni_data();echo count(array_filter($d,fn($r)=>wc_get_product_id_by_sku($r["sku"])))."|".cns_index_left();') === '36|0');

  // خریدار پیش از شمردن موجودی
  const guest = await (await browser.newContext({ viewport: { width: 1440, height: 900 }, locale: 'fa-IR' })).newPage(); watch(guest, 'پیش');
  await guest.goto(`${site}/shop/`);
  const [first, second] = JSON.parse(wp('echo json_encode(array_slice(wc_get_products(["limit"=>-1,"meta_key"=>"_cn_status","meta_value"=>"buyable","return"=>"ids","orderby"=>"ID"]),0,2));'));
  await guest.goto(`${site}/?p=${first}`);
  ok('کالایی که تعداد واقعی‌اش وارد نشده دکمه‌ی خرید ندارد', !(await guest.locator('[data-buy]').count()) && await guest.locator('.ask-button').count() === 1);

  const admin = await boss(browser); ok('ورود مدیر با کد دومرحله‌ای', admin.url().includes('/wp-admin/'), admin.url());
  await admin.goto(`${site}/wp-admin/edit.php?post_type=product&cns_status=unconfirmed&orderby=ID`);
  wp('update_user_meta(1,"edit_product_per_page",100);'); await admin.reload();
  const pick = async action => { for (const id of [first, second]) await admin.check(`#cb-select-${id}`); await admin.selectOption('#bulk-action-selector-top', action); };
  await pick('cns_confirm'); await Promise.all([admin.waitForNavigation(), admin.click('#doaction')]);
  ok('کالای بی‌تعداد با «تأیید» هم خریدنی نمی‌شود و پیشخوان می‌گوید چه کنید', (await admin.locator('.notice-warning').allInnerTexts()).some(t => t.includes('۲ کالا هنوز هیچ تعدادی ندارد')) && wp(`echo (int)cns_can_buy(wc_get_product(${first}));`) === '0');
  await admin.goto(`${site}/wp-admin/edit.php?post_type=product&cns_status=unconfirmed&orderby=ID`); await pick('edit'); await admin.click('#doaction'); await admin.waitForSelector('#bulk-edit');
  await admin.selectOption('#bulk-edit [name=_manage_stock]', 'yes'); await admin.selectOption('#bulk-edit [name=change_stock]', '1'); await admin.fill('#bulk-edit [name=_stock]', '1'); await Promise.all([admin.waitForNavigation(), admin.click('#bulk_edit')]);
  ok('مدیر تعداد واقعی دو کالا را یک‌جا از فهرست وارد کرد', wp(`foreach([${first},${second}] as $i){$p=wc_get_product($i);echo $p->get_stock_quantity(),$p->get_meta("_cn_stock_confirmed"),(int)cns_can_buy($p);}`) === '1yes11yes1', wp(`foreach([${first},${second}] as $i){$p=wc_get_product($i);echo $p->get_stock_quantity(),$p->get_meta("_cn_stock_confirmed"),(int)cns_can_buy($p);}`));

  const homePage = `${site}/wp-admin/themes.php?page=cns-home`;
  await admin.goto(homePage); await Promise.all([admin.waitForNavigation(), admin.click('button[name=do][value=preset_b]')]);
  await guest.goto(`${site}/`); const before = await guest.evaluate(() => !!document.querySelector('[data-film]'));
  await admin.goto(homePage); await Promise.all([admin.waitForNavigation(), admin.click('button[name=do][value=publish]')]);
  await guest.goto(`${site}/`);
  ok('طرح C از پیشخوان منتشر شد و تا پیش از انتشار صفحه‌ی قبلی سر جایش بود', before && !(await guest.evaluate(() => !!document.querySelector('[data-film]'))));

  const orders = [];
  for (const [who, options, product] of [
    ['موبایل', { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 }, first],
    ['کامپیوتر', { viewport: { width: 1440, height: 900 } }, second],
  ]) {
    const mobile = who === 'موبایل', page = await (await F.context(browser, options)).newPage(); watch(page, who);
    const wide = () => page.evaluate(() => document.documentElement.scrollWidth - innerWidth), widths = [];
    await page.goto(`${site}/`); await page.waitForTimeout(1200); widths.push(await wide());
    const parts = await page.evaluate(() => [...document.querySelectorAll('main section, main > *')].length);
    ok(`${who}: صفحه‌ی اصلی طرح C باز شد`, parts > 6, parts); await snap(page, `${mobile ? 'm' : 'd'}1-khane`);
    if (mobile) { await page.locator('header button').first().click(); await page.waitForTimeout(500); }
    await Promise.all([page.waitForURL('**/shop/'), page.locator(`a[href="${site}/shop/"]:visible`).first().click()]); widths.push(await wide());
    ok(`${who}: از صفحه‌ی اصلی به ویترین`, await page.locator('.card-image-link').count() > 5); await snap(page, `${mobile ? 'm' : 'd'}2-vitrin`);
    const url = wp(`echo get_permalink(${product});`), card = page.locator(`a.card-image-link[href="${url}"]`);
    for (let i = 0; i < 6 && !(await card.count()); i++) { const more = page.locator('[data-more], a.next, .pages a[rel=next], .more a, .more button').first(); if (!(await more.count())) break; await more.click(); await page.waitForTimeout(900); }
    ok(`${who}: کالا در ویترین هست`, await card.count() === 1, url);
    if (await card.count()) await Promise.all([page.waitForURL(u => decodeURI(u.href) === decodeURI(url)), card.click()]); else await page.goto(url);
    await page.waitForTimeout(800); widths.push(await wide());
    ok(`${who}: صفحه‌ی محصول جدید، با «تنها یک عدد موجود» و بدون «تک‌نسخه»`, (await page.locator('main').innerText()).includes('تنها یک عدد موجود') && !(await page.locator('main').innerText()).includes('تک‌نسخه'));
    ok(`${who}: متن‌های پیش‌نویس به مشتری نشان داده نمی‌شود`, !(await page.content()).includes('پیش‌نویس'));
    await snap(page, `${mobile ? 'm' : 'd'}3-mahsool`);
    await page.locator('[data-buy-area] [data-buy]').click(); await page.waitForTimeout(1500);
    await snap(page, `${mobile ? 'm' : 'd'}4-afzoodan`);
    const toCart = page.locator(`a[href="${site}/cart/"]:visible`); await Promise.all([page.waitForURL('**/cart/**'), toCart.last().click()]); widths.push(await wide());
    ok(`${who}: کالا در سبد است`, (await page.locator('#basket').innerText()).includes(wp(`echo get_the_title(${product});`)), await page.locator('#basket').innerText());
    await snap(page, `${mobile ? 'm' : 'd'}5-sabad`, true); await page.click('#next'); await F.settled(page);
    await F.fill(page, { billing_first_name: 'خریدار', billing_last_name: `آزمایشی ${who}`, billing_phone: mobile ? '۰۹۱۲۰۰۰۰۱۰۱' : '09120000102' }); widths.push(await wide());
    await F.place(page, mobile ? 'cnzb' : 'cncr'); await page.waitForURL(mobile ? /zbm=/ : /order-received/, { timeout: 15000 });
    if (mobile) { ok(`${who}: تا پول نرسیده کالا فقط نگه داشته شده، نه فروخته`, stock(product).startsWith('0|'), stock(product)); await page.click('#ok'); await page.waitForURL(/order-received/); }
    await F.settled(page); widths.push(await wide());
    const id = +page.url().match(/order-received\/(\d+)/)[1]; orders.push([id, page, product, who]);
    ok(`${who}: سفارش ${id} بدون تأیید مدیر ثبت شد؛ ${mobile ? 'پرداخت آنلاین خودکار تأیید شد' : 'شماره‌ی کارت همان لحظه آمد'}`, mobile ? state(id).startsWith('["processing"') : JSON.parse(state(id))[0] === 'cn-pay' && (await page.locator('main').innerText()).replace(/\s+/g, ' ').includes('6037 9900'), state(id));
    await snap(page, `${mobile ? 'm' : 'd'}6-sabt`, true);
    ok(`${who}: هیچ صفحه‌ای به پهلو سُر نمی‌خورد`, widths.every(w => w <= 0), widths);
  }

  for (const [id, page, product, who] of orders) {
    const p = who === 'موبایل' ? 'm' : 'd';
    if (who !== 'موبایل') {
      await page.setInputFiles('input[name=cncr_file]', '/tmp/oldrec.png'); await page.locator('form:has(input[name=cncr_file]) [type=submit]').first().click();
      for (let i = 0; i < 30 && JSON.parse(state(id))[0] !== 'cn-review'; i++) await page.waitForTimeout(300);
      ok(`${who}: رسید رسید و سفارش «در حال بررسی» شد`, JSON.parse(state(id))[0] === 'cn-review', state(id)); await page.reload(); await snap(page, `${p}7-resid`, true);
      await orderDo(admin, id, async a => { await a.fill('#cncr_proof', 'واریز آزمایشی در گردش حساب دیده شد'); await Promise.all([a.waitForNavigation(), a.click('button[name=cncr_approve]')]); });
      await page.reload(); const now = JSON.parse(state(id)); ok(`${who}: پرداخت را مدیر تأیید کرد`, now[0] === 'processing' && now[2] === 1, now);
    }
    const pdf = await page.evaluate(async id => { const r = await fetch(`/?cnf=${id}&pdf=1`), b = await r.text(); return [r.status, b.slice(0, 5), b.length]; }, id); ok(`${who}: فاکتور PDF ساخته شد`, pdf[0] === 200 && pdf[1] === '%PDF-' && pdf[2] > 20000, pdf);
    for (const s of ['wc-cn-prep', 'wc-cn-ready']) await setStatus(admin, id, s);
    await orderDo(admin, id, async a => { await a.fill('[name=_cn_tracking]', '001234567890'); await Promise.all([a.waitForNavigation(), a.click('[name=cns_ship_go]')]); });
    await orderDo(admin, id, async a => { await a.fill('[name=cns_delivered]', 'در سایت پست تحویل شده بود'); await Promise.all([a.waitForNavigation(), a.click('[name=cns_delivered_go]')]); });
    await page.reload(); const main = await page.locator('main').innerText(); ok(`${who}: کد رهگیری و تحویل در صفحه‌ی خریدار`, JSON.parse(state(id))[0] === 'completed' && /001234567890|۰۰۱۲۳۴۵۶۷۸۹۰/.test(main) && main.includes('تحویل مشتری شد'), state(id)); await snap(page, `${p}8-tahvil`, true);
    ok(`${who}: موجودی صفر و کالا «فروخته‌شده» است`, stock(product) === '0|sold', stock(product));
    await page.goto(`${site}/?p=${product}`); ok(`${who}: صفحه‌ی همان کالا فرم «خبرم کنید» دارد و دکمه‌ی خرید ندارد`, await page.locator('[data-wanted]').count() > 0 && !(await page.locator('[data-buy]').count()));
  }
  await guest.goto(`${site}/shop/`);
  const refused = await guest.evaluate(async id => { const r = await fetch(`/?add-to-cart=${id}`); return (await (await fetch('/cart/')).text()).includes('سبد خرید شما خالی است') && r.ok; }, first);
  ok('کالای فروخته‌شده با نشانی مستقیم هم وارد سبد نمی‌شود', refused);
  for (const path of ['/stories/', '/guide/', '/about/', '/contact/', '/my-account/', '/shop/', '/']) { const r = await guest.goto(site + path); ok(`برگه‌ی ${path} باز می‌شود`, r.status() === 200); }

  const sent = f => fs.existsSync(f) ? fs.readFileSync(f, 'utf8').trim().split('\n').length : 0;
  console.log('     ', `پیامک ساختگی: ${sent(`/tmp/sms-${db}.jsonl`) + sent(`/tmp/mp-${db}.jsonl`)}، ایمیل ساختگی: ${sent(`/tmp/mail-${db}.jsonl`)}`);
  ok('هیچ خطای مرورگری در مسیر نبود', !errors.length, errors); ok('هیچ درخواستی به بیرون از سایت نرفت', !outside.size, [...outside]);
  const log = `${fs.realpathSync(wpPath.replace(/\/wp$/, ''))}/site/wp-content/debug.log`, php = fs.existsSync(log) ? fs.readFileSync(log, 'utf8').split('\n').filter(l => /PHP (Fatal|Parse|Warning|Notice|Deprecated)/.test(l) && !/WordPress\.org/i.test(l)) : [];
  ok('هیچ خطا یا هشدار PHP ثبت نشد', !php.length, php.slice(0, 3));
  await browser.close(); console.log(`${n - bad}/${n}`); process.exit(bad ? 1 : 0);
})().catch(e => { console.log('FAIL', e.message.slice(0, 900)); process.exit(2); });
