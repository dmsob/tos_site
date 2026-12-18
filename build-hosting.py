"""Create the hosting ZIP from a fixed list. Never include runtime config, queues or demo tools."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

root = Path(__file__).resolve().parent
package = root / 'dist/tos-hosting.zip'
package.parent.mkdir(exist_ok=True)
files = {
    '': 'HOSTING.md config.example.php plans.php icons.php reviews.php store.php json-store.php sqlite-store.php mailer.php max.php billing.php check.php inbox.pq',
    'lib': 'LICENSE Exception.php PHPMailer.php SMTP.php',
    'public': 'index.php request.php app.js style.css',
    'public/assets': 'consent.pdf privacy.pdf office.svg house.webp bird.svg tos.png manrope.ttf OFL.txt',
    'public/gigabit': 'banner.php banner.css light.svg',
    'public/story': 'signal.php terrace.php local.php story.css home.webp volga.webp river.svg',
}
with ZipFile(package, 'w') as output:
    private = ZipInfo('private/')
    private.external_attr = (0o40700 << 16) | 0x10
    output.writestr(private, b'')
    for folder, names in files.items():
        for name in names.split():
            path = Path(folder, name)
            entry = ZipInfo(path.as_posix())
            entry.external_attr = 0o100644 << 16
            output.writestr(entry, (root / path).read_bytes(), compress_type=ZIP_DEFLATED)
print(package)
