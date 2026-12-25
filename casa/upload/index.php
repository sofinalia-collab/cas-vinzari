<?php require __DIR__ . '/auth.php';
// index.php - aplicația de vânzări (sursa: casa/src/vanzari.html în repository; nu se editează aici).
header('X-Casa-App: 1');            // vanzari_sw.js salvează pentru lucrul offline doar paginile cu acest antet
header('Cache-Control: no-cache');
?>
<!doctype html>
<html lang="ro">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1f6f5c">
<link rel="manifest" href="vanzari_manifest.json">
<link rel="icon" href="vanzari_icon192.png">
<link rel="apple-touch-icon" href="vanzari_apple.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Vânzări">
<title>Casa de vânzări</title>
<style>
:root{--bg:#f5f6f4;--card:#fff;--ink:#1d2421;--muted:#6b7570;--line:#e2e5e1;--acc:#1f6f5c;--acc2:#e8f3ef;--warn:#b4462f;--warnbg:#fbece8}
@media (prefers-color-scheme:dark){:root{--bg:#121614;--card:#1b201e;--ink:#e8ece9;--muted:#9aa49f;--line:#2c3330;--acc:#4fb394;--acc2:#1d2d27;--warn:#ef8a74;--warnbg:#3a211b}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
header{position:sticky;top:0;z-index:5;background:var(--acc);color:#fff;padding:10px 16px;display:flex;align-items:center;gap:12px}
header .b{padding:6px 10px;font-size:14px;background:rgba(255,255,255,.18)}
#user-box{color:#fff;font-size:14px}
#user-box a.b{color:#fff;text-decoration:none}
.pr-name{font-size:22px;font-weight:700;margin-bottom:4px}
.pr-price{font-size:40px;font-weight:800;color:var(--acc);margin-top:10px}
.pr-old{font-size:18px;color:var(--muted)}
.sites{margin-top:16px;border-top:1px solid var(--line);padding-top:12px;text-align:left}
.sites h3{font-size:15px;margin:0 0 8px;color:var(--muted);font-weight:600}
.site{display:flex;justify-content:space-between;align-items:baseline;gap:10px;padding:8px 0;border-bottom:1px dashed var(--line)}
.site:last-child{border-bottom:0}
.site .sn{font-weight:600}
.site .sp{font-size:22px;font-weight:800;white-space:nowrap}
.site .ss{font-size:13px}
.site .no{color:var(--warn)}
header h1{font-size:18px;margin:0;flex:1}
.badge{font-size:12px;background:rgba(255,255,255,.2);padding:2px 8px;border-radius:99px}
nav{display:flex;background:var(--card);border-bottom:1px solid var(--line)}
nav button{flex:1;border:0;background:none;padding:12px 4px;font:inherit;color:var(--muted);border-bottom:3px solid transparent;cursor:pointer}
nav button.on{color:var(--acc);border-bottom-color:var(--acc);font-weight:600}
main{max-width:980px;margin:0 auto;padding:16px}
.grid{display:grid;gap:16px}
@media (min-width:860px){.grid{grid-template-columns:1.1fr .9fr}}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:14px}
.card h2{font-size:15px;margin:0 0 10px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.row{display:flex;gap:8px;align-items:center}
input,select{font:inherit;padding:10px 12px;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--ink);width:100%;min-width:0}
input:focus{outline:2px solid var(--acc);outline-offset:-1px}
button.b{font:inherit;border:0;border-radius:8px;padding:10px 14px;background:var(--acc);color:#fff;cursor:pointer;white-space:nowrap}
button.b.ghost{background:var(--acc2);color:var(--acc)}
button.b.red{background:var(--warnbg);color:var(--warn)}
button.b:disabled{opacity:.45;cursor:default}
.paybtns{display:flex;gap:8px;flex:1}
.pay-opt{flex:1;font:inherit;font-size:16px;font-weight:600;padding:12px 8px;border-radius:8px;border:2px solid var(--line);background:var(--bg);color:var(--ink);cursor:pointer}
.pay-opt.on{border-color:var(--acc);background:var(--acc);color:#fff}
.mix{display:flex;flex-wrap:wrap;gap:8px 16px;align-items:center;justify-content:space-between;margin-bottom:10px;padding:10px 12px;border-radius:8px;background:var(--acc2)}
.mix label{display:flex;gap:8px;align-items:center;font-weight:600}
.mix input{width:110px;font:inherit;font-size:18px;padding:8px 10px;border:2px solid var(--acc);border-radius:8px;background:var(--card);color:var(--ink);text-align:right}
.mix b{font-size:18px}
.big{font-size:18px;padding:14px 18px;width:100%}
#video-wrap{position:relative;margin-top:10px;display:none;border-radius:10px;overflow:hidden;background:#000}
#video-wrap.on{display:block}
#video{width:100%;max-height:300px;object-fit:cover;display:block}
#video-wrap::after{content:"";position:absolute;left:10%;right:10%;top:50%;height:2px;background:#ff4d4d;box-shadow:0 0 8px #ff4d4d}
.msg{margin-top:10px;padding:10px 12px;border-radius:8px;font-size:14px;display:none}
.msg.ok{display:block;background:var(--acc2);color:var(--acc)}
.msg.err{display:block;background:var(--warnbg);color:var(--warn)}
table{width:100%;border-collapse:collapse;font-size:15px}
th{text-align:left;font-weight:600;color:var(--muted);font-size:13px;padding:6px 4px;border-bottom:1px solid var(--line)}
td{padding:8px 4px;border-bottom:1px solid var(--line);vertical-align:middle}
td.n,th.n{text-align:right;white-space:nowrap}
.qty{display:inline-flex;align-items:center;gap:4px}
.qty button{width:30px;height:30px;border-radius:6px;border:1px solid var(--line);background:var(--bg);color:var(--ink);font-size:16px;cursor:pointer}
.sums{margin-top:12px;font-size:15px;color:var(--muted)}
.sums div{display:flex;justify-content:space-between;padding:2px 0}
.total{display:flex;justify-content:space-between;font-size:22px;font-weight:700;margin:14px 0 10px}
.muted{color:var(--muted);font-size:13px}
.empty{color:var(--muted);text-align:center;padding:24px 0}
.tag{font-size:11px;padding:1px 6px;border-radius:4px;background:var(--warnbg);color:var(--warn);margin-left:6px;vertical-align:middle}
.hidden{display:none!important}
.modal{position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:20;display:flex;align-items:flex-start;justify-content:center;padding:24px 16px;overflow:auto}
.modal-box{background:var(--card);color:var(--ink);border-radius:12px;padding:18px;width:100%;max-width:380px;box-shadow:0 10px 40px rgba(0,0,0,.3)}
.held-it{border:1px solid var(--line);border-radius:8px;padding:10px;margin-bottom:8px}
.held-it .hd{display:flex;justify-content:space-between;gap:8px;font-weight:600}
.rc{font-family:ui-monospace,"Cascadia Mono",Consolas,monospace;font-size:14px}
.rc h3{text-align:center;margin:0 0 2px;font-size:16px}
.rc .c{text-align:center;color:var(--muted);font-size:12px}
.rc hr{border:0;border-top:1px dashed var(--muted);margin:10px 0}
.rc .it{margin:8px 0}
.rc .ln{display:flex;justify-content:space-between;gap:10px}
.rc .sub{color:var(--muted);font-size:12px}
.rc .tot{font-weight:700;font-size:17px}
/* Tipărire pe rolă de 58 mm (TP-POS58): zona tipăribilă e 48 mm. margin:0 scoate și antetul/subsolul adăugat de Chrome.
   Bonul are cel mult 48 mm și stă centrat, deci iese întreg și dacă driverul declară hârtia de 48 mm, și dacă o declară de 58 mm. */
@page{margin:0}
/* produse rapide */
.q-box{max-width:900px;display:flex;flex-direction:column;max-height:calc(100dvh - 32px);padding:14px}
#quick-modal{padding:16px 10px}
.q-list{overflow-y:auto;flex:1;min-height:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;align-content:start;padding:2px}
.q-it{position:relative;display:flex}
.q-tile{font:inherit;color:inherit;text-align:left;width:100%;display:flex;flex-direction:column;border:2px solid var(--line);border-radius:12px;background:var(--card);padding:0;overflow:hidden;cursor:pointer;touch-action:manipulation}
.q-tile.on{border-color:var(--acc)}
.q-tile:active{background:var(--acc2)}
.q-ph{position:relative;display:flex;align-items:center;justify-content:center;width:100%;aspect-ratio:1;background:#fff;color:#8a948f;font-size:28px;font-weight:700}
.q-ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#fff}
.q-nm{padding:6px 8px 0;font-size:13px;line-height:1.25;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.q-pr{padding:4px 8px 8px;margin-top:auto;font-weight:700;font-size:16px}
.q-n{position:absolute;top:6px;right:6px;min-width:30px;height:30px;padding:0 8px;border-radius:99px;background:var(--acc);color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center;pointer-events:none}
.pq{display:flex;gap:6px;align-items:center;margin-top:6px}
.pq button{font:inherit;font-size:13px;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--ink);cursor:pointer;min-height:40px;padding:4px 8px;white-space:nowrap}
.pq button.on{border-color:var(--acc);background:var(--acc);color:#fff}
.pq .pq-ph{width:40px;padding:0;overflow:hidden;position:relative;font-size:17px;flex:none}
.pq .pq-ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;background:#fff}
.q-foot{margin-top:10px}
/* reducerea unui produs (fila Produse) */
.d-btn{font:inherit;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--ink);cursor:pointer;min-height:40px;min-width:56px;padding:4px 8px;white-space:nowrap}
.d-btn.on{border-color:var(--acc);color:var(--acc);font-weight:700}
.d-quick{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:10px 0}
@media (max-width:640px){.q-list{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media print{
  html,body{background:#fff;margin:0;padding:0;min-height:0}
  body>*:not(#receipt-modal),.no-print{display:none!important}
  #receipt-modal{position:static;display:block;overflow:visible;background:none;padding:0}
  .modal-box{display:block;box-sizing:border-box;width:100%;max-width:48mm;margin:0 auto;padding:1mm 1mm 4mm;border-radius:0;box-shadow:none;background:#fff}
  .rc{font-family:Arial,"Liberation Sans",sans-serif;font-size:12px;line-height:1.25;color:#000;font-variant-numeric:tabular-nums}
  .rc,.rc *{overflow-wrap:anywhere}
  .rc h3{font-size:14px}
  .rc .c,.rc .sub{color:#000;font-size:11px}
  .rc hr{border-top-color:#000;margin:5px 0}
  .rc .it{margin:5px 0;break-inside:avoid}
  .rc .ln{gap:6px;break-inside:avoid}
  .rc .ln>span:last-child{white-space:nowrap;flex:none}
  .rc .tot{font-size:16px}
}
body.shared-view header,body.shared-view nav,body.shared-view main{display:none}
body.shared-view .modal{position:static;background:none}
tr.deleted td{color:var(--muted);text-decoration:line-through}
tr.deleted td:last-child{text-decoration:none}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px}
.kpis div{background:var(--bg);border-radius:8px;padding:10px}
.kpis b{display:block;font-size:20px}
.kpis span{font-size:12px;color:var(--muted)}
#days-body tr{cursor:pointer}
#days-body tr:hover{background:var(--acc2)}
.scroll{overflow-x:auto}
.pr-sub{display:none}
/* pe telefon: articolul și codul stau sub denumire, ca prețul, reducerea și prețul final să încapă în ecran */
@media (max-width:640px){.prod-t .pr-id{display:none}.prod-t .pr-sub{display:block;font-size:13px}.prod-t th,.prod-t td{padding-left:4px;padding-right:4px}header{flex-wrap:wrap}}
.found{margin-top:10px}
.found div{padding:10px;border:1px solid var(--line);border-radius:8px;margin-top:6px;cursor:pointer}
.found div:hover{background:var(--acc2)}
</style>
</head>
<body>
<header><h1>Casa de vânzări</h1><span class="badge" id="mode-badge">casa.sofinalia.md</span><span class="badge" id="sync-badge"></span><span id="user-box" class="row" style="gap:8px"></span></header>
<nav>
  <button data-tab="price">Preț</button>
  <button data-tab="sell" data-auth="1">Vânzare</button>
  <button data-tab="products" data-auth="1">Produse</button>
  <button data-tab="report" data-auth="1">Raport</button>
  <button data-tab="history" data-auth="1">Istoric</button>
</nav>
<main>

<!-- VERIFICARE PREȚ (fără login) -->
<section id="tab-price" class="grid hidden">
  <div id="price-slot"></div>
  <div class="card">
    <h2>Preț</h2>
    <div id="price-result" class="empty">Scanează un produs ca să vezi denumirea, articolul și prețul.</div>
    <div class="muted" id="cat-info" style="margin-top:10px"></div>
  </div>
</section>

<!-- SESIUNE EXPIRATĂ (intrarea se face pe pagina comună de autentificare) -->
<section id="tab-login" class="hidden">
  <div class="card" style="max-width:460px;margin:0 auto">
    <h2>Intră din nou</h2>
    <p id="login-why">Sesiunea a expirat sau nu ești conectat.</p>
    <p class="muted">Vânzările făcute între timp rămân salvate pe acest dispozitiv și se trimit după intrare.</p>
    <button class="b big" type="button" id="relogin-btn">Intră</button>
  </div>
</section>

<!-- VÂNZARE -->
<section id="tab-sell" class="grid hidden">
  <div id="sell-slot">
  <div class="card" id="scan-card">
    <h2 id="scan-title">Scanează produsul</h2>
    <form id="scan-form" class="row" autocomplete="off">
      <input id="scan-input" inputmode="numeric" placeholder="Cod de bare sau nume (scanerul USB scrie aici)" autofocus>
      <button class="b" type="submit" id="scan-btn">Adaugă</button>
    </form>
    <div class="row" style="margin-top:10px;flex-wrap:wrap">
      <button class="b ghost" id="cam-btn" type="button" style="flex:1">📷 Scanează cu camera</button>
      <button class="b" id="quick-btn" type="button" style="flex:1">⚡ Produse rapide</button>
    </div>
    <div id="video-wrap"><video id="video" playsinline muted></video></div>
    <details id="keylog-box" style="margin-top:10px"><summary class="muted" style="cursor:pointer">Test scaner: arată tastele primite</summary>
      <div class="muted" style="margin:6px 0">Scanează un produs și vezi ce trimite scanerul. Tastele speciale (ex. Alt+F5 pentru 1C) sunt ignorate automat.</div>
      <pre id="keylog" style="white-space:pre-wrap;font-size:12px;background:var(--bg);padding:8px;border-radius:8px;max-height:160px;overflow:auto;margin:0"></pre>
    </details>
    <div id="scan-msg" class="msg"></div>
    <div id="search-results" class="found"></div>
  </div>
  </div>

  <div class="card">
    <h2>Coș</h2>
    <div class="scroll"><table>
      <thead><tr><th>Produs</th><th class="n">Cant.</th><th class="n">Sumă</th><th></th></tr></thead>
      <tbody id="cart-body"></tbody>
    </table></div>
    <div id="cart-empty" class="empty">Coșul este gol. Scanează un produs.</div>
    <div class="sums">
      <div><span>Sumă fără reducere</span><span id="cart-gross">0,00</span></div>
      <div><span>Reducere</span><span id="cart-disc">0,00</span></div>
    </div>
    <div class="total"><span>Sumă cu reducere</span><span id="cart-total">0,00</span></div>
    <div class="row" style="margin-bottom:10px">
      <input type="hidden" id="pay-method" value="numerar">
      <div class="paybtns" role="group" aria-label="Metoda de plată">
        <button type="button" class="pay-opt on" data-pay="numerar" aria-pressed="true">💵 Numerar</button>
        <button type="button" class="pay-opt" data-pay="card" aria-pressed="false">💳 Card</button>
        <button type="button" class="pay-opt" data-pay="mixt" aria-pressed="false">💵+💳 Mixt</button>
      </div>
    </div>
    <div id="mix-box" class="mix hidden">
      <label>Numerar primit <input id="mix-cash" type="text" inputmode="decimal" autocomplete="off" placeholder="0,00"></label>
      <div>Pe card: <b id="mix-card">—</b></div>
    </div>
    <div class="row" style="margin-bottom:10px">
      <button class="b ghost" id="cart-hold" type="button" style="flex:1" disabled>⏸ Amână coșul</button>
      <button class="b ghost" id="held-open" type="button" style="flex:1" disabled>📋 Amânate (<span id="held-count">0</span>)</button>
    </div>
    <div class="row">
      <button class="b red" id="cart-clear" type="button">Golește</button>
      <button class="b big" id="cart-pay" type="button" disabled>Încasează</button>
    </div>
  </div>
</section>

<!-- PRODUSE -->
<section id="tab-products" class="hidden">
  <!-- doar administratorul (renderUser); serverul verifică și el rolul la products_load / product_delete -->
  <div class="card hidden" id="prod-admin" style="margin-bottom:16px">
    <h2>Adaugă produs</h2>
    <form id="prod-form" class="grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px">
      <input id="p-sku" placeholder="Articol">
      <input id="p-code" placeholder="Cod de bare" required>
      <input id="p-name" placeholder="Denumire" required>
      <input id="p-price" placeholder="Preț" type="number" step="0.01" min="0" required>
      <input id="p-disc" placeholder="Reducere %" type="number" step="0.01" min="0" max="100">
      <button class="b" type="submit">Salvează</button>
    </form>
    <p class="muted">Import nomenclator din <b>Excel (.xlsx, .xls)</b> sau CSV, prima foaie. Coloane: <b>Articol, Denumire, Cod de bare, Preț, Reducere (%)</b>. Se recunosc după antet (și în rusă: Артикул, Наименование, Штрихкод, Цена, Скидка), în orice ordine. Fără antet se ia ordinea de mai sus. Un cod care există deja se actualizează. Dacă la un produs Reducerea e goală în fișier, rămâne cea pusă în aplicație; <b>0</b> o scoate.</p>
    <p class="muted hidden" id="central-note"><b>Baza comună:</b> nomenclatorul încărcat aici ajunge pe toate telefoanele și calculatoarele (la pornire, la fiecare 5 minute sau la „Reîncarcă”).</p>
    <div class="row" style="flex-wrap:wrap">
      <input type="file" id="csv-file" accept=".xlsx,.xls,.csv" style="flex:1;min-width:200px">
      <label class="muted" style="display:flex;gap:6px;align-items:center;white-space:nowrap"><input type="checkbox" id="csv-replace" checked style="width:auto"> Înlocuiește tot catalogul</label>
      <button class="b ghost" id="csv-export" type="button">Export produse CSV</button>
      <button class="b red" id="reset-demo" type="button">Repune datele de test</button>
    </div>
    <div id="prod-msg" class="msg"></div>
  </div>
  <div class="card">
    <h2>Lista de produse (<span id="prod-count">0</span>)</h2>
    <p class="muted hidden" id="quick-note" style="margin:0 0 10px"><b>⚡ Rapide</b> pune produsul în fereastra „Produse rapide” din Vânzare (acum: <span id="quick-count">0</span>). Pătratul de lângă el schimbă poza. Apasă pe valoarea din coloana <b>Reducere</b> ca să pui sau să schimbi reducerea.</p>
    <input type="file" id="prod-photo" accept="image/*" class="hidden">
    <div class="row" style="margin-bottom:8px">
      <input id="prod-filter" placeholder="Caută: denumire, articol sau cod de bare" style="flex:1;min-width:0">
      <button class="b ghost" id="cat-refresh" type="button">Reîncarcă</button>
    </div>
    <div class="scroll"><table class="prod-t">
      <thead><tr><th class="pr-id">Articol</th><th class="pr-id">Cod de bare</th><th>Denumire</th><th class="n">Preț</th><th class="n">Reducere</th><th class="n">Preț final</th><th></th></tr></thead>
      <tbody id="prod-body"></tbody>
    </table></div>
  </div>
</section>

<!-- RAPORT ZILNIC -->
<section id="tab-report" class="hidden">
  <div class="card" style="margin-bottom:16px">
    <h2>Raport de vânzări pe zi</h2>
    <div class="row" style="flex-wrap:wrap;margin-bottom:12px">
      <input type="date" id="rep-date" style="max-width:200px">
      <button class="b" id="rep-xlsx" type="button">Descarcă raportul Excel</button>
      <button class="b ghost" id="rep-mail" type="button">✉️ Trimite pe mail</button>
    </div>
    <div id="rep-msg" class="msg" role="status" style="margin-bottom:12px"></div>
    <div id="rep-kpi" class="kpis"></div>
    <div class="scroll" style="margin-top:12px"><table>
      <thead><tr><th>Articol</th><th>Cod de bare</th><th>Denumire</th><th class="n">Cant.</th><th class="n">Fără reducere</th><th class="n">Reducere</th><th class="n">Cu reducere</th></tr></thead>
      <tbody id="rep-body"></tbody>
    </table></div>
    <div id="rep-empty" class="empty">Nicio vânzare în ziua aleasă.</div>
  </div>
  <div class="card">
    <h2>Toate zilele</h2>
    <div class="scroll"><table>
      <thead><tr><th>Data</th><th class="n">Vânzări</th><th class="n">Fără reducere</th><th class="n">Reducere</th><th class="n">Cu reducere</th></tr></thead>
      <tbody id="days-body"></tbody>
    </table></div>
  </div>
</section>

<!-- ISTORIC -->
<section id="tab-history" class="hidden">
  <div class="card">
    <h2>Vânzări</h2>
    <div class="row" style="margin-bottom:10px;flex-wrap:wrap">
      <span id="hist-summary" style="flex:1"></span>
      <label class="muted" style="display:flex;gap:6px;align-items:center;white-space:nowrap"><input type="checkbox" id="show-deleted" style="width:auto"> Arată bonurile eliminate</label>
      <button class="b ghost" id="sales-export" type="button">Export vânzări CSV</button>
    </div>
    <div class="scroll"><table>
      <thead><tr><th>Nr.</th><th>Data</th><th>Produse</th><th>Plată</th><th class="n">Nr. produse</th><th class="n">Fără reducere</th><th class="n">Reducere</th><th class="n">Cu reducere</th><th></th></tr></thead>
      <tbody id="hist-body"></tbody>
    </table></div>
    <div id="hist-empty" class="empty">Nicio vânzare încă.</div>
  </div>
</section>
</main>

<!-- PRODUSE RAPIDE (înaintea ferestrei de confirmare, ca întrebarea să apară deasupra) -->
<div id="quick-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="quick-title">
  <div class="modal-box q-box">
    <h3 id="quick-title" style="margin:0 0 10px;font-size:20px">Produse rapide</h3>
    <div id="quick-msg" class="msg" role="status" style="margin:0 0 10px"></div>
    <div id="quick-list" class="q-list"></div>
    <div class="q-foot"><button class="b big" id="quick-close" type="button">Gata</button></div>
  </div>
</div>

<!-- REDUCEREA UNUI PRODUS -->
<div id="disc-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="disc-title">
  <form id="disc-form" class="modal-box" novalidate>
    <h3 id="disc-title" style="margin:0 0 6px;font-size:20px">Reducere</h3>
    <div id="disc-name" style="font-weight:600"></div>
    <div id="disc-sub" class="muted" style="margin-bottom:12px"></div>
    <label class="row"><input id="disc-input" inputmode="decimal" autocomplete="off" style="font-size:22px;text-align:right" aria-label="Reducere în procente"><b style="font-size:22px">%</b></label>
    <div class="d-quick"><button class="b ghost" type="button" data-d="0">Fără</button><button class="b ghost" type="button" data-d="5">5%</button><button class="b ghost" type="button" data-d="10">10%</button><button class="b ghost" type="button" data-d="15">15%</button><button class="b ghost" type="button" data-d="20">20%</button><button class="b ghost" type="button" data-d="25">25%</button><button class="b ghost" type="button" data-d="30">30%</button><button class="b ghost" type="button" data-d="50">50%</button></div>
    <div class="sums"><div><span>Preț</span><span id="disc-price"></span></div></div>
    <div class="total" style="margin:4px 0 10px"><span>Preț final</span><span id="disc-final"></span></div>
    <div id="disc-msg" class="msg" role="status" style="margin:0 0 10px"></div>
    <div class="row">
      <button class="b ghost" id="disc-no" type="button" style="flex:1">Renunță</button>
      <button class="b" id="disc-yes" type="submit" style="flex:1">Salvează</button>
    </div>
  </form>
</div>

<!-- CONFIRMARE -->
<div id="ask-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="ask-title">
  <div class="modal-box" style="max-width:360px">
    <h3 id="ask-title" style="margin:0 0 8px;font-size:20px"></h3>
    <div id="ask-text" style="margin-bottom:14px"></div>
    <div class="row">
      <button class="b ghost" id="ask-no" type="button" style="flex:1">Nu (Esc)</button>
      <button class="b" id="ask-yes" type="button" style="flex:1">Da (Enter)</button>
    </div>
  </div>
</div>

<!-- COȘURI AMÂNATE -->
<div id="held-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="held-title">
  <div class="modal-box" style="max-width:460px">
    <h3 id="held-title" style="margin:0 0 10px;font-size:20px">Coșuri amânate</h3>
    <div id="held-list"></div>
    <button class="b ghost" id="held-close" type="button" style="width:100%;margin-top:12px">Închide (Esc)</button>
  </div>
</div>

<!-- BON -->
<div id="receipt-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="rc-title">
  <div class="modal-box">
    <div id="receipt"></div>
    <div class="row no-print" style="margin-top:14px;flex-wrap:wrap">
      <button class="b" id="rc-share" type="button" style="flex:1 1 100%">📤 Trimite bonul (link)</button>
      <button class="b ghost" id="rc-print" type="button" style="flex:1">Tipărește</button>
      <button class="b ghost" id="rc-close" type="button" style="flex:1">Închide</button>
    </div>
    <div id="rc-link-box" class="no-print hidden" style="margin-top:10px">
      <div class="muted" style="margin-bottom:4px">Linkul a fost copiat. Îl poți lipi în Viber, Telegram sau SMS:</div>
      <input id="rc-link" readonly onclick="this.select()">
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js" integrity="sha384-BzBxP10ZE72aitqj5UMmUsbKFliP/DZqA8Wq+BNNhlIJDGoEd1tpkMYXOg9+n6sB" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js" integrity="sha384-vtjasyidUo0kW94K5MXDXntzOJpQgBKXmE7e2Ga4LG0skTTLeBi97eFAXsqewJjw" crossorigin="anonymous"></script>
<script>
"use strict";
// ---------- stocare locală (în prototip; în versiunea reală: server / 1C / Google Sheets) ----------
const store = {
  get(k, d){ try{ const v = localStorage.getItem(k); return v ? JSON.parse(v) : d; }catch(e){ return d; } },
  set(k, v){ try{ localStorage.setItem(k, JSON.stringify(v)); }catch(e){} }
};
// DATE DE TEST: coduri și prețuri inventate, NU sunt produse reale.
const DEMO = [
  {sku:"TEST-001", code:"2000000000015", name:"[TEST] Produs A", price:10.00,  disc:0},
  {sku:"TEST-002", code:"2000000000022", name:"[TEST] Produs B", price:25.50,  disc:10},
  {sku:"TEST-003", code:"2000000000039", name:"[TEST] Produs C", price:99.90,  disc:0},
  {sku:"TEST-004", code:"2000000000046", name:"[TEST] Produs D", price:4.75,   disc:0},
  {sku:"TEST-005", code:"2000000000053", name:"[TEST] Produs E", price:150.00, disc:25}
];
// Reducerea = procent (presupunere, de confirmat). Prețul final se rotunjește la 2 zecimale.
const finalPrice = p => Math.round(p.price * (100 - (p.disc || 0))) / 100;
// ---------- mod: server casa.sofinalia.md (vanzari_api.php) ----------
// Pagina se deschide doar după intrare (auth.php). Datele comune (nomenclator, vânzări) stau în baza serverului;
// pe dispozitiv rămân doar copia nomenclatorului, coada de vânzări netrimise și coșurile amânate.
const REMOTE = true;
const API = "vanzari_api.php";
let me = null;   // utilizatorul conectat: {id, name, login, role}
let products = store.get("pos.cache.products", []);
let sales = [];
let cart = [];
let currentTab = "sell";
const $ = s => document.querySelector(s);
const fmt = n => n.toLocaleString("ro-RO",{minimumFractionDigits:2,maximumFractionDigits:2});
const esc = s => String(s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const saveProducts = () => store.set("pos.cache.products", products);
const saveSales = () => {};
const isAdmin = () => !!(me && me.role === "admin");
const ROLE_RO = {admin:"administrator", user:"vânzător"};

// ---------- legătura cu serverul ----------
class ApiError extends Error { constructor(m, status){ super(m); this.status = status; } }
// status 0 = fără internet / server de negăsit; 401 = sesiune expirată; >= 500 = eroare pe server (se reîncearcă)
const isNetErr = e => !!e && (e.status === 0 || e.status === 401 || e.status >= 500);
let authLost = false;
async function api(action, body, timeoutMs){
  const opt = {method: body === undefined ? "GET" : "POST", credentials:"same-origin", cache:"no-store",
    headers:{"X-Requested-With":"XMLHttpRequest", "Accept":"application/json"}};
  if (body !== undefined){ opt.headers["Content-Type"] = "application/json"; opt.body = JSON.stringify(body); }
  const ctl = new AbortController(); const t = setTimeout(() => ctl.abort(), timeoutMs || 20000); opt.signal = ctl.signal;
  let r;
  try{ r = await fetch(API + "?a=" + encodeURIComponent(action), opt); }
  catch(e){ throw new ApiError("fără legătură cu serverul", 0); }
  finally{ clearTimeout(t); }
  if (r.status === 401){ onAuthLost(); throw new ApiError("sesiunea a expirat, intră din nou", 401); }
  let j = null; try{ j = await r.json(); }catch(e){}
  if (!r.ok || !j || !j.ok) throw new ApiError((j && j.error) || ("eroare pe server (" + r.status + ")"), r.status || 500);
  authLost = false;
  return j;
}
function onAuthLost(){ if (!authLost){ authLost = true; renderSync(); } }

async function loadProductsRemote(){
  const j = await api("products");
  products = j.products.map(p => ({code:p.code, sku:p.sku || "", name:p.name, price:+p.price, disc:+p.disc, quick:+p.quick || 0, photo:p.photo || ""}));
  saveProducts(); store.set("pos.cache.time", Date.now());
}
async function refreshCatalog(silent){
  let ok = true;
  try{ await loadProductsRemote(); }
  catch(e){ ok = false; if (!silent) toast("Nomenclatorul nu s-a putut actualiza: " + e.message + ". Se folosește ultima copie."); }
  renderCatInfo(); renderProducts(); if (quickOpen()) renderQuick();
  return ok;
}
function renderCatInfo(){
  const t = store.get("pos.cache.time", 0);
  $("#cat-info").textContent = `Nomenclator: ${products.length} produse` + (t ? ` · actualizat ${new Date(t).toLocaleString("ro-RO")}` : " · neîncărcat încă");
}

// ---------- vânzări: coadă pe dispozitiv + trimitere la server ----------
// Orice vânzare intră întâi în coada locală (pos.pending), apoi se trimite. Fără internet sau cu sesiunea expirată
// rămâne în coadă și pleacă singură când revine legătura. client_id (unic) împiedică dublarea pe server
// dacă aceeași vânzare se trimite de două ori (ex. răspunsul s-a pierdut pe drum).
const mapSale = r => ({no:r.id, client_id:r.client_id, date:r.date, pay:r.pay, cash:r.cash == null ? undefined : +r.cash,
  items:r.items.map(i => ({sku:i.sku || "", code:i.code, name:i.name, qty:+i.qty, price:+i.price, disc:+i.disc, unit:+i.unit})),
  gross:+r.gross, discount:+r.discount, total:+r.total, seller:r.seller || "", uid:r.user_id, deleted:r.deleted || undefined});
const pendingList = () => store.get("pos.pending", []);
const uuid = () => (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
  : "x" + Date.now().toString(36) + "-" + Array.from(crypto.getRandomValues(new Uint8Array(12)), b => b.toString(16).padStart(2, "0")).join("");
function mergePending(){
  const seen = new Set(sales.filter(x => !x.pending).map(x => x.client_id));
  sales = sales.filter(x => !x.pending).concat(pendingList().filter(p => !seen.has(p.client_id)).map(p => ({...p, pending:true})));
}
// Copia vânzărilor din ultimele 2 zile rămâne pe dispozitiv, ca istoricul și raportul de azi să se vadă și fără internet.
let salesLoaded = false;
async function loadSalesRemote(){
  if (!me){ sales = []; return; }
  try{
    const j = await api("sales", undefined, 60000);
    sales = j.sales.map(mapSale); salesLoaded = true;
    const since = Date.now() - 2*864e5;
    store.set("pos.cache.sales", {uid:me.id, list:sales.filter(x => new Date(x.date) >= since)});
  }catch(e){
    if (!isNetErr(e)) toast("Vânzările nu s-au putut citi: " + e.message);
    const c = store.get("pos.cache.sales", null);
    if (!sales.length && c && c.uid === me.id) sales = c.list;
  }
  mergePending();
}
let flushing = false;
async function flushPending(){
  if (!me || flushing) return;
  const mine = pendingList().filter(p => p.uid === me.id);   // vânzările altui utilizator de pe acest dispozitiv așteaptă intrarea lui
  if (!mine.length){ renderSync(); return; }
  flushing = true; let sent = 0;
  try{
    for (const p of mine){
      try{
        const j = await api("sale_add", {client_id:p.client_id, date:p.date, pay:p.pay, cash:p.cash, gross:p.gross, discount:p.discount, total:p.total, items:p.items});
        const saved = mapSale(j.sale); sent++;
        store.set("pos.pending", pendingList().filter(x => x.client_id !== p.client_id));
        const i = sales.findIndex(x => x.client_id === p.client_id); if (i >= 0) sales[i] = saved; else sales.push(saved);
        if (shownSale && shownSale.client_id === p.client_id && !$("#receipt-modal").classList.contains("hidden")) renderReceipt(saved);
      }catch(e){
        if (!isNetErr(e)) toast("Vânzarea " + p.no + " nu a fost primită de server: " + e.message + ". Rămâne salvată pe dispozitiv.");
        break;
      }
    }
  } finally { flushing = false; }
  renderSync();
  if (sent && !salesLoaded) await loadSalesRemote();   // după o pornire fără internet: aducem și restul vânzărilor
  if (sent){ renderHistory(); renderReport(); }
  return sent;
}
function renderSync(){
  const n = pendingList().length, b = $("#sync-badge");
  if (authLost){ b.textContent = "⚠ intră din nou"; b.style.cursor = "pointer"; b.onclick = () => showTab("login"); }
  else { b.textContent = n ? `${n} netrimise` : (navigator.onLine === false ? "fără internet" : "sincronizat"); b.style.cursor = ""; b.onclick = null; }
}

// ---------- utilizator ----------
async function loadMe(){
  try{
    const j = await api("me");
    me = j.user; store.set("pos.me", me);
  }catch(e){
    if (e.status === 401){ me = null; store.set("pos.me", null); }
    else me = store.get("pos.me", null);   // fără internet: ultimul utilizator conectat pe acest dispozitiv
  }
}
function renderUser(){
  const box = $("#user-box");
  if (me){
    box.innerHTML = `<span>${esc(me.name)}${me.role === "admin" ? " · admin" : ""}</span>` +
      (me.role === "admin" ? `<a class="b" href="utilizatori.php" style="text-decoration:none">Utilizatori</a>` : "") +
      `<button class="b" id="logout-btn" type="button">Ieșire</button>`;
    $("#logout-btn").onclick = logout;
  } else box.innerHTML = `<button class="b" id="login-open" type="button">Intră</button>`, $("#login-open").onclick = relogin;
  $('nav [data-tab="price"]').classList.remove("hidden");
  $("#reset-demo").classList.add("hidden");
  $("#prod-admin").classList.toggle("hidden", !isAdmin()); $("#quick-note").classList.toggle("hidden", !isAdmin());
  $("#central-note").classList.remove("hidden");
  renderSync(); renderProducts();   // butoanele de ștergere depind de rol
}
let wantedTab = "sell";
function relogin(){
  if (navigator.onLine === false){ toast("Fără internet. Intrarea se poate face când revine conexiunea; vânzările rămân salvate pe dispozitiv."); return; }
  location.href = "./";
}
$("#relogin-btn").onclick = relogin;
async function logout(){
  const n = pendingList().length;
  if (n && !await ask("Sunt " + n + " vânzări netrimise", "Ele rămân salvate pe acest dispozitiv și se trimit la următoarea intrare a aceluiași utilizator. Ieși oricum?", "Ieși", true)) return;
  store.set("pos.me", null);
  location.href = "./?logout=1";
}

// ---------- tab-uri ----------
const TABS = ["price","login","sell","products","report","history"];
function showTab(tab){
  const btn = document.querySelector(`nav button[data-tab="${tab}"]`);
  if (REMOTE && btn && btn.dataset.auth && !me){ wantedTab = tab; tab = "login"; }
  currentTab = tab;
  document.querySelectorAll("nav button").forEach(x => x.classList.toggle("on", x.dataset.tab === tab || (tab === "login" && x.dataset.tab === wantedTab)));
  TABS.forEach(t => $("#tab-"+t).classList.toggle("hidden", t !== tab));
  if (tab === "price" || tab === "sell"){
    $("#" + tab + "-slot").appendChild($("#scan-card"));
    $("#scan-title").textContent = tab === "price" ? "Verificare preț" : "Scanează produsul";
    $("#scan-btn").textContent = tab === "price" ? "Caută" : "Adaugă";
    $("#scan-input").placeholder = tab === "price" ? "Scanează sau scrie codul / articolul" : "Cod de bare sau nume (scanerul USB scrie aici)";
    $("#quick-btn").classList.toggle("hidden", tab !== "sell");
    $("#scan-input").focus();
  } else stopCam();
  renderProducts(); renderHistory(); renderReport();
}
document.querySelectorAll("nav button").forEach(b => b.onclick = () => showTab(b.dataset.tab));
const scanActive = () => currentTab === "sell" || currentTab === "price";

// ---------- mesaje + sunet ----------
function msg(el, text, ok){ el.textContent = text; el.className = "msg " + (ok ? "ok" : "err"); }
let actx;
function beep(ok){
  try{ actx = actx || new (window.AudioContext||window.webkitAudioContext)();
    const o = actx.createOscillator(), g = actx.createGain();
    o.frequency.value = ok ? 1200 : 300; g.gain.value = .08; o.connect(g); g.connect(actx.destination);
    o.start(); o.stop(actx.currentTime + (ok ? .08 : .25));
  }catch(e){}
  if (navigator.vibrate) navigator.vibrate(ok ? 40 : [80,40,80]);
}

// ---------- găsire produs + coș ----------
function findByCode(code){ code = code.trim(); return products.find(p => p.code === code); }
function findBySku(q){ q = q.trim().toLowerCase(); const m = products.filter(p => (p.sku||"").toLowerCase() === q); return m.length === 1 ? m[0] : null; }
function addToCart(p){
  const line = cart.find(l => l.code === p.code);
  if (line) line.qty++; else cart.push({sku:p.sku||"", code:p.code, name:p.name, price:p.price, disc:p.disc||0, unit:finalPrice(p), qty:1});
  renderCart();
  msg($("#scan-msg"), "✓ " + p.name + " · " + fmt(finalPrice(p)) + (p.disc ? " (reducere " + p.disc + "%)" : ""), true);
}
function showPrice(p){
  $("#scan-msg").className = "msg";
  $("#price-result").className = "";
  $("#price-result").style.textAlign = "center";
  $("#price-result").innerHTML = `<div class="pr-name">${esc(p.name)}</div>
    <div class="muted">Articol: <b>${esc(p.sku || "—")}</b> · Cod de bare: ${esc(p.code)}</div>
    ${p.disc ? `<div class="pr-old" style="margin-top:10px"><s>${fmt(p.price)}</s> · reducere ${p.disc}%</div>` : ""}
    <div class="pr-price">${fmt(finalPrice(p))}</div>
    <div class="sites" id="site-prices"></div><div id="sku-slot"></div>`;
  loadSitePrices({sku: p.sku, code: p.code}, finalPrice(p), () => manualSkuForm(finalPrice(p)));
}
// Când pe site-uri nu s-a găsit nimic: câmp pentru articolul scris de mână (de pe etichetă).
function manualSkuForm(ourPrice){
  const slot = $("#sku-slot"); if (!slot) return;
  slot.innerHTML = `<div class="muted" style="margin-top:8px">Scrie articolul de pe etichetă:</div>
    <form id="sku-form" class="row" style="margin-top:6px" autocomplete="off">
    <input id="sku-input" placeholder="Articol (ex. 610249)" autocapitalize="none">
    <button class="b" type="submit">Caută pe site-uri</button></form>`;
  $("#sku-input").focus();
  $("#sku-form").onsubmit = e => { e.preventDefault(); const v = $("#sku-input").value.trim(); if (v) loadSitePrices({sku: v}, typeof ourPrice === "number" ? ourPrice : null); };
}
// Prețurile de pe cosmeticshop.md și myskin.md. Site-urile nu au coduri de bare: serverul caută întâi articolul din nomenclator,
// apoi după ultimele 6, 7, 8 cifre ale codului de bare (regula din vanzari_preturi.php). Doar cu internet.
// q = {sku, code}; ourPrice = prețul casei (null dacă produsul nu e în nomenclator); onEmpty = ce facem dacă nu s-a găsit nimic.
let sitePriceReq = 0;
const BY_RO = {articol:"după articol", "6":"după ultimele 6 cifre", "7":"după ultimele 7 cifre", "8":"după ultimele 8 cifre"};
async function loadSitePrices(q, ourPrice, onEmpty){
  const box = $("#site-prices"); if (!box) return;
  const req = ++sitePriceReq;
  const sku = String(q.sku || "").trim(), code = String(q.code || "").trim();
  if (!sku && !/^\d{12,14}$/.test(code)){ box.innerHTML = `<h3>Pe site-uri</h3><div class="muted">Produsul nu are articol în nomenclator, iar codul lui nu e un cod de bare după care să căutăm pe site-uri.</div>`; return; }
  box.innerHTML = `<h3>Pe site-uri</h3><div class="muted">Se caută…</div>`;
  let j;
  try{
    const r = await fetch("vanzari_preturi.php?" + new URLSearchParams({sku, code}), {credentials:"same-origin", cache:"no-store",
      headers:{"X-Requested-With":"XMLHttpRequest", "Accept":"application/json"}});
    if (r.status === 401){ onAuthLost(); throw new Error("sesiunea a expirat, intră din nou"); }
    if (r.status === 404) throw new Error("fișierul vanzari_preturi.php nu e încărcat pe server");
    j = await r.json();
    if (!j.ok) throw new Error(j.error || "eroare pe server");
  }catch(e){
    if (req !== sitePriceReq) return;
    box.innerHTML = `<h3>Pe site-uri</h3><div class="muted">${navigator.onLine === false ? "Fără internet: prețurile de pe site-uri se văd doar online." : esc(e.message || "Nu s-au putut citi prețurile de pe site-uri.")}</div>`;
    return;
  }
  if (req !== sitePriceReq) return;
  if (!j.by){
    const tried = j.tried.map(t => t.vendor_code).join(", ");
    box.innerHTML = `<h3>Pe site-uri</h3><div class="muted">Nu s-a găsit pe niciun site${tried ? " (căutat articolul " + esc(tried) + ")" : ""}.</div>`;
    if (onEmpty) onEmpty();
    return;
  }
  const byDigits = j.by !== "articol";
  box.innerHTML = `<h3>Pe site-uri</h3>` +
    (byDigits ? `<div class="ss" style="margin-bottom:6px">Găsit ${BY_RO[j.by]} ale codului de bare. Verifică denumirea de pe site.</div>` : "") +
    j.sites.map(s => {
    if (!s.access) return `<div class="site"><span class="sn">${esc(s.site)}</span><span class="ss muted">fără acces la prețurile site-ului</span></div>`;
    if (!s.items.length) return `<div class="site"><span class="sn">${esc(s.site)}</span><span class="ss muted">nu este pe site</span></div>`;
    return s.items.map(it => {
      const diff = ourPrice != null && Math.abs(it.price - ourPrice) >= 0.005;
      const state = !it.active ? `<span class="no">ascuns pe site</span>` : it.available ? "se poate comanda" : `<span class="no">nu e în stoc pe site</span>`;
      const other = byDigits && it.by !== j.by;   // potrivire de la un pas următor: poate fi alt produs
      return `<div class="site"${other ? ' style="opacity:.75"' : ""}><div><div class="sn">${esc(s.site)}</div>
        <div class="ss muted">${esc(it.title)}${it.variant ? " · " + esc(it.variant) : ""}</div>
        <div class="ss muted">art. ${esc(it.vendor_code)}${byDigits ? " · " + BY_RO[it.by] : ""}${other ? " · <span class=\"no\">altă potrivire</span>" : ""}</div>
        <div class="ss">${state}${diff ? ` · <b>pe site ${it.price > ourPrice ? "mai scump" : "mai ieftin"} cu ${fmt(Math.abs(it.price - ourPrice))}</b>` : (ourPrice != null ? " · același preț ca la noi" : "")}</div></div>
        <div style="text-align:right">${it.base_price > it.price
          ? `<div class="sp">${fmt(it.base_price)}</div><div class="ss muted">cu reducere ${fmt(it.price)}</div>`
          : `<div class="sp">${fmt(it.price)}</div>`}</div></div>`;
    }).join("");
  }).join("");
}
// Unele scanere trimit două Enter-uri (sau Tab + Enter) după cod. Enter-ul în plus nu înseamnă „vreau să încasez”:
// după o scanare, Enter nu deschide și nu confirmă nimic timp de SCAN_QUIET ms.
const SCAN_QUIET = 1500;
let lastScan = -Infinity;
const markScan = () => { lastScan = performance.now(); };
const justScanned = () => performance.now() - lastScan < SCAN_QUIET;
function handleCode(raw){
  const q = raw.trim(); $("#search-results").innerHTML = "";
  if (!q) return;
  markScan();
  if (quickOpen()) closeQuick();   // scanare cu fereastra „Produse rapide” deschisă: se vinde normal
  const p = findByCode(q);
  const ps = p || findBySku(q);
  if (ps){ beep(true); currentTab === "price" ? showPrice(ps) : addToCart(ps); return; }
  // nu e cod exact: căutare după nume
  const hits = products.filter(x => x.name.toLowerCase().includes(q.toLowerCase()) || x.code.includes(q) || (x.sku||"").toLowerCase() === q.toLowerCase()).slice(0,8);
  if (hits.length){
    msg($("#scan-msg"), "Alege produsul:", true);
    $("#search-results").innerHTML = hits.map(h => `<div data-code="${esc(h.code)}">${esc(h.name)} <span class="muted">· art. ${esc(h.sku||"—")} · ${esc(h.code)} · ${fmt(finalPrice(h))}</span></div>`).join("");
    $("#search-results").querySelectorAll("div").forEach(d => d.onclick = () => { const f = findByCode(d.dataset.code); currentTab === "price" ? showPrice(f) : addToCart(f); $("#search-results").innerHTML=""; $("#scan-input").focus(); });
  } else {
    beep(false);
    if (currentTab === "price"){
      $("#price-result").className = ""; $("#price-result").style.textAlign = "center";
      if (/^\d{12,14}$/.test(q)){   // EAN-13/UPC; articolele de pe site-uri au aproape toate 5-9 cifre
        // Cod de bare care nu e în nomenclator: căutăm pe site-uri după ultimele cifre; dacă nu găsim, cerem articolul.
        $("#price-result").innerHTML = `<div class="empty">Codul de bare „${esc(q)}” nu este înregistrat în nomenclator.</div>
          <div class="sites" id="site-prices"></div><div id="sku-slot"></div>`;
        loadSitePrices({code: q}, null, manualSkuForm);
      } else {
        // Articol care lipsește din nomenclatorul casei: îl căutăm direct pe site-uri.
        $("#price-result").innerHTML = `<div class="empty">Articolul „${esc(q)}” nu există în nomenclatorul casei.</div><div class="sites" id="site-prices"></div>`;
        loadSitePrices({sku: q}, null);
      }
    }
    msg($("#scan-msg"), "Codul „" + q + "” nu există în nomenclator." + (isAdmin() ? " Adaugă-l în fila Produse." : ""), false);
  }
}
$("#scan-form").onsubmit = e => { e.preventDefault(); if (currentTab === "sell" && !$("#scan-input").value.trim() && cart.length) return payByEnter(); submitScan(); };
function submitScan(){ clearTimeout(autoT); const v = $("#scan-input").value; $("#scan-input").value = ""; handleCode(v); $("#scan-input").focus(); }
// Scaner USB = tastatură. Unele scanere trimit Tab în loc de Enter, altele nimic.
let autoT = null;
$("#scan-input").addEventListener("keydown", e => { if (e.key === "Tab" && $("#scan-input").value.trim()){ e.preventDefault(); submitScan(); } });
$("#scan-input").addEventListener("input", () => {
  clearTimeout(autoT);
  const v = $("#scan-input").value.trim();
  if (v.length >= 6 && findByCode(v)) autoT = setTimeout(submitScan, 350); // cod exact fără Enter
});
// Prefixe/sufixe de scaner configurate pentru alte programe (ex. 1C: Alt+F5 înainte de cod).
// Tastele F1–F12 și combinațiile Alt+tastă specială nu trebuie să ajungă la browser
// (F5 = reîncărcare pagină, Alt = meniul browserului); le ignorăm și pregătim câmpul de scanare.
const keylog = [];
function logKey(e, note){
  if (!$("#keylog-box").open) return;
  const k = (e.ctrlKey ? "Ctrl+" : "") + (e.altKey && e.key !== "Alt" ? "Alt+" : "") + (e.shiftKey && e.key.length > 1 && e.key !== "Shift" ? "Shift+" : "") + (e.key === " " ? "Spațiu" : e.key);
  keylog.push(k + (note ? " (" + note + ")" : ""));
  if (keylog.length > 60) keylog.shift();
  $("#keylog").textContent = keylog.join("  ");
}
const isSpecialPrefix = e => /^F\d{1,2}$/.test(e.key) || (e.altKey && e.key !== "Alt" && e.key.length > 1);
document.addEventListener("keydown", e => {
  if (e.type === "keydown" && e.repeat) return;
  if (isSpecialPrefix(e)){
    e.preventDefault();
    logKey(e, "ignorat"); markScan();
    if (scanActive()){ kbBuf = ""; $("#scan-input").focus(); }
    return;
  }
  if (e.key === "Alt"){ e.preventDefault(); logKey(e, "ignorat"); return; }
  // Alt ținut apăsat în timpul codului (fără Ctrl, deci nu AltGr): browserul n-ar scrie cifra, o scriem noi.
  if (e.altKey && !e.ctrlKey && e.key.length === 1 && scanActive()){
    e.preventDefault(); logKey(e, "fără Alt");
    const inp = $("#scan-input"); inp.focus(); inp.value += e.key; inp.dispatchEvent(new Event("input"));
    return;
  }
  if (!["Shift","Control","Meta"].includes(e.key)) logKey(e);
}, true);
document.addEventListener("keyup", e => { if (e.key === "Alt" || /^F\d{1,2}$/.test(e.key)) e.preventDefault(); }, true);

// Dacă focusul nu e în câmp (ex. după un clic), prindem totuși scanarea de la tastatură.
let kbBuf = "", kbLast = 0;
document.addEventListener("keydown", e => {
  if (!scanActive() || !$("#receipt-modal").classList.contains("hidden") || !$("#held-modal").classList.contains("hidden")) return;
  const t = e.target;
  if (t === $("#scan-input") || ["INPUT","SELECT","TEXTAREA"].includes(t.tagName)) return;
  const now = Date.now();
  if (now - kbLast > 120) kbBuf = "";
  kbLast = now;
  if ((e.key === "Enter" || e.key === "Tab") && kbBuf.length >= 3){ e.preventDefault(); handleCode(kbBuf); kbBuf = ""; $("#scan-input").focus(); return; }
  if (e.key === "Enter"){ kbBuf = ""; if (currentTab === "sell" && cart.length && t.tagName !== "BUTTON"){ e.preventDefault(); payByEnter(); } return; }
  if (e.key.length === 1){ kbBuf += e.key; if (kbBuf.length >= 6 && findByCode(kbBuf)){ clearTimeout(autoT); const c = kbBuf; autoT = setTimeout(() => { if (kbBuf === c){ handleCode(c); kbBuf = ""; } }, 350); } }
});
// clic oriunde în fila Vânzare readuce focusul în câmpul de scanare
["#tab-sell","#tab-price"].forEach(id => $(id).addEventListener("click", e => { if (!e.target.closest("input,select,button,a,#search-results")) $("#scan-input").focus(); }));

function cartTotals(){
  const gross = cart.reduce((s,l) => s + Math.round(l.price*100)*l.qty, 0) / 100;
  const total = cart.reduce((s,l) => s + Math.round(l.unit*100)*l.qty, 0) / 100;
  return {gross, total, disc: Math.round((gross - total)*100)/100};
}
function renderCart(){
  const tb = $("#cart-body");
  tb.innerHTML = cart.map((l,i) => `<tr>
    <td>${esc(l.name)}<div class="muted">${l.disc ? `<s>${fmt(l.price)}</s> −${l.disc}% = ` : ""}${fmt(l.unit)} × ${l.qty}</div></td>
    <td class="n"><span class="qty"><button data-i="${i}" data-d="-1">−</button>${l.qty}<button data-i="${i}" data-d="1">+</button></span></td>
    <td class="n">${fmt(Math.round(l.unit*100)*l.qty/100)}</td>
    <td class="n"><button class="b red" style="padding:4px 8px" data-del="${i}">✕</button></td></tr>`).join("");
  tb.querySelectorAll("[data-d]").forEach(b => b.onclick = () => { const l = cart[b.dataset.i]; l.qty += +b.dataset.d; if (l.qty<=0) cart.splice(b.dataset.i,1); renderCart(); });
  tb.querySelectorAll("[data-del]").forEach(b => b.onclick = () => { cart.splice(b.dataset.del,1); renderCart(); });
  const total = cart.reduce((s,l) => s + Math.round(l.unit*100)*l.qty, 0) / 100;
  const t = cartTotals();
  $("#cart-gross").textContent = fmt(t.gross);
  $("#cart-disc").textContent = (t.disc ? "−" : "") + fmt(t.disc);
  $("#cart-total").textContent = fmt(total);
  $("#cart-empty").classList.toggle("hidden", cart.length > 0);
  $("#cart-pay").disabled = !cart.length;
  $("#cart-hold").disabled = !cart.length;
  updateMix(); quickBadges();
}
$("#cart-clear").onclick = () => { cart = []; renderCart(); $("#scan-msg").className = "msg"; };
function setPay(v) {
  $("#pay-method").value = v;
  document.querySelectorAll(".pay-opt").forEach(b => { const on = b.dataset.pay === v; b.classList.toggle("on", on); b.setAttribute("aria-pressed", on); });
  $("#mix-box").classList.toggle("hidden", v !== "mixt");
  if (v !== "mixt") $("#mix-cash").value = "";
  updateMix();
}
document.querySelectorAll(".pay-opt").forEach(b => b.onclick = () => { setPay(b.dataset.pay); $(b.dataset.pay === "mixt" ? "#mix-cash" : "#scan-input").focus(); });
// Plată mixtă: se introduce numerarul primit, restul (total − numerar) trece pe card.
const mixCash = () => { const v = parseFloat($("#mix-cash").value.replace(/\s/g, "").replace(",", ".")); return isFinite(v) ? r2(v) : NaN; };
function updateMix(){
  if ($("#pay-method").value !== "mixt") return;
  const c = mixCash(), t = cartTotals().total;
  $("#mix-card").textContent = isFinite(c) && c > 0 && c < t ? fmt(r2(t - c)) : "—";
}
$("#mix-cash").addEventListener("input", updateMix);
$("#mix-cash").addEventListener("keydown", e => { if (e.key === "Enter"){ e.preventDefault(); askPay(); } });
// Verifică plata înainte de încasare; întoarce {pay, cash?} sau null (cu mesaj de eroare).
function payChoice(total){
  const pay = $("#pay-method").value;
  if (pay !== "mixt") return {pay};
  const c = mixCash();
  if (!(c > 0 && c < total)){
    msg($("#scan-msg"), "Plată mixtă: introdu suma primită în numerar (mai mare de 0 și mai mică decât totalul " + fmt(total) + ").", false); beep(false);
    $("#mix-cash").focus(); $("#mix-cash").select(); return null;
  }
  return {pay, cash:c};
}
// Cât s-a încasat în numerar și cât pe card la un bon.
const paySplit = s => s.pay === "mixt" ? {numerar:s.cash, card:r2(s.total - s.cash)} : {[s.pay]:s.total};
const payText = s => s.pay === "mixt" ? `Mixt: numerar ${fmt(s.cash)} + card ${fmt(r2(s.total - s.cash))}` : (s.pay === "card" ? "Card" : "Numerar");

// ---------- coșuri amânate ----------
// Clientul a scanat produsele, dar plătește mai târziu: coșul se pune deoparte (pe acest dispozitiv)
// și se deschide din listă când revine. Nu intră în raport până nu e încasat.
let held = store.get("pos.held", []);
const saveHeld = () => { store.set("pos.held", held); $("#held-count").textContent = held.length; $("#held-open").disabled = !held.length; };
function holdCart(){
  if (!cart.length) return null;
  const n = store.get("pos.heldSeq", 0) + 1; store.set("pos.heldSeq", n);
  const h = {id:"A" + n, date:new Date().toISOString(), items:cart.map(l => ({...l}))};
  held.push(h); saveHeld();
  cart = []; setPay("numerar"); renderCart();
  return h;
}
const heldTotal = h => h.items.reduce((t,l) => t + Math.round(l.unit*100)*l.qty, 0) / 100;
$("#cart-hold").onclick = () => {
  const h = holdCart(); if (!h) return;
  msg($("#scan-msg"), "Coșul a fost amânat (" + h.id + ") · " + fmt(heldTotal(h)) + ". Îl găsești la „Amânate”.", true);
  $("#scan-input").focus();
};
function renderHeld(){
  $("#held-list").innerHTML = held.slice().reverse().map(h => `<div class="held-it">
      <div class="hd"><span>${esc(h.id)} · ${new Date(h.date).toLocaleString("ro-RO", {day:"2-digit", month:"2-digit", hour:"2-digit", minute:"2-digit"})}</span><span>${fmt(heldTotal(h))}</span></div>
      <div class="muted" style="margin:4px 0 8px">${h.items.reduce((a,l) => a + l.qty, 0)} buc.: ${h.items.map(l => esc(l.name) + " ×" + l.qty).join(", ")}</div>
      <div class="row"><button class="b red" type="button" data-held-del="${esc(h.id)}">Șterge</button><button class="b" type="button" style="flex:1" data-held-load="${esc(h.id)}">Deschide în coș</button></div>
    </div>`).join("") || `<div class="empty">Niciun coș amânat.</div>`;
  $("#held-list").querySelectorAll("[data-held-load]").forEach(b => b.onclick = () => loadHeld(b.dataset.heldLoad));
  $("#held-list").querySelectorAll("[data-held-del]").forEach(b => b.onclick = () => deleteHeld(b.dataset.heldDel));
}
const closeHeld = () => { $("#held-modal").classList.add("hidden"); $("#scan-input").focus(); };
$("#held-open").onclick = () => { renderHeld(); $("#held-modal").classList.remove("hidden"); $("#held-close").focus(); };
$("#held-close").onclick = closeHeld;
$("#held-modal").addEventListener("click", e => { if (e.target.id === "held-modal") closeHeld(); });
document.addEventListener("keydown", e => { if (e.key === "Escape" && !askOpen() && !$("#held-modal").classList.contains("hidden")) closeHeld(); });
async function loadHeld(id){
  const h = held.find(x => x.id === id); if (!h) return;
  let note = "";
  if (cart.length){
    $("#held-modal").classList.add("hidden");
    const ok = await ask("Coșul curent nu e gol", "Îl amânăm și pe el și deschidem " + esc(h.id) + "?", "Da, amână-l");
    if (!ok){ $("#held-modal").classList.remove("hidden"); return; }
    note = " Coșul de dinainte a fost amânat (" + holdCart().id + ").";
  }
  held = held.filter(x => x !== h); saveHeld();
  cart = h.items.map(l => ({...l})); renderCart();
  $("#held-modal").classList.add("hidden");
  msg($("#scan-msg"), "S-a deschis coșul amânat " + h.id + " · " + fmt(heldTotal(h)) + "." + note, true);
  $("#scan-input").focus();
}
async function deleteHeld(id){
  const h = held.find(x => x.id === id); if (!h) return;
  $("#held-modal").classList.add("hidden");
  const ok = await ask("Ștergi coșul amânat " + h.id + "?", `${h.items.reduce((a,l) => a + l.qty, 0)} buc. · <b>${fmt(heldTotal(h))}</b><div class="muted" style="margin-top:6px">Produsele nu se vând, coșul dispare din listă.</div>`, "Șterge", true);
  if (ok){ held = held.filter(x => x !== h); saveHeld(); }
  if (held.length){ renderHeld(); $("#held-modal").classList.remove("hidden"); } else $("#scan-input").focus();
}
saveHeld();
$("#cart-pay").onclick = async () => {
  if (!cart.length) return;
  const t = cartTotals();
  const pc = payChoice(t.total); if (!pc) return;
  const sale = {date:new Date().toISOString(), ...pc, items:cart.map(l => ({...l})), gross:t.gross, discount:t.disc, total:t.total};
  if (!REMOTE){
    sale.no = (sales.reduce((m,s) => Math.max(m, +s.no || 0), 0)) + 1;
    sales.push(sale); saveSales();
    cart = []; if (sale.pay === "mixt") setPay("numerar"); renderCart();
    msg($("#scan-msg"), "Vânzarea nr. " + sale.no + " a fost înregistrată · " + fmt(sale.total) + (sale.pay === "mixt" ? " · " + payText(sale) : ""), true);
    beep(true); $("#scan-input").focus(); return;
  }
  if (!me){ msg($("#scan-msg"), "Nu știu cine vinde pe acest dispozitiv: intră mai întâi (butonul Intră, sus).", false); beep(false); return; }
  const n = store.get("pos.pendingSeq", 0) + 1; store.set("pos.pendingSeq", n);
  sale.no = "L" + n; sale.client_id = uuid(); sale.uid = me.id; sale.seller = me.name;
  store.set("pos.pending", pendingList().concat([sale]));   // salvată pe dispozitiv înainte de orice trimitere
  sales.push({...sale, pending:true}); cart = []; if (sale.pay === "mixt") setPay("numerar"); renderCart(); renderSync();
  beep(true); $("#scan-input").focus();
  msg($("#scan-msg"), "Vânzarea " + sale.no + " e salvată, se trimite… · " + fmt(sale.total), true);
  await flushPending();
  const saved = sales.find(x => x.client_id === sale.client_id);
  if (saved && !saved.pending) msg($("#scan-msg"), "Vânzarea nr. " + saved.no + " a fost înregistrată · " + fmt(saved.total) + (saved.pay === "mixt" ? " · " + payText(saved) : ""), true);
  else msg($("#scan-msg"), (authLost ? "Sesiunea a expirat" : "Fără legătură cu serverul") + ": vânzarea e salvată pe dispozitiv (" + sale.no + ") și se trimite automat când revine legătura · " + fmt(sale.total), true);
  renderHistory(); renderReport();
};

// ---------- produse rapide ----------
// Fereastră cu pozele produselor alese de administrator în fila Produse (⚡); o apăsare = o bucată în coș.
// Fereastra rămâne deschisă până la „Gata”. Lista și pozele vin cu nomenclatorul (quick = locul în listă, 0 = nu e;
// photo = adresa pozei), deci merge și fără internet (fără poză se văd inițialele produsului).
const quickOpen = () => !$("#quick-modal").classList.contains("hidden");
const initials = n => n.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join("").toUpperCase();
const photoImg = p => p.photo ? `<img src="${esc(p.photo)}" alt="" loading="lazy" referrerpolicy="no-referrer">` : "";
const dropBroken = box => box.querySelectorAll("img").forEach(i => i.onerror = () => i.remove());
function renderQuick(){
  const box = $("#quick-list");
  box.innerHTML = products.filter(p => p.quick).sort((a,b) => a.quick - b.quick).map(p => `<div class="q-it"><button type="button" class="q-tile" data-q="${esc(p.code)}">
      <span class="q-ph">${esc(initials(p.name))}${photoImg(p)}</span>
      <span class="q-nm">${esc(p.name)}</span><span class="q-pr">${fmt(finalPrice(p))}</span></button>
      <span class="q-n hidden"></span></div>`).join("") ||
    `<div class="empty" style="grid-column:1/-1">Lista e goală. ${isAdmin() ? "Adaugă produse din fila Produse, cu butonul „⚡ Rapide” de la fiecare produs." : "Produsele de aici le alege administratorul."}</div>`;
  dropBroken(box);
  box.querySelectorAll("[data-q]").forEach(b => b.onclick = () => {
    const p = findByCode(b.dataset.q);
    if (!p){ msg($("#quick-msg"), "Produsul nu mai este în nomenclator.", false); beep(false); return; }
    beep(true); addToCart(p);
  });
  quickBadges();
}
// Câte bucăți din fiecare produs sunt în coș; nu redesenează pozele.
function quickBadges(){
  if (!quickOpen()) return;
  $("#quick-list").querySelectorAll("[data-q]").forEach(b => {
    const line = cart.find(l => l.code === b.dataset.q), n = b.parentNode.querySelector(".q-n");
    n.textContent = line ? line.qty : ""; n.classList.toggle("hidden", !line); b.classList.toggle("on", !!line);
  });
  const qty = cart.reduce((a,l) => a + l.qty, 0);
  $("#quick-close").textContent = qty ? `Gata · în coș ${qty} buc. · ${fmt(cartTotals().total)}` : "Gata";
}
function closeQuick(){ $("#quick-modal").classList.add("hidden"); $("#scan-input").focus(); }
$("#quick-btn").onclick = () => { stopCam(); $("#quick-msg").className = "msg"; $("#quick-modal").classList.remove("hidden"); renderQuick(); $("#quick-list").scrollTop = 0; $("#quick-close").focus(); };
$("#quick-close").onclick = closeQuick;
$("#quick-modal").addEventListener("click", e => { if (e.target.id === "quick-modal") closeQuick(); });
document.addEventListener("keydown", e => { if (e.key === "Escape" && !askOpen() && quickOpen()) closeQuick(); });
// Fila Produse (administrator): pune / scoate produsul din „Produse rapide”.
async function toggleQuick(code){
  const p = findByCode(code); if (!p) return;
  try{ const j = await api("quick_set", {code, on:!p.quick}); const c = findByCode(code); if (c) c.quick = j.quick; saveProducts(); renderProducts(); }
  catch(e){ toast("Nu s-a salvat: " + e.message); }
}
// Poza de pe telefon se micșorează pe dispozitiv (cel mult 500 px, JPEG) și se salvează în baza casa.
let quickPhotoFor = null;
async function shrinkPhoto(file){
  const url = URL.createObjectURL(file);
  try{
    const img = new Image(); img.src = url;
    try{ await img.decode(); }catch(e){ throw new Error("fișierul nu poate fi citit ca poză"); }
    const k = Math.min(1, 500 / Math.max(img.naturalWidth, img.naturalHeight));
    const c = document.createElement("canvas"); c.width = Math.max(1, Math.round(img.naturalWidth*k)); c.height = Math.max(1, Math.round(img.naturalHeight*k));
    const x = c.getContext("2d"); x.fillStyle = "#fff"; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
    return c.toDataURL("image/jpeg", .85).split(",")[1];
  } finally { URL.revokeObjectURL(url); }
}
$("#prod-photo").onchange = async e => {
  const file = e.target.files[0], code = quickPhotoFor; if (!file || !code) return;
  try{
    const j = await api("photo_save", {code, data:await shrinkPhoto(file)}, 60000);
    const p = findByCode(code); if (p) p.photo = j.photo; saveProducts(); renderProducts(); toast("Poza a fost salvată.");
  }catch(err){ toast("Poza nu s-a salvat: " + err.message); }
};

// ---------- camera ----------
let stream = null, zxReader = null, camOn = false, lastCode = "", lastTime = 0;
function onCamCode(code){
  const now = Date.now();
  if (code === lastCode && now - lastTime < 2000) return; // evită dublarea aceluiași cod
  lastCode = code; lastTime = now; handleCode(code);
}
async function startCam(){
  const video = $("#video");
  if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia){
    msg($("#scan-msg"), "Camera nu e disponibilă aici: pagina trebuie deschisă direct în Chrome/Safari de la o adresă https (nu din previzualizarea unui fișier). Scanerul USB și tastarea codului merg oricum.", false);
    return;
  }
  try{
    if ("BarcodeDetector" in window){
      const formats = await BarcodeDetector.getSupportedFormats();
      const det = new BarcodeDetector({formats: formats.filter(f => ["ean_13","ean_8","upc_a","upc_e","code_128","code_39","qr_code","itf"].includes(f))});
      stream = await navigator.mediaDevices.getUserMedia({video:{facingMode:"environment"}});
      video.srcObject = stream; await video.play(); camOn = true;
      $("#video-wrap").classList.add("on");
      const loop = async () => {
        if (!camOn) return;
        try{ const r = await det.detect(video); if (r.length) onCamCode(r[0].rawValue); }catch(e){}
        setTimeout(loop, 150);
      };
      loop();
    } else if (window.ZXing){
      zxReader = new ZXing.BrowserMultiFormatReader();
      camOn = true; $("#video-wrap").classList.add("on");
      await zxReader.decodeFromConstraints({video:{facingMode:"environment"}}, video, (res) => { if (res) onCamCode(res.getText()); });
    } else throw new Error("Browserul nu poate citi coduri de bare.");
    $("#cam-btn").textContent = "⏹ Oprește camera";
  }catch(e){
    stopCam();
    const denied = e && (e.name === "NotAllowedError" || e.name === "SecurityError");
    msg($("#scan-msg"), denied
      ? "Camera nu are permisiune. Deschide pagina direct în Chrome/Safari (nu din previzualizarea din chat) de la o adresă https, apoi apasă „Permite” când întreabă de cameră. Dacă ai refuzat deja: lacătul de lângă adresă → Permisiuni → Cameră → Permite."
      : "Camera nu a pornit: " + (e.message || e) + ".", false);
  }
}
function stopCam(){
  camOn = false;
  if (zxReader){ try{ zxReader.reset(); }catch(e){} zxReader = null; }
  if (stream){ stream.getTracks().forEach(t => t.stop()); stream = null; }
  $("#video-wrap").classList.remove("on");
  $("#cam-btn").textContent = "📷 Scanează cu camera";
}
$("#cam-btn").onclick = () => camOn ? stopCam() : startCam();

// ---------- produse ----------
function renderProducts(){
  const admin = isAdmin();
  const f = ($("#prod-filter").value || "").toLowerCase();
  const list = products.filter(p => !f || p.name.toLowerCase().includes(f) || p.code.includes(f) || (p.sku||"").toLowerCase().includes(f));
  $("#prod-count").textContent = products.length; $("#quick-count").textContent = products.filter(p => p.quick).length;
  $("#prod-body").innerHTML = list.map(p => `<tr><td class="pr-id">${esc(p.sku||"")}</td><td class="pr-id">${esc(p.code)}</td><td>${esc(p.name)}<div class="muted pr-sub">${esc([p.sku, p.code].filter(Boolean).join(" · "))}</div>${admin ? `<div class="pq"><button type="button" class="pq-ph" data-pphoto="${esc(p.code)}" aria-label="Schimbă poza: ${esc(p.name)}" title="Schimbă poza">📷${photoImg(p)}</button><button type="button" data-pquick="${esc(p.code)}" class="${p.quick ? "on" : ""}" aria-pressed="${!!p.quick}">⚡ Rapide</button></div>` : ""}</td><td class="n">${fmt(p.price)}</td><td class="n">${admin ? `<button type="button" class="d-btn${p.disc ? " on" : ""}" data-pdisc="${esc(p.code)}" aria-label="Reducere ${p.disc || 0}%, schimbă: ${esc(p.name)}">${p.disc ? p.disc + "%" : "+ %"}</button>` : p.disc ? p.disc + "%" : "—"}</td><td class="n">${fmt(finalPrice(p))}</td>
    <td class="n">${admin ? `<button class="b red" style="padding:4px 8px" data-pdel="${esc(p.code)}">✕</button>` : ""}</td></tr>`).join("") ||
    `<tr><td colspan="7" class="muted">${products.length ? "Niciun produs găsit." : "Lista de produse e goală."}</td></tr>`;
  dropBroken($("#prod-body"));
  $("#prod-body").querySelectorAll("[data-pquick]").forEach(b => b.onclick = () => toggleQuick(b.dataset.pquick));
  $("#prod-body").querySelectorAll("[data-pphoto]").forEach(b => b.onclick = () => { quickPhotoFor = b.dataset.pphoto; $("#prod-photo").value = ""; $("#prod-photo").click(); });
  $("#prod-body").querySelectorAll("[data-pdisc]").forEach(b => b.onclick = () => openDisc(b.dataset.pdisc));
  $("#prod-body").querySelectorAll("[data-pdel]").forEach(b => b.onclick = async () => {
    const code = b.dataset.pdel;
    const p = products.find(x => x.code === code);
    if (!p || !await ask("Ștergi produsul?", esc(p.name) + `<div class="muted">cod ${esc(code)}</div>`, "Șterge", true)) return;
    try{ await api("product_delete", {code}); }
    catch(e){ msg($("#prod-msg"), "Nu s-a șters: " + e.message, false); return; }
    products = products.filter(p => p.code !== code); saveProducts(); renderProducts();
  });
}
$("#prod-filter").oninput = renderProducts;
// Reducerea unui produs deja încărcat (administrator). Se salvează în baza comună; bonurile vechi și coșurile începute nu se schimbă.
let discFor = null, discBusy = false;   // codul produsului din fereastră
const discOpen = () => discFor !== null;
const discValue = () => { const s = $("#disc-input").value.trim().replace("%", "").trim().replace(",", "."); if (s === "") return 0; const v = Number(s); return v >= 0 && v <= 100 ? r2(v) : NaN; };
function discPreview(){
  const p = findByCode(discFor), v = discValue();
  $("#disc-final").textContent = p && !isNaN(v) ? fmt(finalPrice({...p, disc:v})) : "—";
}
function openDisc(code){
  const p = findByCode(code); if (!p) return;
  discFor = code;
  $("#disc-name").textContent = p.name; $("#disc-sub").textContent = [p.sku && "art. " + p.sku, p.code].filter(Boolean).join(" · ");
  $("#disc-price").textContent = fmt(p.price); $("#disc-input").value = p.disc ? String(p.disc).replace(".", ",") : "";
  $("#disc-msg").className = "msg"; discPreview();
  $("#disc-modal").classList.remove("hidden"); $("#disc-input").focus(); $("#disc-input").select();
}
function closeDisc(){ if (discBusy) return; discFor = null; $("#disc-modal").classList.add("hidden"); }
$("#disc-input").oninput = discPreview;
$("#disc-modal").querySelectorAll("[data-d]").forEach(b => b.onclick = () => { $("#disc-input").value = b.dataset.d; discPreview(); });
$("#disc-no").onclick = closeDisc;
$("#disc-modal").addEventListener("click", e => { if (e.target.id === "disc-modal") closeDisc(); });
document.addEventListener("keydown", e => { if (e.key === "Escape" && discOpen()) closeDisc(); });
$("#disc-form").onsubmit = async e => {
  e.preventDefault(); if (discBusy) return;
  const code = discFor, v = discValue();
  if (isNaN(v)){ msg($("#disc-msg"), "Scrie un număr între 0 și 100.", false); $("#disc-input").focus(); return; }
  discBusy = true; $("#disc-yes").disabled = true;
  let err = null;
  try{
    const j = await api("disc_set", {code, disc:v});
    const p = findByCode(code); if (p) p.disc = +j.disc;
    saveProducts(); renderProducts();
  }catch(x){ err = x; }
  finally{ discBusy = false; $("#disc-yes").disabled = false; }
  if (err) msg($("#disc-msg"), "Nu s-a salvat: " + err.message, false); else closeDisc();
};
$("#prod-form").onsubmit = async e => {
  e.preventDefault();
  const p = {sku:$("#p-sku").value.trim(), code:$("#p-code").value.trim(), name:$("#p-name").value.trim(), price:parseFloat($("#p-price").value), disc:$("#p-disc").value === "" ? null : parseFloat($("#p-disc").value)};   // gol: rămâne reducerea de acum
  try{ await api("products_load", {items:[p], replace:false}); }
  catch(err){ msg($("#prod-msg"), "Nu s-a salvat: " + err.message, false); return; }
  const i = products.findIndex(x => x.code === p.code);
  if (p.disc === null) p.disc = i >= 0 ? products[i].disc : 0;
  if (i >= 0) products[i] = {...products[i], ...p}; else products.push(p);   // poza și locul în „Produse rapide” rămân
  saveProducts(); renderProducts(); e.target.reset();
  msg($("#prod-msg"), (i >= 0 ? "Actualizat: " : "Adăugat: ") + p.name, true);
};
// Recunoaștere coloane după antet (RO / RU / EN)
const COLS = {
  sku:   /^(articol|artikul|артикул|cod articol|sku|art\.?)$/i,
  code:  /^(cod|cod de bare|cod bare|barcode|ean|штрих|штрихкод|штрих-код|штрих код)/i,
  name:  /^(denumire|nume|produs|наименование|номенклатура|товар|name)/i,
  price: /^(pre[tț]|pret vanzare|цена|price)/i,
  disc:  /^(reducere|discount|reduceri|скидка|% ?скидки|reducere ?%)/i
};
function rowsToProducts(rows){
  rows = rows.map(r => (r||[]).map(c => c === null || c === undefined ? "" : String(c).trim())).filter(r => r.some(c => c));
  if (!rows.length) return {items:[], map:null};
  // caută rândul de antet în primele 10 rânduri
  let hdr = -1, map = null;
  for (let i = 0; i < Math.min(10, rows.length); i++){
    const m = {};
    rows[i].forEach((c, j) => { for (const k in COLS) if (m[k] === undefined && COLS[k].test(c)) m[k] = j; });
    if (m.code !== undefined && m.name !== undefined){ hdr = i; map = m; break; }
  }
  if (!map) map = {sku:0, name:1, code:2, price:3, disc:4};
  const num = v => { const n = parseFloat(String(v).replace(/\s/g,"").replace(",", ".")); return isNaN(n) ? null : n; };
  const discCell = v => v === null ? null : Math.min(100, Math.max(0, v));
  const items = rows.slice(hdr + 1).map(r => ({
    sku: map.sku !== undefined ? String(r[map.sku] ?? "") : "",
    code: String(r[map.code] ?? "").replace(/\.0+$/,"").replace(/\s/g,""),
    name: r[map.name] ?? "",
    price: map.price !== undefined ? num(r[map.price]) : null,
    disc: discCell(map.disc !== undefined ? num(String(r[map.disc] ?? "").replace("%","")) : null)   // null = celulă goală: serverul păstrează reducerea existentă
  })).filter(p => p.code && p.name);
  return {items, map, headerFound: hdr >= 0};
}
async function readFileRows(file){
  if (/\.csv$/i.test(file.name)){
    const text = (await file.text()).replace(/^\uFEFF/,"");
    const first = text.split(/\r?\n/)[0] || "";
    const sep = (first.match(/;/g)||[]).length >= (first.match(/,/g)||[]).length ? ";" : ",";
    return text.split(/\r?\n/).map(l => { const out=[]; let cur="", q=false; for (const ch of l){ if (ch === '"') q = !q; else if (ch === sep && !q){ out.push(cur); cur=""; } else cur += ch; } out.push(cur); return out; });
  }
  const wb = XLSX.read(await file.arrayBuffer(), {type:"array"});
  const ws = wb.Sheets[wb.SheetNames[0]];
  return XLSX.utils.sheet_to_json(ws, {header:1, raw:true, defval:""});
}
$("#csv-file").onchange = async e => {
  const file = e.target.files[0]; if (!file) return;
  try{
    const {items, headerFound} = rowsToProducts(await readFileRows(file));
    if (!items.length) throw new Error("nu am găsit produse (verifică coloanele Cod de bare și Denumire)");
    if (REMOTE){
      const uniq = new Map(); let noPriceR = 0;
      items.forEach(r => { if (r.price === null){ noPriceR++; r.price = 0; } uniq.set(r.code, r); });
      const list = [...uniq.values()], dup = items.length - list.length;
      msg($("#prod-msg"), `Se încarcă ${list.length} produse în baza comună…`, true);
      const j = await api("products_load", {items:list, replace:$("#csv-replace").checked}, 300000);
      await loadProductsRemote(); renderProducts(); renderCatInfo();
      msg($("#prod-msg"), `Import „${file.name}”: ${j.count} produse încărcate în baza comună` + (j.removed ? `, ${j.removed} produse vechi scoase` : "") + (dup ? `, ${dup} coduri duplicate în fișier (s-a păstrat ultimul rând)` : "") + (noPriceR ? `, ${noPriceR} fără preț (pus 0, de verificat)` : "") + (headerFound ? "." : ". Antet nerecunoscut: s-a folosit ordinea articol, denumire, cod de bare, preț, reducere."), !noPriceR);
      e.target.value = ""; return;
    }
    if ($("#csv-replace").checked) products = [];
    let added = 0, updated = 0, noPrice = 0;
    items.forEach(r => { if (r.price === null){ noPrice++; r.price = 0; }
      const i = products.findIndex(p => p.code === r.code); if (i >= 0){ products[i] = r; updated++; } else { products.push(r); added++; } });
    saveProducts(); renderProducts();
    msg($("#prod-msg"), `Import „${file.name}”: ${added} adăugate, ${updated} actualizate` + (noPrice ? `, ${noPrice} fără preț (pus 0, de verificat)` : "") + (headerFound ? "." : ". Antet nerecunoscut: s-a folosit ordinea articol, denumire, cod de bare, preț, reducere."), items.length > 0 && !noPrice);
  }catch(err){ msg($("#prod-msg"), "Fișierul nu a putut fi citit: " + (err.message || err), false); }
  e.target.value = "";
};
// Salvare fișier: în pagina publicată pe claude.ai prin capabilitatea "downloads", altfel link obișnuit.
let dlCap; const dlReady = (window.claude && claude.use) ? claude.use("downloads").then(d => dlCap = d).catch(() => dlCap = null) : Promise.resolve(dlCap = null);
function toast(t){ let d = $("#toast"); if (!d){ d = document.createElement("div"); d.id = "toast"; d.style.cssText = "position:fixed;left:16px;right:16px;bottom:16px;padding:12px;border-radius:8px;background:var(--warnbg);color:var(--warn);z-index:9;text-align:center"; document.body.appendChild(d); } d.textContent = t; d.style.display = "block"; setTimeout(() => d.style.display = "none", 5000); }
async function saveFile(name, blob){
  if (window.claude && claude.use){ await dlReady; }
  if (dlCap){
    try{ await dlCap.save({filename:name, data:blob}); }
    catch(e){ if (e && e.code !== "declined") toast("Fișierul nu a putut fi salvat aici (" + (e.code || e) + ")."); }
    return;
  }
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob); a.download = name; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
function download(name, text){ saveFile(name, new Blob(["\uFEFF" + text], {type:"text/csv;charset=utf-8"})); }
const csvCell = v => /[;"\n]/.test(String(v)) ? '"' + String(v).replace(/"/g,'""') + '"' : String(v);
$("#csv-export").onclick = () => download("produse.csv", "articol;denumire;cod de bare;pret;reducere\n" + products.map(p => [p.sku||"",p.name,p.code,String(p.price).replace(".",","),String(p.disc||0).replace(".",",")].map(csvCell).join(";")).join("\n"));
$("#cat-refresh").onclick = async () => { if (await refreshCatalog(false)) toast(`Lista e actualizată: ${products.length} produse.`); };
$("#reset-demo").onclick = () => { products = DEMO.map(p => ({...p})); saveProducts(); renderProducts(); msg($("#prod-msg"), "Catalogul de test a fost repus.", true); };

// ---------- raport zilnic ----------
const pad = n => String(n).padStart(2,"0");
const dayKey = iso => { const d = new Date(iso); return d.getFullYear()+"-"+pad(d.getMonth()+1)+"-"+pad(d.getDate()); };
const dayLabel = k => k.split("-").reverse().join(".");
const r2 = x => Math.round(x*100)/100;
function dayReport(key){
  const list = activeSales().filter(s => dayKey(s.date) === key);
  const byProd = {};
  const pay = {};
  let gross = 0, total = 0;
  list.forEach(s => {
    gross += Math.round((s.gross ?? s.total)*100); total += Math.round(s.total*100);
    Object.entries(paySplit(s)).forEach(([k,v]) => pay[k] = (pay[k] || 0) + Math.round(v*100));
    s.items.forEach(i => {
      const p = byProd[i.code] || (byProd[i.code] = {sku:i.sku||"", code:i.code, name:i.name, qty:0, gross:0, net:0});
      p.qty += i.qty; p.gross += Math.round(i.price*100)*i.qty; p.net += Math.round((i.unit ?? i.price)*100)*i.qty;
    });
  });
  const prods = Object.values(byProd).map(p => ({...p, gross:p.gross/100, net:p.net/100, disc:(p.gross-p.net)/100})).sort((a,b) => b.net - a.net);
  Object.keys(pay).forEach(k => pay[k] /= 100);
  return {key, list, prods, pay, gross:gross/100, total:total/100, disc:(gross-total)/100};
}
let mailing = false;
function renderReport(){
  const inp = $("#rep-date");
  if (!inp.value) inp.value = dayKey(new Date().toISOString());
  const r = dayReport(inp.value);
  const payTxt = Object.entries(r.pay).map(([k,v]) => `<div><span>Încasat ${esc(k)}</span><b>${fmt(v)}</b></div>`).join("");
  $("#rep-kpi").innerHTML = `<div><span>Vânzări (bonuri)</span><b>${r.list.length}</b></div>
    <div><span>Sumă fără reducere</span><b>${fmt(r.gross)}</b></div>
    <div><span>Reduceri</span><b>${fmt(r.disc)}</b></div>
    <div><span>Sumă cu reducere (încasat)</span><b>${fmt(r.total)}</b></div>` + payTxt;
  $("#rep-body").innerHTML = r.prods.map(p => `<tr><td>${esc(p.sku)}</td><td>${esc(p.code)}</td><td>${esc(p.name)}</td><td class="n">${p.qty}</td><td class="n">${fmt(p.gross)}</td><td class="n">${fmt(p.disc)}</td><td class="n">${fmt(p.net)}</td></tr>`).join("");
  $("#rep-empty").classList.toggle("hidden", r.list.length > 0);
  $("#rep-xlsx").disabled = !r.list.length;
  $("#rep-mail").disabled = !r.list.length || mailing;
  const keys = [...new Set(activeSales().map(s => dayKey(s.date)))].sort().reverse();
  $("#days-body").innerHTML = keys.map(k => { const d = dayReport(k); return `<tr data-k="${k}"><td>${dayLabel(k)}</td><td class="n">${d.list.length}</td><td class="n">${fmt(d.gross)}</td><td class="n">${fmt(d.disc)}</td><td class="n"><b>${fmt(d.total)}</b></td></tr>`; }).join("") || `<tr><td colspan="5" class="empty">Nicio vânzare încă.</td></tr>`;
  $("#days-body").querySelectorAll("tr[data-k]").forEach(tr => tr.onclick = () => { inp.value = tr.dataset.k; renderReport(); window.scrollTo({top:0, behavior:"smooth"}); });
}
$("#rep-date").onchange = () => { $("#rep-msg").className = "msg"; renderReport(); };
function reportWorkbook(r){
  const wb = XLSX.utils.book_new();
  const sum = [["Raport de vânzări", dayLabel(r.key)], [], ["Vânzări (bonuri)", r.list.length], ["Sumă fără reducere", r.gross], ["Reduceri", r2(r.disc)], ["Sumă cu reducere (încasat)", r.total], []]
    .concat(Object.entries(r.pay).map(([k,v]) => ["Încasat " + k, v]));
  const ws1 = XLSX.utils.aoa_to_sheet(sum); ws1["!cols"] = [{wch:30},{wch:14}];
  XLSX.utils.book_append_sheet(wb, ws1, "Rezumat");
  const ws2 = XLSX.utils.aoa_to_sheet([["Articol","Cod de bare","Denumire","Cantitate","Sumă fără reducere","Reducere","Sumă cu reducere"]].concat(r.prods.map(p => [p.sku, p.code, p.name, p.qty, p.gross, r2(p.disc), p.net])));
  ws2["!cols"] = [{wch:12},{wch:16},{wch:36},{wch:10},{wch:18},{wch:12},{wch:18}];
  XLSX.utils.book_append_sheet(wb, ws2, "Pe produse");
  const rows = [["Nr. bon","Ora","Articol","Cod de bare","Denumire","Cantitate","Preț","Reducere %","Preț final","Sumă fără reducere","Sumă cu reducere","Plată"]];
  r.list.forEach(s => s.items.forEach(i => rows.push([s.no, new Date(s.date).toLocaleTimeString("ro-RO"), i.sku||"", i.code, i.name, i.qty, i.price, i.disc||0, i.unit ?? i.price, r2(i.price*i.qty), Math.round((i.unit ?? i.price)*100)*i.qty/100, payText(s)])));
  const ws3 = XLSX.utils.aoa_to_sheet(rows); ws3["!cols"] = [{wch:8},{wch:10},{wch:12},{wch:16},{wch:36}];
  XLSX.utils.book_append_sheet(wb, ws3, "Bonuri");
  return wb;
}
$("#rep-xlsx").onclick = () => {
  const r = dayReport($("#rep-date").value);
  saveFile("raport-vanzari-" + r.key + ".xlsx", new Blob([XLSX.write(reportWorkbook(r), {bookType:"xlsx", type:"array"})]));
};

// ---------- raportul pe mail ----------
// Mailul îl face și îl trimite serverul (vanzari_api.php), doar la adresa fixată în baza casa. Îl pot trimite și vânzătorii.
$("#rep-mail").onclick = async () => {
  if (mailing) return;
  const key = $("#rep-date").value, box = $("#rep-msg");
  mailing = true; $("#rep-mail").disabled = true; box.className = "msg";
  try{
    const to = (await api("report_emails")).emails;
    if (!to.length){ msg(box, "Adresa la care pleacă raportul nu e setată pe server.", false); return; }
    // raportul trimis trebuie să fie complet: întâi pleacă bonurile din coadă, apoi se citesc vânzările de pe server
    await flushPending();
    await loadSalesRemote(); renderHistory(); renderReport();
    const r = dayReport(key);
    if (r.list.some(s => s.pending)){ msg(box, "Ziua are bonuri care nu au ajuns încă pe server. Raportul se poate trimite după ce ajung.", false); return; }
    if (!r.list.length){ msg(box, "Nicio vânzare în ziua aleasă.", false); return; }
    if (!await ask("Trimiți raportul din " + dayLabel(key) + "?", `Bonuri: ${r.list.length} · <b>${fmt(r.total)}</b><div class="muted" style="margin-top:6px">Pleacă la: ${esc(to.join(", "))}. Raportul e tabel în mesaj, cu link pentru descărcarea fișierului Excel.</div>`, "Trimite")) return;
    msg(box, "Se trimite…", true);
    const j = await api("report_send", {day:key, count:r.list.length, total:r.total}, 60000);
    msg(box, "Raportul din " + dayLabel(key) + " a plecat la: " + j.to.join(", ") + ". Dacă nu apare în câteva minute, verifică și în Spam.", true);
  }catch(e){ msg(box, "Raportul nu a fost trimis: " + e.message + ". Îl poți descărca și trimite manual.", false); }
  finally{ mailing = false; renderReport(); }
};

// ---------- confirmare (Enter = Da, Esc = Nu) ----------
let askResolve = null;
function ask(title, html, yesLabel, danger){
  $("#ask-title").textContent = title; $("#ask-text").innerHTML = html;
  $("#ask-yes").textContent = (yesLabel || "Da") + " (Enter)";
  $("#ask-yes").className = danger ? "b red" : "b";
  $("#ask-modal").classList.remove("hidden"); $("#ask-yes").focus();
  return new Promise(res => askResolve = res);
}
function askDone(v){ if (!askResolve) return; $("#ask-modal").classList.add("hidden"); const r = askResolve; askResolve = null; r(v); }
const askOpen = () => !!askResolve;
$("#ask-yes").onclick = () => askDone(true);
$("#ask-no").onclick = () => askDone(false);
$("#ask-modal").addEventListener("click", e => { if (e.target.id === "ask-modal") askDone(false); });
document.addEventListener("keydown", e => {
  if (!askOpen()) return;
  if (e.key === "Enter"){ e.preventDefault(); e.stopImmediatePropagation(); if (!e.repeat && !justScanned()) askDone(true); }
  else if (e.key === "Escape"){ e.preventDefault(); e.stopImmediatePropagation(); askDone(false); }
  else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey){
    // a început o scanare cât era deschisă întrebarea: o închidem și lăsăm codul să ajungă în câmpul de scanare
    askDone(false); kbBuf = ""; if (scanActive()){ $("#scan-input").focus(); }
  }
}, true);

// Enter cu câmpul de scanare gol = „Încasăm?”; al doilea Enter încasează. Enter-ul venit imediat după o scanare e al scanerului.
function payByEnter(){ if (!justScanned() && !quickOpen()) askPay(); }
async function askPay(){
  if (!cart.length || askOpen()) return;
  const t = cartTotals();
  const pc = payChoice(t.total); if (!pc) return;
  const ok = await ask("Încasăm?", `Total: <b style="font-size:22px">${fmt(t.total)}</b><div class="muted">${cart.reduce((a,l) => a + l.qty, 0)} produse · plată: ${esc(payText({...pc, total:t.total}))}</div>`, "Încasează");
  if (ok) $("#cart-pay").click(); else $("#scan-input").focus();
}

// ---------- eliminare bon (bon greșit) ----------
// Bonul nu se șterge definitiv: se marchează „eliminat”, dispare din rapoarte și din istoric
// și poate fi văzut cu „Arată bonurile eliminate”.
const activeSales = () => sales.filter(s => !s.deleted);
async function deleteSale(no){
  const s = sales.find(x => String(x.no) === String(no)); if (!s || s.deleted) return;
  if (!isAdmin()){ toast("Bonurile le poate elimina doar administratorul."); return; }
  if (s.pending){ toast("Bonul nu a ajuns încă pe server; se poate elimina după trimitere."); return; }
  const ok = await ask("Elimini bonul nr. " + s.no + "?", `${new Date(s.date).toLocaleString("ro-RO")} · <b>${fmt(s.total)}</b><div class="muted" style="margin-top:6px">Bonul dispare din istoric și din rapoarte. Rămâne vizibil la „Arată bonurile eliminate”.</div>`, "Elimină", true);
  if (!ok) return;
  try{ const j = await api("sale_delete", {id:s.no}); s.deleted = j.deleted || new Date().toISOString(); }
  catch(e){ toast("Bonul nu a fost eliminat: " + e.message); return; }
  renderHistory(); renderReport();
  toast("Bonul nr. " + s.no + " a fost eliminat.");
}

// ---------- vizualizare bon ----------
function showReceipt(no){
  const s = sales.find(x => String(x.no) === String(no)); if (!s) return;
  renderReceipt(s);
}
function renderReceipt(s){
  shownSale = s; $("#rc-link-box").classList.add("hidden");
  const items = s.items.map(i => {
    const unit = i.unit ?? i.price, gross = Math.round(i.price*100)*i.qty/100, net = Math.round(unit*100)*i.qty/100;
    return `<div class="it"><div>${esc(i.name)}</div>
      <div class="sub">${i.sku && String(i.sku) !== String(i.code) ? "art. " + esc(i.sku) + " · " : ""}${esc(i.code)}</div>
      <div class="ln"><span>${i.qty} × ${fmt(i.price)}</span><span>${fmt(gross)}</span></div>
      ${i.disc ? `<div class="ln sub"><span>Reducere ${i.disc}%</span><span>−${fmt(r2(gross - net))}</span></div>` : ""}
      ${i.disc ? `<div class="ln"><span>Cu reducere</span><span>${fmt(net)}</span></div>` : ""}</div>`;
  }).join("");
  const qty = s.items.reduce((a,i) => a + i.qty, 0);
  $("#receipt").innerHTML = `<div class="rc">
    <h3 id="rc-title">Bon nr. ${esc(s.no)}${s.pending ? " (netrimis)" : ""}${s.deleted ? " (ELIMINAT)" : ""}</h3>
    <div class="c">${new Date(s.date).toLocaleString("ro-RO")}</div>
    <hr>${items}<hr>
    <div class="ln"><span>Produse</span><span>${qty} buc. (${s.items.length} poziții)</span></div>
    <div class="ln"><span>Sumă fără reducere</span><span>${fmt(s.gross ?? s.total)}</span></div>
    <div class="ln"><span>Reducere</span><span>−${fmt(s.discount || 0)}</span></div>
    <hr>
    <div class="ln tot"><span>TOTAL</span><span>${fmt(s.total)}</span></div>
    ${s.pay === "mixt" ? `<div class="ln"><span>Plată</span><span>Mixt</span></div>
    <div class="ln"><span>Numerar</span><span>${fmt(s.cash)}</span></div>
    <div class="ln"><span>Card</span><span>${fmt(r2(s.total - s.cash))}</span></div>` : `<div class="ln"><span>Plată</span><span>${esc(payText(s))}</span></div>`}</div>`;
  $("#receipt-modal").classList.remove("hidden");
  $("#rc-close").focus();
}
let shownSale = null;
// ---------- bon trimis ca link ----------
// Datele bonului stau în adresa linkului (?b=…), comprimate; nu se salvează nicăieri pe server.
const b64u = bytes => { let s = ""; bytes.forEach(b => s += String.fromCharCode(b)); return btoa(s).replace(/\+/g,"-").replace(/\//g,"_").replace(/=+$/,""); };
const unb64u = str => { const s = atob(str.replace(/-/g,"+").replace(/_/g,"/")); return Uint8Array.from(s, c => c.charCodeAt(0)); };
async function pipeBytes(bytes, stream){ return new Uint8Array(await new Response(new Blob([bytes]).stream().pipeThrough(stream)).arrayBuffer()); }
// Format compact: [nr, timp (secunde, baza 36), plată 0/1/2 (numerar/card/mixt), [[denumire, articol, cod, cant., preț în bani, reducere %], ...]].
// Sumele se recalculează la deschidere, la fel ca în aplicație.
async function encodeSale(s){
  const o = [s.no, Math.floor(new Date(s.date).getTime()/1000).toString(36), s.pay === "mixt" ? 2 : s.pay === "card" ? 1 : 0,
    s.items.map(i => { const a = [i.name, i.sku || "", i.code, i.qty, Math.round(i.price*100)]; if (i.disc) a.push(i.disc); return a; })];
  if (s.pay === "mixt") o.push(Math.round(s.cash*100));   // la mixt: numerarul, în bani
  const raw = new TextEncoder().encode(JSON.stringify(o));
  if (window.CompressionStream){ try{ return "y" + b64u(await pipeBytes(raw, new CompressionStream("deflate-raw"))); }catch(e){} }
  return "x" + b64u(raw);
}
async function decodeSale(str){
  let bytes = unb64u(str.slice(1));
  if (str[0] === "z" || str[0] === "y") bytes = await pipeBytes(bytes, new DecompressionStream("deflate-raw"));
  const o = JSON.parse(new TextDecoder().decode(bytes));
  if (str[0] === "y" || str[0] === "x"){
    const items = o[3].map(a => { const p = {name:a[0], sku:a[1], code:a[2], qty:a[3], price:a[4]/100, disc:a[5] || 0}; p.unit = finalPrice(p); return p; });
    const gross = items.reduce((t,i) => t + Math.round(i.price*100)*i.qty, 0) / 100;
    const total = items.reduce((t,i) => t + Math.round(i.unit*100)*i.qty, 0) / 100;
    return {no:o[0], date:new Date(parseInt(o[1], 36)*1000).toISOString(), pay:o[2] === 2 ? "mixt" : o[2] ? "card" : "numerar", cash:o[2] === 2 ? o[4]/100 : undefined, items, gross, total, discount:r2(gross - total)};
  }
  return {no:o.n, date:o.d, pay:o.p, gross:o.g, discount:o.x, total:o.t,   // linkuri vechi
    items:o.i.map(a => ({name:a[0], sku:a[1], code:a[2], qty:a[3], price:a[4], disc:a[5], unit:a[6]}))};
}
// Linkul folosește „?b=” (nu „#b=”): unele programe de e-mail și aplicația instalată pe telefon pierd sau ignoră partea de după #.
async function receiptLink(s){ return new URL("bon.html", location.href).href.split("?")[0] + "?b=" + await encodeSale(s); }
// Citește codul bonului din adresă: ?b=… (linkuri noi) sau #b=… (linkuri vechi), tolerant la %3D, spații și rânduri rupte.
function sharedCode(){
  const q = new URLSearchParams(location.search);
  let v = q.get("b") || q.get("bon");
  if (!v){
    let h = location.hash; try{ h = decodeURIComponent(h); }catch(e){}
    const m = h.match(/^#(?:b|bon)=(.*)$/s); if (m) v = m[1];
  }
  if (v == null) return null;
  return v.replace(/[^A-Za-z0-9_-]/g, "");
}
$("#rc-share").onclick = async () => {
  if (!shownSale) return;
  const url = await receiptLink(shownSale);
  const title = "Bon nr. " + shownSale.no + " · " + fmt(shownSale.total);
  if (navigator.share){
    try{ await navigator.share({title, text:title, url}); return; }
    catch(e){ if (e && e.name === "AbortError") return; }
  }
  $("#rc-link").value = url; $("#rc-link-box").classList.remove("hidden");
  try{ await navigator.clipboard.writeText(url); }catch(e){ $("#rc-link-box .muted").textContent = "Copiază linkul de mai jos și lipește-l în Viber, Telegram sau SMS:"; }
  $("#rc-link").select();
};
// Deschis din link: arată doar bonul.
async function openSharedReceipt(){
  const code = sharedCode();
  if (code == null) return false;
  document.body.classList.add("shared-view");
  try{ if (!/^[xyzj]/.test(code)) throw new Error("cod"); renderReceipt(await decodeSale(code)); }
  catch(e){ $("#receipt").innerHTML = `<div class="rc"><h3>Bonul nu poate fi deschis</h3><div class="c">Linkul este incomplet sau deteriorat.</div></div>`; $("#receipt-modal").classList.remove("hidden"); }
  $("#rc-close").classList.add("hidden"); $("#rc-share").classList.add("hidden");
  return true;
}
// Aplicația deja deschisă (ex. instalată pe telefon) primește un link de bon doar ca schimbare a părții de după #.
window.addEventListener("hashchange", () => { if (sharedCode() != null) location.reload(); });
const closeReceipt = () => { if (!document.body.classList.contains("shared-view")) $("#receipt-modal").classList.add("hidden"); };
$("#rc-close").onclick = closeReceipt;
$("#rc-print").onclick = () => window.print();
$("#receipt-modal").addEventListener("click", e => { if (e.target.id === "receipt-modal") closeReceipt(); });
document.addEventListener("keydown", e => { if (e.key === "Escape" && !$("#receipt-modal").classList.contains("hidden")) closeReceipt(); });

// ---------- istoric ----------
function renderHistory(){
  const today = new Date().toDateString();
  const t = activeSales().filter(s => new Date(s.date).toDateString() === today);
  const sum = t.reduce((a,s) => a + Math.round(s.total*100), 0) / 100;
  const g = t.reduce((a,s) => a + Math.round((s.gross ?? s.total)*100), 0) / 100;
  $("#hist-summary").textContent = `Azi: ${t.length} vânzări · fără reducere ${fmt(g)} · reduceri ${fmt(Math.round((g-sum)*100)/100)} · încasat ${fmt(sum)}`;
  const showDel = $("#show-deleted").checked;
  const rows = sales.filter(s => showDel || !s.deleted);
  $("#hist-body").innerHTML = rows.slice().sort((a,b) => new Date(b.date) - new Date(a.date)).map(s => `<tr${s.deleted ? ' class="deleted"' : ""}><td>${esc(s.no)}${s.deleted ? `<div class="muted">eliminat</div>` : ""}${s.pending ? `<div class="muted">netrimis</div>` : ""}</td><td>${new Date(s.date).toLocaleString("ro-RO")}${s.seller && isAdmin() ? `<div class="muted">${esc(s.seller)}</div>` : ""}</td>
    <td>${s.items.map(i => esc(i.name) + " ×" + i.qty).join(", ")}</td><td>${esc(payText(s))}</td><td class="n">${s.items.reduce((a,i) => a + i.qty, 0)}${s.items.length > 1 ? `<div class="muted">${s.items.length} poziții</div>` : ""}</td><td class="n">${fmt(s.gross ?? s.total)}</td><td class="n">${fmt(s.discount || 0)}</td><td class="n"><b>${fmt(s.total)}</b></td><td class="n"><button class="b ghost" style="padding:6px 10px" data-bon="${esc(s.no)}">Vezi bon</button>${s.deleted || s.pending || !isAdmin() ? "" : ` <button class="b red" style="padding:6px 10px" data-del-bon="${esc(s.no)}">Elimină</button>`}</td></tr>`).join("");
  $("#hist-body").querySelectorAll("[data-bon]").forEach(b => b.onclick = () => showReceipt(b.dataset.bon));
  $("#hist-body").querySelectorAll("[data-del-bon]").forEach(b => b.onclick = () => deleteSale(b.dataset.delBon));
  $("#hist-empty").classList.toggle("hidden", rows.length > 0);
}
$("#show-deleted").onchange = renderHistory;
$("#sales-export").onclick = () => download("vanzari.csv", "nr;data;articol;cod de bare;denumire;cantitate;pret;reducere %;pret final;suma fara reducere;suma cu reducere;plata\n" +
  activeSales().flatMap(s => s.items.map(i => [s.no, new Date(s.date).toLocaleString("ro-RO"), i.sku||"", i.code, i.name, i.qty, String(i.price).replace(".",","), String(i.disc||0).replace(".",","), String(i.unit).replace(".",","), String(Math.round(i.price*100)*i.qty/100).replace(".",","), String(Math.round(i.unit*100)*i.qty/100).replace(".",","), payText(s)].map(csvCell).join(";"))).join("\n"));

renderCart(); renderProducts(); renderHistory(); renderReport(); renderCatInfo(); renderUser();
// ---------- lucru fără internet ----------
// sw.js păstrează aplicația pe dispozitiv. Când se publică o versiune nouă, ea se descarcă singură
// și pagina se reîncarcă doar când coșul e gol și nu e deschis niciun bon, ca să nu se piardă o vânzare în lucru.
if ("serviceWorker" in navigator && (location.protocol === "https:" || location.hostname === "localhost")){
  let firstInstall = !navigator.serviceWorker.controller;
  let updateReady = false;
  navigator.serviceWorker.register("vanzari_sw.js", {scope:"./"}).then(reg => {
    setInterval(() => reg.update().catch(() => {}), 60*60*1000);
  }).catch(() => {});
  navigator.serviceWorker.addEventListener("controllerchange", () => {
    if (firstInstall){ firstInstall = false; toast("Aplicația este salvată pe acest dispozitiv și se deschide și fără internet."); return; }
    updateReady = true;
  });
  setInterval(() => {
    if (!updateReady || cart.length || quickOpen() || discOpen() || !$("#receipt-modal").classList.contains("hidden")) return;
    const a = document.activeElement;
    if (a && (a.tagName === "INPUT" || a.tagName === "TEXTAREA") && a.value && a.id !== "scan-input") return;
    location.reload();
  }, 3000);
}
(async () => {
  if (sharedCode() != null){ location.replace("bon.html" + location.search + location.hash); return; }   // linkuri de bon vechi
  me = store.get("pos.me", null); mergePending(); renderUser(); showTab("sell");
  await loadMe(); renderUser();
  if (!me){ showTab("login"); return; }
  if (currentTab === "login") showTab(wantedTab);
  const repDay = new URLSearchParams(location.search).get("raport");   // linkul din mail: deschide raportul zilei
  if (/^\d{4}-\d{2}-\d{2}$/.test(repDay || "")){ history.replaceState(null, "", "./"); $("#rep-date").value = repDay; showTab("report"); }
  refreshCatalog(true);
  await loadSalesRemote(); renderHistory(); renderReport();
  flushPending();
  setInterval(() => { if (document.visibilityState === "visible") refreshCatalog(true); }, 5*60*1000);
  setInterval(flushPending, 30*1000);
  window.addEventListener("online", async () => { renderSync(); await flushPending(); if (!salesLoaded){ await loadSalesRemote(); renderHistory(); renderReport(); } });
  window.addEventListener("offline", renderSync);
})();
</script>
</body>
</html>
