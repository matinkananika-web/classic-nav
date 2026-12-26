# تست اتصال ملی‌پیامک با وب‌سرویس ساختگی (abzar-test/mock.php). هیچ پیامک واقعی فرستاده نمی‌شود.
from lib import *
MP='/tmp/mp-cn_new.jsonl'; UI='admin.php?page=cnl-melipayamak'
def mock(**k): json.dump(k,open('/tmp/mpmock.json','w'))
def out(m='BaseServiceNumber'): return [l for l in lines('mp') if l['url'].endswith(m)]
def wipe():
    for f in (MP,'/tmp/mail-cn_new.jsonl','/tmp/mpmock.json'):
        if os.path.exists(f): os.remove(f)
def reset(f='s3.sql'): sql('drop table if exists wp_cnl_sms'); subprocess.run(f'mysql -uroot cn_new < {ST}/{f}',shell=True,check=True); wipe()
def notes(o): return wp(f'foreach(wc_get_order_notes(["order_id"=>{o}]) as $n)echo $n->content,"\\n";')
def rows(): return [dict(zip(('event','order','phone','test','status','note','ref'),l.split('\t'))) for l in sql('select event,order_id,phone,is_test,status,note,ref from wp_cnl_sms order by id').split('\n') if l]
def wait(n,t=6):
    e=time.time()+t
    while len(out())<n and time.time()<e: time.sleep(.1)
    time.sleep(.6); return len(out())
def boss():
    wp('$u=get_user_by("login","admin");wp_set_password("Pass-admin-1",$u->ID);'); enroll('admin'); return full('admin')[0]
def save(s,**k):
    h=s.get(B+'/wp-admin/'+UI).text; n=re.search(r'name="action" value="cnl_mp_save"><input[^>]*name="_wpnonce" value="(\w+)"',h).group(1)
    d={'action':'cnl_mp_save','_wpnonce':n,'username':'panel9','key':'','mode':'test','phones':'09121110001','daily':'300'}
    for e,p in PAT.items(): d[f'rows[{e}][pattern]']=p; d[f'rows[{e}][on]']='1'
    d.update(k); return s.post(B+'/wp-admin/admin-post.php',data={a:b for a,b in d.items() if b is not None}).text
PAT={'login':'111','notify':'112','placed':'221','tracking':'331','stock':'','deadline':'','remind':'','receipt':'','approved':'','rejected':'','paid':'','cancelled':'','refunded':''}
T='09121110001'; T2='09121110002'; X='09129990009'; KEYV='SECRET-KEY-77aa'
def setup(**k): reset(); s=boss(); save(s,key=KEYV,**k); wipe(); return s
def runas(back=4000): sql(f"update wp_actionscheduler_actions set scheduled_date_gmt=date_sub(utc_timestamp(),interval 1 minute) where hook='cns_mp_deliver' and status='pending'"); wp('ActionScheduler_QueueRunner::instance()->run();')
def ready(o): wp(f'wp_set_current_user(1);$o=wc_get_order({o});$o->update_status("cn-pay");'); pay(o)
def edit(s,o,status,code,sms=True):
    u=B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}'; h=s.get(u).text; f=h[h.index('<form name="order"'):]; f=f[:f.index('</form>')]; d=[]
    for m in re.finditer(r'<input\b[^>]*>',f):
        a=dict(re.findall(r'([\w-]+)="([^"]*)"',m.group(0)))
        if a.get('name') and a.get('type') not in('submit','button','file','checkbox','radio') and a['name']!='_cn_tracking': d.append((html.unescape(a['name']),html.unescape(a.get('value',''))))
    for m in re.finditer(r'<select\b[^>]*name="([^"]+)"[^>]*>(.*?)</select>',f,re.S):
        v=re.search(r'<option(?=[^>]*selected)[^>]*value="([^"]*)"',m.group(2))
        if m.group(1)!='order_status': d.append((m.group(1),v.group(1) if v else ''))
    d+=[('order_status','wc-'+status),('_cn_tracking',code)]+([('cns_ship_sms','1')] if sms else []); return lambda: s.post(u,data=d).status_code

