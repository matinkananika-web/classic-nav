# تست‌های مرحله‌ی ۳ فروشگاه: تأیید موجودی، تعداد، وضعیت‌ها، مهلت‌ها، محدودیت سفارش، پیامک. T=limits python3 test_shop.py فقط یک گروه را اجرا می‌کند
import os,sys; D=os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0,D); sys.argv=['x']; src=open(D+'/test_stage2.py').read()
exec(src[:src.index('def rejects():')])
import time
def php(c): return wp(c)
def opt(**k): php('update_option("cns_options",array_merge((array)get_option("cns_options",[]),json_decode(\''+json.dumps(k)+'\',true)));')
def fresh(): reset(); php('update_option("cns_options",["trial"=>"yes"]);')
def setstock(k,n,conf='no'): php(f'$p=wc_get_product({P[k]["id"]});$p->set_stock_quantity({n});$p->update_meta_data("_cn_stock_confirmed","{conf}");$p->save();')
def mk(k,phone='09120000001',st='cn-stock',q=1): return int(php(f'$o=wc_create_order(["status"=>"pending"]);$o->add_product(wc_get_product({P[k]["id"]}),{q});$o->set_billing_phone("{phone}");$o->set_billing_first_name("آزمون");$o->set_payment_method("cncr");$o->calculate_totals();$o->save();$o->update_status("{st}");echo $o->get_id();'))
def st(o): return php(f'echo wc_get_order({o})->get_status();')
PAID=['processing','cn-ready','cn-shipped','completed']
def paynow(o): return php(f'$r=cns_confirm_payment(wc_get_order({o}),"آزمون: واریز دیده شد");echo is_wp_error($r)?$r->get_error_message():"ok";')
def to(o,s):
    if s=='refunded': php(f'wc_create_refund(["order_id"=>{o},"amount"=>wc_get_order({o})->get_remaining_refund_amount(),"reason"=>"آزمون بازپرداخت"]);'); return
    if s in PAID+['cn-returned'] and st(o) not in PAID: paynow(o)
    if s=='completed': php(f'cns_deliver(wc_get_order({o}),"staff","آزمون: رسید پست");'); return
    if s!='processing': php(f'wc_get_order({o})->update_status("{s}");')
def age(o,h): php(f'$o=wc_get_order({o});$o->update_meta_data("_cns_since",time()-{h}*3600);$o->save();')
def tick(): php('do_action("cns_deadlines_tick");')
def notes(o): return php(f'foreach(wc_get_order_notes(["order_id"=>{o}]) as $n)echo $n->content,"\\n---\\n";')
def confirm_gate():
    fresh(); ok('آزمایشی: تأییدنشده قابل خرید',tryadd(P['COIN-REZA'])[2]==[1]*4)
    opt(trial='no'); r=[tryadd(x) for x in P.values() if x['st']=='buyable']; ok('نهایی: هر ۱۸ کالای تأییدنشده از ۴ راه رد شدند',len(r)==18 and all(a[2]==[0]*4 for a in r),r)
    h=requests.get(P['COIN-REZA']['url']).text; ok('صفحه‌ی کالا: قیمت و استعلام، بدون دکمه‌ی خرید','order-button' not in h and 'استعلام موجودی در واتس‌اپ' in h)
    php(f'$p=wc_get_product({P["COIN-REZA"]["id"]});$p->update_meta_data("_cn_stock_confirmed","yes");$p->save();'); ok('بعد از تأیید مدیر قابل خرید',tryadd(P['COIN-REZA'])[2]==[1]*4)
    opt(trial='yes'); php('update_option("blog_public",1);'); ok('حالت آزمایشی با عمومی شدن سایت بی‌اثر شد',tryadd(P['COIN-AHMAD'])[2]==[0]*4); php('update_option("blog_public",0);')
    ok('۶ کالای استعلامی استعلامی ماندند',sum(state(k)[0]=='inquiry' for k in P)==6)
