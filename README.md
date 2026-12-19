# Casa de vânzări (prototip)

Aplicație web pentru vânzări pe telefon și calculator: scanezi codul de bare (camera telefonului sau scaner USB), produsul intră în coș cu reducerea lui, iar vânzarea se înregistrează.

**Două moduri de lucru:**
- **Fără bază centrală** (`config.js` gol): prototip, iar datele stau doar în browserul fiecărui dispozitiv.
- **Cu bază comună Supabase** (`config.js` completat): fără parole pentru vânzători. Nomenclatorul se încarcă o singură dată, cu codul de administrator, și apare pe toate dispozitivele; vânzările tuturor caselor ajung în bază (și cele făcute fără internet, când revine conexiunea), iar cu codul de administrator le vezi și le descarci. Configurarea e descrisă în [SUPABASE.md](SUPABASE.md).

Prețurile și vânzările nu se salvează niciodată în acest repository public.

## Funcții
- Cu baza comună: fiecare vânzare se salvează întâi pe dispozitiv și apoi se trimite în bază, deci nu se pierde fără internet și nu se dublează. Fiecare casă are un nume (fila Produse), care apare în raport.
- Scanare: cameră (BarcodeDetector sau ZXing) și scaner USB (Enter, Tab sau fără terminator; prinde codul și când focusul nu e în câmp).
- Import nomenclator din Excel (.xlsx/.xls) sau CSV: Articol, Denumire, Cod de bare, Preț, Reducere (%). Antetele se recunosc și în rusă.
- Coș: sumă fără reducere, reducere, sumă cu reducere; plată numerar, card sau mixt; coșuri amânate (doar pe dispozitivul local).
- Raport zilnic pe fiecare zi, cu export Excel (Rezumat, Pe produse, Bonuri). Istoric și export CSV.

## Fără internet
După prima deschidere cu internet, `sw.js` (service worker) păstrează aplicația pe dispozitiv, așa că se deschide și merge fără internet. Vânzările, nomenclatorul și rapoartele stau oricum local. Când se publică o versiune nouă, ea se descarcă singură la următoarea deschidere cu internet, iar pagina se reîncarcă doar când coșul e gol.

## Construire
`python3 build.py` inserează bibliotecile din `vendor/` în `src/app.html` și scrie `index.html` (un singur fișier), apoi scrie `sw.js` cu lista fișierelor păstrate offline și o versiune calculată din conținutul lor. Rulează-l după orice modificare, altfel telefoanele rămân pe versiunea veche.

## Presupuneri de confirmat
- Reducerea este în procente.
- Unde se salvează vânzările în versiunea reală (1C, Google Sheets sau server propriu).
- Bonul fiscal (casa de marcat) nu este acoperit.

Biblioteci incluse: [@zxing/library](https://github.com/zxing-js/library) 0.21.3 și [SheetJS](https://sheetjs.com) 0.18.5 (Apache-2.0), [supabase-js](https://github.com/supabase/supabase-js) 2.118.0 (MIT); licențele sunt în `vendor/`.