def upgrade():
    reset('as-installed.sql'); wp('$o=get_option("cns_options");$o["sms"]["cancelled"]["text"]="متن خود مدیر {شماره}";update_option("cns_options",$o);'); before=wp('echo json_encode([get_option("cns_options"),get_option("cnl_settings")]);')
    requests.get(B+'/'); after=wp('echo json_encode([get_option("cns_options"),get_option("cnl_settings")]);')
    ok('ارتقا: تنظیمات دست نخورد',before==after,(before[:200],after[:200])); ok('ارتقا: جدول گزارش ساخته شد',sql("show tables like 'wp_cnl_sms'")=='wp_cnl_sms')
    o,_=order(requests.Session(),'coin-reza'); ok('ارتقا: تا ملی‌پیامک وارد نشده، مثل قبل فقط یادداشت می‌شود',not out() and 'پیامک آزمایشی «ثبت سفارش، کارت به کارت»' in notes(o),notes(o))
    s=boss(); save(s,key=KEYV); r=json.loads(wp('echo json_encode([get_option("cns_options"),cnl_mp_mode()]);')); old=json.loads(before)[0]
    ok('ارتقا: متن‌ها و مهلت‌های قبلی با ذخیره‌ی صفحه‌ی تازه ماندند',r[0]['sms']['cancelled']['text']=='متن خود مدیر {شماره}' and all(r[0]['hours'][k]==v for k,v in old['hours'].items()) and r[0]['trial']=='yes' and r[1]=='test',r); ok('ارتقا: هیچ پیامکی از «تأیید موجودی» حرف نمی‌زند','تأیید موجودی' not in json.dumps(r[0]['sms'],ensure_ascii=False),r)
