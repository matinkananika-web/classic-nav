# پشتیبان رمزگذاری‌شده: درستی خود پشتیبان، ریشه‌ی اختلاف با سایت زنده، و برگرداندن کامل در یک نصب مستقل.
# هیچ جدولی کنار گذاشته نمی‌شود. MariaDB باید با log_bin و binlog_format=ROW روشن باشد.
#   T=yakh       سایت یخ‌زده: پشتیبان باید در همه‌ی جدول‌ها بایت‌به‌بایت با پایگاه داده یکی باشد.
#   T=zende      پشتیبان زیر بار: پشتیبان + نوشته‌های بعد از لحظه‌ی پشتیبان باید دقیقاً پایگاه داده‌ی زنده شود.
#   T=bazyabi    نصب تازه‌ی وردپرس با پوشه، پایگاه داده و کلیدهای دیگر: سفارش‌ها، کاربران، تنظیمات، موجودی و رسیدها.
from lib import *
import glob, shutil, zipfile
SHOP = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
CHK, BZ = 'cn_chk', 'cn_bazyabi'
HOME, PORT = '/srv/bazyabi', 8145
R = f'http://127.0.0.1:{PORT}'
MU = ST + '/sites/new/wp-content/mu-plugins/azmoon-snapshot.php'
php = lambda c: wp('wp_set_current_user(1);' + c)

def root(q, db=''):
    r = subprocess.run(['mysql', '-uroot', '-N', '-e', q] + ([db] if db else []), capture_output=True, text=True)
    assert not r.returncode, r.stderr
    return r.stdout.strip()

def sums(db):
    names = root(f"select table_name from information_schema.tables where table_schema='{db}' order by 1").split()
    return {l.split('\t')[0].split('.')[1]: l.split('\t')[1] for l in root('checksum table ' + ','.join(f'{db}.{t}' for t in names)).split('\n')}

def differ(a, b): return sorted(t for t in a.keys() | b.keys() if a.get(t) != b.get(t))

def load(file, db):
    subprocess.run(f"mysql -uroot -e 'drop database if exists {db}; create database {db} character set utf8mb4'; mysql -uroot {db} < {file}", shell=True, check=True)

def reset():
    root('reset master') # گزارش دودویی از اینجا تازه شروع می‌شود.
    subprocess.run(f'mysql -uroot cn_new < {ST}/s3.sql', shell=True, check=True)
    for k in ('sms', 'mail'): os.path.exists(f'/tmp/{k}-cn_new.jsonl') and os.unlink(f'/tmp/{k}-cn_new.jsonl')

