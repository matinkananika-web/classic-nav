from lib import *
for n,r in (('boss','administrator'),('mgr','shop_manager'),('ord','cn_orders'),('fin','cn_finance'),('prod','cn_products'),('edi','editor')): staff(n,r)
wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","email"=>"yes","ip_hourly"=>300]);')
# ---- کد مشتری برای کارکنان بسته
bad=[]
for n in ('boss','mgr','ord','fin','prod','edi'):
    clear(); s=requests.Session(); k=lnonce(s); send(s,'email',f'{n}@example.test',k); r=verify(s,'email',f'{n}@example.test',mailcode(f'{n}@example.test'),k)
    if r.status_code!=403 or inside(s): bad.append(n)
ok('مدیران: ورود با کد مشتری برای هر ۶ نقش کارکنان بسته است',not bad,bad); ok('مدیران: این تلاش‌ها ثبت شد',log('staff_otp_blocked')==6)
# ---- قبل از راه‌اندازی مرحله دوم
s,r=pw('boss','Pass-boss-1'); p=admin(s); ok('دومرحله‌ای: مدیر بدون مرحله‌ی دوم فقط به شناسنامه‌ی خودش می‌رسد',p.url.split('#')[0].endswith('/wp-admin/profile.php') and 'اول ورود دومرحله‌ای' in p.text,p.url)
u=[admin(s,x).url for x in ('users.php','plugins.php','admin.php?page=wc-orders','edit.php?post_type=product','admin.php?page=cnsec')]; ok('دومرحله‌ای: همه‌ی صفحه‌های دیگر بسته است',all('profile.php' in x for x in u),u)
nn=s.get(AJ+'?action=rest-nonce').text; r=s.get(B+'/wp-json/wc/v3/orders',headers={'X-WP-Nonce':nn}); ok('دومرحله‌ای: REST هم تا آن موقع بسته است',r.status_code==403,r.status_code)
ok('دومرحله‌ای: روش ایمیلی پیشنهاد نمی‌شود','Two_Factor_Totp' in p.text and 'Two_Factor_Email' not in p.text)
for n in ('boss','mgr','ord','fin','prod'): enroll(n)
# ---- ورود کامل
s,r=pw('boss','Pass-boss-1'); ok('دومرحله‌ای: بعد از رمز، کد خواسته می‌شود و هنوز وارد نیست','validate_2fa' in r.text and 'wp-login.php' in admin(s).url)
f={m[0]:m[1] for m in re.findall(r'<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"',r.text)}; r=s.post(B+'/wp-login.php?action=validate_2fa',data={**f,'authcode':'000001'}); ok('دومرحله‌ای: کد غلط رد شد','wp-login.php' in admin(s).url)
wp('delete_user_meta(get_user_by("login","boss")->ID,"_two_factor_failed_login_attempts");delete_user_meta(get_user_by("login","boss")->ID,"_two_factor_last_login_failure");')
boss,r=full('boss'); p=admin(boss,'admin.php?page=cnsec'); ok('دومرحله‌ای: با کد درست، پیشخوان باز شد','امنیت فروشگاه' in p.text and p.status_code==200,p.url)
k=B+'/my-account/'; s=requests.Session(); h=s.get(B+'/checkout/').text; s.post(k,data={'username':'boss','password':'Pass-boss-1','login':'1','woocommerce-login-nonce':'x'}); ok('دومرحله‌ای: فرم ورود ووکامرس راه فرار نیست',not inside(s))
wnonce=wp('add_filter("nonce_user_logged_out",fn($u,$a)=>$u,10,2);'); 
bk=wp('$i=get_user_by("login","boss")->ID;$c=Two_Factor_Backup_Codes::get_instance()->generate_codes(get_user_by("id",$i),["number"=>3]);update_user_meta($i,"_two_factor_enabled_providers",["Two_Factor_Totp","Two_Factor_Backup_Codes"]);echo implode(",",$c);').split(',')
def backup(code):
    s,r=pw('boss','Pass-boss-1'); r=s.post(B+'/wp-login.php',data={'action':'validate_2fa',**{m[0]:m[1] for m in re.findall(r'<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"',r.text)},'provider':'Two_Factor_Backup_Codes','two-factor-backup-code':code}); return 'wp-login.php' not in admin(s).url
