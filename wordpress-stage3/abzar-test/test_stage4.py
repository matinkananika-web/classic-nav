# تست‌های مرحله‌ی چهارم (صفحه‌ی اصلی تازه، موزه، مدیریت از پیشخوان، دوره‌ها): python3 test_stage4.py
import requests,re,json,subprocess,sys,os,html,time
from urllib.parse import unquote,quote
B='http://127.0.0.1:8102';ST='/home/user/stage2';HERE=os.path.dirname(os.path.abspath(__file__))
def wp(php,*a):
    r=subprocess.run([ST+'/wp','new','eval','wp_set_current_user(1);'+php,*a],capture_output=True,text=True)
    if r.returncode: print('WPERR',r.stderr[-400:],r.stdout[-300:])
    return r.stdout.strip()
def reset(): subprocess.run(f'mysql -uroot cn_new < {ST}/s3.sql',shell=True,check=True)
res=[]
def ok(n,c,extra=''): res.append(bool(c)); print('✓' if c else '✗ FAIL',n,'' if c else str(extra)[:500],flush=True)
S=requests.Session()
def get(u,**k): return S.get(u if u.startswith('http') else B+u,**k)
def body(t): # بدون نانس‌ها و زمان ساخت صفحه، برای مقایسه
    return re.sub(r'"(nonce|ajax_nonce)":"\w+"|<!--.*?-->|ver=[\w.]+','',t,flags=re.S)
def part(t,cls): m=re.search(r'<section class="[^"]*\b'+cls+r'\b.*?</section>',t,re.S); return m[0] if m else ''
def order(t):
    names=('coin-hero','tray','cn-shelves','cn-loupe','data-tabs','cn-museum','cn-recent','eras','cn-stories','cn-word','cn-trust')
    main=t[t.index('<main'):t.index('</main>')]; return [n for _,n in sorted((main.find(n),n) for n in names if n in main)]
def setup():
    global P
    wp('update_option("blog_public",1);update_option("woocommerce_coming_soon","no");foreach(["COIN-REZA","COIN-TAJ-MAHAL","NOTE-TEN-THOUSAND"] as $s){$p=wc_get_product(wc_get_product_id_by_sku($s));if($p){$p->update_meta_data("_cn_stock_confirmed","yes");$p->save();}}cns_home_make_pages();foreach(["museum","buying"] as $s){wp_update_post(["ID"=>get_page_by_path($s)->ID,"post_status"=>"publish"]);}flush_rewrite_rules();')
    P={x['sku']:x for x in json.loads(wp('$o=[];foreach(wc_get_products(["limit"=>-1]) as $p){$o[]=["sku"=>$p->get_sku(),"id"=>$p->get_id(),"st"=>cns_status($p),"price"=>$p->get_regular_price(),"buy"=>cns_can_buy($p),"url"=>get_permalink($p->get_id())];}echo json_encode($o);'))}
def publish(name='b',php=''): wp('$h=cns_home_preset("'+name+'");'+php+'update_option(CNS_HOME,["use"=>"own"]+cns_home_clean($h));')

def off():
    t=get('/').text; ok('تا انتشار مدیر، صفحه‌ی اصلی همان قبلی است',all(x in t for x in ('data-film','class="tray"','coin-scene/film.js')) and 'coin-hero' not in t and 'cn-dock' not in t and 'cn-new' not in t)
    ok('پیوند موزه تا انتشار در منو نیست','/museum/' not in t)
    ok('عدد ۱۷ میلیونی ثابت در قالب نیست',not subprocess.run(['grep','-rnE','17000000|17,000,000|۱۷٬۰۰۰٬۰۰۰|۱۷ میلیون','--include=*.php','--include=*.js',HERE+'/../classicnav'],capture_output=True,text=True).stdout)
    r=subprocess.run([ST+'/wp','new','--exec=define("WP_ENVIRONMENT_TYPE","production");','eval','$_GET["cn_home"]="b";var_dump(cns_home());'],capture_output=True,text=True).stdout; ok('پیش‌نمایش در سایت واقعی برای بازدیدکننده باز نمی‌شود','NULL' in r,r[:200])
    r=subprocess.run([ST+'/wp','new','--exec=define("WP_ENVIRONMENT_TYPE","production");','eval','wp_set_current_user(1);$_GET["cn_home"]="b";echo is_array(cns_home())?"yes":"no";'],capture_output=True,text=True).stdout; ok('و برای مدیر باز می‌شود',r.strip().endswith('yes'),r[:200])

