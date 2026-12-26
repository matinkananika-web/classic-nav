// مرورگر واقعی: ویرایشگر مجله، کادر سئو و رویدادهای گوگل. اجرا: PORT=8141 S8=/srv/s8b node test_stage8.js
const { chromium } = require('playwright'), { execFileSync } = require('child_process');
const P = process.env.PORT || '8141', H = process.env.S8 || '/srv/s8b', B = `http://127.0.0.1:${P}`, DB = process.env.DB || 'cn_s8b', OUT = process.env.OUT || '/tmp/s8';
const wp = php => execFileSync(H + '/wp', ['eval', php], { stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
const res = []; const ok = (n, c, x = '') => { res.push([n, !!c]); console.log(c ? '✓' : '✗ FAIL', n, c ? '' : String(JSON.stringify(x)).slice(0, 500)); };
execFileSync('sh', ['-c', `mysqldump -uroot ${DB} > /tmp/test8js.sql`]);
(async () => {
  const web = await chromium.launch();
  const admin = JSON.parse(wp('$u=get_user_by("login","t8js");$i=$u?$u->ID:wp_insert_user(["user_login"=>"t8js","user_pass"=>wp_generate_password(),"user_email"=>"t8js@example.test","role"=>"administrator","display_name"=>"نویسنده‌ی آزمایشی"]);update_user_meta($i,"_two_factor_totp_key","JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ");update_user_meta($i,"_two_factor_enabled_providers",["Two_Factor_Totp"]);update_user_meta($i,"_two_factor_provider","Two_Factor_Totp");update_user_meta($i,"locale","fa_IR");$e=time()+7200;$m=WP_Session_Tokens::get_instance($i);$t=$m->create($e);$x=$m->get($t);$x["two-factor-login"]=time();$x["two-factor-provider"]="Two_Factor_Totp";$m->update($t,$x);echo json_encode([[AUTH_COOKIE,wp_generate_auth_cookie($i,$e,"auth",$t)],[LOGGED_IN_COOKIE,wp_generate_auth_cookie($i,$e,"logged_in",$t)]]);'));
  const open = async (jar, size = { width: 1300, height: 900 }) => {
    const ctx = await web.newContext({ viewport: size }); if (jar) await ctx.addCookies(admin.map(([name, value]) => ({ name, value: encodeURIComponent(value), url: B })));
    const page = await ctx.newPage(), out = [], bad = [], log = [];
    await ctx.route(u => !u.href.startsWith(B) && /^http/.test(u.href), r => { out.push(r.request().url()); r.abort(); });
    page.on('pageerror', e => bad.push(e.message)); page.on('console', m => log.push(m.text())); return { ctx, page, out, bad, log };
  };
  try {
    const id = wp('$p=wc_get_product_id_by_sku("GOLD-AHMAD-DATE");echo $p;'), url = wp(`echo get_permalink(${id});`);
    { // کادر سئو
      const { page, bad, ctx } = await open(1); await page.goto(`${B}/wp-admin/post.php?post=${id}&action=edit`);
      await page.fill('[name=_cns_seo_title]', 'عنوان زنده‌ی آزمون'); const t = await page.locator('[data-serp-title]').first().innerText(); ok('پیش‌نمایش نتیجه همان لحظه عوض می‌شود', t.includes('عنوان زنده‌ی آزمون'), t);
      await page.fill('[name=_cns_seo_title]', ''); ok('خالی: عنوان خودکار واقعی', (await page.locator('[data-serp-title]').first().innerText()).includes('احمدشاه'));
      const box = page.locator('#cns-seo, .postbox:has([name=_cns_seo_title])').first(); await box.scrollIntoViewIfNeeded(); await box.screenshot({ path: OUT + '/box.png' }); ok('بدون خطای جاوااسکریپت', !bad.length, bad); await ctx.close();
    }
    { // ویرایشگر بلوکی
      const post = wp('echo wp_insert_post(["post_type"=>"post","post_status"=>"draft","post_title"=>"آزمون ویرایشگر","post_content"=>"<!-- wp:paragraph --><p>متن</p><!-- /wp:paragraph -->"]);');
      const { page, bad, ctx } = await open(1); await page.goto(`${B}/wp-admin/post.php?post=${post}&action=edit`); await page.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId?.());
      const publish = async () => { await page.evaluate(async () => { wp.data.dispatch('core/editor').editPost({ status: 'publish' }); await wp.data.dispatch('core/editor').savePost(); }); await page.waitForTimeout(1500); };
      await publish(); let n = await page.evaluate(() => wp.data.select('core/notices').getNotices().map(x => x.content)); ok('ویرایشگر: بدون تیک منتشر نمی‌شود و دلیل را می‌گوید', wp(`echo get_post_status(${post});`) === 'pending' && n.some(x => x.includes('در انتظار بازبینی')), n);
      await page.evaluate(() => { const x = document.querySelector('[data-cns-ok]'); x.checked = true; x.dispatchEvent(new Event('change')); }); await publish(); n = await page.evaluate(() => wp.data.select('core/notices').getNotices().map(x => x.content));
      ok('ویرایشگر: با تیک منتشر می‌شود و پیام خطا می‌رود', wp(`echo get_post_status(${post}),get_post_meta(${post},"_cns_approved",true);`) === 'publishyes' && !n.some(x => x.includes('منتشر نشد')), [wp(`echo get_post_status(${post});`), n]); ok('ویرایشگر بدون خطای جاوااسکریپت', !bad.length, bad); await ctx.close();
    }
    { // رویدادها
      const set = (mode, ga, gtm) => wp(`$o=(array)get_option("cns_seo",[]);$o["google"]=["verify"=>"","ga"=>"${ga}","gtm"=>"${gtm}","mode"=>"${mode}"];remove_all_filters("sanitize_option_cns_seo");update_option("cns_seo",$o);`);
      const add = async page => { await page.locator('[data-buy], [data-add], .buy-button').first().click(); await page.waitForTimeout(1500); };
      const slug = url;
      set('off', 'G-TEST123456', ''); let a = await open(); await a.page.goto(slug); ok('خاموش: هیچ درخواستی به گوگل نمی‌رود', !a.out.some(x => /google/.test(x)) && !(await a.page.evaluate(() => 'dataLayer' in window)), a.out); await a.ctx.close();
      set('test', 'G-TEST123456', ''); a = await open(1); await a.page.goto(slug); await add(a.page); ok('آزمایشی: مشاهده و افزودن به سبد در کنسول مدیر، بدون درخواست بیرونی', a.log.some(x => x.includes('view_item')) && a.log.some(x => x.includes('add_to_cart')) && !a.out.some(x => /google/.test(x)), [a.log, a.out]); await a.ctx.close();
      a = await open(); await a.page.goto(slug); ok('آزمایشی: بازدیدکننده چیزی نمی‌بیند', !a.log.some(x => x.includes('classicnav')) && !(await a.page.evaluate(() => 'CNS_GA' in window))); await a.ctx.close();
      set('live', 'G-TEST123456', ''); a = await open(); await a.page.goto(slug + '?utm_source=x&phone=0912'); await add(a.page); await a.page.goto(B + '/checkout/'); await a.page.waitForTimeout(500);
      const l = await a.page.evaluate(() => dataLayer.map(x => JSON.parse(JSON.stringify([...x])))); ok('واقعی: GA4 با همان شناسه، شروع پرداخت و تنظیم حریم خصوصی', a.out.some(x => x.includes('gtag/js?id=G-TEST123456')) && l.some(x => x[1] === 'begin_checkout' && x[2].value === x[2].value_toman * 10) && l.some(x => x[0] === 'set' && x[1].allow_google_signals === false && x[1].page_location === B + '/checkout/'), [a.out, l]);
      await a.page.goto(slug + '?utm_source=x&phone=0912'); ok('پرسش نشانی به گوگل نمی‌رود', await a.page.evaluate(() => !JSON.stringify([...dataLayer].map(x => [...x])).includes('0912'))); ok('بدون خطای جاوااسکریپت', !a.bad.length, a.bad); await a.ctx.close();
      set('live', 'G-TEST123456', 'GTM-TEST123'); a = await open(); await a.page.goto(slug); ok('با Tag Manager فقط همان بارگذاری می‌شود', a.out.some(x => x.includes('gtm.js?id=GTM-TEST123')) && !a.out.some(x => x.includes('gtag/js')) && await a.page.evaluate(() => dataLayer.some(x => x.event === 'view_item' && x.ecommerce.items.length === 1)), a.out); await a.ctx.close();
    }
  } catch (e) { ok('تا پایان رفت', false, e.stack); } finally { execFileSync('sh', ['-c', `mysql -uroot ${DB} < /tmp/test8js.sql`]); await web.close(); }
  const f = res.filter(x => !x[1]); console.log(res.length - f.length, '/', res.length, f.map(x => x[0]));
})();
