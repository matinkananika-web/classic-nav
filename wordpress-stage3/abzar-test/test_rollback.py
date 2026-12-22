# بازگردانی به مرحله‌ی ۲ با داده‌ی تازه، و برگشت دوباره به مرحله‌ی ۳
from lib import *
import shutil
S3='/home/user/classic-nav/wordpress-stage3';S2=ST+'/base/wordpress-stage2';PL=ST+'/sites/new/wp-content/plugins'
run=lambda *a: subprocess.run([ST+'/wp','new',*a],capture_output=True,text=True)
def link(src):
    for p in ('login','card-receipt','shop'): q=f'{PL}/classicnav-{p}'; os.path.islink(q) and os.unlink(q); os.symlink(f'{src}/classicnav-{p}',q)
    subprocess.run(['pkill','-USR2','-x','php-fpm8.3']); time.sleep(1.5)
wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","email"=>"yes","ip_hourly"=>300]);')
a=login('phone','09120000001'); ua=wp('echo cnl_user_by_phone("+989120000001")->ID;'); o,u=order(a,'coin-reza'); png=open('/tmp/r.png','rb').read(); P=B+f'/checkout/order-received/{o}/'
wp(f'$o=wc_get_order({o});$o->update_meta_data("_cncr_confirmed",time());$o->save();'); h=a.get(P).text; a.post(B+'/wp-admin/admin-post.php',data={'action':'cncr_upload','order_id':o,'back':P,'cncr_nonce':re.search(r'name="cncr_nonce" value="(\w+)"',h).group(1)},files={'cncr_file':('r.png',png,'image/png')}); n=wp(f'echo wc_get_order({o})->get_meta("_cncr_receipt");'); d=wp('echo cncr_dir();')
# بازگردانی: خاموش کردن دو افزونه‌ی تازه، گذاشتن نسخه‌های قبلی، برگرداندن رسیدها
run('plugin','deactivate','classicnav-security','two-factor'); link(S2); up=ST+'/sites/new/wp-content/uploads/cn-receipts'; os.makedirs(up,exist_ok=True); subprocess.run(f'cp -p {d}/order-* {d}/*.png {up}/ 2>/dev/null; chown -R www-data {up}',shell=True)
c=[requests.get(B+x).status_code for x in('/','/shop/','/my-account/','/cart/')]; ok('بازگردانی: سایت با نسخه‌ی قبلی باز می‌شود',c==[200]*4,c); ok('بازگردانی: سفارش و رسیدش سر جایش است',wp(f'echo wc_get_order({o})->get_status(),file_exists(cncr_dir()."/".wc_get_order({o})->get_meta("_cncr_receipt"));')=='on-hold1')
ok('بازگردانی: شماره‌ی تأییدشده در نسخه‌ی قبلی هم مال همان حساب است',wp(f'echo get_user_meta({ua},"cnl_phone",true);')=='+989120000001')
# شماره‌ای که در نسخه‌ی قبلی تأیید می‌شود
wp('$i=wp_insert_user(["user_login"=>"mid","user_pass"=>"p","user_email"=>"mid@example.test","role"=>"customer"]);update_user_meta($i,"cnl_phone","+989120000077");')
link(S3); run('plugin','deactivate','classicnav-login'); run('plugin','activate','classicnav-login'); run('plugin','activate','two-factor','classicnav-security')
c=[requests.get(B+x).status_code for x in('/','/shop/','/my-account/','/cart/')]; ok('برگشت به نسخه‌ی تازه: سایت باز می‌شود و هر دو شماره شناخته شدند',c==[200]*4 and phone_of('mid')=='+989120000077' and sql(f'select phone from wp_cnl_phones where user_id={ua}')=='+989120000001',(c,phone_of('mid')))
done()
