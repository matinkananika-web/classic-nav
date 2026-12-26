# درخواست‌های دور دوم: ارسال دوباره‌ی رسید، تأیید نشدن خودکار پرداخت، سقف کد هر حساب، بازیابی حساب
from lib import *
OPEN=('on-hold','cn-stock','cn-pay','cn-review')
wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","notify_template"=>"n","email"=>"yes","ip_hourly"=>300]);')
for n,r in (('boss','administrator'),('fin','cn_finance'),('ord','cn_orders')): staff(n,r); enroll(n)
png=open('/tmp/r.png','rb').read(); jpg=open('/tmp/r.jpg','rb').read(); g=requests.Session(); o,u=order(g,'coin-naser'); g.get(u); P=B+f'/checkout/order-received/{o}/'
wp(f'$o=wc_get_order({o});$o->set_billing_email("g@example.test");$o->update_meta_data("_cncr_confirmed",time());$o->save();')
def up(data): n=re.search(r'name="cncr_nonce" value="(\w+)"',g.get(P).text).group(1); return g.post(B+'/wp-admin/admin-post.php',data={'action':'cncr_upload','order_id':o,'cncr_nonce':n,'back':P},files={'cncr_file':('r.png',data,'image/png')})
meta=lambda k: wp(f'echo wp_json_encode(wc_get_order({o})->get_meta("{k}"));'); st=lambda: wp(f'echo wc_get_order({o})->get_status();'); paid=lambda: wp(f'echo wc_get_order({o})->get_date_paid()?"yes":"no";')
up(png); ok('رسید: بارگذاری عکس، پرداخت را خودکار تأیید نمی‌کند',st() in OPEN and paid()=='no',st())
fin,_=full('fin'); od,_=full('ord'); E=B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}'
def save(s,**k):
    h=s.get(E).text; f=h[h.index('<form name="order"'):]; f=f[:f.index('</form>')]; d=[]
    for m in re.finditer(r'<input\b[^>]*>',f):
        a=dict(re.findall(r'([\w-]+)="([^"]*)"',m.group(0)))
        if a.get('name') and a.get('type') not in('submit','button','file') and (a.get('type') not in('checkbox','radio') or 'checked' in m.group(0)): d.append((html.unescape(a['name']),html.unescape(a.get('value',''))))
    for m in re.finditer(r'<select\b[^>]*name="([^"]+)"[^>]*>(.*?)</select>',f,re.S):
        o_=[x for x in re.findall(r'<option([^>]*)>',m.group(2)) if 'selected' in x]; d.append((m.group(1),re.search(r'value="([^"]*)"',o_[0]).group(1) if o_ and 'value="' in o_[0] else ''))
    for m in re.finditer(r'<textarea\b[^>]*name="([^"]+)"[^>]*>(.*?)</textarea>',f,re.S): d.append((m.group(1),html.unescape(m.group(2))))
    r=s.post(E,data=[x for x in d if x[0] not in k]+list(k.items())); assert r.status_code==200,(r.status_code,re.sub(r'<style.*?</style>|<[^>]+>|\s+',' ',r.text,flags=re.S)[:600]); return r
ok('رسید: مسئول سفارش دکمه‌ی نتیجه‌ی بررسی را ندارد','cncr_reject' not in od.get(E).text and 'cncr_reject' in fin.get(E).text)
save(od,cncr_reject='1',cncr_reason='x'); save(od,cncr_approve='1'); ok('رسید: درخواست ساختگی مسئول سفارش هم اثری ندارد',st() in OPEN and meta('_cncr_receipt')!='""')
old=json.loads(meta('_cncr_receipt')); r=save(fin,cncr_reject='1',cncr_reason='مبلغ در عکس دیده نمی‌شود'); ok('رسید: مسئول مالی رسید اشتباه را رد کرد و ثبت شد',meta('_cncr_receipt')=='""' and log('receipt_rejected')==1,r.status_code)
h=g.get(P).text; ok('رسید: خریدار دلیل و فرم ارسال دوباره را می‌بیند','مبلغ در عکس دیده نمی‌شود' in h and 'cncr_file' in h and 'دوباره واریز نکنید' in h); ok('رسید: خریدار با ایمیل خبردار شد',any('مبلغ در عکس' in l['message'] for l in lines('mail') if l['to']=='g@example.test'))
wp(f'$o=wc_get_order({o});$o->update_meta_data("_cncr_confirmed",time()-20*86400);$o->set_date_created(time()-20*86400);$o->save();do_action("cncr_cancel_unpaid");'); ok('رسید: سفارشی که رسید داشته، خودکار لغو نمی‌شود',st() in OPEN,st())
d=wp('echo cncr_dir();'); up(jpg); new=json.loads(meta('_cncr_receipt')); ok('رسید: رسید تازه رسید و قبلی نگه داشته شد',new.endswith('.jpg') and os.path.exists(f'{d}/{old}') and os.path.exists(f'{d}/{new}'))
l=[html.unescape(x) for x in re.findall(r'href="([^"]*cncr_view[^"]*)"',fin.get(E).text)]; ok('رسید: مسئول مالی هر دو رسید را می‌بیند، غریبه هیچ‌کدام را',sorted(len(fin.get(x).content) for x in l)==sorted([len(png),len(jpg)]) and all(requests.get(x).status_code==403 and od.get(x).status_code==403 for x in l),l)
save(fin,cncr_approve='1'); ok('رسید: تأیید پرداخت بدون نوشتن دلیل پذیرفته نشد',st() in OPEN and paid()=='no'); save(fin,cncr_approve='1',cncr_proof='واریز در صورت‌حساب دیده شد'); ok('رسید: پرداخت فقط با دکمه‌ی مسئول مالی تأیید شد',st()=='processing' and paid()=='yes' and log('receipt_approved')==1,st())
wp(f'update_option("cncr_storage",["days"=>5,"old"=>"no","auto"=>"yes"]);$o=wc_get_order({o});$o->set_status("completed");$o->save();$t=time()-9*86400;$o->set_date_completed($t);$o->update_meta_data("_cncr_receipt_time",$t);$o->save();do_action("cncr_expire_receipts");'); ok('مدت نگه‌داری: شامل رسید ردشده هم هست',not os.path.exists(f'{d}/{old}') and not os.path.exists(f'{d}/{new}'))
# سقف هر حساب
a=login('phone','09124440001'); aid=sql("select user_id from wp_cnl_phones where phone='+989124440001'"); wp(f'wp_update_user(["ID"=>{aid},"user_email"=>"acc@example.test"]);'); clear()
def ask(m,i):
    s=requests.Session(); r=send(s,m,i); sql(f"update wp_cnl_hits set at=at-61"); return r.status_code
