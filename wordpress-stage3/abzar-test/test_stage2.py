# تست‌های مرحله‌ی ۲ (خرید، موجودی، پنل) روی مرحله‌ی ۳: python3 test_stage2.py rejects cartchange order races qty admin themeoff
import lib,requests,re,json,subprocess,sys,concurrent.futures as cf
B='http://127.0.0.1:8102';ST='/home/user/stage2'
def wp(php): 
    r=subprocess.run([ST+'/wp','new','eval','wp_set_current_user(1);'+php],capture_output=True,text=True); return r.stdout.strip()
def reset(): subprocess.run(f'mysql -uroot cn_new < {ST}/s3.sql',shell=True,check=True)
res=[]
def ok(n,c,extra=''): res.append(bool(c)); print('✓' if c else '✗ FAIL',n,extra if not c or extra else '')
P={x['sku']:x for x in json.loads(wp('$o=[];foreach(cni_data() as $r){$p=wc_get_product(wc_get_product_id_by_sku($r["sku"]));$o[]=["sku"=>$r["sku"],"id"=>$p->get_id(),"st"=>cns_status($p),"url"=>get_permalink($p->get_id())];}echo json_encode($o);'))}
def cart(s): return s.get(B+'/wp-json/wc/store/v1/cart').json()
def state(sku): return json.loads(wp(f'$p=wc_get_product({P[sku]["id"]});echo json_encode([cns_status($p),$p->get_stock_quantity(),$p->get_stock_status(),$p->is_purchasable(),$p->get_regular_price()]);'))
def bag(s,sku,op='add'): return s.post(B+'/?wc-ajax=cn_bag',data={'op':op,'id':sku.lower()}).json()
F=dict(billing_first_name='آزمون',billing_last_name='تست',billing_address_1='تهران، خیابان آزمایش، پلاک ۱',billing_postcode='۱۲۳۴۵۶۷۸۹۰',billing_phone='۰۹۱۲۱۲۳۴۵۶۷',billing_country='IR',payment_method='cncr')
def nonce(s): return re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"',s.get(B+'/checkout/').text).group(1)
def buy(s,n,**k): return s.post(B+'/?wc-ajax=checkout',data={**F,**k,'woocommerce-process-checkout-nonce':n}).json()
def tryadd(x):
    out=[]
    s=requests.Session(); s.get(B+f'/?add-to-cart={x["id"]}'); out.append(cart(s)['items_count'])
    s=requests.Session(); s.post(B+'/?wc-ajax=add_to_cart',data={'product_id':x['id'],'quantity':1}); out.append(cart(s)['items_count'])
    s=requests.Session(); bag(s,x['sku']); out.append(cart(s)['items_count'])
    s=requests.Session(); r=s.get(B+'/wp-json/wc/store/v1/cart'); s.post(B+'/wp-json/wc/store/v1/cart/add-item',json={'id':x['id'],'quantity':1},headers={'Nonce':r.headers.get('Nonce','')}); out.append(cart(s)['items_count'])
    return x['sku'],x['st'],out
def rejects():
    with cf.ThreadPoolExecutor(5) as e: r=list(e.map(tryadd,P.values()))
    ok('۱۸ کالای غیرقابل خرید از ۴ راه رد شدند',sum(1 for a in r if a[1]!='buyable' and a[2]==[0]*4)==18,[a for a in r if a[1]!='buyable' and any(a[2])])
    ok('۱۸ کالای قابل خرید از هر ۴ راه به سبد رفتند',sum(1 for a in r if a[1]=='buyable' and a[2]==[1]*4)==18,[a for a in r if a[1]=='buyable' and a[2]!=[1]*4])
def cartchange():
    s=requests.Session(); bag(s,'COIN-AHMAD'); n=nonce(s); wp(f'$p=wc_get_product({P["COIN-AHMAD"]["id"]});cns_set_status($p,"inquiry");$p->save();')
    r=buy(s,n); ok('کالایی که در سبد بود و استعلامی شد، ثبت نشد',r.get('result')!='success',re.sub('<[^>]+>','',r.get('messages',''))[:150])
