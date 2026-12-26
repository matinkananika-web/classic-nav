# تست‌های مرحله‌ی سوم (سئو، اسکیما، جست‌وجو، سریال فایل گروهی، کالاهای مشابه): python3 test_stage3.py
import requests,re,json,subprocess,sys,os,html,time
from urllib.parse import unquote,quote
B='http://127.0.0.1:8102';ST='/home/user/stage2'
def wp(php):
    r=subprocess.run([ST+'/wp','new','eval','wp_set_current_user(1);'+php],capture_output=True,text=True)
    if r.returncode: print('WPERR',r.stderr[-400:],r.stdout[-300:])
    return r.stdout.strip()
def reset(): subprocess.run(f'mysql -uroot cn_new < {ST}/s3.sql',shell=True,check=True)
res=[]
def ok(n,c,extra=''): res.append(bool(c)); print('✓' if c else '✗ FAIL',n,'' if c else str(extra)[:500],flush=True)
S=requests.Session()
def get(u,**k): return S.get(u if u.startswith('http') else B+u,**k)
def head(h):
    g=lambda p:(re.search(p,h) or [None,None])[1]
    ld=[json.loads(x) for x in re.findall(r'<script type="application/ld\+json"[^>]*>(.*?)</script>',h,re.S)]
    nodes=[n for x in ld for n in (x.get('@graph') or [x])]
    return dict(t=html.unescape(g(r'<title>(.*?)</title>') or ''),d=html.unescape(g(r'<meta name="description" content="([^"]*)') or ''),c=re.findall(r'<link rel="canonical" href="([^"]*)',h),r=g(r"<meta name='robots' content='([^']*)") or '',n=nodes)
def kinds(h): return [x for n in h['n'] for x in ([n['@type']] if isinstance(n['@type'],str) else n['@type'])]
def setup():
    global P
    wp('update_option("blog_public",1);update_option("woocommerce_coming_soon","no");flush_rewrite_rules();$p=wc_get_product(wc_get_product_id_by_sku("COIN-REZA"));$p->update_meta_data("_cn_stock_confirmed","yes");$p->save();')
    P={x['sku']:x for x in json.loads(wp('$o=[];foreach(wc_get_products(["limit"=>-1]) as $p){$t=get_the_terms($p->get_id(),"product_cat");$o[]=["sku"=>$p->get_sku(),"id"=>$p->get_id(),"st"=>cns_status($p),"price"=>$p->get_regular_price(),"buy"=>$p->is_purchasable()&&$p->is_in_stock(),"cat"=>get_term_link($t[0]),"url"=>get_permalink($p->get_id())];}echo json_encode($o);'))}

def index():
    cat=P['COIN-REZA']['cat']; shop=B+'/shop/'
    for n,u in (('جست‌وجو','/shop/?q=سکه'),('دوره','/shop/?era='+quote('پهلوی اول')),('قیمت','/shop/?max=50000000'),('ترتیب','/shop/?sort=low'),('جست‌وجوی وردپرس','/?s=x'),('سبد','/cart/'),('حساب کاربری','/my-account/')):
        h=head(get(u).text); ok('نمایه نمی‌شود: '+n,'noindex' in h['r'] and not h['c'],(h['r'],h['c']))
    ok('تکه‌ی «نمایش بیشتر» و نشانی‌های ناموجود','noindex' in get('/shop/?cn_part=1&cn_pages=2').headers.get('X-Robots-Tag','') and [get(x).status_code for x in ('/?author=1','/nist/')]==[404,404])
    for n,u in (('خانه',B+'/'),('ویترین',shop),('صفحه‌ی ۲ ویترین',shop+'page/2/'),('دسته',cat),('کالا',P['COIN-REZA']['url']),('قصه‌ها',B+'/stories/'),('قصه',B+'/stories/?story=coin-reza')):
        r=get(u); h=head(r.text); ok('نمایه می‌شود، نشانی اصلی خودش: '+n,r.status_code==200 and 'noindex' not in h['r'] and len(h['c'])==1 and unquote(html.unescape(h['c'][0]))==unquote(u),(h['r'],h['c'],u))
    seen={}; pages=re.findall(r'href="([^"]*/shop/page/\d+/)"',get(shop).text)
    todo=[shop]; done=set()
    while todo:
        u=todo.pop(); done.add(u); t=get(u).text; [seen.setdefault(x) for x in re.findall(r'<a [^>]*href="([^"]*/product/[^"]+)"',t)]; todo+=[x for x in set(re.findall(r'href="([^"]*/shop/page/\d+/)"',t)) if x not in done and x not in todo]
    want={unquote(p['url']) for p in P.values() if p['st']!='sold'}; ok(f'گوگل بدون دکمه به همه‌ی {len(want)} کالای ویترین می‌رسد',want<={unquote(x) for x in seen},want-{unquote(x) for x in seen})
    rb=get('/robots.txt').text; ok('robots.txt: نقشه‌ی سایت و تکه‌ها','Sitemap: ' in rb and 'cn_part=' in rb and '/wp-admin/' in rb,rb)
    sm=get('/wp-sitemap.xml').text; subs=re.findall('<loc>(.*?)</loc>',sm); locs=[html.unescape(x) for s in subs for x in re.findall('<loc>(.*?)</loc>',get(s).text)]
    ok('نقشه‌ی سایت: همه‌ی کالاها و قصه‌ها',{p['url'] for p in P.values()}<=set(locs) and sum('/stories/?story=' in x for x in locs)>30,len(locs)); ok('نقشه‌ی سایت: بدون صفحه‌ی خصوصی',not [x for x in locs if re.search(r'/(cart|checkout|my-account|author|tag)/',x)])
    bad=[x for x in locs if (lambda r:r.status_code!=200 or 'noindex' in head(r.text)['r'] or r.history)(get(x))]; ok(f'هر {len(locs)} نشانی نقشه باز و قابل نمایه است',not bad,bad)
    heads={x:head(get(x).text) for x in locs}
    for k,n in (('t','عنوان'),('d','توضیح')):
        v=[h[k] for h in heads.values()]; ok(f'{n}: هیچ صفحه‌ای خالی یا تکراری نیست',all(v) and len(set(v))==len(v),[x for x in v if v.count(x)>1 or not x][:4])

