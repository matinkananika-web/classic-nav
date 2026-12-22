import requests,re,json,subprocess,time,os,html,hmac,hashlib,base64,struct,sys,concurrent.futures as cf
B='http://127.0.0.1:8102';AJ=B+'/wp-admin/admin-ajax.php';ST='/home/user/stage2'
res=[]
def ok(n,c,x=''): res.append((n,bool(c))); print('✓' if c else '✗ FAIL',n,'' if c else str(x)[:400],flush=True)
def wp(php):
    r=subprocess.run([ST+'/wp','new','eval',php],capture_output=True,text=True)
    if r.returncode: print('WPERR',r.stderr[-300:],r.stdout[-300:])
    return r.stdout.strip()
def sql(q): return subprocess.run(['mysql','-uroot','cn_new','-N','-e',q],capture_output=True,text=True).stdout.strip()
def log(ev): return int(sql(f"select count(*) from wp_cnsec_log where event='{ev}'"))
def clear(): sql("delete from wp_cnl_hits")
def lines(k):
    p=f'/tmp/{k}-cn_new.jsonl'; return [json.loads(l) for l in open(p)] if os.path.exists(p) else []
def smscode(phone): return [l['body']['token'] for l in lines('sms') if l['body']['receptor']==phone][-1]
def mailcode(to): return re.search(r'>(\d{6})<',[l['message'] for l in lines('mail') if l['to']==to][-1]).group(1)
def lnonce(s): return re.search(r'"nonce":"(\w+)"',s.get(B+'/my-account/').text).group(1)
def send(s,m,i,n=None): return s.post(AJ,data={'action':'cnl_send','nonce':n or lnonce(s),'method':m,'id':i})
def verify(s,m,i,c,n=None,**k): return s.post(AJ,data={'action':'cnl_verify','nonce':n or lnonce(s),'method':m,'id':i,'code':c,**k})
def login(m,i):
    clear(); s=requests.Session(); n=lnonce(s); r=send(s,m,i,n); assert r.ok,r.text
    r=verify(s,m,i,smscode(i) if m=='phone' else mailcode(i),n); assert r.json()['success'],r.text; return s
def inside(s): return 'customer-logout' in s.get(B+'/my-account/').text
def details(s,**k):
    h=s.get(B+'/my-account/edit-account/').text; n=re.search(r'name="save-account-details-nonce" value="(\w+)"',h).group(1)
    v=lambda f:html.unescape((re.search(rf'name="{f}"[^>]*?value="([^"]*)"',h) or [0,''])[1])
    d={'account_first_name':'آزمون','account_last_name':'تست','account_email':v('account_email'),'cnl_phone':v('cnl_phone')}
    return s.post(B+'/my-account/edit-account/',data={**d,**k,'save-account-details-nonce':n,'action':'save_account_details','save_account_details':'1'})
def change(s,op,**k):
    h=s.get(B+'/my-account/edit-account/?verify=1').text; m=re.search(r'var CNL = \{.*?"nonce":"(\w+)"',h)
    return s.post(AJ,data={'action':'cnl_change','op':op,'nonce':m.group(1) if m else 'x',**k})
def phone_of(login): return wp(f'echo cnl_phone_of(get_user_by("login","{login}")->ID);')
def uid(e): return sql(f"select ID from wp_users where user_email='{e}'")
def totp(key,t=None):
    k=base64.b32decode(key+'='*(-len(key)%8)); h=hmac.new(k,struct.pack('>Q',int((t or time.time())//30)),hashlib.sha1).digest(); o=h[-1]&15
    return '%06d'%((struct.unpack('>I',h[o:o+4])[0]&0x7fffffff)%10**6)
def pw(user,p): 
    s=requests.Session(); s.get(B+'/wp-login.php'); r=s.post(B+'/wp-login.php',data={'log':user,'pwd':p,'testcookie':1}); return s,r
def staff(name,role): wp(f'$i=wp_insert_user(["user_login"=>"{name}","user_pass"=>"Pass-{name}-1","user_email"=>"{name}@example.test","role"=>"{role}"]);')
KEY='JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXQ'
def enroll(name): wp(f'$i=get_user_by("login","{name}")->ID;update_user_meta($i,"_two_factor_totp_key","{KEY}");update_user_meta($i,"_two_factor_enabled_providers",["Two_Factor_Totp"]);update_user_meta($i,"_two_factor_provider","Two_Factor_Totp");delete_user_meta($i,"_two_factor_totp_last_successful_login");')
def full(name):
    wp(f'delete_user_meta(get_user_by("login","{name}")->ID,"_two_factor_totp_last_successful_login");')
    s,r=pw(name,f'Pass-{name}-1'); f={m[0]:m[1] for m in re.findall(r'<input[^>]*name="([^"]+)"[^>]*value="([^"]*)"',r.text)}
    r=s.post(B+'/wp-login.php?action=validate_2fa',data={**f,'authcode':totp(KEY)}); return s,r
def admin(s,p=''): return s.get(B+'/wp-admin/'+p,allow_redirects=True)
F=dict(billing_first_name='آزمون',billing_last_name='تست',billing_address_1='تهران، خیابان آزمایش، پلاک ۱',billing_postcode='1234567890',billing_phone='09129998877',billing_country='IR',payment_method='cncr')
def order(s,sku,**k):
    s.post(B+'/?wc-ajax=cn_bag',data={'op':'add','id':sku}); n=re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"',s.get(B+'/checkout/').text).group(1)
    r=s.post(B+'/?wc-ajax=checkout',data={**F,**k,'woocommerce-process-checkout-nonce':n}).json(); assert r['result']=='success',r; return r['order_id'],r['redirect']
def pay(o,why='واریز در صورت‌حساب دیده شد'): return wp(f'wp_set_current_user(1);$r=cns_confirm_payment(wc_get_order({o}),"{why}");echo is_wp_error($r)?$r->get_error_message():"ok";')
def fresh_totp(name): wp(f'delete_user_meta(get_user_by("login","{name}")->ID,"_two_factor_totp_last_successful_login");'); return totp(KEY)
def done(): 
    f=[n for n,c in res if not c]; print(len(res)-len(f),'/',len(res),f); json.dump(res,open('/tmp/res-'+os.path.basename(sys.argv[0])+'.json','w'),ensure_ascii=False)