def seed():
    """فروشگاهی با سفارش در همه‌ی وضعیت‌ها، رسید، مشتری، کارمند، تنظیم تغییرکرده و موجودی عوض‌شده."""
    d = wp('echo cncr_dir();')
    for f in glob.glob(d + '/*') + glob.glob(os.path.dirname(d) + '/backups/*') + glob.glob(ST + '/sites/new/wp-content/uploads/cn-receipts/order-[12]-*.*g'): os.unlink(f)
    for n, r in (('fin', 'cn_finance'), ('boss', 'administrator'), ('ord', 'cn_orders')): staff(n, r); enroll(n)
    for i in (1, 2, 3): wp(f'$i=wp_insert_user(["user_login"=>"moshtari{i}","user_pass"=>"Kharid-{i}-رمز","user_email"=>"moshtari{i}@example.test","role"=>"customer","first_name"=>"مشتری","last_name"=>"شماره {i} «گیومه» \' \\" % 🪙"]);cnl_claim_phone($i,"98912555000{i}");update_user_meta($i,"billing_address_1","تهران، کوچه‌ی {i}");')
    shutil.copy('/tmp/r.jpg', d + '/resid-a.jpg'); shutil.copy('/tmp/r.png', d + '/resid-b.png')
    for f in ('/resid-a.jpg', '/resid-b.png'): os.chmod(d + f, 0o600)
    php('''$skus=["COIN-REZA","COIN-AHMAD","COIN-NASER"];$to=["cn-stock","cn-pay","cn-review","processing","cn-shipped","completed","cancelled"];
        foreach(wc_get_products(["limit"=>-1,"sku"=>""]) as $p){}
        foreach($skus as $k){$p=wc_get_product(wc_get_product_id_by_sku($k));$p->set_manage_stock(true);$p->set_stock_quantity(9);$p->save();}
        foreach($to as $n=>$s){$c=get_user_by("login","moshtari".(1+$n%3));$o=wc_create_order(["status"=>"pending","customer_id"=>$c->ID]);$o->add_product(wc_get_product(wc_get_product_id_by_sku($skus[$n%3])),1+$n%2);
         $o->set_billing_first_name("مشتری");$o->set_billing_phone("0912555000".(1+$n%3));$o->set_billing_address_1("تهران\\\\شمال, 'پلاک' ۵\\n%s");$o->set_payment_method("cncr");$o->calculate_totals();$o->save();$o->update_status("cn-stock");
         if($s==="cancelled"||$s==="cn-pay")$o->update_status($s);
         elseif($s!=="cn-stock"){$o->update_status("cn-pay");$o=wc_get_order($o->get_id());$o->update_meta_data("_cncr_receipt",$n%2?"resid-b.png":"resid-a.jpg");$o->update_meta_data("_cncr_receipt_time",time());$o->save();$o->update_status("cn-review");
          if($s!=="cn-review"){$r=cns_confirm_payment($o,"واریز دیده شد");if(is_wp_error($r))echo $r->get_error_message();$o=wc_get_order($o->get_id());if($s!=="processing"){$o->update_meta_data("_cn_tracking","00123456");$o->save();$o->update_status("cn-ready");$o->update_status("cn-shipped");if($s==="completed")$o->update_status("completed");}}}
         $o->add_order_note("یادداشت آزمایشی ".$n);}
        $s=cns_options();$s["hours"]["cn-stock"]=31;$s["trust"]=["consult"=>["on"=>"yes","title"=>"مشاوره","text"=>"متن آزمایشی مدیر"]];update_option("cns_options",$s);
        cnl_save(["provider"=>"melipayamak","mp_user"=>"azmoon","mp_pass"=>cnl_seal("ramz-azmoon"),"api_key"=>cnl_seal("kelid-azmoon")]);
        update_option("cncr_azmoon",["a"=>"مقدار «تودرتو»","b"=>[1.5,true,null,"\\0 صفر"]]);''')

FACTS = r'''$o=[];foreach(wc_get_orders(["limit"=>-1,"orderby"=>"ID","order"=>"ASC","type"=>["shop_order","shop_order_refund"]]) as $x){$i=[];foreach($x->get_items() as $l)$i[]=[$l->get_name(),$l->get_product()?$l->get_product()->get_sku():"",$l->get_quantity(),$l->get_total()];
 $m=[];foreach($x->get_meta_data() as $d)$m[$d->key]=$d->value;ksort($m);$n=array_map(fn($a)=>[$a->content,$a->added_by,(string)$a->date_created],wc_get_order_notes(["order_id"=>$x->get_id()]));
 $o["orders"][$x->get_id()]=[$x->get_status(),$x->get_total(),$x->get_customer_id(),$x->get_payment_method(),$x->get_address("billing"),(string)$x->get_date_created(),(string)$x->get_date_paid(),(string)$x->get_transaction_id(),$i,$m,$n];}
foreach(get_users(["orderby"=>"ID"]) as $u){$m=get_user_meta($u->ID);unset($m["session_tokens"]);ksort($m);$o["users"][$u->ID]=[$u->user_login,$u->user_email,$u->user_pass,$u->roles,cnl_phone_of($u->ID),$m];}
global $wpdb;foreach($wpdb->get_results("SELECT option_name n,option_value v FROM $wpdb->options WHERE option_name NOT LIKE '%\_transient\_%' ORDER BY 1") as $r)$o["options"][$r->n]=$r->v;
foreach(wc_get_products(["limit"=>-1,"status"=>"any","orderby"=>"ID","order"=>"ASC"]) as $p)$o["stock"][$p->get_sku()?:$p->get_id()]=[$p->get_name(),$p->get_price(),$p->get_manage_stock(),$p->get_stock_quantity(),$p->get_stock_status(),(bool)$p->get_meta("_cn_stock_confirmed")];
foreach($wpdb->get_results("SELECT product_id,price,archive FROM ".cns_index_table("items")." ORDER BY 1",ARRAY_N) as $r)$o["index"][$r[0]]=$r;
foreach(glob(cncr_dir()."/*") as $f)$o["receipts"][basename($f)]=[hash_file("sha256",$f),substr(sprintf("%o",fileperms($f)),-3)];
echo json_encode($o,JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR);'''