def fields():
    i=P['COIN-REZA']['id'];u=P['COIN-REZA']['url']; auto=head(get(u).text)
    wp(f'update_post_meta({i},"_cns_seo_title","عنوان دستی");update_post_meta({i},"_cns_seo_text","توضیح دستی \\"گیومه\\" ");'); h=head(get(u).text); ok('عنوان و توضیح دستی کالا',h['t'].startswith('عنوان دستی') and h['d'].startswith('توضیح دستی "گیومه"'),h)
    wp(f'update_post_meta({i},"_cns_seo_hide","yes");'); h=head(get(u).text); sm=get('/wp-sitemap-posts-product-1.xml').text; ok('کالای پنهان از گوگل: noindex و بیرون از نقشه',"noindex" in h['r'] and u not in sm and get(u).status_code==200)
    wp(f'foreach(["title","text","hide"] as $k) delete_post_meta({i},"_cns_seo_".$k);'); h=head(get(u).text); ok('خالی: نوشته‌ی خودکار برمی‌گردد',(h['t'],h['d'])==(auto['t'],auto['d']))

def old():
    for a,b in (('/index.html','/'),('/shop.html','/shop/'),('/shop.html?category=coin',P['COIN-REZA']['cat']),('/product.html?id=coin-reza',P['COIN-REZA']['url']),('/classic-nav/product.html?id=coin-reza',P['COIN-REZA']['url']),('/story.html?id=coin-reza','/stories/?story=coin-reza'),('/guide.html','/guide/'),('/about.html','/about/'),('/cart.html','/cart/'),('/login.html','/my-account/')):
        r=S.get(B+a,allow_redirects=False); w=b if b.startswith('http') else B+b; ok('۳۰۱: '+a,r.status_code==301 and unquote(r.headers['Location'])==unquote(w),(r.status_code,r.headers.get('Location')))
    ok('شناسه‌ی ناشناخته: ۴۰۴',[S.get(B+x,allow_redirects=False).status_code for x in ('/product.html?id=xyz','/nist.html','/story.html?id=../../x')]==[404]*3)

def schema():
    for p in P.values():
        n=head(get(p['url']).text); k=kinds(n); o=[x for x in n['n'] if x['@type']=='Product']
        p['ok']=(p['buy'] and p['price'] and len(o)==1 and 'ItemPage' not in k) if o else ('ItemPage' in k and not p['buy'])
        if o:
            f=o[0]['offers']; f=f[0] if isinstance(f,list) else f; s=(f.get('priceSpecification') or [{}]); s=s[0] if isinstance(s,list) else s
            p['ok']=p['ok'] and str(f.get('price') or s.get('price'))==p['price']+'0' and (f.get('priceCurrency') or s.get('priceCurrency'))=='IRR' and f['availability'].endswith('InStock') and not {'aggregateRating','review'}&set(o[0]) and o[0].get('sku')==p['sku']
    ok('اسکیمای کالا: ریال درست فقط برای کالای قابل خرید؛ بقیه بی‌قیمت',all(p['ok'] for p in P.values()),[p['sku'] for p in P.values() if not p['ok']]); ok('امتیاز و نظر ساختگی نیست',not re.search('aggregateRating|reviewCount',get(P['COIN-REZA']['url']).text))
    for n,u,w in (('خانه','/',{'Organization','WebSite'}),('دسته',P['COIN-REZA']['cat'],{'BreadcrumbList'}),('کالای قابل خرید',next(p['url'] for p in P.values() if p['buy']),{'BreadcrumbList','Product','Offer'}),('قصه','/stories/?story=coin-reza',{'Article','BreadcrumbList'}),('راهنما','/guide/',{'Article'})):
        t=get(u).text; h=head(t); ok('اسکیما: '+n,w<=set(re.findall(r'"@type":"(\w+)"',t)),kinds(h))