def film():
    price=lambda: re.sub(r'\s+',' ',re.sub('<[^>]+>','',(re.findall(r'<p[^>]*>(?:(?!</p>).)*(?:امروز|نمونه)(?:(?!</p>).)*</p>',get('/').text,re.S) or [''])[0]))
    i=P['COIN-REZA']['id']; now=lambda php: wp(f'$p=wc_get_product({i});{php}$p->save();')
    now('$p->set_regular_price(21500000);$p->set_price(21500000);'); t=price(); ok('فصل سوم: قیمت روز خود کالا','۲۱٬۵۰۰٬۰۰۰' in t,t)
    now('$p->set_regular_price("");$p->set_price("");'); t=price(); ok('فصل سوم: بدون قیمت، فقط «از ما بپرسید»','بپرسید' in t and 'تومان' not in t,t)
    now('$p->set_regular_price(21500000);$p->set_price(21500000);$p->update_meta_data("_cn_status","sold");$p->set_stock_quantity(0);$p->set_stock_status("outofstock");'); t=price(); ok('فصل سوم: فروخته‌شده، بدون قیمت','فروخته شده' in t and 'تومان' not in t,t)
    wp(f'wp_trash_post({i});'); r=get('/'); t=price(); ok('فصل سوم: کالا نباشد، صفحه سالم و بی‌عدد',r.status_code==200 and 'تومان' not in t and t,t)