def order():
    k='COIN-REZA'; s=requests.Session(); bag(s,k); n=nonce(s)
    r=buy(s,n,billing_phone='123'); ok('شماره‌ی غلط در سرور رد شد',r['result']=='failure')
    r=buy(s,n); ok('سفارش ثبت شد',r['result']=='success',r.get('messages','')[:200]); oid=r.get('order_id')
    ok('آخرین عدد فروخته شد → فروخته‌شده',state(k)[:4]==['sold',0,'outofstock',False],state(k))
    h=requests.get(P[k]['url']); ok('صفحه‌ی کالای فروخته‌شده ۲۰۰ و بدون دکمه‌ی خرید',h.status_code==200 and 'order-button' not in h.text and 'فروخته شد' in h.text)
    ok('اسکیمای کالای فروخته‌شده: نه قیمت، نه «موجود»','"@type":"Offer"' not in h.text and 'InStock' not in h.text and '"@type":"ItemPage"' in h.text); wp('update_option("blog_public",1);flush_rewrite_rules();'); sm=requests.get(B+'/wp-sitemap-posts-product-1.xml').text; ok('کالای فروخته‌شده در نقشه‌ی سایت و قابل ایندکس',P[k]['url'] in sm and 'noindex' not in requests.get(P[k]['url']).text,len(sm)); wp('update_option("blog_public",0);')
    ok('از ویترین رفت، قصه ماند','data-buy="coin-reza"' not in requests.get(B+'/shop/').text and requests.get(B+'/stories/?story=coin-reza').status_code==200)
    v=requests.Session(); bag(v,k); ok('نفر بعدی نمی‌تواند بخرد',cart(v)['items_count']==0)
    t=s.get(r['redirect']).text; ok('صفحه‌ی وضعیت: منتظر تأیید موجودی، بدون شماره‌ی کارت','در انتظار تأیید موجودی' in t and '6037' not in t)
    wp(f'wc_get_order({oid})->update_status("cancelled");'); ok('لغو سفارش → دوباره قابل خرید با ۱ عدد',state(k)[:4]==['buyable',1,'instock',True],state(k))
    wp(f'$p=wc_get_product({P[k]["id"]});cns_set_status($p,"sold");$p->save();'); ok('آرشیو دستی',state(k)[:2]==['sold',0],state(k))
    wp(f'wc_get_order({oid})->update_status("on-hold");wc_get_order({oid})->update_status("cancelled");'); ok('لغو سفارش، آرشیو دستی را باز نمی‌کند',state(k)[0]=='sold',state(k))
def race(k,stock,buyers,opt='60',multi=''):
    wp(f'update_option("woocommerce_hold_stock_minutes","{opt}");$p=wc_get_product({P[k]["id"]});$p->set_stock_quantity({stock});$p->save();')
    def prep(_): s=requests.Session(); bag(s,k); return s,nonce(s)
    with cf.ThreadPoolExecutor(8) as e: ss=list(e.map(prep,range(buyers)))
    with cf.ThreadPoolExecutor(buyers) as e: r=list(e.map(lambda t:buy(*t)['result'],ss))
    st=state(k); ok(f'{buyers} خرید هم‌زمان، موجودی {stock} (نگه‌داری={opt or "خاموش"})',r.count('success')==stock and st[0]=='sold' and st[1]==0,(r.count('success'),st))
def races(): race('COIN-NASER',1,8); race('COIN-ERROR',3,8); race('MEDAL-CYRUS',1,8,'')
def qty():
    k='MEDAL-CORONATION'; i=P[k]['id']; s=requests.Session(); s.get(B+f'/?add-to-cart={i}&quantity=5'); ok('پیش‌فرض: هر سفارش یک عدد',cart(s)['items_count']<=1,cart(s)['items_count'])
    wp(f'$p=wc_get_product({i});$p->update_meta_data("_cn_multi","yes");$p->set_stock_quantity(3);$p->save();')
    s=requests.Session(); s.get(B+f'/?add-to-cart={i}&quantity=5'); ok('۵ عدد از موجودی ۳ رد شد',cart(s)['items_count']==0)
    s=requests.Session(); s.get(B+f'/?add-to-cart={i}&quantity=2'); r=buy(s,nonce(s)); ok('۲ عدد از ۳ خریده شد، ۱ ماند',r['result']=='success' and state(k)[:2]==['buyable',1],state(k))