def search():
    q=lambda x:[s for s in re.findall(r'data-buy="([^"]+)"',get('/shop/',params={'q':x}).text)] or [unquote(s) for s in re.findall(r'<article class="product-card.*?href="([^"]+)"',get('/shop/',params={'q':x}).text,re.S)]
    ids=lambda x:json.loads(wp(f'echo json_encode(cns_search_ids_for_test(\'{x}\'));')) if False else sorted(set(q(x)))
    for a in (('۱۳۰۸','1308','١٣٠٨'),('سکه','سكه'),('آریامهر','اریامهر'),('نقره‌ی','نقرهٔ','نقرۀ','نقره'),('شیر و خورشید','شير و خورشيد')):
        r=[ids(x) for x in a]; ok('جست‌وجوی یکسان: '+' / '.join(a),r[0] and all(x==r[0] for x in r),[len(x) for x in r])
    i=P['NOTE-020202']['id']; wp(f'$p=wc_get_product({i});$p->update_meta_data("_cn_serial","۱۱/۰۰۰۰۰۴");$p->save();'); u=unquote(P['NOTE-020202']['url'])
    for x in ('۱۱/۰۰۰۰۰۴','11/000004','11000004','000004','سریال ۰۰۰۰۰۴'): t=unquote(get('/shop/',params={'q':x}).text); ok('جست‌وجوی سریال: '+x,u in t)
    ok('سریال نامربوط چیزی نمی‌آورد',u not in unquote(get('/shop/',params={'q':'999999999'}).text))

def csv():
    c=lambda t:json.loads(wp('echo json_encode(cns_csv_clean('+json.dumps(t,ensure_ascii=False).replace('$','\\$')+'));'))
    H='کد کالا,نام کالا,دسته,شماره سریال,تعداد رقم سریال\n'
    for n,cell,w in (('انگلیسی با صفر','000123,','۰۰۰۱۲۳'),('فارسی','۰۰۰۰۰۷,','۰۰۰۰۰۷'),('صفر افتاده، تعداد رقم ۶','4,6','۰۰۰۰۰۴'),('شش رقمی انگلیسی','955556,','۹۵۵۵۵۶')): r=c(H+'A1,اسکناس,اسکناس‌ها,'+cell+'\n'); ok('سریال فایل: '+n,not r['errors'] and w in r['csv'],r)
    for n,cell in (('کوتاه و مبهم','42,'),('نماد علمی اکسل','9.55555E+05,'),('تاریخ اکسل','11-Apr,'),('تعداد رقم ناسازگار','123456,4')): r=c(H+'A1,اسکناس,اسکناس‌ها,'+cell+'\n'); ok('رد شد: '+n,r['errors'],r)

def similar():
    u=P['COIN-REZA']['url']; ok('کالاهای مشابه از ۱٫۸ پیش‌فرض روشن است','cn-similar' in get(u).text); wp('$o=cns_options();$o["similar"]="no";update_option("cns_options",$o);'); ok('مدیر می‌تواند خاموشش کند','cn-similar' not in get(u).text)
    wp('$o=get_option("cns_options",[]);$o=is_array($o)?$o:[];$o["similar"]="yes";update_option("cns_options",$o);'); t=get(u).text; b=re.search(r'<section class="[^"]*cn-similar.*?</section>',t,re.S); l=set(unquote(x) for x in re.findall(r'href="([^"]*/product/[^"]+)"',b[0])) if b else set(); sold={unquote(p['url']) for p in P.values() if p['st']=='sold'}
    ok('روشن: حداکثر ۴ کالای واقعی، بدون خود کالا و فروخته‌شده',1<=len(l)<=4 and unquote(u) not in l and not l&sold,l)

g={k:v for k,v in globals().items()}
reset()
for n in sys.argv[1:] or 'index fields old schema search csv similar'.split(): print('==',n); setup(); g[n](); reset()
print(sum(res),'/',len(res))