def home():
    want=['coin-hero','X','cn-shelves','cn-loupe','data-tabs','cn-museum','cn-recent']
    for name in 'ab':
        publish(name); t=get('/').text; o=order(t); new='tray' if name=='a' else None
        ok(f'طرح {name}: ترتیب خواسته‌شده',[x for x in o if x!='tray'][:6]==[x for x in want if x!='X'],o)
        ok(f'طرح {name}: «تازه‌ها» درست بعد از سکه است',re.search(r'</section>\s*<section class="(tray|cn-band)[^"]*"[^>]*id="new"',t))
        ok(f'طرح {name}: هیچ فایل موزه‌ای در صفحه‌ی اصلی نیست',not re.search(r'coin-scene/(film|scene)\.js|coin-scene/(relief|normal|height)',t) and 'data-film' not in t)
        ok(f'طرح {name}: نوار پایین فقط در B',('class="cn-dock"' in t or 'cn-dock' in t)==(name=='b'))
        cards=re.findall(r'<article class="product-card.*?</article>',part(t,'tray') if name=='a' else re.search(r'<section class="cn-band wrap" id="new".*?</section>',t,re.S)[0],re.S)
        ok(f'طرح {name}: زبانه‌ی «تازه‌ها» در ویترین منتخب فقط در A',('id="tab-fresh"' in t)==(name=='a') and 'id="tab-picks"' in t and 'id="tab-last"' in t)
        ok(f'طرح {name}: تعداد کالای تازه (A تا ۸، B چهار)، با ذخیره و وضعیت',(1<=len(cards)<=8 if name=='a' else len(cards)==4) and all('data-save' in c or 'save' in c for c in cards) and all(re.search('موجود|استعلام',c) for c in cards),(len(cards),cards[:1]))
        ok(f'طرح {name}: عنوان‌ها و شناسه‌ها یکتا',len(re.findall('<h1',t))==1 and not [x for x in set(re.findall(r' id="([^"]+)"',t)) if len(re.findall(f' id="{re.escape(x)}"',t))>1],[x for x in set(re.findall(r' id="([^"]+)"',t)) if len(re.findall(f' id="{re.escape(x)}"',t))>1])
        ok(f'طرح {name}: موزه در منوی اصلی',re.search(r'<nav.*?/museum/.*?</nav>',t,re.S))
        ok(f'طرح {name}: برگه‌ی منتشرنشده در «پیش از خرید» نیست','/buying/' in t and '/shipping/' not in t and '/returns/' not in t)
    publish('b'); wp('global $wpdb;$wpdb->query("UPDATE $wpdb->postmeta SET meta_value=\'no\' WHERE meta_key=\'_cn_stock_confirmed\'");wp_cache_flush();'); one=re.search(r'<section class="cn-band wrap" data-tabs.*?</section>',get('/').text,re.S)[0]
    ok('ویترین منتخب با یک فهرست: بدون زبانه‌ی تنها','role="tab"' not in one and 'picks-title' in one and one.count('<article')>=1,one[:300]); reset(); setup(); publish('b'); t=get('/').text
    cats=part(t,'cn-shelves'); ok('دسته‌ی بی‌کالا در صفحه نیست',cats and not re.search('عتیقه|صنایع|هنری',cats),cats[:300])
    for u in ('/shop/','/about/','/?p=%d'%P['COIN-REZA']['id']): ok('نوار پایین در '+u,'cn-dock' in get(u).text)
    ok('نوار پایین در سبد و پرداخت نیست','cn-dock' not in get('/cart/').text and 'cn-dock' not in get('/checkout/').text)
    m=get('/museum/').text; ok('موزه: هر پنج فصل و فایل‌های خودش, بدون گرفتن اسکرول',m.count('data-chapter')>=5 or len(re.findall(r'class="[^"]*chapter',m))>=5,m.count('chapter')); ok('موزه: حالت آزاد و فایل فیلم','data-free' in m and 'coin-scene/film.js' in m)
    for u in ('/','/museum/'): h=get(u).text; ok('عنوان، توضیح و نشانی اصلی: '+u,'<title>' in h and len(re.findall('rel="canonical"',h))==1 and 'noindex' not in (re.search(r"name='robots' content='([^']*)",h) or ['',''])[1])
    ok('موزه در نقشه‌ی سایت','/museum/' in get('/wp-sitemap-posts-page-1.xml').text)
    ok('تازه‌ها: ویترین با ترتیب تازه‌ترین',get('/shop/?sort=new').status_code==200 and 'value="new"' in get('/shop/?sort=new').text and 'value="new"' not in get('/shop/').text)
    wp('update_option(CNS_HOME,["use"=>"now"]+get_option(CNS_HOME));'); t=get('/').text; ok('برگشت: صفحه‌ی قبلی کامل برمی‌گردد','data-film' in t and 'coin-hero' not in t and 'cn-dock' not in t); ok('برگشت: چیدمان ذخیره‌شده پاک نشده',wp('echo count(get_option(CNS_HOME)["sections"]);')=='13')

