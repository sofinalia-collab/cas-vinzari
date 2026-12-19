// Service worker: păstrează aplicația pe dispozitiv ca să se deschidă și fără internet.
// VERSION se completează de build.py din conținutul fișierelor; o versiune nouă publicată se instalează singură.
const VERSION = "a4706d909e34";
const CACHE = "casa-" + VERSION;
const FILES = ["./index.html", "./config.js", "./manifest.webmanifest", "./vendor/supabase-js-2.118.0.min.js", "./icons/icon-192.png", "./icons/icon-512.png", "./icons/apple-touch-icon.png"];

self.addEventListener("install", e => {
  e.waitUntil(caches.open(CACHE)
    .then(c => c.addAll(FILES.map(f => new Request(f, {cache: "reload"}))))
    .then(() => self.skipWaiting()));
});

self.addEventListener("activate", e => {
  e.waitUntil(caches.keys()
    .then(keys => Promise.all(keys.filter(k => k.startsWith("casa-") && k !== CACHE).map(k => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener("fetch", e => {
  const req = e.request;
  if (req.method !== "GET") return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;            // Supabase și alte servere: direct prin rețea
  if (req.mode === "navigate"){                           // orice deschidere a aplicației, și cu ?b=... (bon)
    e.respondWith(caches.open(CACHE).then(c => c.match("./index.html"))
      .then(r => r || fetch(req)));
    return;
  }
  e.respondWith(caches.open(CACHE).then(c => c.match(req, {ignoreSearch: true}))
    .then(r => r || fetch(req)));
});
