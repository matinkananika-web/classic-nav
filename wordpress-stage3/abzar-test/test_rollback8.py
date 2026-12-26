# مرحله‌ی هفتم ← مرحله‌ی هشتم ← بازگشت ← دوباره مرحله‌ی هشتم، روی نصب مستقل و فقط با فایل‌های zip.
#   bash yekja.sh فایل‌های‌مرحله‌ی‌۷ raft8 8158 ; python3 test_rollback8.py /srv/raft8 http://127.0.0.1:8158 پوشه‌ی‌نصب پوشه‌ی‌بازگشت
import concurrent.futures as cf, json, os, re, subprocess, sys, time, requests
H, B, NEW, OLD = sys.argv[1:5]; res = []
def ok(n, c, x=''): res.append((n, bool(c))); print('✓' if c else '✗ FAIL', n, '' if c else str(x)[:500], flush=True)
def run(*a): return subprocess.run([H + '/wp', *a], capture_output=True, text=True)
def wp(php): r = run('eval', 'wp_set_current_user(1);' + php); assert r.returncode == 0, r.stderr[-400:] + r.stdout[-300:]; return r.stdout.strip()
def put(d, *names):
    for n in names:
        subprocess.run(f'cp {d}/classicnav-{n}.zip {H}/zip/ && chown nobody {H}/zip/*.zip', shell=True, check=True); r = run('theme' if n == 'theme' else 'plugin', 'install', f'{H}/zip/classicnav-{n}.zip', '--force', *(['--activate'] if n != 'theme' else [])); assert r.returncode == 0, r.stderr
    time.sleep(3); requests.get(B + '/') # نصب از خط فرمان، حافظه‌ی opcache وب‌سرور را خالی نمی‌کند؛ نصب از پیشخوان می‌کند.
ver = lambda: wp('$t=wp_get_theme("classicnav");$t->cache_delete();echo CNS_VERSION,"/",wp_get_theme("classicnav")->get("Version");')
# چهار زیردسته‌ی تأییدشده عمداً به دسته‌های کالا اضافه می‌شوند؛ دسته‌های قبلی باید همان بمانند.
snap = lambda: wp('$o=[];foreach(wc_get_products(["limit"=>-1,"orderby"=>"ID"]) as $p)$o[]=[$p->get_id(),$p->get_name(),$p->get_slug(),$p->get_regular_price(),$p->get_stock_quantity(),$p->get_image_id(),cns_status($p),array_values(array_filter($p->get_category_ids(),fn($c)=>!in_array(get_term_meta($c,"cns_key",true),["coin-qajar","coin-pahlavi","banknote-pahlavi","banknote-republic"],true)))];$q=[];foreach(wc_get_orders(["limit"=>-1,"type"=>"shop_order"]) as $x)$q[]=[$x->get_id(),$x->get_status(),$x->get_total()];echo md5(json_encode([$o,$q])),count($o),"/",count($q);')
ONE, GONE = json.loads(wp('echo json_encode([get_permalink(wc_get_product_id_by_sku("GOLD-AHMAD-DATE")),get_permalink(wc_get_product_id_by_sku("MEDAL-25TH"))]);'))
POST = wp('$i=wp_insert_post(["post_type"=>"post","post_status"=>"publish","post_title"=>"نوشته","post_name"=>"t8-post","post_content"=>"<h2>الف</h2>متن"]);echo get_permalink($i);')
PATHS = (POST, '/wp-sitemap-stories-1.xml', '/', '/shop/', '/shop/page/2/', '/stories/', '/museum/', '/qajar/', '/my-account/', '/cart/', '/about/', '/order-tracking/', ONE, GONE, '/wp-sitemap.xml')
def pages():
    def one(p): r = requests.get(p if p.startswith('http') else B + p); return r.status_code, 'critical error' in r.text or 'Fatal' in r.text
    with cf.ThreadPoolExecutor(4) as e: return list(e.map(one, PATHS))
