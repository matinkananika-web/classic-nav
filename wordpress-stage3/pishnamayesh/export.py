#!/usr/bin/env python3
"""نسخه‌ی ایستای پیش‌نمایش‌ها، از روی سایت آزمایشی. هیچ چیز در سایت عوض نمی‌شود.

export.py OUT         برای دیدن: طرح A و B، موزه، ویترین، کالاها و قصه‌ها، با کمترین تعداد فایل
export.py OUT small   برای سنجش سرعت: صفحه‌ی فعلی، A، B و موزه، با همان عکس‌ها و اندازه‌های سایت
"""
import functools, glob, html, json, os, re, shutil, sys, urllib.parse as up
from concurrent.futures import ThreadPoolExecutor
import requests

SITE = os.environ.get('SITE', 'http://127.0.0.1:8132')
HERE = os.path.dirname(os.path.abspath(__file__))
OUT, SMALL = os.path.abspath(sys.argv[1]), 'small' in sys.argv[2:]
WP = os.environ.get('WP', '/home/user/stage2d/sites/new')
THEME = '/wp-content/themes/classicnav/'
FOLDERS = {THEME: 't/', '/wp-content/uploads/': 'u/', '/wp-content/plugins/': 'x/', '/wp-includes/': 'i/'}
web, files = requests.Session(), set()


def norm(url):
    """نشانی داخلی بدون دامنه، با حرف‌های فارسی."""
    url = html.unescape(url).replace('\\/', '/')
    return up.unquote(url[len(SITE):] if url.startswith(SITE) else url).split('#')[0] or '/'


def fetch(path, design):
    r = web.get(SITE + path + ('&' if '?' in path else '?') + 'cn_home=' + design)
    r.raise_for_status()
    return r.text


@functools.lru_cache(None)
def one_size(path):
    """در پیش‌نمایش از هر عکس یک اندازه می‌آید تا تعداد فایل‌ها کم بماند."""
    base, ext = os.path.splitext(re.sub(r'-(?:\d+x\d+|small)(?=\.\w+$)', '', path))
    found = glob.glob(glob.escape(WP + base) + '-768x*' + ext)
    return found[0][len(WP):] if found else base + ext if os.path.isfile(WP + base + ext) else path


def local(url):
    path = norm(url).split('?')[0]
    if path.startswith('/wp-content/uploads/') and not SMALL:
        path = one_size(path)
    for folder, short in FOLDERS.items():
        if path.startswith(folder):
            files.add((path, short + path[len(folder):]))
            return up.quote(short + path[len(folder):])
    return None


pages = {'/': 'home', '/museum/': 'museum'}
products = json.loads(os.popen(f"cd {WP}/../.. && ./wp new eval '$o=[];foreach(wc_get_products([\"limit\"=>-1,\"status\"=>\"publish\"]) as $p){{$o[]=[classicnav_code($p),get_permalink($p->get_id()),implode(\" \",[$p->get_name(),$p->get_sku(),cns_spec_value($p,\"era\"),cns_spec_value($p,\"year\"),cns_spec_value($p,\"ruler\"),cns_spec_value($p,\"serial\")])];}}echo json_encode($o);'").read())
if not SMALL:
    pages |= {'/shop/': 'shop', '/shop/?sort=new': 'shop-new', '/shop/page/2/': 'shop-2', '/stories/': 'stories', '/about/': 'about', '/guide/': 'guide', '/buying/': 'buying', '/shipping/': 'shipping', '/returns/': 'returns'}
    for i, url in enumerate(sorted({norm(u) for u in re.findall(r'href="([^"]*/product-category/[^"]+)"', fetch('/shop/', 'b'))})):
        pages[url] = f'cat-{i + 1}'
    for code, url, _ in products:
        pages[norm(url)] = 'p-' + code
        pages['/stories/?story=' + code] = 's-' + code


def target(url, design):
    name = pages.get(norm(url))
    if name in ('home', 'museum'):
        return f'{design}-{name}.html'
    return f'page.html#{design}/{name}' if name else None


def convert(text, design):
    text = re.sub(r'<link rel="(?:alternate|https://api\.w\.org/|EditURI|shortlink|canonical|pingback|dns-prefetch)"[^>]*>', '', text)
    text = re.sub(r'<script[^>]*(?:sourcebuster|wc-order-attribution)[^>]*>.*?</script>', '', text, flags=re.S)
    text = re.sub(r'<script type="application/ld\+json".*?</script>|<meta property="og:[^>]*>', '', text, flags=re.S)
    text = re.sub(r"<link rel='dns-prefetch'[^>]*>", '', text).replace(up.quote(SITE, safe=''), 'https%3A%2F%2Fclassicnav.ir')
    if not SMALL:
        text = re.sub(r'<script>(?:(?!</script>).)*cns_out(?:(?!</script>).)*</script>|<script[^>]*src="[^"]*/(?:wp-includes|plugins)/[^"]*"[^>]*></script>', '', text, flags=re.S)
        text = re.sub(r' (?:srcset|sizes)="[^"]*/uploads/[^"]*"', '', text)

    def link(m):
        attr, url = m[1], m[2]
        if attr == 'action':
            return 'action="#" data-off'
        if not html.unescape(url).startswith((SITE, '/')):
            return m[0]
        to = local(url) or target(url, design)
        return f'{attr}="{to}"' if to else f'{attr}="#" data-off'
    text = re.sub(r'\b(href|action)="([^"]*)"', link, text)
    text = re.sub(re.escape(SITE.replace('/', '\\/')) + r'((?:\\/|[^"\\ ])*)', lambda m: local(m[0]) or target(m[0], design) or '#', text)
    text = re.sub(re.escape(SITE) + r'[^"\' ,)<>\\]*', lambda m: local(m[0]) or '#', text)
    text = re.sub(r'(?<=url\()(/wp-content/[^)"\']+)', lambda m: local(m[0]), text)
    return text.replace('<script data-wp-strategy="defer" defer id="classicnav-js"', '<script defer src="shim.js"></script>\n<script data-wp-strategy="defer" defer id="classicnav-js"', 1)