def panel():
    reset(); s=boss(); t=save(s,key=KEYV,**{'rows[placed][pattern]':'۲۲۱'}); raw=sql("select option_value from wp_options where option_name='cnl_settings'")
    ok('پنل: ذخیره شد و رقم فارسی پذیرفته شد','تنظیمات ذخیره شد' in t and wp('echo cns_options()["sms"]["placed"]["pattern"];')=='221'); ok('پنل: کلید در پایگاه داده رمزشده است و در صفحه نیست',KEYV not in raw and 'enc1:' in raw and KEYV not in t and wp('echo cnl_settings()["password"];')==KEYV,raw)
    ok('پنل: اعتبار نشان داده شد','1,234' in t or '۱٬۲۳۴' in t or '1٬234' in t,re.findall('اعتبار باقی.{0,80}',t)); n=len(out('GetCredit')); s.get(B+'/wp-admin/'+UI); ok('پنل: اعتبار با هر بازدید دوباره پرسیده نمی‌شود',len(out('GetCredit'))==n)
    save(s); ok('پنل: کلید خالی یعنی همان قبلی',wp('echo cnl_settings()["password"];')==KEYV); l=sql("select note from wp_cnsec_log where event='settings_changed' order by id desc limit 1"); ok('پنل: گزارش امنیت کلید را نشان نمی‌دهد',KEYV not in sql('select * from wp_cnsec_log'),l)
    t=save(s,phones='123, 09121110001',**{'rows[login][pattern]':'abc'}); ok('پنل: کد پترن غیرعددی و شماره‌ی غلط ذخیره نشد','باید فقط عدد باشد' in t and 'درست نیست' in t and wp('echo cnl_settings()["template"],"|",implode(",",cnl_mp_options()["phones"]);')=='111|09121110001')
    h=s.get(B+'/wp-admin/admin.php?page=cns-settings').text; n=re.search(r'name="_wpnonce" value="(\w+)"',h).group(1); s.post(B+'/wp-admin/options.php',data={'option_page':'cns','action':'update','_wpnonce':n,'cns_options[trial]':'yes','cns_options[remind]':'9'})
    ok('پنل: ذخیره‌ی صفحه‌ی فروشگاه، پترن‌ها و روشن‌بودن‌ها را نگه داشت',wp('$o=cns_options();echo $o["remind"],"|",$o["sms"]["placed"]["pattern"],"|",$o["sms"]["placed"]["on"];')=='9|221|yes',wp('echo json_encode(cns_options());'))
    h=s.get(B+'/wp-admin/admin.php?page=cnl-settings').text; n=re.search(r'name="_wpnonce" value="(\w+)"',h).group(1); s.post(B+'/wp-admin/options.php',data={'option_page':'cnl','action':'update','_wpnonce':n,'cnl_settings[provider]':'melipayamak','cnl_settings[email]':'1','cnl_settings[ip_hourly]':'44'})
    ok('پنل: ذخیره‌ی صفحه‌ی ورود، اتصال ملی‌پیامک را نگه داشت',wp('$s=cnl_settings();echo $s["username"],"|",$s["password"],"|",$s["template"],"|",$s["ip_hourly"],"|",cnl_mp_options()["phones"][0];')==f'panel9|{KEYV}|111|44|{T}')
    staff('shopm','shop_manager'); enroll('shopm'); m,_=full('shopm'); a=m.get(B+'/wp-admin/'+UI); b=m.post(B+'/wp-admin/admin-post.php',data={'action':'cnl_mp_test','event':'login','phone':X}); c=s.post(B+'/wp-admin/admin-post.php',data={'action':'cnl_mp_test','event':'login','phone':X,'_wpnonce':'x'})
    ok('پنل: مدیر فروشگاه و درخواست بی‌nonce رد می‌شوند',a.status_code==403 and b.status_code==403 and c.status_code==403 and not out(),(a.status_code,b.status_code,c.status_code))
    h=s.get(B+'/wp-admin/'+UI).text; n=re.search(r'value="cnl_mp_test"><input[^>]*name="_wpnonce" value="(\w+)"',h).group(1); f=lambda e='tracking':s.post(B+'/wp-admin/admin-post.php',data={'action':'cnl_mp_test','event':e,'phone':X,'_wpnonce':n}).text
    with cf.ThreadPoolExecutor(4) as e: list(e.map(lambda _:f(),range(4)))
    q=out(); ok('آزمایشی: با چهار کلیک هم‌زمان یک پیامک رفت، به همان شماره و با همان پترن',len(q)==1 and q[0]['body']['to']==X and q[0]['body']['bodyId']=='331' and q[0]['body']['text'].count(';')==1,q)
    mock(code=-4); t=f('login'); ok('آزمایشی: خطا با توضیح فارسی','هنوز تأیید نشده' in t and '-4' in t); r=rows(); ok('گزارش: آزمایشی موفق و ناموفق ثبت شد، شماره پوشیده',[x['status'] for x in r]==['ok','fail'] and r[0]['phone']=='0912***0009' and r[0]['test']=='1',r)
    d=ST+'/sites/new/wp-content/plugins/wp-sms'; os.makedirs(d,exist_ok=True); open(d+'/wp-sms.php','w').write('<?php /* Plugin Name: WP SMS */'); wp('activate_plugin("wp-sms/wp-sms.php");'); t=s.get(B+'/wp-admin/'+UI).text; ok('هشدار افزونه‌ی پیامکی دیگر','WP SMS' in t and 'دو پیامک' in t); wp('deactivate_plugins("wp-sms/wp-sms.php");'); os.remove(d+'/wp-sms.php'); os.rmdir(d)
