"""Construiește în casa/upload/ fișierele de încărcat pe casa.sofinalia.md (toate în rădăcina subdomeniului, fără subfoldere).
index.php = intrarea comună (auth.php) + aplicația din src/vanzari.html.
vanzari_sw.js primește o versiune calculată din conținutul fișierelor: orice modificare produce un service worker nou,
iar telefoanele iau singure versiunea nouă. Rulează după orice modificare: python3 casa/build.py"""
import hashlib, json, re, shutil
from pathlib import Path
root = Path(__file__).parent
src, out = root / "src", root / "upload"
if out.exists(): shutil.rmtree(out)
out.mkdir()

app = (src / "vanzari.html").read_text(encoding="utf-8")
assert "<?" not in app
php = ("<?php require __DIR__ . '/auth.php';\n"
       "// index.php - aplicația de vânzări (sursa: casa/src/vanzari.html în repository; nu se editează aici).\n"
       "header('X-Casa-App: 1');            // vanzari_sw.js salvează pentru lucrul offline doar paginile cu acest antet\n"
       "header('Cache-Control: no-cache');\n"
       "?>\n") + app
(out / "index.php").write_text(php, encoding="utf-8")

for f in ["auth.php", "vanzari_api.php", "vanzari_preturi.php", "utilizatori.php", "bon.html", "vanzari_manifest.json",
          "vanzari_icon192.png", "vanzari_icon512.png", "vanzari_apple.png"]:
    shutil.copyfile(src / f, out / f)

cdn = re.findall(r'<script src="(https://cdn\.jsdelivr\.net/[^"]+)"', app)
h = hashlib.sha256()
for f in sorted(out.iterdir()):
    h.update(f.name.encode()); h.update(f.read_bytes())
h.update((src / "vanzari_sw.js").read_bytes())
sw = (src / "vanzari_sw.js").read_text(encoding="utf-8").replace("__VERSION__", h.hexdigest()[:12]).replace("__CDN__", json.dumps(cdn))
(out / "vanzari_sw.js").write_text(sw, encoding="utf-8")

for f in sorted(out.iterdir()):
    assert re.fullmatch(r"[A-Za-z0-9][A-Za-z0-9_.-]*\.(html|php|js|json|png)", f.name) and f.stat().st_size < 5 * 1024 * 1024, f
    print(f"{f.name:24} {f.stat().st_size:>8} B")
print("versiunea", h.hexdigest()[:12])
