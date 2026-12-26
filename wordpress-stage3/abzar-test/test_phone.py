from lib import *
for k in ('sms','mail'):
    try: os.remove(f'/tmp/{k}-cn_new.jsonl')
    except OSError: pass
wp('delete_option("cnl_db");'); wp('1;')  # کوچ شماره‌های نسخه‌ی قبل دوباره اجرا شود
wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","notify_template"=>"warn","email"=>"yes","ip_hourly"=>30]);')
# ---- کد یک‌بارمصرف
A='09120000001'; s=requests.Session(); n=lnonce(s)
r=send(s,'phone',A,n); ok('کد: درخواست اول فرستاده شد',r.ok,r.text); c1=smscode(A)
r=send(s,'phone',A,n); ok('کد: درخواست دوم زیر یک دقیقه رد شد',r.status_code==429 and r.json()['data'].get('wait'),r.text)
sql('update wp_cnl_hits set at=at-61'); r=send(s,'phone',A,n); c2=smscode(A); ok('کد: بعد از یک دقیقه کد تازه رفت',r.ok and c1!=c2,r.text)
r=verify(s,'phone',A,c1,n); ok('کد: کد قبلی بعد از کد تازه باطل است',r.status_code==400,r.text)
r=verify(s,'phone',A,c2,n); ok('کد: کد درست پذیرفته شد و حساب ساخته شد',r.json()['success'],r.text)
s2=requests.Session(); n2=lnonce(s2); r=verify(s2,'phone',A,c2,n2); ok('کد: استفاده‌ی دوباره از همان کد رد شد',r.status_code==400 and not inside(s2),r.text)
clear(); send(s2,'phone',A,n2); c=smscode(A); bad='111111' if c!='111111' else '222222'
rs=[verify(s2,'phone',A,bad,n2) for _ in range(5)]; r=verify(s2,'phone',A,c,n2); ok('کد: بعد از ۵ اشتباه، کد درست هم رد می‌شود',r.status_code==400 and not inside(s2),r.text)
clear(); send(s2,'phone',A,n2); c=smscode(A); sql('update wp_cnl_codes set expires=unix_timestamp()-1'); r=verify(s2,'phone',A,c,n2); ok('کد: کد منقضی رد شد',r.status_code==400 and 'تمام شده' in r.json()['data']['message'],r.text)
clear(); send(s2,'phone',A,n2); c=smscode(A)
def one(_): x=requests.Session(); m=lnonce(x); return x,m
with cf.ThreadPoolExecutor(8) as e: xs=list(e.map(one,range(8)))
with cf.ThreadPoolExecutor(8) as e: rr=list(e.map(lambda t:verify(t[0],'phone',A,c,t[1]).json()['success'],xs))
ok('کد: از ۸ درخواست هم‌زمان با یک کد فقط یکی وارد شد',rr.count(True)==1,rr)
clear(); send(s2,'phone',A,n2); c=smscode(A); guesses=[str(200000+i) for i in range(16)]
with cf.ThreadPoolExecutor(16) as e: list(e.map(lambda g:verify(s2,'phone',A,g,n2),guesses))
ok('کد: ۱۶ حدس هم‌زمان هم از سقف ۵ رد نشد',int(sql('select ifnull(max(tries),5) from wp_cnl_codes'))<=5 and verify(s2,'phone',A,c,n2).status_code==400)
clear(); got=[]
for i in range(7): got.append(send(s2,'phone',A,n2).status_code); sql('update wp_cnl_hits set at=at-61')
ok('کد: سقف ۵ کد در ساعت برای هر شماره',got==[200]*5+[429]*2,got)
clear(); got=[send(s2,'phone','0912000%04d'%(100+i),n2).status_code for i in range(32)]; ok('کد: سقف ۳۰ درخواست در ساعت برای هر IP',got==[200]*30+[429]*2,got)
clear(); open('/tmp/smsfail','w'); send(s2,'phone',A,n2); fail=smscode(A); os.remove('/tmp/smsfail')
logs=sql('select message from wp_woocommerce_log')+subprocess.run('cat /home/user/stage2/sites/new/wp-content/uploads/wc-logs/*login* /home/user/stage2/sites/new/wp-content/debug.log',shell=True,capture_output=True,text=True).stdout
ok('کد: خطای پیامک ثبت شد ولی کد، شماره و کلید در آن نیست','Code not sent' in logs and fail not in logs and A not in logs and 'SECRETKEY99' not in logs,logs[-300:])
allcodes=set(l['body']['token'] for l in lines('sms')); ok('کد: هیچ‌کدام از کدهای این تست در هیچ گزارشی نیست',not [c for c in allcodes if re.search(r'(?<!\d)'+c+r'(?!\d)',logs)])
r=verify(s2,'phone',A,fail,n2); ok('کد: کدی که پیامکش نرفت قابل استفاده نیست',r.status_code==400)
ok('کد: کد و شماره در نشانی درخواست پیامک نیست',all(l['method']=='POST' and '?' not in l['url'] for l in lines('sms')))
clear(); send(s2,'email','m1@example.test',n2); m=lines('mail')[-1]; ok('کد: کد در موضوع ایمیل نیست',not re.search(r'\d{6}',m['subject']))
src=subprocess.run("grep -rnP '(?<!\\d)(123456|111111|000000)(?!\\d)' /home/user/classic-nav/wordpress-stage3/classicnav-*/ --include=*.php --include=*.js | grep -v '09123456789\|classicnav-invoice/lib/'",shell=True,capture_output=True,text=True).stdout; ok('کد: کد ثابت یا آزمایشی در افزونه‌ها نیست',src=='',src)
r=requests.post(AJ,data={'action':'cnl_send','nonce':'bad','method':'phone','id':A}); ok('کد: درخواست بدون نشانه‌ی امنیتی رد شد',r.status_code==403)
# ---- شماره‌ی موبایل
O='09120000010';N='09120000011'; a=login('phone',O); u=sql(f"select user_id from wp_cnl_phones where phone='+98{O[1:]}'"); g=lambda:sql(f'select phone from wp_cnl_phones where user_id={u}')
row=sql(f"select user_login,display_name,user_nicename from wp_users where ID={u}"); ok('شماره: شماره در نام کاربری و نام نمایشی مشتری نیست','912' not in row,row)
ok('شماره: شماره‌ی ورود خودکار در صورتحساب نوشته نشد',sql(f"select count(*) from wp_usermeta where user_id={u} and meta_key='billing_phone' and meta_value<>''")=='0')
old=login('phone',O) # دستگاه دوم
r=details(a,cnl_phone=N); ok('شماره: ذخیره‌ی فرم به مرحله‌ی تأیید رفت و شماره عوض نشد','verify=1' in r.url and g()=='+98'+O[1:],(r.url,g()))
ok('شماره: شماره‌ی تازه در نشانی صفحه نیست',N[1:] not in r.url)
clear(); r=change(a,'verify',code='123123',method='phone'); ok('شماره: بدون کد، تأیید هویت رد شد',not r.json()['success'])
r=change(a,'send',method='phone'); ok('شماره: کد اول به شماره‌ی فعلی رفت',r.ok and lines('sms')[-1]['body']['receptor']==O,r.text)
co=smscode(O); x=requests.Session(); r=verify(x,'phone',O,co); ok('شماره: کد تأیید هویت برای ورود به کار نمی‌آید',not r.json()['success'])
r=change(a,'verify',code=co,method='phone'); ok('شماره: هویت تأیید شد و کد دوم به شماره‌ی تازه رفت',r.json()['success'] and lines('sms')[-1]['body']['receptor']==N,r.text)
ok('شماره: تا این‌جا شماره‌ی قبلی معتبر است',g()=='+98'+O[1:]); t=login('phone',O); ok('شماره: ورود با شماره‌ی قبلی هنوز کار می‌کند',inside(t))
r=change(a,'verify',code='999999'); ok('شماره: کد دوم اشتباه رد شد و شماره عوض نشد',not r.json()['success'] and g()=='+98'+O[1:])
# کد دوم پیش از ورودِ t فرستاده شده و هنوز معتبر است
r=change(a,'verify',code=smscode(N)); ok('شماره: با هر دو کد، شماره عوض شد',r.json()['success'] and g()=='+98'+N[1:],(r.text,g()))
w=lines('sms')[-1]['body']; ok('شماره: خبر به شماره‌ی قبلی رفت',w['receptor']==O and w['template']=='warn' and w['token']==N[-4:],w)
ok('شماره: دستگاه‌های دیگر بیرون شدند و همین دستگاه ماند',not inside(old) and not inside(t) and inside(a)); ok('شماره: تغییر در گزارش فعالیت‌ها ثبت شد',log('phone_changed')==1)
z=login('phone',O); ok('شماره: شماره‌ی قدیمی دیگر وارد این حساب نمی‌شود',sql(f"select user_id from wp_cnl_phones where phone='+98{O[1:]}'")!=u)
# شماره‌ی گرفته‌شده
details(z,cnl_phone=N); clear(); change(z,'send',method='phone'); change(z,'verify',code=smscode(O),method='phone'); r=change(z,'verify',code=smscode(N)); ok('شماره: شماره‌ی حساب دیگر، حتی با کد درست، وصل نشد',r.status_code==409 and g()=='+98'+N[1:] and sql(f"select count(*) from wp_cnl_phones where phone='+98{N[1:]}'")=='1',r.text)
P2='09120000020'; clear(); xs=[one(0) for _ in range(6)]; 
r=wp(f'$a=[];for($i=0;$i<2;$i++){{$a[]=cnl_create_user("phone","+98{P2[1:]}")->ID;}}echo count(array_unique($a)),"|",count(get_users(["meta_key"=>"cnl_phone","meta_value"=>"+98{P2[1:]}"]));'); ok('شماره: دو ساخت حساب با یک شماره، یک حساب داد',r=='1|1',r)
r=sql(f"insert into wp_cnl_phones values('+98{P2[1:]}',99999,1)"); ok('شماره: خود پایگاه داده شماره‌ی تکراری را نمی‌پذیرد',sql(f"select count(*) from wp_cnl_phones where phone='+98{P2[1:]}'")=='1')
ok('شماره: شماره‌ی مشترک نسخه‌ی قبل به هیچ حسابی وصل نشد، شماره‌ی سالم ماند',phone_of('dup1')==phone_of('dup2')=='' and phone_of('old1')=='+989121110001',[phone_of(x) for x in('dup1','dup2','old1')])
# صورتحساب مستقل
wp(f'update_user_meta({u},"billing_phone","09127777777");'); v=login('phone','09127777777'); ok('شماره: شماره‌ی صورتحساب کسی، ورود به حساب او نمی‌دهد',sql("select user_id from wp_cnl_phones where phone='+989127777777'")!=u)
oid,_=order(a,'coin-reza',billing_phone='09125550000'); ok('شماره: سفارش با شماره‌ی گیرنده‌ی دیگر ثبت شد و شماره‌ی ورود دست نخورد',g()=='+98'+N[1:] and wp(f'echo wc_get_order({oid})->get_billing_phone();')=='09125550000')
ok('شماره: فرم حساب شماره‌ی ورود را نشان می‌دهد، نه شماره‌ی گیرنده',N in a.get(B+'/my-account/edit-account/').text and '09125550000' not in a.get(B+'/my-account/edit-account/').text)
# ایمیل
e=login('email','e1@example.test'); r=details(e,account_email='victim@example.test'); ok('ایمیل: بدون تأیید عوض نمی‌شود',uid('victim@example.test')=='' and 'verify=1' in r.url,r.url)
h=e.get(B+'/my-account/').text; rn=e.get(B+'/wp-admin/admin-ajax.php?action=rest-nonce').text; r=e.post(B+'/wp-json/wp/v2/users/me',json={'email':'victim@example.test'},headers={'X-WP-Nonce':rn}); ok('ایمیل: از راه REST هم عوض نشد',uid('victim@example.test')=='',r.text[:200])
clear(); change(e,'send',method='email'); r1=change(e,'verify',code=mailcode('e1@example.test'),method='email'); r2=change(e,'verify',code=mailcode('victim@example.test')); ok('ایمیل: با دو کد عوض شد و خبرش به ایمیل قبلی رفت',uid('victim@example.test')!='' and lines('mail')[-1]['to']=='e1@example.test' and 'عوض شد' in lines('mail')[-1]['subject'],(r1.text,r2.text))
q=login('email','both@example.test'); r=details(q,account_email='both2@example.test',cnl_phone='09120000031'); clear(); change(q,'send',method='email'); change(q,'verify',code=mailcode('both@example.test'),method='email'); r=change(q,'verify',code=smscode('09120000031')); ok('شماره و ایمیل با هم: بعد از شماره، کد ایمیل تازه خواسته شد',r.json()['data'].get('to')=='both2@example.test',r.text); r=change(q,'verify',code=mailcode('both2@example.test')); ok('شماره و ایمیل با هم: هر دو با کد خودشان عوض شدند','redirect' in r.json()['data'] and uid('both2@example.test')!='',r.text)
d=login('email','can@example.test'); details(d,account_email='can2@example.test'); change(d,'cancel'); ok('انصراف: چیزی عوض نشد',uid('can@example.test')!='' and 'data-cnl-change' not in d.get(B+'/my-account/edit-account/?verify=1').text)
done()