def admin():
    lib.staff('boss','administrator'); lib.enroll('boss'); s,_=lib.full('boss')
    def edit(k,**ch):
        h=s.get(B+f'/wp-admin/post.php?post={P[k]["id"]}&action=edit').text; f=h[h.index('<form name="post"'):]; f=f[:f.index('</form>')]; d={}
        for m in re.finditer(r'<input\b[^>]*>',f):
            t=m.group(0); n=re.search(r'\bname=["\']([^"\']+)',t); y=re.search(r'\btype=["\'](\w+)',t); v=re.search(r'\bvalue=["\']([^"\']*)',t)
            if not n or (y and y.group(1) in('submit','button','file','image')) or (y and y.group(1) in('checkbox','radio') and 'checked' not in t): continue
            d.setdefault(n.group(1),[]).append(__import__('html').unescape(v.group(1)) if v else '')
        for m in re.finditer(r'<select\b[^>]*name=["\']([^"\']+)["\'][^>]*>(.*?)</select>',f,re.S):
            o=re.search(r'<option[^>]*value=["\']([^"\']*)["\'][^>]*selected',m.group(2)) or re.search(r'<option[^>]*selected[^>]*value=["\']([^"\']*)',m.group(2))or re.search(r'value=["\']([^"\']*)',m.group(2)); d[m.group(1)]=[o.group(1) if o else '']
        for m in re.finditer(r'<textarea\b[^>]*name=["\']([^"\']+)["\'][^>]*>(.*?)</textarea>',f,re.S): d[m.group(1)]=[__import__('html').unescape(m.group(2)).lstrip('\n')]
        d={a:b for a,b in d.items() if not a.startswith(('meta[','metakey','metavalue','deletemeta','newproduct','new'))}
        for a,b in ch.items():
            if b is None: d.pop(a,None)
            else: d[a]=[b]
        d['save']=['x']; r=s.post(B+'/wp-admin/post.php',data=d); return r.text
    before=wp('print_r(cni_check());'); edit('NOTE-085084-PAIR'); ok('ذخیره‌ی بی‌تغییر، سریال و همه‌ی اطلاعات را نگه داشت',wp('print_r(cni_check());')==before,wp('print_r(cni_check());')[:300])
    t=edit('NOTE-000004',_regular_price='90000000'); st=state('NOTE-000004'); ok('قیمت گذاشتن روی کالای بی‌قیمت → استعلامی، نه قابل خرید',st[0]=='inquiry' and not st[3] and 'وضعیت این کالا' in t,st)
    edit('NOTE-000004',_cn_status='buyable'); st=state('NOTE-000004'); ok('قابل خرید شدن فقط با انتخاب صریح مدیر؛ تعداد موقت ۱',st[:4]==['buyable',1,'instock',True],st)
    edit('COIN-THALER',_regular_price='46000000',_stock='4',_cn_stock_confirmed='yes'); st=state('COIN-THALER'); ok('تغییر قیمت و موجودی از پنل',st[1]==4 and st[4]=='46000000',st)
    edit('COIN-THALER',_stock='0'); ok('موجودی صفر → فروخته‌شده',state('COIN-THALER')[0]=='sold'); edit('COIN-THALER',_stock='2'); ok('موجودی دوباره → قابل خرید',state('COIN-THALER')[:2]==['buyable',2],state('COIN-THALER'))
    edit('MEDAL-25TH',_cn_status='buyable',_regular_price='1000000'); ok('کالای آرشیوی با انتخاب صریح برمی‌گردد',state('MEDAL-25TH')[0]=='buyable',state('MEDAL-25TH'))
    h=s.get(B+'/wp-admin/edit.php?post_type=product&cns_status=nophoto').text; ok('فیلتر بدون عکس: ۳ کالا',len(re.findall(r'id="post-\d+"',h))==3,len(re.findall(r'id="post-\d+"',h)))
    n=re.search(r'name="_inline_edit" value="(\w+)"',h) or re.search(r'id="_inline_edit"[^>]*value="(\w+)"',h); wn=re.search(r'name="woocommerce_quick_edit_nonce" value="(\w+)"',h)
    r=s.post(B+'/wp-admin/admin-ajax.php',data={'action':'inline-save','post_type':'product','post_ID':P['COIN-REZA-1305']['id'],'_inline_edit':n.group(1),'woocommerce_quick_edit':1,'woocommerce_quick_edit_nonce':wn.group(1) if wn else '','_regular_price':'26000000','_stock_status':'instock','post_title':'x','_status':'publish','screen':'edit-product','post_view':'list'}); st=state('COIN-REZA-1305'); ok('ویرایش سریع قیمت؛ استعلامی ماند',st[4]=='26000000' and st[0]=='inquiry',(st,r.status_code))
def themeoff():
    def theme(t): subprocess.run([ST+'/wp','new','theme','activate',t],capture_output=True)
    d=subprocess.run(f'ls -d {ST}/sites/new/wp-content/themes/twenty* | tail -1',shell=True,capture_output=True,text=True).stdout.strip().split('/')[-1]; theme(d)
    s=requests.Session(); s.get(B+f'/?add-to-cart={P["NOTE-020202"]["id"]}'); a=cart(s)['items_count']; s.get(B+f'/?add-to-cart={P["COIN-REZA"]["id"]}'); b=cart(s)['items_count']; ok(f'با قالب دیگر ({d}): استعلامی رد، قابل خرید قبول',(a,b)==(0,1),(a,b)); theme('classicnav')
    subprocess.run([ST+'/wp','new','plugin','deactivate','classicnav-shop'],capture_output=True); s=requests.Session(); s.get(B+f'/?add-to-cart={P["NOTE-020202"]["id"]}'); s.get(B+f'/?add-to-cart={P["COIN-REZA"]["id"]}'); c=cart(s)['items_count']; h=requests.get(B+'/shop/').status_code; ok('هسته خاموش: سایت باز می‌شود ولی هیچ خریدی ممکن نیست',c==0 and h==200,(c,h)); subprocess.run([ST+'/wp','new','plugin','activate','classicnav-shop'],capture_output=True)
reset()
g={k:v for k,v in globals().items()}
for n in sys.argv[1:]: g[n]() ; reset()
print(sum(res),'/',len(res))
