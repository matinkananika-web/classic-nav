# تست‌های سمت سرور صفحه‌ی کالا. اجرا: python3 test_stage5.py [پوشه‌ی سایت آزمایشی] [نشانی] [پایگاه داده]
# پایگاه داده پیش از شروع نگه داشته می‌شود و در پایان همان برمی‌گردد. هیچ پیامک، ایمیل یا پرداخت واقعی در کار نیست.
import requests,re,json,subprocess,sys,os,html,time,concurrent.futures as cf
ST=sys.argv[1] if len(sys.argv)>1 else '/home/user/stage5'; B=sys.argv[2] if len(sys.argv)>2 else 'http://127.0.0.1:8135'; DB=sys.argv[3] if len(sys.argv)>3 else 'cn_s5'
SAVE='/tmp/test5-save.sql'
def wp(php):
    r=subprocess.run([ST+'/wp','eval','wp_set_current_user(1);'+php],capture_output=True,text=True)
    if r.returncode: print('WPERR',r.stderr[-400:],r.stdout[-300:])
    return r.stdout.strip()
def sql(q): return subprocess.run(['mysql','-uroot',DB,'-N','-e',q],capture_output=True,text=True).stdout.strip()
res=[]
def ok(n,c,x=''): res.append((n,bool(c))); print('✓' if c else '✗ FAIL',n,'' if c else str(x)[:400],flush=True)
def get(i,s=requests): return s.get(f'{B}/?p={i}').text
def main(t): return t[t.index('<main'):t.index('</main>')]
def text(t): return html.unescape(re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',t)))
def ld(t): return [json.loads(j) for j in re.findall(r'<script type="application/ld\+json"[^>]*>(.*?)</script>',t,re.S)]
def pid(sku): return int(wp(f'echo wc_get_product_id_by_sku("{sku}");'))
def save(i,php): wp(f'$p=wc_get_product({i});{php}$p->save();')
def staff(): # مدیر سایت آزمایشی، بدون رمز و کد دومرحله‌ای
    a=requests.Session(); c=json.loads(wp('$e=time()+3600;$t=WP_Session_Tokens::get_instance(1)->create($e);echo json_encode([AUTH_COOKIE=>wp_generate_auth_cookie(1,$e,"auth",$t),LOGGED_IN_COOKIE=>wp_generate_auth_cookie(1,$e,"logged_in",$t)]);'))
    for k,v in c.items(): a.cookies.set(k,v)
    return a
COIN,NOTE,ASK,SOLD,NONE=(pid(s) for s in ('GOLD-AHMAD-DATE','NOTE-TEN-THOUSAND','NOTE-000004','MEDAL-25TH','GOLD-AHMAD-1337'))

def primary():
    t=main(get(COIN)); i=lambda x:t.find(x)
    order=['data-gallery','<h1','data-order-code','item-state','data-detail-price','data-buy=','data-save=','data-share=','item-brief','data-spec-list','cn-assure','cn-notes','cn-similar']
    ok('ترتیب: گالری، نام، کد، وضعیت، قیمت، خرید، ذخیره، پیوند، مشخصات، اعتماد، قصه، مشابه',[i(x) for x in order]==sorted(i(x) for x in order) and -1 not in [i(x) for x in order],[(x,i(x)) for x in order])
    save(COIN,'$p->set_regular_price(231000000);$p->set_price(231000000);'); h=get(COIN); ok('قیمت همان لحظه از ووکامرس، در صفحه، نوار و داده‌ی گوگل',main(h).count('۲۳۱٬۰۰۰٬۰۰۰ تومان')==2 and any(x.get('offers',{}).get('price')=='2310000000' for x in ld(h)))
    from urllib.parse import unquote; links=[unquote(x) for x in re.findall(r'wa\.me/\d+\?text=([^"]+)',t)]; ok('پیام آماده‌ی واتس‌اپ: نام، کد و پیوند جدا از متن',len(links)>=2 and all('GOLD-AHMAD-DATE' in x and x.endswith(f'. {B}/?p={COIN}') for x in links),links)
    ok('تنها یک عدد موجود، وقتی یک عدد تأییدشده است','تنها یک عدد موجود' in t and 'تک‌نسخه' not in t)
    save(COIN,'$p->update_meta_data("_cn_stock_confirmed","no");'); ok('تعداد تأییدنشده: ادعای تک‌نسخه نیست','تک‌نسخه' not in main(get(COIN)))
    save(COIN,'$p->update_meta_data("_cn_stock_confirmed","yes");$p->set_sold_individually(false);$p->set_stock_quantity(3);'); t=main(get(COIN)); ok('سه عدد موجود: تک‌نسخه نیست و انتخاب تعداد هست','تک‌نسخه' not in t and 'data-max="3"' in t)
    save(COIN,'$p->set_stock_quantity(1);')

def specs():
    for i in (COIN,NOTE,ASK,SOLD): ok(f'مشخصه‌ی خالی یا «نیازمند استعلام» در صفحه نیست ({i})','نیازمند استعلام' not in get(i) and not re.search(r'<dd>\s*</dd>',get(i)))
    save(NOTE,'cns_set_spec($p,"serialtype","آزمون");cns_set_spec($p,"print","آزمون چاپ");cns_set_spec($p,"feature","آزمون ویژگی");$p->update_meta_data("_cn_spec_grade","نیازمند استعلام");'); t=text(main(get(NOTE)))
    ok('مشخصات تازه‌ی اسکناس در صفحه','نوع سریال آزمون' in t and 'نوع چاپ آزمون چاپ' in t and 'ویژگی خاص آزمون ویژگی' in t and 'کیفیت' not in t.split('پیش از خرید')[0],t[:600])
    own=json.loads(wp('$o=[];foreach(["coin","banknote","antique","handicraft"] as $k)$o[$k]=array_keys(cns_own_specs(cns_category_by_key($k)->term_id));echo json_encode($o);'))
    want={'coin':'country era ruler year calendar mint material fineness weight diameter denomination grade condition feature striking','banknote':'country era denomination year serial serialtype signature watermark print grade condition feature','antique':'age era origin material dimensions weight artist condition restoration','handicraft':'age era city material dimensions weight artist condition restoration'}
    for k,w in want.items(): ok('همه‌ی مشخصات خواسته‌شده در دسته: '+k,not set(w.split())-set(own[k]),set(w.split())-set(own[k]))
    # به‌روزرسانی از نسخه‌ی قبل، با دسته‌ای که مدیر دستکاری کرده
    r=json.loads(wp('''$t=cns_category_by_key("coin");$old=[["key"=>"weight","label"=>"وزن دقیق","filter"=>true,"ask"=>false],["key"=>"country","label"=>"کشور","filter"=>false,"ask"=>true],["key"=>"xabc","label"=>"مشخصه‌ی خودم","filter"=>false,"ask"=>false]];
        update_term_meta($t->term_id,"cns_specs",$old);cns_add_new_specs($t);$a=get_term_meta($t->term_id,"cns_specs",true);cns_add_new_specs($t);echo json_encode([$a,$a===get_term_meta($t->term_id,"cns_specs",true)]);'''))
    keys=[x['key'] for x in r[0]]; ok('به‌روزرسانی: نام و ترتیب مدیر می‌ماند، برداشته‌ها برنمی‌گردند، فقط تازه‌ها اضافه می‌شوند',[k for k in keys if k in('weight','country','xabc')]==['weight','country','xabc'] and r[0][keys.index('weight')]['label']=='وزن دقیق' and r[0][keys.index('weight')]['filter'] and set(keys)=={'weight','country','xabc','feature','striking','calendar'} and r[1],r)

def texts():
    x='<script>alert(1)</script>'; long='جمله‌ی آزمایشی درباره‌ی قطعه. '*30
    save(COIN,f'$p->update_meta_data("_cn_expert","{long}");$p->update_meta_data("_cn_defects","لکه {x}");$p->update_meta_data("_cn_photo_labels","رو | لبه<b>");$p->update_meta_data("_cn_sources","خوب | https://a.example/\nبد | javascript:alert(1)");'); t=main(get(COIN))
    ok('توضیح تخصصی و ایرادها در صفحه، متن بلند بازشونده','توضیح تخصصی' in t and 'وضعیت فیزیکی و ایرادها' in t and 'ادامه‌ی توضیح' in t)
    ok('کد داخل متن‌ها اجرا نمی‌شود','<script>alert' not in t and 'لبه<b>' not in t and 'javascript:' not in t)
    ok('همه‌ی متن بلند در صفحه هست (چیزی بریده نشده)',text(t).count('جمله‌ی آزمایشی درباره‌ی قطعه')==30,text(t).count('جمله‌ی آزمایشی درباره‌ی قطعه'))
    r=json.loads(wp('$bad=0;foreach(wc_get_products(["limit"=>-1]) as $p){$s=trim(wp_strip_all_tags($p->get_description()));if(""===$s)continue;$n=fn($x)=>preg_replace("/\\s+/u","",html_entity_decode(wp_strip_all_tags($x),ENT_QUOTES));if($n(preg_replace("#<summary>.*?</summary>#u","",classicnav_read_more($s,"x")))!==$n($s))$bad++;}echo $bad;')); ok('قصه‌ی همه‌ی کالاها کامل است، نه بریده نه تکراری',r==0,r)
    save(COIN,'foreach(["_cn_expert","_cn_defects","_cn_photo_labels"] as $k)$p->delete_meta_data($k);'); ok('متن خالی، بخش خالی نمی‌سازد','توضیح تخصصی' not in get(COIN) and 'وضعیت فیزیکی' not in get(COIN))

def trust():
    box=lambda who=requests: (re.search(r'<section class="cn-assure".*?</section>',get(COIN,who),re.S) or [''])[0]; a=staff(); claims=('کل پولتان برمی‌گردد','پست پیشتاز','پس گرفته نمی‌شود')
    def form(**ch): # همان فرم تنظیمات، از راه options.php
        t=a.get(B+'/wp-admin/admin.php?page=cns-settings').text; f=t[t.index('action="options.php"'):]; d={}
        for m in re.finditer(r'<(input|textarea|select)\b([^>]*)>(.*?)(?=<(?:input|textarea|select|label)\b|</form>)',f,re.S):
            g={k:v for k,_,v in re.findall(r'([\w-]+)=(["\'])(.*?)\2',m[2])}; n=html.unescape(g.get('name',''))
            if not n or g.get('type') in('submit','button') or (g.get('type')=='checkbox' and 'checked' not in m[2]): continue
            if m[1]=='select': o=re.search(r'<option value="([^"]*)"[^>]*selected',m[3]); d[n]=o[1] if o else ''
            elif m[1]=='textarea': d[n]=html.unescape(m[3].split('</textarea>')[0])
            else: d[n]=html.unescape(g.get('value',''))
        d.update({f'cns_options[trust][{k.split("__")[0]}][{k.split("__")[1]}]':v for k,v in ch.items()}); return a.post(B+'/wp-admin/options.php',data=d)
    t=text(box()); ok('تا تأیید شما، هیچ تعهدی به مشتری نشان داده نمی‌شود',not any(x in t for x in claims) and 'بسته‌بندی' not in t and 'مشاوره' in t and 'عکس بیشتر' in t,t)
    t=text(box(a)); ok('مدیر کل همان متن‌ها را در صفحه با برچسب «پیش‌نویس» می‌بیند',all(x in t for x in claims) and t.count('پیش‌نویس، فقط شما می‌بینید')==3,t)
    wp('$o=get_option("cns_options")?:[];$o["trust"]=["ship"=>["on"=>"yes","title"=>"ارسال","text"=>"متن"]];$GLOBALS["wpdb"]->update($GLOBALS["wpdb"]->options,["option_value"=>serialize($o)],["option_name"=>"cns_options"]);wp_cache_flush();'); ok('تیک «نشان داده شود» نسخه‌ی قبل، تأیید حساب نمی‌شود','ارسال' not in text(box())); wp('$o=get_option("cns_options");unset($o["trust"]);$GLOBALS["wpdb"]->update($GLOBALS["wpdb"]->options,["option_value"=>serialize($o)],["option_name"=>"cns_options"]);')
    form(ship__state='live',ship__text='متن خودم <b>x</b>',pack__state='live'); t=box(); ok('فقط ردیفی که تأیید شد به مشتری نشان داده می‌شود','متن خودم x' in t and '<b>' not in t and 'پولتان' not in t and 'پس گرفته' not in t and 'پیش‌نویس' not in t,t[:400]); ok('بسته‌بندی بدون متن، با زدن تأیید هم منتشر نمی‌شود','بسته‌بندی' not in t and wp('echo cns_options()["trust"]["pack"]["state"];')=='draft')
    k=wp('echo json_encode(cns_options()["trust"]["ship"]["ok"]);'); form(consult__state='off'); ok('ذخیره‌ی تنظیم دیگر، تأیید و متن را عوض نمی‌کند و زمان تأیید می‌ماند',wp('echo json_encode(cns_options()["trust"]["ship"]["ok"]);')==k!='null' and 'متن خودم x' in box() and 'مشاوره' not in text(box()),k)
    form(ship__state='draft'); ok('برگرداندن به پیش‌نویس، همان لحظه از سایت برمی‌دارد','متن خودم' not in box())
    mgr=wp('$i=wp_insert_user(["user_login"=>"mgr9","user_pass"=>wp_generate_password(),"role"=>"shop_manager"]);wp_set_current_user($i);echo current_user_can("manage_options")?"y":"n",isset(cns_trust()["genuine"])?"y":"n";'); ok('مدیر فروشگاه نه تأیید می‌کند و نه پیش‌نویس را می‌بیند',mgr=='nn',mgr)
    form(ship__state='live'); ok('پیوند به برگه‌ی پیش‌نویس نیست','/shipping/' not in get(COIN)); wp('wp_publish_post(get_page_by_path("shipping")->ID);'); ok('پیوند شرایط ارسال، بعد از انتشار برگه','/shipping/' in box()); ok('برای فروخته‌شده بخش «پیش از خرید» نیست','cn-assure' not in get(SOLD))

def gaps():
    a=staff(); U=B+'/wp-admin/edit.php?post_type=product&page=cns-gaps'; num=lambda t,k: int(re.sub(r'\D','',re.search(rf'kind={k}[^>]*>[^<]*<span class="count">\(([^)]*)\)',t)[1].translate(str.maketrans('۰۱۲۳۴۵۶۷۸۹٬','0123456789,')))); ids=lambda t: set(map(int,re.findall(r'name="id" value="(\d+)"',t)))
    t=a.get(U).text; true=json.loads(wp('$o=[];foreach(wc_get_products(["limit"=>-1,"status"=>["publish","draft","private","pending"]]) as $p){if(cns_status($p)===CNS_SOLD)continue;$m=array_diff_key(cns_product_definitions($p),cns_product_specs($p));$s=[];foreach(array_filter(array_merge([$p->get_image_id()],$p->get_gallery_image_ids())) as $i){$d=wp_get_attachment_metadata($i);$s[]=max($d["width"],$d["height"]);}$o[$p->get_id()]=[!$p->get_image_id(),$s&&min($s)<800,isset($m["weight"]),(bool)array_diff_key($m,["weight"=>1])];}echo json_encode($o);'))
    want={k:{int(i) for i,v in true.items() if v[n]} for n,k in enumerate(('nophoto','small','weight','specs'))}; got={k:ids(a.get(U+'&kind='+k).text) for k in want}; ok('گزارش: چهار فیلتر دقیقاً همان کالاهایی که خود ووکامرس می‌گوید',got==want and all(num(t,k)==len(want[k]) for k in want),{k:got[k]^want[k] for k in want})
    d=wp('$p=new WC_Product_Simple();$p->set_name("آزمون پیش‌نویس");$p->set_status("draft");$p->save();echo $p->get_id();'); ok('کالای پیش‌نویس هم در گزارش هست؛ فیلتر وضعیت و دسته',int(d) in ids(a.get(U+'&kind=nophoto').text) and ids(a.get(U+'&where=draft').text)=={int(d)} and int(d) not in ids(a.get(U+'&where=publish').text) and SOLD in ids(a.get(U+'&where=sold').text) and SOLD not in ids(t))
    cat=wp(f'echo cns_product_categories(wc_get_product({NOTE}))[0]->term_id;'); x=ids(a.get(U+'&cat='+cat).text); ok('فیلتر دسته و مشخصه',NOTE in x and COIN not in x and ids(a.get(U+'&spec=diameter').text)=={int(i) for i in json.loads(wp('$o=[];foreach(cns_gaps() as $i=>$r)if(!$r["sold"]&&isset($r["specs"]["diameter"]))$o[]=$i;echo json_encode($o);'))})
    i=min(want['weight']); n=re.search(rf'name="id" value="{i}">.*?name="_wpnonce" value="(\w+)"',a.get(U+'&kind=weight').text,re.S)[1]; go=lambda s=a,**k: s.post(B+'/wp-admin/admin-post.php',data={'action':'cns_gaps_check','id':i,'_wpnonce':n,**k},headers={'Referer':U})
    go(requests); y=i in ids(a.get(U+'&kind=weight').text); go(); z=i in ids(a.get(U+'&kind=weight').text); ok('«بررسی شد» فقط با مدیر، از فهرست بیرون می‌برد و در «بررسی‌شده» می‌ماند',y and not z and i in ids(a.get(U+'&kind=checked').text),(y,z)); ok('هیچ مقداری برای مشخصات ساخته نشد',wp(f'echo wc_get_product({i})->get_meta("_cn_spec_weight");')=='')
    save(i,'$p->set_image_id(0);'); ok('کمبود تازه، کالای بررسی‌شده را برمی‌گرداند',i in ids(a.get(U+'&kind=nophoto').text)); save(i,'$p->update_meta_data("_cn_spec_weight","۳ گرم");'); ok('با نوشتن وزن، از فهرست «بدون وزن» بیرون می‌رود',i not in ids(a.get(U+'&kind=weight').text))
    c=wp('$u=wp_insert_user(["user_login"=>"cust9","user_pass"=>"x","role"=>"customer"]);wp_set_current_user($u);echo current_user_can("edit_products")?"y":"n";'); ok('مشتری گزارش را نمی‌بیند',c=='n' and 'تکمیل اطلاعات' not in requests.get(U).text)

def unique():
    c=lambda v: json.loads(wp('echo json_encode(cns_csv_value("meta:_cn_unique","'+v+'"));'))[0]; ok('CSV: ستون «تک‌نسخه» بله و نه',(c('بله'),c('نه'))==('yes','no') and 'تک‌نسخه' in wp('echo cns_csv_sample(cns_category_by_key("coin"));'))
    save(COIN,'$p->update_meta_data("_cn_unique","yes");'); d=wp(f'include_once WC_ABSPATH."includes/admin/class-wc-admin-duplicate-product.php";$d=(new WC_Admin_Duplicate_Product())->product_duplicate(wc_get_product({COIN}));echo cns_is_unique($d)?"y":"n";'); ok('رونوشت کالا، خودبه‌خود تک‌نسخه نمی‌شود',d=='n',d)
    a=staff(); t=a.get(f'{B}/wp-admin/post.php?post={COIN}&action=edit').text; ok('تیک «تک‌نسخه» در فرم کالا، و دیگر تیک «موجودی تأیید شده» نیست','id="_cn_unique"' in t and 'id="_cn_stock_confirmed"' not in t and re.search(r'id="_cn_unique"[^>]*checked',t))
    save(COIN,'$p->set_stock_quantity(1);$p->update_meta_data("_cn_unique","");$p->update_meta_data("_cn_stock_confirmed","yes");'); wp(f'$w=$GLOBALS["wpdb"];for($q=5;$q>0;$q--)wc_update_product_stock(wc_get_product({COIN}),$q);'); ok('رسیدن موجودی به یک، تیک «تک‌نسخه» را روشن نمی‌کند',wp(f'$p=wc_get_product({COIN});echo $p->get_stock_quantity(),cns_is_unique($p)?"y":"n",cns_is_last_one($p)?"y":"n";')=='1ny' and 'تک‌نسخه' not in main(get(COIN)) and 'تنها یک عدد موجود' in main(get(COIN)))

def similar():
    r=json.loads(wp(f'''$o=[];foreach([{COIN},{NOTE},{ASK},{SOLD}] as $i){{$p=wc_get_product($i);$top=function($p){{$t=cns_product_categories($p)[0];$a=get_ancestors($t->term_id,"product_cat","taxonomy");return $a?end($a):$t->term_id;}};$ids=cns_similar($p);$buy=array_map(fn($x)=>cns_can_buy(wc_get_product($x)),$ids);$sorted=$buy;rsort($sorted);$o[]=[count($ids),!in_array($i,$ids,true),$buy===$sorted,!array_filter($ids,fn($x)=>"sold"===cns_status(wc_get_product($x))||$top(wc_get_product($x))!==$top($p))];}}echo json_encode($o);'''))
    ok('مشابه‌ها: تا چهار کالا، نه خودش، نه فروخته‌شده، هم‌دسته، موجودها اول',all(0<x[0]<=4 and x[1] and x[2] and x[3] for x in r),r)
    ok('در صفحه هم بیش از چهار کارت نیست',main(get(COIN)).count('<article class="product-card"')<=4)

def sold():
    t=get(SOLD); m=main(t)
    ok('فروخته‌شده: صفحه ۲۰۰، نشان، عکس، مشخصات، قصه، مشابه',all(x in m for x in ('sold-mark','data-strip','data-spec-list','detail-story','cn-similar','data-wanted')))
    ok('فروخته‌شده: نه قیمت، نه دکمه‌ی خرید، نه Offer','data-buy=' not in re.sub(r'<section class="cn-similar".*?</section>','',m,flags=re.S) and 'item-price' not in m and not any('offers' in x for x in ld(t)))
    ok('هیچ امتیاز یا نظری در داده‌ی گوگل نیست',not re.search('aggregateRating|"review"|ratingValue',get(COIN)+t))
    for i,name in ((SOLD,'فروخته‌شده'),(ASK,'استعلامی')):
        s=requests.Session(); code=wp(f'echo wc_get_product({i})->get_sku();'); s.get(B+'/')
        a=s.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':code}); s.get(f'{B}/?add-to-cart={i}'); s.post(B+'/?wc-ajax=add_to_cart',data={'product_id':i,'quantity':1})
        n=s.get(B+'/wp-json/wc/store/v1/cart').headers.get('Nonce',''); st=s.post(B+'/wp-json/wc/store/v1/cart/add-item',json={'id':i,'quantity':1},headers={'Nonce':n})
        cart=s.get(B+'/wp-json/wc/store/v1/cart').json(); ok(f'خرید {name} از هیچ راهی ممکن نیست (سبد سایت، نشانی، AJAX، Store API)',not a.json().get('ok') and st.status_code>=400 and cart['items_count']==0,(a.text[:100],st.status_code,cart['items_count']))
    # کالایی که پس از رفتن به سبد فروخته می‌شود
    s=requests.Session(); s.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':'note-ten-thousand'}); n=re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"',s.get(B+'/checkout/').text)[1]
    save(NOTE,'cns_set_status($p,"sold");'); before=sql('select count(*) from wp_wc_orders')
    r=s.post(B+'/?wc-ajax=checkout',data=dict(billing_first_name='آزمون',billing_last_name='تست',billing_address_1='تهران، خیابان آزمایش، پلاک ۱',billing_postcode='1234567890',billing_phone='09120000000',billing_country='IR',payment_method='cncr',**{'woocommerce-process-checkout-nonce':n})).json()
    ok('کالایی که حین خرید فروخته شد، سفارش نمی‌شود',r.get('result')!='success' and sql('select count(*) from wp_wc_orders')==before,r)
    save(NOTE,'cns_set_status($p,"buyable");$p->set_stock_quantity(1);')

