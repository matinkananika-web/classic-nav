// مسیر خرید مرحله‌ی هفتم در مرورگر واقعی، با عکس همه‌ی حالت‌ها. زیبال، پیامک و رسید ساختگی است.
// اجرا: node test_stage7.js m|d پوشه‌ی‌عکس مسیرwp عکس‌رسید (BASE=نشانی)   پایگاه داده را پیش از اجرا نگه دارید و بعد برگردانید.
const F = require('./flow.js'), { execFileSync } = require('child_process');
const [, , kind, dir, wpPath, slip] = process.argv, m = kind === 'm', B = F.BASE;
const [A, MANY, C, D] = m ? ['gold-ahmad-date', 'coin-ahmad', 'medal-cyrus', 'coin-naser'] : ['gold-ahmad-1337', 'coin-reza', 'note-ten-thousand', 'coin-thaler'];
const wp = code => execFileSync(wpPath, ['eval', 'wp_set_current_user(1);' + code], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
const at = sku => `wc_get_product(wc_get_product_id_by_sku("${sku}"))`;
let n = 0, bad = 0; const ok = (t, c, x = '') => { n++; if (!c) bad++; console.log(c ? 'ok  ' : 'FAIL', t, c ? '' : JSON.stringify(x).slice(0, 500)); };
(async () => {
  const b = await F.chromium.launch(), errors = [];
  const make = async (o = {}) => { const c = await F.context(b, { ...(m ? F.phone : F.desk), deviceScaleFactor: 2, permissions: ['clipboard-read', 'clipboard-write'], ...o }); const p = await c.newPage(); p.setDefaultTimeout(9000); p.on('pageerror', e => errors.push(e.message)); return p; };
  const p = await make(); let k = 0;
  const shot = async (name, full = true) => {
    await p.evaluate(() => { document.activeElement?.blur(); const t = document.querySelector('#notice'); if (t) t.hidden = true; }); await p.waitForTimeout(250);
    const w = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth); ok(`بدون اسکرول افقی: ${name}`, w <= 0, w);
    await p.screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-${name}.png`, fullPage: full });
  };
  const text = s => p.textContent(s).then(t => t.replace(/\s+/g, ' '));
  const go = async (sku, who = p) => { await F.ajax(who, 'add', sku); };
  try {
    wp(`$p=${at(MANY)};$p->set_sold_individually(false);$p->set_stock_quantity(3);$p->update_meta_data("_cn_stock_confirmed","yes");$p->save();`);
    // — سبد
    await p.goto(B + '/cart/'); await shot('sabad-khali');
    await p.goto(B + '/shop/'); await go(A); await go(MANY); await p.goto(B + '/cart/');
    await p.click('.cn-qty [data-step="1"]:not(:disabled)'); await p.waitForFunction(() => /۲/.test(document.querySelector('.cn-qty')?.textContent || '')); await F.settled(p);
    ok('تعداد فقط برای کالای چندعددی عوض می‌شود', await p.locator('.bag-item').count() === 2 && await p.locator('.bag-item [data-step="1"]').count() === 1, await p.locator('.bag-item [data-step="1"]').count());
    await shot('sabad');
    await p.click(`[data-remove="${MANY}"]`); await p.waitForFunction(() => document.querySelectorAll('.bag-item').length === 1); ok('بعد از حذف، دکمه‌ی بازگرداندن هست', await p.locator('#notice button').textContent() === 'بازگرداندن');
    await p.click('#notice button'); await p.waitForFunction(() => document.querySelectorAll('.bag-item').length === 2); ok('بازگرداندن با همان تعداد', /۲/.test(await text(`.bag-item:has([data-remove="${MANY}"])`)));
    await p.click(`[data-keep="${MANY}"]`); await p.waitForFunction(() => document.querySelectorAll('.bag-item').length === 1); ok('انتقال به علاقه‌مندی‌ها', (await p.evaluate(() => localStorage.getItem('classic-nav-saved'))).includes(MANY));
    await go(MANY); wp(`$p=${at(MANY)};$p->set_regular_price($p->get_price()+500000);$p->set_price($p->get_regular_price());$p->save();`);
    await p.goto(B + '/cart/'); ok('هشدار تغییر قیمت', /قیمت/.test(await text('.cn-alert'))); await shot('sabad-taghir-gheymat');
    // — گیرنده
    await p.click('#next'); await F.settled(p); await p.click('[data-to=review]:visible'); ok('فرم خالی جلو نمی‌رود و فوکوس روی اولین خطاست', await p.locator('[data-part=who]').isVisible() && await p.evaluate(() => document.activeElement.name) === 'billing_first_name'); await shot('girande-khata');
    await F.fill(p); await p.check('#cns_other'); await p.fill('[name=cns_to_first]', 'مریم'); await p.fill('[name=cns_to_last]', 'نمونه'); await p.fill('[name=cns_to_phone]', '۰۹۳۵۱۱۱۲۲۳۳'); await p.fill('[name=order_comments]', 'لطفاً پیش از تحویل تماس بگیرید.');
    await p.reload(); await F.settled(p); ok('نوشته‌ها بعد از تازه شدن صفحه می‌مانند', await p.inputValue('[name=billing_address_1]') === 'خیابان نمونه، کوچه‌ی آزمایش' && await p.inputValue('[name=billing_city]') === 'کاشان' && await p.inputValue('#state-search') === 'اصفهان' && await p.inputValue('[name=cns_to_first]') === 'مریم');
    await shot('girande');
    await p.click('[data-to=review]:visible'); await F.settled(p); const r = await text('[data-part=review]'); ok('مرور: کالا، گیرنده، نشانی، ارسال، مبلغ و روش', ['مریم', 'کاشان', 'پلاک', 'پیشتاز', 'تومان', 'پرداخت آنلاین', 'کارت'].every(x => r.includes(x)), r); await shot('moroor');
    await p.goBack(); ok('دکمه‌ی عقب مرورگر به فرم برمی‌گردد', await p.locator('[data-part=who]').isVisible()); await p.click('[data-to=review]:visible');
    // — قطع اینترنت هنگام ثبت
    await F.settled(p); await p.context().setOffline(true); await p.click('#place_order'); await p.waitForFunction(() => /اینترنت/.test(document.querySelector('#warn')?.textContent || '')); ok('قطع اینترنت: پیام روشن و دکمه‌ی فعال', await p.getAttribute('#place_order', 'aria-busy') !== 'true'); await shot('ghat-internet'); await p.context().setOffline(false);
    const once = await p.inputValue('[name=cns_once]');
    await p.dblclick('#place_order').catch(() => {}); await p.waitForURL(/zbm=/, { timeout: 15000 }); ok('دو بار زدن پشت هم: یک سفارش', wp(`echo count(wc_get_orders(["limit"=>-1,"return"=>"ids","meta_key"=>CNS_ONCE,"meta_value"=>"${once}"]));`) === '1');
    // — بانک
    await p.click('#no'); await F.settled(p); ok('انصراف: پیام و راه پرداخت دوباره', /پرداخت/.test(await text('.cn-alert')) && await p.locator('button:has-text("پرداخت")').first().isVisible()); await shot('online-namovafagh');
    await p.locator('button:has-text("پرداخت")').first().click(); await p.waitForURL(/zbm=/); await p.click('#ok'); await F.settled(p); const t = await text('main'); ok('پرداخت موفق', /پرداخت تأیید شد/.test(t) && /از انتخاب شما سپاسگزاریم/.test(t) && !/سبد خرید شما خالی/.test(t), t); await shot('online-movafagh');
    const paid = p.url(), order = paid.match(/received\/(\d+)/)[1];
    await p.goBack().catch(() => {}); await p.goForward().catch(() => {}); ok('رفت و برگشت مرورگر، پرداخت دوم نمی‌سازد', wp(`echo wc_get_order(${order})->get_status(),count(cnzb_of(${order}));`) === 'processing2', wp(`echo wc_get_order(${order})->get_status(),count(cnzb_of(${order}));`));
    // — کارت به کارت
    await p.goto(B + '/shop/'); await go(C); await p.goto(B + '/checkout/'); await F.settled(p); await F.fill(p); await F.place(p, 'cncr'); await p.waitForURL(/order-received/); await F.settled(p);
    ok('شمارش معکوس از سرور', /^(۲۹|۳۰):/.test((await p.textContent('[data-left]')).trim()), await p.textContent('[data-left]'));
    await p.click('.pay-card [data-copy]'); ok('کپی شماره کارت', await p.evaluate(() => navigator.clipboard.readText()) === '6037990000000000'); await p.locator('.pay-sum [data-copy]').nth(1).click(); ok('کپی مبلغ به ریال', await p.evaluate(() => navigator.clipboard.readText()) === String(+wp(`echo ${at(C)}->get_price();`) * 10)); await p.waitForTimeout(2100);
    await shot('cart-be-cart');
    const pick = p.locator('input[name=cncr_file]'); await pick.setInputFiles({ name: 'x.txt', mimeType: 'text/plain', buffer: Buffer.from('x') }); ok('فایل نادرست همان‌جا رد می‌شود', /PDF/.test(await text('[data-file-error]')));
    await pick.setInputFiles(slip); await p.waitForSelector('[data-preview] img:visible'); ok('پیش‌نمایش رسید', await p.locator('[data-receipt] [type=submit]').isEnabled()); await p.click('[data-file-drop]'); ok('حذف فایل', !(await p.locator('[data-preview]').isVisible()) && await p.locator('[data-receipt] [type=submit]').isDisabled());
    await pick.setInputFiles(slip); await p.waitForSelector('[data-preview] img:visible'); await shot('resid-pishnamayesh');
    const slow = await p.context().newCDPSession(p); await slow.send('Network.enable'); await slow.send('Network.emulateNetworkConditions', { offline: false, latency: 100, downloadThroughput: 1e6, uploadThroughput: 40000 }); await p.click('[data-receipt] [type=submit]'); await p.waitForSelector('[data-progress]:visible'); ok('پیشرفت بارگذاری دیده می‌شود', true); await p.waitForTimeout(300); await p.locator('[data-receipt]').screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-resid-bargozari.png` }); await p.waitForFunction(() => !document.querySelector('[data-receipt]')); await F.settled(p); ok('رسید ثبت شد و کارت پنهان شد', /رسید/.test(await text('.order-hello')) && !/6037/.test(await text('main')), await text('.order-hello')); await slow.send('Network.emulateNetworkConditions', { offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1 }); await shot('resid-sabt');
    const card = p.url().match(/received\/(\d+)/)[1], url = p.url().split('?')[0].split('#')[0];
    wp(`cncr_reject(wc_get_order(${card}),"مبلغ رسید خوانا نبود.");`); await p.goto(url); ok('رد رسید با دلیل', /خوانا نبود/.test(await text('main'))); await shot('resid-rad');
    await p.locator('input[name=cncr_file]').setInputFiles(slip); await p.click('[data-receipt] [type=submit]:enabled'); await p.waitForFunction(() => !document.querySelector('[data-receipt]'));
    wp(`cncr_approve(wc_get_order(${card}),"واریز در صورت‌حساب بانک دیده شد");$o=wc_get_order(${card});$o->update_status("cn-prep");$o->update_status("cn-ready");$_POST=["_cn_tracking"=>"0123456789012345","cns_carrier"=>array_key_first(cns_carriers()),"cns_ship_sms"=>"1","cns_ship_go"=>"1"];do_action("woocommerce_process_shop_order_meta",${card});`);
    await p.goto(url); ok('کد رهگیری و لینک پست', /0123456789012345|۰۱۲۳/.test(await text('main')) && await p.locator('a[href*="tracking.post.ir"]').count() > 0); await p.click('[data-copy="0123456789012345"]'); ok('کپی کد رهگیری', await p.evaluate(() => navigator.clipboard.readText()) === '0123456789012345'); await p.waitForTimeout(2100); await shot('ersal');
    await p.click('button:has-text("رسید")').catch(() => {}); await p.waitForTimeout(400); await F.settled(p); if (!/تحویل مشتری شد/.test(await text('.order-hello, .order-now').catch(() => ''))) wp(`cns_deliver(wc_get_order(${card}),"staff","وضعیت تحویل‌شده در سایت پست");`); await p.goto(url); await shot('tahvil');
    // — پیگیری
    const q = await make(); const track = wp('echo cns_track_url();'); const keepP = p; await q.goto(track); await q.waitForTimeout(300); await q.screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-peygiri-form.png`, fullPage: true });
    await q.fill('[name=cns_order]', card); await q.fill('[name=cns_phone]', '۰۹۱۲۰۰۰۰۰۰۰'); await q.click('.track-form button'); await F.settled(q); ok('پیگیری با شماره و موبایل', /تحویل پست شد/.test(await q.textContent('main'))); await q.screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-peygiri.png`, fullPage: true });
    // — عضو با نشانی ذخیره‌شده
    const jar = JSON.parse(wp(`$l="t7${kind}";$u=get_user_by("login",$l);$i=$u?$u->ID:wp_insert_user(["user_login"=>$l,"display_name"=>"سارا آزمایشی","first_name"=>"سارا","last_name"=>"آزمایشی","user_pass"=>wp_generate_password(),"user_email"=>"$l@example.test","role"=>"customer"]);$a=["to_first"=>"","to_last"=>"","to_phone"=>"","state"=>"ESF","city"=>"کاشان","address"=>"خیابان نمونه، کوچه‌ی آزمایش","plaque"=>"۱۲","unit"=>"۳","postcode"=>"1234567890","id"=>"aaaaaaaaaaaa"];$b=["to_first"=>"مریم","to_last"=>"نمونه","to_phone"=>"09351112233","state"=>"FRS","city"=>"شیراز","address"=>"بلوار آزمایش، کوچه‌ی دوم","plaque"=>"۴","unit"=>"","postcode"=>"7134567890","id"=>"bbbbbbbbbbbb"];update_user_meta($i,CNS_BOOK,[$a,$b]);$e=time()+3600;$t=WP_Session_Tokens::get_instance($i)->create($e);echo json_encode([LOGGED_IN_COOKIE=>wp_generate_auth_cookie($i,$e,"logged_in",$t)]);`));
    const u = await make(); await u.context().addCookies(Object.entries(jar).map(([name, value]) => ({ name, value, url: B })));
    await u.goto(B + '/shop/'); await go(D, u); await u.goto(B + '/checkout/'); await F.settled(u); ok('نشانی ذخیره‌شده خودش پر شد', await u.inputValue('[name=billing_address_1]') === 'خیابان نمونه، کوچه‌ی آزمایش' && await u.inputValue('[name=billing_state]') === 'ESF');
    await u.locator('.book-card').nth(1).click(); ok('نشانی دوم با گیرنده‌ی دیگر', await u.isChecked('#cns_other') && await u.inputValue('[name=billing_city]') === 'شیراز'); await u.screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-ozv-neshani.png`, fullPage: true });
    if (!await u.inputValue('[name=billing_phone]')) { await u.fill('[name=billing_first_name]', 'سارا'); await u.fill('[name=billing_last_name]', 'آزمایشی'); await u.fill('[name=billing_phone]', '09120000000'); }
    await F.place(u, 'cncr'); await u.waitForURL(/order-received/); const mine = u.url().match(/received\/(\d+)/)[1]; await u.goto(`${B}/my-account/view-order/${mine}/`); ok('پرداخت در حساب مشتری', /6037/.test(await u.textContent('main'))); await u.screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-hesab-sefaresh.png`, fullPage: true });
    await u.goto(`${B}/my-account/edit-address/`); await u.screenshot({ path: `${dir}/${kind}-${String(++k).padStart(2, '0')}-hesab-neshani.png`, fullPage: true });
    // — لمس‌پذیری و گوشی باریک
    if (m) { const s = await make({ viewport: { width: 320, height: 640 } }); await s.goto(B + '/shop/'); await go('coin-reza-pair', s); for (const x of ['/cart/', '/checkout/', track.replace(B, '')]) { await s.goto(B + x); await F.settled(s); const w = await s.evaluate(() => [document.documentElement.scrollWidth - innerWidth, [...document.querySelectorAll('main button,main a.button,main input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file]),main select')].filter(e => e.offsetParent && e.getBoundingClientRect().height < 40).map(e => e.className + e.textContent.trim().slice(0, 20))]); ok(`گوشی ۳۲۰: ${x}`, w[0] <= 0 && !w[1].length, w); } }
    console.log('order', order, 'card', card);
  } catch (e) { ok('مسیر تا پایان رفت', false, e.message.slice(0, 600)); await p.screenshot({ path: `${dir}/${kind}-xx.png`, fullPage: true }); }
  ok('خطای جاوااسکریپت نیست', !errors.length, errors); console.log(`${n - bad}/${n}`); await b.close(); process.exit(bad ? 1 : 0);
})();