ok('بازیابی: ورود با کد پشتیبان',backup(bk[0])); ok('بازیابی: همان کد پشتیبان دوباره کار نکرد',not backup(bk[0])); wp('delete_user_meta(get_user_by("login","boss")->ID,"_two_factor_failed_login_attempts");delete_user_meta(get_user_by("login","boss")->ID,"_two_factor_last_login_failure");')
cfg=ST+'/sites/new/wp-config.php'; orig=open(cfg).read()
try:
    open(cfg,'w').write(orig.replace("/* That's all","define('CNSEC_RECOVER','boss');\n/* That's all")); time.sleep(2.2); s,r=pw('boss','Pass-boss-1'); p=admin(s,'users.php'); ok('بازیابی با فایل هاست: فقط شناسنامه باز می‌شود، نه مدیریت','profile.php' in p.url and 'حالت بازیابی' in p.text,p.url)
    s2,r2=pw('mgr','Pass-mgr-1'); ok('بازیابی با فایل هاست: برای دیگران اثری ندارد','validate_2fa' in r2.text)
finally: open(cfg,'w').write(orig); time.sleep(2.2)
i=uid('mgr@example.test'); h=admin(boss,f'user-edit.php?user_id={i}').text; ok('بازیابی: مدیر کل بخش دومرحله‌ای همکار را می‌بیند','two-factor' in h)
# ---- نقش‌ها
g=requests.Session(); oid,_=order(g,'coin-reza'); wp(f'wc_get_order({oid})->update_status("on-hold");')
st={n:full(n)[0] for n in ('mgr','ord','fin','prod')}
def can(n,path,needle):
    r=st[n].get(B+'/wp-admin/'+path); return r.status_code==200 and needle in r.text and 'wp-admin' in r.url
