# تست‌های تازه: قفل پرداخت از همه‌ی راه‌ها، بازپرداخت، گزارش مالی، لغو هم‌زمان، تمدید، بازدید کم، پشتیبان، فرم تماس، هشدار ورود، نشت کد، خروج، پیامک
from lib import *
import glob,shutil,zipfile
A=B+'/wp-json/wc/v3/orders'; php=lambda c: wp('wp_set_current_user(1);'+c)
def reset(): subprocess.run(f'mysql -uroot cn_new < {ST}/s3.sql',shell=True,check=True); [os.path.exists(f'/tmp/{k}-cn_new.jsonl') and os.unlink(f'/tmp/{k}-cn_new.jsonl') for k in('sms','mail')]
def pid(k): return wp(f'echo wc_get_product_id_by_sku("{k}");')
def mk(k,st_='cn-pay',m='cncr'): return int(php(f'$o=wc_create_order(["status"=>"pending"]);$o->add_product(wc_get_product({pid(k)}),1);$o->set_billing_phone("09120000001");$o->set_billing_first_name("آزمون");$o->set_payment_method("{m}");$o->calculate_totals();$o->save();if("{st_}"!=="pending")$o->update_status("cn-stock");if(!in_array("{st_}",["cn-stock","pending"]))$o->update_status("{st_}");echo $o->get_id();'))
st=lambda o: wp(f'echo wc_get_order({o})->get_status();'); stock=lambda k: int(wp(f'echo (int)wc_get_product({pid(k)})->get_stock_quantity();')); paid=lambda o: wp(f'echo wc_get_order({o})->get_date_paid()?1:0;')=='1'
def rest(s): return {'X-WP-Nonce':s.get(AJ+'?action=rest-nonce').text}
def team():
    for n,r in (('ord','cn_orders'),('fin','cn_finance'),('mgr','shop_manager'),('boss','administrator')): staff(n,r); enroll(n)
    return {n:full(n)[0] for n in('ord','fin','mgr','boss')}
def form(s,o,skip=(),**k):
    u=B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}'; h=s.get(u).text; f=h[h.index('<form name="order"'):]; f=f[:f.index('</form>')]; d=[]
    for m in re.finditer(r'<input\b[^>]*>',f):
        a=dict(re.findall(r'([\w-]+)="([^"]*)"',m.group(0)))
        if a.get('name') and a.get('type') not in('submit','button','file','checkbox','radio'): d.append((html.unescape(a['name']),html.unescape(a.get('value',''))))
    for m in re.finditer(r'<select\b[^>]*name="([^"]+)"[^>]*>(.*?)</select>',f,re.S): v=re.search(r'<option(?=[^>]*selected)[^>]*value="([^"]*)"',m.group(2)); d.append((m.group(1),v.group(1) if v else ''))
    r=s.post(u,data=[x for x in d if x[0] not in k]+list(k.items())); assert r.ok,re.sub('<[^>]+>','',r.text)[:300]; return r.text
def bulk(s,o,x):
    n=re.search(r'name="_wpnonce" value="(\w+)"',s.get(B+'/wp-admin/admin.php?page=wc-orders').text).group(1); return s.get(B+'/wp-admin/admin.php',params={'page':'wc-orders','action':'mark_'+x,'action2':'-1','_wpnonce':n,'id[]':o},headers={'Referer':B+'/wp-admin/admin.php?page=wc-orders'},allow_redirects=False)
