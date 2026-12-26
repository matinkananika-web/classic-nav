# مرحله‌ی ششم ← مرحله‌ی هفتم ← بازگشت ← دوباره مرحله‌ی هفتم، روی نصب مستقل و فقط با فایل‌های zip.
#   bash yekja.sh فایل‌های‌مرحله‌ی‌۶ raft 8156 ; python3 test_rollback7.py /srv/raft http://127.0.0.1:8156 cn_raft پوشه‌ی‌نصب پوشه‌ی‌بازگشت
import concurrent.futures as cf, html, json, re, subprocess, sys
import requests
H, B, DB, NEW, OLD = sys.argv[1:6]
res = []
def ok(n, c, x=''): res.append((n, bool(c))); print('✓' if c else '✗ FAIL', n, '' if c else str(x)[:500], flush=True)
def run(*a): return subprocess.run([H + '/wp', *a], capture_output=True, text=True)
def wp(php):
    r = run('eval', 'wp_set_current_user(1);' + php); assert r.returncode == 0, r.stderr[-400:] + r.stdout[-300:]; return r.stdout.strip()
def put(d, names):
    for n in names:
        subprocess.run(f'cp {d}/classicnav-{n}.zip {H}/zip/ && chown nobody {H}/zip/*.zip', shell=True, check=True)
        r = run('theme' if n == 'theme' else 'plugin', 'install', f'{H}/zip/classicnav-{n}.zip', '--force', *(['--activate'] if n != 'theme' else [])); assert r.returncode == 0, r.stderr
    requests.get(B + '/'); requests.get(B + '/wp-login.php')
ver = lambda: wp('$t=wp_get_theme("classicnav");$t->cache_delete();echo CNS_VERSION,"/",wp_get_theme("classicnav")->get("Version");')
snap = lambda: wp('$o=[];foreach(wc_get_products(["limit"=>-1,"orderby"=>"ID"]) as $p)$o[]=[$p->get_id(),$p->get_name(),$p->get_regular_price(),$p->get_stock_quantity(),$p->get_image_id(),$p->get_meta("_cn_stock_confirmed"),cns_status($p)];echo json_encode($o);')
orders = lambda: json.loads(wp('$o=[];foreach(wc_get_orders(["limit"=>-1,"type"=>"shop_order","status"=>array_keys(wc_get_order_statuses())]) as $x)$o[$x->get_id()]=[$x->get_status(),$x->get_total(),$x->get_payment_method()];echo json_encode((object)$o);'))
PATHS = ('/', '/shop/', '/stories/', '/guide/', '/my-account/', '/cart/', '/about/', '/contact/')
def pages():
    with cf.ThreadPoolExecutor(4) as e: return [r.status_code for r in e.map(lambda p: requests.get(B + p), PATHS)]
def buy(sku, way='cncr'):
    s = requests.Session(); s.post(B + '/?wc-ajax=cn_bag', data={'op': 'add', 'id': sku.lower()}); h = s.get(B + '/checkout/').text
    f = {m[0]: html.unescape(m[1]) for m in re.findall(r'<input type="hidden"[^>]*name="([^"]+)" value="([^"]*)"', h)}
    f |= dict(billing_first_name='آزمون', billing_last_name='بازگشت', billing_country='IR', billing_state='ESF', billing_city='کاشان', billing_address_1='خیابان نمونه، پلاک ۱', billing_plaque='۱', billing_postcode='1234567890', billing_phone='09120000055', payment_method=way)
    n = re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"', h); r = s.post(B + '/?wc-ajax=checkout', data={**f, 'woocommerce-process-checkout-nonce': n.group(1) if n else ''})
    r = r.json(); assert r['result'] == 'success', r; return s, r.get('order_id') or int(re.search(r'order-received/(\d+)|order_id=(\d+)', r['redirect']).group(1)), r['redirect']
st = lambda o: wp(f'echo wc_get_order({o})->get_status();')
to = lambda o, *s: [wp(f'wc_get_order({o})->update_status("{x}");') for x in s]
pay = lambda o: wp(f'$r=cns_confirm_payment(wc_get_order({o}),"واریز دیده شد");echo is_wp_error($r)?$r->get_error_message():"ok";')
sees = lambda s, o, word: word in s.get(wp(f'echo wc_get_order({o})->get_checkout_order_received_url();')).text

wp('$o=cns_options();$o["open_customer"]=$o["open_ip"]=$o["noshow"]=0;update_option("cns_options",$o);')
# ---- مرحله‌ی ششم با کالای خریدنی و سه سفارش باز
SK = json.loads(wp('$o=[];foreach(array_slice(wc_get_products(["limit"=>-1,"meta_key"=>"_cn_status","meta_value"=>"buyable"]),0,10) as $p){$p->set_manage_stock(true);$p->set_stock_quantity(1);$p->update_meta_data("_cn_stock_confirmed","yes");$p->save();$o[]=$p->get_sku();}echo json_encode($o);'))
v6 = ver(); ok(f'مرحله‌ی ششم {v6} باز است', pages() == [200] * 8 and v6.startswith('1.9'), v6)
s1, o1, _ = buy(SK[0]); s2, o2, _ = buy(SK[1]); s3, o3, _ = buy(SK[2]); to(o2, 'cn-pay'); to(o3, 'cn-pay'); pay(o3)
ok('سه سفارش قدیمی: منتظر موجودی، منتظر پرداخت، پرداخت‌شده', (st(o1), st(o2), st(o3)) == ('cn-stock', 'cn-pay', 'processing'), (st(o1), st(o2), st(o3)))
p6, r6 = snap(), orders(); ok('شماره‌گذاری: پایگاه داده سه سفارش دارد', len(r6) == 3, r6)