O='admin.php?page=wc-orders';E=f'admin.php?page=wc-orders&action=edit&id={oid}';PR='edit.php?post_type=product'
m={n:[can(n,O,'wc-orders'),can(n,E,'order_data'),can(n,PR,'wp-list-table'),can(n,'users.php','wp-list-table'),can(n,'admin.php?page=wc-settings&tab=checkout','woocommerce'),can(n,'admin.php?page=wc-settings&tab=advanced&section=keys','woocommerce'),can(n,'admin.php?page=cnl-settings','cnl'),can(n,'admin.php?page=cncr-storage','cncr'),can(n,'admin.php?page=cnsec','cnsec'),can(n,'plugins.php','plugins')] for n in st}
want={'mgr':[1,1,1]+[0]*7,'ord':[1,1]+[0]*8,'fin':[1,1]+[0]*8,'prod':[0,0,1]+[0]*7}
fa={'mgr':'مدیر فروشگاه','ord':'مسئول سفارش‌ها','fin':'مسئول مالی','prod':'مسئول کالاها'}
for n in st: ok(f'نقش: {fa[n]} فقط صفحه‌های وظیفه‌ی خودش را باز کرد',m[n]==[bool(x) for x in want[n]],m[n])
nn=st['ord'].get(AJ+'?action=rest-nonce').text; r=st['ord'].post(B+'/wp-json/wc/v3/products',json={'name':'x'},headers={'X-WP-Nonce':nn}); ok('نقش: مسئول سفارش از REST هم کالا نمی‌سازد',r.status_code==403,r.status_code)
nn=st['prod'].get(AJ+'?action=rest-nonce').text; r=st['prod'].get(B+f'/wp-json/wc/v3/orders/{oid}',headers={'X-WP-Nonce':nn}); ok('نقش: مسئول کالا سفارش را از REST نمی‌بیند',r.status_code==403,r.status_code)
nn=st['mgr'].get(AJ+'?action=rest-nonce').text; h={'X-WP-Nonce':nn}; r=st['mgr'].post(B+'/wp-json/wc/v3/payment_gateways/cncr',json={'settings':{'card_number':'1111'}},headers=h)
r2=st['mgr'].post(B+'/wp-json/batch/v1',json={'requests':[{'method':'PUT','path':'/wc/v3/payment_gateways/cncr','body':{'settings':{'card_number':'1111'}}}]},headers=h)
wp(f'wp_set_current_user(get_user_by("login","mgr")->ID);$s=get_option("woocommerce_cncr_settings");$s["card_number"]="1111";update_option("woocommerce_cncr_settings",$s);')
ok('نقش: مدیر فروشگاه شماره‌ی کارت مقصد را از هیچ راهی عوض نکرد',wp('echo get_option("woocommerce_cncr_settings")["card_number"];')=='6037990000000000' and r.status_code==403,(r.status_code,r2.text[:200])); ok('نقش: تلاش تغییر شماره‌ی کارت ثبت شد',log('settings_denied')>=1)
c=[st['mgr'].post(B+f'/wp-json/{x}',json={'enabled':True},headers=h).status_code for x in ('wc/v3/payment_gateways/cod','WC/V3/Payment_Gateways/cod','wc/v3/webhooks','wc/v3/settings/general/woocommerce_currency')]
ok('نقش: روش پرداخت، وب‌هوک و تنظیمات از REST بسته است (با حروف بزرگ هم) و درخواست گروهی خطای سرور نمی‌دهد',c==[403]*4 and r2.status_code<500,(c,r2.status_code)); nn=boss.get(AJ+'?action=rest-nonce').text; r=boss.post(B+'/wp-json/wc/v3/payment_gateways/cncr',json={'settings':{'card_holder':'آزمایشی ۲'}},headers={'X-WP-Nonce':nn}); ok('نقش: مدیر کل تنظیم پرداخت را عوض می‌کند و ثبت می‌شود',r.ok and log('settings_changed')>=1,r.text[:200])
# ---- ثبت فعالیت
h=boss.get(B+'/wp-admin/'+E).text; 
nn=st['mgr'].get(AJ+'?action=rest-nonce').text; r=st['mgr'].put(B+f'/wp-json/wc/v3/orders/{oid}',json={'status':'processing'},headers={'X-WP-Nonce':nn}); ok('گزارش: تغییر وضعیت سفارش با نام انجام‌دهنده ثبت شد',sql(f"select count(*) from wp_cnsec_log where event='order_status' and actor={uid('mgr@example.test')} and note like '%{oid}%'")=='1',r.text[:200])
pid=wp('echo wc_get_product_id_by_sku("COIN-NASER");'); nn=st['prod'].get(AJ+'?action=rest-nonce').text; r=st['prod'].put(B+f'/wp-json/wc/v3/products/{pid}',json={'regular_price':'12345000'},headers={'X-WP-Nonce':nn}); ok('گزارش: تغییر قیمت با مقدار قبل و بعد ثبت شد',sql("select count(*) from wp_cnsec_log where event='product_changed' and note like '%12345000%'")=='1',(r.status_code,sql("select note from wp_cnsec_log where event='product_changed'")))
nn=boss.get(AJ+'?action=rest-nonce').text; boss.put(B+f'/wp-json/wp/v2/users/{uid("edi@example.test")}',json={'roles':['cn_products']},headers={'X-WP-Nonce':nn}); ok('گزارش: تغییر نقش ثبت شد',log('role_changed')>=1); ok('گزارش: ورود کامل و کد پشتیبان ثبت شد',log('login_ok')>=6 and log('twofactor_changed')>=1)
dump=sql('select note from wp_cnsec_log'); ok('گزارش: رمز، کلید و شماره‌ی کارت در گزارش نیست',not re.search(r'Pass-|SECRETKEY|6037|'+KEY,dump)); p=admin(boss,'admin.php?page=cnsec').text; ok('گزارش: صفحه‌ی مدیر کل رویدادها را فارسی نشان می‌دهد','قیمت، موجودی یا وضعیت کالا عوض شد' in p)
# ---- راه‌های دیگر
r=requests.post(B+'/xmlrpc.php',data='<?xml version="1.0"?><methodCall><methodName>wp.getUsersBlogs</methodName><params><param><value>boss</value></param><param><value>Pass-boss-1</value></param></params></methodCall>'); ok('راه‌های دیگر: XML-RPC بسته است','faultCode' in r.text and 'isAdmin' not in r.text,r.text[:200])
r=requests.get(B+'/wp-json/wp/v2/users/me',auth=('boss','Pass-boss-1')); ok('راه‌های دیگر: ورود مستقیم REST با رمز بسته است',r.status_code in(401,404),r.status_code)
r=[requests.get(B+x) for x in ('/wp-json/wp/v2/users','/wp-json/wp/v2/users/1','/?author=1','/wp-sitemap-users-1.xml','/author/admin/')]; ok('نام کاربری مدیر از هیچ‌کدام از ۵ راه شناخته‌شده دیده نمی‌شود',all(x.status_code in(401,404) for x in r) and not any('"slug":"admin"' in x.text or 'author/admin' in x.url and x.status_code==200 for x in r),[(x.status_code,x.url) for x in r])
r=[pw('admin','x')[1].text,pw('nobodyx','x')[1].text]; ok('ورود: پیام خطا نمی‌گوید نام غلط بود یا رمز',all('نام کاربری یا رمز درست نیست' in x for x in r))
sql("delete from wp_cnsec_log where event='login_failed'"); [pw('admin','wrong') for _ in range(5)]; s,r=pw('admin','admin'); ok('ورود: بعد از ۵ رمز اشتباه، رمز درست هم ۱۵ دقیقه رد می‌شود','۱۵ دقیقه' in r.text and 'wp-login' in admin(s).url)
sql("update wp_cnsec_log set at=at-901 where event='login_failed'"); s,r=pw('admin','admin'); ok('ورود: بعد از ۱۵ دقیقه دوباره باز شد','profile.php' in admin(s).url)
done()
