"""صفحه‌های انتقال GitHub Pages را از jadval.json می‌سازد: python3 saz.py [https://classicnav.ir]

GitHub Pages اجازه‌ی ۳۰۱ سمت سرور نمی‌دهد. پس صفحه‌های ثابت با meta refresh صفرثانیه می‌روند که گوگل آن را انتقال دائمی حساب می‌کند.
سه صفحه‌ای که با شناسه یا فیلتر کار می‌کنند (product، story و shop) یک پرونده برای چند نشانی‌اند و فقط با جاوااسکریپت می‌شود
تشخیص داد کدام نشانی خواسته شده است.
"""
import json, os, sys, urllib.parse as U
here = os.path.dirname(os.path.abspath(__file__))
home = (sys.argv[1] if len(sys.argv) > 1 else 'https://classicnav.ir').rstrip('/')
rows = json.load(open(os.path.join(here, 'jadval.json'), encoding='utf8'))
full = lambda path: home + U.quote(path, safe='/?&=')
out  = os.path.join(here, 'safhe-ha')
os.makedirs(out, exist_ok=True)

def page(to, head):
    return f'''<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>کلاسیک ناو به نشانی تازه رفته است</title>
{head}
</head>
<body><p>کلاسیک ناو به نشانی تازه رفته است: <a href="{to}">ادامه در سایت تازه</a></p></body>
</html>
'''

fixed, by_query = {}, {}
for _, _, old, new in rows:
    path, _, query = old.partition('?')
    name = path.lstrip('/') or 'index.html'
    if query:
        by_query.setdefault(name, {})['&'.join(f'{k}={v}' for k, v in sorted(U.parse_qsl(query)))] = full(new)
    else:
        fixed[name] = full(new)

for name, to in fixed.items():
    if name not in by_query:
        head = f'<link rel="canonical" href="{to}">\n<meta http-equiv="refresh" content="0; url={to}">'
    else:
        # نشانی ناشناخته با همان شناسه به سایت تازه می‌رود تا خودش ۳۰۱ یا ۴۰۴ درست بدهد.
        head = f'''<script>
var to = {json.dumps(by_query[name], ensure_ascii=False)};
var query = Array.from(new URLSearchParams(location.search)).filter(function (x) {{ return x[1] && x[1] !== 'all'; }}).sort().map(function (x) {{ return x.join('='); }}).join('&');
location.replace(query ? to[query] || {json.dumps(home + '/' + name)} + location.search : {json.dumps(to)});
</script>
<noscript><meta http-equiv="refresh" content="0; url={to}"></noscript>'''
    open(os.path.join(out, name), 'w', encoding='utf8').write(page(to, head))
# نشانی‌ای که هیچ‌وقت نبوده جایی منتقل نمی‌شود؛ GitHub همین صفحه را با کد ۴۰۴ نشان می‌دهد.
open(os.path.join(out, '404.html'), 'w', encoding='utf8').write(page(home + '/', '<meta name="robots" content="noindex">'))
print(len(os.listdir(out)), 'پرونده')
