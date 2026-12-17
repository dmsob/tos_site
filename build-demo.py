"""Build a static, non-submitting preview using Python 3 and the PHP CLI."""
from pathlib import Path
from urllib.parse import quote
from shutil import copyfile
import os
import subprocess
import re

os.chdir(Path(__file__).resolve().parent)
dest = Path('docs')
(dest / 'assets').mkdir(exist_ok=True,parents=True)
for asset in ['tos.png','bird.svg','logo.svg','home.svg','wave.svg','shield.svg','house.webp','pin.webp','office.svg','manrope.ttf','OFL.txt']:
    copyfile(Path('public/assets')/asset, dest/'assets'/asset)
copyfile('public/style.css',dest/'style.css')
copyfile('public/demo.js',dest/'demo.js')
(dest/'.nojekyll').touch()

def write(name,html):
    html=html.replace('<meta charset="utf-8">','<meta charset="utf-8"><meta name="robots" content="noindex,nofollow">')
    (dest/name).write_text(html,encoding='utf-8')

compare = Path('compare.html').read_text().replace('public/assets/','assets/')
compare = compare.replace('А.html','a.html').replace('Б.html','b.html')
write('index.html',compare)
js = Path('public/app.js').read_text()
start = js.index('    const response = await fetch')
end = js.index('    if (!response.ok')
js = js[:start] + '    const response = {ok:true};\n    const data = {demo:true,ok:true};\n' + js[end:]
(dest/'app.js').write_text(js, encoding='utf-8')
(dest/'coverage').mkdir(exist_ok=True)
for asset in Path('public/coverage').iterdir():
    if asset.suffix in ('.js','.css','.txt','.md'):
        copyfile(asset,dest/'coverage'/asset.name)
(dest/'gigabit').mkdir(exist_ok=True)
for asset in ['banner.css','light.svg']:
    copyfile(Path('public/gigabit')/asset, dest/'gigabit'/asset)
(dest/'story').mkdir(exist_ok=True)
for asset in ['story.css','home.webp','volga.webp','river.svg']:
    copyfile(Path('public/story')/asset, dest/'story'/asset)
for v in ['a','b','c','d','e']:
    php = os.getenv('PHP_BIN','php')
    html = subprocess.check_output([php,'-r',f'$_GET["v"]="{v}"; require "public/index.php";']).decode()
    if 'Демо-режим' not in html:
        raise RuntimeError('Build only from a clean checkout without a live config.php.')
    html=html.replace('action="request.php"','action="#" onsubmit="return false"')
    html=html.replace('<head>',"""<head>
<meta http-equiv="Content-Security-Policy" content="form-action 'none'; connect-src 'none'">""")
    for file, title in [('consent','Согласие на обработку персональных данных'),('privacy','Политика обработки персональных данных')]:
        html=html.replace('assets/'+file+'.pdf','https://tltopticstroy.ru/'+quote(title)+'.pdf')
    if v=='c':
        html = re.sub(r'<title>.*?</title>', '<title>Карта покрытия в Тольятти — ТольяттиОптикСтрой</title>',html)
    write(v+'.html',html)