def otp():
    s=setup(); c=requests.Session(); n=lnonce(c); r=send(c,'phone',X,n); ok('ورود: در حالت آزمایشی به شماره‌ی دیگر چیزی نمی‌رود',r.status_code==503 and 'هنوز برای همه' in r.text.encode().decode('unicode_escape',errors='ignore') or 'هنوز برای همه' in r.json()['data']['message'],r.text); ok('ورود: و درخواستی هم به پنل نرفت',not out())
    with cf.ThreadPoolExecutor(8) as e: rr=list(e.map(lambda _:send(c,'phone',T,n).status_code,range(8)))
    q=out(); ok('ورود: ۸ درخواست هم‌زمان، یک پیامک',len(q)==1 and rr.count(200)==1,rr); b=q[0]['body']; code=b['text']
    ok('ورود: شکل درخواست درست است',re.fullmatch(r'\d{6}',code) and b['to']==T and b['bodyId']=='111' and b['username']=='panel9' and b['password']==KEYV and q[0]['url'].startswith('https://') and q[0]['sslverify'] is not False and q[0]['method']=='POST',b)
    r=verify(c,'phone',T,code,n); ok('ورود: با کد، حساب ساخته و وارد شد',r.json()['success'] and inside(c)); dump=sql('select * from wp_cnl_sms'); ok('ورود: کد و شماره‌ی کامل در گزارش نیست',code not in dump and T not in dump,dump)
    c=requests.Session(); n=lnonce(c)
    for m,w in ((dict(code=0),'رمز'),(dict(code=-110),'کلید'),(dict(code=2),'اعتبار')):
        clear(); wp('delete_option("cnl_mp_pause");'); mock(**m); k=len(out()); r=send(c,'phone',T,n); ok(f'اختلال {m}: پیام مناسب به مشتری',r.status_code==502 and 'فرستاده نشد' in r.json()['data']['message'],r.text); clear(); r=send(c,'phone',T,n); ok(f'اختلال {m}: بعدش بی‌تماس با پنل متوقف می‌ماند',r.status_code==503 and len(out())==k+1 and 'ایمیل' in r.json()['data']['message'],(r.text,len(out())-k))
    t=s.get(B+'/wp-admin/').text; ok('اختلال: مدیر در پیشخوان خبردار می‌شود','ارسال پیامک موقتاً متوقف شد' in t)
    wp('delete_option("cnl_mp_pause");')
    for m in (dict(wperr='cURL error 28: Operation timed out after 15000 ms'),dict(wperr='cURL error 7: Failed to connect'),dict(http=500),dict(raw='{"Value":"","RetStatus":1}')):
        clear(); mock(**m); r=send(c,'phone',T,n); ok(f'اختلال {m}: خطای روشن و بدون توقف',r.status_code==502 and wp('echo null===cnl_mp_paused()?1:0;')=='1',r.text)
    r=[x['status'] for x in rows()][-4:]; ok('گزارش: قطعی و نامعلوم جدا هستند',r==['unknown','fail','unknown','unknown'],r); wipe(); clear(); save(s,daily='2',mode='test',phones=f'{T},{T2}'); wipe()
    a=send(c,'phone',T,n).status_code; b=send(c,'phone',T2,n).status_code; sql("update wp_cnl_hits set at=at-61"); d=send(c,'phone',T,n); ok('سقف روزانه‌ی کل سایت',(a,b,d.status_code)==(200,200,503) and len(out())==2,(a,b,d.text))
    logs=subprocess.run(f'cat {ST}/sites/new/wp-content/uploads/wc-logs/*login* {ST}/sites/new/wp-content/debug.log',shell=True,capture_output=True,text=True).stdout; codes=[l['body']['text'] for l in out()]; ok('هیچ کد یا کلیدی در فایل‌های گزارش نیست',KEYV not in logs and T not in logs and not [x for x in codes if x in logs])
    ok('صفحه‌ی ورود: گزینه‌ی شماره هست','cnl-tab-phone' in requests.get(B+'/my-account/').text); save(s,**{'rows[login][on]':None}); h=requests.get(B+'/my-account/').text; ok('پیامک ورود خاموش: فقط ایمیل','cnl-tab-phone' not in h and 'name="email"' in h)
