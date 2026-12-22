# ارتقا از مرحله‌ی ۲ و بازگردانی کامل (فایل‌ها، پایگاه داده و پوشه‌ی رسیدها)، دقیقاً مثل راهنما
from lib import *
S3='/home/user/classic-nav/wordpress-stage3';S2=ST+'/base/wordpress-stage2';SAFE=S3+'/bargasht';C=ST+'/sites/new/wp-content';PV=ST+'/sites/classicnav-private';BK='/tmp/cn-backup'
run=lambda *a: subprocess.run([ST+'/wp','new',*a],capture_output=True,text=True)
sh=lambda c: subprocess.run(c,shell=True,check=True)
def link(src,safe=False):
    for p in ('login','card-receipt','shop','import'): q=f'{C}/plugins/classicnav-{p}'; os.path.lexists(q) and os.unlink(q); os.symlink(f'{SAFE if safe and p=="card-receipt" else src}/classicnav-{p}',q)
    q=f'{C}/themes/classicnav'; os.unlink(q); os.symlink(f'{src}/classicnav',q); q=f'{C}/plugins/classicnav-security'; os.path.lexists(q) and os.unlink(q)
    if src==S3: os.symlink(f'{src}/classicnav-security',q)
PAGES=('/','/shop/','/stories/','/my-account/','/cart/','/product/')
def pages(): return [requests.get(B+x).status_code for x in PAGES[:5]]
count=lambda: wp('echo implode(",",[count(wc_get_products(["limit"=>-1])),count(wc_get_orders(["limit"=>-1,"type"=>"shop_order","status"=>array_keys(wc_get_order_statuses())]))]);')
st=lambda o: wp(f'$o=wc_get_order({o});echo $o?$o->get_status():"none";')
# ---- مرحله‌ی ۲ با یک سفارش باز
link(S2); sh(f'mysql -uroot cn_new < {ST}/clean-new.sql'); sh(f'rm -rf {PV} {BK} {C}/uploads/cn-receipts; mkdir -p {BK}')
for t in sql("select table_name from information_schema.tables where table_schema='cn_new' and (table_name like '%cnl\\_%' or table_name like '%cnsec%')").split(): sql('drop table '+t)
ok('مرحله‌ی ۲: سایت باز می‌شود',pages()==[200]*5); s=requests.Session(); o,u=order(s,'coin-reza'); ok('مرحله‌ی ۲: سفارش باز',st(o)=='on-hold',st(o)); c0=count()
UPR=C+'/uploads/cn-receipts'; public=lambda: [x for x in (os.listdir(UPR) if os.path.isdir(UPR) else []) if x not in('.htaccess','index.php')]; private=lambda: sorted(os.listdir(PV+'/receipts')) if os.path.isdir(PV+'/receipts') else []
old=wp(f'$o=wc_create_order(["status"=>"on-hold"]);$o->set_payment_method("cncr");$d=cncr_dir();copy("/tmp/r.jpg","$d/order-old.jpg");$o->update_meta_data("_cncr_receipt","order-old.jpg");$o->update_meta_data("_cncr_confirmed",1);$o->save();echo $o->get_id();'); c0=count(); ok('مرحله‌ی ۲: رسید قدیمی در پوشه‌ی عمومی است (وضع شروع)',public()==['order-old.jpg'],public())
# ---- پشتیبان
sh(f'mysqldump -uroot cn_new > {BK}/db.sql; tar -C {C} -chf {BK}/files.tar plugins/classicnav-shop plugins/classicnav-login plugins/classicnav-card-receipt themes/classicnav; tar -C {C} -cf {BK}/uploads.tar uploads'); os.path.isfile(BK+'/uploads.tar')
# ---- ارتقا به مرحله‌ی ۳
link(S3); r=run('plugin','activate','two-factor','classicnav-security'); ok('ارتقا: سایت باز می‌شود و کالا و سفارش کم نشد',pages()==[200]*5 and count()==c0,(pages(),count(),c0))
run('option','update','cns_options','{"trial":"yes"}','--format=json'); ok('ارتقا: سفارش قبلی همان وضعیت را دارد',st(o)=='on-hold',st(o)); P=B+f'/checkout/order-received/{o}/'
wp(f'cncr_confirm_stock({o});' if 'function cncr_confirm_stock' in open(S3+'/classicnav-card-receipt/classicnav-card-receipt.php').read() else f'$o=wc_get_order({o});$o->update_meta_data("_cncr_confirmed",time());$o->save();')
s2=requests.Session(); h=s2.get(u).text; m=re.search(r'name="cncr_nonce" value="(\w+)"',h); ok('ارتقا: خریدار سفارش قبلی، رسیدش را می‌فرستد',bool(m)); s2.post(B+'/wp-admin/admin-post.php',data={'action':'cncr_upload','order_id':o,'back':P,'cncr_nonce':m.group(1)},files={'cncr_file':('r.png',open('/tmp/r.png','rb').read(),'image/png')}); ok('ارتقا: رسید سفارش قبلی رسید',st(o) in('on-hold','cn-review') and wp(f'echo wc_get_order({o})->get_meta("_cncr_receipt");')!='',st(o))
wp('wp_set_current_user(1);cncr_backup_make();cncr_move_old();'); ok('ارتقا: رسید قدیمی با پشتیبان به پوشه‌ی خصوصی رفت',public()==[] and 'order-old.jpg' in private(),(public(),private())); wp(f'wp_set_current_user(1);cncr_approve(wc_get_order({o}),"واریز دیده شد");'); ok('ارتقا: پرداخت سفارش قبلی تأیید شد',st(o)=='processing',st(o))
a=requests.Session(); n,_=order(a,'coin-ahmad'); ok('ارتقا: سفارش تازه با وضعیت تازه',st(n)=='cn-stock',st(n))
# ---- برگشت با بسته‌ی امن، بدون برگرداندن پایگاه داده
wp(f'$o=wc_get_order({n});$o->update_status("cn-pay");'); before=private(); link(S2,True); run('plugin','deactivate','classicnav-security','two-factor'); staff('zboss','administrator'); staff('zord','cn_orders'); staff('zfin','cn_finance')
ok('برگشت فقط با فایل‌ها: سایت باز می‌شود و هیچ سفارشی از پنل گم نمی‌شود',pages()==[200]*5 and count().split(',')[1]==str(int(c0.split(',')[1])+1) and st(n)=='cn-pay',(pages(),count(),c0,st(n)))
E=lambda i: B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={i}'; view=lambda s,i:(lambda m: s.get(html.unescape(m.group(1))) if m else None)(re.search(r'href="([^"]*cncr_view[^"]*)"',s.get(E(i)).text))
Z=pw('zboss','Pass-zboss-1')[0]; O=pw('zord','Pass-zord-1')[0]; r=view(Z,old); ok('برگشت: نسخه‌ی قبل رسید خصوصی را می‌خواند؛ مسئول سفارش نمی‌بیند',r is not None and r.content==open('/tmp/r.jpg','rb').read() and view(O,old) is None,r)
P2=B+f'/checkout/order-received/{n}/'; u2=wp(f'echo wc_get_order({n})->get_checkout_order_received_url();'); q=requests.Session(); h=q.get(u2).text; d={m[0]:html.unescape(m[1]) for m in re.findall(r'<input type="hidden"[^>]*name="([^"]+)" value="([^"]*)"',h[h.find('cncr_upload')-300:])}; d.pop('_wp_http_referer',None); d['action']='cncr_upload'; r=q.post(B+'/wp-admin/admin-post.php',data=d,files={'cncr_file':('r.png',open('/tmp/r.png','rb').read(),'image/png')})
ok('برگشت: رسید تازه‌ی خریدار هم فقط در پوشه‌ی خصوصی نشست',public()==[] and len(private())==len(before)+1 and wp(f'echo wc_get_order({n})->get_meta("_cncr_receipt");') in private(),(r.url,public(),len(private())))
nn=O.get(AJ+'?action=rest-nonce').text; [O.put(B+f'/wp-json/wc/v3/orders/{i}',json={'status':x},headers={'X-WP-Nonce':nn}) for i in(n,old) for x in('processing','completed','refunded')]; ok('برگشت: مسئول سفارش باز هم نمی‌تواند سفارش را پرداخت‌شده کند',(st(n),st(old))==('cn-pay','on-hold'),(st(n),st(old)))
F=pw('zfin','Pass-zfin-1')[0]; F.put(B+f'/wp-json/wc/v3/orders/{n}',json={'status':'processing'},headers={'X-WP-Nonce':F.get(AJ+'?action=rest-nonce').text}); ok('برگشت: مسئول مالی می‌تواند',st(n)=='processing',st(n))
os.makedirs(UPR,exist_ok=True); sh(f'cp /tmp/r.jpg {UPR}/order-old.jpg; cp /tmp/r.png {UPR}/order-lost.png'); requests.get(B+'/'); ok('برگشت: اگر پشتیبان uploads رسید را به پوشه‌ی عمومی آورد، همان بازدید اول به خصوصی برد و چیزی گم نشد',public()==[] and {'order-old.jpg','order-lost.png'}<=set(private()),(public(),private()))
link(S3); run('plugin','activate','two-factor','classicnav-security'); ok('ارتقای دوباره بعد از برگشت: رسیدها و سفارش‌ها سر جایشان است',pages()==[200]*5 and st(n)=='processing' and wp('echo cncr_path("order-old.jpg")?1:0;')=='1' and set(before)<=set(private()))
link(S2,True); run('plugin','deactivate','classicnav-security','two-factor'); keep=private()
# ---- بازگردانی کامل
sh(f'mysql -uroot -N -e "select concat(\'drop table \',table_name,\';\') from information_schema.tables where table_schema=\'cn_new\'" | mysql -uroot cn_new; mysql -uroot cn_new < {BK}/db.sql; rm -rf {C}/uploads; tar -C {C} -xf {BK}/uploads.tar; mkdir {BK}/x; tar -C {BK}/x -xf {BK}/files.tar'); 
ok('بازگردانی: فایل‌های پشتیبان با نسخه‌ی مرحله‌ی ۲ یکی است',all(subprocess.run(['diff','-rq',f'{BK}/x/{a}',f'{S2}/{os.path.basename(a)}'],capture_output=True).returncode==0 for a in ('plugins/classicnav-shop','plugins/classicnav-login','themes/classicnav')))
requests.get(B+'/'); r=view(pw('admin','admin')[0],old); ok('بازگردانی کامل با پشتیبان‌ها: هیچ رسیدی در پوشه‌ی عمومی نیست، همه در خصوصی مانده و مدیر می‌بیند',public()==[] and keep==private() and r is not None and r.content==open('/tmp/r.jpg','rb').read(),(public(),r)); ok('بازگردانی: سایت باز می‌شود و کالا و سفارش مثل قبل است',pages()==[200]*5 and count()==c0 and st(o)=='on-hold',(pages(),count(),st(o))); sh(f"mysqldump -uroot --skip-dump-date cn_new > {BK}/db2.sql")
ok('بازگردانی: وضعیت ۳۶ کالا ۱۸/۶/۱۰/۲ است منهای کالای سفارش باز',wp('$c=[];foreach(wc_get_products(["limit"=>-1]) as $p){$k=cns_status($p);$c[$k]=($c[$k]??0)+1;}ksort($c);echo implode(",",$c);')=='17,6,10,3')
# ---- دوباره مرحله‌ی ۳
link(S3); run('plugin','activate','two-factor','classicnav-security'); ok('ارتقای دوباره هم کار می‌کند',pages()==[200]*5 and count()==c0 and st(o)=='on-hold')
done()