def yakh():
    reset(); seed()
    # دو ارتباط جدا: یکی همه‌ی نوشتن‌ها را قفل می‌کند، دیگری همان تابع واقعی پشتیبان را اجرا می‌کند.
    out = wp('''$k=mysqli_connect(DB_HOST,DB_USER,DB_PASSWORD,DB_NAME);$k->query("FLUSH TABLES WITH READ LOCK");$ok=cncr_dump_db("/tmp/yakh.sql");
        $o=[];foreach($GLOBALS["wpdb"]->get_col("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE()") as $t){$r=$k->query("CHECKSUM TABLE `$t`")->fetch_row();$o[$t]=$r[1];}$k->query("UNLOCK TABLES");echo json_encode([$ok,$o]);''')
    good, live = json.loads(out); load('/tmp/yakh.sql', CHK); back = sums(CHK)
    ok(f'یخ‌زده: پشتیبان هر {len(live)} جدول را بایت‌به‌بایت مثل اصل برگرداند، بدون هیچ استثنا', good and len(live) > 50 and not differ(live, back), differ(live, back))
    keys = lambda db: root(f"select table_name,index_name,seq_in_index,column_name,non_unique from information_schema.statistics where table_schema='{db}' order by 1,2,3")
    cols = lambda db: root(f"select table_name,ordinal_position,column_name,column_type,is_nullable,ifnull(column_default,'-'),extra,ifnull(collation_name,'-') from information_schema.columns where table_schema='{db}' order by 1,2")
    ok('یخ‌زده: ساختار همه‌ی ستون‌ها و کلیدها هم یکی است', keys('cn_new') == keys(CHK) and cols('cn_new') == cols(CHK))
    kinds = root("select distinct engine from information_schema.tables where table_schema='cn_new'"); ok('یخ‌زده: همه‌ی جدول‌ها InnoDB هستند، پس عکس لحظه‌ای برای همه درست است', kinds == 'InnoDB', kinds)
    os.unlink('/tmp/yakh.sql'); root(f'drop database {CHK}')

def web_backup():
    """پشتیبان را مثل مدیر، از راه پیشخوان می‌سازد. لحظه‌ی دقیق عکس پایگاه داده از خود ارتباط پشتیبان ثبت می‌شود."""
    open(MU, 'w').write('''<?php add_filter('query',function($q){if('COMMIT'===$q&&($_POST['action']??'')==='cncr_backup'){$l=$GLOBALS['wpdb']->dbh;$o=[];$r=$l->query("SHOW STATUS LIKE 'binlog_snapshot%'");while($x=$r->fetch_row())$o[]=$x[1];$r->free();file_put_contents('/tmp/snapshot.json',json_encode([$o,microtime(true)]));}return $q;});''')
    time.sleep(2.2)
    try:
        s = full('boss')[0]; page = s.get(B + '/wp-admin/admin.php?page=cncr-storage').text
        nonce = re.search(r'value="cncr_backup">.*?name="_wpnonce" value="(\w+)"', page, re.S).group(1)
        yield s; t = s.post(B + '/wp-admin/admin-post.php', data={'action': 'cncr_backup', '_wpnonce': nonce}).text
    finally: os.unlink(MU)
    yield re.search(r'id="cncr-pass"[^>]*>([^<]+)<', t).group(1), glob.glob(os.path.dirname(wp('echo cncr_dir();')) + '/backups/poshtiban-*.zip')[-1], json.load(open('/tmp/snapshot.json'))[0]

def unpack(file, password, to):
    shutil.rmtree(to, ignore_errors=True); os.makedirs(to, 0o700)
    for a in (['-p' + password, '-o' + to, file], ['-o' + to + '/in', to + '/poshtiban.zip']): assert not subprocess.run(['7z', 'x', '-y', *a], capture_output=True).returncode
    return to + '/in'

