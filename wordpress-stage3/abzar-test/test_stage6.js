// نشان «تنها یک عدد موجود» و «تک‌نسخه»، متن آماده‌ی واتس‌اپ و تلگرام، و همه‌ی مسیر «خبرم کنید» با لغو کددار. پیامک ساختگی است و در /tmp نوشته می‌شود.
// اجرا: node test_stage6.js نشانی مسیرwp نام‌پایگاه coin=,ask=,sold=,sold2= [پوشه‌ی عکس]
const { chromium } = require('playwright'), { execFileSync } = require('child_process'), fs = require('fs');
const [, , site, wpPath, db, list, shots] = process.argv;
const id = Object.fromEntries(list.split(',').map(x => x.split('=')));
const wp = code => execFileSync(wpPath, wpPath.includes('stage2') ? ['new', 'eval', code] : ['eval', code], { encoding: 'utf8' }).trim();
let bad = 0, n = 0;
const ok = (name, pass, more = '') => { n++; if (!pass) bad++; console.log(`${pass ? 'ok  ' : 'FAIL'} ${name}${pass ? '' : ' ' + JSON.stringify(more)}`); };
const phone = { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 }, desk = { viewport: { width: 1440, height: 900 } };
const smsFile = `/tmp/sms-${db}.jsonl`;
const sms = () => fs.existsSync(smsFile) ? fs.readFileSync(smsFile, 'utf8').trim().split('\n').map(JSON.parse) : [];
const rows = () => wp('foreach($GLOBALS["wpdb"]->get_results("SELECT product_id,phone,done FROM ".cns_wanted_table()." ORDER BY id") as $r)echo "$r->product_id:$r->phone:$r->done ";');
const clear = () => wp('$w=$GLOBALS["wpdb"];$w->query("DELETE FROM {$w->prefix}cnl_hits");$w->query("DELETE FROM {$w->prefix}cnl_codes");');
(async () => {
  const before = JSON.parse(wp('echo json_encode([get_option("cnl_settings"),get_option("cns_options")]);'));
  wp('cnl_save(["provider"=>"kavenegar","api_key"=>"X","template"=>"y","ip_hourly"=>300]);$GLOBALS["wpdb"]->query("DELETE FROM ".cns_wanted_table());'); clear(); fs.rmSync(smsFile, { force: true });
  const browser = await chromium.launch(), errors = [];
  const open = async (key, options = phone, cookies = []) => {
    const context = await browser.newContext({ locale: 'fa-IR', ...options });
    if (cookies.length) await context.addCookies(cookies);
    const page = await context.newPage();
    page.on('pageerror', e => errors.push(`${key}: ${e.message}`));
    page.on('console', m => m.type() === 'error' && errors.push(`${key}: ${m.text()}`));
    await page.goto(`${site}/?p=${id[key]}`); await page.waitForTimeout(2300); // کمتر از ۲ ثانیه یعنی ربات
    page.snap = name => shots && page.screenshot({ path: `${shots}/${name}.png` });
    return page;
  };
  const text = (page, sel) => page.locator(sel).first().innerText();
  const settle = page => page.waitForFunction(() => !document.querySelector('[data-wanted] button:disabled'));
  const barDown = async page => { await page.evaluate(() => scrollTo(0, document.querySelector('.cn-similar, .cn-notes, .site-footer').getBoundingClientRect().top + scrollY - 200)); await page.waitForTimeout(700); };
  try {
    { // ۱. تعداد و تک‌نسخه
      const set = (unique, confirmed, qty) => wp(`$p=wc_get_product(${id.coin});$p->${unique ? 'update_meta_data("_cn_unique","yes")' : 'delete_meta_data("_cn_unique")'};$p->update_meta_data("_cn_stock_confirmed","${confirmed ? 'yes' : 'no'}");$p->set_stock_quantity(${qty});$p->save();`);
      const see = async () => { const page = await open('coin'); const out = [(await text(page, '.item-state')).replace(/\s+/g, ' ').trim(), await page.locator('[data-buybar] p span').textContent()]; await page.context().close(); return out; };
      set(false, true, 1); let s = await see(); ok('یک عددِ تأییدشده: «تنها یک عدد موجود» بالا و در نوار پایین، بدون «تک‌نسخه»', s[0] === 'تنها یک عدد موجود' && s[1] === 'تنها یک عدد موجود', s);
      set(true, true, 1); s = await see(); ok('با انتخاب مدیر: «تنها یک عدد موجود» و «تک‌نسخه» کنار هم', s[0] === 'تنها یک عدد موجود تک‌نسخه', s);
      set(true, true, 3); s = await see(); ok('تک‌نسخه از تعداد جداست: با ۳ عدد هم فقط انتخاب مدیر مهم است', s[0] === 'موجود تک‌نسخه' && s[1] === 'موجود', s);
      set(false, true, 3); s = await see(); ok('۳ عدد بدون انتخاب: فقط «موجود»', s[0] === 'موجود', s);
      set(false, false, 1); s = await see(); ok('یک عددِ تأییدنشده: نه «تنها یک عدد» و نه «تک‌نسخه»', !/تنها|تک/.test(s.join()), s);
      set(false, true, 1);
    }
    { // ۳. متن آماده
      const info = JSON.parse(wp(`$o=[];foreach([${id.coin},${id.ask}] as $i){$p=wc_get_product($i);$o[]=[$p->get_name(),$p->get_sku()];}echo json_encode($o);`));
      const links = async key => { const page = await open(key, desk); const out = await page.locator('main a[href*="wa.me/"], main a[href*="t.me/"]').evaluateAll(all => all.map(a => a.href)); await page.context().close(); return out; };
      for (const [k, key] of ['coin', 'ask'].entries()) {
        const all = await links(key), [name, code] = info[k], want = key === 'coin' ? 2 : 3;
        const good = u => { const t = new URL(u).searchParams.get('text') || ''; return t.includes(name) && t.includes(code) && t.includes(`${site}/?p=${id[key]}`); };
        ok(`${key === 'coin' ? 'کالای موجود: مشاوره و عکس بیشتر' : 'کالای استعلامی: استعلام، مشاوره و عکس بیشتر'}، هر کدام در واتس‌اپ و تلگرام، با نام، کد و پیوند`, all.filter(u => u.includes('wa.me/')).filter(good).length >= want && all.filter(u => u.includes('t.me/')).filter(good).length >= want && all.every(good), all.filter(u => !good(u)).concat(all.length));
      }
      const r = await (await browser.newContext()).request.get(`${site}/?p=${id.coin}`); ok('پیوند کوتاه داخل متن به همان کالا می‌رسد', r.ok() && (await r.text()).includes(info[0][0]));
    }
    { // ۲. ثبت، نوار، تکراری، لغو با کد
      const page = await open('sold'); await barDown(page);
      ok('پیش از ثبت، نوار «خبرم کنید» است', await text(page, '[data-buybar] a') === 'خبرم کنید');
      await page.locator('[data-buybar] a').click(); await page.waitForTimeout(600);
      await page.locator('[name=phone]').fill('۰۹۱۲۵۵۵۰۰۷۷');
      let posts = 0; page.on('request', r => { if (r.method() === 'POST' && r.url().includes('admin-post')) posts++; });
      await page.evaluate(() => { const b = document.querySelector('[data-wanted-phone] button'); b.click(); b.click(); b.click(); }); await page.waitForSelector('[data-wanted-links]:not([hidden])');
      ok('سه بار زدن پشت هم فقط یک درخواست فرستاد و یک ردیف ساخت', posts === 1 && rows() === `${id.sold}:09125550077:0`, [posts, rows()]);
      await page.snap('sabt');
      await barDown(page); ok('بعد از ثبت، دکمه‌ی نوار پایین «ثبت شد» شد', await text(page, '[data-buybar] a') === 'ثبت شد' && await text(page, '[data-buybar] p span') === 'خبرتان می‌کنیم'); await page.snap('navar');
      ok('شماره‌ی موبایل در مرورگر نمی‌ماند', !(await page.evaluate(() => JSON.stringify(localStorage))).includes('5550077'));
      await page.reload(); await page.waitForTimeout(2300); ok('با برگشتن به صفحه، فرم ثبت دوباره نمی‌آید', await page.locator('[data-wanted-phone]').isHidden() && (await text(page, '.wanted-status')).includes('ثبت است'));
      // لغو: شماره‌ی دیگری نمی‌تواند
      await page.locator('[data-wanted-cancel]').click(); await settle(page); ok('لغو بعد از برگشت، اول شماره را می‌پرسد', await page.locator('[data-wanted-phone]').isVisible() && await text(page, '[data-wanted-phone] button') === 'فرستادن کد');
      await page.locator('[name=phone]').fill('09125550077'); await page.locator('[data-wanted-phone] button').click(); await page.waitForSelector('[data-wanted-code]:not([hidden])');
      const last = sms().at(-1).body; ok('کد به همان شماره رفت (پیامک ساختگی)', last.receptor === '09125550077', last.receptor); await page.snap('kod');
      await page.locator('[name=code]').fill('000000'); await page.locator('[data-wanted-code] button').click(); await settle(page); ok('کد اشتباه درخواست را لغو نکرد', (await text(page, '.wanted-status')).includes('درست نیست') && rows().includes('09125550077'), await text(page, '.wanted-status'));
      await page.locator('[name=code]').fill([...String(last.token)].map(d => '۰۱۲۳۴۵۶۷۸۹'[d]).join('')); await page.locator('[data-wanted-code] button').click(); await page.waitForSelector('[data-wanted-phone]:not([hidden])');
      ok('کد درست (با رقم فارسی) لغو کرد و شماره از فروشگاه پاک شد', rows() === '' && (await text(page, '.wanted-status')).includes('لغو شد'), rows());
      await barDown(page); ok('بعد از لغو، نوار دوباره «خبرم کنید» شد', await text(page, '[data-buybar] a') === 'خبرم کنید'); await page.context().close();
    }
    { // ۲. حمله‌ها، مستقیم به سرور
      clear(); wp(`$GLOBALS["wpdb"]->insert(cns_wanted_table(),["product_id"=>${id.sold},"phone"=>"09125550088","created"=>time()]);`);
      const page = await open('sold'), post = data => page.evaluate(async data => { const f = document.querySelector('[data-wanted]'), b = new URLSearchParams(new FormData(f)); b.set('json', '1'); b.set('do', 'cancel'); Object.entries(data).forEach(([k, v]) => b.set(k, v)); return (await fetch(f.getAttribute('action'), { method: 'POST', body: b })).json(); }, data);
      const a = await post({ phone: '09125550088' }), code = sms().at(-1).body.token;
      const b = await post({ phone: '09125550099' }); ok('پاسخ برای شماره‌ی بی‌درخواست همان است؛ معلوم نمی‌شود چه کسی ثبت کرده', a.state === 'code' && JSON.stringify(a) === JSON.stringify(b), [a, b]);
      const c = await post({ phone: '09125550099', code }), d = await post({ phone: '09125550088', code, nonce: 'x' }); ok('کد یک شماره برای شماره‌ی دیگر و فرم بدون مهر درست کار نمی‌کند', c.state === 'error' && d.state === 'expired' && rows().includes('5550088'), [c, d]);
      for (let i = 0; i < 6; i++) await post({ phone: '09125550088', code: '11111' + i }); const e = await post({ phone: '09125550088', code }); ok('بعد از چند کد اشتباه، کد درست هم باطل است', e.state === 'error' && rows().includes('5550088'), e);
      wp('cnl_save(["provider"=>""]);'); const f = await post({ phone: '09125550088' }); ok('وقتی پیامک فعال نیست، راه واتس‌اپ پیشنهاد می‌شود و چیزی لغو نمی‌شود', f.state === 'contact' && rows().includes('5550088'), f);
      await page.locator('[name=phone]').fill('09125550088'); await page.locator('[data-wanted-phone] button').click(); await page.waitForSelector('[data-wanted-links]:not([hidden])'); await page.locator('[data-wanted-cancel]').click(); await settle(page); const link = await page.locator('[data-wanted-ask]').getAttribute('href'); ok('پیوند واتس‌اپِ لغو، نام و کد کالا را دارد', await page.locator('[data-wanted-ask]').isVisible() && decodeURIComponent(link).includes('لغو') && link.includes(`p%3D${id.sold}`), link); await page.snap('tamas'); await page.context().close();
      wp('cnl_save(["provider"=>"kavenegar"]);');
    }
    { // ۲. مشتری واردشده با شماره‌ی تأییدشده
      const cookies = who => JSON.parse(wp(`$u=get_user_by("login","${who}")?:get_user_by("id",wp_insert_user(["user_login"=>"${who}","user_pass"=>wp_generate_password(),"user_email"=>"${who}@example.test","role"=>"customer"]));cnl_claim_phone($u->ID,"${who === 'kh1' ? '+989125550088' : '+989125550055'}");update_user_meta($u->ID,"billing_phone","09125550088");$x=time()+7200;$t=WP_Session_Tokens::get_instance($u->ID)->create($x);echo json_encode([[LOGGED_IN_COOKIE,wp_generate_auth_cookie($u->ID,$x,"logged_in",$t)],[AUTH_COOKIE,wp_generate_auth_cookie($u->ID,$x,"auth",$t)]]);`)).map(([name, value]) => ({ name, value, url: site }));
      const other = await open('sold', desk, cookies('kh2')); ok('کسی که فقط شماره‌ی صورت‌حسابش این است، صاحب درخواست حساب نمی‌شود', await other.locator('[data-wanted-phone]').isVisible()); const no = await other.evaluate(async () => { const f = document.querySelector('[data-wanted]'), b = new URLSearchParams(new FormData(f)); b.set('json', '1'); b.set('do', 'cancel'); b.set('phone', ''); return (await fetch(f.getAttribute('action'), { method: 'POST', body: b })).json(); }); ok('لغو او به درخواست دیگری دست نمی‌زند', no.state === 'none' && rows().includes('5550088'), [no, rows()]); await other.context().close();
      const page = await open('sold', desk, cookies('kh1')); ok('صاحب شماره‌ی تأییدشده، روی دستگاه تازه هم درخواستش را می‌بیند', (await text(page, '.wanted-status')).includes('ثبت است') && await page.locator('[data-wanted-phone]').isHidden()); await page.snap('sabt-computer');
      const count = sms().length; await page.locator('[data-wanted-cancel]').click(); await page.waitForSelector('[data-wanted-phone]:not([hidden])'); ok('با یک کلیک و بدون پیامک لغو شد', rows() === '' && sms().length === count, rows()); await page.context().close();
    }
    { // بدون جاوااسکریپت
      const page = await open('sold', { ...desk, javaScriptEnabled: false }); await page.locator('[name=phone]').fill('09125550066'); await page.locator('[data-wanted-phone] button').click(); await page.waitForLoadState(); ok('بدون جاوااسکریپت هم ثبت می‌شود', rows().includes('5550066') && (await text(page, '.wanted-status')).includes('ثبت شد'), rows()); await page.context().close();
    }
    ok('بدون خطای جاوااسکریپت', !errors.length, errors);
  } finally {
    wp(`$b=json_decode(base64_decode("${Buffer.from(JSON.stringify(before)).toString('base64')}"),true);$b[0]===false?delete_option("cnl_settings"):update_option("cnl_settings",$b[0]);$GLOBALS["wpdb"]->query("DELETE FROM ".cns_wanted_table());foreach(["kh1","kh2"] as $u)if($x=get_user_by("login",$u)){require_once ABSPATH."wp-admin/includes/user.php";wp_delete_user($x->ID);}`); clear();
    await browser.close(); console.log(`${n - bad}/${n}`); process.exit(bad ? 1 : 0);
  }
})();