# ---- میانه‌ی ارتقا: تا همه‌ی فایل‌ها عوض نشده هم سایت بسته نمی‌شود
put(NEW, ['shop']); ok('فقط افزونه‌ی فروشگاه تازه است: همه‌ی صفحه‌ها باز', pages() == [200] * 8, pages())
put(NEW, ['theme']); ok('فروشگاه و قالب تازه، کارت به کارت قدیمی: همه‌ی صفحه‌ها باز', pages() == [200] * 8, pages())
put(NEW, ['card-receipt', 'login', 'security', 'zibal', 'invoice']); v7 = ver()
wp('update_option("woocommerce_cnzb_settings",["enabled"=>"yes","mode"=>"test","title"=>"پرداخت آنلاین"]);')
ok(f'ارتقا به {v7}: کالا، موجودی و سفارش دست نخورد', v7.startswith('2.0') and pages() == [200] * 8 and snap() == p6 and orders() == r6, (v7, orders(), r6))
to(o1, 'cn-pay'); ok('سفارش قدیمیِ منتظر موجودی گیر نکرد و خریدارش کارت را می‌بیند', st(o1) == 'cn-pay' and sees(s1, o1, '6037'), st(o1))
ok('سفارش قدیمیِ منتظر پرداخت مهلت قبلی‌اش را دارد و ناگهان لغو نمی‌شود', wp(f'do_action("cns_deadlines_tick");$o=wc_get_order({o2});echo $o->get_status(),"|",cns_due($o)>time()+3600?1:0;') == 'cn-pay|1', wp(f'$o=wc_get_order({o2});echo $o->get_status(),"|",cns_due($o)-time();'))

# ---- سفارش‌های مرحله‌ی هفتم: کارت به کارت، آنلاین موفق تا آماده‌سازی، آنلاین نیمه‌کاره
s4, o4, _ = buy(SK[3]); s5, o5, go5 = buy(SK[4], 'cnzb'); s6, o6, go6 = buy(SK[5], 'cnzb')
wp(f'$o=wc_get_order({o5});$o->payment_complete("990011");'); to(o5, 'cn-prep')
ok('سفارش تازه بی‌نیاز از تأیید موجودی', st(o4) == 'cn-pay' and st(o5) == 'cn-prep', (st(o4), st(o5), st(o6))); p7, r7 = snap(), orders(); fac = wp(f'echo json_encode(wc_get_order({o5})->get_meta("_cnf"));')

# ---- بازگشت با بسته‌ی مرحله‌ی ششم، بدون دست زدن به پایگاه داده؛ درگاه و فاکتور هم روشن مانده‌اند
put(OLD, ['shop']); ok('میانه‌ی بازگشت، فقط فروشگاه قدیمی: همه‌ی صفحه‌ها باز', pages() == [200] * 8, pages())
put(OLD, ['theme', 'card-receipt']); ok(f'بازگشت به {ver()}: همه‌ی صفحه‌ها باز', ver().startswith('1.9') and pages() == [200] * 8, (ver(), pages()))
ok('بازگشت: هیچ سفارشی از فهرست گم نشد، حتی «در حال آماده‌سازی»', orders() == r7 and wp('echo wc_get_order_statuses()["wc-cn-prep"]??"-";') == 'در حال آماده‌سازی', (orders(), r7))
ok('بازگشت: کالا و موجودی دست نخورد', snap() == p7); ok('بازگشت: سفارش پرداخت‌شده هنوز پرداخت‌شده است', wp(f'echo (int)wc_get_order({o5})->is_paid();') == '1')
s7, o7, _ = buy(SK[6]); ok('بازگشت: خرید به روش مرحله‌ی ششم کار می‌کند', st(o7) == 'cn-stock' and sees(s7, o7, 'تأیید موجودی'), st(o7))
to(o5, 'cn-ready', 'cn-shipped'); ok('بازگشت: سفارش مرحله‌ی هفتم تا ارسال جلو می‌رود', st(o5) == 'cn-shipped', st(o5))
p8, r8 = snap(), orders()

# ---- دوباره مرحله‌ی هفتم
put(NEW, ['shop', 'theme', 'card-receipt']); ok('ارتقای دوباره: نسخه، کالا و همه‌ی سفارش‌ها سر جایشان', ver() == v7 and pages() == [200] * 8 and snap() == p8 and orders() == r8, (ver(), orders(), r8))
ok('ارتقای دوباره: شماره‌ی فاکتور همان قبلی است', fac not in ('', '""') and wp(f'echo json_encode(wc_get_order({o5})->get_meta("_cnf"));') == fac, fac)
log = H + '/site/wp-content/debug.log'
try: bad = [l for l in open(log, errors='replace') if re.search(r'PHP (Fatal|Parse|Warning|Notice|Deprecated)', l) and 'WordPress.org' not in l]
except FileNotFoundError: bad = []
ok('هیچ خطا یا هشدار PHP ثبت نشد', not bad, bad[:4])
f = [n for n, c in res if not c]; print(len(res) - len(f), '/', len(res), f)