def zende():
    reset(); seed(); b = web_backup(); next(b)
    stop = '/tmp/zende.stop'; os.path.exists(stop) and os.unlink(stop)
    busy = [subprocess.Popen([ST + '/wp', 'new', 'eval', c], stdout=subprocess.DEVNULL) for c in (
        f'while(!file_exists("{stop}")){{update_option("azmoon_tick",microtime(true));update_user_meta(1,"azmoon",microtime(true));do_action("classicnav_audit","azmoon",["note"=>"x"]);usleep(3000);}}',
        f'while(!file_exists("{stop}")){{$o=wc_create_order(["status"=>"pending"]);$o->add_product(wc_get_product(wc_get_product_id_by_sku("COIN-REZA")),1);$o->set_payment_method("cncr");$o->calculate_totals();$o->save();$o->update_status("cn-stock");$o->update_status("cancelled");}}')]
    time.sleep(3)
    pool = cf.ThreadPoolExecutor(3); visits = [pool.submit(lambda: [requests.Session().post(B + '/?wc-ajax=cn_bag', data={'op': 'add', 'id': 'COIN-AHMAD'}) for _ in range(6)]) for _ in range(3)]
    password, file, (log_file, pos) = next(b); [v.result() for v in visits]; open(stop, 'w').close(); [p.wait() for p in busy]; time.sleep(1)
    where = unpack(file, password, '/tmp/zende'); load(where + '/database.sql', CHK)
    live = sums('cn_new'); first = differ(live, sums(CHK)); print('  جدول‌هایی که با سایت زنده فرق دارند:', first)
    logs = [f for f in sorted(glob.glob('/var/lib/mysql/azmoon-bin.0*')) if os.path.basename(f) >= log_file]
    cmd = ['mysqlbinlog', '--database=cn_new', f'--start-position={pos}']
    text = subprocess.run(cmd + ['--base64-output=DECODE-ROWS', '-v'] + logs, capture_output=True, text=True, errors='replace').stdout
    wrote = {}
    for kind, t in re.findall(r'^### (INSERT INTO|UPDATE|DELETE FROM) `cn_new`\.`(\w+)`', text, re.M): wrote[t] = wrote.get(t, 0) + 1
    other = re.findall(r'^(?:truncate|alter|create|drop)\b.*', text, re.M | re.I); print('  ردیف‌های نوشته‌شده بعد از لحظه‌ی پشتیبان:', wrote, other[:3])
    ok('زیر بار: سایت هنگام پشتیبان واقعاً می‌نوشت (وگرنه این آزمون چیزی نمی‌گوید)', {'wp_options', 'wp_wc_orders', 'wp_woocommerce_sessions', 'wp_cnsec_log', 'wp_postmeta'} <= set(wrote) and len(first) > 5, (first, wrote))
    ok('زیر بار: هر جدولی که فرق دارد، بعد از لحظه‌ی پشتیبان نوشته شده است', set(first) <= set(wrote), set(first) - set(wrote))
    replay = subprocess.run(' '.join(cmd + [f"--rewrite-db='cn_new->{CHK}'"] + logs) + ' > /tmp/replay.sql && mysql -uroot < /tmp/replay.sql', shell=True, capture_output=True, text=True); assert not replay.returncode, replay.stderr
    last = differ(live, sums(CHK)); ok(f'زیر بار: پشتیبان + همان نوشته‌ها = پایگاه داده‌ی زنده، در هر {len(live)} جدول و بدون استثنا', not last, last)
    shutil.rmtree('/tmp/zende'); root(f'drop database {CHK}'); os.unlink(file)