def states():
    cost=lambda t:t[t.find('loupe-price'):t.find('loupe-links')]
    set_=lambda sku,php: wp(f'$p=wc_get_product({P[sku]["id"]});{php}$p->save();')
    pick=lambda key,skus: f'foreach($h["sections"] as &$x){{if($x["type"]=="{key[0]}")$x["{key[1]}"]=['+','.join(str(P[s]["id"]) for s in skus)+'];}unset($x);'
    loupe=P['GOLD-AHMAD-DATE']['id']; publish('b'); t=part(get('/').text,'cn-loupe'); ok('زیر ذره‌بین: قطعه و سه جزئیات',t.count('data-spot=')==3 and 'loupe-price' in t,t[:200])
    set_('GOLD-AHMAD-DATE','$p->set_regular_price("");$p->set_price("");'); t=part(get('/').text,'cn-loupe'); ok('زیر ذره‌بین: بدون قیمت، استعلام','استعلام' in cost(t) and 'تومان' not in cost(t),cost(t))
    set_('GOLD-AHMAD-DATE','$p->update_meta_data("_cn_status","sold");$p->set_stock_quantity(0);$p->set_stock_status("outofstock");'); t=part(get('/').text,'cn-loupe'); ok('زیر ذره‌بین: فروخته‌شده','فروخته شد' in cost(t) and 'تومان' not in cost(t),cost(t))
    for a,b,on in (('2020-01-01T00:00','2020-02-01T00:00',0),('2020-01-01T00:00','',1),('2099-01-01T00:00','',0),('','2099-01-01T00:00',1)):
        publish('b',f'foreach($h["sections"] as &$x){{if($x["type"]=="loupe"){{$x["from"]="{a}";$x["to"]="{b}";}}}}unset($x);'); ok(f'زیر ذره‌بین: بازه‌ی {a or "…"} تا {b or "…"} {"پیدا" if on else "پنهان"}',('cn-loupe' in get('/').text)==bool(on))
    ids=[int(x) for x in wp('echo implode(",",cns_last_items(50));').split(',') if x]
    bad=[i for i in ids if wp(f'$p=wc_get_product({i});echo $p->get_stock_quantity(),$p->get_meta("_cn_stock_confirmed"),cns_can_buy($p)?"y":"n";')!='1yesy']; ok('تنها یک عدد: فقط کالای خریدنی با تعداد تأییدشده‌ی ۱',ids and not bad,(ids,bad))
    tab=lambda: re.findall(r'<button[^>]*role="tab"[^>]*>([^<]*)<',get('/').text); x=tab(); ok('هیچ کالایی خودکار «تک‌نسخه» خوانده نمی‌شود، ولی فهرست دوم سر جایش است','تک‌نسخه‌ها' not in x and 'تنها یک عدد موجود' in x and wp('echo count(cns_unique_items(9));')=='0',x)
    wp(f'foreach([{ids[-1]},{ids[-2]}] as $i){{$p=wc_get_product($i);$p->update_meta_data("_cn_unique","yes");$p->set_stock_quantity(4);$p->save();}}'); x=tab(); panel=re.search(r'id="panel-single".*?(?=<div class="product-grid" role|</section>)',get('/').text,re.S); ok('بعد از انتخاب مدیر، فهرست «تک‌نسخه‌ها» می‌آید؛ با هر تعداد موجودی','تک‌نسخه‌ها' in x and 'تنها یک عدد موجود' not in x and panel and 1<=panel[0].count('<article')<=2 and wp('$x=cns_unique_items(9);sort($x);echo json_encode($x);')==json.dumps(sorted(ids[-2:]),separators=(',',':')),x)
    publish('b',pick(('hero','product'),[])); t=get('/').text; ok('سکه بدون کالا هم صفحه را خراب نمی‌کند','coin-hero' in t and 'coin-item' not in part(t,'coin-hero'))
    wp(f'wp_trash_post({P["COIN-MOZAFFAR-5000"]["id"]});'); publish('a'); t=get('/').text; ok('کالای حذف‌شده‌ی سکه جایش خالی نمی‌ماند','data-coin-photo' in t and get('/').status_code==200)
    publish('b'); wp('wp_update_post(["ID"=>get_page_by_path("museum")->ID,"post_status"=>"draft"]);'); t=get('/').text; ok('موزه منتشر نباشد، نه ورودی هست نه پیوند','cn-museum' not in t and '/museum/' not in t)
    wp('foreach(get_posts(["post_type"=>"product","numberposts"=>-1,"fields"=>"ids"]) as $i)wp_trash_post($i);'); r=get('/'); ok('فروشگاه خالی: صفحه باز می‌شود و بخش خالی ندارد',r.status_code==200 and 'cn-shelves' not in r.text and 'data-tabs' not in r.text and 'id="new"' not in r.text and 'cn-loupe' not in r.text,r.status_code)

