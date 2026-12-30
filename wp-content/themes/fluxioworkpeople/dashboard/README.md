# Modul Kontrolna tabla

Folder `dashboard/`. Učitava se iz `functions.php` (`require_once SMENA_DIR . '/dashboard/dashboard.php'`).

| Fajl | Šta radi |
|---|---|
| `dashboard.php` | učitavanje, nove stranice i shortcode-ovi, okvir oko ekrana (filter `smena_ekran_html`) |
| **`inc/tabovi.php`** | **tabovi bočnog menija po ulozi** – naziv, ikonica, redosled, podstranice |
| `inc/sacuvano.php` | sačuvani oglasi (radnik) / sačuvani radnici (poslodavac) – dugme na karticama |
| `inc/obavestenja.php` | obaveštenja o poslovima (Job Alert) + dnevni imejl sa novim oglasima |
| `inc/nalog.php` | promena imejla i lozinke, brisanje naloga |
| `views/okvir.php` | bočni meni (desktop) / fioka sleva (mobilni) + gornja traka (pretraga, zvono, dugme) |
| `views/pregled.php` | Kontrolna tabla: 4 statistike, liste, brze veze |
| `views/sacuvano.php`, `obavestenja.php`, `podesavanja.php`, `obrisi-nalog.php` | ekrani tabova |

## Tabovi

Bočni meni, odozgo nadole: ime i **popunjenost profila** (na vrhu, sa „Dopuni profil →“), zatim sve stranice naloga – **sve iz „Brze veze“ je i u meniju** – pa Pomoć i Odjavi se. **Obriši nalog** je izdvojen skroz na dnu, ispod linije, manjim slovima.

**Poslodavac:** Kontrolna tabla · Moj profil · Moji oglasi · Poruke · Objavi oglas · Šabloni · Pronađi radnike · Sačuvani radnici · Istorija i podaci · Ocene i pouzdanost · Pretplata · Podešavanja naloga · (dno) Obriši nalog

**Radnik:** Kontrolna tabla · Moj profil · CV · Prijave i pozivi · Moj raspored · Poruke · Obaveštenja o poslovima · Sačuvani oglasi · Istorija i podaci · Ocene i pouzdanost · Paketi · Podešavanja naloga · (dno) Obriši nalog

- `'veza' => true` – stavka je samo link (npr. „Pronađi radnike“ → berza radnika): ta strana nije stranica kontrolne table (nema bočni meni, nije zaštićena ni `noindex`).
- `'pod' => [ … ]` – stranice koje nisu u meniju, a pripadaju tabu (u meniju se tada označi taj tab). Trenutno se ne koristi.

Promena naziva ili redosleda: `smena_dash_tabovi()` u `inc/tabovi.php` (ili filter `smena_dash_tabovi`). Nov tab = nova stranica + red u nizu.

## Navigacija

Zaglavlje sajta i donji meni su **isti na svim stranicama**, i u kontrolnoj tabli. Bočni meni naloga je ispod zaglavlja; na mobilnom je u fioci, a otvara ga traka „☰ naziv taba".
`pretplata` i `ocene` su tabovi, ali ostaju **javne** stranice (`smena_dash_javne_stranice()`).

## Kako radi okvir

Svaki ekran aplikacije je shortcode (`inc/shortcodes.php`). Ako je korisnik radnik/poslodavac i stranica je tab ili podstranica, HTML ekrana se umota u `views/okvir.php` (ispod zaglavlja sajta). Podnožje sajta se u kontrolnoj tabli ne prikazuje. Sami ekrani se ne menjaju.

## Sačuvano

- User meta `smena_sacuvano` – niz ID-jeva (najviše 200), najnovije prvo.
- `smena_sacuvano_dugme( $post_id, $klasa )` – oznaka (oglas) ili srce (radnik); gost dobija link na prijavu.
- Radnik čuva samo oglase, poslodavac samo radnike (proverava se pri čuvanju).

## Obaveštenja o poslovima

- User meta `smena_obavestenja`: naziv, zanimanje, grad, vrsta, učestalost (dnevno/nedeljno), vreme poslednjeg slanja. Najviše 10.
- WP-Cron `smena_obavestenja_sat` jednom dnevno: za svako obaveštenje kome je došao red šalje imejl samo sa **novim** oglasima (objavljenim posle poslednjeg slanja). Bez novih oglasa – bez imejla.
- U tabeli se vidi koliko otvorenih oglasa trenutno odgovara pretrazi (link vodi na berzu sa tim filterima).

## Nalog

- Podešavanja: novi imejl i/ili nova lozinka (min. 8 znakova), uvek uz trenutnu lozinku. Upis u istoriju.
- Brisanje: lozinka + reč „OBRIŠI". Profil ostaje kao „Obrisan nalog" (nacrt, bez kontakta, slike i CV-a), da dogovori i ocene drugih ne izgube smisao; WP korisnik se briše, a njegove objave se prebacuju administratoru. Administrator ne može da obriše sebe odavde.

## Izgled

Stilovi su u `src/izgled.css` (`.smena-dash*`, `.smena-stat*`, `.smena-tabela`, `.smena-fioka`). Boje u `src/tokeni.css`.
