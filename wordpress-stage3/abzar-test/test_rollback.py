# ارتقا از مرحله‌ی ۲ و بازگردانی کامل (فایل‌ها، پایگاه داده و پوشه‌ی رسیدها)، دقیقاً مثل راهنما
from lib import *
S3='/home/user/classic-nav/wordpress-stage3';S2=ST+'/base/wordpress-stage2';C=ST+'/sites/new/wp-content';PV=ST+'/sites/classicnav-private';BK='/tmp/cn-backup'
run=lambda *a: subprocess.run([ST+'/wp','new',*a],capture_output=True,text=True)
sh=lambda c: subprocess.run(c,shell=True,check=True)
def link(src):
    for p in ('login','card-receipt','shop','import'): q=f'{C}/plugins/classicnav-{p}'; os.path.lexists(q) and os.unlink(q); os.symlink(f'{src}/classicnav-{p}',q)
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
# ---- پشتیبان
sh(f'mysqldump -uroot cn_new > {BK}/db.sql; tar -C {C} -chf {BK}/files.tar plugins/classicnav-shop plugins/classicnav-login plugins/classicnav-card-receipt themes/classicnav; tar -C {C} -cf {BK}/uploads.tar uploads'); h0=hashlib.sha256(open(f'{BK}/db.sql','rb').read()).hexdigest()
# ---- ارتقا به مرحله‌ی ۳
link(S3); r=run('plugin','activate','two-factor','classicnav-security'); ok('ارتقا: سایت باز می‌شود و کالا و سفارش کم نشد',pages()==[200]*5 and count()==c0,(pages(),count(),c0))
run('option','update','cns_options','{"trial":"yes"}','--format=json'); ok('ارتقا: سفارش قبلی همان وضعیت را دارد',st(o)=='on-hold',st(o)); P=B+f'/checkout/order-received/{o}/'
wp(f'cncr_confirm_stock({o});' if 'function cncr_confirm_stock' in open(S3+'/classicnav-card-receipt/classicnav-card-receipt.php').read() else f'$o=wc_get_order({o});$o->update_meta_data("_cncr_confirmed",time());$o->save();')
s2=requests.Session(); h=s2.get(u).text; m=re.search(r'name="cncr_nonce" value="(\w+)"',h); ok('ارتقا: خریدار سفارش قبلی، رسیدش را می‌فرستد',bool(m)); s2.post(B+'/wp-admin/admin-post.php',data={'action':'cncr_upload','order_id':o,'back':P,'cncr_nonce':m.group(1)},files={'cncr_file':('r.png',open('/tmp/r.png','rb').read(),'image/png')}); ok('ارتقا: رسید سفارش قبلی رسید',st(o) in('on-hold','cn-review') and wp(f'echo wc_get_order({o})->get_meta("_cncr_receipt");')!='',st(o))
wp(f'cncr_approve(wc_get_order({o}));'); ok('ارتقا: پرداخت سفارش قبلی تأیید شد',st(o)=='processing',st(o))
a=requests.Session(); n,_=order(a,'coin-ahmad'); ok('ارتقا: سفارش تازه با وضعیت تازه',st(n)=='cn-stock',st(n))
# ---- اگر فقط فایل‌ها برگردند
link(S2); run('plugin','deactivate','classicnav-security','two-factor'); print('  فقط فایل‌ها: صفحه‌ها',pages(),'کالا،سفارش قابل دیدن',count(),'وضعیت سفارش تازه',st(n))
# ---- بازگردانی کامل
sh(f'mysql -uroot -N -e "select concat(\'drop table \',table_name,\';\') from information_schema.tables where table_schema=\'cn_new\'" | mysql -uroot cn_new; mysql -uroot cn_new < {BK}/db.sql; rm -rf {C}/uploads; tar -C {C} -xf {BK}/uploads.tar; mkdir {BK}/x; tar -C {BK}/x -xf {BK}/files.tar'); 
ok('بازگردانی: فایل‌های پشتیبان با نسخه‌ی مرحله‌ی ۲ یکی است',all(subprocess.run(['diff','-rq',f'{BK}/x/{a}',f'{S2}/{os.path.basename(a)}'],capture_output=True).returncode==0 for a in ('plugins/classicnav-shop','plugins/classicnav-login','plugins/classicnav-card-receipt','themes/classicnav')))
ok('بازگردانی: سایت باز می‌شود و کالا و سفارش مثل قبل است',pages()==[200]*5 and count()==c0 and st(o)=='on-hold',(pages(),count(),st(o))); sh(f"mysqldump -uroot --skip-dump-date cn_new > {BK}/db2.sql")
ok('بازگردانی: وضعیت ۳۶ کالا ۱۸/۶/۱۰/۲ است منهای کالای سفارش باز',wp('$c=[];foreach(wc_get_products(["limit"=>-1]) as $p){$k=cns_status($p);$c[$k]=($c[$k]??0)+1;}ksort($c);echo implode(",",$c);')=='17,6,10,3')
# ---- دوباره مرحله‌ی ۳
link(S3); run('plugin','activate','two-factor','classicnav-security'); ok('ارتقای دوباره هم کار می‌کند',pages()==[200]*5 and count()==c0 and st(o)=='on-hold')
done()
