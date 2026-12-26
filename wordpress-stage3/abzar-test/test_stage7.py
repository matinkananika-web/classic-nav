# تجربه‌ی خرید مرحله‌ی هفتم از راه HTTP، همان‌طور که مرورگر می‌فرستد. اجرا: python3 test_stage7.py [پوشه] [نشانی] [پایگاه داده]
# پایگاه داده پیش از شروع نگه داشته می‌شود و در پایان همان برمی‌گردد. زیبال و پیامک ساختگی است.
import requests,re,json,subprocess,sys,html,time,concurrent.futures as cf
ST=sys.argv[1] if len(sys.argv)>1 else '/home/user/stage5'; B=sys.argv[2] if len(sys.argv)>2 else 'http://127.0.0.1:8135'; DB=sys.argv[3] if len(sys.argv)>3 else 'cn_s5'
SAVE='/tmp/test7-save.sql'
def wp(php,user=1):
    r=subprocess.run([ST+'/wp','eval',(f'wp_set_current_user({user});' if user else '')+php],capture_output=True,text=True)
    if r.returncode: print('WPERR',r.stderr[-400:],r.stdout[-300:])
    return r.stdout.strip()
res=[]
def ok(n,c,x=''): res.append((n,bool(c))); print('✓' if c else '✗ FAIL',n,'' if c else str(x)[:500],flush=True)
def text(t): return html.unescape(re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',re.sub(r'<(script|style).*?</\1>','',t,flags=re.S))))
def main(t): return t[t.index('<main'):t.index('</main>')]
def item(n=1,price=1500000,**k):
    extra=''.join(f'$p->update_meta_data("{a}","{b}");' for a,b in k.items())
    return wp(f'$p=new WC_Product_Simple();$p->set_props(["name"=>"کالای آزمون","sku"=>"T7-".wp_generate_password(6,false),"regular_price"=>"{price}","manage_stock"=>true,"stock_quantity"=>{n},"status"=>"publish"]);{extra}$p->save();echo $p->get_id(),"|",strtolower($p->get_sku());').split('|')
def bag(s,op,slug='',**k): return s.post(B+'/?wc-ajax=cn_bag',data={'op':op,'id':slug,**k}).json()
F=dict(billing_first_name='سارا',billing_last_name='آزمایشی',billing_phone='۰۹۱۲ ۰۰۰ ۰۰۰۰',billing_country='IR',billing_state='ESF',billing_city='کاشان',billing_address_1='خیابان نمونه، کوچه‌ی آزمایش',billing_plaque='۱۲',billing_unit='۳',billing_postcode='۱۲۳۴۵-۶۷۸۹۰',payment_method='cnzb')
def form(s):
    t=s.get(B+'/checkout/').text; g=lambda k:(re.search(rf'name="{k}"[^>]*value="(\w+)"',t) or ['',''])[1]
    return {'woocommerce-process-checkout-nonce':g('woocommerce-process-checkout-nonce'),'cns_once':g('cns_once')},t
def send(s,f,**k): return s.post(B+'/?wc-ajax=checkout',data={**F,**k,**f}).json()
def buy(s,slug,**k):
    bag(s,'add',slug); f,_=form(s); r=send(s,f,**k); assert r['result']=='success',r
    return int(r['order_id']),r['redirect']
def o(i,e): return wp(f'$o=wc_get_order({i});echo {e};')
def bank(url,good=True):
    i=url.rstrip('/').split('/')[-1] if 'start/' in url else url.split('zbm=')[1]; return i
def member(login='t7m'):
    s=requests.Session(); c=json.loads(wp(f'$u=get_user_by("login","{login}");$i=$u?$u->ID:wp_insert_user(["user_login"=>"{login}","user_pass"=>wp_generate_password(),"user_email"=>"{login}@example.test","role"=>"customer"]);update_user_meta($i,"cnl_phone","+989125550000");$e=time()+3600;$t=WP_Session_Tokens::get_instance($i)->create($e);echo json_encode([LOGGED_IN_COOKIE=>wp_generate_auth_cookie($i,$e,"logged_in",$t),"id"=>$i]);'))
    i=c.pop('id')
    for k,v in c.items(): s.cookies.set(k,v)
    return s,i
def due(i,sec=-5): wp(f'$o=wc_get_order({i});$o->update_meta_data(CNS_HOLD,time()+({sec}));$o->save_meta_data();global $wpdb;$wpdb->query("UPDATE {{$wpdb->prefix}}cnzb_tx SET created=created-3600,checked=0 WHERE order_id={i}");')

def basket():
    a,A=item(1); b,Bb=item(4,2000000); s=requests.Session()
    r=bag(s,'add',A); ok('افزودن به سبد',r['ok'],r)
    ok('سبد کالا را رزرو نمی‌کند',wp(f'echo wc_get_product({a})->get_stock_quantity();')=='1')
    s2=requests.Session(); ok('همان کالای تکی در سبد نفر دوم هم می‌رود',bag(s2,'add',A)['ok'])
    ok('کالای تکی دو تا نمی‌شود',not bag(s,'set',A,qty=2)['ok']); bag(s,'add',Bb)
    ok('کالای چندعددی تا سقف موجودی',bag(s,'set',Bb,qty=3)['ok'] and not bag(s,'set',Bb,qty=9)['ok'])
    t=main(s.get(B+'/cart/').text); x=text(t)
    ok('قیمت واحد و جمع هر کالا و مبلغ نهایی','۲٬۰۰۰٬۰۰۰' in x and '۶٬۰۰۰٬۰۰۰' in x and '۷٬۵۰۰٬۰۰۰' in x,x[:900])
    ok('کد کالا و دکمه‌ی ادامه','T7-' in x.upper() and 'ادامه و تکمیل سفارش' in x)
    ok('حذف و بازگرداندن',bag(s,'remove',A)['ok'] and bag(s,'add',A)['ok'])
    wp(f'$p=wc_get_product({a});$p->set_regular_price(1700000);$p->set_price(1700000);$p->save();'); x=text(main(s.get(B+'/cart/').text)); ok('تغییر قیمت در سبد گفته می‌شود','۱٬۷۰۰٬۰۰۰' in x and '۱٬۵۰۰٬۰۰۰' in x and 'قیمت' in x,x[:500])
    f,_=form(s); wp(f'$p=wc_get_product({a});$p->set_regular_price(1800000);$p->set_price(1800000);$p->save();'); r=send(s,f)
    ok('قیمت بعد از باز شدن فرم عوض شد: ثبت نمی‌شود و گفته می‌شود',r['result']=='failure' and 'قیمت' in text(r['messages']),r)
    f,_=form(s); wp(f'$p=wc_get_product({a});$p->set_stock_quantity(0);$p->save();'); r=send(s,f); ok('ناموجود شدن بعد از باز شدن فرم: ثبت نمی‌شود و گفته می‌شود',r['result']=='failure' and 'دیگر قابل خرید نیست' in text(r['messages']),r)
    for u in ('/cart/','/checkout/'):
        a,A=item(1); bag(s,'add',A); wp(f'$p=wc_get_product({a});$p->set_stock_quantity(0);$p->save();'); x=text(main(s.get(B+u).text)); ok('ناموجود شدن در سبد گفته می‌شود: '+u,'دیگر قابل خرید نیست' in x,x[:400])
    ok('سبد خالی طرح خودش را دارد','سبد خرید شما خالی است' in requests.get(B+'/cart/').text)
    n,N=item(1,0); wp(f'$p=wc_get_product({n});$p->set_regular_price("");$p->set_price("");$p->save();'); ok('کالای بی‌قیمت خریدنی نیست',not bag(requests.Session(),'add',N)['ok'])
    q,Q=item(1); wp(f'$p=wc_get_product({q});$p->set_manage_stock(false);$p->save();'); w=wp(f'echo wc_get_product({q})->is_purchasable()?"y":"n";'); ok('کالای بدون تعداد واقعی خریدنی نیست',w=='n' and not bag(requests.Session(),'add',Q)['ok'],w)

def checkout():
    a,A=item(1); s=requests.Session(); bag(s,'add',A); f,t=form(s)
    ok('پنج مرحله در بالا',all(x in text(main(t)) for x in ('سبد خرید','مشخصات گیرنده','بررسی سفارش','پرداخت','تکمیل سفارش')))
    m=main(t); ok('پرداخت آنلاین پیش‌فرض است',re.search(r'id="payment_method_cnzb"[^>]*checked',m) and not re.search(r'id="payment_method_cncr"[^>]*checked',m))
    for k,v,w in (('billing_phone','0912','موبایل'),('billing_postcode','1111111111','کد پستی'),('billing_state','','استان'),('billing_city','12','شهر'),('billing_plaque','','پلاک'),('billing_first_name','','نام')):
        r=send(s,f,**{k:v}); ok('خطای روشن برای '+w,r['result']=='failure' and w in text(r['messages']),r)
    r=send(s,f,cns_other='1'); ok('شخص دیگر بدون مشخصات پذیرفته نمی‌شود',r['result']=='failure' and 'گیرنده' in text(r['messages']),r)
    r=send(s,f,cns_other='1',cns_to_first='مریم',cns_to_last='نمونه',cns_to_phone='+98 935 111 2233',order_comments='زنگ نزنید'); ok('سفارش برای شخص دیگر ثبت شد',r['result']=='success',r)
    i=int(wp('echo wc_get_orders(["limit"=>1,"return"=>"ids"])[0];')); d=json.loads(o(i,'json_encode([$o->get_billing_phone(),$o->get_shipping_phone(),$o->get_shipping_first_name(),$o->get_billing_postcode(),$o->get_status(),$o->get_customer_note(),(int)$o->get_customer_id()])'))
    ok('رقم فارسی و قالب‌های موبایل یکدست شد؛ گیرنده جداست',d[:4]==['09120000000','09351112233','مریم','1234567890'] and d[4]=='cn-pay' and d[6]==0,d)
    ok('نشانی درگاه رسمی',r['redirect'].startswith('https://gateway.zibal.ir/start/'),r['redirect'])
    x=form(requests.Session())[1]; ok('فرم با سبد خالی باز نمی‌شود','name="billing_postcode"' not in x)
    # بدون جاوااسکریپت
    b,Bb=item(1); s=requests.Session(); bag(s,'add',Bb); f,_=form(s); r=s.post(B+'/checkout/',data={**F,**f,'payment_method':'cncr','woocommerce_checkout_place_order':'1'}); ok('ثبت سفارش بدون جاوااسکریپت هم کار می‌کند','order-received' in r.url,r.url)

def double():
    a,A=item(5); s=requests.Session(); bag(s,'add',A); f,_=form(s); n=int(wp('echo wc_get_orders(["limit"=>1,"return"=>"ids"])[0];'))
    jobs=[requests.Session() for _ in range(6)]
    for j in jobs: j.cookies.update(s.cookies)
    with cf.ThreadPoolExecutor(6) as p: rs=list(p.map(lambda j:send(j,f),jobs))
    c=int(wp(f'echo count(wc_get_orders(["limit"=>-1,"return"=>"ids","meta_key"=>CNS_ONCE,"meta_value"=>"{f["cns_once"]}"]));'))
    ok('شش بار زدن هم‌زمان دکمه: یک سفارش',c==1 and wp(f'echo wc_get_product({a})->get_stock_quantity();')=='4',(c,rs))
    r=send(s,f); ok('فرستادن دوباره بعد از قطع اینترنت: همان سفارش',r['result']=='success' and int(wp(f'echo count(wc_get_orders(["limit"=>-1,"return"=>"ids","meta_key"=>CNS_ONCE,"meta_value"=>"{f["cns_once"]}"]));'))==1,r)

def twenty():
    wp('update_option("cns_options",["open_ip"=>0,"open_customer"=>0]+(array)get_option("cns_options"));')
    for way in ('cnzb','cncr'):
        a,A=item(1); ready=[]
        def prep(k):
            s=requests.Session(); bag(s,'add',A); return s,form(s)[0],f'0912{k:07d}'
        with cf.ThreadPoolExecutor(8) as p: ready=list(p.map(prep,range(20)))
        with cf.ThreadPoolExecutor(20) as p: rs=list(p.map(lambda x:x[0].post(B+'/?wc-ajax=checkout',data={**F,**x[1],'billing_phone':x[2],'payment_method':way}).json(),ready))
        good=[r for r in rs if r.get('result')=='success']; n=int(wp(f'global $wpdb;echo count(array_filter(wc_get_orders(["limit"=>40,"status"=>["cn-pay","cn-review","processing"]]),function($o){{foreach($o->get_items() as $l)if($l->get_product_id()=={a})return true;return false;}}));'))
        ok(f'۲۰ خریدار هم‌زمان یک کالای تکی ({way}): فقط یک نفر',len(good)==1 and n==1 and wp(f'echo wc_get_product({a})->get_stock_quantity();')=='0',(len(good),n,[r.get('messages','')[:120] for r in rs if r.get('result')!='success'][:3]))
        ok('بقیه پیام روشن گرفتند',all(re.search('موجود|فروخته|رزرو|خرید',text(r.get('messages',''))) for r in rs if r.get('result')!='success'),[text(r.get('messages','')) for r in rs][:4])

import io; from PIL import Image
_b=io.BytesIO(); Image.new('RGB',(600,900),'#f6f5f4').save(_b,'PNG'); PNG=_b.getvalue()
def upload(s,url,data=None,name='r.png'):
    t=s.get(url).text; g=lambda k:(re.search(rf'name="{k}" value="([^"]*)"',t) or re.search(rf'name="{k}"[^>]*value="([^"]*)"',t) or ['',''])[1]
    return s.post(B+'/wp-admin/admin-post.php',data={'action':'cncr_upload','order_id':g('order_id'),'back':html.unescape(g('back')),'cncr_nonce':g('cncr_nonce')},files={'cncr_file':(name,data or PNG)})
def card():
    global CARD
    a,A=item(1); s=requests.Session(); i,url=buy(s,A,payment_method='cncr'); t=s.get(url).text; x=text(main(t))
    ok('شماره‌ی کارت بلافاصله بعد از ثبت','6037' in x and '۱٬۵۰۰٬۰۰۰ تومان' in x and '۱۵٬۰۰۰٬۰۰۰ ریال' in x,x[:700])
    ok('خوشامد، شماره‌ی سفارش و مهلت؛ بدون «سبد خالی»','از انتخاب شما سپاسگزاریم' in x and 'سبد خرید شما خالی' not in x and 'مهلت پرداخت' in x)
    ok('ثبت سفارش با پرداخت اشتباه گرفته نمی‌شود','پرداخت هنوز انجام نشده است' in x and not re.search(r'is-done[^>]*>[^<]*(<[^>]+>)*\s*پرداخت تأیید شد',t))
    d=int(o(i,'cns_due($o)-time()')); ok('مهلت واقعی ۳۰ دقیقه',1700<d<=1800,d)
    y=requests.get(B+f'/checkout/order-received/{i}/'); ok('بدون کلید: نه کارت، نه نام و نشانی','6037' not in y.text and 'خیابان نمونه' not in y.text)
    r=upload(s,url,b'<?php echo 1;','r.png'); ok('فایل جعلی رد شد','JPG' in text(r.text) and o(i,'$o->get_status()')=='cn-pay')
    r=upload(s,url); x=text(main(r.text)); ok('رسید رسید؛ کارت پنهان شد',o(i,'$o->get_status()')=='cn-review' and '6037' not in x and 'رسید' in x,x[:400])
    due(i); wp('cns_holds_run(true);cns_deadlines_run();'); ok('بعد از رسید، کالا با پایان مهلت آزاد نمی‌شود',o(i,'$o->get_status()')=='cn-review' and wp(f'echo wc_get_product({a})->get_stock_quantity();')=='0')
    wp(f'cncr_reject(wc_get_order({i}),"عکس خوانا نبود");'); x=text(main(s.get(url).text)); ok('رد رسید: دلیل و کارت دوباره دیده می‌شود، کالا نگه داشته شده','عکس خوانا نبود' in x and '6037' in x and o(i,'$o->get_status()')=='cn-pay',x[:500])
    upload(s,url); r=wp(f'$x=cncr_approve(wc_get_order({i}),"واریز در صورت‌حساب");echo is_wp_error($x)?$x->get_error_message():"ok";'); x=text(main(s.get(url).text)); ok('تأیید رسید: پرداخت‌شده',r=='ok' and o(i,'$o->get_status()')=='processing' and 'پرداخت تأیید شد' in x,r)
    CARD=(s,i,url,a)
def journey():
    s,i,url,a=CARD
    wp(f'$o=wc_get_order({i});$o->update_status("cn-prep");$o->update_status("cn-ready");')
    r=wp(f'$o=wc_get_order({i});$o->update_status("completed");echo wc_get_order({i})->get_status();'); ok('کارمند بدون مدرک تحویل نمی‌تواند تکمیل کند',r=='cn-ready',r)
    x=text(main(s.get(url).text)); ok('مرسوله‌ای که نرفته، کد رهگیری ندارد','کد رهگیری' not in x)
    wp(f'$_POST=["_cn_tracking"=>"۱۲۳۴۵ ۶۷۸۹","cns_carrier"=>array_key_first(cns_carriers()),"cns_ship_sms"=>"1","cns_ship_go"=>"1"];do_action("woocommerce_process_shop_order_meta",{i});')
    t=main(s.get(url).text); x=text(t); ok('ارسال: شرکت، کد، کپی و لینک در صفحه‌ی مشتری',o(i,'$o->get_status()')=='cn-shipped' and '123456789' in t and 'tracking.post.ir' in t and 'data-copy' in t,x[:500])
    p=requests.post(wp('echo cns_track_url();'),data={'cns_order':str(i),'cns_phone':'۰۹۱۲۰۰۰۰۰۰۰'}); y=text(main(p.text))
    ok('صفحه‌ی پیگیری با شماره و موبایل','تحویل پست شد' in y and '123456789' in p.text,y[:400]); ok('پیگیری نام، نشانی و مبلغ را لو نمی‌دهد',all(k not in p.text for k in ('سارا','خیابان نمونه','۱٬۵۰۰٬۰۰۰')))
    p=requests.post(wp('echo cns_track_url();'),data={'cns_order':str(i),'cns_phone':'09121111111'}); ok('با موبایل اشتباه چیزی گفته نمی‌شود','پیدا نشد' in p.text and 'تحویل پست شد' not in p.text)
    f=re.search(r'<form[^>]*>(?:(?!</form>).)*cns_got.*?</form>',t,re.S); d=dict(re.findall(r'name="([^"]+)"[^>]*value="([^"]*)"',f[0])) if f else {}; s.post(B+'/wp-admin/admin-post.php',data=d); ok('خریدار دریافت را تأیید کرد: تحویل مشتری شد',o(i,'$o->get_status()')=='completed' and json.loads(o(i,'json_encode(cns_delivered($o))'))['who']=='buyer',d)
    st=[k for k in ('سفارش ثبت شد','در انتظار پرداخت','رسید دریافت شد','پرداخت تأیید شد','در حال آماده‌سازی','بسته‌بندی شد','تحویل پست شد','تحویل مشتری شد') if k not in text(main(s.get(url).text))]; ok('همه‌ی مرحله‌ها در مسیر',not st,st)
    n=json.loads(o(i,'json_encode(array_map(fn($n)=>$n->content,wc_get_order_notes(["order_id"=>$o->get_id()])))')); sms=[re.search('«(.*?)»',k)[1] for k in n if 'پیامک آزمایشی' in k]; ok('پیامک هر مرحله یک بار (رسید و رد، دو بار واقعی)',all(sms.count(k)==1 for k in sms if 'رسید' not in k) and len(sms)>=7,sms); print('   ',sms[::-1])
    r=s.get(B+f'/?cnf={i}'); x=text(r.text); ok('فاکتور شماره‌دار','پرداخت‌شده' in x and re.search('۱۴۰۵-۰*[۱-۹]',x) and 'پیش‌فاکتور' not in x,x[:300]); no=o(i,'$o->get_meta("_cnf")["no"]')
    b,Bb=item(1); s2=requests.Session(); j,u=buy(s2,Bb,payment_method='cncr'); s2.get(u); x=text(s2.get(B+f'/?cnf={j}').text); ok('پیش از پرداخت: پیش‌فاکتور، پرداخت‌نشده، بدون شماره','پیش‌فاکتور' in x and 'پرداخت‌نشده' in x and 'شماره فاکتور' not in x,x[:300])
    ok('فاکتور دیگری دیده نمی‌شود',s2.get(B+f'/?cnf={i}').status_code==404 and s2.get(B+f'/?cnf={i}&pdf=1').status_code==404)
    upload(s2,u); wp(f'cncr_approve(wc_get_order({j}),"واریز در صورت‌حساب");'); n2=o(j,'$o->get_meta("_cnf")["no"]'); ok('شماره‌ها پشت سر هم',int(n2.split('-')[-1])==int(no.split('-')[-1])+1,(no,n2))
    wp(f'$o=wc_get_order({j});wc_create_refund(["order_id"=>{j},"amount"=>$o->get_total(),"reason"=>"آزمون"]);'); x=text(s2.get(u).text); y=text(s2.get(B+f'/?cnf={j}').text); ok('بازپرداخت در مسیر و فاکتور',('بازپرداخت' in x or 'بازگردانده' in x) and 'بازگردانده' in y,(o(j,'$o->get_status()'),y[:300]))
def online():
    a,A=item(1); s=requests.Session(); i,url=buy(s,A); tid=url.split('/')[-1]
    due(i); wp('cns_holds_run(true);'); ok('مهلت تمام، بدون پرداخت: کالا آزاد شد',o(i,'$o->get_status()')=='cancelled' and wp(f'echo wc_get_product({a})->get_stock_quantity();')=='1',o(i,'$o->get_status()'))
    i,url=buy(s,A); page=o(i,'$o->get_checkout_order_received_url()'); t=main(s.get(page).text); f=re.search(r'<form[^>]*>(?:(?!</form>).)*cns_drop.*?</form>',t,re.S); d=dict(re.findall(r'name="([^"]+)"[^>]*value="([^"]*)"',f[0])) if f else {}
    x=requests.post(B+'/wp-admin/admin-post.php',data=d); ok('غریبه نمی‌تواند سفارش را لغو کند',o(i,'$o->get_status()')=='cn-pay')
    s.post(B+'/wp-admin/admin-post.php',data=d); ok('لغو با خود خریدار و آزاد شدن فوری کالا',o(i,'$o->get_status()')=='cancelled' and wp(f'echo wc_get_product({a})->get_stock_quantity();')=='1',d)
    i,url=buy(s,A); page=o(i,'$o->get_checkout_order_received_url()'); t=main(s.get(page).text); f=[x for x in re.findall(r'<form.*?</form>',t,re.S) if 'cns_way' in x]; d=dict(re.findall(r'name="([^"]+)"[^>]*value="([^"]*)"',f[0])) if f else {}; s.post(B+'/wp-admin/admin-post.php',data=d); ok('عوض کردن روش به کارت‌به‌کارت در همان سفارش',o(i,'$o->get_payment_method()')=='cncr' and '6037' in main(s.get(page).text),(d,o(i,'$o->get_payment_method()')))
    wp('$x=get_option("woocommerce_cnzb_settings");$x["enabled"]="no";update_option("woocommerce_cnzb_settings",$x);'); b,Bb=item(1); s=requests.Session(); bag(s,'add',Bb); _,t=form(s); wp('$x=get_option("woocommerce_cnzb_settings");$x["enabled"]="yes";update_option("woocommerce_cnzb_settings",$x);$y=get_option("woocommerce_cncr_settings");$y["enabled"]="no";update_option("woocommerce_cncr_settings",$y);'); _,t2=form(s); wp('$y=get_option("woocommerce_cncr_settings");$y["enabled"]="yes";update_option("woocommerce_cncr_settings",$y);')
    ok('هر روش از پیشخوان خاموش و روشن می‌شود','payment_method_cnzb' not in t and 'payment_method_cncr' in t and 'payment_method_cnzb' in t2 and 'payment_method_cncr' not in t2)
def members():
    a,A=item(1); b,Bb=item(1); s,u=member(); i,url=buy(s,A,cns_save='1',billing_phone='09351234567',payment_method='cncr')
    k=json.loads(wp(f'echo json_encode([get_user_meta({u},"cnl_phone",true),get_user_meta({u},"billing_phone",true),count(cns_book({u})),wc_get_order({i})->get_customer_id()]);')); ok('شماره‌ی گیرنده، شماره‌ی ورود را عوض نکرد و نشانی ذخیره شد',k==['+989125550000','',1,u],k)
    bag(s,'add',Bb); _,t=form(s); ok('نشانی ذخیره‌شده در خرید بعدی','data-address=' in t and 'کاشان' in t)
    x=s.get(B+f'/my-account/view-order/{i}/').text; ok('پرداخت و مسیر در حساب مشتری','6037' in x and 'مسیر سفارش' in x)
    s3,u3=member('t7n'); y=s3.get(B+f'/my-account/view-order/{i}/').text; ok('عضو دیگر این سفارش را نمی‌بیند','6037' not in y and 'خیابان نمونه' not in y and s3.get(B+f'/?cnf={i}').status_code==404)
    x=s.get(B+'/my-account/edit-address/').text; ok('نشانی‌ها در حساب و دکمه‌ی حذف','cns_book_drop' in x and 'کاشان' in x)
def limits():
    u=wp('echo cns_track_url();'); r=[requests.post(u,data={'cns_order':str(9000+k),'cns_phone':'09120000001'}).text for k in range(15)]; ok('حدس زدن شماره‌ی سفارش بسته می‌شود','چند بار پشت سر هم' in r[-1] and 'پیدا نشد' in r[0])
    t=requests.get(u); ok('صفحه‌ی پیگیری noindex','noindex' in t.text)

subprocess.run(f'mysqldump -uroot {DB} > {SAVE}',shell=True,check=True)
try:
    for f in (basket,checkout,double,twenty,card,journey,online,members,limits):
        if len(sys.argv)>4 and f.__name__ not in sys.argv[4].split(','): continue
        print('—',f.__name__)
        try: f()
        except Exception as e: import traceback; ok(f.__name__+' تا پایان رفت',False,traceback.format_exc()[-900:])
finally: subprocess.run(f'mysql -uroot {DB} < {SAVE}',shell=True,check=True)
bad=[n for n,c in res if not c]; print(len(res)-len(bad),'/',len(res),bad)