def aram():
    """همان حالتی که آزمون قدیمی خطا می‌داد: فقط یک مدیر، بدون بار. ردیف‌به‌ردیف نشان می‌دهد چه چیزی بعد از لحظه‌ی پشتیبان نوشته شد."""
    reset(); seed(); b = web_backup(); next(b); password, file, (log_file, pos) = next(b); live = sums('cn_new')
    where = unpack(file, password, '/tmp/aram'); load(where + '/database.sql', CHK); d = differ(live, sums(CHK)); print('  فرق‌ها:', d)
    for t, key, val in (('wp_options', 'option_name', 'option_value'), ('wp_cnsec_log', 'id', 'event'), ('wp_woocommerce_sessions', 'session_key', 'session_value'), ('wp_usermeta', 'umeta_id', 'meta_key')):
        for l in root(f"select * from (select l.{key}, if(c.{key} is null,'ردیف تازه','ردیف عوض‌شده') w, left(l.{val},60) v from cn_new.{t} l left join {CHK}.{t} c on c.{key}=l.{key} where not (l.{val} <=> c.{val}) union select c.{key},'ردیف پاک‌شده',left(c.{val},60) from {CHK}.{t} c left join cn_new.{t} l on l.{key}=c.{key} where l.{key} is null) x limit 12").split('\n'): l and print('   ', t, '|', l.replace('\t', ' | ')[:170])
    logs = [f for f in sorted(glob.glob('/var/lib/mysql/azmoon-bin.0*')) if os.path.basename(f) >= log_file]
    replay = subprocess.run(f"mysqlbinlog --database=cn_new --start-position={pos} --rewrite-db='cn_new->{CHK}' {' '.join(logs)} > /tmp/replay.sql && mysql -uroot < /tmp/replay.sql", shell=True, capture_output=True, text=True); assert not replay.returncode, replay.stderr
    last = differ(live, sums(CHK)); ok('آرام: پشتیبان + نوشته‌های خود همان درخواست = پایگاه داده‌ی زنده، بدون استثنا', not last, last); shutil.rmtree('/tmp/aram'); root(f'drop database {CHK}'); os.unlink(file)

def rwp(code, *extra):
    """همان wp، روی نصب بازیابی‌شده و با کاربری که به پوشه‌های سایت اصلی دسترسی ندارد؛ مثل هاست دیگر."""
    r = subprocess.run(['runuser', '-u', 'nobody', '--', 'php', '-d', 'memory_limit=512M', '-d', 'error_reporting=0', '/srv/bazyabi/wp-cli.phar', f'--path={HOME}/site', *(extra or ('eval', code))], capture_output=True, text=True, cwd=HOME, env={**os.environ, 'HOME': HOME})
    if r.returncode: print('WPERR', r.stderr[-400:], r.stdout[-300:])
    return r.stdout.strip()

def install():
    """نصب تازه: وردپرس و ووکامرس خام، قالب و افزونه‌ها از همین نسخه، کلیدهای تازه، پایگاه داده‌ی تازه."""
    subprocess.run(['pkill', '-f', f'127.0.0.1:{PORT}'])
    shutil.rmtree(HOME, ignore_errors=True); os.makedirs(HOME + '/tmp')
    subprocess.run(['unzip', '-q', ST + '/dl/wp.zip', '-d', HOME + '/tmp'], check=True); os.rename(HOME + '/tmp/wordpress', HOME + '/site')
    subprocess.run(['unzip', '-q', ST + '/dl/wc.zip', '-d', HOME + '/site/wp-content/plugins'], check=True)
    c = HOME + '/site/wp-content'; os.makedirs(c + '/mu-plugins')
    for p in ('shop', 'card-receipt', 'import', 'login', 'security'): shutil.copytree(f'{SHOP}/classicnav-{p}', f'{c}/plugins/classicnav-{p}')
    for p in ('two-factor', 'classicnav-setup'): shutil.copytree(f'{ST}/sites/new/wp-content/plugins/{p}', f'{c}/plugins/{p}')
    shutil.copytree(f'{SHOP}/classicnav', c + '/themes/classicnav'); shutil.copy(ST + '/sites/new/wp-content/mu-plugins/mock.php', c + '/mu-plugins/')
    os.path.isdir(ST + '/sites/new/wp-content/languages') and shutil.copytree(ST + '/sites/new/wp-content/languages', c + '/languages', dirs_exist_ok=True)
    shutil.copy(ST + '/dl/wp-cli.phar', HOME); subprocess.run(['chown', '-R', 'nobody:nogroup', HOME]); os.chmod(HOME, 0o755)
    root(f"drop database if exists {BZ}; create database {BZ} character set utf8mb4; create user if not exists 'bz'@'127.0.0.1' identified by 'bz'; grant all on {BZ}.* to 'bz'@'127.0.0.1'")
    rwp('', 'config', 'create', f'--dbname={BZ}', '--dbuser=bz', '--dbpass=bz', '--dbhost=127.0.0.1', '--skip-check', '--quiet')
    for k, v in (('WP_HTTP_BLOCK_EXTERNAL', 'true'), ('DISABLE_WP_CRON', 'true'), ('WP_DEBUG', 'true'), ('WP_DEBUG_LOG', 'true'), ('WP_DEBUG_DISPLAY', 'false')): rwp('', 'config', 'set', k, v, '--raw', '--quiet')
    rwp('', 'core', 'install', f'--url={R}', '--title=خالی', '--admin_user=kas', '--admin_password=digar', '--admin_email=x@example.test', '--skip-email', '--quiet')
    return rwp('echo get_option("blogname"),count(get_users());')

