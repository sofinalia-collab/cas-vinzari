# Configurarea bazei centrale (Supabase)

Durează aproximativ 15 minute și se face o singură dată.

Cu baza centrală, nomenclatorul încărcat o dată apare pe toate calculatoarele și telefoanele, iar raportul adună vânzările tuturor caselor. Fiecare dispozitiv intră o singură dată cu utilizator și parolă și rămâne conectat. Vânzările merg și fără internet: se salvează pe dispozitiv și se trimit singure când revine conexiunea (sus scrie „sincronizat” sau „N netrimise”). Coșurile amânate rămân pe dispozitivul pe care au fost amânate.

**Dacă proiectul există deja** (cum e `gfyhoefmuyarivucbwom`): sari peste pasul 1. Proiectele gratuite nefolosite o săptămână sunt puse pe pauză de Supabase; dacă vezi „Paused”, apasă **Resume project** și așteaptă câteva minute. Cât timp aplicația e folosită zilnic, proiectul nu se mai oprește.

## 1. Creează proiectul
1. Intră pe https://supabase.com și apasă **Start your project**. Te poți înregistra cu contul GitHub.
2. **New project**:
   - Name: `casa-vanzari`
   - Database Password: alege o parolă și păstreaz-o. Nu trebuie trimisă nimănui.
   - Region: cea mai apropiată (de ex. Frankfurt / Central EU)
3. Apasă **Create new project** și așteaptă 1–2 minute.

## 2. Creează tabelele
1. În meniul din stânga: **SQL Editor**, apoi **New query**.
2. Deschide [supabase/schema.sql](supabase/schema.sql), apasă **Copy raw file**, lipește tot conținutul în editor și apasă **Run**.
3. Trebuie să apară „Success. No rows returned”.

Fișierul se poate rula din nou oricând (de exemplu după o actualizare a aplicației): păstrează produsele, utilizatorii și vânzările.

## 3. Oprește înregistrarea liberă (important)
**Authentication → Sign In / Providers → Email**: dezactivează **Allow new users to sign up** și salvează.
Fără acest pas, oricine ar putea să-și facă singur cont de vânzător.

## 4. Creează utilizatorii
**Authentication → Users → Add user → Create new user**, pentru fiecare persoană:
- Email: `numele@vanzari.local` (de ex. `lilian@vanzari.local`, `ana@vanzari.local`)
- Password: parola persoanei
- bifează **Auto Confirm User**

În aplicație, persoana scrie doar `ana` și parola. Partea `@vanzari.local` se adaugă automat.
Dacă Supabase nu acceptă adresa `@vanzari.local`, folosește adresa de email reală a persoanei. În aplicație se poate scrie și emailul complet.

## 5. Fă-te administrator
**Table Editor → profiles**: la rândul tău schimbă `role` din `seller` în `admin`.
(Sau în SQL Editor: `update profiles set role = 'admin' where name = 'lilian';`)

Ca să oprești accesul unui vânzător, setezi `active` = `false` în același tabel.

## 6. Trimite cele două valori
**Project Settings → API Keys** (sau **Data API**):
- **Project URL**, de forma `https://xxxx.supabase.co`
- cheia **anon public**. Dacă nu o vezi, e în fila **Legacy API Keys**. Se poate folosi și **Publishable key** (`sb_publishable_...`).

Aceste două valori sunt făcute să fie publice: accesul e controlat de regulile din baza de date.
**Nu trimite niciodată** cheia `service_role` / `secret` și nici parola bazei de date.

## Cine ce poate face
| | Fără login | Vânzător | Administrator |
|---|---|---|---|
| Vede nomenclatorul și prețurile | nu | da | da |
| Înregistrare vânzări | nu | da | da |
| Vede vânzările și raportul | nu | doar ale lui | toate casele, pe vânzători |
| Încarcă / modifică nomenclatorul | nu | nu | da |
| Elimină un bon greșit (rămâne vizibil ca „eliminat”) | nu | doar ale lui | oricare |
| Modifică sumele unei vânzări | nu | nu | nu |
