from pathlib import Path
import re
import urllib.request

root = Path(__file__).parent / 'fonts'
css = (root / 'google.css').read_text(encoding='utf-8')
urls = sorted(set(re.findall(r'url\((https://fonts\.gstatic\.com/[^)]+\.woff2)\)', css)))
for url in urls:
    name = url.rsplit('/', 1)[-1]
    target = root / name
    if not target.exists():
        req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
        with urllib.request.urlopen(req, timeout=30) as response:
            target.write_bytes(response.read())
    css = css.replace(url, name)
(root / 'brand-fonts.css').write_text(css, encoding='utf-8')
print('downloaded', len(urls), 'font files')