def orders():
    s=setup(); mock(sleep=3); g=requests.Session(); g.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':'coin-reza'}); n=re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"',g.get(B+'/checkout/').text).group(1)
    t0=time.time(); r=g.post(B+'/?wc-ajax=checkout',data={**F,'billing_phone':'۰۹۱۲ ۱۱۱ ۰۰۰۱','woocommerce-process-checkout-nonce':n}).json(); dt=time.time()-t0; o=r['order_id']; k=wait(1,8); q=out()
    ok(f'سفارش مهمان: مشتری معطل پیامک نماند ({dt:.1f} ثانیه، پنل ۳ ثانیه)',r['result']=='success' and dt<3); ok('سفارش مهمان: یک پیامک، همان لحظه، با شماره‌ی سفارش',k==1 and q[0]['body']['to']==T and q[0]['body']['bodyId']=='221' and q[0]['body']['text'].count(';')==2 and q[0]['body']['text'].split(';')[0].translate(str.maketrans('۰۱۲۳۴۵۶۷۸۹','0123456789'))==str(o) and q[0]['t']-t0<4,q)
    ok('ثبت سفارش، پرداخت حساب نشد',wp(f'$o=wc_get_order({o});echo $o->get_status(),"|",$o->get_date_paid()?1:0;')=='cn-pay|0'); time.sleep(3.2); ok('یادداشت سفارش','«ثبت سفارش، کارت به کارت» به ملی‌پیامک داده شد' in notes(o),notes(o)); runas(); wp(f'$o=wc_get_order({o});cns_sms($o,"placed");$o->update_status("failed");$o->update_status("cn-pay");'); ok('کار زمان‌دار، صدا زدن دوباره و برگشت وضعیت، پیامک دوم نفرستاد',wait(2,2)==1,len(out()))
    mock(); c=login('email','ozv@example.test'); wipe(); o2,_=order(c,'coin-ahmad',billing_phone=T); ok('سفارش عضو: یک پیامک',wait(1)==1 and wp(f'echo wc_get_order({o2})->get_customer_id()>0?1:0;')=='1' and out()[0]['body']['bodyId']=='221')
    wipe(); o3,_=order(requests.Session(),'coin-naser',billing_phone=X); ok('شماره‌ی غیرآزمایشی: فقط یادداشت، بدون ارسال',wait(1,2)==0 and 'فرستاده نشد' in notes(o3) and 'مهلت واریز' in notes(o3),notes(o3))
    mock(code=2); o4,_=order(requests.Session(),'coin-thaler',billing_phone=T); wait(1); ok('اعتبار تمام: سفارش ثبت شد و خطا در یادداشت است','اعتبار پنل کافی نیست' in notes(o4) and 'دوباره امتحان می‌شود' in notes(o4),notes(o4)); mock(); wp('delete_option("cnl_mp_pause");'); runas(); ok('بعد از شارژ، خودکار یک بار فرستاده شد',[x['status'] for x in rows() if x['order']==str(o4)]==['fail','ok'],rows()); runas(); ok('و دیگر تکرار نشد',len([x for x in rows() if x['order']==str(o4)])==2)
    wipe(); mock(wperr='cURL error 28: Operation timed out'); o5,_=order(requests.Session(),'medal-coronation',billing_phone=T); wait(1); mock(); runas(); ok('جواب نامعلوم: دوباره فرستاده نمی‌شود تا تکراری نشود',len(out())==1 and rows()[-1]['status']=='unknown',(len(out()),rows()[-1]))
    wipe(); mock(code=-4); o6,_=order(requests.Session(),'medal-cyrus',billing_phone=T); wait(1); mock(); runas(); ok('پترن تأییدنشده: بی‌تلاش بیهوده',len(out())==1 and 'هنوز تأیید نشده' in notes(o6))
