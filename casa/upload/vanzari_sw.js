// vanzari_sw.js - păstrează aplicația de vânzări pe dispozitiv, ca să se deschidă și fără internet.
// Aplicația e pagina principală (index.php, deschisă ca https://casa.sofinalia.md/). Service worker-ul răspunde doar
// pentru pagina principală și fișierele aplicației; celelalte pagini casa trec direct la server, neatinse.
// - pagina principală: întâi rețeaua (ca să se vadă intrarea și versiunea nouă), iar fără rețea copia salvată.
//   Se salvează doar pagina aplicației (antetul X-Casa-App: 1), niciodată formularul de intrare.
// - vanzari_api.php: mereu direct la server, nimic nu se salvează aici (coada de vânzări e în aplicație).
// - iconițe, manifest, bibliotecile de pe cdn.jsdelivr.net: din copia salvată.
// VERSION se completează de build.py; o versiune nouă se instalează singură.
const VERSION = "26b79aff7cc5";
const CACHE = "vanzari-" + VERSION;
const APP = new URL("index.php", self.registration.scope).href;
const ROOT = new URL("./", self.registration.scope).pathname;
const isAppPage = url => url.pathname === ROOT || url.pathname === ROOT + "index.php";
// Înregistrarea veche (când aplicația era vanzari.php, scope /vanzari) se scoate singură.
if (!self.registration.scope.endsWith("/")) self.registration.unregister();
const STATIC = ["vanzari_manifest.json", "vanzari_icon192.png", "vanzari_icon512.png", "vanzari_apple.png"].map(f => new URL(f, self.registration.scope).href);
const CDN = ["https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js", "https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"];
const isApp = r => r && r.ok && r.headers.get("X-Casa-App") === "1";

self.addEventListener("install", e => {
  e.waitUntil((async () => {
    const c = await caches.open(CACHE);
    await c.addAll(STATIC.map(u => new Request(u, {cache: "reload"})));
    await c.addAll(CDN.map(u => new Request(u, {mode: "cors"})));
    try{
      const r = await fetch(APP, {credentials: "include", cache: "reload"});
      if (isApp(r)) await c.put(APP, r);
    }catch(err){}
    if (!await c.match(APP)){   // fără rețea acum: păstrăm aplicația din versiunea anterioară
      for (const k of await caches.keys()){
        if (!k.startsWith("vanzari-") || k === CACHE) continue;
        const old = await (await caches.open(k)).match(APP);
        if (old){ await c.put(APP, old); break; }
      }
    }
    await self.skipWaiting();
  })());
});

self.addEventListener("activate", e => {
  e.waitUntil(caches.keys()
    .then(keys => Promise.all(keys.filter(k => k.startsWith("vanzari-") && k !== CACHE).map(k => caches.delete(k))))
    .then(() => self.clients.claim()));
});

const timeout = ms => new Promise(res => setTimeout(() => res(null), ms));
const offlinePage = () => new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font:16px system-ui;padding:24px">Aplicația nu e salvată încă pe acest dispozitiv. Deschide-o o dată cu internet.</body>', {headers: {"Content-Type": "text/html; charset=utf-8"}});

self.addEventListener("fetch", e => {
  const req = e.request;
  if (req.method !== "GET") return;
  const url = new URL(req.url);
  if (url.origin === location.origin && url.pathname.endsWith("/vanzari_api.php")) return;
  if (req.mode === "navigate" && url.origin === location.origin && isAppPage(url)){
    const net = fetch(req).then(async r => {
      if (isApp(r)) await (await caches.open(CACHE)).put(APP, r.clone());
      return r;
    }).catch(() => null);
    e.waitUntil(net);
    e.respondWith((async () => {
      const r = await Promise.race([net, timeout(6000)]);   // internet slab: după 6 secunde se deschide copia salvată
      if (r && r.status < 500) return r;
      return (await caches.match(APP)) || r || (await net) || offlinePage();
    })());
    return;
  }
  if (CDN.includes(req.url) || STATIC.includes(url.origin + url.pathname)){
    e.respondWith(caches.match(req, {ignoreSearch: true}).then(r => r || fetch(req)));
  }
});
