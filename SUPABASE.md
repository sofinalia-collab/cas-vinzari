# Configurarea bazei comune (Supabase), fără parole pentru vânzători

Cu baza comună, nomenclatorul încărcat o dată apare pe toate calculatoarele și telefoanele, iar vânzările tuturor caselor ajung în același loc, de unde le descarci.

- Vânzătorii nu au nevoie de cont sau parolă: deschid aplicația și vând.
- Vânzările merg și fără internet: se salvează pe dispozitiv și se trimit singure când revine conexiunea (sus scrie „sincronizat” sau „N netrimise”). Aceeași vânzare nu se dublează.
- Încărcarea nomenclatorului și vederea vânzărilor tuturor caselor cer un **cod de administrator**, pe care îl știi doar tu. Îl introduci o dată, în fila Produse, pe dispozitivul tău.
- Fiecare casă își vede în Istoric și Raport doar vânzările ei și își poate elimina un bon greșit. Bonul eliminat rămâne în bază, marcat „eliminat”.
- Coșurile amânate rămân pe dispozitivul pe care au fost amânate.

**De știut:** aplicația e publică. Oricine are linkul poate vedea nomenclatorul cu prețuri și ar putea trimite vânzări false. Nu poate însă schimba nomenclatorul, vedea vânzările sau șterge vânzările altora fără codul de administrator.

## 1. Pornește proiectul
Intră pe https://supabase.com/dashboard și deschide proiectul (`gfyhoefmuyarivucbwom`).
Dacă scrie „Paused”, apasă **Resume project** și așteaptă câteva minute. Supabase pune pe pauză proiectele gratuite cu prea puțină activitate într-o săptămână; câteva accesări pe zi îl țin de obicei pornit.

(Dacă nu ai încă proiect: **New project**, Name `casa-vanzari`, o parolă a bazei pe care o păstrezi, Region Central EU, apoi **Create new project**.)

## 2. Creează tabelele
1. În meniul din stânga: **SQL Editor**, apoi **New query**.
2. Deschide [supabase/schema.sql](supabase/schema.sql), apasă **Copy raw file**, lipește tot în editor și apasă **Run**.
3. Trebuie să apară „Success. No rows returned”.

Fișierul se poate rula din nou oricând (de exemplu după o actualizare a aplicației): păstrează produsele și vânzările.

## 3. Alege codul de administrator
În **SQL Editor**, într-o interogare nouă, scrie (cu codul tău în loc de `codul-tau`, minim 6 caractere) și apasă **Run**:

```sql
select public.set_admin_code('codul-tau');
```

Trebuie să apară „Codul de administrator a fost setat”. Codul nu se trimite nimănui. Ca să-l schimbi, rulezi din nou aceeași linie cu alt cod.

## 4. Trimite cheia publică
**Project Settings → API Keys**: cheia **anon public** (în fila **Legacy API Keys**) sau **Publishable key** (`sb_publishable_...`).
Cheia aceasta e făcută să fie publică. **Nu trimite niciodată** cheia `service_role` / `secret`, parola bazei sau codul de administrator.

## Cine ce poate face
| | Oricine are aplicația | Cu codul de administrator |
|---|---|---|
| Vede nomenclatorul și prețurile | da | da |
| Înregistrează vânzări | da | da |
| Vede vânzările și raportul | doar ale casei lui | toate casele, cu suma pe fiecare casă |
| Încarcă / modifică nomenclatorul | nu | da |
| Elimină un bon greșit (rămâne vizibil ca „eliminat”) | doar ale casei lui | oricare |
| Modifică sumele unei vânzări | nu | nu |