def ship():
    s=setup(); o,_=order(requests.Session(),'coin-reza',billing_phone=T); wait(1); ready(o); wipe()
    wp(f'wc_get_order({o})->update_status("cn-shipped");'); ok('مرسوله: «ارسال شده» بدون کد، پیامک ندارد',wait(1,2)==0); TR='123456789012345678901234'
    p=edit(s,o,'cn-shipped',TR); 
    with cf.ThreadPoolExecutor(4) as e: list(e.map(lambda _:p(),range(4)))
    q=(wait(1),out())[1]; ok('مرسوله: با ثبت کد، از ۴ ذخیره‌ی هم‌زمان یک پیامک با شماره‌ی سفارش و کد',len(q)==1 and q[0]['body']['bodyId']=='331' and q[0]['body']['text'].endswith(';'+TR) and q[0]['body']['text'].split(';')[0].translate(str.maketrans('۰۱۲۳۴۵۶۷۸۹','0123456789'))==str(o),q)
    edit(s,o,'cn-shipped',TR)(); wp(f'wc_get_order({o})->update_status("cn-ready");wc_get_order({o})->update_status("cn-shipped");'); ok('مرسوله: ذخیره‌ی دوباره و رفت‌وبرگشت وضعیت، تکرار نشد',wait(2,2)==1)
    edit(s,o,'cn-shipped','999')(); ok('مرسوله: کد اصلاح‌شده یک بار دیگر می‌رود',wait(2)==2 and out()[1]['body']['text'].endswith(';999'))
    o,_=order(requests.Session(),'coin-ahmad',billing_phone=T); wait(3); ready(o); wipe(); edit(s,o,'processing',TR)(); ok('مرسوله: کد بدون «ارسال شده»، پیامک ندارد',wait(1,2)==0); edit(s,o,'cn-shipped',TR)(); ok('مرسوله: کد از قبل ثبت بود، با تغییر وضعیت یک پیامک رفت',wait(1)==1)
    o,_=order(requests.Session(),'coin-naser',billing_phone=T); wait(2); ready(o); wipe(); edit(s,o,'cn-shipped',TR)(); ok('مرسوله: کد و وضعیت در یک ذخیره، یک پیامک',wait(2,3)==1,out())
    o,_=order(requests.Session(),'coin-thaler',billing_phone=T); wait(2); ready(o); wipe(); mock(code=-4); edit(s,o,'cn-shipped',TR)(); wait(1); mock(); edit(s,o,'cn-shipped',TR)(); ok('مرسوله: بعد از خطای قطعی، ذخیره‌ی دوباره می‌فرستد',wait(2)==2 and rows()[-1]['status']=='ok',rows()[-2:])
    o,_=order(requests.Session(),'medal-cyrus',billing_phone=T); wait(2); ready(o); wipe(); edit(s,o,'cn-shipped',TR,sms=False)(); ok('مرسوله: مدیر تیک پیامک را برداشت، پیامک نرفت',wait(1,2)==0)
    save(s,**{'rows[tracking][on]':None}); o,_=order(requests.Session(),'medal-coronation',billing_phone=T); wait(1); ready(o); wipe(); edit(s,o,'cn-shipped',TR)(); ok('مرسوله: خاموش که باشد نمی‌رود',wait(1,2)==0)
def modes():
    s=setup(mode='live'); ok('حالت واقعی با فروشگاه آزمایشی: هنوز فقط شماره‌ی آزمایشی',wp('echo cnl_mp_mode();')=='test' and 'فعلاً فقط به شماره‌های آزمایشی' in s.get(B+'/wp-admin/'+UI).text)
    wp('update_option("cns_options",["trial"=>"no","open_customer"=>0,"open_ip"=>0,"sms"=>cns_options()["sms"]]);'); c=requests.Session(); r=send(c,'phone',X); ok('حالت واقعی: همه‌ی مشتری‌ها',r.ok and out()[-1]['body']['to']==X,r.text)
    save(s,mode='off'); clear(); wipe(); ok('خاموش: هیچ پیامکی و بدون گزینه‌ی شماره','cnl-tab-phone' not in requests.get(B+'/my-account/').text and send(c,'phone',T).status_code==400 and not out())
    ok('متغیر: «;»، لینک و خالی پاک می‌شود',wp('echo cnl_mp_clean_var("الف;ب https://x.ir/a?b=1 ج"),"|",cnl_mp_clean_var("");')=='الف،ب ج|-')
    for v,rs,want in (('-5',35,-5),('0',-110,-110),('0',35,0),('2',2,2),('',-111,-111)): mock(raw=json.dumps({'Value':v,'RetStatus':rs})); g=wp('echo json_encode(cnl_mp_call("BaseServiceNumber",["text"=>"1"])->get_error_data()["code"]);'); ok(f'خواندن خطا {v}/{rs}',g==str(want),g)
for g in (os.environ.get('G') or 'upgrade,panel,otp,orders,ship,modes').split(','): print('==',g,flush=True); globals()[g]()
reset(); done()
