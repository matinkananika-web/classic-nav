"""آزمون مرحله‌ی ۸ (سئو). اجرا: S8=/srv/s8b PORT=8141 python3 test_stage8.py [بخش…]"""
import requests,re,json,subprocess,os,sys,html,time,urllib.parse as U
from html.parser import HTMLParser
P=os.environ.get('PORT','8141');H=os.environ.get('S8','/srv/s8b');B=f'http://127.0.0.1:{P}'
res=[]
def ok(n,c,x=''): res.append((n,bool(c))); print('✓' if c else '✗ FAIL',n,'' if c else str(x)[:500],flush=True)
def wp(php):
    r=subprocess.run([H+'/wp','eval',php],capture_output=True,text=True)
    if r.returncode or r.stderr.strip(): print('WPERR',r.stderr[-400:],r.stdout[-300:])
    return r.stdout.strip()
def get(p,s=None,**k): return (s or requests).get(p if p.startswith('http') else B+p,allow_redirects=k.pop('follow',False),timeout=60,**k)
def ld(t): return [x for b in re.findall(r'<script type="application/ld\+json">(.*?)</script>',t,re.S) for d in [json.loads(b)] for x in d.get('@graph',[d])]
def one(t,k): return next((x for x in ld(t) if x.get('@type')==k),None)
def meta(t,n): m=re.search(r'<meta (?:name|property)="'+re.escape(n)+r'" content="([^"]*)"',t); return html.unescape(m.group(1)) if m else ''
def canon(t): m=re.search(r'rel="canonical" href="([^"]+)"',t); return m.group(1) if m else ''
def title(t): return html.unescape(re.search(r'<title>(.*?)</title>',t,re.S).group(1))
def user(name,role):
    """کاربر آزمایشی و نشست واردشده‌اش؛ ورود دومرحله‌ای جای دیگری آزموده شده است."""
    out=wp(f'''$u=get_user_by("login","{name}");$i=$u?$u->ID:wp_insert_user(["user_login"=>"{name}","user_pass"=>wp_generate_password(),"user_email"=>"{name}@example.test","role"=>"{role}","display_name"=>"{name}"]);$k="JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ";update_user_meta($i,"_two_factor_totp_key",$k);update_user_meta($i,"_two_factor_enabled_providers",["Two_Factor_Totp"]);update_user_meta($i,"_two_factor_provider","Two_Factor_Totp");$e=time()+7200;$m=WP_Session_Tokens::get_instance($i);$t=$m->create($e);$x=$m->get($t);$x["two-factor-login"]=time();$x["two-factor-provider"]="Two_Factor_Totp";$m->update($t,$x);echo json_encode([$i,AUTH_COOKIE=>wp_generate_auth_cookie($i,$e,"auth",$t),LOGGED_IN_COOKIE=>wp_generate_auth_cookie($i,$e,"logged_in",$t)]);''')
    d=json.loads(out);s=requests.Session();s.uid=d.pop('0')
    for k,v in d.items(): s.cookies.set(k,U.quote(v),domain='127.0.0.1')
    return s
class Form(HTMLParser):
    """خانه‌های یک فرم، همان‌طور که مرورگر می‌فرستد."""
    def __init__(f,want): super().__init__(); f.want=want; f.on=False; f.d=[]; f.area=None; f.sel=None
    def handle_starttag(f,t,a):
        c=dict(a); n=c.get('name')
        if t=='form': f.on=all(c.get(k)==v for k,v in f.want.items()); return
        if not f.on: return
        if t=='input' and n and c.get('type') not in('submit','button','file','image') and not (c.get('type') in('checkbox','radio') and 'checked' not in c): f.d.append((n,c.get('value','on' if c.get('type')=='checkbox' else '') or ''))
        elif t=='textarea' and n: f.area=[n,'']
        elif t=='select' and n: f.sel=[n,[],'multiple' in c]
        elif t=='option' and f.sel: f.sel[1].append((c.get('value',''),'selected' in c))
    def handle_startendtag(f,t,a): f.handle_starttag(t,a)
    def handle_data(f,x):
        if f.area: f.area[1]+=x
    def handle_endtag(f,t):
        if t=='form': f.on=False
        if t=='textarea' and f.area: f.d.append(tuple(f.area)); f.area=None
        if t=='select' and f.sel:
            v=[x for x,y in f.sel[1] if y] or ([f.sel[1][0][0]] if f.sel[1] and not f.sel[2] else [])
            f.d+=[(f.sel[0],x) for x in v]; f.sel=None
def fields(t,**want): f=Form(want); f.feed(t); return f.d
def form(s,pid):
    t=s.get(f'{B}/wp-admin/post.php?post={pid}&action=edit').text; return t,fields(t,name='post')
def save(s,pid,drop=(),**k):
    t,d=form(s,pid); d=[(n,v) for n,v in d if n not in k and n not in drop]; d+=[(n,v) for n,v in k.items() if v is not None]
    return s.post(f'{B}/wp-admin/post.php',data=d,allow_redirects=True)
def sku(c): return int(wp(f'echo wc_get_product_id_by_sku("{c}");'))
OLD='GOLD-AHMAD-DATE'
parts={}
def part(f): parts[f.__name__]=f; return f

@part
def address():
    q=U.quote
    child=wp('echo get_term_link(19,"product_cat");'); name=child.rstrip('/').split('/')[-1]
    for n,p,code,to in [('زیردسته بدون مادر',f'/product-category/{name}/',301,child),('زیردسته با مادر',child,200,None),('صفحه‌ی یک',"/shop/page/1/?utm_source=x",301,'/shop/?utm_source=x'),
        ('موزه صفحه‌ی ۲','/museum/page/2/',301,'/museum/'),('خانه صفحه‌ی ۲','/page/2/',301,'/'),('دوره‌ی ناموجود','/qajar/page/9/',404,None),('قصه‌های ناموجود','/stories/page/9/',404,None),
        ('ویترین ناموجود','/shop/page/99/',404,None),('آرشیو ناموجود','/sold/page/9/',404,None),('قصه‌ی ناموجود','/stories/?story=nope',404,None),('نشانی قدیمی کالا','/product.html?id=coin-reza',301,None),('نشانی قدیمی فهرست','/shop.html?category=coin',301,None),('تگ','/product-tag/x/',404,None)]:
        r=get(p); l=r.headers.get('Location',''); ok(f'{n}: {code}',r.status_code==code and (to is None or l==(to if to.startswith('http') else B+to)),(r.status_code,l))
    for p in['/cart/','/checkout/','/my-account/','/order-tracking/','/shop/?q=a','/shop/?sort=low','/shop/?f_x=1&era='+q('قاجار'),'/?s=a']:
        r=get(p,follow=True); ok(f'در گوگل نیاید: {U.unquote(p)}','noindex' in (r.headers.get('X-Robots-Tag','')+meta(r.text,'robots')+''.join(re.findall(r"<meta name='robots' content='([^']*)",r.text))),r.url)
    t=get('/shop/page/2/').text; ok('صفحه‌ی دوم نشانی اصلی خودش را دارد',canon(t)==B+'/shop/page/2/',canon(t)); ok('صفحه‌ی دوم عنوان جدا دارد','صفحه‌ی ۲' in title(t),title(t)); ok('صفحه‌ی دوم پیوند قبلی دارد','rel="prev"' in t)
    r=get('/robots.txt').text; ok('robots.txt نقشه را معرفی می‌کند','Sitemap: '+B+'/wp-sitemap.xml' in r,r)
    m=get('/wp-sitemap.xml').text; urls=[]
    for x in re.findall('<loc>([^<]+)',m): urls+=re.findall('<loc>([^<]+)',get(x).text)
    ok('نقشه‌ی سایت بدون صفحه‌ی خصوصی، نمونه و جست‌وجو',urls and not [u for u in urls if re.search(r'cart|checkout|my-account|tracking|hello-world|sample-page|\?(?!story)',u)],[u for u in urls if '?' in u][:3])
    ok('آرشیو در نقشه هست',B+'/sold/' in urls)
    # تغییر نامک
    old=wp('$p=wc_get_product_id_by_sku("GOLD-AHMAD-DATE");$o=get_permalink($p);update_option("t8_slug",get_post_field("post_name",$p));wp_update_post(["ID"=>$p,"post_name"=>"t8-new-slug"]);echo $o;')
    r=get(old); ok('نامک عوض‌شده ۳۰۱ می‌شود',r.status_code==301 and r.headers['Location']==B+'/product/t8-new-slug/',(r.status_code,r.headers.get('Location'))); wp('$p=wc_get_product_id_by_sku("GOLD-AHMAD-DATE");wp_update_post(["ID"=>$p,"post_name"=>urldecode(get_option("t8_slug"))]);delete_post_meta($p,"_wp_old_slug");delete_option("t8_slug");')

