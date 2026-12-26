from lib import *
wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","email"=>"yes","ip_hourly"=>300]);')
for n,r in (('boss','administrator'),('ord','cn_orders'),('fin','cn_finance')): staff(n,r); enroll(n)
png=open('/tmp/r.png','rb').read(); N='سفارش پیدا نشد'
confirm=lambda o: wp(f'$o=wc_get_order({o});$o->update_meta_data("_cncr_confirmed",time());$o->save();')
a=login('phone','09121000001'); b=login('phone','09121000002'); oa,ra=order(a,'coin-reza'); g=requests.Session(); og,rg=order(g,'coin-naser'); key=re.search(r'key=(\w+)',rg).group(1); ka=re.search(r'key=(\w+)',ra).group(1)
FA=lambda n:str(n).translate(str.maketrans('0123456789','۰۱۲۳۴۵۶۷۸۹')); NO=lambda o:f'<dt>شماره سفارش</dt><dd>{FA(o)}</dd>'
P=lambda o:B+f'/checkout/order-received/{o}/'
# ---- سفارش مشتری
r=a.get(ra); ok('سفارش: مشتری سفارش خودش را می‌بیند و کلید در نشانی نمی‌ماند',NO(oa) in r.text and 'key=' not in r.url,r.url)
ok('سفارش: کلید در هیچ جای صفحه نیست',ka not in r.text)
ok('سفارش: مشتری دیگر، حتی با لینک کامل، آن را نمی‌بیند',N in b.get(ra).text and N in b.get(P(oa)).text)
r=b.get(B+f'/my-account/view-order/{oa}/'); ok('سفارش: صفحه‌ی «سفارش‌های من» دیگری باز نمی‌شود','تهران، خیابان آزمایش' not in r.text and '09129998877' not in r.text); ok('سفارش: در فهرست سفارش‌های دیگری نیست',f'/view-order/{oa}/' not in b.get(B+'/my-account/orders/').text and f'/view-order/{oa}/' in a.get(B+'/my-account/orders/').text)
x=requests.Session(); r=x.get(ra); ok('سفارش: لینک سفارش عضو بدون ورود، به فرم ورود می‌رود','/my-account/' in r.url and 'data-cnl' in r.text and NO(oa) not in r.text and ka not in r.url,r.url)
s=requests.Session(); n=lnonce(s); clear(); send(s,'phone','09121000001',n); r=verify(s,'phone','09121000001',smscode('09121000001'),n,redirect=P(oa)); ok('سفارش: بعد از ورود به همان سفارش برمی‌گردد',r.json()['data']['redirect']==P(oa) or 'edit-account' in r.json()['data']['redirect'],r.text)
api=[x.get(B+f'/wp-json/wc/store/v1/order/{oa}?key={ka}&billing_email=').status_code,b.get(B+f'/wp-json/wc/store/v1/order/{oa}?key={ka}').status_code,x.get(B+f'/wp-json/wc/v3/orders/{oa}').status_code,x.get(B+f'/wp-json/wc/store/v1/order/{og}').status_code]; ok('سفارش: چهار راه API برای غریبه بسته است',all(c in(400,401,403,404) for c in api),api)
bn=b.get(AJ+'?action=rest-nonce').text; ok('سفارش: مشتری از REST مدیریت چیزی نمی‌گیرد',b.get(B+f'/wp-json/wc/v3/orders/{oa}',headers={'X-WP-Nonce':bn}).status_code==403)
# ---- مهمان
ok('مهمان: بدون لینک امن دیده نمی‌شود',N in x.get(P(og)).text); ok('مهمان: با کلید غلط دیده نمی‌شود',N in x.get(P(og)+'?key=wc_order_XXXXXXXXXXXXX').text); ok('مهمان: سفارش ناموجود همان جواب را می‌دهد',N in x.get(P(999999)).text)
r=g.get(rg); ok('مهمان: با لینک امن باز شد و نشانی تمیز شد',NO(og) in r.text and 'key=' not in r.url and key not in r.text,r.url)
ck=[c for c in g.cookies if c.name==f'cns_order_{og}'][0]; ok('مهمان: کوکی دسترسی HttpOnly است و کلید در آن نیست','HttpOnly' in ck._rest and key not in ck.value)
r=g.get(P(og)); ok('مهمان: دکمه‌ی «پیگیری آخرین سفارش» همچنان کار می‌کند',NO(og) in r.text and f'data-last-order="{P(og)}"' in r.text)
y=requests.Session(); y.cookies.set(f'cns_order_{oa}',ck.value); y.cookies.set(f'cns_order_{og}',ck.value[:-1]+('0' if ck.value[-1]!='0' else '1')); ok('مهمان: کوکی دستکاری‌شده یا مال سفارش دیگر رد شد',N in y.get(P(og)).text and NO(oa) not in y.get(P(oa)).text)
ok('مهمان: صفحه در حافظه‌ی مرورگر نمی‌ماند','no-store' in r.headers['Cache-Control'] and r.headers.get('Referrer-Policy')=='strict-origin-when-cross-origin',dict(r.headers))
ok('مهمان: لینک ایمیل، کلید امن را دارد',wp(f'echo wc_get_order({og})->get_checkout_order_received_url();')==rg)
# ---- خروج
a.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':'medal-cyrus'}); order_g=requests.Session(); order_g.cookies.update(a.cookies)
a.cookies.set(f'cns_order_{og}',ck.value,domain='127.0.0.1',path='/')
out=html.unescape(re.search(r'href="([^"]*customer-logout[^"]*)"',a.get(B+'/my-account/').text).group(1)); r=a.get(out)
ok('خروج: حساب بسته شد و فرم ورود آمد',not inside(a) and 'data-cnl' in r.text); ok('خروج: سفارش عضو و سفارش مهمان دیگر باز نمی‌شوند',N in a.get(P(oa)).text and N in a.get(P(og)).text)
c=a.get(B+'/checkout/').text+a.get(B+'/cart/').text+a.get(B+'/my-account/').text; ok('خروج: نام، نشانی، شماره و سبد در صفحه‌ها نیست',not re.search('خیابان آزمایش|09129998877|1234567890|09121000001',c) and a.get(B+'/wp-json/wc/store/v1/cart').json()['items_count']==0)
ok('خروج: نشست قبلی با کوکی قدیمی هم کار نمی‌کند',not inside(order_g)); r=b.get(B+'/my-account/edit-account/'); ok('خروج: صفحه‌های حساب no-store هستند','no-store' in r.headers['Cache-Control'],r.headers['Cache-Control'])
# ---- رسید
def form(s,o): h=s.get(P(o)).text; m=re.search(r'name="cncr_nonce" value="(\w+)"',h); return m and m.group(1)
def up(s,o,data,name='r.png',mime='image/png',n=None): return s.post(B+'/wp-admin/admin-post.php',data={'action':'cncr_upload','order_id':o,'cncr_nonce':n or form(s,o) or 'x','back':P(o)},files={'cncr_file':(name,data,mime)})
has=lambda o: wp(f'echo wc_get_order({o})->get_meta("_cncr_receipt");')
wp(f'$o=wc_get_order({og});$o->update_status("cn-stock");'); ok('رسید: سفارش قدیمی منتظر تأیید موجودی، شماره‌ی کارت و فرم رسید ندارد',form(g,og) is None and '6037' not in g.get(P(og)).text); wp(f'wc_get_order({og})->update_status("cn-pay");'); n=form(g,og); ok('رسید: در انتظار پرداخت، فرم آمد',bool(n))
r=up(x,og,png,n=n); r2=up(b,og,png,n=n); ok('رسید: غریبه نمی‌تواند برای سفارش دیگری رسید بفرستد',has(og)=='')
B32=b'A'*64
bads={'PHP با نام png':(b'<?php echo 1; ?>'+B32,'r.png','image/png'),'PHP پشت سرآیند png':(png[:40]+b'<?php echo 1; ?>'+B32,'r.png','image/png'),'HTML با نام jpg':(b'<html><script>alert(1)</script></html>','r.jpg','image/jpeg'),'SVG':(b'<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>','r.svg','image/svg+xml'),'PDF خراب':(b'%PDF-1.4'+B32,'r.pdf','application/pdf'),'GIF':(b'GIF89a'+B32,'r.png','image/png'),'فایل خالی':(b'','r.png','image/png')}
f=[k for k,v in bads.items() if (up(g,og,*v),has(og))[1]]; ok('رسید: هفت فایل قلابی یا خراب رد شد',not f,f)
r=up(g,og,png+b'0'*(5*1024*1024+10)); ok('رسید: فایل بزرگ‌تر از ۵ مگابایت رد شد',has(og)=='' and 'cncr=size' in r.url,r.url)
r=up(g,og,open('/tmp/r.jpg','rb').read(),'shell.php','text/php'); name=has(og); ok('رسید: عکس درست پذیرفته شد و پسوند از محتوا آمد، نه از نام فایل',name.endswith('.jpg') and 'رسید دریافت شد' in r.text,(name,r.url))
d=wp('echo cncr_dir();'); root=ST+'/sites/new'; ok('رسید: فایل بیرون از ریشه‌ی سایت است',os.path.exists(f'{d}/{name}') and not os.path.realpath(d).startswith(os.path.realpath(root)+'/'),d); ok('رسید: هیچ نسخه‌ای در پوشه‌ی سایت نیست',subprocess.run(['find',root+'/','-name',name],capture_output=True,text=True).stdout=='')
ok('رسید: فایل فقط برای خود سرور خواندنی است (۰۶۰۰) و نام تصادفی دارد',oct(os.stat(f'{d}/{name}').st_mode)[-3:]=='600' and len(name)>=40)
tries=[B+x for x in (f'/classicnav-private/receipts/{name}',f'/../classicnav-private/receipts/{name}',f'/wp-content/uploads/cn-receipts/{name}',f'/%2e%2e/classicnav-private/receipts/{name}')]
def raw(u): return subprocess.run(['curl','-s','--path-as-is',u],capture_output=True).stdout
ok('رسید: چهار نشانی مستقیم حدسی به فایل نمی‌رسد (سرور بدون htaccess)',not any(raw(t).startswith(b'\xff\xd8') for t in tries))
boss,_=full('boss'); fin,_=full('fin'); od,_=full('ord'); E=B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={og}'
link=lambda s:(lambda m:m and html.unescape(m.group(1)))(re.search(r'href="([^"]*cncr_view[^"]*)"',s.get(E).text)); lb=link(boss); lf=link(fin)
r=boss.get(lb); ok('رسید: مدیر کل و مسئول مالی رسید را می‌بینند',r.headers['Content-Type']=='image/jpeg' and r.content==open('/tmp/r.jpg','rb').read() and fin.get(lf).content==r.content); ok('رسید: پاسخ در حافظه نمی‌ماند و اجرا نمی‌شود','no-store' in r.headers['Cache-Control'] and r.headers['X-Content-Type-Options']=='nosniff' and 'sandbox' in r.headers['Content-Security-Policy'])
ok('رسید: مسئول سفارش لینک رسید را ندارد',link(od) is None and 'رسید رسیده است' in od.get(E).text)
z=[q.get(lb) for q in (requests.Session(),g,b,od)]; ok('رسید: لینک مدیر دست مهمان، خریدار، مشتری دیگر و مسئول سفارش باز نمی‌شود',not any(q.content.startswith(b'\xff\xd8') for q in z),[q.status_code for q in z])
on=wp(f'wp_set_current_user({uid("ord@example.test")});echo 1;'); ok('رسید: هر بار دیدن رسید ثبت شد',log('receipt_viewed')==2,log('receipt_viewed'))
# PDF و HEIC
okt=wp('$t="/tmp/t1";file_put_contents($t,"%PDF-1.4\\n".str_repeat("x",50)."\\n%%EOF");echo cncr_real_type($t);file_put_contents($t,"\\0\\0\\0\\x18ftypheic".str_repeat("\\0",40));echo ",",cncr_real_type($t),",",cncr_real_type("/tmp/r.webp");'); ok('رسید: PDF، HEIC و WebP شناخته می‌شوند',okt=='pdf,heic,webp',okt)
# ---- رسید قدیمی و مدت نگه‌داری
oldname=sql("select meta_value from wp_wc_orders_meta where meta_key='_cncr_receipt' and meta_value like 'order-%'"); oldid=re.search(r'order-(\d+)-',oldname).group(1); op=root+'/wp-content/uploads/cn-receipts/'+oldname
sha=lambda p:hashlib.sha256(open(p,'rb').read()).hexdigest(); h0=sha(op); ok('رسید قبلی: بعد از به‌روزرسانی سر جایش است و مدیر می‌بیند',os.path.exists(op) and boss.get(html.unescape(re.search(r'href="([^"]*cncr_view[^"]*)"',boss.get(E.replace(f'id={og}',f'id={oldid}')).text).group(1))).content==open(op,'rb').read())
ok('مدت نگه‌داری: پیش‌فرض خاموش است',wp('do_action("cncr_expire_receipts");print_r(cncr_storage_settings()["days"]);')=='0' and os.path.exists(op))
SP='admin.php?page=cncr-storage'; h=admin(boss,SP).text
def post(act,h,**k): m=re.search(rf'value="{act}">.*?name="_wpnonce" value="(\w+)"',h,re.S).group(1); return boss.post(B+'/wp-admin/admin-post.php',data={'action':act,'_wpnonce':m,**k})
post('cncr_move',h,saved='1') if 'cncr_move' in h else None; ok('رسید قبلی: بدون پشتیبان، دکمه‌ی انتقال نیست و درخواست مستقیم هم رد می‌شود','cncr_move' not in h and wp('$r=cncr_move_old();echo is_wp_error($r)?"no":"moved";')=='no' and os.path.exists(op))
bk=post('cncr_backup',h).text; h=admin(boss,SP).text; post('cncr_move',h); ok('رسید قبلی: بدون تیک «رمز را نوشته‌ام» منتقل نمی‌شود',os.path.exists(op)); post('cncr_move',admin(boss,SP).text,saved='1'); ok('رسید قبلی: با دکمه‌ی مدیر به پوشه‌ی خصوصی رفت و یک بایت عوض نشد',not os.path.exists(op) and sha(f'{d}/{oldname}')==h0); ok('رسید قبلی: نشانی مستقیم قدیمی دیگر باز نمی‌شود',raw(B+'/wp-content/uploads/cn-receipts/'+oldname)[:4]!=png[:4])
post('cncr_storage',admin(boss,SP).text,days=30); wp('do_action("cncr_expire_receipts");'); ok('مدت نگه‌داری: با ۳۰ روز و بدون تیک، رسید قبلی پاک نمی‌شود',os.path.exists(f'{d}/{oldname}'))
old=int(time.time())-40*86400
def age(o,s): wp(f'$o=wc_get_order({o});$o->set_status("{s}");$o->save();$o->set_date_created({old});$o->set_date_completed("{s}"==="completed"?{old}:null);$o->update_meta_data("_cncr_receipt_time",{old});$o->save();')
age(og,'on-hold'); wp('do_action("cncr_expire_receipts");'); ok('مدت نگه‌داری: رسید سفارش باز پاک نمی‌شود',os.path.exists(f'{d}/{name}')); pay(og); age(og,'completed'); wp('do_action("cncr_expire_receipts");'); h=admin(boss,SP).text; ok('مدت نگه‌داری: رسید مهلت‌گذشته بدون تأیید مدیر پاک نشد، فقط فهرست و خبر داده شد',os.path.exists(f'{d}/{name}') and 'cncr_expire_now' in h and any('چیزی پاک نشد' in l['message'] for l in lines('mail')))
post('cncr_expire_now',h,ids=str(og)); ok('مدت نگه‌داری: بدون تیک «مطمئنم» هم پاک نشد',os.path.exists(f'{d}/{name}')); post('cncr_expire_now',admin(boss,SP).text,ids=str(og),sure='1'); ok('مدت نگه‌داری: با تأیید مدیر پاک شد، سفارش ماند و ثبت شد',not os.path.exists(f'{d}/{name}') and wp(f'echo wc_get_order({og})->get_status();')=='completed' and log('receipt_deleted')==1)
post('cncr_storage',admin(boss,SP).text,days=30,old='1',auto='1'); wp('do_action("cncr_expire_receipts");'); ok('مدت نگه‌داری: پاک شدن خودکار فقط با دو تیک جدای مدیر است',not os.path.exists(f'{d}/{oldname}'))
r=fin.get(B+'/wp-admin/'+SP); ok('مدت نگه‌داری: فقط مدیر کل تنظیمش می‌کند',r.status_code==403,r.status_code)
# جای امن نباشد
t=wp('$r=[];foreach(["/home/u/public_html/test/x","/var/www/html/x",ABSPATH."x",WP_CONTENT_DIR."/uploads/x","/home/u/classicnav-private"] as $p)$r[]=(int)cncr_is_public($p);echo implode($r);'); ok('رسید: پوشه‌های عمومی هاست شناخته می‌شوند (زیر‌دامنه داخل public_html هم)',t=='11110',t)
cfg=ST+'/sites/new/wp-config.php'; orig=open(cfg).read()
try:
    open(cfg,'w').write(orig.replace("/* That's all","define('CNCR_PRIVATE_DIR',__DIR__.'/wp-content/uploads/r');\n/* That's all")); time.sleep(2.2); g2=requests.Session(); o2,r2=order(g2,'coin-ahmad'); g2.get(r2); confirm(o2); r=up(g2,o2,png); ok('رسید: اگر جای امن نباشد، فایل پذیرفته نمی‌شود و به پوشه‌ی عمومی نمی‌رود',has(o2)=='' and 'cncr=fail' in r.url and not os.path.exists(root+'/wp-content/uploads/r'),r.url)
    ok('رسید: آن موقع به مدیر هشدار داده می‌شود','رسید بانکی پذیرفته نمی‌شود' in admin(boss,SP).text)
finally: open(cfg,'w').write(orig)
done()