def eras():
    publish('b'); m=get('/museum/').text; e=part(m,'cn-eras'); ok('سفر در زمان: هر دوره حداکثر چهار کالا و راه همه‌ی کالاها',e.count('<details')>=3 and all(1<=d.count('<article')<=4 for d in e.split('<details')[1:]) and e.count('era=')>=3,e.count('<details'))
    s=part(m,'cn-stories'); ok('سه قصه، هر کدام با کالای خودش',s.count('story=')>=3 and s.count('/product/')>=3,(s.count('story='),s.count('/product/')))
    i=wp('$i=wp_insert_post(["post_type"=>"page","post_status"=>"publish","post_title"=>"سکه و اسکناس قاجار","post_name"=>"qajar","post_content"=>"<!-- wp:paragraph --><p>متن آزمایشی.</p><!-- /wp:paragraph -->"]);update_post_meta($i,"_cns_era","قاجار");echo $i;'); u=wp(f'echo cns_era_page_url("قاجار");')
    ok('دوره‌ی صفحه‌دار به صفحه‌ی خودش می‌رود',u and u in get('/museum/').text,u); t=get(u or '/').text if u else ''; ok('صفحه‌ی دوره: متن و کالاهای همان دوره، قابل نمایه','متن آزمایشی' in t and t.count('<article')>=1 and 'noindex' not in (re.search(r"name='robots' content='([^']*)",t) or ['',''])[1],t.count('<article'))

def similar():
    wp('$o=(array)get_option("cns_options",[]);$o["similar"]="yes";update_option("cns_options",$o);')
    sold=[p for p in P.values() if p['st']=='sold' and p['sku']]; can={p['id'] for p in P.values() if p['buy']}
    for p in sold[:4]:
        ids=json.loads(wp(f'echo json_encode(array_map(fn($x)=>is_object($x)?$x->get_id():(int)$x,cns_similar(wc_get_product({p["id"]}))));')); flags=[i in can for i in ids]
        ok('فروخته‌شده: مشابه‌های خریدنی اول، حداکثر ۴: '+p['sku'],len(ids)<=4 and flags==sorted(flags,reverse=True) and not set(ids)&{x['id'] for x in P.values() if x['st']=='sold'},(ids,flags))
    t=get(sold[0]['url']).text; ok('عنوان بخش برای فروخته‌شده','نمونه‌های مشابه در ویترین' in t and '<h2 id="similar-title">کالاهای مشابه' in get(P['COIN-REZA']['url']).text)