def quantity():
    fresh(); k='MEDAL-CORONATION'; h=requests.get(P[k]['url']).text; ok('موجودی ۱: انتخاب تعداد نیست','data-qty' not in h)
    setstock(k,3); h=requests.get(P[k]['url']).text; ok('موجودی ۳: انتخاب تعداد هست',f'data-max="3"' in h)
    ok('در کارت‌های ویترین نیست','data-qty' not in requests.get(B+'/shop/').text)
    s=requests.Session(); f=lambda op,q:s.post(B+'/?wc-ajax=cn_bag',data={'op':op,'id':k.lower(),'qty':q}).json()
    ok('افزودن ۲ عدد',f('add',2)['ok'] and cart(s)['items_count']==2); ok('۳ عدد',f('set',3)['ok'] and cart(s)['items_count']==3); ok('۴ عدد رد',not f('set',4)['ok'] and cart(s)['items_count']==3)
    j='COIN-REZA'; ok('کالای تک: ۲ عدد رد',not s.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':j.lower(),'qty':2}).json()['ok'] or cart(s)['items_count']==4)
    f('set',2); r=buy(s,nonce(s)); ok('سفارش ۲ عددی، ۱ ماند',r['result']=='success' and state(k)[1]==1,(r,state(k)))
def statuses():
    fresh(); ks=[k for k in P if P[k]['st']=='buyable']
    o=mk('COIN-REZA'); ok('ثبت: کالا کنار گذاشته شد',state('COIN-REZA')[:2]==['sold',0])
    for s in ['cn-pay','cn-review','processing','cn-ready','cn-shipped','completed']: to(o,s); ok('→ '+s,st(o)==s and state('COIN-REZA')[1]==0)
    ok('پرداخت‌شده حساب می‌شود',php(f'$o=wc_get_order({o});$o->set_status("cn-ready");echo $o->is_paid()?1:0;')=='1')
    to(o,'cn-returned'); ok('مرجوع: خودکار برنمی‌گردد',state('COIN-REZA')[1]==0); php(f'do_action("woocommerce_order_action_cns_restock",wc_get_order({o}));'); ok('برگرداندن دستی به موجودی',state('COIN-REZA')[:2]==['buyable',1],state('COIN-REZA'))
    to(o,'refunded'); ok('بازپرداخت',st(o)=='refunded')
    n=notes(o); [ok('پیامک آزمایشی: '+x,f'«{x}»' in n) for x in ['دریافت رسید','تأیید پرداخت','ارسال سفارش، وقتی کد رهگیری هنوز ثبت نشده','بازپرداخت وجه']]
    a=mk('COIN-AHMAD'); to(a,'cancelled'); b=mk('COIN-AHMAD','09120000002'); to(a,'cn-stock'); ok('سفارش لغوشده وقتی کالا فروخته شده زنده نمی‌شود',st(a)=='cancelled' and state('COIN-AHMAD')[1]==0,(st(a),state('COIN-AHMAD')))
    to(b,'cancelled'); to(a,'cn-stock'); ok('وقتی کالا هست زنده می‌شود',st(a)=='cn-stock' and state('COIN-AHMAD')[1]==0)
    ok('یادداشت پیامک لغو','«لغو سفارش»' in notes(b))
    h=php(f'$o=wc_get_order({a});$o->update_meta_data("_cn_tracking","00123");$o->save();cns_confirm_payment($o,"آزمون");wc_get_order({a})->update_status("cn-shipped");'); ok('کد رهگیری با صفر اول','سفارش' in notes(a) and '00123' in notes(a))
def deadlines():
    fresh(); a=mk('COIN-REZA'); age(a,23); tick(); ok('۲۳ ساعت: لغو نشد',st(a)=='cn-stock'); age(a,25); tick(); ok('۲۵ ساعت بدون تأیید: لغو و آزاد شد',st(a)=='cancelled' and state('COIN-REZA')[:2]==['buyable',1])
    a=mk('COIN-REZA'); php(f'$o=wc_get_order({a});$o->update_meta_data("_cncr_receipt","x.jpg");$o->save();'); age(a,99); tick(); ok('با رسید لغو نشد، علامت خورد',st(a)=='cn-stock' and 'منتظر بررسی' in notes(a))
    b=mk('COIN-AHMAD'); to(b,'cn-pay'); age(b,37); tick(); ok('یادآوری مهلت پرداخت یک بار',notes(b).count('«یادآوری پایان مهلت پرداخت»')==1); tick(); ok('تکرار نشد',notes(b).count('«یادآوری پایان مهلت پرداخت»')==1,notes(b))
    age(b,999); tick(); tick(); ok('مهلت پرداخت گذشته: لغو نشد، یک علامت',st(b)=='cn-pay' and notes(b).count('منتظر بررسی')==1)
    to(b,'cn-stock'); age(b,999); tick(); ok('شماره کارت دیده شده و برگشته: لغو نشد',st(b)=='cn-stock')
    for s in ['cn-review','processing','cn-ready','cn-shipped','cn-returned']: to(b,s); age(b,9999); tick(); ok('مهلت گذشته در '+s+' لغو نشد',st(b)==s)
    c=mk('COIN-NASER'); opt(hours={'cn-stock':0}); age(c,999); tick(); ok('مهلت صفر: بدون لغو',st(c)=='cn-stock'); opt(hours={'cn-stock':2}); tick(); ok('مهلت از پنل عوض شد → لغو',st(c)=='cancelled')
def limits():
    fresh(); ks=[k for k in P if P[k]['st']=='buyable']
    def b(k,phone,s=None): s=s or requests.Session(); bag(s,k); return buy(s,nonce(s),billing_phone=phone)
    r=[b(ks[i],'09121111111')['result'] for i in range(3)]; ok('سقف ۲ سفارش باز برای هر شماره',r==['success','success','failure'],r)
    ok('رقم فارسی همان شماره است',b(ks[3],'۰۹۱۲۱۱۱۱۱۱۱')['result']=='failure')
    ss=[]
    for k in ks[4:8]: s=requests.Session(); bag(s,k); ss.append((s,nonce(s)))
    with cf.ThreadPoolExecutor(4) as e: r=list(e.map(lambda t:buy(*t,billing_phone='09122222222')['result'],ss))
    ok('۴ سفارش هم‌زمان یک شماره: فقط ۲ تا',r.count('success')==2,r)
    r=[b(ks[i],f'0913000000{i}')['result'] for i in (8,9)]; ok('سقف ۵ سفارش باز از یک اینترنت',r==['success','failure'],r)
    fresh(); opt(open_ip=0)
    for i in range(3): o=mk(ks[i],'09125555555'); to(o,'cn-pay'); to(o,'cancelled')
    r=b(ks[3],'09125555555'); ok('سه سفارش رهاشده → تماس بگیرید',r['result']=='failure' and 'تماس' in r['messages'],r)
    for i in range(3): o=mk(ks[i],'09126666666'); to(o,'cancelled')
    ok('لغو پیش از تأیید موجودی به حساب مشتری نیست',b(ks[3],'09126666666')['result']=='success')
def storeapi():
    fresh(); s=requests.Session(); x=P['COIN-REZA']; n=s.get(B+'/wp-json/wc/store/v1/cart').headers['Nonce']; s.post(B+'/wp-json/wc/store/v1/cart/add-item',json={'id':x['id'],'quantity':1},headers={'Nonce':n})
    def c(phone,adr='تهران، خیابان آزمایش، پلاک ۱'): a=dict(first_name='آ',last_name='ب',address_1=adr,address_2='',company='',city='تهران',state='THR',postcode='1234567890',country='IR',phone=phone,email='a@example.test'); return s.post(B+'/wp-json/wc/store/v1/checkout',json={'billing_address':a,'shipping_address':a,'payment_method':'cncr'},headers={'Nonce':n})
    r=c('123'); ok('Store API: شماره‌ی غلط رد شد',r.status_code==400,r.text[:200])
    mk('COIN-AHMAD','09127777777'); mk('COIN-NASER','09127777777'); r=c('09127777777'); ok('Store API: سقف سفارش باز',r.status_code==400 and 'سقف' in r.json()['message'],r.text[:300])
def nosms():
    php('update_option("cnl_settings",array_merge(cnl_settings(),["provider"=>"ippanel","api_key"=>"x","sender"=>"3000"]));'); opt(sms_mode='live')
    ok('حالت آزمایشی: پیامک واقعی ممکن نیست',php('echo cns_sms_live()?1:0;')=='0'); opt(trial='no'); ok('فقط با هر سه شرط واقعی می‌شود',php('echo cns_sms_live()?1:0;')=='1')
    out=php('add_filter("pre_http_request",function($p,$a,$u){echo $u,"|",$a["body"];return ["response"=>["code"=>200],"body"=>"{\\"meta\\":{\\"status\\":true}}","headers"=>[],"cookies"=>[]];},10,3);echo "|",cns_sms_provider("09121234567","متن")===true?"OK":"NO";'); ok('شکل درخواست پنل (ساختگی)','edge.ippanel.com' in out and '+989121234567' in out and out.endswith('OK'),out)

def staffguard():
    fresh(); [ (lib.staff(n,r),lib.enroll(n)) for n,r in (('ord','cn_orders'),('fin','cn_finance'))]; o=mk('COIN-REZA'); php(f'$o=wc_get_order({o});$o->set_payment_method("cncr");$o->save();')
    def pick(n,status,**k):
        s,_=lib.full(n); u=B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}'; h=s.get(u).text; f=h[h.index('<form name="order"'):]; f=f[:f.index('</form>')]; d=[]
        for m in re.finditer(r'<input\b[^>]*>',f):
            a=dict(re.findall(r'([\w-]+)="([^"]*)"',m.group(0)))
            if a.get('name') and a.get('type') not in('submit','button','file','checkbox','radio'): d.append((lib.html.unescape(a['name']),lib.html.unescape(a.get('value',''))))
        for m in re.finditer(r'<select\b[^>]*name="([^"]+)"[^>]*>(.*?)</select>',f,re.S): v=re.search(r'<option(?=[^>]*selected)[^>]*value="([^"]*)"',m.group(2)); d.append((m.group(1),v.group(1) if v else ''))
        r=s.post(u,data=[x for x in d if x[0]!='order_status']+[('order_status','wc-'+status)]+list(k.items())); return r.status_code if r.ok else print('  ذخیره نشد',r.status_code,re.sub('<style.*?</style>|<[^>]+>','',r.text,flags=re.S).split()[:40])
    pick('ord','cn-pay'); ok('مسئول سفارش: تأیید موجودی از فهرست، شماره‌ی کارت را هم باز کرد',st(o)=='cn-pay' and php(f'echo wc_get_order({o})->get_meta("_cncr_confirmed")?1:0;')=='1',st(o))
    for x in ('processing','cn-ready','cn-shipped','completed'): pick('ord',x); ok('مسئول سفارش نمی‌تواند پرداخت را تأیید کند: '+x,st(o)=='cn-pay' and php(f'echo wc_get_order({o})->get_date_paid()?1:0;')=='0',st(o))
    ok('تلاشش در یادداشت سفارش ثبت شد','پرداخت این سفارش تأیید نشده' in notes(o)); pick('fin','processing'); ok('مسئول مالی هم با عوض کردن وضعیت، پرداخت را تأیید نمی‌کند',st(o)=='cn-pay',st(o)); pick('fin','cn-pay',cns_confirm='واریز دیده شد',cns_confirm_go='1'); ok('مسئول مالی با دکمه و دلیل، پرداخت را تأیید کرد',st(o)=='processing' and php(f'echo wc_get_order({o})->get_date_paid()?1:0;')=='1',st(o))
    pick('ord','cn-shipped'); ok('بعد از تأیید پرداخت، مسئول سفارش ارسال را ثبت می‌کند',st(o)=='cn-shipped',st(o))
    a=mk('COIN-AHMAD'); php(f'$o=wc_get_order({a});$o->set_payment_method("cncr");$o->update_meta_data("_cncr_receipt","x.jpg");$o->save();$o->update_status("cn-review");cncr_reject(wc_get_order({a}),"ناخوانا");'); ok('رد رسید، سفارش را به انتظار پرداخت برگرداند',st(a)=='cn-pay',st(a)); age(a,9999); tick(); ok('سفارش با رسید ردشده خودکار لغو نمی‌شود',st(a)=='cn-pay',st(a))

for f in (os.environ.get("T") or "confirm_gate,quantity,statuses,deadlines,limits,storeapi,nosms,staffguard").split(","):
    print("==",f); globals()[f]()
reset(); print(sum(res),"از",len(res))
