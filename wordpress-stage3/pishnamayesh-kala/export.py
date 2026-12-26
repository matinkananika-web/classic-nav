#!/usr/bin/env python3
"""پیش‌نمایش ایستای صفحه‌ی کالا، از روی سایت آزمایشی. چیزی در سایت عوض نمی‌شود.

export.py OUT      نشانی سایت با SITE و پوشه‌اش با WP عوض می‌شود.
"""
import html, json, os, re, shutil, sys, urllib.parse as up
from concurrent.futures import ThreadPoolExecutor
import requests

SITE = os.environ.get('SITE', 'http://127.0.0.1:8135')
WP = os.environ.get('WP', '/home/user/stage5/site')
HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.abspath(sys.argv[1])
FOLDERS = {'/wp-content/themes/classicnav/': 't/', '/wp-content/uploads/': 'u/'}
web, files, photos = requests.Session(), set(), []

PHP = '''$o=[];foreach(wc_get_products(["limit"=>-1,"status"=>"publish"]) as $p)$o[]=[classicnav_code($p),get_permalink($p->get_id()),implode(" ",[$p->get_name(),$p->get_sku(),cns_spec_value($p,"era"),cns_spec_value($p,"year"),cns_spec_value($p,"ruler"),cns_spec_value($p,"serial")])];echo json_encode($o);'''
products = json.loads(os.popen(f"cd {WP}/.. && ./wp eval '{PHP}'").read())


def norm(url):
    url = html.unescape(url).replace('\\/', '/')
    return up.unquote(url[len(SITE):] if url.startswith(SITE) else url).split('#')[0] or '/'


# شش نمونه و کالاهای مشابه همان‌ها؛ بقیه‌ی کالاها در پیش‌نمایش باز نمی‌شوند.
MAIN = 'gold-ahmad-date note-ten-thousand note-000004 medal-25th gold-ahmad-1337 nemoone-atighe'.split()
near = set(MAIN)
for code, url, _ in products:
    if code in MAIN:
        text = web.get(url).text
        part = text[text.index('class="cn-similar"'):] if 'class="cn-similar"' in text else ''
        near |= {c for c, u, _ in products if u in part}
products = [row for row in products if row[0] in near]
pages = {norm(url): 'k-' + code + '.html' for code, url, _ in products}


def local(url):
    path = norm(url).split('?')[0]
    for folder, short in FOLDERS.items():
        if path.startswith(folder):
            if short == 'u/':
                if path not in photos:
                    photos.append(path)
                files.add((path, f'u/{photos.index(path) + 1}.webp'))
                return f'u/{photos.index(path) + 1}.webp'
            files.add((path, short + path[len(folder):]))
            return up.quote(short + path[len(folder):])
    return None


def convert(text):
    text = re.sub(r'<link rel="(?:alternate|https://api\.w\.org/|EditURI|shortlink|canonical|pingback|dns-prefetch)"[^>]*>', '', text)
    text = re.sub(r"<link rel='dns-prefetch'[^>]*>", '', text)
    text = re.sub(r'<script type="(?:application/ld\+json|speculationrules)".*?</script>|<meta property="og:[^>]*>', '', text, flags=re.S)
    text = re.sub(r'<script[^>]*(?:sourcebuster|wc-order-attribution)[^>]*>.*?</script>', '', text, flags=re.S)
    text = re.sub(r'<script[^>]*src="[^"]*/(?:wp-includes|plugins)/[^"]*"[^>]*></script>', '', text)
    text = re.sub(r'(<input type="hidden" name="(?:nonce|time)" value=")[^"]*', r'\1', text)
    # در پیش‌نمایش از هر عکس فقط فایل کامل و نسخه‌ی کوچک می‌آید.
    text = re.sub(r' data-srcset="[^"]*"', '', text)
    text = re.sub(r' (?:srcset|sizes)="[^"]*"', '', text)
    text = re.sub(r'(/wp-content/uploads/[^"\s]+?)-\d+x\d+(?=\.\w+")', r'\1', text)

    def link(m):
        attr, url = m[1], m[2]
        if attr == 'action':
            return 'action="#"' + ('' if 'cns_wanted' in url or 'admin-post' in url else ' data-off')
        if not html.unescape(url).startswith((SITE, '/')):
            return m[0]
        to = local(url) or pages.get(norm(url))
        return f'{attr}="{to}"' if to else f'{attr}="#" data-off'
    text = re.sub(r'\b(href|action)="([^"]*)"', link, text)
    text = text.replace(up.quote(SITE, safe=''), 'https%3A%2F%2Fclassicnav.ir')
    text = re.sub(r'data-share="[^"]*"', 'data-share="https://classicnav.ir/"', text)
    text = re.sub(re.escape(SITE.replace('/', '\\/')) + r'(?:\\/|[^"\\ ])*', lambda m: local(m[0]) or '#', text)
    text = re.sub(re.escape(SITE) + r'[^"\' ,)<>\\]*', lambda m: local(m[0]) or '#', text)
    text = re.sub(r'(?<=url\()(/wp-content/[^)"\']+)', lambda m: local(m[0]), text)
    return text


os.makedirs(OUT, exist_ok=True)


def page(row):
    code, url, words = row
    text = web.get(url)
    text.raise_for_status()
    text = convert(text.text).replace('<script data-wp-strategy="defer" defer id="classicnav-js"', '<script defer src="shim.js"></script>\n<script data-wp-strategy="defer" defer id="classicnav-js"', 1)
    assert 'shim.js' in text and '127.0.0.1' not in text, (code, re.findall(r'.{60}127\.0\.0\.1.{40}', text)[:3], 'shim.js' in text)
    open(f'{OUT}/k-{code}.html', 'w').write(text)
    kinds = {k: convert(web.get(SITE + '/', params={'wc-ajax': 'cn_items', 'ids': code, **x}).json()['html']) for k, x in (('row', {}), ('recent', {'recent': 1}))}
    return code, {'words': words, **kinds}


with ThreadPoolExecutor(1) as pool:
    items = dict(pool.map(page, products))
json.dump(items, open(f'{OUT}/items.json', 'w'), ensure_ascii=False, separators=(',', ':'))

for path, short in list(files):
    if short.endswith('.css'):
        for ref in re.findall(r'url\(["\']?([^"\')]+)', open(WP + path).read()):
            if not ref.startswith(('data:', 'http', '#')):
                files.add(tuple(os.path.normpath(os.path.join(os.path.dirname(p), ref.split('?')[0])) for p in (path, short)))
for path, short in files:
    if os.path.isfile(WP + path):
        os.makedirs(os.path.dirname(f'{OUT}/{short}'), exist_ok=True)
        shutil.copyfile(WP + path, f'{OUT}/{short}')
    else:
        print('پیدا نشد', path)
for name in ('shim.js', 'index.html'):
    shutil.copyfile(f'{HERE}/{name}', f'{OUT}/{name}')
total = [os.path.join(d, f) for d, _, fs in os.walk(OUT) for f in fs]
print(len(total), 'فایل', round(sum(map(os.path.getsize, total)) / 1e6, 1), 'مگابایت')