base = pages(); fine = lambda: (lambda now: now == base or print('   ', [(p, a, b) for p, a, b in zip(PATHS, base, now) if a != b]))(pages())
log = lambda: [l for l in (open(H + '/site/wp-content/debug.log').read().splitlines() if os.path.exists(H + '/site/wp-content/debug.log') else []) if 'classicnav' in l]
titles = lambda: [re.search('<title>(.*?)</title>', requests.get(u).text).group(1) for u in (B + '/', B + '/shop/', ONE, GONE, B + '/museum/')]
wp('update_option("blog_public","1");'); v = ver(); t7 = titles(); s7 = snap(); ok(f'مرحله‌ی هفتم {v} باز است', v.startswith('2.0') and not any(x[1] for x in base), (v, base))
wp('$o=wc_create_order();$o->add_product(wc_get_product(wc_get_product_id_by_sku("GOLD-AHMAD-DATE")));$o->calculate_totals();$o->update_status("cn-pay");'); s7 = snap()
put(NEW, 'shop'); ok('فقط فروشگاه تازه: همه‌ی صفحه‌ها باز', fine(), pages()); put(NEW, 'theme'); put(NEW, 'zibal', 'security'); v = ver()
ok(f'ارتقا به {v}: کالا و سفارش دست نخورد، عنوان‌ها همان', v.startswith('2.1') and fine() and snap() == s7 and titles() == t7, (v, pages(), snap(), s7, titles(), t7)); ok('آرشیو و جدول‌ها بدون کار دستی آماده‌اند', requests.get(B + '/sold/').status_code == 200 and wp('global $wpdb;echo $wpdb->get_var("SHOW TABLES LIKE \'".cns_404_table()."\'");'))
ok('سایت تا معرفی دستی از گوگل پنهان است، حتی اگر قبلاً باز بوده', 'noindex' in requests.get(B + '/').headers.get('X-Robots-Tag', '')); wp('update_option(CNS_LIVE,cns_site_print());'); ok('بعد از معرفی دیده می‌شود', 'noindex' not in requests.get(B + '/').headers.get('X-Robots-Tag', '') + requests.get(B + '/').text)
hidden, base = base, pages(); ok('بعد از معرفی فقط نقشه‌ی سایت باز می‌شود و بقیه همان است', all(a == b or ('sitemap' in p and a[0] == 404 and b[0] == 200) for p, a, b in zip(PATHS, hidden, base)), list(zip(PATHS, hidden, base)))
sub = wp('cns_tree_due();$o=[];foreach(CNS_TREE_APPROVED as $k){$t=cns_category_by_key($k);$o[]=$t?$t->count:0;}echo json_encode([$o,get_option(CNS_TREE_DUE),get_term_link("qajar-coins","product_cat")]);'); ok('بعد از ارتقا چهار زیردسته ساخته شد و نشانی کالاها همان', min(json.loads(sub)[0]) >= 3 and json.loads(sub)[1] == [] and requests.get(ONE).status_code == 200, sub); PATHS += (json.loads(sub)[2],); base = pages()
wp('$i=wc_get_product_id_by_sku("GOLD-AHMAD-DATE");update_post_meta($i,"_cns_social_title","ماندگار");update_option("cns_seo",["templates"=>["product_title"=>"{نام} ویژه"]]);'); s8 = snap()
put(OLD, 'theme'); ok('میانه‌ی بازگشت، قالب قدیمی با فروشگاه تازه: باز', fine(), pages()); put(OLD, 'shop'); v = ver(); ok(f'بازگشت به {v}: همه‌ی صفحه‌ها باز، کالا و سفارش سر جا، عنوان‌ها همان', v.startswith('2.0') and fine() and snap() == s8 and titles() == t7, (v, pages(), titles()))
put(NEW, 'theme'); ok('ترتیب برعکس، قالب تازه با فروشگاه قدیمی: باز', fine(), pages()); put(NEW, 'shop'); ok('دوباره مرحله‌ی هشتم: تنظیم سئو مانده', fine() and wp('echo get_post_meta(wc_get_product_id_by_sku("GOLD-AHMAD-DATE"),"_cns_social_title",true);') == 'ماندگار' and 'ویژه' in requests.get(ONE).text); ok('هیچ خطای PHP از کد خود ما', not log(), log()[:3])
f = [n for n, c in res if not c]; print(len(res) - len(f), '/', len(res), f)
