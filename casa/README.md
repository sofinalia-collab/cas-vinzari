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
| `vanzari_preturi.php` | Prețurile articolului pe cosmeticshop.md și myskin.md (fila Preț). Citește vizualizarea `db_site_prices` (vezi mai jos). |
| `vanzari_sw.js` | Service worker: aplicația se deschide și fără internet. |
| `vanzari_manifest.json`, `vanzari_icon192.png`, `vanzari_icon512.png`, `vanzari_apple.png` | Instalare pe ecranul telefonului. |
| `bon.html` | Bonul trimis clientului ca link. Datele sunt în link; pagina nu citește nimic de pe server. |

`_core/db.php` există deja pe server (legătura cu baza); nu se încarcă și nu se modifică.

## Bază
Tabelele sunt create prin conectorul MCP (`schema.sql` e doar evidența lor): `db_users`, `db_auth_tokens`, `db_auth_log`,
`db_vz_products`, `db_vz_sales`, `db_vz_sale_items`, `db_vz_settings`, `db_vz_mail_log`, `db_vz_quick`. Orele sunt ora Moldovei.

## Fără internet
- Orice vânzare se salvează întâi pe dispozitiv (coada `pos.pending`), apoi se trimite. Fără internet sau cu sesiunea expirată rămâne în coadă
  și pleacă automat la revenirea legăturii (la 30 s, la evenimentul „online” și la pornire).
- Fiecare vânzare are un `client_id` unic; serverul o înregistrează o singură dată, oricâte trimiteri ar fi.
- Vânzările din coadă pleacă doar sub utilizatorul care le-a făcut.

## Roluri
- **vânzător** (`user`): vinde, vede lista de produse cu preț și reducere și vânzările lui. Nu poate importa, adăuga, modifica sau șterge produse (blocat și în `vanzari_api.php`).
- **administrator** (`admin`): încarcă nomenclatorul, vede toate vânzările (90 de zile în aplicație), elimină bonuri (logic: `deleted_at`), gestionează conturile.

Bibliotecile ZXing 0.21.3 și SheetJS 0.18.5 se încarcă de pe cdn.jsdelivr.net (cu verificare `integrity`) și se păstrează pe dispozitiv de service worker.

## Produse rapide (fila Vânzare)
- Butonul „⚡ Produse rapide” deschide o fereastră cu poze; o apăsare pe produs = o bucată în coș.
- Produsele le alege administratorul în fila Produse (butonul „⚡ Rapide” de la fiecare produs); lista e comună pentru toate dispozitivele.
- Pozele: adresa pozei de pe site (`photo`, completată prin MCP după articol) sau poza încărcată de administrator din fila Produse (`photo_data`), care are prioritate.
  Un produs nou în nomenclator nu primește singur poza de pe site: `db_site_prices` nu are coloană cu poza.
- Lista și pozele stau în `db_vz_quick`, legate prin codul de bare, deci rămân după un import Excel nou.

## Reducerea la un produs deja încărcat (fila Produse)
- Administratorul apasă pe valoarea din coloana Reducere, pune procentul (0-100) și salvează (`disc_set`). Doar procente, nu lei.
- Celelalte dispozitive văd reducerea la următoarea actualizare a listei (cel mult 5 minute). Bonurile vechi și produsele deja puse în coș nu se schimbă.
- La importul Excel, o celulă goală la Reducere (sau lipsa coloanei) păstrează reducerea din bază; un număr, inclusiv 0, o înlocuiește.

## Raportul pe mail (fila Raport)
- Butonul „Trimite pe mail” trimite raportul zilei prin `casa_mail()` din `_core/mail.php` (SMTP-ul companiei, expeditor noreply@sofinalia.md), nu prin `mail()` din PHP.
- `casa_mail()` nu are atașamente: raportul e tabel în mesaj (în rusă, regula casa pentru scrisorile interne), cu linkul `/?raport=AAAA-LL-ZZ`,
  care deschide raportul zilei după intrare; de acolo se descarcă fișierul Excel.
- Adresa destinatarului e fixă: rândul `report_emails` din `db_vz_settings` (se schimbă doar prin MCP; nu se scrie în repository, care e public).
  Trimit și administratorul (toate vânzările), și vânzătorii (doar vânzările lor).
- Datele din mesaj se citesc din bază. Dacă nu coincid cu raportul de pe dispozitiv, mailul nu pleacă.
- Fiecare încercare se scrie în `db_vz_mail_log` (`ok` = serverul a preluat mesajul, nu că a ajuns în căsuță). Cel mult 20 pe oră de un utilizator.

## Prețuri pe site-uri (fila Preț)
La scanarea codului de bare sau la scrierea articolului, fila **Preț** arată sub prețul casei prețul de pe cosmeticshop.md și myskin.md:
prețul de acum, prețul întreg tăiat, dacă se poate comanda și diferența față de casă.
- Site-urile nu au coduri de bare. Legătura e prin **articol** (articolul din 1C = `vendor_code` pe site, la produs sau la variație).
  Codul de bare se transformă în articol prin nomenclatorul casei, deci nomenclatorul trebuie să aibă articolul real din 1C.
- Un articol care lipsește din nomenclator se caută direct pe site-uri.
- Sursa e vizualizarea `db_site_prices` din baza casa (făcută de IT; doar citire): site, product_id, var_id (0 = fără variație),
  vendor_code, title_ru/ro, option_ru/ro, price, base_price, active, archive, is_in_stock, qty. Se arată toate rândurile articolului (fără archive = 1),
  cu site-ul și opțiunea lor; „se poate comanda” = active = 1 și is_in_stock = 1.
- Ordinea căutării (regula Lilian, 22.12.2026): întâi articolul din nomenclator (dacă diferă de codul de bare); dacă nu se găsește,
  din codul de bare (12-14 cifre) ultimele 6 cifre, apoi 7, apoi 8, ca articol exact. Se arată potrivirea de la primul pas reușit și, marcate
  „altă potrivire”, cele de la pașii următori: 67 de articole de 7-8 cifre au ultimele 6 cifre la fel ca alt articol (verificat 22.12.2026).
- Nimic găsit: câmp pentru articolul scris de mână. Cod de bare absent din nomenclator: mesaj „nu este înregistrat”.
- Doar online; nimic nu se scrie în bazele site-urilor.