def bazyabi():
    import lib
    # کارهای پس‌زمینه‌ی خود ووکامرس روی سایت مبدأ خاموش می‌شود تا هر تغییری در آن فقط از بازیابی باشد.
    quiet = MU.replace('snapshot', 'quiet'); open(quiet, 'w').write("<?php add_filter('action_scheduler_allow_async_request_runner','__return_false');"); time.sleep(2.2)
    reset(); seed(); b = web_backup(); next(b); password, file, _ = next(b)
    time.sleep(2); src = json.loads(wp(FACTS)); before = sums('cn_new'); print('  در پشتیبان:', {k: len(v) for k, v in src.items()})
    ok('مستقل: داده‌ی آزمون کامل است (سفارش در ۷ وضعیت، ۲ رسید)', len({x[0] for x in src['orders'].values()}) == 7 and set(src['receipts']) == {'resid-a.jpg', 'resid-b.png'}, [x[0] for x in src['orders'].values()])
    ok('مستقل: نصب تازه از سایت اصلی چیزی ندارد', install() == 'خالی1')
    # ۱) پایگاه داده  ۲) نشانی سایت  ۳) رسیدها از راه همان دکمه‌ی پیشخوان
    where = unpack(file, password, '/tmp/bz'); subprocess.run(f"mysql -h127.0.0.1 -ubz -pbz {BZ} < {where}/database.sql", shell=True, check=True)
    fresh = sums(BZ); same = [t for t in before if before[t] == fresh.get(t)]; print(f'  بلافاصله بعد از برگرداندن، {len(same)} از {len(before)} جدول با سایت زنده یکی است؛ بقیه:', sorted(set(before) - set(same)))
    rwp('', 'search-replace', B, R, '--all-tables', '--quiet'); rwp('', 'search-replace', B.replace('/', '\\/'), R.replace('/', '\\/'), '--all-tables', '--quiet')
    place = rwp('echo cncr_dir();'); ok('مستقل: پوشه‌ی خصوصی رسیدها روی هاست تازه خودش پیدا شد، نه پوشه‌ی هاست قبلی', place == HOME + '/classicnav-private/receipts', place)
    bak = os.path.dirname(place) + '/backups'; rwp('cncr_backup_dir();'); shutil.copy(file, bak); subprocess.run(['chown', '-R', 'nobody:nogroup', bak])
    shutil.copy('/home/user/stage5/router.php', HOME)
    subprocess.Popen(['runuser', '-u', 'nobody', '--', 'env', 'PHP_CLI_SERVER_WORKERS=4', 'php', '-d', 'memory_limit=512M', '-S', f'127.0.0.1:{PORT}', '-t', HOME + '/site', HOME + '/router.php'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, start_new_session=True)
    time.sleep(2); keep = (lib.B, lib.wp, lib.sql, lib.lines, lib.AJ)
    lib.B, lib.AJ, lib.wp, lib.sql = R, R + '/wp-admin/admin-ajax.php', rwp, lambda q: root(q, BZ); lib.lines = lambda k: [json.loads(l) for l in open(f'/tmp/{k}-{BZ}.jsonl')] if os.path.exists(f'/tmp/{k}-{BZ}.jsonl') else []
    os.path.exists(f'/tmp/mail-{BZ}.jsonl') and os.unlink(f'/tmp/mail-{BZ}.jsonl')
    try:
        got = json.loads(rwp(FACTS)); near = lambda x: json.loads(json.dumps(x, ensure_ascii=False).replace(B, R).replace(B.replace('/', '\\\\/'), R.replace('/', '\\\\/')))
        for k, name in (('orders', 'سفارش: وضعیت، مبلغ، ردیف‌ها، نشانی، داده‌های جانبی و یادداشت‌ها'), ('stock', 'کالا: قیمت، تعداد، وضعیت موجودی و تأیید شمارش'), ('index', 'ردیف فهرست جست‌وجو')):
            bad = [i for i in src[k].keys() | got[k].keys() if near(src[k].get(i)) != got[k].get(i)]; ok(f'مستقل: {len(src[k])} {name} یکی است', not bad, [(i, src[k].get(i), got[k].get(i)) for i in bad[:2]])
        bad = [i for i in src['users'].keys() | got['users'].keys() if near(src['users'].get(i)) != got['users'].get(i)]; ok(f"مستقل: {len(src['users'])} کاربر: رمز (رمزشده)، نقش، موبایل و همه‌ی مشخصات یکی است", not bad, [(i, src['users'].get(i), got['users'].get(i)) for i in bad[:2]])
        bad = sorted(i for i in src['options'].keys() | got['options'].keys() if near(src['options'].get(i)) != got['options'].get(i)); print('  تنظیم‌هایی که فرق دارند:', bad)
        ok(f"مستقل: {len(src['options'])} تنظیم یکی است، جز نشان آخرین پشتیبان (بعد از لحظه‌ی پشتیبان نوشته می‌شود) و نشانی پوشه‌ی خصوصی", set(bad) <= {'cncr_backup', 'cncr_dir'}, bad)
        boss, r = full('boss'); page = boss.get(R + '/wp-admin/admin.php?page=cncr-storage').text; ok('مستقل: مدیر با همان رمز و همان کد دومرحله‌ای وارد شد', 'cncr_restore' in page, r.url)
        nonce = re.search(r'value="cncr_restore">.*?name="_wpnonce" value="(\w+)"', page, re.S).group(1); boss.post(R + '/wp-admin/admin-post.php', data={'action': 'cncr_restore', '_wpnonce': nonce, 'file': os.path.basename(file), 'password': password})
        got = json.loads(rwp(FACTS)); ok('مستقل: هر دو رسید بایت‌به‌بایت و با دسترسی ۶۰۰ برگشت', got.get('receipts') == src['receipts'], got.get('receipts'))
        oid = next(i for i, x in src['orders'].items() if x[0] == 'cn-review'); name = src['orders'][oid][9]['_cncr_receipt']; fin = full('fin')[0]
        h = fin.get(R + f'/wp-admin/admin.php?page=wc-orders&action=edit&id={oid}').text; link = re.search(r'(?:href|src)="([^"]*cncr_view[^"]*)"', h); link = html.unescape(link.group(1)) if link else ''
        ok('مستقل: مسئول مالی رسید را در صفحه‌ی سفارش می‌بیند و غریبه نمی‌بیند', link and hashlib.sha256(fin.get(link).content).hexdigest() == src['receipts'][name][0] and requests.get(link).status_code == 403, link)
        c = lib.login('email', 'moshtari1@example.test'); mine = c.get(R + '/my-account/orders/').text; own = [i for i, x in src['orders'].items() if x[2] and src['users'][str(x[2])][0] == 'moshtari1']
        ok(f'مستقل: مشتری با کد ایمیل وارد شد و فقط {len(own)} سفارش خودش را دید', all(f'view-order/{i}/' in mine for i in own) and not any(f'view-order/{i}/' in mine for i in src['orders'] if i not in own))
        for i in (1, 2): ok(f'مستقل: رمز قبلی مشتری {i} هنوز درست است', rwp(f'echo wp_authenticate("moshtari{i}","Kharid-{i}-رمز") instanceof WP_User?1:0;') == '1')
        k = 'COIN-AHMAD'; n = lambda: int(rwp(f'echo (int)wc_get_product(wc_get_product_id_by_sku("{k}"))->get_stock_quantity();')); was = n(); new, _ = lib.order(c, k); ok('مستقل: سفارش تازه ثبت شد، شماره‌اش تکراری نیست و موجودی یک عدد کم شد', int(new) > max(map(int, src['orders'])) and n() == was - 1, (new, was, n()))
        r = rwp(f'wp_set_current_user({[i for i, x in src["users"].items() if x[0] == "fin"][0]});$r=cns_confirm_payment(wc_get_order({oid}),"بعد از بازیابی دیده شد");echo is_wp_error($r)?$r->get_error_message():wc_get_order({oid})->get_status();'); ok('مستقل: پرداخت سفارش برگشته، تأیید شد', r == 'processing', r)
        seal = rwp('echo cnl_open(cnl_settings()["mp_pass"])===""?"خالی":"باز";'); ok('مستقل: رمز پنل پیامک با کلیدهای تازه‌ی wp-config خوانا نیست (باید دوباره وارد شود)', seal == 'خالی', seal)
        old = re.search(r"'SECURE_AUTH_KEY',\s*'(.*)' \);\n", open(ST + '/sites/new/wp-config.php').read()).group(1), re.search(r"'SECURE_AUTH_SALT',\s*'(.*)' \);\n", open(ST + '/sites/new/wp-config.php').read()).group(1)
        for a, v in zip(('SECURE_AUTH_KEY', 'SECURE_AUTH_SALT'), old): rwp('', 'config', 'set', a, v, '--quiet')
        ok('مستقل: با کلیدهای همان wp-config قبلی، رمز پنل هم برگشت', rwp('echo cnl_open(cnl_settings()["mp_pass"]);') == 'ramz-azmoon')
        pages = {u: requests.get(R + u) for u in ('/', '/shop/', f'/?p={rwp("echo wc_get_product_id_by_sku(\"COIN-REZA\");")}', '/cart/', '/my-account/')}; ok('مستقل: صفحه‌ی اصلی، ویترین، کالا، سبد و حساب باز می‌شوند و نشانی سایت قبلی در آن‌ها نیست', all(p.status_code == 200 and B not in p.text for p in pages.values()), {u: (p.status_code, B in p.text) for u, p in pages.items()})
        photos = set(re.findall(R + r'/wp-content/uploads/[^"\s]+?\.(?:webp|jpe?g|png)', pages['/shop/'].text)); gone = [u for u in photos if requests.head(u).status_code != 200]; print(f'  عکس کالا در این پشتیبان نیست: {len(gone)} از {len(photos)} نشانی باز نشد')
        shutil.copytree(ST + '/sites/new/wp-content/uploads', HOME + '/site/wp-content/uploads', dirs_exist_ok=True); subprocess.run(['chown', '-R', 'nobody:nogroup', HOME + '/site/wp-content/uploads']); gone = [u for u in photos if requests.head(u).status_code != 200]; ok(f'مستقل: با برگرداندن پوشه‌ی عکس‌ها از پشتیبان هاست، هر {len(photos)} نشانی عکس باز شد', photos and not gone, gone[:3])
        logf = HOME + '/site/wp-content/debug.log'; errs = [l for l in open(logf, errors='replace')] if os.path.exists(logf) else []; errs = [l for l in errs if 'PHP' in l and 'WordPress.org' not in l]; ok('مستقل: خطای PHP ثبت نشد', not errs, errs[:3])
    finally:
        lib.B, lib.wp, lib.sql, lib.lines, lib.AJ = keep; subprocess.run(['pkill', '-f', f'127.0.0.1:{PORT}'])
    ok('مستقل: سایت مبدأ در تمام این مدت دست نخورد', not differ(before, sums('cn_new')), differ(before, sums('cn_new'))); os.unlink(quiet); shutil.rmtree('/tmp/bz'); os.unlink(file)

for g in (os.environ.get('T') or 'yakh,aram,zende,bazyabi').split(','): print('==', g, flush=True); globals()[g]()
reset(); done()