def buy():
    sms=lambda: sum(os.path.getsize(f'/tmp/{k}-{DB}.jsonl') if os.path.exists(f'/tmp/{k}-{DB}.jsonl') else 0 for k in ('mp','sms')); s0=sms()
    s=requests.Session(); r=s.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':'coin-reza'}).json(); ok('افزودن به سبد',r['ok'],r)
    n=re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"',s.get(B+'/checkout/').text)[1]
    r=s.post(B+'/?wc-ajax=checkout',data=dict(billing_first_name='آزمون',billing_last_name='تست',billing_address_1='تهران، خیابان آزمایش، پلاک ۱',billing_postcode='1234567890',billing_phone='09120000000',billing_country='IR',payment_method='cncr',**{'woocommerce-process-checkout-nonce':n})).json()
    ok('خرید آزمایشی: سفارش ثبت شد',r.get('result')=='success',r); o=r['order_id']; i=pid('COIN-REZA')
    ok('مبلغ سفارش همان قیمت کالا',float(wp(f'echo wc_get_order({o})->get_total();'))==float(wp(f'echo wc_get_product({i})->get_price();')))
    ok('موجودی رزرو شد: همان کالا دیگر خریدنی نیست و صفحه‌اش «فروخته شد» می‌گوید','sold-mark' in get(i) and not requests.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':'coin-reza'}).json()['ok'])
    wp(f'wc_get_order({o})->update_status("cancelled");'); ok('با لغو سفارش، کالا به ویترین برمی‌گردد','sold-mark' not in get(i) and 'data-buy="coin-reza"' in get(i))
    ok('هیچ پیامک واقعی یا آزمایشی به پنل نرفت',sms()==s0)

def wanted():
    def form(s,i=SOLD): t=get(i,s); f=lambda k:re.search(rf'name="{k}" value="([^"]*)"',t)[1]; return dict(action='cns_wanted',product=i,time=f('time'),nonce=f('nonce'),website='',json=1)
    post=lambda s,**d: s.post(B+'/wp-admin/admin-post.php',data=d,allow_redirects=False); rows=lambda: sql('select product_id,phone,done from wp_cns_wanted order by id')
    s=requests.Session(); f=form(s); r=post(s,**f,phone='09121111111').json(); ok('ربات سریع (کمتر از دو ثانیه) رد می‌شود',not r['ok'] and not rows(),r)
    time.sleep(2.1); ok('خانه‌ی پنهان پرشده چیزی ثبت نمی‌کند',post(s,**{**f,'website':'x'},phone='09121111111').json()['ok'] and not rows())
    ok('نانس یا مهر ساختگی رد می‌شود',not post(s,**{**f,'nonce':'0'},phone='09121111111').json()['ok'] and not post(s,**{**f,'time':'1.abc'},phone='09121111111').json()['ok'] and not rows())
    for bad in ('123','02112345678','09121111111; drop','<b>09</b>'): post(s,**f,phone=bad)
    ok('شماره‌ی نادرست ثبت نمی‌شود',rows().count('\n')<=0 and '0212' not in rows(),rows()); sql('delete from wp_cns_wanted;delete from wp_cnl_hits')
    ok('کالای موجود این درخواست را نمی‌پذیرد',not post(s,**{**f,'product':COIN},phone='09121111111').json()['ok'] and not rows())
    for p in ('+98 912 111 1111','۰۹۱۲۱۱۱۱۱۱۱','9121111111'): post(s,**f,phone=p)
    ok('شکل‌های مختلف یک شماره یک ردیف می‌شود',rows()==f'{SOLD}\t09121111111\t0',rows())
    r=post(s,**{k:v for k,v in f.items() if k!='json'},phone='09122222222'); ok('بدون جاوااسکریپت: برگشت به همان صفحه با پیام',r.status_code==302 and r.headers['Location'].endswith('#wanted') and 'wanted=ok' in r.headers['Location'],r.headers.get('Location'))
    sql('delete from wp_cnl_hits'); a=[post(s,**f,phone=f'0912333{i:04d}').json()['ok'] for i in range(8)]; ok('سقف درخواست از یک اینترنت',a[:5]==[True]*5 and not any(a[5:]),a)
    a=staff(); u=B+'/wp-admin/edit.php?post_type=product&page=cns-wanted'; t=a.get(u).text; ok('فهرست درخواست‌ها در پیشخوان، با مشابه‌های موجود','09121111111' in t and 'درخواست نمونه‌ی مشابه' in t and '/product/' in t)
    row=re.search(r'name="id" value="(\d+)".*?name="_wpnonce" value="(\w+)"',t,re.S); a.post(B+'/wp-admin/admin-post.php',data={'action':'cns_wanted_do','id':row[1],'_wpnonce':row[2],'do':'done'}); ok('«خبر دادم» درخواست را می‌بندد',sql(f'select done>0 from wp_cns_wanted where id={row[1]}')=='1')
    r=requests.post(B+'/wp-admin/admin-post.php',data={'action':'cns_wanted_do','id':row[1],'_wpnonce':row[2],'do':'delete'}); ok('مهمان نمی‌تواند درخواستی را پاک کند',sql(f'select count(*) from wp_cns_wanted where id={row[1]}')=='1')
    # پیشخوان کالا و تنظیمات
    t=a.get(f'{B}/wp-admin/post.php?post={COIN}&action=edit').text; ok('خانه‌های تازه در فرم کالا',all(x in t for x in ('id="_cn_expert"','id="_cn_defects"','cns-photo-names','name="cns_spec[striking]"')))
    t=a.get(B+'/wp-admin/admin.php?page=cns-settings').text; ok('متن‌های «پیش از خرید» در تنظیمات','cns_options[trust][genuine][text]' in t)
    t=a.get(f"{B}/wp-admin/term.php?taxonomy=product_cat&tag_ID={wp('echo cns_category_by_key(chr(99).chr(111).chr(105).chr(110))->term_id;')}&post_type=product").text; ok('ویرایش مشخصات دسته، بدون گزینه‌ی «نیازمند استعلام»','id="cns-specs"' in t and 'نیازمند استعلام' not in t)

subprocess.run(f'mysqldump -uroot {DB} > {SAVE}',shell=True,check=True)
try:
    for f in (sys.argv[4].split(',') if len(sys.argv)>4 else 'primary specs texts trust gaps unique similar sold buy wanted'.split()): globals()[f]()
finally: subprocess.run(f'mysql -uroot {DB} < {SAVE}',shell=True,check=True)
bad=[n for n,c in res if not c]; print(len(res)-len(bad),'از',len(res),bad); sys.exit(1 if bad else 0)