os.makedirs(OUT, exist_ok=True)
for design, path in (('now', '/'), ('a', '/'), ('b', '/'), ('a', '/museum/'), ('b', '/museum/')):
    open(f'{OUT}/{design}-{pages[path]}.html', 'w').write(convert(fetch(path, design), design))

if not SMALL:
    # بقیه‌ی صفحه‌ها یک پوسته دارند و متن هر کدام از pages.json می‌آید.
    def body(row):
        path, name = row
        if name in ('home', 'museum'):
            return None
        text = web.get(SITE + path, params={'cn_home': 'b'})
        if text.status_code != 200:
            return None
        text = convert(text.text, '@')
        end = text.index('</main>') + 7
        return name, dict(t=html.unescape(re.search('<title>(.*?)</title>', text)[1]), c=re.search('<body class="([^"]*)"', text)[1], k=re.search('data-page="([^"]*)"', text)[1], m=text[text.index('<main'):end], e=re.sub(r'<script.*?</script>', '', text[end:text.index('</body>')], flags=re.S), s=(re.search(r'"seen":"([^"]*)"', text) or ['', ''])[1], x=''.join(re.findall(r'<style id="wp-block-.*?</style>', text, re.S)))
    with ThreadPoolExecutor(4) as pool:
        made = dict(filter(None, pool.map(body, pages.items())))
    ends = sorted({v['e'] for v in made.values()})
    for v in made.values():
        v['e'] = ends.index(v['e'])
    json.dump({'ends': ends, 'pages': made}, open(f'{OUT}/pages.json', 'w'), ensure_ascii=False, separators=(',', ':'))
    shell = convert(fetch('/about/', 'b'), 'b')
    shell = re.sub(r'<main.*</main>.*?(?=<script)', '<main id="main-content" tabindex="-1" style="min-height:100vh"></main>', shell, count=1, flags=re.S)
    shell = re.sub(r'<script defer src="shim.js"></script>\s*<script[^>]*id="classicnav-js"[^>]*></script>', '<script defer src="shim.js" data-shell></script>', shell)
    open(f'{OUT}/page.html', 'w').write(shell)

items = {}
def item(row):
    code, _, words = row
    items[code] = {'words': words}
    for key, extra in (('row', {}), ('recent', {'recent': 1})):
        text = web.get(SITE + '/', params={'wc-ajax': 'cn_items', 'ids': code, **extra}).json()['html']
        items[code][key] = convert(text, '@')
with ThreadPoolExecutor(4) as pool:
    list(pool.map(item, products))
json.dump({r[0]: items[r[0]] for r in products}, open(f'{OUT}/items.json', 'w'), ensure_ascii=False, separators=(',', ':'))

# فایل‌هایی که جاوااسکریپت خودش می‌خواند و فایل‌های داخل CSS
for folder in ('coin-scene', 'coin'):
    for name in os.listdir(f'{WP}{THEME}assets/{folder}'):
        files.add((f'{THEME}assets/{folder}/{name}', f't/assets/{folder}/{name}'))
for path, short in list(files):
    if short.endswith('.css'):
        for ref in re.findall(r'url\(["\']?([^"\')]+)', open(WP + path).read()):
            if not ref.startswith(('data:', 'http', '#')) and 'note-955555' not in ref:  # این یکی در CSS قدیمی مانده و جایی به کار نمی‌رود
                files.add(tuple(os.path.normpath(os.path.join(os.path.dirname(p), ref.split('?')[0])) for p in (path, short)))
for path, short in files:
    if os.path.isfile(WP + path):
        os.makedirs(os.path.dirname(f'{OUT}/{short}'), exist_ok=True)
        shutil.copyfile(WP + path, f'{OUT}/{short}')
    else:
        print('پیدا نشد', path)
shutil.copyfile(f'{HERE}/shim.js', f'{OUT}/shim.js')
if not SMALL:
    for name in ('index.html', 'data.js'):
        shutil.copyfile(f'{HERE}/{name}', f'{OUT}/{name}')
total = [os.path.join(d, f) for d, _, fs in os.walk(OUT) for f in fs]
print(len(total), 'فایل', round(sum(map(os.path.getsize, total)) / 1e6, 1), 'مگابایت')