def paylock():
    S=team(); PAID=('processing','cn-ready','cn-shipped','completed'); o=mk('COIN-REZA')
    for who in('ord','mgr'):
        s=S[who]; h=rest(s); bad=[]
        for x in PAID:
            s.put(f'{A}/{o}',json={'status':x},headers=h); bad+=[('REST',x)] if st(o)!='cn-pay' else []
            s.put(B+f'/wp-json/wc/v2/orders/{o}',json={'status':x},headers=h); bad+=[('REST v2',x)] if st(o)!='cn-pay' else []
            s.post(A+'/batch',json={'update':[{'id':o,'status':x}]},headers=h); bad+=[('گروهی REST',x)] if st(o)!='cn-pay' else []
            form(s,o,order_status='wc-'+x); bad+=[('فرم',x)] if st(o)!='cn-pay' else []
            bulk(s,o,x); bad+=[('کار گروهی',x)] if st(o)!='cn-pay' else []
        ok(f'قفل پرداخت: «{ {"ord":"مسئول سفارش‌ها","mgr":"مدیر فروشگاه"}[who]}» از ۵ راه و ۴ وضعیت (۲۰ تلاش) نتوانست',not bad and not paid(o),bad)
        r=[s.put(f'{A}/{o}',json={'set_paid':True},headers=h).status_code,s.post(A+'/batch',json={'update':[{'id':o,'set_paid':True}]},headers=h).status_code,s.put(f'{A}/{o}',json={'meta_data':[{'key':'_cns_paid','value':{'how':'manual'}}]},headers=h).status_code]
        ok('قفل پرداخت: set_paid و تأیید ساختگی از REST بسته است',r==[403]*3 and st(o)=='cn-pay',r)
        s.put(f'{A}/{o}',json={'payment_method':'bacs','payment_method_title':'x'},headers=h); s.put(f'{A}/{o}',json={'status':'completed'},headers=h); a=st(o); s.put(f'{A}/{o}',json={'payment_method':'cncr','transaction_id':'FAKE'},headers=h); ok('قفل پرداخت: عوض کردن روش پرداخت و کد تراکنش هم راه فرار نیست',a=='cn-pay' and wp(f'echo wc_get_order({o})->get_transaction_id();')=='',a)
        for x in('cn-returned','completed'): s.put(f'{A}/{o}',json={'status':x},headers=h)
        a=st(o); s.put(f'{A}/{o}',json={'status':'cancelled'},headers=h); s.put(f'{A}/{o}',json={'status':'processing'},headers=h); ok('قفل پرداخت: از راه «مرجوع» یا «لغو» هم نمی‌شود دور زد',a=='cn-returned' and st(o)=='cancelled',(a,st(o))); php(f'wc_get_order({o})->update_status("cn-pay");')
        r=s.post(A,json={'status':'completed','payment_method':'bacs','line_items':[{'product_id':int(pid('COIN-AHMAD')),'quantity':1}]},headers=h).json(); n=r.get('id'); ok('قفل پرداخت: سفارش تازه با وضعیت پرداخت‌شده ساخته نمی‌شود',(r.get('code')=='woocommerce_rest_cannot_create' if who=='ord' else n and st(n)=='pending' and not paid(n)),(r.get('code'),n and st(n))); n and php(f'wc_get_order({n})->update_status("cancelled");')
    form(S['ord'],o,cns_confirm='الکی',cns_confirm_go='1'); a=st(o); form(S['mgr'],o,cns_confirm='الکی',cns_confirm_go='1'); ok('قفل پرداخت: دکمه‌ی تأیید هم با درخواست ساختگی مسئول سفارش و مدیر فروشگاه کار نکرد',a==st(o)=='cn-pay' and log('payment_denied')>=20,(a,st(o)))
    ok('قفل پرداخت: امضای ساختگی روی سفارش پذیرفته نمی‌شود',php(f'$o=wc_get_order({o});$o->update_meta_data("_cns_paid",["how"=>"manual","by"=>1,"time"=>time(),"reason"=>"x","sign"=>str_repeat("a",64)]);$o->save();$o->update_status("processing");echo wc_get_order({o})->get_status();$o=wc_get_order({o});$o->delete_meta_data("_cns_paid");$o->save();')=='cn-pay')
    fin,boss=S['fin'],S['boss']; form(boss,o,order_status='wc-processing'); a=st(o); ok('قفل پرداخت: حتی مدیر کل با عوض کردن وضعیت، پرداخت را تأیید نمی‌کند',a=='cn-pay',a)
    form(fin,o,cns_confirm='',cns_confirm_go='1'); a=st(o); t=form(fin,o,cns_confirm='واریز بانک ملی دیده شد',cns_confirm_go='1'); ok('قفل پرداخت: مسئول مالی بدون دلیل نتوانست، با دلیل توانست',a=='cn-pay' and st(o)=='processing' and paid(o),(a,st(o)))
    n=sql(f"select concat(actor,'|',note,'|',at) from wp_cnsec_log where event='payment_confirmed'"); ok('گزارش مالی: نام کاربر، زمان، مبلغ و دلیل ثبت شد',n.startswith(uid('fin@example.test')+'|') and 'واریز بانک ملی' in n and 'مبلغ' in n and int(n.split('|')[-1])>time.time()-60,n)
    ok('کادر پرداخت در صفحه‌ی سفارش: چه کسی، کی و چرا','واریز بانک ملی' in boss.get(B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}').text)
    h=rest(S['ord']); bulk(S['ord'],o,'cn-ready'); x=st(o); S['ord'].put(f'{A}/{o}',json={'status':'cn-shipped'},headers=h); a=st(o); S['ord'].put(f'{A}/{o}',json={'status':'cn-pay'},headers=h); ok('بعد از تأیید پرداخت، مسئول سفارش ارسال را پیش می‌برد ولی تأیید را پس نمی‌گیرد',x=='cn-ready' and a==st(o)=='cn-shipped',(x,a,st(o)))
    form(S['ord'],o,cns_revoke='الکی',cns_revoke_go='1'); a=st(o); form(fin,o,cns_revoke='اشتباه بود',cns_revoke_go='1'); ok('پس گرفتن تأیید فقط با مسئول مالی و با دلیل، و ثبت شد',a=='cn-shipped' and st(o)=='cn-pay' and not paid(o) and log('payment_revoked')==1,(a,st(o)))
    S['ord'].put(f'{A}/{o}',json={'status':'processing'},headers=h); ok('بعد از پس گرفتن، تأیید قبلی دوباره به کار نمی‌آید',st(o)=='cn-pay',st(o))
    g=mk('COIN-NASER','pending','zarinpal'); wp(f'wc_get_order({g})->payment_complete("REF123");'); ok('درگاه آنلاین (ساختگی): پاسخ موفق بانک سفارش را پرداخت‌شده می‌کند و ثبت می‌شود',st(g)=='processing' and log('payment_gateway')==1,st(g))
    g=mk('COIN-ERROR'); wp(f'wc_get_order({g})->payment_complete();'); ok('کارت به کارت با تابع درگاه پرداخت‌شده نمی‌شود',st(g)=='cn-pay',st(g))
    q=int(php(f'$o=wc_get_order({mk("MEDAL-CYRUS","cn-stock")});$o->update_meta_data("_cncr_receipt","x.jpg");$o->update_meta_data("_cncr_confirmed",1);$o->save();$o->update_status("cn-review");echo $o->get_id();')); S['ord'].put(f'{A}/{q}',json={'status':'cn-pay'},headers=h); form(S['mgr'],q,cncr_reject='1',cncr_reason='x'); ok('رد رسید هم کار مالی است: مسئول سفارش و مدیر فروشگاه نتوانستند',st(q)=='cn-review',st(q))
def refund():
    S=team(); o=mk('COIN-REZA'); pay(o); tot=wp(f'echo wc_get_order({o})->get_total();')
    def ajax(s,**k):
        n=re.search(r'"order_item_nonce":"(\w+)"',s.get(B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}').text).group(1); return s.post(AJ,data={'action':'woocommerce_refund_line_items','order_id':o,'refund_amount':'1000','refunded_amount':'0','line_item_qtys':'{}','line_item_totals':'{}','line_item_tax_totals':'{}','api_refund':'false','restock_refunded_items':'false','security':n,**k})
    cnt=lambda: int(wp(f'echo count(wc_get_order({o})->get_refunds());'))
    for w in('ord','mgr'): ajax(S[w],refund_reason='x'); S[w].post(f'{A}/{o}/refunds',json={'amount':'1000','reason':'xxx'},headers=rest(S[w])); S[w].put(f'{A}/{o}',json={'status':'refunded'},headers=rest(S[w]))
    ok('بازپرداخت: مسئول سفارش و مدیر فروشگاه از پنل، REST و وضعیت نتوانستند',cnt()==0 and st(o)=='processing' and log('refund_denied')>=3,(cnt(),st(o),log('refund_denied')))
    r=ajax(S['fin'],refund_reason=''); a=cnt(); r2=ajax(S['fin'],refund_reason='کالا خراب بود'); ok('بازپرداخت: مسئول مالی فقط با دلیل',a==0 and 'دلیل' in r.json()['data']['error'] and cnt()==1,(a,r.text[:200],r2.text[:200]))
    n=sql("select note from wp_cnsec_log where event='order_refunded'"); ok('بازپرداخت: مبلغ و دلیل ثبت شد','1٬000' in n.replace(',','٬') and 'کالا خراب بود' in n,n)
    php(f'wc_get_order({o})->update_status("refunded");'); ok('بازپرداخت: وضعیت «بازپرداخت شده» بدون ثبت بازپرداخت کامل ممکن نیست، برای مدیر کل هم',st(o)=='processing',st(o))
    rid=wp(f'echo wc_get_order({o})->get_refunds()[0]->get_id();')
    def dele(s,**k): n=re.search(r'"order_item_nonce":"(\w+)"',s.get(B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}').text).group(1); return s.post(AJ,data={'action':'woocommerce_delete_refund','refund_id':rid,'security':n,**k})
    dele(S['ord'],cns_reason='xxx'); S['mgr'].delete(f'{A}/{o}/refunds/{rid}?force=true',headers=rest(S['mgr'])); a=cnt(); dele(S['fin']); b=cnt(); dele(S['fin'],cns_reason='دو بار ثبت شد'); ok('بازپرداخت: پاک کردنش هم فقط با مسئول مالی و دلیل',(a,b,cnt())==(1,1,0) and 'دو بار ثبت شد' in sql("select note from wp_cnsec_log where event='refund_deleted'"),(a,b,cnt()))
    ajax(S['fin'],refund_reason='انصراف مشتری',refund_amount=tot); ok('بازپرداخت: کامل با دلیل، وضعیت را خودش عوض کرد',st(o)=='refunded',st(o))
    sql("update wp_cnsec_log set at=at-400*86400"); n=log('order_refunded'); x=log('login_ok'); wp('do_action("cnsec_clean");'); ok('گزارش مالی: بعد از ۴۰۰ روز کار مالی ماند، بقیه و IP پاک شد',log('order_refunded')==n and x>0 and log('login_ok')==0 and sql("select count(*) from wp_cnsec_log where ip<>''")=='0')
def restock():
    k='COIN-REZA'; bad=[]
    for i in range(4):
        reset(); o=mk(k,'cn-stock'); code=f'wp_set_current_user(1);$o=wc_get_order({o});while(microtime(true)<%f)usleep(500);$o->update_status("cancelled");'%(time.time()+4)
        ps=[subprocess.Popen([ST+'/wp','new','eval',code]) for _ in range(6)]; [p.wait() for p in ps]
        if stock(k)!=1 or st(o)!='cancelled': bad.append((stock(k),st(o)))
    ok('لغو هم‌زمان: ۶ درخواست، ۴ بار؛ موجودی فقط یک عدد برگشت',not bad,bad)
    reset(); o=mk(k,'cn-stock'); [php(f'wc_get_order({o})->update_status("{x}");') for x in('cancelled','cn-stock','cancelled','failed','cancelled')]; php(f'do_action("woocommerce_order_status_cancelled",{o});'); ok('لغو، برگشت و لغو دوباره: باز هم یک عدد',stock(k)==1,stock(k))
    bad=[]
    for i in range(3): # لغو خودکار و تأیید مدیر در یک لحظه
        reset(); team_boss=(staff('boss','administrator'),enroll('boss')); s,_=full('boss'); o=mk(k,'cn-stock'); u=html.unescape(re.search(r'href="([^"]*cncr_confirm[^"]*)"',s.get(B+f'/wp-admin/admin.php?page=wc-orders&action=edit&id={o}').text).group(1)); wp(f'$o=wc_get_order({o});$o->update_meta_data("_cns_since",time()-90000);$o->save();')
        t=time.time()+4; p=subprocess.Popen([ST+'/wp','new','eval','while(microtime(true)<%f)usleep(500);do_action("cns_deadlines_tick");'%t]); time.sleep(max(0,t-time.time())); s.get(u,allow_redirects=False); p.wait(); x=(st(o),stock(k),wp(f'echo wc_get_order({o})->get_meta("_cncr_confirmed")?1:0;')); x in(('cancelled',1,'0'),('cn-pay',0,'1')) or bad.append(x)
    ok('لغو خودکار و تأیید مدیر در یک لحظه: فقط یکی انجام می‌شود، ۳ بار',not bad,bad)
def extend():
    S=team(); o=mk('COIN-REZA','cn-stock'); age=lambda h: wp(f'$o=wc_get_order({o});$o->update_meta_data("_cns_since",time()-{h}*3600);$o->save();'); tick=lambda: wp('do_action("cns_deadlines_tick");')
    form(S['ord'],o,cns_hours='48',cns_extend='x',cns_extend_go='1'); form(S['mgr'],o,cns_hours='48',cns_extend='',cns_extend_go='1'); ok('تمدید: مسئول سفارش و بدون دلیل نمی‌شود',wp(f'echo (int)wc_get_order({o})->get_meta("_cns_extra");')=='0')
    form(S['mgr'],o,cns_hours='48',cns_extend='مشتری خارج از کشور است',cns_extend_go='1'); age(60); tick(); a=st(o); ok('تمدید: ۲۴ ساعت شد ۷۲ ساعت؛ بعد از ۶۰ ساعت هنوز لغو نشده و ثبت شد',a=='cn-stock' and 'مشتری خارج' in sql("select note from wp_cnsec_log where event='deadline_extended'"),a)
    wp(f'$o=wc_get_order({o});$o->update_meta_data("_cns_extra",time()-60);$o->save();'); tick(); ok('تمدید: بعد از پایان مهلت تازه لغو شد و کالا یک بار برگشت',st(o)=='cancelled' and stock('COIN-REZA')==1,(st(o),stock('COIN-REZA')))
    p=mk('COIN-AHMAD'); php(f'cns_extend(wc_get_order({p}),24,"خواهش مشتری");'); n=wp(f'foreach(wc_get_order_notes(["order_id"=>{p}]) as $n)echo $n->content,"\\n";'); ok('تمدید مهلت پرداخت: پیامک مهلت تازه (آزمایشی) نوشته شد',n.count('«مهلت پرداخت»')==2,n[:300])
def lowtraffic():
    k='COIN-REZA'; due=lambda o: wp(f'$o=wc_get_order({o});$o->update_meta_data("_cns_since",time()-90000);$o->save();')
    o=mk(k,'cn-stock'); due(o); cfg=ST+'/sites/new/wp-config.php'; orig=open(cfg).read()
    try:
        open(cfg,'w').write(orig.replace("/* That's all","define('DISABLE_WP_CRON',true);\n/* That's all")); time.sleep(2.2); wp('update_option("cns_last_tick",time()-600);'); requests.get(B+'/'); a=st(o); wp('update_option("cns_last_tick",time()-1300);'); h=requests.get(wp(f'echo get_permalink({pid(k)});')).text
        ok('بازدید کم: زمان‌بند خاموش است؛ اولین بازدید بعد از ۲۰ دقیقه کالا را آزاد کرد و همان بازدیدکننده آن را قابل خرید دید',a=='cn-stock' and st(o)=='cancelled' and stock(k)==1 and 'order-button' in h,(a,st(o),stock(k)))
        o=mk(k,'cn-stock'); due(o); wp('wp_clear_scheduled_hook("cns_deadlines_tick");wp_schedule_event(time()-5,"cns_quarter","cns_deadlines_tick");delete_transient("doing_cron");update_option("cns_last_tick",time());')
        for _ in range(3): r=subprocess.run(['php',ST+'/sites/new/wp-cron.php'],capture_output=True,text=True,cwd=ST+'/sites/new'); sql("delete from wp_options where option_name='_transient_doing_cron'") # سه نوبت Cron؛ ووکامرس گاهی یک نوبت را زودتر تمام می‌کند
        ok('بدون هیچ بازدیدی: دستور Cron هاست (php wp-cron.php) سفارش را لغو و کالا را آزاد کرد',st(o)=='cancelled' and stock(k)==1,(st(o),r.stdout[-200:],r.stderr[-200:]))
    finally: open(cfg,'w').write(orig); time.sleep(2.2)
    o=mk(k,'cn-stock'); due(o); wp(f'$o=wc_get_order({o});$o->update_meta_data("_cncr_receipt","x.jpg");$o->save();update_option("cns_last_tick",time()-9999);'); requests.get(B+'/'); ok('بازدید کم: سفارش رسیددار آزاد نشد',st(o)=='cn-stock')
def sms():
    o=mk('COIN-REZA','cn-stock'); [php(x) for x in(f'wc_get_order({o})->update_status("cn-pay");',f'$o=wc_get_order({o});$o->update_meta_data("_cns_since",time()-40*3600);$o->save();do_action("cns_deadlines_tick");',f'$o=wc_get_order({o});$o->update_meta_data("_cncr_receipt","x.jpg");$o->save();$o->update_status("cn-review");',f'cncr_reject(wc_get_order({o}),"ناخوانا");',f'$o=wc_get_order({o});$o->update_meta_data("_cncr_receipt","y.jpg");$o->save();$o->update_status("cn-review");update_option("cns_options",array_merge(get_option("cns_options"),["sms"=>["approved"=>["on"=>"yes","text"=>"متن من {{شماره}}"]]]));',f'cncr_approve(wc_get_order({o}),"دیده شد");',f'$o=wc_get_order({o});$o->update_meta_data("_cn_tracking","0012");$o->save();$o->update_status("cn-shipped");',f'wc_create_refund(["order_id"=>{o},"amount"=>wc_get_order({o})->get_total(),"reason"=>"آزمون"]);')]
    c=mk('COIN-AHMAD','cn-stock'); php(f'wc_get_order({c})->update_status("cancelled");'); n=wp(f'foreach([{o},{c}] as $i)foreach(wc_get_order_notes(["order_id"=>$i]) as $n)echo $n->content,"\\n";')
    want=['ثبت سفارش','تأیید موجودی','مهلت پرداخت','یادآوری پایان مهلت پرداخت','دریافت رسید','رد رسید','تأیید رسید','تأیید پرداخت','ارسال سفارش','ارسال کد رهگیری','لغو سفارش','بازپرداخت وجه']; miss=[x for x in want if f'پیامک آزمایشی «{x}»' not in n]
    ok('پیامک: هر ۱۲ خبر آماده است و فقط در یادداشت نوشته شد',not miss and not lines('sms') and sum(1 for x in lines('sms'))==0,miss); ok('پیامک: متن تغییرکرده‌ی مدیر به کار رفت','متن من' in n); wp('$o=get_option("cns_options");$o["sms"]=["paid"=>["on"=>"no","text"=>"x"]];update_option("cns_options",$o);'); p=mk('COIN-NASER'); pay(p); ok('پیامک: خبر خاموش‌شده نوشته نشد','«تأیید پرداخت»' not in wp(f'foreach(wc_get_order_notes(["order_id"=>{p}]) as $n)echo $n->content;'))
def backup():
    boss=team()['boss']; SP=B+'/wp-admin/admin.php?page=cncr-storage'; d=wp('echo cncr_dir();'); bd=os.path.dirname(d)+'/backups'; [os.unlink(x) for x in glob.glob(bd+'/*')]
    up=ST+'/sites/new/wp-content/uploads/cn-receipts'; os.makedirs(up,exist_ok=True); [os.unlink(x) for x in glob.glob(up+'/*.png')]; shutil.copy('/tmp/r.png',up+'/order-1-abc.png'); open(d+'/keep1.jpg','wb').write(open('/tmp/r.jpg','rb').read())
    def post(act,**k): m=re.search(rf'value="{act}">.*?name="_wpnonce" value="(\w+)"',boss.get(SP).text,re.S); return boss.post(B+'/wp-admin/admin-post.php',data={'action':act,'_wpnonce':m.group(1) if m else 'x',**k})
    t=post('cncr_backup').text; pw_=re.search(r'id="cncr-pass"[^>]*>([^<]+)<',t).group(1); f=glob.glob(bd+'/poshtiban-*.zip')[0]
    ok('پشتیبان: بیرون از پوشه‌ی عمومی، دسترسی ۶۰۰ و بدون فایل بی‌رمز جامانده',not f.startswith(ST+'/sites/new/') and oct(os.stat(f).st_mode)[-3:]=='600' and not glob.glob(bd+'/.tmp*'),os.listdir(bd))
    raw=open(f,'rb').read(); z=zipfile.ZipFile(f); ok('پشتیبان: رمزگذاری AES-256 است و نام رسید و داده‌ها در آن دیده نمی‌شود',z.infolist()[0].flag_bits&1 and z.infolist()[0].compress_type==99 and b'\x01\x99\x07\x00\x02\x00AE\x03' in raw and b'order-1-abc' not in raw and b'keep1' not in raw and b'INSERT INTO' not in raw and open('/tmp/r.png','rb').read() not in raw)
    dump=subprocess.run('mysqldump -uroot cn_new',shell=True,capture_output=True).stdout.decode(); ok('پشتیبان: رمزش در پایگاه داده و گزارش نیست',pw_ not in dump)
    w='/tmp/cnx'; shutil.rmtree(w,ignore_errors=True); os.makedirs(w); u=lambda p: subprocess.run(['7z','x','-y',f'-p{p}','-o'+w,f],capture_output=True).returncode
    a=u('wrong-pass'); shutil.rmtree(w); os.makedirs(w); b=u(pw_); subprocess.run(['7z','x','-y','-o'+w+'/in',w+'/poshtiban.zip'],capture_output=True); eq=lambda x,y: open(x,'rb').read()==open(y,'rb').read()
    ok('پشتیبان: با برنامه‌ی 7-Zip فقط با رمز درست باز شد و رسیدها بایت‌به‌بایت یکی‌اند',a!=0 and b==0 and eq(w+'/in/receipts-old/order-1-abc.png','/tmp/r.png') and eq(w+'/in/receipts/keep1.jpg','/tmp/r.jpg'),(a,b))
    subprocess.run(f"mysql -uroot -e 'drop database if exists cn_chk; create database cn_chk character set utf8mb4'; mysql -uroot cn_chk < {w}/in/database.sql",shell=True,check=True); T=sql("select table_name from information_schema.tables where table_schema='cn_new' and table_name like 'wp\\_%'").split(); q=lambda db,t: subprocess.run(['mysql','-uroot',db,'-N','-e',f'checksum table {t}'],capture_output=True,text=True).stdout.split()[-1]
    diff=[t for t in T if q('cn_new',t)!=q('cn_chk',t)]; ok(f'پشتیبان: پایگاه داده در یک پایگاه خالی برگشت و {len(T)} جدول یکی است',set(diff)<={'wp_cnsec_log','wp_options','wp_usermeta','wp_actionscheduler_actions','wp_actionscheduler_logs','wp_actionscheduler_claims'} and len(T)>40,diff); print('  جدول‌هایی که در همان لحظه عوض شدند:',diff); subprocess.run(['mysql','-uroot','-e','drop database cn_chk'])
    l=html.unescape(re.search(r'href="([^"]*cncr_backup_get[^"]*)"',boss.get(SP).text).group(1)); x=(boss.get(l).content==raw,requests.get(l).content[:2]==b'PK',full('fin')[0].get(l).content[:2]==b'PK'); ok('پشتیبان: دانلود فقط برای مدیر کل',x==(True,False,False),x)
    post('cncr_move',saved='1'); ok('انتقال: رسید قبلی به پوشه‌ی خصوصی رفت و در پوشه‌ی عمومی نماند',eq(d+'/order-1-abc.png','/tmp/r.png') and not glob.glob(up+'/*.png'))
    open(up+'/order-2-new.png','wb').write(open('/tmp/r.png','rb').read()+b'new'); r=wp('$r=cncr_move_old();echo is_wp_error($r)?"no":$r;'); ok('انتقال: رسیدی که در پشتیبان نیست منتقل نشد',r=='no' and os.path.exists(up+'/order-2-new.png'),r); os.unlink(up+'/order-2-new.png')
    os.unlink(d+'/keep1.jpg'); open(d+'/order-1-abc.png','wb').write(b'changed'); post('cncr_restore',file=os.path.basename(f),password='bad'); a=os.path.exists(d+'/keep1.jpg'); post('cncr_restore',file=os.path.basename(f),password=pw_); ok('بازگردانی رسید: با رمز غلط نه، با رمز درست فقط رسید گم‌شده و فقط به پوشه‌ی خصوصی',not a and eq(d+'/keep1.jpg','/tmp/r.jpg') and open(d+'/order-1-abc.png','rb').read()==b'changed' and not glob.glob(up+'/*.jpg'))
    [os.unlink(d+x) for x in('/keep1.jpg','/order-1-abc.png')]; post('cncr_backup_delete',file=os.path.basename(f)); a=os.path.exists(f); post('cncr_backup_delete',file=os.path.basename(f),sure='1'); ok('پاک کردن پشتیبان فقط با تیک «مطمئنم»',a and not os.path.exists(f)); subprocess.run(['bash','-c','rmdir /tmp/cnx/in 2>/dev/null; rm -rf /tmp/cnx'])
def contact():
    clear(); url=wp('$p=get_pages(["meta_key"=>"_wp_page_template"]);foreach($p as $x)if(strpos(get_page_template_slug($x),"contact"))echo get_permalink($x);'); h=requests.get(url).text; n=re.search(r'name="cn_contact_nonce" value="(\w+)"',h).group(1); t=re.search(r'name="cn_time" value="([^"]+)"',h).group(1); mails=lambda: len(lines('mail'))
    def go(**k): r=requests.post(B+'/wp-admin/admin-post.php',data={'action':'cn_contact','cn_contact_nonce':n,'cn_time':t,'cn_name':'آزمون','cn_reply':'09121234567','cn_message':'سلام','cn_website':'',**k},headers={'Referer':url}); return re.search(r'[?&](sent|problem)=(\w+)',r.url).groups()
    a=go(); time.sleep(3.2); ok('فرم تماس: ارسال فوری (زیر ۳ ثانیه) رد شد',a==('problem','expired') and mails()==0,a); ok('فرم تماس: زمان ساختگی رد شد',go(cn_time='1000000000.aaaa')==('problem','expired')); go(cn_website='x'); ok('فرم تماس: خانه‌ی پنهان پرشده فرستاده نشد',mails()==0)
    sp=[go(cn_message=x) for x in('buy now http://a.com','سلام http://a.com http://b.com www.c.com','[url=http://x]x[/url] سلام')]+[go(cn_name='http://x.com')]; ok('فرم تماس: ۴ پیام تبلیغاتی رد شد',sp==[('problem','spam')]*4 and mails()==0,sp); ok('فرم تماس: متن خیلی بلند رد شد',go(cn_message='آ'*3001)==('problem','long'))
    r=go(cn_message='سلام، این سکه موجود است؟ https://classicnav.ir/product/x'); ok('فرم تماس: پیام درست با یک پیوند رسید',r==('sent','1') and mails()==1,r); go(cn_message='سلام، این سکه موجود است؟ https://classicnav.ir/product/x'); ok('فرم تماس: پیام تکراری دو بار نرفت',mails()==1)
    r=[go(cn_message=f'سؤال {i}') for i in range(4)]; ok('فرم تماس: چهارمین پیام در ۱۰ دقیقه بسته شد',[x[0] for x in r]==['sent','sent','problem','problem'] and r[-1][1]=='many' and mails()==3,r); ok('فرم تماس: پیام خطا در همان ظاهر سایت','cn-notice is-error' in requests.get(url+('&' if '?' in url else '?')+'problem=many').text)
    b=int(sql("select count(*) from wp_comments where comment_type in('','comment')")); q=requests.post(B+'/wp-comments-post.php',data={'author':'x','email':'x@example.test','comment':'spam http://a.com','comment_post_ID':pid('COIN-REZA'),'rating':'5'}); ok('دیدگاه‌ها: راهی برای هرزنامه نیست',int(sql("select count(*) from wp_comments where comment_type in('','comment','review')"))==b,q.status_code)
def alerts():
    wp('update_option("admin_email","owner@example.test");'); staff('boss','administrator'); enroll('boss'); M=lambda w: [l['to'] for l in lines('mail') if w in l['subject']]
    s,_=full('boss'); ok('ورود مشکوک: دستگاه تازه ثبت و به مدیر کل و صاحب حساب ایمیل شد',log('login_new_device')==1 and sorted(M('دستگاه تازه'))==['boss@example.test','owner@example.test'],M('دستگاه'))
    ck=requests.cookies.RequestsCookieJar(); [ck.set_cookie(c) for c in s.cookies if c.name=='cnsec_device']; n=len(ck)
    def again(jar):
        wp('delete_user_meta(get_user_by("login","boss")->ID,"_two_factor_totp_last_successful_login");'); q=requests.Session(); q.cookies.update(jar); q.get(B+'/wp-login.php'); r=q.post(B+'/wp-login.php',data={'log':'boss','pwd':'Pass-boss-1','testcookie':1}); f={m[0]:m[1] for m in re.findall(r'<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"',r.text)}; q.post(B+'/wp-login.php?action=validate_2fa',data={**f,'authcode':totp(KEY)}); return q
    again(ck); a=log('login_new_device'); again({}); ok('ورود مشکوک: همان دستگاه دوباره خبر نمی‌دهد، دستگاه دیگر می‌دهد',n==1 and a==1 and log('login_new_device')==2,(n,a,log('login_new_device')))
    [pw('boss','wrong') for _ in range(7)]; ok('ورود مشکوک: بسته شدن بعد از ۵ رمز اشتباه، یک ایمیل به هر نفر (نه برای هر تلاش)',log('login_blocked')>=2 and len(M('موقتاً بسته شد'))==2,(log('login_blocked'),M('موقتاً')))
    ok('ورود مشکوک: رمز و کد در ایمیل هشدار نیست',not any('wrong' in l['message'] or 'Pass-' in l['message'] or KEY in l['message'] for l in lines('mail')))
def leak():
    wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","email"=>"yes","ip_hourly"=>300]);'); codes=[]
    for i in range(3): s=requests.Session(); clear(); send(s,'phone',f'0912555000{i}'); codes.append(smscode(f'0912555000{i}')); send(s,'email',f'z{i}@example.test'); codes.append(mailcode(f'z{i}@example.test'))
    open('/tmp/smsfail','w').close(); s=requests.Session(); send(s,'phone','09125550009'); codes.append(smscode('09125550009')); os.unlink('/tmp/smsfail')
    dump=subprocess.run('mysqldump -uroot cn_new',shell=True,capture_output=True,text=True).stdout; R=ST+'/sites/new/wp-content'; logs=''.join(open(f,errors='ignore').read() for f in glob.glob(R+'/uploads/wc-logs/*')+glob.glob(R+'/*.log')+['/tmp/php-new.log']); fa=lambda c: ''.join('۰۱۲۳۴۵۶۷۸۹'[int(x)] for x in c)
    hit=[c for c in codes if re.search(rf'(?<!\d){c}(?!\d)',dump) or fa(c) in dump or c in logs or fa(c) in logs]; ok(f'کد ورود: هیچ‌کدام از {len(codes)} کد در پایگاه داده، گزارش ووکامرس و گزارش PHP نیست',len(codes)==7 and not hit,hit)
def logout():
    wp('update_option("cnl_settings",["provider"=>"kavenegar","api_key"=>"SECRETKEY99","template"=>"y","email"=>"yes","ip_hourly"=>300]);'); s=login('phone','09125551111'); l=html.unescape(re.search(r'href="([^"]*customer-logout[^"]*)"',s.get(B+'/my-account/').text).group(1)); r=s.get(l); h=s.get(B+'/').text
    ok('خروج: حساب بسته شد و صفحه‌ی بعد سفارش آخر، ذخیره‌شده‌ها و جست‌وجو را پاک می‌کند',not inside(s) and all(x in h for x in("removeItem('navLastOrder')","removeItem('classic-nav-saved')","removeItem('classic-nav-shop')")))
for g in (os.environ.get('T') or 'paylock,refund,restock,extend,lowtraffic,sms,backup,contact,alerts,leak,logout').split(','): print('==',g,flush=True); reset(); globals()[g]()
reset(); done()
