# Casa de vânzări pe casa.sofinalia.md

Versiunea care rulează pe serverul companiei. Nomenclatorul și vânzările stau în baza MySQL a subdomeniului;
pe telefon/calculator rămân doar copia nomenclatorului, coada vânzărilor netrimise și coșurile amânate.

## Fișiere de încărcat (toate în rădăcina casa.sofinalia.md)
`python3 casa/build.py` scrie în `casa/upload/` exact fișierele de încărcat, cu numele finale:

| Fișier | Ce este |
|---|---|
| `auth.php` | Intrarea comună pentru toate paginile casa (utilizator + parolă, „ține-mă minte” 60 de zile). Primul cont creat devine administrator. |
| `utilizatori.php` | Conturile (doar administratorul): cont nou, parolă, rol, dezactivare. |
| `index.php` | Aplicația, pagina principală (https://casa.sofinalia.md/) (sursa: `src/vanzari.html`). |
| `vanzari_api.php` | Datele aplicației (JSON). |
| `vanzari_sw.js` | Service worker: aplicația se deschide și fără internet. |
| `vanzari_manifest.json`, `vanzari_icon192.png`, `vanzari_icon512.png`, `vanzari_apple.png` | Instalare pe ecranul telefonului. |
| `bon.html` | Bonul trimis clientului ca link. Datele sunt în link; pagina nu citește nimic de pe server. |

`_core/db.php` există deja pe server (legătura cu baza); nu se încarcă și nu se modifică.

## Bază
Tabelele sunt create prin conectorul MCP (`schema.sql` e doar evidența lor): `db_users`, `db_auth_tokens`, `db_auth_log`,
`db_vz_products`, `db_vz_sales`, `db_vz_sale_items`. Orele sunt ora Moldovei.

## Fără internet
- Orice vânzare se salvează întâi pe dispozitiv (coada `pos.pending`), apoi se trimite. Fără internet sau cu sesiunea expirată rămâne în coadă
  și pleacă automat la revenirea legăturii (la 30 s, la evenimentul „online” și la pornire).
- Fiecare vânzare are un `client_id` unic; serverul o înregistrează o singură dată, oricâte trimiteri ar fi.
- Vânzările din coadă pleacă doar sub utilizatorul care le-a făcut.

## Roluri
- **vânzător** (`user`): vinde, vede prețurile și vânzările lui.
- **administrator** (`admin`): încarcă nomenclatorul, vede toate vânzările (90 de zile în aplicație), elimină bonuri (logic: `deleted_at`), gestionează conturile.

Bibliotecile ZXing 0.21.3 și SheetJS 0.18.5 se încarcă de pe cdn.jsdelivr.net (cu verificare `integrity`) și se păstrează pe dispozitiv de service worker.