@part
def redirects():
    s=user('t8admin','administrator'); wp('global $wpdb;$wpdb->query("DELETE FROM ".cns_404_table());update_option("cns_redirects",[]);')
    for p in['/old-page/','/old-page/?phone=09120000000','/wp-login2.php','/.env','/قدیمی/صفحه']: get(p)
    rows=wp('global $wpdb;echo json_encode($wpdb->get_results("SELECT path,hits FROM ".cns_404_table()." ORDER BY hits DESC",ARRAY_N));'); d=dict(json.loads(rows))
    ok('۴۰۴ شمرده می‌شود، بدون پرسش و بدون ربات رخنه‌جو',d=={'/old-page':'2','/قدیمی/صفحه':'1'},d)
    t=s.get(B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=links').text; ok('زبانه‌ی نشانی‌ها',"/old-page" in t and 'ریدایرکت‌های دستی' in t,t[:300])
    n=re.search(r'name="action" value="cns_redirect">(?:<input type="hidden" name="from"[^>]*>)?<input type="hidden"(?: id="_wpnonce")? name="_wpnonce" value="(\w+)"',t).group(1)
    def add(f,to,**k): return s.post(B+'/wp-admin/admin-post.php',data={'action':'cns_redirect','_wpnonce':n,'from':f,'to':to,**k}).text
    add('/old-page/','/shop/'); r=get('/old-page/'); ok('ریدایرکت دستی ۳۰۱',r.status_code==301 and r.headers['Location'].rstrip('/')==B+'/shop',r.headers)
    ok('مقصد بیرونی رد می‌شود','داخل همین سایت' in add('/x/','https://evil.example/')); ok('حلقه رد می‌شود','مقصد نهایی' in add('/shop-x/','/old-page/')); ok('زنجیره رد می‌شود','مقصد یک ریدایرکت' in add('/shop','/about/'))
    c=user('t8cust','customer'); r=c.post(B+'/wp-admin/admin-post.php',data={'action':'cns_redirect','_wpnonce':n,'from':'/z','to':'/shop/'},allow_redirects=False); ok('مشتری نمی‌تواند ریدایرکت بسازد','/z' not in wp('echo json_encode(get_option("cns_redirects"),64);'),r.status_code)
    add('/old-page/','',drop=1); ok('برداشتن ریدایرکت',get('/old-page/').status_code==404)

@part
def product():
    s=user('t8admin','administrator'); i=sku(OLD); url=wp(f'echo get_permalink({i});'); before=get(url).text
    t,d=form(s,i); ok('کادر سئو کامل است',all(x in t for x in['data-serp-title','_cns_social_title','_cns_social_image','_cns_seo_topics','cns_alt[']))
    ph=re.findall(r'name="(cns_alt\[\d+\])"',t); ok('خانه‌ی متن جایگزین برای هر عکس',len(ph)>=1,ph)
    r=save(s,i,**{'_cns_seo_title':'عنوان آزمون <b>۸</b>','_cns_seo_text':'توضیح آزمون','_cns_social_title':'عنوان اجتماعی','_cns_social_text':'توضیح اجتماعی','_cns_social_image':str(re.search(r'\d+',ph[0]).group(0)),'_cns_seo_topics':'موضوع پنهان، قاجار',ph[0]:'روی سکه، آزمون'})
    a=get(url).text
    ok('عنوان و توضیح گوگل',title(a)=='عنوان آزمون ۸ | کلاسیک ناو' and meta(a,'description')=='توضیح آزمون',(title(a),meta(a,'description')))
    ok('عنوان و توضیح اجتماعی',meta(a,'og:title')=='عنوان اجتماعی' and meta(a,'og:description')=='توضیح اجتماعی')
    ok('عکس اجتماعی',meta(a,'og:image').startswith(B),meta(a,'og:image')); ok('متن جایگزین در صفحه','alt="روی سکه، آزمون"' in a); ok('موضوع‌ها در صفحه نیست','موضوع پنهان' not in a)
    save(s,i,**{k:'' for k in['_cns_seo_title','_cns_seo_text','_cns_social_title','_cns_social_text','_cns_social_image','_cns_seo_topics',ph[0]]})
    z=get(url).text; ok('خالی کردن خانه‌ها به حالت قبل برمی‌گردد',title(z)==title(before) and meta(z,'description')==meta(before,'description') and wp(f'echo count(array_filter(array_keys(get_post_meta({i})),fn($k)=>str_starts_with($k,"_cns_s")));')=='0',title(z))
    c=user('t8cust','customer'); r=c.get(f'{B}/wp-admin/post.php?post={i}&action=edit',allow_redirects=False); ok('مشتری فرم را نمی‌بیند','_cns_seo_title' not in r.text)
    # قالب
    ok('قالب: تکه‌ی خالی نوشته نمی‌شود',wp('echo cns_seo_fill("{نام}[، سال {سال}][ ({جنس})]",["نام"=>"سکه","سال"=>"","جنس"=>"نقره"]);')=='سکه (نقره)')
    ok('قالب: سال تکراری نوشته نمی‌شود',wp('echo cns_seo_fill("{نام}[، {سال}]",["نام"=>"سکه ۱۳۱۰","سال"=>"۱۳۱۰ شمسی"],64,true);')=='سکه ۱۳۱۰')
    t=s.get(B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=templates').text; base={k:v for k,v in fields(t,action='options.php') if not k.startswith('cns_')}
    r=s.post(B+'/wp-admin/options.php',data={**base,'cns_seo[templates][product_title]':'خرید {نام}[، {جنس}]'}); a=get(url).text; ok('قالب تازه به کار می‌رود',title(a).startswith('خرید یک تومان'),title(a))
    r=s.post(B+'/wp-admin/options.php',data={**base,'cns_seo[templates][product_title]':'{اصالت}'}); ok('نشانه‌ی ناشناس پذیرفته نمی‌شود','نمی‌شناسیم' in r.text and 'اصالت' not in wp('echo cns_seo_template("product_title");'))
    s.post(B+'/wp-admin/options.php',data={**base,'cns_seo[templates][product_title]':''}); ok('خالی یعنی قالب آغازین',title(get(url).text)==title(before))

@part
def schema():
    ids=json.loads(wp('$o=[];foreach(get_posts(["post_type"=>"product","numberposts"=>-1]) as $p){$i=classicnav_item("pid",$p->ID);$o[]=[$i["url"],$i["price"],$i["checkout"],$i["archive"],$i["name"]];}echo json_encode($o);'))
    bad=[];n=0
    for u,price,buy,arch,name in ids:
        t=get(u).text; p=one(t,'Product'); vis=re.search(r'data-detail-price>([^<]*)<',t); vis=vis.group(1) if vis else ''; num=int(''.join(str('۰۱۲۳۴۵۶۷۸۹'.index(c)) for c in vis if c in '۰۱۲۳۴۵۶۷۸۹') or 0)
        if buy and price:
            n+=1; o=p and p['offers']
            if not p or o['priceCurrency']!='IRR' or int(o['price'])!=num*10 or o['availability']!='https://schema.org/InStock' or p['name']!=name or not p['image'] or 'data-buy' not in t: bad.append((name,p and o,num))
        elif p or not one(t,'ItemPage'): bad.append((name,'Product نباید باشد'))
        if re.search(r'aggregateRating|"review"|priceValidUntil|shippingDetails|MerchantReturn',t): bad.append((name,'ادعای ساختگی'))
    ok(f'قیمت و موجودی داده‌ی ساختاریافته با صفحه یکی است ({n} کالای خریدنی از {len(ids)})',not bad and n,bad[:3])
    for n,p in [('ویترین','/shop/'),('دسته',wp('echo get_term_link(16,"product_cat");')),('قصه‌ها','/stories/'),('دوره','/qajar/'),('آرشیو','/sold/')]:
        t=get(p).text; c=one(t,'CollectionPage'); shown=len(re.findall(r'<article class="product-card',t)); ok(f'CollectionPage {n}',c and len(c['mainEntity']['itemListElement'])==shown and c['url']==canon(t) and one(t,'BreadcrumbList'),(c and len(c.get('mainEntity',{}).get('itemListElement',[])),shown))
    t=get('/').text; ok('Organization و WebSite در صفحه‌ی اصلی',one(t,'Organization') and one(t,'WebSite')['name']=='کلاسیک ناو')

@part
def sold():
    s=user('t8admin','administrator'); i=sku('MEDAL-25TH'); url=wp(f'echo get_permalink({i});'); t=get(url)
    ok('صفحه‌ی فروخته‌شده باز است و گوگل می‌بیند',t.status_code==200 and 'noindex' not in t.text and canon(t.text)==url); ok('فروخته شد، شناسنامه، عکس، درخواست مشابه، پیشنهاد',all(x in t.text for x in['فروخته شد','شناسنامهٔ کالا','gallery-slide','id="wanted"','نمونه‌های مشابه در ویترین']))
    ok('هیچ راه خرید و قیمتی نیست','data-buy=' not in t.text.split('cn-similar')[0] and not one(t.text,'Product'))
    e=s.get(f'{B}/wp-admin/post.php?post={i}&action=edit').text; ok('دکمه‌ی زباله‌دان نیست','action=trash' not in e and 'cns_may_drop' in e)
    n=wp(f'wp_set_current_user({s.uid});echo current_user_can("delete_post",{i})?"y":"n",current_user_can("delete_post",'+str(sku(OLD))+')?"y":"n";'); ok('حذف فروخته‌شده بسته و حذف کالای عادی باز',n=='ny',n)
    save(s,i,post_status='draft',**{'hidden_post_status':'draft'}); ok('از انتشار بیرون نمی‌رود',wp(f'echo get_post_status({i});')=='publish')
    save(s,i,cns_may_drop='yes'); ok('با اجازه‌ی صریح می‌شود',wp(f'wp_set_current_user({s.uid});echo current_user_can("delete_post",{i})?"y":"n";')=='y'); save(s,i,drop=('cns_may_drop',)); ok('پس گرفتن اجازه',wp(f'wp_set_current_user({s.uid});echo current_user_can("delete_post",{i})?"y":"n";')=='n')
    m=user('t8shop','shop_manager'); e=m.get(f'{B}/wp-admin/post.php?post={i}&action=edit').text; ok('مدیر فروشگاه گزینه‌ی اجازه را ندارد','name="cns_may_drop"' not in e)
    a=get('/sold/'); k=int(wp('echo cns_find(["archive"=>1,"sold"=>true])["total"];')); ok('آرشیو همه‌ی فروخته‌شده‌ها را دارد',a.status_code==200 and len(re.findall('product-card"',a.text))==k,k); wp('for($k=0;$k<30;$k++){$p=new WC_Product_Simple();$p->set_props(["name"=>"فروخته‌ی آزمایشی $k","sku"=>"T8S-$k","status"=>"publish"]);$p->update_meta_data("_cn_status","sold");$p->save();}'); a=get('/sold/page/2/'); ok('صفحه‌ی دوم آرشیو',a.status_code==200 and canon(a.text)==B+'/sold/page/2/' and 'product-card"' in a.text and get('/sold/page/9/').status_code==404,(a.status_code,canon(a.text)))

def robots(t): m=re.search(r'<meta name=.robots. content=.([^"\']*)',t); return m.group(1) if m else ''
def feet(p='/about/'): return re.findall(r'<a ([^>]*)>([^<]+)</a>',re.search(r'<div class="wrap footer-nav">(.*?)</div>',get(p).text).group(1))
@part
def footer():
    wp('delete_option("cns_seo");') # بخش‌های قبلی فرم قالب‌ها را بدون این گزینه می‌فرستند.
    n=lambda:[x[1] for x in feet()]; base=['ویترین','قصه‌ها','موزه','راهنمای اصالت','درباره‌ی ما']; end=['آرشیو فروش','پیگیری سفارش']; full=end[:1]+['مجله‌ی کلاسیک ناو']+end[1:]
    ok('بی‌صفحه‌ی مجله: فقط آرشیو و پیگیری',n()==base+end,n())
    pg=wp('$p=wp_insert_post(["post_type"=>"page","post_status"=>"publish","post_title"=>"مجله","post_name"=>"magazine"]);update_option("page_for_posts",$p);echo $p;'); ok('مجله‌ی خالی در فوتر نیست و از گوگل پنهان است',n()==base+end and 'noindex' in get('/magazine/').text,n())
    a=wp('echo wp_insert_post(["post_type"=>"post","post_status"=>"draft","post_title"=>"نوشته‌ی آزمایشی","post_name"=>"t8-foot","post_content"=>"متن آزمایشی"]);'); ok('پیش‌نویس کافی نیست',n()==base+end)
    wp(f'wp_update_post(["ID"=>{a},"post_status"=>"publish"]);'); ok('نوشته‌ی تأییدنشده هم کافی نیست',n()==base+end and wp(f'echo get_post_status({a});')=='pending')
    wp(f'update_post_meta({a},"_cns_approved","yes");wp_update_post(["ID"=>{a},"post_status"=>"publish"]);'); ok('با اولین نوشته‌ی منتشرشده می‌آید',n()==base+full,n()); ok('در صفحه‌ی اصلی، ویترین، کالا و موزه هم همان',all([x[1] for x in feet(p)]==base+full for p in['/','/shop/','/museum/','/sold/','/magazine/','/order-tracking/',wp(f'echo get_permalink({sku(OLD)});')]))
    links=feet(); urls=[re.search('href="([^"]+)"',x[0]).group(1) for x in links]; ok('پیوند معمولی، بدون nofollow و بدون تکرار',all('rel=' not in x[0] and x[0].startswith('href="') for x in links) and len(set(urls))==len(urls),links)
    r=[get(u) for u in urls]; ok('همه ۲۰۰، بدون پرش، و هر نشانی همان نشانی اصلی',all(x.status_code==200 for x in r) and all(canon(x.text)==u for x,u in zip(r,urls) if 'order-tracking' not in u),[(u,x.status_code,canon(x.text)) for x,u in zip(r,urls)])
    ok('صفحه‌ی این پیوندها از دید گوگل بسته نیست',all('nofollow' not in robots(x.text) for x,u in zip(r,urls) if 'order-tracking' not in u) and 'nofollow' not in robots(get('/').text))
    t=get('/order-tracking/'); smap=''.join(get(z).text for z in re.findall('<loc>([^<]+)',get('/wp-sitemap.xml').text)); ok('پیگیری سفارش: noindex در سربرگ و صفحه، بیرون از نقشه‌ی سایت، و نه بسته در robots.txt تا گوگل noindex را ببیند','noindex' in t.headers.get('X-Robots-Tag','') and 'noindex' in robots(t.text) and 'order-tracking' not in smap and 'order-tracking' not in get('/robots.txt').text)
    t=get('/order-tracking/?order=1&phone=09120000000'); ok('با نشانی دنباله‌دار هم noindex','noindex' in t.headers.get('X-Robots-Tag','') and 'noindex' in robots(t.text))
    ok('آرشیو و مجله در نقشه‌ی سایت‌اند، هرکدام یک بار',all(smap.count('<loc>'+B+p+'</loc>')==1 for p in['/sold/','/magazine/']))
    d={p:get(p) for p in['/sold','/magazine','/order-tracking','/sold/page/1/','/magazine/page/1/',f'/?page_id={pg}','/?cns_sold=1']}; ok('نشانی‌های دیگر همین صفحه‌ها نسخه‌ی تکراری نمی‌سازند',all(x.status_code==301 or (x.status_code==200 and canon(x.text) in(B+'/sold/',B+'/magazine/')) for x in d.values()),{p:(x.status_code,x.headers.get('Location'),canon(x.text)) for p,x in d.items()})
    ok('دنباله‌ی تبلیغاتی به نشانی اصلی اشاره می‌کند',canon(get('/sold/?utm_source=x').text)==B+'/sold/' and canon(get('/magazine/?utm_source=x').text)==B+'/magazine/')
    m=wp('$m=wp_create_nav_menu("t8foot");foreach([["ویترین","/shop/"],["فروخته‌ها","/sold/"]] as $x)wp_update_nav_menu_item($m,0,["menu-item-title"=>$x[0],"menu-item-url"=>home_url($x[1]),"menu-item-status"=>"publish"]);$l=get_theme_mod("nav_menu_locations",[]);$l["primary"]=$m;set_theme_mod("nav_menu_locations",$l);echo $m;'); u=[re.search('href="([^"]+)"',x[0]).group(1) for x in feet()]; ok('آنچه در منوی مدیر هست دو بار نمی‌آید',u.count(B+'/sold/')==1 and len(set(u))==len(u),u); wp(f'wp_delete_nav_menu({m});$l=get_theme_mod("nav_menu_locations",[]);unset($l["primary"]);set_theme_mod("nav_menu_locations",$l);')
    wp(f'wp_update_post(["ID"=>{a},"post_status"=>"draft"]);'); ok('با برداشتن آخرین نوشته، مجله از فوتر می‌رود',n()==base+end,n())
    s=user('t8admin','administrator'); q=B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=templates'; t=s.get(q).text; ok('گزینه در پیشخوان روشن است',re.search(r'name="cns_seo\[footer\]" value="yes"[^>]*checked',t),re.findall(r'<input[^>]*cns_seo\[footer[^>]*>',t))
    wp('update_option("cns_seo",["templates"=>[],"footer"=>"no","google"=>[]]);'); ok('مدیر می‌تواند خاموش کند؛ پیگیری می‌ماند',n()==base+end[1:],n()); wp('delete_option("cns_seo");')
    wp('global $wpdb;$wpdb->query("UPDATE {$wpdb->prefix}cns_items SET archive=0");wp_cache_flush();'); ok('بدون کالای فروخته‌شده، آرشیو در فوتر نیست',n()==base+end[1:],n())

def fresh_tree(due): wp(f'foreach(CNS_TREE_APPROVED as $k){{$t=cns_category_by_key($k);$t&&wp_delete_term($t->term_id,"product_cat");}}update_option("cns_tree_due",{due});delete_transient("cns_tree_wait");')
def places(pid): return set(filter(None,wp(f'echo implode(",",array_map("cns_category_key",wp_get_object_terms({pid},"product_cat")));').split(',')))
LINKS='echo md5(json_encode(array_map("get_permalink",get_posts(["post_type"=>"product","numberposts"=>-1,"fields"=>"ids","orderby"=>"ID"]))));'

@part
def subs():
    """چهار زیردسته‌ی تأییدشده: ساخت یک‌باره، محتوا، پیوندها و هماهنگ ماندن."""
    K=dict(zip(['coin-qajar','coin-pahlavi','banknote-pahlavi','banknote-republic'],['سکه‌های قاجار','سکه‌های پهلوی','اسکناس‌های پهلوی','اسکناس‌های جمهوری اسلامی']))
    fresh_tree('CNS_TREE_APPROVED'); links=wp(LINKS); want=json.loads(wp('$o=[];foreach(CNS_TREE_APPROVED as $k)$o[$k]=cns_tree_items($k);echo json_encode($o);')); before=int(wp('echo wp_count_terms(["taxonomy"=>"product_cat","hide_empty"=>false]);'))
    get('/');get('/shop/'); ok('بازدید مشتری چیزی نمی‌سازد',wp('echo cns_category_by_key("coin-qajar")?1:0;')=='0')
    s=user('t8admin','administrator'); s.get(B+'/wp-admin/'); d=json.loads(wp('$o=[];foreach(CNS_TREE_APPROVED as $k){$t=cns_category_by_key($k);$i=$t?array_map("intval",get_objects_in_term($t->term_id,"product_cat")):[];sort($i);$o[$k]=$t?[$t->name,get_term_link($t),$i,$t->description,get_term_meta($t->term_id,"cns_seo_title",true),get_term_meta($t->term_id,"cns_seo_text",true)]:null;}echo json_encode($o);'))
    ok('هر چهار ساخته شدند، با نام خواسته‌شده',{k:v and v[0] for k,v in d.items()}==K,d); ok('هرکدام دقیقاً کالاهای دارای همان مشخصات',all(v[2]==sorted(want[k]) and v[2] for k,v in d.items())); ok('فقط همین چهار دسته اضافه شد',int(wp('echo wp_count_terms(["taxonomy"=>"product_cat","hide_empty"=>false]);'))==before+4); ok('نشانی کالاها عوض نشد',links==wp(LINKS))
    T={k:get(v[1]).text for k,v in d.items()}
    ok('عنوان، توضیح و سرتیتر هر کدام مستقل',all(len({f(x) for x in T.values()})==4 for f in(title,lambda t:meta(t,'description'),lambda t:re.search('<h1>(.*?)</h1>',t).group(1),lambda t:re.search('</h1><p>(.*?)</p>',t).group(1))),[title(x) for x in T.values()])
    ok('نشانی اصلی خودش و باز برای گوگل',all(canon(T[k])==v[1] and 'noindex' not in robots(T[k]) for k,v in d.items())); smap=get('/wp-sitemap-taxonomies-product_cat-1.xml').text; ok('در نقشه‌ی سایت',all(v[1] in smap for v in d.values()))
    ok('طول عنوان و توضیح گوگل مناسب',all(len(title(x))<=65 and 70<=len(meta(x,'description'))<=165 for x in T.values()),[(len(title(x)),len(meta(x,'description'))) for x in T.values()])
    top=wp('echo get_term_link(cns_category_by_key("coin"));'); nav=lambda t:re.findall(r'<nav class="cn-topics".*?</nav>',t,re.S); t=get(top).text; ok('صفحه‌ی سکه‌ها به دو زیردسته پیوند معمولی دارد',nav(t) and all(f'<a class="text-link" href="{d[k][1]}">{K[k]}</a>' in nav(t)[0] for k in['coin-qajar','coin-pahlavi']) and 'nofollow' not in nav(t)[0],nav(t))
    ok('زیردسته به هم‌ردیفش پیوند دارد و به خودش نه',d['coin-pahlavi'][1] in nav(T['coin-qajar'])[0] and f'href="{d["coin-qajar"][1]}"' not in nav(T['coin-qajar'])[0]); ok('ویترین کلی و صفحه‌ی اصلی بی‌تغییر',not nav(get('/shop/').text) and not any(v[1] in get('/').text for v in d.values()))
    era=wp('echo cns_era_page_url("قاجار");'); e=get(era).text; ok('صفحه‌ی دوره و زیردسته به هم پیوند دارند',era in nav(T['coin-qajar'])[0] and d['coin-qajar'][1] in e and '/stories/?story=' in nav(e)[-1]); ok('صفحه‌ی دوره و زیردسته عنوان و سرتیتر جدا دارند',title(e)!=title(T['coin-qajar']) and re.search('<h1>(.*?)</h1>',e).group(1)!=K['coin-qajar'],title(e))
    pid=want['coin-qajar'][0]; p=get(wp(f'echo get_permalink({pid});')).text; ok('کالا به زیردسته و دوره پیوند دارد',f'href="{d["coin-qajar"][1]}"' in p and era in p); bc=re.search(r'<nav class="breadcrumbs".*?</nav>',p,re.S).group(0); ok('نوع کالا در مسیر بالا مثل قبل به دسته‌ی اصلی می‌رود',f'data-breadcrumb-product href="{top}"' in bc,bc)
    st=get(wp(f'echo classicnav_stories_url(classicnav_item("pid",{pid})["id"]);')).text; ok('قصه به زیردسته و دوره پیوند دارد',f'href="{d["coin-qajar"][1]}"' in st and era in st)
    # هماهنگ ماندن
    x=int(wp('$p=new WC_Product_Simple();$p->set_props(["name"=>"کالای آزمون دوره","sku"=>"T8-ERA","regular_price"=>"1000000","manage_stock"=>true,"stock_quantity"=>1,"status"=>"publish","category_ids"=>[cns_category_by_key("coin")->term_id]]);$p->update_meta_data("_cn_era","قاجار");$p->save();echo $p->get_id();')); ok('کالای تازه خودش به زیردسته‌ی دوره‌اش می‌رود',places(x)=={'coin','coin-qajar'},places(x))
    wp(f'$p=wc_get_product({x});$p->update_meta_data("_cn_era","پهلوی دوم");$p->save();'); ok('با اصلاح دوره جابه‌جا می‌شود',places(x)=={'coin','coin-pahlavi'},places(x)); wp(f'$p=wc_get_product({x});$p->update_meta_data("_cn_era","");$p->save();'); ok('کالای بی‌دوره دست نمی‌خورد',places(x)=={'coin','coin-pahlavi'},places(x))
    wp(f'$p=wc_get_product({x});$p->update_meta_data("_cn_era","قاجار");$p->set_category_ids([cns_category_by_key("medal")->term_id]);$p->save();'); ok('مدال قاجار به سکه‌های قاجار نمی‌رود',places(x)=={'medal'},places(x)); wp(f'wp_delete_post({x},true);')
    # یک بار ساخته می‌شود
    wp('wp_delete_term(cns_category_by_key("coin-pahlavi")->term_id,"product_cat");delete_transient("cns_tree_wait");'); s.get(B+'/wp-admin/'); ok('دسته‌ای که مدیر حذف کند برنمی‌گردد',wp('echo cns_category_by_key("coin-pahlavi")?1:0;')=='0')
    wp('wp_update_term(cns_category_by_key("coin-qajar")->term_id,"product_cat",["description"=>"متن مدیر"]);delete_transient("cns_tree_wait");'); s.get(B+'/wp-admin/'); ok('متن مدیر می‌ماند','<p>متن مدیر</p>' in get(d['coin-qajar'][1]).text)
    fresh_tree('CNS_TREE_APPROVED'); wp('update_option("cns_tree_due",["coin-qajar"]);'); c=user('t8cust','customer'); c.get(B+'/my-account/'); c.get(B+'/wp-admin/'); ok('مشتری واردشده هم چیزی نمی‌سازد',wp('echo cns_category_by_key("coin-qajar")?1:0;')=='0')
    fresh_tree('CNS_TREE_APPROVED'); s.get(B+'/wp-admin/')

@part
def pages():
    """صفحه‌بندی: هر صفحه با حداکثر دو کلیک از صفحه‌ی اول، پیوند معمولی، و فهرست کوتاه مثل قبل."""
    d=json.loads(wp(r"""$o=[];foreach([1,2,5,7,8,9,13,30,63,96,127,300] as $P){$L=function($p)use($P){preg_match_all('#<a href="http://x/(\d+)" aria-label#',classicnav_more($p,$P,fn($n)=>"http://x/$n"),$m);return array_map("intval",$m[1]);};$d=[1=>0];$q=[1];$most=0;$dup=0;while($q){$x=array_shift($q);$l=$L($x);$most=max($most,count($l));$dup+=count($l)-count(array_unique($l))+(int)in_array($x,$l,true);foreach($l as $n)if(!isset($d[$n])){$d[$n]=$d[$x]+1;$q[]=$n;}}$o[]=[$P,count($d),max($d),$most,$dup];}echo json_encode($o);"""))
    ok('همه‌ی صفحه‌ها پیدا می‌شوند',all(x[0]==x[1] for x in d),d); ok('حداکثر دو کلیک',all(x[2]<=2 for x in d),d); ok('بدون پیوند تکراری یا به خود',all(x[4]==0 for x in d),d); ok('ردیف کوتاه می‌ماند',all(x[3]<=26 for x in d if x[0]<=127),d)
    x=wp('echo wp_strip_all_tags(str_replace("</"," </",classicnav_more(3,7,fn($n)=>"x")));').split(); ok('تا هفت صفحه همان ردیف قبلی',x==['نمایش','بیشتر','۱','۲','۳','۴','۵','…','۷'],x)

@part
def moved():
    """نشانی‌های سایت قبلی: هر ردیف جدول انتقال در وردپرس با ۳۰۱ به همان مقصد و یک‌راست به صفحه‌ی ۲۰۰ می‌رسد."""
    wp('foreach(get_posts(["post_type"=>"page","meta_key"=>"_cns_era","numberposts"=>-1,"fields"=>"ids"]) as $i)wp_update_post(["ID"=>$i,"post_status"=>"draft"]);'); rows=json.load(open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'../enteghal-github/jadval.json'),encoding='utf8')); bad=[]
    for g,n,o,to in rows:
        if o=='/': continue
        r=get(o); z=U.unquote(r.headers.get('Location','')).replace(B,'')
        if r.status_code!=301 or z!=to or get(r.headers['Location']).status_code!=200: bad.append((o,r.status_code,z,to))
    ok(f'هر {len(rows)} نشانی قدیمی به مقصد جدول',not bad,bad[:4]); ok('کالا و قصه‌ی ناشناخته ۴۰۴',get('/product.html?id=nope').status_code==404==get('/story.html?id=nope').status_code)
    wp('foreach(get_posts(["post_type"=>"page","post_status"=>"draft","meta_key"=>"_cns_era","numberposts"=>-1,"fields"=>"ids"]) as $i)wp_update_post(["ID"=>$i,"post_status"=>"publish"]);'); r=get('/shop.html?era='+U.quote('قاجار')); ok('با انتشار صفحه‌ی دوره، نشانی قدیمی دوره به آن می‌رود',r.status_code==301 and r.headers['Location']==wp('echo cns_era_page_url("قاجار");'),r.headers.get('Location'))

@part
def tree():
    fresh_tree('[]'); s=user('t8admin','administrator'); u=B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=tree'; t=s.get(u).text
    k=re.findall(r'name="key" value="([\w-]+)"',t); st=json.loads(wp('$o=[];foreach(cns_tree() as $k=>$x){$n=cns_tree_state($k);$o[$k]=[$n["state"],count($n["ids"]),$n["say"]];}echo json_encode($o);')); print(json.dumps(st,ensure_ascii=False))
    ok('دکمه فقط برای آماده‌ها',set(k)=={a for a,b in st.items() if b[0]=='ready'},k); ok('دسته‌ی کم‌کالا دکمه ندارد',all(b[1]>=3 for a,b in st.items() if b[0]=='ready'))
    before=wp('echo wp_count_terms(["taxonomy"=>"product_cat","hide_empty"=>false]);'); links=wp('echo md5(json_encode(array_map("get_permalink",get_posts(["post_type"=>"product","numberposts"=>-1,"fields"=>"ids"]))));')
    n=re.search(r'name="key" value="coin-pahlavi"><input type="hidden"(?: id="_wpnonce")? name="_wpnonce" value="(\w+)"',t).group(1); s.post(B+'/wp-admin/admin-post.php',data={'action':'cns_tree','key':'coin-pahlavi','_wpnonce':n})
    x=wp('$t=cns_category_by_key("coin-pahlavi");echo $t->name,"|",$t->slug,"|",$t->count,"|",get_term($t->parent)->name;'); ok('زیردسته با کالاهای واقعی ساخته شد',x.startswith('سکه‌های پهلوی|pahlavi-coins|') and x.endswith('|سکه‌ها') and int(x.split('|')[2])==st['coin-pahlavi'][1],x)
    ok('نشانی کالاها عوض نشد',links==wp('echo md5(json_encode(array_map("get_permalink",get_posts(["post_type"=>"product","numberposts"=>-1,"fields"=>"ids"]))));'))
    r=get(wp('echo get_term_link("pahlavi-coins","product_cat");')); ok('صفحه‌ی زیردسته',r.status_code==200 and title(r.text)=='خرید سکه‌های پهلوی | کلاسیک ناو',title(r.text)); ok('منوی بالا عوض نشد','pahlavi-coins' not in get('/').text)
    s.post(B+'/wp-admin/admin-post.php',data={'action':'cns_tree','key':'coin-pahlavi','_wpnonce':n}); ok('دوباره ساخته نمی‌شود',int(wp('echo wp_count_terms(["taxonomy"=>"product_cat","hide_empty"=>false]);'))==int(before)+1)
    wp('wp_delete_term(cns_category_by_key("coin-pahlavi")->term_id,"product_cat");')

@part
def report():
    s=user('t8admin','administrator'); u=B+'/wp-admin/edit.php?post_type=product&page=cns-seo'
    a,b=sku(OLD),sku('COIN-REZA') or 0
    wp(f'update_post_meta({a},"_cns_seo_title","عنوان یکسان");update_post_meta({b},"_cns_seo_title","عنوان یکسان");wp_set_object_terms({b},[],"product_cat");')
    wp(f'delete_post_meta(get_post_thumbnail_id({a}),"_wp_attachment_image_alt");')
    d=json.loads(wp('$o=[];foreach(cns_seo_audit() as $i=>$r)foreach($r["issues"] as $k=>$v)$o[$k][]=$i;echo json_encode($o);')); print({k:len(v) for k,v in d.items()})
    ok('عنوان تکراری پیدا می‌شود',sorted(d.get('same',[]))==sorted([a,b]),d.get('same')); ok('بدون دسته پیدا می‌شود',b in d.get('cat',[])); ok('صفحه‌ی نمونه پیدا می‌شود',set(d.get('sample',[]))=={1,2},d.get('sample')); ok('عکس بدون متن جایگزین',len(d.get('alt',[]))>0)
    for k in['title','text','alt','same','cat','alone','sample']: r=s.get(u+'&kind='+k); ok(f'صفحه‌ی گزارش {k}',r.status_code==200 and 'widefat' in r.text and not re.search(r'<b>(Warning|Notice|Deprecated|Fatal)',r.text) and 'critical error' not in r.text)
    wp(f'delete_post_meta({a},"_cns_seo_title");delete_post_meta({b},"_cns_seo_title");wp_set_object_terms({b},[16],"product_cat");')
    # لینک خراب
    pid=wp(f'$i=wp_insert_post(["post_type"=>"page","post_status"=>"publish","post_title"=>"آزمون لینک","post_name"=>"t8-links","post_content"=>"<a href=\\"/nope-t8/\\">x</a><a href=\\"{B}/about/\\">y</a>"]);echo $i;')
    n=re.search(r'_ajax_nonce: "(\w+)"',s.get(u+'&tab=links').text).group(1)
    for _ in range(12):
        r=s.post(B+'/wp-admin/admin-ajax.php',data={'action':'cns_links','_ajax_nonce':n,'start':1}).json()['data']
        if not r['left']: break
    bad=json.loads(wp('echo json_encode(cns_links_broken());')); inside={k:v for k,v in bad.items() if k.startswith(B)}; ok('لینک خراب داخلی پیدا شد و سالم نه',list(inside)==[B+'/nope-t8/'],inside); t=s.get(u+'&tab=links').text; ok('نام صفحه‌ی دارای لینک خراب','nope-t8' in t and 'آزمون لینک' in t)
    d=json.loads(wp('$o=[];foreach(cns_seo_audit() as $i=>$r)foreach($r["issues"] as $k=>$v)$o[$k][]=$i;echo json_encode($o);')); ok('برگه‌ی بی‌لینک پیدا می‌شود',int(pid) in d.get('alone',[]),d.get('alone')); wp(f'wp_delete_post({pid},true);delete_option("cns_links");')
    c=user('t8cust','customer'); r=c.get(u,allow_redirects=False); ok('مشتری گزارش را نمی‌بیند',r.status_code in(302,403),r.status_code)

F=dict(billing_first_name='سارا',billing_last_name='آزمایشی',billing_phone='۰۹۱۲ ۳۳۳ ۴۴۵۵',billing_country='IR',billing_state='ESF',billing_city='کاشان',billing_address_1='خیابان نمونه',billing_plaque='۱۲',billing_unit='۳',billing_postcode='۱۲۳۴۵-۶۷۸۹۰',payment_method='cncr')
def goods(price=1500000): return wp(f'$p=new WC_Product_Simple();$p->set_props(["name"=>"کالای آزمون","sku"=>"T8-".wp_generate_password(6,false),"regular_price"=>"{price}","manage_stock"=>true,"stock_quantity"=>1,"status"=>"publish"]);$p->save();echo $p->get_id(),"|",strtolower($p->get_sku());').split('|')
def buy(s,slug):
    s.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':slug}); t=s.get(B+'/checkout/').text; g=lambda k:(re.search(rf'name="{k}"[^>]*value="(\w+)"',t) or ['',''])[1]
    r=s.post(B+'/?wc-ajax=checkout',data={**F,**{k:g(k) for k in('woocommerce-process-checkout-nonce','cns_once')}}).json(); assert r['result']=='success',r
    return int(r['order_id']),r['redirect']
def paid(i): return wp(f'wp_set_current_user(1);$r=cns_confirm_payment(wc_get_order({i}),"واریز در صورت‌حساب دیده شد");echo is_wp_error($r)?$r->get_error_message():"ok";')
def o(i,e): return wp(f'$o=wc_get_order({i});echo {e};')

def block_save(s,h,n,status,ok_box,**box):
    """همان دو درخواستی که ویرایشگر بلوکی می‌فرستد: اول نوشته از REST، بعد کادرهای پایین صفحه."""
    t=s.get(f'{B}/wp-admin/post.php?post={n}&action=edit').text; r=s.post(f'{B}/wp-json/wp/v2/posts/{n}',json={'status':status,'meta':{'_cns_approved':'yes' if ok_box else ''}},headers=h)
    d=[]
    for f in re.findall(r'<form class="metabox-(?:base-form|location-\w+)".*?</form>',t,re.S): x=Form({}); x.feed(f); d+=x.d
    d=[(k,v) for k,v in d if k not in box and k!='_cns_approved']+list(box.items())+([('_cns_approved','yes')] if ok_box else [])
    m=html.unescape(re.search(r'_wpMetaBoxUrl = "?([^";]+)',t).group(1)).replace('\\/','/').replace('\\u0026','&'); q=s.post(m,data=d); return r,q
@part
def journal():
    i=sku(OLD); url=wp(f'echo get_permalink({i});'); before=get(url).text
    ok('بدون مجله: نه پیوندی هست، نه نشانی‌ای در نقشه','در مجله:' not in before and 'magazine' not in get('/wp-sitemap.xml').text)
    s=user('t8admin','administrator'); t=s.get(B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=tree').text
    s.post(B+'/wp-admin/admin-post.php',data=dict(fields_of(t,'cns_journal_page'))); r=get('/magazine/'); ok('مجله‌ی خالی باز می‌شود ولی از گوگل پنهان است',r.status_code==200 and 'noindex' in r.text and 'هنوز نوشته‌ای منتشر نشده' in r.text,r.status_code)
    long=''.join(f'<h2>بخش {k}</h2><p>'+'متن آزمایشی برای سنجش قالب. '*40+'</p><h3>زیربخش</h3><p>متن آزمایشی.</p>' for k in range(1,4))
    st=lambda n:wp(f'echo get_post_status({n});')
    a=wp('echo wp_insert_post(["post_type"=>"post","post_status"=>"publish","post_title"=>"آزمون مستقیم","post_content"=>"x"]);'); ok('انتشار با کد یا درون‌ریزی: در انتظار بازبینی',st(a)=='pending')
    d=wp('$i=wp_insert_post(["post_type"=>"post","post_status"=>"draft","post_title"=>"آزمون wp_publish_post","post_content"=>"x"]);wp_publish_post($i);echo $i;'); ok('انتشار یک‌راست هم بسته است',st(d)=='pending',st(d))
    h={'X-WP-Nonce':s.get(B+'/wp-admin/admin-ajax.php?action=rest-nonce').text}; r=s.post(B+'/wp-json/wp/v2/posts',json={'title':'آزمون REST','status':'publish','content':'x'},headers=h); ok('انتشار از REST بدون تأیید بسته است',r.status_code<300 and st(r.json()['id'])=='pending',r.text[:200])
    r=s.post(B+'/wp-json/wp/v2/posts',json={'title':'آزمون REST تأیید','status':'publish','content':'x','meta':{'_cns_approved':'yes'}},headers=h); ok('ویرایشگر بلوکی با تیک تأیید منتشر می‌کند',st(r.json()['id'])=='publish',r.text[:200]); wp(f'wp_delete_post({r.json()["id"]},true);')
    c=user('t8writer','contributor'); hc={'X-WP-Nonce':c.get(B+'/wp-admin/admin-ajax.php?action=rest-nonce').text}; r=c.post(B+'/wp-json/wp/v2/posts',json={'title':'z','status':'publish','content':'x','meta':{'_cns_approved':'yes'}},headers=hc); ok('مشارکت‌کننده نمی‌تواند تأیید یا منتشر کند',r.status_code>=400,r.status_code)
    top=wp('$t=wp_insert_term("تاریخ سکه","category",["slug"=>"coin-history"]);echo is_wp_error($t)?$t->get_error_data():$t["term_id"];')
    ids=[]
    for k in(1,2):
        n=wp('echo wp_insert_post(["post_type"=>"post","post_status"=>"draft","post_title"=>"نوشته‌ی آزمایشی %d","post_content"=>%s,"post_author"=>%d,"post_category"=>[%s]]);'%(k,json.dumps(long,ensure_ascii=False),s.uid,top)); ids.append(n)
        box={'cns_items[]':str(i),'_cns_sources':'کتاب نمونه، چاپ دوم\nصفحه‌ی نمونه | https://example.org/a'}; block_save(s,h,n,'publish',False,**box)
        if k==1: ok('ویرایشگر بدون تیک منتشر نمی‌کند',st(n)=='pending',st(n))
        block_save(s,h,n,'publish',True,**box)
    ok('با تیک تأیید منتشر شد',st(ids[0])=='publish',st(ids[0]))
    u=wp(f'echo get_permalink({ids[0]});'); t=get(u).text; x=one(t,'Article')
    ok('نوشته: نام نویسنده پنهان وقتی نام ورود است','t8admin' not in t and 'کلاسیک ناو ·' in t); wp(f'wp_update_user(["ID"=>{s.uid},"display_name"=>"نویسنده‌ی آزمایشی"]);'); t=get(u).text; x=one(t,'Article')
    ok('نویسنده و تاریخ','نوشته‌ی نویسنده‌ی آزمایشی' in t and '<time datetime=' in t); ok('فهرست مطالب با لنگر درست',t.count('href="#part-')==6 and all(f'id="part-{k}"' in t for k in range(1,7)))
    ok('منبع‌ها، کالای مرتبط و نوشته‌ی مرتبط',all(z in t for z in['کتاب نمونه، چاپ دوم','https://example.org/a','قطعه‌های این نوشته','نوشته‌های مرتبط','نوشته‌ی آزمایشی 2']))
    ok('Article کامل',x and x['headline']=='نوشته‌ی آزمایشی 1' and x['author']['@type']=='Person' and re.search(r'T.*[+Z]',x['datePublished']) and x['dateModified'] and x.get('citation') ,x); ok('یک H1',len(re.findall('<h1',t))==1)
    wp(f'global $wpdb;$wpdb->update($wpdb->posts,["post_date"=>"2026-12-01 10:00:00","post_date_gmt"=>"2026-12-01 06:30:00"],["ID"=>{ids[0]}]);clean_post_cache({ids[0]});'); ok('تاریخ آخرین ویرایش','آخرین ویرایش' in get(u).text)
    ok('پیوند کالا به نوشته','در مجله: نوشته‌ی آزمایشی 1' in get(url).text); sid=wp(f'echo classicnav_item("pid",{i})["storyUrl"]??"";')
    m=get('/magazine/').text; ok('فهرست مجله در گوگل و CollectionPage','noindex' not in m and one(m,'CollectionPage') and len(one(m,'CollectionPage')['mainEntity']['itemListElement'])==2,ld(m)[-1:]); tp=wp(f'echo get_term_link({top},"category");'); m=get(tp); ok('صفحه‌ی موضوع',m.status_code==200 and 'تاریخ سکه' in title(m.text) and canon(m.text)==tp,(m.status_code,title(m.text)))
    urls=''.join(get(z).text for z in re.findall('<loc>([^<]+)',get('/wp-sitemap.xml').text)); ok('نوشته، موضوع و مجله در نقشه؛ نویسنده نه',u in urls and tp in urls and B+'/magazine/' in urls and '/author/' not in urls); ok('صفحه‌ی نویسنده نام ورود را لو نمی‌دهد',get(f'/?author={s.uid}').status_code!=200 and 't8admin' not in get(f'/?author={s.uid}').headers.get('Location',''))
    wp(f'wp_update_post(["ID"=>{ids[0]},"post_status"=>"draft"]);'); ok('بیرون آمدن از انتشار تأیید را پاک می‌کند',wp(f'wp_publish_post({ids[0]});echo get_post_status({ids[0]});')=='pending')

@part
def google():
    U1=wp(f'echo get_permalink({sku(OLD)});')
    s=user('t8admin','administrator'); url=B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=google'
    def put(**k): t=s.get(url).text; b={a:v for a,v in fields(t,action='options.php') if not a.startswith('cns_seo')}; return s.post(B+'/wp-admin/options.php',data={**b,**{f'cns_seo[google][{a}]':v for a,v in k.items()}})
    ok('پیش‌فرض: هیچ ردی از گوگل در صفحه نیست',not re.search('CNS_GA|google.js|gtag|googletagmanager|site-verification',get(U1).text+get('/').text))
    put(verify='<meta name="google-site-verification" content="abcdefghijklmnopqrstuvwxyz0123456789_-ABCDE" />',ga='g-test123456',gtm='bad<script>',mode='live'); g=json.loads(wp('echo json_encode(cns_google());'))
    ok('شناسه‌ها پاک‌سازی می‌شوند',g=={'verify':'abcdefghijklmnopqrstuvwxyz0123456789_-ABCDE','ga':'G-TEST123456','gtm':'','mode':'live'},g)
    ok('کد مالکیت فقط در صفحه‌ی اصلی','google-site-verification' in get('/').text and 'google-site-verification' not in get(U1).text)
    ok('حالت واقعی برای بازدیدکننده روشن و برای کارمند خاموش','"mode":"live"' in get(U1).text and 'CNS_GA' not in get(U1,s).text)
    wp('update_option(CNS_LIVE,"");'); ok('نسخه‌ی آزمایشی حتی در حالت واقعی چیزی نمی‌فرستد','CNS_GA' not in get(U1).text); wp('update_option(CNS_LIVE,cns_site_print());')
    a,A=goods(); c=requests.Session(); i,u=buy(c,A); page=o(i,'$o->get_checkout_order_received_url()'); ev=lambda t:json.loads(re.search(r'CNS_GA=(\{.*?\});',t).group(1))
    ok('پیش از پرداخت، خرید شمرده نمی‌شود',ev(c.get(page).text)['event'] is None); paid(i); t=c.get(page).text; e=ev(t)
    ok('خرید موفق با مبلغ درست',e['event'] and e['event']['event']=='purchase' and e['event']['ecommerce']['value']==15000000 and e['event']['ecommerce']['value_toman']==1500000 and e['event']['ecommerce']['currency']=='IRR',e); ok('هیچ اطلاع شخصی، کلید یا شماره در داده‌ی گوگل نیست',not re.search('سارا|آزمایشی"|912333|کاشان|خیابان|wc_order_|key=',json.dumps(e,ensure_ascii=False)) and e['page']==B+'/order/',e)
    ok('غریبه با همان نشانی رویداد خرید نمی‌گیرد',(lambda m:not m or json.loads(m.group(1))['event'] is None)(re.search(r'CNS_GA=(\{.*?\});',get(page.split('?')[0]).text))); requests.post(B+'/?wc-ajax=cns_ga_sent',data={'order':i}); ok('غریبه نشانه‌ی ارسال را عوض نمی‌کند',ev(c.get(page).text)['event']); c.post(B+'/?wc-ajax=cns_ga_sent',data={'order':i}); ok('تازه کردن صفحه: خرید دوباره شمرده نمی‌شود',ev(c.get(page).text)['event'] is None)
    m=user('t8shop','shop_manager'); ok('مدیر فروشگاه زبانه‌ی گوگل را نمی‌بیند و ذخیره نمی‌کند','cns_seo[google][ga]' not in m.get(url).text)

@part
def refund():
    a,A=goods(); c=requests.Session(); i,u=buy(c,A); paid(i); wp(f'wp_set_current_user(1);$o=wc_get_order({i});wc_create_refund(["order_id"=>{i},"amount"=>$o->get_total(),"reason"=>"آزمون"]);'); r=int(o(i,'$o->get_refunds()[0]->get_id()')); page=o(i,'$o->get_checkout_order_received_url()'); edit=wp(f'echo wc_get_order({i})->get_edit_order_url();')
    s=user('t8admin','administrator'); m=user('t8shop','shop_manager'); mon=wp(f'echo user_can({m.uid},"cn_confirm_payments")?1:0;')
    t=s.get(edit).text; ok('کادر بازپرداخت و هشدار پیشخوان','هنوز واریز نشده' in t and 'بازپرداخت هنوز واریز نشده است' in t); f=dict(fields_of(t,'cns_refund_save')); ok('خریدار پیش از واریز، ادعای واریز نمی‌بیند','واریز شد' not in c.get(page).text)
    P=B+'/wp-admin/admin-post.php'
    x=s.post(P,data={**f,'state':'paid','how':'card','ref':'6037-9900-0000-0000','date':'۱۴۰۵/۱۰/۰۵'}).text; ok('شماره‌ی کارت ذخیره نمی‌شود','شماره‌ی کارت یا شبا' in x and o(r,'cns_refund_info($o)["state"]')=='todo'); x=s.post(P,data={**f,'state':'paid','note':'IR12 0000 0000 0000 0000 0000 00'}).text; ok('شبا ذخیره نمی‌شود',o(r,'cns_refund_info($o)["state"]')=='todo')
    x=s.post(P,data={**f,'state':'paid'}).text; ok('«وجه برگشت» بدون شماره یا توضیح نمی‌شود',o(r,'cns_refund_info($o)["state"]')=='todo'); x=s.post(P,data={**f,'state':'paid','ref':'1'},files={'doc':('a.png',b'<?php echo 1;')}).text; ok('فایل جعلی رد می‌شود','مدرک ذخیره نشد' in x and o(r,'cns_refund_info($o)["file"]')=='')
    png=subprocess.run(['php','-r','$i=imagecreatetruecolor(900,600);imagefilledrectangle($i,0,0,900,600,0xf0f0f0);ob_start();imagepng($i);echo ob_get_clean();'],capture_output=True).stdout
    x=s.post(P,data={**f,'state':'paid','how':'card','ref':'۱۲۳۴۵۶','date':'۱۴۰۵/۱۰/۰۵','note':''},files={'doc':('a.png',png,'image/png')}).text; k=json.loads(o(r,'json_encode(cns_refund_info($o))')); ok('ثبت واریز با مدرک',k['state']=='paid' and k['ref']=='123456' and k['file'],k)
    d=html.unescape(re.search(r'href="([^"]*cns_refund_doc[^"]*)"',s.get(edit).text).group(1)); q=s.get(d); ok('مدیر مدرک را می‌بیند',q.status_code==200 and q.headers['Content-Type'].startswith('image/') and 'no-store' in q.headers['Cache-Control'],q.headers)
    ok('مهمان و خریدار مدرک را نمی‌بینند',requests.get(d).headers.get('Content-Type','').startswith('text/html') and c.get(d).headers['Content-Type'].startswith('text/html')); z=user('t8cust','customer').get(d); ok('مشتری دیگر مدرک را نمی‌بیند',not z.headers['Content-Type'].startswith('image/')); print('   مدیر فروشگاه دسترسی مالی دارد؟',mon); 
    if mon!='1': ok('کارمند بدون دسترسی مالی، نه فرم دارد و نه مدرک','cns-refund-'+str(r) not in m.get(edit).text and not m.get(d).headers['Content-Type'].startswith('image/'))
    pth=wp(f'echo cncr_path(cns_refund_info(wc_get_order({r}))["file"]);'); ok('فایل بیرون از پوشه‌ی عمومی است',not pth.startswith(wp('echo ABSPATH;')),pth)
    ok('خریدار شماره‌ی پیگیری را می‌بیند','شماره‌ی پیگیری ۱۲۳۴۵۶' in c.get(page).text); ok('هشدار بسته شد','بازپرداخت هنوز واریز نشده است' not in s.get(edit).text); ok('در گزارش امنیتی ثبت شد',int(wp('global $wpdb;echo $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}cnsec_log WHERE event IN (\'refund_updated\',\'refund_viewed\')");'))>=2); subprocess.run(['rm','-f',pth])

@part
def unknown():
    wp('global $wpdb;$wpdb->query("DELETE FROM ".cnzb_table());'); a,A=goods(); c=requests.Session(); i,u=buy(c,A); s=user('t8admin','administrator'); edit=wp(f'echo wc_get_order({i})->get_edit_order_url();')
    wp(f'global $wpdb;$wpdb->insert(cnzb_table(),["order_id"=>{i},"track"=>"990001","rials"=>15000000,"token"=>md5("t8"),"state"=>"unknown","tries"=>3,"created"=>time()-7200,"checked"=>time()]);')
    t=s.get(B+'/wp-admin/index.php').text; ok('هشدار تراکنش نامشخص در پیشخوان با لینک سفارش','تراکنش بانکی نیاز به پیگیری دارد' in t and f'id={i}' in html.unescape(t)); t=s.get(edit).text; f=dict(fields_of(t,'cnzb_close')); ok('راهنما و دکمه‌ی پیگیری در سفارش','پرسیدن دوباره از زیبال' in t and f)
    st=o(i,'$o->get_status()'); s.post(B+'/wp-admin/admin-post.php',data={**f,'why':'در پنل دیده شد: وجهی نرسیده'}); ok('پرونده بسته شد و وضعیت سفارش و پول عوض نشد',wp('global $wpdb;echo $wpdb->get_var("SELECT state FROM ".cnzb_table()." WHERE track=\'990001\'");')=='closed' and o(i,'$o->get_status()')==st); ok('هشدار رفت','تراکنش بانکی نیاز به پیگیری دارد' not in s.get(B+'/wp-admin/index.php').text)
    m=user('t8cust','customer'); t=m.get(B+'/my-account/').text; ok('مشتری هشدار مالی نمی‌بیند','تراکنش بانکی' not in t)

@part
def private():
    a,A=goods(); c=requests.Session(); i,u=buy(c,A); page=o(i,'$o->get_checkout_order_received_url()'); key=o(i,'$o->get_order_key()'); paid(i); K=['خیابان نمونه','سارا','9123334455']
    clean=lambda r:not any(k in r.text for k in K[:3])
    ok('خریدار سفارش و فاکتور خودش را می‌بیند','خیابان نمونه' in c.get(page).text and c.get(B+f'/?cnf={i}').status_code==200)
    for n,x in [('صفحه‌ی سفارش بدون کلید',page.split('?')[0]),('صفحه‌ی سفارش با کلید غلط',page.split('?')[0]+'?key=wc_order_x'),('فاکتور',B+f'/?cnf={i}'),('PDF فاکتور',B+f'/?cnf={i}&pdf=1'),('حساب',B+f'/my-account/view-order/{i}/'),('REST سفارش',B+f'/wp-json/wc/v3/orders/{i}'),('REST نوشته',B+f'/wp-json/wp/v2/shop_order/{i}'),('Store API',B+f'/wp-json/wc/store/v1/order/{i}'),('شماره‌ی نوشته',B+f'/?p={i}&post_type=shop_order'),('خوراک سفارش',B+'/?post_type=shop_order&feed=rss2'),('جست‌وجو',B+'/?s='+U.quote('سارا'))]:
        r=requests.get(x); ok(f'مهمان نمی‌بیند: {n}',clean(r) or n=='جست‌وجو' and 'خیابان' not in r.text,(r.status_code,r.url)); q=user('t8cust','customer').get(x); ok(f'مشتری دیگر نمی‌بیند: {n}',clean(q) or n=='جست‌وجو' and 'خیابان' not in q.text,(q.status_code,q.url))
    for x in(page,B+f'/?cnf={i}'): r=c.get(x); ok('صفحه‌ی خصوصی noindex و بدون حافظه‌ی عمومی','noindex' in r.text+r.headers.get('X-Robots-Tag','') and re.search('no-store|private|no-cache',r.headers.get('Cache-Control','')),r.headers.get('Cache-Control'))

@part
def invoice():
    """فاکتور چندکالایی با عکس بزرگ: PDF ساخته شود و سبک بماند."""
    im='/tmp/t8big.jpg'; from PIL import Image; Image.effect_noise((2600,2600),80).convert('RGB').save(im,quality=92)
    r=json.loads(wp(f'''require_once ABSPATH."wp-admin/includes/image.php";require_once ABSPATH."wp-admin/includes/file.php";require_once ABSPATH."wp-admin/includes/media.php";copy("{im}","{im}.up");$a=media_handle_sideload(["name"=>"big.jpg","tmp_name"=>"{im}.up"]);$u=wp_get_attachment_metadata($a);unset($u["sizes"]["thumbnail"]);$o=wc_create_order();for($k=0;$k<25;$k++){{$p=new WC_Product_Simple();$p->set_props(["name"=>"کالای فاکتور $k","regular_price"=>"1000000","image_id"=>$a]);$p->save();$o->add_product($p);}}$o->calculate_totals();$o->save();$t=microtime(true);$f=cnf_pdf($o);$s=round(microtime(true)-$t,1);$u["sizes"]=[];wp_update_attachment_metadata($a,$u);$g=cnf_pdf($o);echo json_encode([is_wp_error($f)?$f->get_error_message():strlen($f),is_wp_error($g)?$g->get_error_message():strlen($g),$s]);wp_delete_attachment($a,true);'''))
    ok(f'PDF با ۲۵ کالا و عکس بزرگ ({r})',isinstance(r[0],int) and isinstance(r[1],int) and r[0]<3e6,r)

@part
def site():
    U1=wp(f'echo get_permalink({sku(OLD)});'); wp('update_option(CNS_LIVE,"");'); s=user('t8admin','administrator')
    for p in['/',U1,'/stories/','/robots.txt','/wp-sitemap.xml','/feed/','/wp-json/']: r=get(p); ok(f'نسخه‌ی آزمایشی پنهان: {p[-30:]}','noindex' in r.headers.get('X-Robots-Tag','') or r.status_code==404,(r.status_code,r.headers.get('X-Robots-Tag')))
    ok('robots.txt نسخه‌ی آزمایشی نقشه ندارد','Sitemap' not in get('/robots.txt').text); t=s.get(B+'/wp-admin/edit.php?post_type=product&page=cns-seo&tab=site').text; f=dict(fields_of(t,'cns_live')); c=user('t8shop','shop_manager'); c.post(B+'/wp-admin/admin-post.php',data=f); ok('مدیر فروشگاه نمی‌تواند سایت را اصلی کند',wp('echo cns_is_live()?1:0;')=='0')
    s.post(B+'/wp-admin/admin-post.php',data=f); ok('مدیر کل با یک دکمه سایت اصلی را معرفی می‌کند',wp('echo cns_is_live()?1:0;')=='1' and 'noindex' not in get('/').text+get('/').headers.get('X-Robots-Tag',''))
    ok('رونوشت روی نشانی دیگر خودکار پنهان است',wp('add_filter("option_home",fn()=>"https://test.example.ir");echo cns_is_live()?1:0,get_option("blog_public");')=='00'); ok('www فرقی ندارد',wp('$a=cns_site_print();add_filter("option_home",fn()=>"http://www.127.0.0.1:'+P+'");echo $a===cns_site_print()?1:0;')=='1')

@part
def images():
    import io; from PIL import Image,ImageCms,ImageChops,ImageStat
    d='/tmp/t8img'; os.makedirs(d,exist_ok=True)
    im=Image.effect_noise((3200,2400),30).convert('RGB'); 
    from PIL import ImageDraw; z=ImageDraw.Draw(im); z.rectangle((200,200,3000,2200),fill=(196,158,82)); [z.text((400+k*230,1100),f'A{k}7',fill=(40,30,20),font_size=90) for k in range(10)]
    srgb=ImageCms.ImageCmsProfile(ImageCms.createProfile('sRGB')).tobytes(); im.save(d+'/coin.jpg',quality=96,icc_profile=srgb); im.save(d+'/plain.jpg',quality=96)
    p3=bytearray(srgb); w=bytes(p3); n=w.find('sRGB'.encode('utf-16-be')); w=w.replace('sRGB'.encode('utf-16-be'),'P3 W'.encode('utf-16-be')).replace(b'sRGB',b'P3 W').replace('IEC61966'.encode('utf-16-be'),'Display '.encode('utf-16-be')); im.save(d+'/p3.jpg',quality=96,icc_profile=w); im.save(d+'/p3.png',icc_profile=w); im.save(d+'/p3.webp',icc_profile=w)
    prof=json.loads(wp('$o=[];foreach(["coin.jpg","plain.jpg","p3.jpg","p3.png","p3.webp"] as $f)$o[$f]=cns_photo_profile("/tmp/t8img/$f");echo json_encode($o);')); ok('نمایه‌ی رنگی گوشی شناخته می‌شود و sRGB نه',not prof['coin.jpg'] and not prof['plain.jpg'] and all(prof[k] for k in('p3.jpg','p3.png','p3.webp')),prof)
    pid=sku(OLD); x=json.loads(wp(f'''require_once ABSPATH."wp-admin/includes/image.php";require_once ABSPATH."wp-admin/includes/file.php";require_once ABSPATH."wp-admin/includes/media.php";$o=[];foreach(["coin.jpg","p3.jpg"] as $f){{copy("/tmp/t8img/$f","/tmp/t8img/up-$f");$i=media_handle_sideload(["name"=>$f,"tmp_name"=>"/tmp/t8img/up-$f"],{pid});$m=wp_get_attachment_metadata($i);$o[$f]=[$i,wp_get_original_image_path($i),dirname(get_attached_file($i)),$m["sizes"],get_attached_file($i),get_post_meta($i,"_cns_wide_color",true)];}}echo json_encode($o);'''))
    i,orig,dir_,sizes,full,_=x['coin.jpg']; ok('فایل اصلی بایت‌به‌بایت همان است',open(orig,'rb').read()==open(d+'/coin.jpg','rb').read()); ok('نسخه‌های کارت و صفحه WebP',{'classicnav-small','large','medium_large'}<=set(sizes) and all(v['mime-type']=='image/webp' for v in sizes.values()),sizes)
    big=Image.open(full).convert('RGB'); ref=im.resize(big.size,Image.LANCZOS); g=ImageStat.Stat(ImageChops.difference(big.crop((300,200,big.size[0]-300,big.size[1]-200)),ref.crop((300,200,big.size[0]-300,big.size[1]-200)))).mean; ok(f'نمای بزرگ {big.size[0]}×{big.size[1]} با رنگ و نوشته‌ی همان عکس (میانگین اختلاف {max(g):.2f} از ۲۵۵)',big.size[0]==2560 and max(g)<2.5,g)
    l=Image.open(dir_+'/'+sizes['large']['file']).convert('RGB'); c=l.getpixel((l.size[0]//2,l.size[1]//5)); ok(f'رنگ در نسخه‌ی صفحه همان است {c}',max(abs(a-b) for a,b in zip(c,(196,158,82)))<=4,c)
    ok('عکس با نمایه‌ی گوشی علامت می‌خورد و عکس معمولی نه',x['p3.jpg'][5] and not x['coin.jpg'][5]); wp(f'set_post_thumbnail({pid},{x["p3.jpg"][0]});'); ok('در گزارش سئو می‌آید',wp(f'echo isset(cns_seo_audit()[{pid}]["issues"]["color"])?1:0;')=='1')
    t=get(wp(f'echo get_permalink({pid});')).text; ok('عکس کالا srcset و sizes دارد و باقی عکس‌ها تدریجی بار می‌شوند','srcset=' in t and 'sizes=' in t and all('loading="lazy"' in g for g in re.findall(r'<article class="product-card.*?</article>',t,re.S))); ok('نمای بزرگ فایل بزرگ را باز می‌کند','2560' in t or '-scaled' in t)
    wp(f'foreach([{x["coin.jpg"][0]},{x["p3.jpg"][0]}] as $i)wp_delete_attachment($i,true);')

def fields_of(t,action):
    """خانه‌های فرمی که action پنهانش این است."""
    for f in re.findall(r'<form\b.*?</form>',t,re.S):
        if re.search(r'name="action" value="'+action+'"',f): x=Form({}); x.feed(f); return x.d
    return []

if __name__=='__main__':
    DB=os.environ.get('DB','cn_s8b'); SAVE='/tmp/test8-save.sql'; subprocess.run(f'mysqldump -uroot {DB} > {SAVE}',shell=True,check=True)
    try:
        for n in sys.argv[1:] or parts:
            print('==',n)
            try: parts[n]()
            except Exception as e: import traceback; ok(n+' تا پایان رفت',False,traceback.format_exc()[-900:])
    finally: subprocess.run(f'mysql -uroot {DB} < {SAVE}',shell=True,check=True)
    f=[n for n,c in res if not c]; print(len(res)-len(f),'/',len(res),f)
