# به‌روزرسانی از نسخه‌ی قبل به نسخه‌ی تازه (مرحله‌ی سوم یا چهارم)، برگشت با همان فایل‌های zip، به‌روزرسانی دوباره و بازگردانی کامل از پشتیبان
# python3 test_rollback3.py پوشه‌ی‌نصب پوشه‌ی‌بازگشت   (هر کدام classicnav-shop.zip و classicnav-theme.zip دارد)
from lib import *
NEW,OLD=sys.argv[1:3]; C=ST+'/sites/new/wp-content'; BK='/tmp/cn-backup3'; DB=re.search(r"'(cn_\w+)'",open(os.path.dirname(os.path.abspath(__file__))+'/lib.py').read())[1]
run=lambda *a: subprocess.run([ST+'/wp','new',*a],capture_output=True,text=True); sh=lambda c: subprocess.run(c,shell=True,check=True)
def admin(): return wp('''$u=get_users(['role'=>'administrator','number'=>1])[0]; update_user_meta($u->ID,'_two_factor_totp_key','JBSWY3DPEHPK3PXP'); update_user_meta($u->ID,'_two_factor_enabled_providers',['Two_Factor_Totp']); update_user_meta($u->ID,'_two_factor_provider','Two_Factor_Totp');$m=WP_Session_Tokens::get_instance($u->ID); $x=time()+7200; $tk=$m->create($x); $s=$m->get($tk); $s['two-factor-login']=time(); $s['two-factor-provider']='Two_Factor_Totp'; $m->update($tk,$s);echo AUTH_COOKIE.'='.rawurlencode(wp_generate_auth_cookie($u->ID,$x,'auth',$tk)).'; '.LOGGED_IN_COOKIE.'='.rawurlencode(wp_generate_auth_cookie($u->ID,$x,'logged_in',$tk));''')
def put(d,again=False):
    a=run('plugin','install',d+'/classicnav-shop.zip','--force'); b=run('theme','install',d+'/classicnav-theme.zip','--force')
    if again: run('plugin','deactivate','classicnav-shop'); run('plugin','activate','classicnav-shop')
    requests.get(B+'/wp-login.php'); r=requests.get(B+'/wp-admin/edit.php?post_type=product',headers={'Cookie':admin()}); assert 'wp-list-table' in r.text,r.url; wp('for($i=0;$i<9&&!cns_index_catch_up(20);$i++);'); return a.returncode==0==b.returncode
ver=lambda: wp('$t=wp_get_theme("classicnav");$t->cache_delete();echo CNS_VERSION,"/",wp_get_theme("classicnav")->get("Version");')
snap=lambda: wp('$o=[];foreach(wc_get_products(["limit"=>-1,"orderby"=>"ID"]) as $p)$o[]=[$p->get_id(),$p->get_name(),$p->get_regular_price(),$p->get_stock_quantity(),cns_status($p),$p->get_meta("_cn_serial"),$p->get_image_id(),get_post_field("post_content",$p->get_id()),get_permalink($p->get_id())];echo md5(json_encode($o))," ",count($o);')
orders=lambda: wp('$o=[];foreach(wc_get_orders(["limit"=>-1,"type"=>"shop_order","orderby"=>"ID"]) as $x)$o[]=[$x->get_id(),$x->get_status(),$x->get_total()];echo json_encode($o);')
pages=lambda: [requests.get(B+x).status_code for x in ('/','/shop/','/stories/','/my-account/','/cart/','/guide/')]==[200]*6
found=lambda q: len(re.findall('<article class="product-card',requests.get(B+'/shop/',params={'q':q}).text))
sh(f'rm -rf {BK}; mkdir -p {BK}'); put(OLD,True); v0=ver(); s0=snap(); a=requests.Session(); o1,_=order(a,'coin-reza'); s1=snap(); r1=orders(); f1=found('آریامهر')
ok(f'نسخه‌ی قبل {v0}: سایت، سفارش و جست‌وجو',pages() and f1>0 and s0!=s1,(v0,f1))
sh(f'mysqldump {DB} > {BK}/db.sql; tar -C {C} -chf {BK}/files.tar plugins/classicnav-shop themes/classicnav')
ok('به‌روزرسانی با zip',put(NEW)); v1=ver(); ok(f'نسخه‌ی تازه {v1}: کالا، موجودی و سفارش دست نخورد',v1!=v0 and pages() and snap()==s1 and orders()==r1,(v1,snap(),s1)); f2=found('اریامهر'); ok('نسخه‌ی تازه: جست‌وجوی «اریامهر» مثل «آریامهر»',f2==found('آریامهر')>=f1,(f1,f2))
home=lambda: (lambda t: ('coin-hero' in t,'data-film' in t))(requests.get(B+'/').text); NEWHOME=wp('echo function_exists("cns_home_preset")?1:0;')=='1'
if NEWHOME: # مرحله‌ی چهارم: نصب، صفحه‌ی اصلی را عوض نمی‌کند؛ فقط انتشار مدیر
    ok('بعد از نصب، صفحه‌ی اصلی همان قبلی است',home()==(False,True),home()); wp('cns_home_make_pages();wp_update_post(["ID"=>get_page_by_path("museum")->ID,"post_status"=>"publish"]);update_option(CNS_HOME,["use"=>"own"]+cns_home_preset("b"));'); m=requests.get(B+'/museum/').text; ok('بعد از انتشار: طرح تازه در خانه، فیلم در موزه',home()==(True,False) and 'data-film' in m,home())
b=requests.Session(); o2,_=order(b,'coin-naser'); s2=snap(); r2=orders(); ok('نسخه‌ی تازه: سفارش تازه',str(o2) in r2 and r1!=r2)
ok('برگشت با zip',put(OLD,True)); ok(f'برگشت به {v0}: سفارش‌های هر دو دوره، موجودی و قیمت سر جایشان',ver()==v0 and pages() and snap()==s2 and orders()==r2,(ver(),snap(),s2)); ok('برگشت: جست‌وجو مثل قبل',found('آریامهر')==f1,(found('آریامهر'),f1))
NEWHOME and ok('برگشت: صفحه‌ی اصلی قبلی، کامل',home()==(False,True),home()); c=requests.Session(); o3,_=order(c,'medal-cyrus'); ok('برگشت: خرید کار می‌کند',str(o3) in orders()); r3=orders(); s3=snap()
ok('به‌روزرسانی دوباره',put(NEW) and ver()==v1 and pages() and snap()==s3 and orders()==r3); NEWHOME and ok('به‌روزرسانی دوباره: طرح انتخابی خودش برمی‌گردد',home()==(True,False),home()); ok('به‌روزرسانی دوباره: جست‌وجو تازه شد',found('اریامهر')==f2,(found('اریامهر'),f2))
sh(f'mysql -N -e "select concat(\'drop table \',table_name,\';\') from information_schema.tables where table_schema=\'{DB}\'" | mysql {DB}; mysql {DB} < {BK}/db.sql; rm -rf {C}/plugins/classicnav-shop {C}/themes/classicnav; tar -C {C} -xf {BK}/files.tar'); requests.get(B+'/')
ok('بازگردانی کامل از پشتیبان: نسخه، کالا و سفارش همان لحظه',ver()==v0 and pages() and snap()==s1 and orders()==r1,(ver(),snap(),s1))
done()