c=[ask('phone','09124440001') for _ in range(6)]+[ask('email','acc@example.test') for _ in range(5)]; ok('سقف کد: ۵ برای هر شماره و ۸ برای هر حساب در ساعت (شماره و ایمیل با هم)',c==[200]*5+[429]+[200]*3+[429]*2,c); ok('سقف کد: حساب‌های دیگر آزاد ماندند',ask('phone','09124440002')==200)
sql("update wp_cnl_hits set at=at-3600"); ok('سقف کد: بعد از یک ساعت باز شد',ask('phone','09124440001')==200)
# بازیابی
clear(); r=login('email','acc@example.test'); ok('بازیابی: مشتری بدون گوشی، با کد ایمیل به همان حساب وارد شد',inside(r) and '09124440001' in r.get(B+'/my-account/edit-account/').text)
boss,_=full('boss'); UE=B+f'/wp-admin/user-edit.php?user_id={aid}'
def rec(s,**k):
    k.setdefault('cnl_reauth',fresh_totp('boss')); h=s.get(UE).text; m=re.search(r'name="_wpnonce" value="(\w+)"',h); return s.post(UE,data={'_wpnonce':m.group(1) if m else 'x','action':'update','user_id':aid,'email':'acc@example.test','nickname':'x','role':'customer','display_name':'x',**k})
ph=lambda: sql(f"select phone from wp_cnl_phones where user_id={aid}")
rec(boss,cnl_new_phone='09124440009',cnl_new_phone2='09124440008',cnl_reason='تماس و سفارش قبلی'); x=ph(); rec(boss,cnl_new_phone='09124440009',cnl_new_phone2='09124440009',cnl_reason=''); y=ph(); rec(boss,cnl_new_phone='09124440002',cnl_new_phone2='09124440002',cnl_reason='تماس و سفارش قبلی')
login('phone','09124440002'); rec(boss,cnl_new_phone='09124440002',cnl_new_phone2='09124440002',cnl_reason='تماس و سفارش قبلی'); z=ph() if False else ph()
ok('بازیابی با مدیر: تکرار غلط یا بی‌دلیل پذیرفته نشد',x==y=='+989124440001',(x,y))
x=ph(); rec(boss,cnl_new_phone='09124440009',cnl_new_phone2='09124440009',cnl_reason='تماس و سفارش قبلی',cnl_reauth='000000'); y=ph(); rec(boss,cnl_new_phone='09124440009',cnl_new_phone2='09124440009',cnl_reason='تماس و سفارش قبلی',cnl_reauth=''); ok('بازیابی با مدیر: بدون کد کدساز خود مدیر انجام نمی‌شود و ثبت می‌ماند',x==y==ph() and log('recover_denied')==2,(x,y,ph()))
n0=len(lines('sms')); clear(); q=login('phone','09124440010'); before=ph(); rec(boss,cnl_new_phone='09124440010',cnl_new_phone2='09124440010',cnl_reason='تماس و سفارش قبلی'); ok('بازیابی با مدیر: شماره‌ی حساب دیگر پذیرفته نشد',ph()==before)
rec(boss,cnl_new_phone='۰۹۱۲۴۴۴۰۰۰۹',cnl_new_phone2='09124440009',cnl_reason='تماس و سفارش قبلی'); ok('بازیابی با مدیر: شماره‌ی تازه ثبت شد و دستگاه‌های قبلی بیرون رفتند',ph()=='+989124440009' and not inside(r) and not inside(a),ph())
ok('بازیابی با مدیر: به شماره و ایمیل قبلی خبر رفت و در گزارش ثبت شد',log('phone_recovered')>=1 and any('حساب مشتری: #' in l['message'] for l in lines('mail')) and any('عوض شد' in l['message'] for l in lines('mail') if l['to']=='acc@example.test') and lines('sms')[-1]['body']['receptor']==('0'+before[3:]),lines('sms')[-1])
w=login('phone','09124440009'); ok('بازیابی با مدیر: ورود باز هم با کد شماره‌ی تازه است و همان حساب باز شد',inside(w) and sql(f"select count(*) from wp_cnl_phones where user_id={aid}")=='1')
UE=B+f'/wp-admin/user-edit.php?user_id={uid("fin@example.test")}'; ok('بازیابی با مدیر: برای کارکنان نیست و کارمند عادی آن را ندارد','cnl_new_phone' not in boss.get(UE).text and (lambda t:'اجازهٔ ویرایش این کاربر را ندارید' in t or 'not allowed to edit this user' in t)(fin.get(B+f'/wp-admin/user-edit.php?user_id={aid}').text))
done()
