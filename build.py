"""Construiește index.html (bibliotecile din vendor/ inserate în src/app.html, un singur fișier)
și sw.js (service worker care păstrează aplicația pe dispozitiv, ca să se deschidă și fără internet)."""
import hashlib, json
from pathlib import Path
root = Path(__file__).parent
s = (root / "src/app.html").read_text(encoding="utf-8")
z = (root / "vendor/zxing-library-0.21.3.min.js").read_text(encoding="utf-8")
x = (root / "vendor/xlsx-0.18.5.full.min.js").read_text(encoding="utf-8")
s = s.replace("<script>/*ZXING*/</script>", "<script>" + z + "</script>", 1)
s = s.replace("<script>/*XLSX*/</script>", "<script>" + x + "</script>", 1)
assert "/*ZXING*/" not in s and "/*XLSX*/" not in s
(root / "index.html").write_text(s, encoding="utf-8")
print("index.html", len(s), "bytes")

# Fișierele păstrate offline. Versiunea = amprenta conținutului lor: orice modificare publicată produce un sw.js nou.
files = ["index.html", "config.js", "manifest.webmanifest", "vendor/supabase-js-2.118.0.min.js",
         "icons/icon-192.png", "icons/icon-512.png", "icons/apple-touch-icon.png"]
h = hashlib.sha256()
for f in files:
    h.update(f.encode()); h.update((root / f).read_bytes())
sw = (root / "src/sw.js").read_text(encoding="utf-8")
sw = sw.replace("__VERSION__", h.hexdigest()[:12]).replace("__FILES__", json.dumps(["./" + f for f in files]))
(root / "sw.js").write_text(sw, encoding="utf-8")
print("sw.js versiunea", h.hexdigest()[:12])