def admin():
    c=wp('$u=get_users(["role"=>"administrator","number"=>1])[0];update_user_meta($u->ID,"_two_factor_totp_key","JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ");update_user_meta($u->ID,"_two_factor_enabled_providers",["Two_Factor_Totp"]);update_user_meta($u->ID,"_two_factor_provider","Two_Factor_Totp");$e=time()+3600;$t=WP_Session_Tokens::get_instance($u->ID)->create($e);echo json_encode([[AUTH_COOKIE,wp_generate_auth_cookie($u->ID,$e,"auth",$t)],[LOGGED_IN_COOKIE,wp_generate_auth_cookie($u->ID,$e,"logged_in",$t)]]);')
    A=requests.Session(); [A.cookies.set(k,v,domain='127.0.0.1',path='/') for k,v in json.loads(c[c.index('['):])]
    U=B+'/wp-admin/themes.php?page=cns-home'; PO=B+'/wp-admin/admin-post.php'; page=lambda: A.get(U).text; n=re.search(r'name="action" value="cns_home">.*?name="_wpnonce" value="(\w+)"',page(),re.S); ok('صفحه‌ی مدیریت برای مدیر باز است',n); n=n[1]
    saved=lambda: wp('echo md5(serialize([get_option(CNS_HOME),get_option(CNS_HOME_DRAFT)]));'); s0=saved()
    r=requests.post(PO,data={'action':'cns_home','do':'publish','_wpnonce':n,'home[0][type]':'hero'}); ok('بدون ورود، ذخیره نمی‌شود',saved()==s0,r.status_code)
    r=A.post(PO,data={'action':'cns_home','do':'publish','_wpnonce':'bad','home[0][type]':'hero'}); ok('بدون نشان امنیتی، ذخیره نمی‌شود',r.status_code==403 and saved()==s0,r.status_code)
    wp('$i=wp_insert_user(["user_login"=>"clerk4","user_pass"=>wp_generate_password(),"user_email"=>"clerk4@example.test","role"=>"shop_manager"]);'); ok('کارمند فروشگاه اجازه‌ی این صفحه را ندارد',wp('echo user_can(get_user_by("login","clerk4"),"manage_options")?"y":"n";')=='n')
    ok('جست‌وجوی کالا بدون ورود بسته است',requests.get(B+'/wp-admin/admin-ajax.php',params={'action':'cns_home_find','q':'سکه'}).status_code in (400,403))
    x='<script>alert(1)</script>'; d=[('action','cns_home'),('do','draft'),('_wpnonce',n),('home[0][type]','hero'),('home[5][type]','museum'),('home[5][on]','1'),('home[5][title]','موزه'+x),('home[2][type]','new'),('home[2][on]','1'),('home[2][count]','۴'),('home[2][title]','تازه‌رسیده‌ها'),('home[9][type]','nist'),('home[3][type]','loupe'),('home[3][on]','1'),('home[3][product][]',str(P['COIN-REZA']['id'])),('home[3][spots][0][0]','999'),('home[3][spots][0][1]','x'),('home[3][spots][0][2]','تاریخ'+x)]
    r=A.post(PO,data=d); ok('پیش‌نویس ذخیره شد و پیام دارد','پیش‌نویس ذخیره شد' in r.text and 'data-film' in get('/').text); t=A.get(B+'/?cn_home=draft').text; o=order(t); ok('پیش‌نمایش پیش‌نویس: ترتیب، تعداد و متن مدیر',o[:4]==['coin-hero','cn-museum','cn-loupe'] or (o[0]=='coin-hero' and t.find('cn-museum')<t.find('id="new"') and 'تازه‌رسیده‌ها' in t),o)
    ok('کد خطرناک پاک شد',x not in t and '<script>alert' not in t); ok('جای نامعتبر جزئیات اصلاح شد','data-spot="100,50"' in t,re.findall('data-spot="[^"]*"',t)); g=re.search(r'id="new".*?</section>',t,re.S)[0]; ok('تعداد فارسی پذیرفته شد',g.count('<article')==4,g.count('<article'))
    d[1]=('do','publish'); A.post(PO,data=d); ok('انتشار: همان چیدمان برای همه',order(get('/').text)==o and 'تازه‌رسیده‌ها' in get('/').text); A.post(PO,data={'action':'cns_home','do':'draft','_wpnonce':n}); ok('فرم ناقص چیدمان را پاک نمی‌کند',order(get('/').text)==o)
    A.post(PO,data={'action':'cns_home','do':'off','_wpnonce':n}); ok('برگشت به صفحه‌ی قبلی','data-film' in get('/').text); A.post(PO,data={'action':'cns_home','do':'preset_a','_wpnonce':n}); ok('طرح آماده فقط پیش‌نویس را پر می‌کند','data-film' in get('/').text and 'tray' in order(A.get(B+'/?cn_home=draft').text))
    wp('foreach(["museum","buying"] as $s){wp_delete_post(get_page_by_path($s)->ID,true);}'); A.post(PO,data={'action':'cns_home','do':'pages','_wpnonce':n}); ok('برگه‌ها پیش‌نویس ساخته می‌شوند، نه منتشر',wp('$o=[];foreach(["museum","buying","shipping","returns"] as $s){$p=get_posts(["post_type"=>"page","name"=>$s,"post_status"=>"any"]);$o[]=count($p).$p[0]->post_status;}echo implode(",",$o);')=='1draft,1draft,1draft,1draft')

g={k:v for k,v in globals().items()}
reset()
for n in sys.argv[1:] or 'off film home states eras similar admin'.split(): print('==',n); setup(); g[n](); reset()
print(sum(res),'/',len(res))
