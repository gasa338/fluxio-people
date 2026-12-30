# Dnevnik rada – Smena (tema fluxioworkpeople)

Zbirni pregled svega što je urađeno na projektu. Dopunjava se posle svakog zadatka:
najnoviji unos je **na dnu**. Svaki unos ima zahtev, šta je urađeno, izmenjene fajlove i otvorena pitanja.

Povezani dokumenti:
- [../readme.txt](../readme.txt) – instalacija i struktura teme
- [NAPLATA.md](NAPLATA.md) – kako radi naplata
- [WOOCOMMERCE-PODESAVANJE.md](WOOCOMMERCE-PODESAVANJE.md) – podešavanje WooCommerce-a
- [BAZA-PODATAKA.md](BAZA-PODATAKA.md) – meta tabele i funkcije za rad sa podacima
- [UVOZ-PODATAKA.md](UVOZ-PODATAKA.md) – bulk uvoz test podataka
- [STRANICE-I-SEO.md](STRANICE-I-SEO.md) – informativne stranice, meniji, SEO
- [RADNIK-DOSTUPNOST.md](RADNIK-DOSTUPNOST.md) – dostupnost po satima, više zanimanja
- [PROMO-PERIOD.md](PROMO-PERIOD.md) – promo period
- [OGLAS-I-LOKAL.md](OGLAS-I-LOKAL.md) – oglas preuzima podatke lokala
- [../chat/README.md](../chat/README.md) – modul čet (pregovor, brza pitanja)
- [../planer/README.md](../planer/README.md) – modul planer (kalendar, preklapanje, podsetnici, privatni raspored)
- [DIZAJN.md](DIZAJN.md) – dizajn sistem (tokeni, fontovi, komponente)

---

## Unos 1 – Izrada teme i aplikacije (2026-12-05)

### Zahtev
Tema `fluxioworkpeople` po standardu Twenty Twenty-Five. Ekrani prema `figma.html` (mobilni), uz desktop verziju.
Nezavisni CPT-ovi za poslodavce i radnike (konobari, šankeri, kuvari…) sa poljima iz formi. Tailwind za CSS.
Jednostavne, „školske" funkcije, grupisane po fajlovima.

Specifikacija Smena:
- profil i dosije radnika, profil poslodavca, oglasi;
- berza poslova i berza radnika: dve kartice u redu, sortirano po oceni;
- obavezne ocene u oba smera, penali za obe strane;
- pretraga po adresi;
- pretplata za poslodavce, plaćena oznaka „traži posao" za radnike;
- jedan nalog na jednom uređaju;
- čet u aplikaciji;
- plaćanje kasnije.

### Urađeno
- **Struktura blok teme (TT25):**
  - `theme.json` v3: boje iz Figme, self-hosted font REM. Stilovi naslova i linkova su uklonjeni jer su nadjačavali Tailwind.
  - `templates/`: front-page, single-oglas, single-radnik, single-poslodavac, page, page-no-title, page-tekst, single, index, archive, search, 404.
  - `parts/`: header, footer.
- **CPT-ovi:**
  - `radnik` (adresa `/radnik/`), `poslodavac` (`/lokal/`), `oglas` (`/smena/`);
  - pomoćni: `prijava`, `ocena`, `poruka`.
- **Sva polja na jednom mestu:** `smena_fields()` u `inc/fields.php`. Ista definicija služi za admin meta box, frontend formu, validaciju i čuvanje. Meta ključevi imaju prefiks `_smena_`.
- **Ekrani** (shortcode + `views/*.php`):
  - berza poslova i berza radnika (filteri: grad, period, zanimanje, tip lokala, doba dana);
  - detalji oglasa, radnika i lokala;
  - objava smene, moje smene, poruke (čet), profil, ocene, pretplata, prijava, registracija.
- **Blok `smena/ekran`:** koriste ga šabloni umesto shortcode bloka, da ne bi bilo viška `<p>` i `<br>`.
- **Tok smene:** prijava radnika ili poziv poslodavca → dogovor → potvrda obe strane → završena.
  - Ishodi sa penalom: otkazana (razlog je obavezan) ili nedolazak.
  - Ishodi bez penala: odbijena ili povučena.
- **Ocene:**
  - obavezne u oba smera, a dok se ne ocene završene smene, ne može nova prijava niti objava;
  - prosek ocene određuje redosled na berzama.
- **Penali:** posle `SMENA_PENAL_LIMIT` (3) prekršaja nalog se ograničava.
- **Vidljivost:**
  - fotografiju, kontakt i dnevnicu radnika vidi samo poslodavac sa pretplatom;
  - zaradu i tačnu adresu oglasa vide samo prijavljeni korisnici.
- **Jedan uređaj:** pri prijavi se gase sve ostale sesije (`WP_Session_Tokens::destroy_others`).
- **Uloge i pristup:** uloge `radnik` i `poslodavac`; app korisnici nemaju pristup wp-adminu niti admin bar.
- **Plaćanje (privremeno):** stub – korisnik šalje zahtev, a admin ručno upisuje datum isteka.
- **Tailwind v4:** `src/tailwind.css` se gradi u `assets/css/smena.css` komandom `npm run build`.
- **Aktivacija teme:** pravi 10 stranica aplikacije i 2 uloge.

### Ispravljeno usput
- `?oglas=` se sudarao sa imenom CPT-a (404) → preimenovano u `?oglas_id=`.
- Element stilovi iz theme.json su gazili Tailwind klase → uklonjeni.
- Nacrt oglasa bez pretplate je vodio na stranicu pretplate → pretplata se sada traži samo za objavu.

### Provereno
- PHP lint je čist.
- Kroz CLI i HTTP testirani su registracija, profil, prijava, poziv, čet, ocene, penali i pravilo jednog uređaja.
- Snimci ekrana za mobilni i desktop.
- Test podaci su obrisani.

### Otvoreno / ograničenja
- Udaljenost u km se ne računa (pretraga ide po tekstu grada/opštine).
- Nema potvrde imejla pri registraciji.
- Ekran „berza radnika" u figma.html je kopija profila radnika, pa je urađen po uzoru na berzu poslova.
- Nekorišćeni TT25 patterns, styles i parts su ostali u temi.

---

## Unos 2 – Priprema za WooCommerce naplatu (2026-12-06)

### Zahtev
- Zbirni dnevnik rada u jednom fajlu, koji se dopunjava posle svakog odgovora.
- Naplata preko WooCommerce-a, na dva načina: pouzećem ili uplatom na račun. Kod uplate na račun nalog postaje aktivan tek kada uplata legne.
- Mesečna pretplata sa koje korisnik može da se odjavi. Ako uplata za sledeći mesec ne stigne, nema plaćenih opcija.
- Pitanje: da li je potreban dodatni plugin za mesečnu pretplatu?
- Podešavanje WooCommerce-a i funkcionalnosti naplate opisati u posebnim dokumentima.

### Odgovor na pitanje o pluginu
**Nije potreban.** *WooCommerce Subscriptions* je koristan tek uz automatsko skidanje novca sa kartice. Kod uplate na račun i pouzeća kupac ionako sam plaća svaki mesec, a pamćenje isteka, podsetnike i odjavu radi tema. Detalji su u `docs/NAPLATA.md`, odeljak 6.

### Urađeno
- **`inc/naplata-woocommerce.php` (novo)** – učitava se samo kada je WooCommerce aktivan:
  - **Proizvodi:**
    - automatski se prave dva skrivena virtuelna proizvoda (pretplata i oznaka);
    - proizvod dobija polje „Smena paket";
    - cena na sajtu se uzima iz proizvoda.
  - **Kupovina:**
    - dugme „Plati" → provera uloge → prazna korpa + paket → Plaćanje;
    - radnik ne može da kupi paket poslodavca i obrnuto;
    - prodavnica i stranice proizvoda preusmeravaju na `/pretplata/`.
  - **Statusi porudžbine:**
    - „U obradi" ili „Završeno" → paket se produžava. Pouzeće se aktivira odmah (konstanta `SMENA_POUZECE_ODMAH`). Uplata na račun čeka da admin postavi „Završeno";
    - „Otkazano", „Refundirano" ili „Neuspelo" → dani se oduzimaju;
    - zaštita od dvostrukog produženja (`_smena_aktivirano`).
  - **Prikaz:** „Porudžbina #… čeka uplatu", poruka na stranici posle naplate, link „Moje uplate i računi".
- **`inc/pretplata.php`:**
  - **Konstante:** `SMENA_DANA_PRETPLATE` (30), `SMENA_DANA_OZNAKE` (7), `SMENA_PODSETNIK_DANA` (5).
  - **Funkcije:**
    - `smena_woo_aktivan()` i `smena_cena( $paket )`;
    - `smena_pomeri_istek()`: produžava od kasnijeg od dva datuma (danas ili trenutni istek), a sa negativnim brojem dana skraćuje;
    - `smena_aktiviraj_oznaku()` sada produžava postojeću oznaku umesto da je prepiše.
  - **Obnova:**
    - `smena_obnova_ukljucena()` + meta `obnova_otkazana`;
    - dnevni WP-Cron `smena_dnevni_posao` šalje podsetnik 5 dana pre isteka i obaveštenje posle isteka, svaki samo jednom.
- **`inc/forms.php`:** novi handler `smena_handle_obnova` za otkazivanje i ponovno uključivanje obnove.
- **`inc/fields.php`:** admin polje „Poslodavac je otkazao obnovu"; tekst oznake više nema zakucanu cenu.
- **`inc/helpers.php`:** nove poruke `obnova_otkazana`, `obnova_ukljucena`, `placanje_greska`, `placanje_uloga`.
- **`views/pretplata.php`:**
  - stanja: nije aktivna / čeka uplatu / aktivna + plati unapred / obnova otkazana;
  - kupovina oznake za radnika;
  - cena se uzima iz proizvoda.
- **`views/profil.php`:** links „Moje uplate i računi" i „Dodaj oznaku".
- **`functions.php`:** uslovno učitavanje `inc/naplata-woocommerce.php`.
- **Dokumenti:** `docs/NAPLATA.md`, `docs/WOOCOMMERCE-PODESAVANJE.md`, `docs/DNEVNIK-RADA.md`.

### Provereno
- PHP lint je čist, CSS je ponovo izgrađen, a javne stranice vraćaju 200.
- CLI test (bez WooCommerce-a) potvrdio je sledeće:
  - produženje se računa od isteka: 30 + 30 dana;
  - oduzimanje 30 dana radi;
  - podsetnik se šalje samo jednom;
  - posle otkazane obnove nema podsetnika;
  - posle isteka stiže obaveštenje i pretplata se gasi;
  - ekran /pretplata/ prikazuje ispravno stanje;
  - cron je zakazan.
- Test podaci su obrisani.

### Otvoreno
- **WooCommerce nije instaliran lokalno**, pa deo vezan za porudžbine nije testiran uživo. Za proveru posle instalacije služi lista u `WOOCOMMERCE-PODESAVANJE.md`, odeljak 10.
- Sa knjigovođom proveriti fiskalizaciju i e-fakture (SEF) za poslodavce koji su firme.
- Moguća proširenja: automatski mesečni račun („Na čekanju" porudžbina pred istek), auto-otkazivanje neplaćenih porudžbina, PIB na plaćanju.

---

## Unos 3 – Sopstvene meta tabele i bulk uvoz (2026-12-08)

### Zahtev
- Podaci više ne treba da se čuvaju u `wp_postmeta`, jer bi ta tabela postala prevelika. Treba napraviti nove tabele po tipu podataka.
- Tabele treba da imaju strukturu kao `wp_postmeta` (ključ/vrednost), pa se polja dodaju bez menjanja baze.
- Pripremiti i dokumentovati funkcije za rad sa podacima.
- Pripremiti funkcije za bulk uvoz test podataka. Same podatke korisnik priprema naknadno.

### Urađeno
- **`inc/meta-tabele.php` (novo):**
  - **Tabele:** `wp_smena_{radnik|poslodavac|oglas|prijava|ocena|poruka}_meta`, sa kolonama `meta_id`, `{tip}_id`, `meta_key`, `meta_value` i indeksima po ID-ju, ključu i ključu+vrednosti.
  - **Registracija:** tabele su prijavljene kao WordPress meta tipovi (`$wpdb->radnikmeta`…), pa rade `get_metadata()`/`update_metadata()` i keš.
  - **Instalacija i prenos:** `smena_meta_instaliraj()` napravi tabele (dbDelta) i prebaci stare `_smena_*` redove iz `wp_postmeta` (prefiks se skida), uz verziju `SMENA_DB_VERZIJA`.
  - **Funkcije za rad:** `smena_meta`, `smena_update_meta`, `smena_add_meta`, `smena_meta_lista`, `smena_delete_meta`, `smena_meta_sve`, `smena_meta_ucitaj`.
  - **Pretraga:** `smena_upit()` i `smena_upit_ids()`. Rade kao WP_Query, plus `meta` uslovi i `orderby` po imenovanim uslovima, preko filtera `posts_clauses` i `WP_Meta_Query`.
  - **Brzina:** posle svakog upita meta podaci se učitavaju jednim SQL upitom (filter `the_posts`).
  - **Brisanje:** kada se post obriše, brišu se i njegovi meta redovi.
- **Prepravljeni svi upiti** na `smena_upit()`:
  - berza radnika i berza poslova;
  - oglasi poslodavca, ažuriranje ocene na oglasima;
  - prijave, ocene, poruke i razgovori;
  - podsetnici za pretplatu.
- **Dani dostupnosti** (`dan`, više redova) koriste nove funkcije u `fields.php`, `cpt-radnik.php` i `views/radnik.php`.
- **`inc/helpers.php`:** `smena_meta`/`smena_update_meta` su premešteni u `meta-tabele.php`.
- **`inc/uvoz.php` (novo):**
  - **Glavne funkcije:** `smena_uvoz()`, `smena_uvoz_csv()` (sam prepoznaje separator `;` ili `,`, UTF-8 sa ili bez BOM), `smena_uvoz_json()` (jedan tip ili više tipova odjednom, pravilnim redosledom).
  - **Veze:** zadaju se po nazivu (`poslodavac` = „Restoran Terasa" → `poslodavac_id`).
  - **Vrednosti:**
    - opcije se prepoznaju po ključu ili nazivu („Kuvar" → `kuvar`);
    - više vrednosti se odvaja sa `|`;
    - srpski zapis broja se razume („6.000", „4,8");
    - nepoznate kolone se upisuju kao nova polja.
  - **Nalozi:** opciono, preko `nalog_email` i `nalog_lozinka`, sa ulogom i vezom ka profilu.
  - **Slike:** preko `slika_url` ili `slika_id`.
  - **Kod prijave:** kolona `status` znači status prijave.
  - **Oznaka uvoza:** svaki zapis dobija meta `uvoz`. `smena_uvoz_obrisi()` briše postove, njihove prijave, ocene i poruke, preuzete slike i napravljene naloge.
  - **Admin stranica „Alati → Smena uvoz":** upload, izveštaj sa greškama po redovima, CSV šabloni kolona i lista uvoza sa brisanjem.
  - **WP-CLI:** `wp smena uvoz`, `wp smena obrisi-uvoz`, `wp smena kolone`.
- **Dokumenti:** novi `docs/BAZA-PODATAKA.md` i `docs/UVOZ-PODATAKA.md`. Ažurirani `readme.txt`, `docs/NAPLATA.md` (nazivi ključeva) i `functions.php` (redosled učitavanja).

### Provereno
- PHP lint je čist.
- Tabele su napravljene, svih 6, sa indeksima.
- **Postojeći podaci (2 radnika, 1 poslodavac) preneti su bez gubitka.**
  - U `wp_postmeta` nije ostao nijedan `_smena_` red, osim `_smena_paket` na WooCommerce proizvodima.
  - Obrisana su 4 zaostala reda od ranije obrisanih test postova.
- **Test uvoza (CSV + JSON):**
  - uvezeno je 2 poslodavca, 2 oglasa i 3 radnika;
  - loš red je odbijen sa porukom;
  - opcije zadate nazivom, liste, dani, novo nepoznato polje i nalog sa lozinkom (prijava na sajt radi) ispravno su upisani.
- **Upiti na novim tabelama:**
  - berza radnika (zanimanje, ova nedelja, mesec + grad, sortiranje po oceni) i berza poslova (sortiranje po oceni lokala) rade;
  - prijava (duplikat je odbijen), poruke, razgovori i nepročitane poruke rade;
  - **berza sa 20 kartica radi 2 SQL upita.**
- **Brisanje uvoza:** briše sve, uključujući prijave i poruke na test profilima; posle brisanja ima 0 zaostalih meta redova, a tvoji zapisi su netaknuti.
- Uvoz prijave sa `status`=`dogovor` radi.
- Admin stranica uvoza se prikazuje, šabloni kolona se prave iz `smena_fields()`, a javne stranice vraćaju 200.

### Usput
- **WooCommerce 11.3.1 je sada aktivan.** Kod iz Unosa 2 je sam napravio proizvode #44 (pretplata, 2.990) i #45 (oznaka, 490).
- **Korisnik je u formu radnika dodao obavezno polje `grad2`.** Uvoz i šabloni ga automatski uključuju.

### Otvoreno
- Porudžbine kroz WooCommerce još nisu testirane uživo (lista u `WOOCOMMERCE-PODESAVANJE.md`, odeljak 10).
- Test podatke priprema korisnik, po formatu iz `docs/UVOZ-PODATAKA.md`.

---

## Unos 4 – Meni sajta, informativne stranice i SEO (2026-12-09)

### Zahtev
- Uz postojeći meni aplikacije treba i običan WordPress meni koji se nadovezuje na njega. Kroz njega se dodaju stranice Početna, O nama, Kontakt, Kako funkcioniše i slične.
- Te stranice napraviti kao šablone, sa jakim SEO-om i copywriting-om, da bi aplikacija mogla da se nađe na Google-u.

### Urađeno
- **`inc/info-stranice.php` (novo):**
  - **Meniji:** lokacije `smena_glavni` (zaglavlje) i `smena_futer` (podnožje). Funkcija `smena_meni_stavke()` vraća stavke menija.
  - **Stranice:** spisak `smena_info_stranice()` (naslov, šablon, meta opis). `smena_napravi_info_stranice()` pri aktivaciji pravi 7 stranica i 2 menija.
  - **Pomoćne funkcije za šablone:** `smena_b_sekcija`, `smena_b_naslov`, `smena_b_p`, `smena_b_lista`, `smena_b_dugmad`, `smena_b_kolone`, `smena_b_faq`, `smena_b_ekran`, `smena_b_url`. Prave ispravan blok HTML.
  - **Početna:** `/pocetna/` se preusmerava na `/` (301). `smena_landing_html()` daje sadržaj naslovne za goste.
  - **Kontakt forma:** `smena_handle_kontakt` (skriveno polje protiv botova, 1 poruka u minutu, Reply-To).
  - **Sažetak (excerpt) za stranice** = meta opis.
- **`inc/seo.php` (novo):**
  - meta opis, Open Graph i Twitter kartice, `lang="sr-Latn-RS"`;
  - čitljivi naslovi oglasa i lokala;
  - JSON-LD: Organization + WebSite (naslovna), **JobPosting** (oglasi, bez naknade i adrese zbog pravila vidljivosti), FAQPage (iz blokova „Detalji");
  - noindex: privatni ekrani, profili radnika, istekli i popunjeni oglasi, filtrirane berze;
  - sitemap bez tih stranica;
  - sam se isključuje ako je aktivan Yoast, Rank Math, AIOSEO ili SEOPress.
- **`patterns/smena-*.php` (7 novih):**
  - početna (landing), kako funkcioniše, za radnike, za poslodavce, o nama, česta pitanja, kontakt;
  - tekstovi na srpskoj latinici, sa ključnim rečima (posao konobar, kuvar, šanker, radnici za ugostiteljstvo…);
  - jedan H1 po stranici, CTA dugmad i unutrašnji linkovi;
  - bez izmišljenih brojki i utisaka korisnika.
- **`templates/page-info.html` (novo)** + `theme.json` customTemplates: „Informativna stranica (SEO)".
- **Ekrani:**
  - `views/pocetna.php`: gost vidi landing, a prijavljeni korisnik berzu kao ranije.
  - Novi delovi `views/partials/kontakt-forma.php` i `najnovije-smene.php`, sa shortcode-ovima `smena_kontakt` i `smena_najnovije`.
- **Zaglavlje:** na desktopu drugi red sa glavnim menijem, na mobilnom dugme ☰ sa padajućim menijem. Zatvara se klikom van menija ili tasterom Esc (`assets/js/smena.js`).
- **Podnožje:** novo, vidi se i na mobilnom. Ima kolone: opis, meni „Informacije" i linkove aplikacije.
- **CSS:**
  - `src/info.css` sa stilovima sekcija, van slojeva, da nadjačaju WordPress stilove;
  - `src/editor.css` → `assets/css/editor-info.css`, da editor prikazuje stranice kao sajt;
  - `npm run build` sada pravi oba fajla.
- **Ikonice:** `meni` i `zatvori`. Nove poruke: `kontakt_poslat`, `kontakt_greska`, `kontakt_cekaj`.
- **Dokument:** `docs/STRANICE-I-SEO.md`.

### Provereno
- PHP lint je čist, a CSS je izgrađen.
- Napravljeno je 7 stranica (šablon page-info, meta opisi 122–148 znakova) i 2 menija dodeljena lokacijama. 7 šablona je registrovano u editoru, posle brisanja keša šablona.
- HTTP kao gost:
  - sve stranice vraćaju 200, a `/pocetna/` vraća 301 na `/`;
  - `lang="sr-Latn-RS"`, naslov, meta opis, Open Graph oznake i canonical su ispravni;
  - JSON-LD je ispravan: WebSite, Organization i SearchAction na naslovnoj, 14 pitanja na stranici Česta pitanja;
  - profil radnika ima noindex.
- Sitemap (proveren kroz kod, jer je lokalno ugašen): stranice bez privatnih, lokali, aktuelni oglasi, bez radnika.
- Kontakt forma:
  - loš unos je odbijen;
  - bot je tiho odbačen;
  - prava poruka stiže na admin imejl sa Reply-To;
  - druga poruka u minutu je blokirana.
  Privremeni mu-plugin za hvatanje imejla je obrisan.
- Snimci ekrana (desktop naslovna, česta pitanja, kontakt; mobilna naslovna) su u redu. Ispravljeni su dupli razmaci između sekcija i siva traka pre podnožja.

### Otvoreno
- **Popuniti [uglaste zagrade] na stranicama O nama i Kontakt** (naziv firme, PIB, imejl, telefon, tekst o timu).
- Na produkciji isključiti „Obeshrabri pretraživače", pa prijaviti sitemap u Google Search Console.
- Stranica „Privacy Policy" je na engleskom, a „Sample Page" je i dalje objavljena.
- Pravne tekstove (uslovi korišćenja, privatnost) treba da pregleda pravnik.

---

## Unos 5 – Dostupnost po satima, više zanimanja, promo period (2026-12-09)

### Zahtev
- Radnik za svaki izabrani datum unosi vreme od–do kada je slobodan, i to mora da se koristi u pretrazi.
- Radnik može imati više zanimanja (npr. barmen i konobar) i konkuriše na oba tipa posla.
- Promo period koji se kontroliše iz dashboarda: na startu, da se popuni baza, i stalno, za nove korisnike.

### Urađeno
- **`inc/dostupnost.php` (novo):**
  - **Tabela:** `wp_smena_dostupnost` (radnik_id, datum, od_min, do_min) sa indeksima. Vreme je u minutima; preko ponoći +1440.
  - **Funkcije:** `smena_dostupnost_get/sacuvaj/pokriva/sledeci/ucitaj` i pretvaranje vremena.
  - **Pretraga:** dodaci za `smena_upit()`. `dostupnost` daje radnike slobodne u datumu i vremenu, a `za_radnika` oglase u slobodnim terminima radnika (SQL sa `TIME_TO_SEC`, uz podršku za prelazak preko ponoći).
  - **Brzina:** dostupnost svih radnika na stranici berze učitava se jednim upitom.
  - **Ostalo:** brisanje radnika briše i termine. Isti JS radi i u adminu.
- **Nadogradnja baze `SMENA_DB_VERZIJA` 2** (kuka `smena_db_instalacija`):
  - stari meta redovi `dan` prebačeni su u tabelu (vreme iz starog polja „U koje sate?", inače ceo dan);
  - zanimanje radnika je pretvoreno iz teksta u listu.
- **`inc/fields.php`:**
  - zanimanje radnika je višestruki izbor (obavezno bar jedno);
  - nova polja `sati_od` i `sati_do` (uobičajeno vreme);
  - nov tip polja `termini`: kalendar + red od–do za svaki izabrani dan;
  - ispravljena validacija obaveznih polja sa više izbora;
  - polje `dostupnost_sati` je uklonjeno.
- **Pretraga:**
  - **Berza radnika:** zanimanje se nalazi u listi zanimanja. Novi filter „Slobodan na dan" sa datumom i vremenom od–do; datum ima prednost nad periodom.
  - **Berza poslova:** prekidač „Samo za mene" (moja zanimanja + moji slobodni termini).
  - **Oglas (vlasnik):** dugme „Pronađi slobodne radnike za ovu smenu".
- **Prikaz:**
  - kartica radnika pokazuje „Slobodan [dan] · 16–23 h";
  - profil radnika ima vreme ispod svakog dana i listu svih termina.
- **`inc/promo.php` (novo):**
  - **Globalni promo:** od–do, za poslodavce i/ili radnike, poruka u traci na sajtu i imejl poslodavcima 5 dana pre kraja.
  - **Promo za nove korisnike:** N dana pretplate ili oznake pri registraciji, opciono samo za registracije u periodu.
  - **Admin:** meni „Smena → Promo period" (podešavanja + statistika) i vidžet na kontrolnoj tabli sa brzim prekidačem.
  - **Besplatna oznaka:** radnik je tokom promo-a uključuje dugmetom (`smena_promo_oznaka`).
- **`inc/pretplata.php`:**
  - `smena_ima_pretplatu()` poštuje globalni promo;
  - `smena_aktiviraj_pretplatu( $id, $dana, $izvor )` beleži izvor (uplata ili promo), a uplata tokom promo-a počinje posle njega;
  - nova funkcija `smena_pretplata_status()` daje tekst za prikaz.
- **`inc/auth.php`:** akcija `smena_registrovan`.
- **Prikaz na sajtu:** pretplata i profil prikazuju status promo-a ili probnog perioda; zaglavlje ima promo traku; kolona u adminu prikazuje status.
- **Uvoz:**
  - kolona `dan` u formatu `2026-12-20 16:00-23:00|2026-12-21 18-02`;
  - zanimanja u formatu `Konobar|Barmen`;
  - nova funkcija `smena_uvoz_termini()`.
- **Dokumenti:** novi `docs/RADNIK-DOSTUPNOST.md` i `docs/PROMO-PERIOD.md`. Ažurirani `UVOZ-PODATAKA.md`, `BAZA-PODATAKA.md` i `readme.txt`.

### Provereno
- PHP lint i JS sintaksa su čisti, a CSS je ponovo izgrađen.
- **Nadogradnja baze:** verzija je 2, a tvoji radnici #35 i #32 su preneti (8 i 3 dana kao „ceo dan"; zanimanje `sanker` je sada lista). U meta tabeli više nema redova `dan`.
- **Test na privremenim podacima (obrisani posle testa):**
  - radnik „Konobar · Barmen" se nalazi i pod konobar i pod barmen;
  - datum + 18–22 h nalazi radnika slobodnog 16–23 h, ali ne i za 15–23 h;
  - preko ponoći: 20–01 h nalazi radnika slobodnog 18–02 h, ali ne i za 20–03 h;
  - „Samo za mene" vraća tačno oglase za zanimanje u terminu, a za radnicu slobodnu 8–16 h ne vraća večernju smenu kuvara;
  - čuvanje kroz formu radi (prazno vreme = uobičajeno vreme), kao i validacija bez zanimanja.
- **Promo:**
  - tokom globalnog promo-a poslodavac bez pretplate ima pristup;
  - uplata tokom promo-a počinje posle njegovog kraja (promo do 19.12. + 30 dana = 18.1.);
  - novi radnik je dobio 7 dana oznake, a novi poslodavac 14 dana probnog perioda;
  - statistika, admin stranica i promo traka rade. Prvobitna promo podešavanja su vraćena.
- **Snimci ekrana:** forma profila na mobilnom (zanimanja, uobičajeno vreme, kalendar, redovi od–do) i javni profil na desktopu (vreme ispod dana). Za snimak je korišćen privremeni test nalog i privremeni mu-plugin za prijavu; oba su obrisana odmah posle snimka.
- Sve stranice vraćaju 200.

### Otvoreno
- **Promo je isključen.** Uključuje se u Smena → Promo period kada odlučiš o datumima lansiranja.
- Na produkciji je potreban pravi WP-Cron, zbog podsetnika za promo i pretplatu (vidi `WOOCOMMERCE-PODESAVANJE.md`, odeljak 9).
- Polje `grad2` (koje si ti dodao) je i dalje obavezno.

---

## Unos 6 – Oglas preuzima podatke lokala, Moj raspored, zauzeti dani, specijalnosti po zanimanju (2026-12-09)

### Zahtev
- Tip lokala, kuhinje, šanka i slično poslodavac popunjava jednom, u profilu, i to se prenosi na oglas. Na oglasu radnik brzo vidi podatke o poslodavcu i može da otvori ceo profil.
- Dostupnost uvek važi za narednih 30 dana i prošli dani nestaju. Na ekranu se vidi 7 dana, a ostali su na skrol. Dani dogovoreni preko aplikacije označeni su kao nedostupni.
- Planiranje izdvojeno iz profila na poseban ekran, uz ličnu evidenciju dogovorenih smena (datum, poslodavac, radno vreme…), vidljivu samo radniku.
- Radnik koji je npr. barmen ne treba da vidi izbore za kuvara, hostesu i slično.

### Urađeno
- **Oglas i lokal:**
  - **Profil lokala:** novo polje „Šank i pića" (`tip_sanka`). Tip lokala i kuhinje imaju napomenu da se prenose na oglase.
  - **Polja oglasa:** `tip_lokala`, `tip_kuhinje`, `tip_sanka` su samo za admin („sa profila lokala") i nema ih u formi oglasa.
  - **Sinhronizacija:** `smena_oglas_sync_poslodavac()` + kuke na izmenu meta podataka. Nov oglas preuzima podatke, a izmena profila osvežava sve oglase. Postojeći oglas #113 je sinhronizovan.
  - **Forma oglasa:** prikazuje podatke lokala, uz link „Izmeni profil lokala".
  - **Ekran oglasa:**
    - nova kartica „O lokalu" ispod naslova (`views/partials/lokal-kratko.php`: logo, tip, grad, ocena, kuhinja, šank, događaji, pouzdanost, opis, link na ceo profil);
    - uklonjen red „Lokal i kuhinja" i stara kartica u bočnoj koloni;
    - ispravljena viseća tačka kada oglas nema vrstu angažovanja.
- **Dostupnost i zauzetost** (`inc/dostupnost.php`):
  - period je 30 dana (`SMENA_DOSTUPNOST_DANA`), uvek od danas;
  - `smena_zauzeti_dani()` računa zauzete dane iz potvrđenih prijava, a `smena_dostupnost_kalendar()` daje status slobodan / zauzet / nema;
  - pretraga berze radnika i „Samo za mene" isključuju zauzete dane (`smena_sql_zauzet`). Prvi sledeći termin i „dostupan ove nedelje" preskaču zauzete;
  - traka dana: 7 vidljivih + skrol (CSS `.smena-dani-traka`, `.smena-day.is-zauzet`, legenda), u formi i na javnom profilu (`views/partials/dani-traka.php`).
- **Moj raspored** (`/raspored/`, `inc/raspored.php`, `views/raspored.php`):
  - planiranje (uobičajeno vreme + traka 30 dana + vreme po danu), dogovorene smene i mesečna evidencija sa zbirom smena, sati i zarade;
  - prekidač „Prijave i pozivi | Moj raspored" (`views/partials/tabs-smene.php`);
  - stranica je dodata u aplikaciju (napravljena #114), zaštićena za goste, sa noindex i navigacijom „Smene".
- **Polja (`inc/fields.php`):**
  - novi atribut `'ekran' => 'raspored'`, pa profil više ne prikazuje i **ne briše** dostupnost (`smena_fields_by_section`, `smena_fields_valid`, `smena_save_fields` dobijaju parametar ekrana);
  - prazno vreme dana = uobičajeno vreme, svako polje posebno;
  - pri čuvanju rasporeda zadržava se dostupnost zauzetih dana.
- **Specijalnosti po zanimanju:**
  - `smena_zanimanje_grupe()` i `smena_dozvoljene_opcije()` (`inc/helpers.php`);
  - polje sa `'zavisi_od' => 'zanimanje'`; JS prikazuje samo grupe izabranih zanimanja, a server pri čuvanju odbacuje ostale.
- **Profil radnika:** umesto sekcije Dostupnost stoji kartica sa linkom „Otvori Moj raspored".
- **Dokumenti:** nov `docs/OGLAS-I-LOKAL.md`. Ažurirani `docs/RADNIK-DOSTUPNOST.md` i `readme.txt`.

### Provereno
- PHP lint i JS su čisti, a CSS je izgrađen.
- **Test na privremenim podacima (obrisani, bez zaostalih redova):**
  - oglas je preuzeo restoran / riblja / vinska karta, iako je forma slala „kafana" i „HACK"; posle izmene profila kuhinja na oglasu je odmah „Mediteranska";
  - barmen je poslao kokteli, riba i latte-art, a sačuvano je kokteli i latte-art;
  - čuvanje profila nije obrisalo dostupnost;
  - potvrđena smena čini dan zauzetim, a radnik za taj datum nestaje iz pretrage 18–23, dok za nedelju ostaje (drugi slobodan dan);
  - kalendar ima 30 dana od danas, a prvi sledeći termin preskače zauzet dan;
  - čuvanje rasporeda zadržava dostupnost zauzetog dana;
  - evidencija: 1 smena, 5 h, 5.000 RSD;
  - ekrani raspored, profil i oglas se prikazuju ispravno.
- **Snimci ekrana:** Moj raspored (mobilni) i oglas sa karticom „O lokalu" (desktop). Za snimak je korišćen privremeni nalog i mu-plugin, oba obrisana.
- Javne stranice vraćaju 200, a zaštićene (raspored, moje smene, objavi smenu) preusmeravaju gosta.

### Otvoreno
- Polje `grad2` je i dalje obavezno u profilu radnika.
- Lokal se u evidenciji radnika vidi po nazivu. Ako se lokal kasnije obriše, red ostaje bez naziva.

---

## Unos 7 – Primeri podataka za uvoz + ispravka keša upita (2026-12-09)

### Zahtev
Pripremiti primere podataka za uvoz, 5–10 redova za svaki tip, da se vidi kako se popunjava.

### Urađeno
- **`docs/primeri-uvoza/` (novo):**
  - CSV fajlovi `1-poslodavci.csv` (6), `2-radnici.csv` (8), `3-oglasi.csv` (8), `4-prijave.csv` (6), `5-ocene.csv` (2) i `6-poruke.csv` (6);
  - `sve-zajedno.json` (sve odjednom) i `README.md` (redosled, nalozi za prijavu, šta primer pokazuje);
  - izmišljeni podaci: imejlovi `@example.test`, telefoni `+381 60 000 0xxx`;
  - 4 naloga za prijavu (`lipa`, `ponoc`, `marko`, `jelena` @example.test, lozinka `Test1234!`).
- **Uvoz (`inc/uvoz.php`):**
  - **relativni datumi** `+3` / `0` / `-2` (`smena_uvoz_datum()`) za polja datuma i kolonu `dan`, pa su primeri uvek aktuelni;
  - dan bez vremena dobija `sati_od`/`sati_do` iz istog reda;
  - **prijave, ocene i poruke po nazivima** (`smena_uvoz_dopuni()`): prijava uzima lokal iz oglasa, tip i status dobijaju podrazumevane vrednosti, a kolona `status` je status prijave. Ocena preko `prijava` + `ocenjuje` računa od/za, beleži ko je ocenio i preračunava prosek. Poruka proverava veze. Naslovi se prave sami;
  - nova veza `prijava` po naslovu;
  - CSV šablon oglasa više nema kolone koje dolaze sa profila lokala (tip lokala, kuhinja, šank, prosek).
- **Ispravka greške – keš upita** (`inc/meta-tabele.php`, `inc/dostupnost.php`):
  - WordPress 6.1+ kešira rezultate WP_Query i osvežava keš samo na izmene `wp_postmeta`. Izmene u našim meta tabelama i tabeli dostupnosti to nisu javljale, pa je upit u istom zahtevu mogao da vrati stari rezultat. Sa trajnim object cache-om (npr. Redis) to bi se dešavalo i između zahteva;
  - sada svaka izmena meta podataka aplikacije i dostupnosti poziva `wp_cache_set_posts_last_changed()`;
  - uvoz više ne gasi keš (`wp_suspend_cache_invalidation`).
  Greška je otkrivena jer se ocena lokala iz primera nije prenela na njegove oglase.
- **Dokumenti:** `docs/UVOZ-PODATAKA.md` (relativni datumi, tabela kolona za prijave, ocene i poruke, link na primere).

### Provereno
- **`sve-zajedno.json`:** uvezeno 6 + 8 + 8 + 6 + 2 + 6, bez grešaka:
  - Marko „Konobar · Barmen" ima zauzet dan potvrđene smene (18–02 h);
  - oglas je preuzeo podatke lokala, a ocena lokala 5 se prenela na sva 3 njegova oglasa (pre ispravke je bila 0);
  - pretraga „konobar, +9 dana, 15–01 h" nalazi Anu i Ivanu;
  - 3 poruke, 3 prijave za Lipu;
  - sva 4 naloga se prijavljuju lozinkom.
- **6 CSV fajlova redom:** isti rezultat, bez grešaka.
- **Brisanje:** oba probna uvoza su obrisana (po 36 zapisa i 4 naloga), bez zaostale dostupnosti i bez test korisnika. **Baza je čista, primer uvozi korisnik.**
- PHP lint je čist, a stranice vraćaju 200.

### Otvoreno
- Uvoz istog fajla dva puta pravi duplikate, pa pre ponovnog uvoza treba obrisati stari po oznaci.

---

## Unos 8 – Čet uživo sa pregovorom o smeni (2026-12-09)

### Zahtev
- Na oglasu i na profilu radnika treba otvoriti pravi čet sa tim lokalom ili radnikom.
- Ako je druga strana online, dopisuju se uživo. Ako nije, dobija obaveštenje u aplikaciji i obavezno imejl.
- Čet treba da ima nezavisnu bazu i visok nivo bezbednosti: kroz poruku ne sme da prođe kod, fajl ni slika.
- U četu su potrebni „Prihvatam smenu", „Odbijam" i polje za novu cenu rada.
- Kada obe strane prihvate, broj traženih izvršilaca se smanjuje za jednog.
- Može se voditi više pregovora istovremeno, ali lokal ne može da prihvati više radnika nego što je objavio.

### Urađeno
- **`inc/chat.php` (novo, zamenjuje `inc/cpt-poruka.php`):**
  - **Tabele:** `wp_smena_chat_razgovori` (radnik + lokal + oglas, pročitano do, vreme poslednjeg imejla, oznaka uvoza) i `wp_smena_chat_poruke` (tekst ili sistemski događaj, iznos). Indeksi za listu i učitavanje.
  - **REST API** `smena/v1/chat` (GET), `/chat/poruka` (POST), `/chat/pregovor` (POST): cookie autentikacija + nonce, provera učesnika, provera da oglas pripada lokalu.
  - **Bezbednost:** `smena_chat_ocisti()` uklanja HTML, PHP, skripte, kontrolne i bidi znakove; odbija base64/data: fajlove, prazne poruke i poruke duže od 2.000 znakova; zahtev sa fajlom se odbija. Ograničenje je 15 poruka/akcija u minuti, a prikaz je samo tekst.
  - **Online i obaveštenja:** aktivnost se beleži pri svakom zahtevu (online = 90 s). Nepročitane poruke se broje po razgovoru, a „Viđeno" radi preko `procitao_*`. Imejl ide samo ako primalac nije online, najviše 1 na 15 min po razgovoru.
  - **Pregovor** (`smena_chat_pregovor`):
    - prijava ili poziv se pravi pri prvoj akciji;
    - nova cena poništava ranija prihvatanja (predlagač automatski prihvata);
    - obostrano prihvatanje daje status `potvrdjena`, upisuje dogovorenu cenu i umanjuje slobodna mesta;
    - provera kapaciteta;
    - svaki događaj je sistemska poruka u četu.
  - **Ostalo:** prijava napravljena van četa (dugmad Prijavi se / Pozovi) automatski se vezuje za postojeći razgovor; brisanje profila ili oglasa briše i razgovore.
  - **Prenos:** stari CPT `poruka` (7 poruka) prenet je u nove tabele, a postovi obrisani (`SMENA_DB_VERZIJA` 3).
- **`inc/cpt-prijava.php`:**
  - `smena_prijava_cena()` (dogovorena → predložena → iz oglasa) i `smena_oglas_slobodna_mesta()`;
  - provera kapaciteta i u starom toku „potvrdi";
  - kada se oglas popuni, ostale otvorene prijave se zatvaraju (kuka `smena_prijava_zatvorena_popunjeno` → poruka u četu).
- **`views/poruke.php` (prepisano) + `assets/js/chat.js` (novo):**
  - lista razgovora (oglas, online tačka, nepročitano), zaglavlje sa online statusom, kartica pregovora (cena, „Traži se još X od Y", stanje, dugmad, predlog cene), poruke i sistemski događaji, „Viđeno";
  - pisanje: Enter šalje, Shift+Enter novi red;
  - osvežavanje na 3 s (15 s u pozadini);
  - JS koristi samo `textContent`.
- **Ulazi u čet:** oglas („Otvori čet o ovoj smeni"), profil radnika (izbor smene ili opšte pitanje), kartica prijave, Moj raspored.
- **Prikaz slobodnih mesta:** „Traži se još X od Y" na oglasu i na kartici oglasa (ako je traženo više od jednog radnika).
- **Evidencija i raspored:** zarada se računa po dogovorenoj ceni iz četa.
- **Uvoz:** poruke idu u tabele četa (`smena_uvoz_poruka`, opciona kolona `oglas`), lista i brisanje uvoza uključuju čet. Primeri `6-poruke.csv` i `sve-zajedno.json` imaju kolonu `oglas`.
- **Uklonjeno:** stari obrađivač `smena_handle_poruka` i stari deo za čet u `smena.js`.
- **Ispravljeno usput:** na mobilnom zaglavlju su se istovremeno videle ikonice ☰ i ✕. Kontakt forma sada preuzima temu iz linka.
- **Dokumenti:** nov `docs/CHAT.md`. Ažurirani `docs/UVOZ-PODATAKA.md` i `readme.txt`.

### Provereno
- **REST test** (privremeni podaci, obrisani):
  - `<script>`, `<b>`, `<?php`, U+202E su uklonjeni;
  - base64 slika → 400, dug base64 niz → 400, prazno → 400, predugo → 400;
  - imejl je poslat kada je lokal offline, a druga poruka odmah posle toga nije poslala novi;
  - ograničenje brzine → 429; tuđ razgovor → 403; nepostojeći oglas → 403; neulogovan → 401;
  - nepročitano 15 → 0 posle otvaranja.
- **Pregovor:**
  - predlog 6.000 + prihvatanje lokala → potvrđeno, mesta 1/2, dogovorena cena 6000, dan radnika zauzet;
  - drugi radnik → mesta 0/2, oglas popunjen;
  - treći (pregovor u toku) je **automatski zatvoren** uz poruku u četu; lokal ga više ne može prihvatiti (409);
  - evidencija radnika: zarada 6000;
  - lokal bez pretplate (promo privremeno isključen) → 402. Promo je vraćen na tvoje podešavanje (aktivan do 31.1.2027).
- **Pravi HTTP:**
  - bez nonce-a, sa važećim kolačićem → 401 (GET i POST);
  - sa nonce-om radi; `<img onerror>` → „Vidimo se!";
  - tuđ razgovor 403, slanje fajla 400;
  - u HTML-u nema neočišćenog koda.
- **Snimci ekrana** četa (desktop i mobilni) su u redu.

### Incident tokom testiranja (ispravljeno)
- Probni uvoz primera je pao na tvoje već uvezene nazive. Pri tome:
  - zbog greške u kodu uvoza, postojeći razgovori su dobili oznaku probnog uvoza, pa su njegovim brisanjem obrisani tvoji razgovori Marko–Lipa (3 poruke) i Jelena–Lipa (2 poruke);
  - kolona `oglas` je zbog moje greške bila upisana samo u prvu poruku JSON primera;
  - Markov prosek se preračunao na 0/0.
- **Ispravke:**
  - uvoz sada označava samo razgovore koje sam napravi;
  - JSON primer je ispravljen;
  - oba razgovora su vraćena sa istim porukama (opšti razgovori, kao pre; vreme poruka je novo);
  - Markov prosek je vraćen na 4.8/15;
  - ispravka je proverena testom na privremenim profilima.
- Razgovor Luka–Bar Ponoć (sa tvojom porukom od 18:48) nije diran.

### Otvoreno
- Na sajtu je i dodatak **Captain Live Chat** (plavo dugme). On nije deo aplikacije; po želji se sakriva ili isključuje.
- Tvoje ocene iz uvoza pre 18:20 nemaju upisano ko je koga ocenio (stari format), pa ne ulaze u prosek. Ako zatreba, primer ocena može da se uveze ponovo, posle brisanja starog uvoza.
- Za veoma veliki broj istovremenih razgovora kasnije može da se pređe na WebSocket servis.

---

## Unos 9 – Nov izgled po dizajnu (styles.css / example.html) (2026-12-09)

### Zahtev
Srediti izgled prema `styles.css` (Tailwind parametri) i `example.html` (primer izgleda): mobile first, ovaj stil za ceo sajt, uz bolje razmake radi čitljivosti i preglednosti.

### Urađeno
- **`src/tokeni.css` (novo):**
  - tokeni iz dizajna: oklch boje (`--background`, `--primary`, `--secondary`, `--muted`, `--accent`, `--highlight`, `--success`, `--border`, `--input`, `--ring`…), `--radius` 1rem, `shadow-soft` / `shadow-lift`, fontovi `font-sans` (Manrope) i `font-display` (Bricolage Grotesque);
  - dodati tokeni `warning*` (upozorenja, zauzet dan) i `online`;
  - **stari nazivi boja** (`teal-900`, `grey-46`, `lime-200`, `gray-800`, `white`, `orange-50`, `amber-800`…) preslikani su na nove tokene, pa svi ekrani dobijaju nov izgled bez prepisivanja.
- **Fontovi:**
  - Manrope i Bricolage Grotesque (latinica + latinica-ext) hostovani su u `assets/fonts/`; `theme.json` ima nove fontove i paletu;
  - stari REM font je uklonjen (fajlovi i npm paket).
- **`src/tailwind.css`:**
  - osnova: `bg-background`, Manrope 16 px / 1.6, h1–h3 u Bricolage, prsten fokusa, smanjeno kretanje;
  - komponente po dizajnu:
    - kartica = `surface-card`;
    - dugmad pilule 48 px bold; polja 48 px `rounded-xl`;
    - tabovi kao segmentni prekidač; čipovi; kalendar dana; obaveštenja success i warning;
    - `smena-logo-mark`, `smena-safe-bottom`.
- **`src/info.css`** (informativne stranice):
  - uvod na sekundarnoj pozadini sa ivicom;
  - naslovi Bricolage bold;
  - dugmad pilule sa „→";
  - koraci „01–04" sa linijom iznad;
  - kartice sa senkom;
  - CTA kao zaobljen zeleni blok;
  - čipovi zanimanja.
- **`src/editor.css`** koristi iste tokene.
- **Zaglavlje:**
  - logo-mark (ikonica pribora) + „smena" u Bricolage;
  - visina 64/80 px, `bg-background/95` + blur;
  - „Moj profil" kao pilula;
  - meni ☰ kao okruglo dugme;
  - drugi red sa informativnim menijem.
- **Promo traka:** `bg-highlight`.
- **Donja navigacija (mobilni):** `bg-card/95` + blur, safe-area, 4 kolone, aktivno `text-primary`.
- **Podnožje:** logo sa ikonicom, tri kolone, više razmaka.
- **Razmaci na svim ekranima (20 fajlova):**
  - ekran `py-8 md:py-12`, kartice `p-5 sm:p-6` / `p-4`, glavne kolone `gap-6`;
  - mreže kartica `gap-3 sm:gap-4 lg:gap-5`, bočne kolone `lg:gap-12`;
  - kartice oglasa i radnika: podizanje + `shadow-lift` na hover, naslov u Bricolage.
- **Ikonice:** `pribor` (logo) i `strelica`.
- **Dokument:** `docs/DIZAJN.md` (gde se šta menja, tokeni, komponente, razmaci).

### Provereno
- CSS je izgrađen bez grešaka. Utilitiji koriste tokene (npr. `.text-teal-900{color:var(--primary)}`).
- Stranice vraćaju 200 i učitavaju samo nove fontove.
- **Snimci ekrana:** naslovna na desktopu (zaglavlje, uvod, kartice, koraci, aktuelne smene) i berza radnika na mobilnom (tabovi, pretraga, čipovi, kartice, donja navigacija).
- Ispravljeno posle snimka: oznaka na kartici se više ne razvlači preko cele širine i ima blago zaobljen oblik kad pređe u dva reda.

### Otvoreno
- Primer dizajna ima fotografije (kuvar, bar, restoran); tema ih trenutno nema. Kada pripremiš fotografije, mogu da se dodaju u uvod naslovne i stranice O nama (blok Slika ili Cover).
- Tamni režim nije uključen, ali tokeni su spremni za njega.

---

## Unos 10 – Čet u jednom folderu + brza pitanja (2026-12-09)

### Zahtev
- Celu funkcionalnost četa staviti u jedan folder, radi lakšeg unapređivanja.
- U četu ponuditi osnovna pitanja za obe strane, kojima se upravlja iz admina.

### Urađeno
- **Modul `chat/`:**
  - `chat.php` (podešavanja, učitavanje, JS);
  - `inc/baza.php`, `inc/razgovori.php`, `inc/obavestenja.php`, `inc/pregovor.php`, `inc/rest.php`, `inc/pitanja.php`;
  - `views/poruke.php`, `assets/chat.js`, `README.md`.
  - Kod iz `inc/chat.php` je samo premešten i podeljen po celinama, bez izmene ponašanja. `inc/chat.php`, `views/poruke.php`, `assets/js/chat.js` i `docs/CHAT.md` su uklonjeni sa starih mesta.
- **Povezivanje sa temom:**
  - `functions.php` učitava modul jednom linijom;
  - `smena_view()` prihvata i putanju modula (`chat/views/poruke`), uz zabranu `..`;
  - shortcode `smena_poruke` pokazuje na ekran modula;
  - Tailwind skenira `../chat`;
  - nova konstanta `SMENA_CHAT_OSVEZAVANJE`.
- **Brza pitanja (`chat/inc/pitanja.php`):**
  - podrazumevano 7 pitanja za radnika i 7 za lokal;
  - oznake `{smena}` `{datum}` `{vreme}` `{cena}` `{lokal}` `{radnik}` se popunjavaju iz smene; pitanje sa oznakom se ne prikazuje u opštem razgovoru;
  - admin stranica „Smena → Pitanja u četu" (prekidač, dve liste, vraćanje podrazumevanih), sa nonce-om i proverom prava;
  - prikaz: niz pitanja iznad polja za pisanje; klik upisuje pitanje u poruku (ne šalje ga).
- **Ispravljeno:** dugačak red brzih pitanja je razvlačio kolonu četa preko ekrana (dodat `min-w-0`).
- **Dokumenti:** `chat/README.md` (struktura modula, poglavlje Brza pitanja), `readme.txt`, `docs/UVOZ-PODATAKA.md`.

### Provereno
- PHP lint i JS su čisti, a CSS je izgrađen.
- **Ceo REST test četa posle premeštanja daje iste rezultate kao pre:**
  - bezbednost (400/401/403/429), imejl kad je korisnik offline, nepročitane poruke;
  - pregovor, mesta 2 → 1 → 0, automatsko zatvaranje, 402 bez pretplate, evidencija.
- **Brza pitanja:**
  - popunjena oznakama („Da li si slobodan za smenu Ned, 13. dec, 21–03 h?", „Da li ti odgovara cena 7.000 RSD?");
  - opšti razgovor prikazuje 5 umesto 7;
  - čišćenje admin unosa (HTML, duplikat, 300 → 200 znakova) i isključivanje rade;
  - admin stranica se prikazuje.
- **Snimak ekrana** četa sa brzim pitanjima (desktop), posle ispravke rasporeda.
- Test podaci (posebni nazivi „TC…/TQ…") i privremeni mu-plugin za prijavu su obrisani.
- **Tvoja 4 razgovora su netaknuta**, uključujući tvoj novi razgovor Dragan Mojsilovic ↔ Restoran Lipa sa predlogom od 3.000 RSD.
- Promo podešavanje je vraćeno (aktivno).

### Napomena
- U 20:17 UTC u logu postoji jedna fatalna greška. Nastala je kada je tvoj otvoren čet osvežio stranicu tačno u trenutku između uklanjanja `inc/chat.php` i izmene `functions.php`. Posle toga nema grešaka.

---

## Unos 11 – Planer: kalendar sa iskačućim prozorom, preklapanje, podsetnici, Privatni raspored, istorija, cene (2026-12-10)

### Zahtev
- Sprečiti preklapanje smena; radnik i lokal treba da imaju kalendar sa prihvaćenim smenama.
- Veče pred smenu stiže obaveštenje.
- Plaćena opcija za radnika (399 RSD/mes, srazmerno 3, 6 i 12 meseci): upis smena van Smene, sa obaveštenjima, da ne radi na dva mesta.
- Prikazana cena mora uvek biti jednaka ceni WooCommerce proizvoda (za sve proizvode).
- Radnik i lokal na svom nalogu vide podatke i istoriju (kada je šta prihvaćeno i slično).
- Dostupnost se popunjava i menja u iskačućem prozoru, bez skrolovanja.
- Buduća integracija sa posebnim planerom (za sada samo pripremljeno).

### Urađeno
- **Modul `planer/` (novo):**
  - `planer.php`, `inc/raspored.php` (premešten iz `inc/`), `inc/kalendar.php`, `inc/privatne-smene.php`, `inc/preklapanje.php`, `inc/podsetnici.php`, `inc/rest.php`, `views/raspored.php` (novi ekran), `views/partials/kalendar-lokal.php`, `assets/planer.js`, `README.md`.
  - **Moj raspored:**
    - kalendar narednih 30 dana (pon–ned) sa oznakama dostupnosti, smena sa Smene i privatnih smena;
    - **klik na dan otvara iskačući prozor** (`<dialog>`: na mobilnom odozdo, na desktopu na sredini) sa dogovorenim smenama, dostupnošću, opcijom „Isto za sve … do kraja perioda" i privatnim smenama;
    - prozor za uobičajeno vreme;
    - izmene se čuvaju preko REST-a, bez ponovnog učitavanja;
    - link na dan `#dan-YYYY-MM-DD`;
    - ispod kalendara su evidencija, dogovorene smene i ponuda Privatni raspored.
  - **Preklapanje:**
    - filter `smena_provera_prihvatanja`, dodat u čet (`chat/inc/pregovor.php`) i u Moje smene (`inc/cpt-prijava.php`, akcije prihvati i potvrdi);
    - računa se sa apsolutnim minutima, pa radi i za smene preko ponoći;
    - upozorenje u četu ide preko filtera `smena_chat_stanje`;
    - lokal ne vidi detalje privatnog rasporeda.
  - **Podsetnici:**
    - WP-Cron `smena_planer_sat` (svakog sata, posle 18 h) šalje imejl radniku (smene sa Smene i privatne) i lokalu (spisak radnika po oglasu), svaki samo jednom, i upisuje ga u istoriju;
    - traka u aplikaciji „🔔 Danas/Sutra …".
  - **Privatni raspored:** tabela `wp_smena_privatne_smene`; paketi `raspored-1/3/6/12` (30/90/180/365 dana, 399 × meseci); `smena_ima_raspored_plus()` (važi i tokom globalnog promo-a za radnike); bez WooCommerce-a „Zatraži aktivaciju" + admin polja.
  - **Kalendar lokala** na Mojim smenama: oglasi sa brojem potvrđenih / traženih radnika.
- **Istorija (`inc/istorija.php`, `views/istorija.php`, stranica `/istorija/`):**
  - tabela `wp_smena_istorija`;
  - događaji: prijava i poziv po statusima (poslata, dogovor, **PRIHVAĆENA uz cenu**, odbijena, povučena, otkazana, završena, nedolazak), predlog cene, data i dobijena ocena, pretplata, oznaka, privatni raspored, podsetnik, nalog;
  - popunjena iz postojećih prijava (170 događaja);
  - **preuzimanje podataka u CSV** (istorija + dogovorene smene, zaštita od Excel formula);
  - tab „Istorija" kod radnika, linkovi u profilu i na Mojim smenama.
- **Cene = naplata:**
  - filter `smena_cena` koristi `wc_get_price_to_display()` (trenutna cena, akcijska, PDV prema podešavanju prodavnice), sa kešom po zahtevu;
  - novi paketi se automatski prave kao proizvodi (`SMENA_WC_PROIZVODI_VERZIJA` 2; napravljeni #698–#701);
  - napomena na stranici proizvoda u adminu;
  - aktivacija i poništavanje porudžbine za Privatni raspored.
- **Baza:** `SMENA_DB_VERZIJA` 4 (tabele privatnih smena i istorije).
- **Ostalo:** nove poruke `preklapanje` i `raspored_zahtev`, stil `.smena-dialog` i `.smena-kal-*`, Tailwind skenira `../planer`, prekidač „Prijave i pozivi | Moj raspored | Istorija" u obliku pilule.
- **Dokumenti:** `planer/README.md`; ažurirani `docs/NAPLATA.md`, `docs/WOOCOMMERCE-PODESAVANJE.md`, `docs/RADNIK-DOSTUPNOST.md` i `readme.txt`.

### Provereno (test podaci „TP … Zzz", obrisani)
- **Preklapanje:**
  - A (21–03 h) potvrđena; B sutradan 02–06 h → **409**, sa porukom o preklapanju;
  - C 12–18 h prolazi;
  - privatna smena 15–20 h → lokal ne može da potvrdi C (409, bez detalja);
  - stari tok kroz Moje smene radi.
- **Privatne smene:** bez paketa 402; sa paketom radi, a HTML u nazivu je očišćen.
- **REST:**
  - „ponovi" je upisao 4 dana; uklanjanje dana radi; dan van perioda → 400;
  - uobičajeno vreme radi;
  - lokal → 403, neulogovan → 401.
- **Ostalo:**
  - podsetnik za sutrašnju smenu je poslat radniku i lokalu, a drugi prolaz ne šalje ništa;
  - istorija radnika sadrži ceo tok (prijava → dogovor → PRIHVAĆENA uz cenu → podsetnik);
  - cena raspored-3: prikaz 1197 = WooCommerce 1197;
  - kalendar lokala ima 3 dana sa smenama;
  - posle brisanja ništa nije ostalo.
- **Snimci ekrana:** Moj raspored (desktop), iskačući prozor dana (mobilni) i kalendar lokala. Ispravljen je tekst „Isto za sve subote do kraja perioda".
- PHP i JS su čisti, CSS je izgrađen, stranice rade.

### Problemi tokom rada (rešeni)
- **Oko 2 minuta (22:00–22:01 UTC) sajt je vraćao grešku 500**, jer je `inc/raspored.php` premešten u `planer/`, a ostao je na spisku u `functions.php`. Ispravljeno.
- **Test podsetnika je dotakao tvoje podatke:** funkcija obrađuje sve sutrašnje smene, pa je označila tvoje dve smene iz primera (Luka–Bar Ponoć, Marko–Lipa) kao „podsetnik poslat" i upisala 4 događaja u istoriju. Imejlovi nisu poslati, jer ih je test hvatao. **Vraćeno:** oznake su uklonjene, a događaji obrisani. Obe smene sada čekaju pravi podsetnik. Pravilo „ne pokretati funkcije koje obrađuju celu bazu u testu" je dodato u memoriju.

### Otvoreno
- Podsetnici stižu tačno tek uz pravi cron na serveru. Lokalno WP-Cron radi samo kada neko otvori sajt.
- Integracija sa budućim zasebnim planerom: modul je pripremljen (funkcije i REST), povezivanje kada alat bude spreman.
- Privatne smene za sada ne isključuju radnika iz pretrage poslodavaca (štite ga samo pri prihvatanju). Može se dodati ako bude potrebno.


---

## Unos 12 – CV radnika (modul cv/) + istaknuta cena na mobilnom (2026-12-10)

### Zahtev
Forma za CV radnika sa posebnom tabelom, povezana sa profilom (deo polja se čita iz profila, deo pripada samo CV-u). Jasna struktura polja kojom se lako upravlja, sve u jednom folderu. Na profilu radnika osnovni podaci iz CV-a i otvaranje celog CV-a. Tražena dnevnica (profil) i naknada (oglas) moraju se videti na mobilnom bez skrolovanja.

### Urađeno
- **Modul `cv/`** (opis u `cv/README.md`):
  - `cv/polja.php` – **jedino mesto za polja**: 7 sekcija (osnovni podaci, sažetak, radno iskustvo, obrazovanje, veštine, jezici A1–C2, sertifikati), tipovi polja, veza sa profilom, privatna polja;
  - tabela `wp_smena_cv` (ključ/vrednost – novo polje ne menja bazu), `SMENA_DB_VERZIJA` 5;
  - ekran **Moj CV** (`/cv/`, stranica #721): forma se crta iz strukture, dodavanje/uklanjanje radnih mesta, škola i jezika, traka popunjenosti, dugme „Sačuvaj CV" uvek vidljivo;
  - ime, grad, telefon, imejl i godine iskustva su **isti kao na profilu** (izmena u CV-u menja profil);
  - admin **Smena → CV liste** – stručne veštine, meke veštine i sertifikati, jedna stavka po redu;
  - na javnom profilu radnika kartica **CV** (trenutno/poslednje radno mesto, obrazovanje, jezici, sertifikati) i **„Pogledaj ceo CV"** u iskačućem prozoru; privatna polja samo uz pretplatu;
  - na formi profila kartica „04 / CV (x% popunjeno)".
- **Istaknuta cena** (`views/partials/cena-istaknuta.php`): na mobilnom odmah ispod naslova – na oglasu naknada (gost vidi katanac i poziv na besplatan profil), na profilu radnika tražena dnevnica (bez pretplate katanac + „Pretplata →"). Na desktopu isti blok na vrhu bočne kolone.
- **Ispravka:** bočna kolona na profilu radnika, oglasu i profilu lokala na desktopu je izlazila van ekrana (traka dostupnosti je širila glavnu kolonu) – dodato `min-w-0`.
- Filter `smena_messages` (moduli dodaju svoje poruke).

### Provereno (test podaci „TCV … Zzz", obrisani)
- Tabela napravljena, stranica `/cv/` radi.
- Čišćenje: `<script>` iz telefona, neispravan imejl, `javascript:` link, datum u budućnosti, nepostojeće opcije i nivo jezika, prazan red – sve odbačeno; iskustvo 99 → 60; radna mesta sortirana od najnovijeg.
- Veza sa profilom: grad i telefon iz CV-a upisani u profil.
- Pravo slanje forme preko `admin-post.php`: radnik → sačuvano (302 „CV je sačuvan"); bez nonce-a → 403; lokal → 403.
- Privatnost: gost ne vidi telefon ni datum rođenja u celom CV-u, poslodavac sa pretplatom vidi.
- Snimci ekrana: forma (mobilni), profil radnika za lokal i za gosta (mobilni + desktop), prozor sa celim CV-om, oglas (mobilni + desktop) – cena vidljiva bez skrolovanja.
- Pronađeno i ispravljeno: posle čuvanja se u istom zahtevu čitao stari CV (keš) – sada se keš briše pri čuvanju CV-a i izmeni profila.
- Posle brisanja: 0 redova CV-a, 0 test naloga i postova; tvojih 57 razgovora netaknuto.

### Otvoreno
- Tražena dnevnica je i dalje vidljiva samo poslodavcima sa pretplatom (postojeće pravilo) – gostu se ističe katanac. Ako želiš da iznos bude javan, to je izmena jednog uslova.
- Preuzimanje CV-a kao PDF i štampa – mogu se dodati kasnije.
- Polje „Jezici" u starom profilu (slobodan tekst) i lista jezika u CV-u postoje paralelno; po želji se staro polje može ukloniti ili prepisati u CV.

---

## Unos 13 – CV u koracima + preuzimanje PDF-a (99 RSD) sa 4 šablona (2026-12-11)

### Zahtev
Celine CV-a podeliti na korake sa prelaskom na sledeći korak. Dodati preuzimanje CV-a u PDF-u za 99 din, uz izbor nekoliko šablona napravljenih u HTML-u.

### Urađeno
- **Forma u koracima** (`cv/views/forma.php`):
  - svaka sekcija iz `cv/polja.php` je jedan korak (7 + „Preuzmi PDF");
  - traka koraka sa ✓ za popunjene sekcije, na mobilnom se sama pomeri do trenutnog koraka;
  - dugmad Nazad / Sačuvaj / Dalje uvek vidljiva iznad donjeg menija;
  - **svaki prelazak čuva ceo CV**;
  - „Dalje" proverava obavezna polja koraka.
- **PDF** (`cv/inc/pdf.php`, biblioteka Dompdf u `cv/vendor`):
  - paket `cv-pdf`, WooCommerce proizvod **#722** (99 RSD);
  - posle uplate 30 dana neograničenog preuzimanja u svim šablonima, i posle izmena;
  - tokom promoa za radnike besplatno;
  - ograničenje 30 preuzimanja na sat;
  - upis u istoriju.
- **4 HTML šablona** (`cv/sabloni/`): Klasični, Moderni (tamna bočna kolona), Minimalni (crno-beli, za programe za zapošljavanje), Topli (zaglavlje u boji, veštine kao oznake). Uz njih idu sličice za izbor (`cv/assets/sabloni/`).
- **Naplata** (`inc/naplata-woocommerce.php`):
  - opšte kuke `smena_wc_paketi`, `smena_wc_aktiviraj_paket` i `smena_wc_povratak_url`, pa moduli dodaju pakete bez menjanja toka plaćanja;
  - posle naplate CV-a link vodi nazad na korak „Preuzmi PDF".
- **Ispravka (važi za sve pakete):** kada se poništi uplata napravljena istog dana, paket je ostajao aktivan do kraja dana. Sada odmah ističe (`smena_pomeri_istek`).

### Provereno (test podaci „TCV … Zzz" i test porudžbina, obrisani)
- **Koraci:**
  - Dalje čuva i prelazi (302 na `?korak=sazetak`);
  - Sačuvaj ostaje na koraku sa porukom;
  - nepostojeći korak vraća na prvi;
  - prikazana je samo jedna sekcija.
- **Plaćanje i preuzimanje:**
  - PDF bez uplate se odbija („potrebna uplata");
  - porudžbina pouzećem (99 RSD) → pristup do 9. 1. 2027;
  - sva 4 šablona se preuzimaju kao pravi PDF (srpska slova ispravna);
  - lokal → 403;
  - otkazana porudžbina → pristup odmah ukinut.
- Snimci ekrana: korak 3 (mobilni) i korak „Preuzmi PDF", plaćeno i neplaćeno.
- **Tvoji podaci:** CV tvog profila (#35, 8 redova) nije diran; 57 razgovora netaknuto.

### Otvoreno
- Pregled sopstvenog CV-a u šablonu pre plaćanja (npr. sa vodenim žigom) – za sada se vide sličice sa primer podacima.
- Fotografija se u PDF-u prikazuje ako je postavljena na profilu (klasični, moderni, topli).
- Na produkciji `cv/vendor` mora da se otpremi zajedno sa temom (ili `composer install` u `cv/`).

---

## Unos 14 – Redizajn po uzoru na „jobi" + kontrolna tabla sa tabovima po ulozi (2026-12-11)

### Zahtev
- Izgled aplikacije prema priloženom dizajnu („jobi"), prilagođen ugostiteljstvu.
- Filteri na mobilnom ulaze sleva sa fade efektom, ali ne do kraja ekrana.
- Logoi i ikonice: placeholder slika ili zamućena prava slika.
- Kod lokala moderno prikazan broj trenutnih oglasa.
- Kontejner 1320 px na desktopu, i dalje mobile first.
- Bolje istaknut donji meni.
- Kontrolna tabla sa tabovima:
  - poslodavac: Dashboard, My Profile, My Jobs, Messages, Submit Job, Saved Candidate, Membership, Account Settings, Delete Account;
  - radnik: Dashboard, My Profile, Resume, Messages, Job Alert, Saved Job, Account Settings, Delete Account.
- Sve postojeće funkcije ostaju.

### Urađeno
- **Boje i fontovi** (`src/tokeni.css`):
  - tamnozelena #244034, zeleni tasteri #31795A, limeta #D2F34C, mint #EFF6F3;
  - serifni hero naslovi (Vollkorn);
  - **kontejner 1320 px**.
- **Javni deo** (`src/izgled.css` + partiali):
  - tamno zaglavlje (Poslovi · Radnici · Lokali · „Više");
  - hero sa pretragom (nova pretraga po reči `q`);
  - panel filtera sa sekcijama na rasklapanje – **na mobilnom fioka sleva (fade, 86% širine)**;
  - sortiranje (ocena / najnovije / termin / naknada) i numerisana paginacija;
  - poziv na akciju i novo podnožje.
- **Kartice:**
  - oglas: logo lokala, zelena/crvena oznaka vrste, „Hitno" za danas/sutra, „Prijavi se", sačuvaj;
  - radnik: centrirano, ugao „traži posao", tačka „slobodan ove nedelje", čipovi, Profil/Poruka, srce;
  - lokal: broj aktivnih oglasa sa pulsirajućom oznakom.
- **Slike:** `smena_logo_html()` daje pravu sliku, placeholder krug u boji sa inicijalima ili **zamućenu sliku napravljenu na serveru (12 px)**. Zamućena se koristi za fotografije radnika bez pretplate, pa se original ne šalje u pregledač.
- **Nova stranica `/lokali/`** (#727): lista lokala, podrazumevano po broju aktivnih oglasa.
- **Donja navigacija po ulozi:**
  - aktivna stavka je tamna pilula sa ikonicom u limeti i podebljanim natpisom;
  - poslodavac ima istaknuto „Objavi" u sredini;
  - gost ima Poslovi / Radnici / Lokali / Prijava.
- **Modul `dashboard/`** (vidi `dashboard/README.md`):
  - bočni meni sa avatarom i popunjenošću profila; gornja traka sa pretragom, zvonom za poruke i dugmetom; na mobilnom meni u fioci sleva;
  - okvir se automatski dodaje oko postojećih ekrana, koji se nisu menjali;
  - poslodavac: Kontrolna tabla · Moj profil · Moji oglasi · Poruke · Objavi oglas · Sačuvani radnici · Pretplata · Podešavanja naloga · Obriši nalog;
  - radnik: Kontrolna tabla · Moj profil · CV · Poruke · Obaveštenja o poslovima · Sačuvani oglasi · Podešavanja naloga · Obriši nalog;
  - ostali ekrani (prijave i pozivi, raspored, istorija, ocene, paketi) su u „Brzim vezama" kontrolne table i u donjem meniju.
- **Nove funkcije:**
  - Kontrolna tabla: statistike, sledeće smene / moji oglasi, oglasi za mene, brze veze.
  - Sačuvano: oglasi ili radnici, dugme na karticama.
  - Obaveštenja o poslovima: sačuvana pretraga; dnevni ili nedeljni imejl samo sa novim oglasima (WP-Cron `smena_obavestenja_sat`).
  - Podešavanja naloga: imejl i lozinka, uz trenutnu lozinku.
  - Obriši nalog: traži lozinku i reč „OBRIŠI". Profil postaje „Obrisan nalog", korisnik se briše, a njegove objave prelaze na administratora.
- **Moji oglasi (poslodavac):** tabela oglas / termin / prijave / status / akcije; na mobilnom se pretvara u kartice.
- **Nove stranice:** kontrolna-tabla #728, sacuvano #729, obavestenja #730, podesavanja #731, obrisi-nalog #732.
- **Kuke za module:** `smena_app_pages`, `smena_shortcodes`, `smena_ekran_html`, `smena_zasticene_stranice`.

### Provereno (test podaci „TDZ … Zzz", obrisani)
- **Ekrani:** svi ekrani obe uloge vraćaju 200 i imaju okvir kontrolne table; javne liste nemaju okvir.
- **Sačuvano:**
  - radnik je sačuvao oglas, a pokušaj da sačuva radnika je odbijen;
  - lokal je sačuvao radnika;
  - ispravljena prazna stavka „0" u listi.
- **Obaveštenje o poslovima:**
  - dodato, pronađena 2 oglasa;
  - imejl je poslat **samo test korisniku** (slanje za sve korisnike nije pokretano) i sadrži 2 nova oglasa;
  - drugo slanje odmah posle toga ne šalje ništa;
  - lokal ne može da pravi obaveštenja.
- **Podešavanja naloga:** pogrešna lozinka i prekratka lozinka su odbijene; nova lozinka radi.
- **Brisanje naloga:**
  - bez reči „OBRIŠI" i sa pogrešnom lozinkom je odbijeno;
  - ispravno: korisnik je obrisan, a profil je „Obrisan nalog" (nacrt, bez telefona, vlasnik administrator).
- **Snimci ekrana** (desktop i mobilni): poslovi, radnici, lokali, kontrolna tabla obe uloge, moji oglasi, fioka sa filterima na mobilnom.
- **Ispravljeno posle snimaka:**
  - meni zaglavlja se lomio u dva reda → stranice sajta su prebačene u „Više";
  - tabela je bila pokvarena jer WordPress menja `&` u klasama → zamenjeno CSS pravilima;
  - donji meni je bio iznad zatamnjenja fioke.
- **Tvoji podaci:** 57 razgovora i tvoj CV (#35) nisu dirani.

### Napomene
- **WooCommerce se tokom rada sam ažurirao na 11.3.2.** Bilo je to automatsko ažuriranje, sa oko 1,5 minut „Maintenance" poruke. Nije posledica izmena teme; sajt radi.
- Plavi okrugli čet dole desno je drugi dodatak (ne tema). Na mobilnom delimično prekriva stavku „Nalog" u donjem meniju; može se pomeriti u podešavanjima tog dodatka.

### Otvoreno
- Grafikon „pregleda oglasa" iz dizajna nije urađen, jer aplikacija još ne broji preglede (može se dodati brojač).
- Newsletter iz podnožja nije dodat, jer ta funkcija ne postoji.
- Ostali ekrani (profil, forma oglasa, pretplata, poruke) već koriste nove boje i okvir; mogu se dodatno uskladiti sa karticama iz dizajna, korak po korak.

---

## Unos 15 – Naziv „Tezgarenje", liste grid/lista, sortiranje, čet, profili, vodoravni skrol (2026-12-12)

### Zahtev
- Ispraviti naziv aplikacije u **Tezgarenje**; firma koja realizuje je **Fluxio Systems**.
- Liste oglasa, radnika i lokala:
  - prikaz u mreži ili kao lista;
  - na mobilnom po jedna kartica;
  - bez informacije „još 1 od 2".
- Sortiranje po hitnosti i po traženim/ponuđenim dnevnicama.
- Proveriti vodoravni skrol na svim stranicama.
- Čet urediti po uzoru na moderne četove, uz zadržane funkcije.
- Ista navigacija na svakoj stranici.
- Profil radnika i lokala po slici „Candidate Profile":
  - bez videa;
  - „Prikaži još" na mobilnom;
  - oglasi lokala kao lista, ocene kao slajder.

### Urađeno
- **Naziv:**
  - konstante `SMENA_NAZIV` („Tezgarenje") i `SMENA_FIRMA` („Fluxio Systems") u `functions.php`;
  - menjani su logo, podnožje („Realizacija: Fluxio Systems"), naslovi imejlova, napomene porudžbina, admin meni, SEO tekstovi i šabloni informativnih stranica;
  - zamena je **ciljana** (64 mesta u kodu): reč „smena" u značenju radne smene nije menjana.
- **U bazi:**
  - naziv sajta „Smena" → „Tezgarenje";
  - 7 informativnih stranica (#73–#79) dobilo je iste ciljane zamene; WordPress čuva reviziju, pa se mogu vratiti;
  - proizvod #44 → „Tezgarenje pretplata – 1 mesec".
- **Liste:**
  - prekidač mreža/lista (pamti se u kolačiću `smena_prikaz`);
  - na mobilnom uvek jedna kartica u redu;
  - uklonjeno „još X od Y" sa kartica;
  - nove varijante kartica za listu (oglas, radnik, lokal).
- **Sortiranje:**
  - oglasi: najbolje ocenjeni / **najhitnije** / **najveća i najmanja naknada** / najnovije;
  - radnici: najbolje ocenjeni / **slobodni najranije** (bez dana zauzetih dogovorom) / **najveća i najmanja tražena dnevnica** (samo poslodavci sa pretplatom) / najnoviji;
  - lokali: najviše oglasa / **najhitniji oglasi** / **najveća ponuđena naknada** / ocena / najnoviji;
  - po iznosu sortiraju samo oni koji iznos vide, da se ne bi otkrio redosled zaštićenih iznosa;
  - novi pomoćnik `smena_sort_meta_sql()` i argument `smena_sort_sql` u upitima.
- **Ista navigacija svuda:** tamno zaglavlje se sada prikazuje i u kontrolnoj tabli (bočni meni naloga je ispod njega), a donji meni je isti na svim stranicama. Na mobilnom je u kontrolnoj tabli traka „☰ naziv taba" + zvono.
- **Čet** (`chat/views/poruke.php`, `chat/assets/chat.js`):
  - levo sanduče sa pretragom i filterima Sve / Nepročitane / O smeni, desno razgovor;
  - oblačići (moje desno tamnozeleno, tuđe levo belo) i razdelnici po danima;
  - dogovor o smeni kao kompaktna traka koja se rasklapa;
  - brza pitanja u traci, polje za kucanje sa okruglim dugmetom;
  - sve funkcije su zadržane (uživo osvežavanje, viđeno, online, pregovor, cena, brza pitanja, samo tekst).
- **Profili:**
  - tamna traka sa naslovom i putanjom;
  - okviri sekcija sa naslovom na ivici; radno iskustvo i obrazovanje kao vremenska linija (iz CV-a); veštine kao oznake; dostupnost;
  - bočni mint panel sa podacima i istaknutom dnevnicom; na mobilnom panel ide prvi, pa se dnevnica vidi bez skrolovanja;
  - „Prikaži još" za dug tekst na mobilnom; ocene u slajderu.
  - Lokal: trenutni oglasi kao lista (najbliži termin prvi), „Otvori u mapama" za prijavljene.
- **Ispravke:**
  - `/pretplata/` i `/ocene/` su ponovo javne. Od prošlog koraka su greškom tražile prijavu, jer su postale tabovi.
  - Uklonjeni su uzroci vodoravnog skrola: kolona grida u kontrolnoj tabli, traka sortiranja na lokalima, `fieldset` (`min-width: 0`) i polje za fotografiju u profilu.

### Provereno (test podaci „THS … Zzz" i test razgovor, obrisani)
- **Vodoravni skrol:** 51 strana (gost, radnik, lokal) × 6 širina (360, 390, 414, 768, 1024, 1440) = **306 merenja** preko Chrome DevTools protokola, sa emulacijom tačne širine (Chrome bez prozora inače ne ide ispod 500 px).
  - Posle ispravki: **nijedna strana nema vodoravni skrol.**
  - Profil je naknadno ponovo izmeren na 360/390/414.
- **Sortiranja:**
  - naknada 8000→3500 i obrnuto;
  - hitnost po datumu;
  - dnevnica 7500→3500 i obrnuto;
  - radnici slobodni najranije;
  - lokali po najvećoj naknadi i najbližem oglasu.
- **Čet (pravo slanje kroz stranicu):** poruka poslata, oblačić se pojavio, HTML u poruci je ostao tekst, razdelnici dana rade.
- **Snimci ekrana:** liste (mreža i lista, mobilni i desktop), čet (mobilni i desktop), profil radnika i lokala, kontrolna tabla.
- **Tvoji podaci:** 57 razgovora i tvoj CV (#35) nisu dirani. Test razgovor je obrisan.

### Napomene
- Na desktopu plavi okrugli čet dodatka (nije deo teme) delimično prekriva dugme za slanje u četu. Može se pomeriti u podešavanjima tog dodatka.
- Imejl „Od" u WooCommerce podešavanjima (ime pošiljaoca) podešava se ručno: WooCommerce → Podešavanja → Imejlovi.

### Otvoreno
- Mapa lokacije sa slike nije ugrađena (potreban je ključ za mape). Umesto nje postoji link „Otvori u mapama".

---

## Unos 16 – Ispravljen veliki skup test podataka za uvoz + popravke uvoza (2026-12-12)

### Zahtev
Na osnovu strukture podataka napraviti JSON za bulk uvoz i testiranje. Priloženi `svi_smene2.json` je pravio greške pri uvozu – ispraviti ga i novi uvoz smestiti u folder.

### Urađeno
- **Novi fajl `docs/primeri-uvoza/test-podaci-2.json`:** 23 lokala, 60 radnika, 55 oglasa, 137 prijava, 46 ocena, 153 poruke. Ispravljeno je 51 problem, 52 izmene (spisak je u `docs/primeri-uvoza/README.md`):
  - imejl sa ćiriličnim „о";
  - zanimanja i specijalnosti kojih nema u aplikaciji – uvoz ih je tiho preskakao, pa su 4 oglasa ostala bez zanimanja;
  - 10 prošlih oglasa sa više završenih prijava nego mesta;
  - 3 radnika potvrđena na dve smene u isto vreme;
  - 3 poruke vezane za pogrešan lokal;
  - dodata pretplata za 20 lokala, a 3 su namerno bez nje, za probu zaključanih funkcija.
- **Uvoz (`inc/uvoz.php`):**
  - nepoznate vrednosti u listama izbora sada se prijavljuju kao **upozorenja**;
  - imejl sa nedozvoljenim znakom je **greška** (ranije ga je WordPress tiho menjao);
  - izveštaj prikazuje upozorenja.
- **Ispravljena greška u ocenama (`inc/cpt-ocena.php`):**
  - Radnja „preračunaj prosek posle brisanja ocene" ostajala je aktivna za svako sledeće brisanje u istom zahtevu. Pri brisanju uvoza zato je upisivala `prosek` i `broj_ocena` za već obrisane profile.
  - Sada se pokreće samo jednom, za tu ocenu, a `smena_recalc_ocena()` preskače nepostojeće profile.
  - Obrisano je **148 takvih redova bez posta**, nastalih ranijim brisanjima test uvoza. Nijedan postojeći profil nije diran.

### Provereno (izolovane kopije sa imenima „TUV/TUO/TUF/TUW …", sve obrisane)
- **Statička provera** (bez upisa u bazu): originalni fajl ima 51 problem, ispravljeni 0.
- **Pravi uvoz ispravljenog fajla** (kopija „TUV"):
  - 474 reda, 0 grešaka;
  - pretplata ispravna (Lipa 2 ima, Grill House nema);
  - zanimanja ispravna, ocene izračunate, 110 razgovora.
- **Original kroz komandnu liniju i kroz pravu admin formu** (kopija „TUO"): uvoz se završava bez prijavljene greške (oko 40 s), ali sa pogrešnim podacima (prazno zanimanje, preklopljene smene). Tačnu poruku koju si ti video nisam uspeo da izazovem.
- **Posle ispravke brisanja:** novi uvoz pa brisanje ne ostavlja nijedan red bez posta (dostupnost, istorija, čet, meta tabele = 0).
- **Nove poruke uvoza:** nepoznato zanimanje i specijalnost daju upozorenja, ćirilično „о" u imejlu daje grešku.
- **Tvoji podaci:**
  - uvoz `uvoz-20261209-2112` i 57 razgovora nisu dirani;
  - privremena admin sesija za test je poništena (tvoja sesija je ostala);
  - mu-plugin za test je obrisan.

### Otvoreno
- Ako se greška pri uvozu ponovi, pošalji tačnu poruku iz izveštaja.
- Zanimanja Sommelier, Sushi majstor, Pekar i Roštilj majstor mogu se dodati u aplikaciju, ako ih želiš kao posebna zanimanja.

---

## Unos 17 – Greška na serveru: „Call to undefined function mb_strtolower()" (2026-12-12)

### Zahtev
Uvoz na `tezgarenje.rs` puca: `Fatal error: Uncaught Error: Call to undefined function mb_strtolower() in …/inc/uvoz.php on line 435`.

### Uzrok
- Na serveru PHP ekstenzija **mbstring** nije uključena (lokalno u Laragonu jeste, pa se greška nije javljala).
- WordPress sam dopunjava samo `mb_substr` i `mb_strlen`.
- Tema koristi i `mb_strtolower` (11 mesta: uvoz, CV, čet…) i `mb_strtoupper`, a biblioteka za CV PDF (Dompdf) koristi još dvadesetak `mb_*` funkcija.

### Urađeno
- **Novi fajl `inc/kompatibilnost.php`**, koji se učitava PRVI u `functions.php`:
  - ako mbstring nedostaje, učitava zvanični **Symfony polyfill-mbstring** (čist PHP, instaliran u `cv/vendor/symfony/polyfill-mbstring`, 174 KB);
  - ako ni njega nema (npr. `vendor` nije otpremljen), definiše rezervne `mb_strtolower` / `mb_strtoupper` za ASCII, srpsku latinicu i ćirilicu;
  - administrator dobija obaveštenje u adminu da uključi mbstring na hostingu (brže je od zamene).
- Kada mbstring postoji (kao lokalno), ništa se ne menja: koriste se PHP funkcije.

### Provereno
- **PHP pokrenut bez php.ini, sa svim ekstenzijama osim mbstring** (kao na serveru):
  - tema se učitava;
  - `mb_strtolower("ČĆĐŠŽ Konobar ЉУБА")` → „čćđšž konobar љуба";
  - uvoz sa srpskim slovima radi, sa upozorenjem za nepoznato zanimanje;
  - zanimanja i specijalnosti se prepoznaju po nazivu sa kvačicama;
  - **CV u PDF-u se pravi**;
  - kartica radnika se iscrtava.
  - Test podaci „TMB … Zzz" su obrisani.
- **Rezerva bez polyfill-a:** latinica i ćirilica se ispravno pretvaraju u mala i velika slova.
- **Lokalno sa mbstring:** sajt radi (200) i koristi PHP funkcije, a ne zamenu.

### Za server
- Otpremi celu temu (najmanje `functions.php`, `inc/kompatibilnost.php` i `cv/vendor/`).
- Na serveru je trenutno starija verzija teme (greška je na liniji 435, a ovde je to druga linija).
- Preporuka: na hostingu uključiti PHP ekstenziju **mbstring** (cPanel → Select PHP Version → Extensions). Zamena tada nije potrebna.

---

## Unos 18 – Lepljiva (sticky) navigacija (2026-12-13)

### Zahtev
Navigacija treba da bude sticky (da ostane na vrhu pri skrolovanju).

### Uzrok
Traka menija je već imala `sticky top-0`, ali se nalazi unutar omotača `<header class="smena-site-header">` (template part). Omotač je visok tačno koliko i meni, a sticky element se lepi samo unutar svog roditelja, pa je meni odlazio sa ekrana.

### Urađeno
- `src/tailwind.css`: `.smena-site-header { display: contents; }`. Omotač više ne učestvuje u rasporedu, pa se meni lepi za vrh cele stranice. Promo traka iznad menija odlazi pri skrolovanju, a meni ostaje.
- Traka menija dobila je klasu `smena-zaglavlje`.
- Kad je administrator prijavljen, meni se pomera ispod WordPress admin trake (32 px, na ekranima širim od 782 px).
- Važi za sve stranice, i u kontrolnoj tabli (bočni meni i traka naloga su već računati ispod zaglavlja).

### Provereno
- Statička kopija strukture šablona sa pravim izgrađenim CSS-om, 390 i 1440 px, skrol 1500 px:
  - meni na vrhu: `top = 0 px`;
  - sa admin trakom: `top = 32 px`;
  - kontrola bez ispravke: `−1464 px` (meni odlazi).
- **Uživo na smena.test nije provereno:** Apache i MySQL u Laragonu su trenutno zaustavljeni (port 80 ne odgovara). Nisam ih pokretao.

---

## Unos 19 – Generalni pregled aplikacije i prezentacija (2026-12-14)

### Zahtev
Jedan generalni dokument sa svim detaljima funkcionisanja aplikacije, za pregled celog stanja. Uz to, prezentacija celog projekta za široku publiku, sa vizuelnim elementima.

### Urađeno
- **`docs/PREGLED-APLIKACIJE.md`** ima 27 poglavlja:
  - uloge, privatnost, mapa stranica, navigacija;
  - liste, oglas, profili, tok smene sa statusima, čet i pregovor;
  - planer, ocene i penali, CV, kontrolna tabla;
  - plaćanja i paketi, promo, istorija i CSV, obaveštenja, SEO, dizajn;
  - bezbednost, administracija, baza, uvoz, arhitektura i zahtevi servera;
  - ograničenja, otvorena pitanja i spisak dokumenata.
- **Prezentacija (14 slajdova)** objavljena kao privatni Artifact: https://claude.ai/artifact/4c6Gww4YquJni8Urc6w1cs
  - Tok: problem → rešenje → za koga → kako radi (5 koraka) → funkcije → čet → planer → poverenje → cene → promo → tehnologija → stanje → kraj.
  - Izgled: boje i fontovi aplikacije (tamnozelena, limeta, Manrope i Vollkorn); ilustracija četa i kalendara.
  - Beleške za govornika su na svakom slajdu.
- Kopija izvornih fajlova prezentacije je u `docs/prezentacija/`.

### Provereno
- Stanje promo-a je provereno u bazi (samo čitanje):
  - globalni promo je **isključen**, a period 1. 12. 2026 – 31. 1. 2027 je samo podešen;
  - promo za nove korisnike je **uključen** (30 dana za lokal, 7 dana za radnika).
- Prvi nacrt dokumenta je to pogrešno navodio. Ispravljeno je u poglavljima 17 i 27.
- Cene i ograničenja u prezentaciji su preuzeti iz koda i dokumenta. Nijedna statistika nije izmišljena. Primer razgovora i kalendar su označeni kao ilustracija u beleškama.

### Otvoreno
- Prezentacija je privatna. Pre deljenja treba je podeliti preko menija Share na stranici prezentacije.
- Ako se uključi globalni promo, treba ažurirati slajd „Promo“ i poglavlje 17.

---

## Unos 20 – Prijava i registracija preko WooCommerce-a / WordPress-a (2026-12-15)

### Zahtev
Prijava i registracija treba da budu zasnovane na WooCommerce/WordPress prijavi, nikako ručno izvedene. Treba da rade sve kuke, a tema samo da ih stilizuje.

### Zatečeno
- Tema je imala svoje obrade preko `admin-post.php`: `smena_handle_login` (sopstveni `wp_signon`) i `smena_handle_registracija` (sopstveni `wp_insert_user`).
- WooCommerce kuke se zato nisu okidale: `woocommerce_process_*_errors`, `woocommerce_created_customer`, `woocommerce_login_form*`, `woocommerce_register_form*`, WC imejl „Novi nalog“, captcha i slični dodaci za WC forme.
- WooCommerce registracija je bila isključena (`woocommerce_enable_myaccount_registration = no`).

### Urađeno
- **`inc/auth.php` je prepisan.** Ručne obrade su uklonjene. Forme šalju WooCommerce polja i nonce-ove (`login` / `woocommerce-login-nonce`, `register` / `woocommerce-register-nonce`), pa ih obrađuje `WC_Form_Handler`.
- Tema samo dopunjuje tok kroz zvanične kuke:
  - `woocommerce_process_registration_errors`: ime, prihvatanje uslova, lozinka od najmanje 8 znakova;
  - `woocommerce_new_customer_data`: uloga radnik ili poslodavac umesto `customer`, ime za prikaz;
  - `woocommerce_created_customer`: profil kao nacrt i akcija `smena_registrovan` (promo za nove korisnike, istorija);
  - `woocommerce_registration_redirect`: /profil/;
  - `woocommerce_login_redirect`: po ulozi, ili nazad na zaštićenu stranicu.
- Registracija je uvek uključena, a lozinku bira korisnik. Rešeno filterima `pre_option_…`, vrednosti u bazi nisu menjane.
- **Forme sa svim WC kukama:**
  - `views/login.php` i novi `views/partials/forma-prijava.php`: `woocommerce_before/after_customer_login_form` i `woocommerce_login_form_start/…/end`;
  - `views/registracija.php`: `woocommerce_register_form_tag/start/…/end`, tekst o privatnosti iz WC-a, polje za korisničko ime ako ga WC podešavanje traži.
- **Prepisani WC šabloni** u `woocommerce/myaccount/` (iste verzije i kuke kao originali): `form-login.php`, `form-lost-password.php`, `form-reset-password.php`, `lost-password-confirmation.php`.
- **Preusmerenja:**
  - gost na `/my-account/` → `/prijava/`;
  - posle promene lozinke → `/prijava/?smena_msg=lozinka_promenjena`;
  - zaštićene stranice → `/prijava/?redirect_to=…`, a WooCommerce sam dodaje polje `redirect`.
- **Srpski:** poruke WooCommerce-a i WordPress-a za prijavu, registraciju i lozinku prevedene su preko `gettext_woocommerce` / `gettext_default`. Podrazumevani engleski tekst o privatnosti zamenjen je srpskim, a tekst koji je izmenio admin se ne dira.
- **CSS (`src/tailwind.css`):** WooCommerce poruke, klasične i blok-varijanta `wc-block-components-notice-banner`, u izgledu `.smena-notice`. Pravila su van `@layer`, jer bi WC CSS inače pobedio.

### Provereno (HTTP, izolovan nalog `tauth-zzz-…@example.test`, posle obrisan)
- Registracija bez imena, sa kratkom lozinkom i bez uslova: tri greške na srpskom, unete vrednosti ostaju.
- Ispravna registracija lokala:
  - 302 → `/profil/?smena_msg=registrovan`;
  - uloga je `poslodavac`, ime upisano, profil je nacrt sa imejlom;
  - promo je dodelio pretplatu do 14. 1. 2027.
- Isti imejl ponovo: „Nalog sa adresom … već postoji“.
- Prijava:
  - pogrešna lozinka: „Lozinka za adresu … nije tačna“;
  - nepostojeći imejl: „Ne postoji nalog sa tom imejl adresom“;
  - ispravna: → `/berza-radnika/`;
  - sa `redirect_to=/profil/`: → `/profil/`.
- Jedan uređaj: posle tri prijave ostala je jedna sesija.
- Gost `/my-account/` → `/prijava/`. Gost `/profil/` → `/prijava/?redirect_to=…`.
- Lozinka:
  - zahtev za link → „Proveri imejl“;
  - link iz imejla otvara formu „Nova lozinka“;
  - lozinke se ne poklapaju → greška;
  - ispravno → `/prijava/` sa porukom;
  - prijava novom lozinkom radi.
- Snimci ekrana (390 i 1440 px): prijava, registracija sa greškama, zaboravljena lozinka, nova lozinka sa greškom.
- Test-nalog, profil i meta su obrisani. Opcije WooCommerce-a u bazi su nepromenjene.

### Otvoreno
- Sajt je na jeziku `en_US`, pa su **WooCommerce imejlovi** („Novi nalog“, „Promena lozinke“) na engleskom. Preporuka: Podešavanja → Opšte → Jezik sajta = Srpski. Tada WC i WP preuzimaju srpske prevode, a prevodi iz teme ostaju kao rezerva.
- Ako na serveru postoji neki dodatak za captchu ili 2FA, on se sada sam pojavljuje u formama (kuke `woocommerce_login_form` / `woocommerce_register_form`).

---

## Unos 21 – Nove brend boje, theme.json, datumi, Yoast, filteri, više zanimanja, stalno zaposlenje (2026-12-17)

### Zahtev
1. Uklopiti nove brend boje (`src/tokeni.css`) u postojeću strukturu.
2. Datumi po formatu iz WordPress podešavanja.
3. SEO radi Yoast.
4. U `theme.json` upisati boje i ostalo bitno za dizajn (stranice u Gutenbergu).
5. Hero filter služi za brzu pretragu: datum i tip radnika/posla, višestruki izbor, bez imena.
6. Filteri na listama: višestruki izbor, samo datum (bez sati).
7. Lokacija ne treba poslodavcu (berza radnika), a radniku treba (berza poslova).
8. Osoba može imati više zanimanja. Nekad jedna osoba radi više poslova u smeni (šank + sala).
9. Oznaka „dostupan i za stalno zaposlenje“, sa filterom za poslodavce.

### Urađeno
- **Boje:**
  - `src/tokeni.css` je sređen po istom formatu: komentari, mala slova u hex vrednostima, tabovi;
  - dodati su `--highlight-hover` i mapiranja `primary-hover` / `highlight-hover`.
- **Kombinacije napravljene za limetu**, sada na korali sa belim tekstom: `bg-highlight text-brand` → `text-highlight-foreground` (logo, „Hitno“, dugme u podnožju, plus u donjem meniju, ikone statistike).
- **Uklonjene boje upisane direktno u kod:**
  - hover `#c3e63a` → `hover:bg-highlight-hover`;
  - zelene ivice → `border-border`;
  - istaknuta kartica → `border-accent bg-accent/25`;
  - SVG strelice i čekovi → nove boje;
  - boja avatara `#31795a` → `#4969e8`.
- **theme.json:**
  - paleta zadržava nazive iz Twenty Twenty-Five (`base`, `contrast`, `accent-1…6`, `white`) sa novim bojama, da postojeći šabloni i stilske varijante rade;
  - dodate semantičke boje: `muted`, `secondary-foreground`, `primary-hover`, `success(-foreground)`, `warning(-foreground)`, `destructive`;
  - gradijenti, senke (`soft`, `lift`), širine (760 / 1320 px);
  - fontovi: Manrope + Vollkorn umesto nekorišćenog Bricolage;
  - dugme: pilula, plavo, hover tamnoplavo;
  - stilovi za blokove Naslov (samo `.wp-block-heading`), Citat, Pullquote, Tabela, Detalji, Slika.
- **Datumi (`inc/helpers.php`):**
  - novi `smena_datum_format()`, `smena_format_datuma()`, `smena_format_bez_godine()`;
  - `smena_datum_dugo()` → „17.12.2026“, `smena_datum_kratko()` → „Pet, 19.12.“ (godina ako nije tekuća);
  - srpski nazivi dana i meseci i kad je sajt na `en_US`;
  - čet i istorija koriste „Format vremena“, a lista razgovora prikazuje vreme za danas i datum za ranije.
- **Yoast (`inc/seo.php`):**
  - naslovi, meta, OG, WebSite/Organization i FAQ se prepuštaju pluginu;
  - ostaje JobPosting za oglase;
  - noindex preko `wpseo_robots_array`;
  - Yoast sitemap bez privatnih stranica, radnika, proizvoda i isteklih/popunjenih oglasa (`wpseo_exclude_from_sitemap_by_post_ids`, `wpseo_sitemap_exclude_post_type`, `wpseo_sitemap_entry`).
- **Filteri (novi modul `inc/filteri.php`):**
  - `smena_get_lista()`, `smena_get_datumi()`, `smena_filter_datumi_ponuda()` (14 dana), `smena_meta_jedno_od()` (radi i sa starom jednom vrednošću i sa listom), `smena_oglas_zanimanja()` + `_tekst()`, `smena_radnik_stalno()`, `smena_filter_broj_aktivnih()`.
- **Hero (`views/partials/hero.php`):**
  - poslovi i radnici: „Kada?“ + „Zanimanje“; lokali: „Tip lokala“ + „Grad“;
  - padajući paneli sa čipovima, višestruki izbor;
  - `smena.js` ispisuje izabrano, a otvoren je samo jedan panel;
  - hero nema `overflow-hidden`, da se panel ne seče.
- **Panel filtera (`views/partials/berza-filteri.php`):**
  - čipovi sa višestrukim izborom za datume, zanimanja, vrste, tipove lokala i doba dana, sa brojem izabranih u naslovu sekcije;
  - na berzi radnika nema lokacije ni sati, a dodato je „Samo dostupni i za stalno zaposlenje“.
- **Upiti:**
  - poslovi: zanimanje, vrsta i datum kao lista, „Samo za mene“ radi i sa oglasima sa više zanimanja;
  - radnici: lista datuma (slobodan bar jednog dana), zanimanja i specijalizacije, tip lokala, doba, stalno;
  - lokali: tip lokala kao lista;
  - `inc/dostupnost.php`: nova opcija `'datumi' => […]`.
- **Sortiranje:** forma više ne gubi filtere koji su liste.
- **Više zanimanja na oglasu:**
  - polje „Zanimanje (šta jedna osoba radi)“ je sada višestruki izbor, uz uputstvo;
  - stari oglasi sa jednom vrednošću se ispravno prikazuju i menjaju;
  - na kartici stoji oznaka „Šanker + Konobar“, a na oglasu red „Posao: Jedna osoba: …“;
  - „Pronađi slobodne radnike“ šalje zanimanja i datum.
- **Stalno zaposlenje:**
  - novo polje radnika `stalno` (sekcija 03 / Dostupnost);
  - zelena oznaka na kartici (mreža i lista) i na profilu;
  - filter na berzi radnika.

### Provereno
- Izolovani podaci „TFlt Zzz“ (lokal, oglas Šanker + Konobar, radnik konobar, stalno, slobodan sutra): **17 provera filtera** (zanimanja, datumi, vrsta, „za mene“, stari linkovi, stalno, doba, tip lokala), sve sa očekivanim rezultatom. Podaci su posle obrisani (postovi, meta, dostupnost = 0).
- Stari oglas iz baze (`'konobar'` kao tekst): polje pokazuje „konobar“ štiklirano, prikaz „Konobar“.
- Formati datuma: `d.m.Y`, `j. F Y.`, `F j, Y`, `Y-m-d`, `l, j. M Y`, `j.n.Y`.
- Strane (200, bez PHP grešaka): početna, poslovi, radnici, lokali, sa novim i starim parametrima.
- Nema vodoravnog skrola na 360, 390, 768 i 1024 px, ni sa otvorenim panelom.
- **Snimci:**
  - prva provera je pokazala da stilovi linkova i naslova iz `theme.json` (van CSS slojeva) pregaze aplikaciju: naslov u heru nevidljiv, linkovi plavi;
  - ispravljeno: naslovi su vezani za `core/heading`, a linkovi u Gutenberg sadržaju su u temi (`.wp-block-post-content … a:not([class])`);
  - posle ispravke je sve u redu.

### Otvoreno
- U `styles/` su stilske varijante iz Twenty Twenty-Five (Evening, Noon…), koje u Site Editor-u menjaju celu paletu. Preporuka: obrisati ih ako se ne koriste.
- Prezentacija (Unos 19) je u staroj zelenoj paleti. Može da se prebaci na nove boje.
- „Stalno zaposlenje“ je oznaka radnika. Oglasi za stalni posao (kao vrsta angažovanja) nisu dodati; to je posebna odluka.

---

## Unos 22 – Pica majstor, kalendar za datum, deljenje, praćenje lokala, pregled imejlova (2026-12-17)

### Zahtev
1. „Picer“ → „Pica majstor“.
2. Datum u filterima ne kao oblačići, nego polje koje otvara iskačući kalendar (kao raspored radnika).
3. Deljenje radnika, poslodavaca i oglasa kroz kanale komunikacije.
4. Radnik može da zaprati lokal i dobije imejl kad lokal objavi nov oglas.
5. Za administratora: pregled svih imejlova aplikacije, kao u WooCommerce-u.

### Urađeno
- **Pica majstor:**
  - menja se samo naziv (`inc/helpers.php`), a ključ `picer` ostaje, pa postojeći podaci i uvoz rade;
  - uvoz prepoznaje i „Picer“ po ključu.
- **Izbor datuma** (`views/partials/datum-izbor.php`, JS u `smena.js` odeljak 6, CSS „Izbor datuma“):
  - polje sa ikonom kalendara otvara `<dialog>` u stilu rasporeda (mobilni odozdo, desktop na sredini);
  - 30 dana po nedeljama od ponedeljka, sa oznakom meseca i današnjeg dana;
  - više dana, „Očisti“, „Primeni“ (u filteru odmah primenjuje);
  - zatvaranje klikom na pozadinu ili X vraća poslednji primenjeni izbor;
  - bez JS ostaje obično polje za datum;
  - isti kalendar je i u hero pretrazi („Kada?“ → „Izaberi“).
- **Deljenje** (`views/partials/podeli.php`, `smena.js` odeljak 7):
  - dugme „Podeli“ na oglasu, profilu radnika i profilu lokala;
  - na telefonu otvara meni telefona (Web Share), a na računaru meni sa kanalima: WhatsApp, Viber, Telegram, Facebook, LinkedIn, X, imejl, SMS i „Kopiraj link“;
  - kanali su obični linkovi; lista se menja filterom `smena_podeli_kanali`.
- **Praćenje lokala** (`dashboard/inc/pracenje.php`):
  - dugme „Prati lokal“ / „Pratiš lokal“ (prekidač) na profilu lokala i u kratkom opisu lokala na oglasu; gost dobija link na registraciju;
  - user meta `smena_prati`, najviše 100 lokala; upis u istoriju;
  - na profilu lokala piše broj pratilaca;
  - kontrolna tabla → Obaveštenja o poslovima: „Lokali koje pratiš“, sa prestankom praćenja;
  - pri prvoj objavi oglasa zakazuje se WP-Cron (+1 min) i šalje imejl `pracenje_oglas` svim pratiocima, jednom po oglasu (meta `pratioci_obavesteni`);
  - uvoz ne šalje imejlove (`$GLOBALS['smena_uvoz_u_toku']` u `inc/uvoz.php`).
- **Modul imejlova** (novi folder `mejlovi/`, README):
  - 11 vrsta imejlova u `inc/tipovi.php`;
  - `smena_email()`: uključen/isključen, sopstveni naslov, zaglavlje i tekst sa oznakama, HTML šablon u brend bojama sa dugmetom (ili običan tekst), pošiljalac, podnožje, dnevnik poslednjih 300;
  - **svih 6 mesta sa `wp_mail`** prebačeno je na `smena_email` (čet, obaveštenja o poslovima, kontakt, pretplata, promo, podsetnici);
  - stranica **Tezgarenje → Imejlovi**: lista (status, grupa, primalac, kada, broj poslatih, Uredi, Pregled), WooCommerce imejlovi sa linkovima, izmena, pregled u pregledaču, probni imejl, „Vrati podrazumevano“, tab „Poslato“ i „Podešavanja“.

### Provereno
- **Izolovani podaci „TPrt Zzz“** (lokal, radnik-korisnik, oglas Šanker + Konobar); imejlovi su presretani preko `pre_wp_mail`, ništa nije stvarno poslato:
  - broj pratilaca je 1;
  - objava oglasa zakazuje slanje;
  - poslat je 1 imejl, a ponovno slanje daje 0;
  - imejl je HTML u brend bojama, sa dugmetom i tekstom „Šanker + Konobar“;
  - isključen imejl se ne šalje i u dnevniku piše „isključen“;
  - izmenjen naslov i tekst rade, uključujući `{ime}`.
- Posle testa su obrisani postovi, korisnik, meta i zakazani događaj. Dnevnik i podešavanja imejlova vraćeni su na prethodno stanje (prazno).
- Snimci:
  - kalendar u filteru (desktop) i u heru (mobilni, odozdo);
  - polje sa izabranim datumima „Sub, 19.12., Ned, 20.12.“;
  - profil lokala sa „Prati lokal“ i „Podeli“;
  - izgled imejla.
- Administratorska stranica, prikazana kao admin (sva 4 ekrana), bez grešaka: 11 imejlova aplikacije i 17 WooCommerce imejlova.
- Početna, poslovi, radnici, lokali, profil lokala, oglas i profil radnika: 200, bez PHP grešaka.

### Otvoreno
- Imejlovi stižu samo ako server šalje poštu. Na produkciji treba SMTP dodatak, a adresa pošiljaoca treba da bude na domenu sajta (Tezgarenje → Imejlovi → Podešavanja).
- WooCommerce imejlovi su na engleskom dok je jezik sajta `en_US` (vidi Unos 20).

---

## Unos 23 – Klizač za cenu rada u filterima, WhatsApp obaveštenja o porukama (2026-12-17)

### Zahtev
1. U filtere dodati klizač za cenu rada.
2. Da li je moguće da korisnik koji dobije poruku u aplikaciji dobije i obaveštenje na WhatsApp?

### Urađeno
- **Klizač cene** (`views/partials/cena-slider.php`, `inc/filteri.php`, `smena.js` odeljak 8, CSS „Klizač cene“):
  - dva klizača na istoj traci (od–do), korak 500 RSD, opseg iz stvarnih iznosa (keš 1 h);
  - **poslovi:**
    - nova meta `naknada_smena` (naknada po smeni): po smeni i dnevnica = iznos, po satu = iznos × sati smene, mesečno = 0 (nije u klizaču);
    - računa se sama kad se promeni iznos, tip ili radno vreme (`added/updated_oglas_meta`);
    - postojeći oglasi su jednokratno preračunati (`smena_naknada_smena_v1`);
  - **radnici:** tražena dnevnica;
  - **privatnost:** gost na poslovima i lokal bez pretplate na radnicima vide zaključan klizač sa objašnjenjem, a filter se za njih ne primenjuje;
  - ceo opseg = bez filtera (polja se ne šalju); sortiranje čuva opseg (`cena_od` / `cena_do`).
- **WhatsApp – odgovor: da, moguće je**, preko zvaničnog WhatsApp Business Cloud API-ja (Meta). Novi modul `whatsapp/` (README):
  - čet okida akciju `smena_cet_van_aplikacije` na istom mestu kao imejl, pa važi isto pravilo: samo ako korisnik nije u aplikaciji, najviše 1 u 15 min po razgovoru;
  - šablonska poruka `nova_poruka` sa parametrima {{1}} = ko je poslao i {{2}} = link na razgovor;
  - korisnik u profilu uključuje „Obaveštenja o novim porukama i na WhatsApp“ (broj iz profila); polje se vidi tek kad je modul uključen;
  - **Tezgarenje → WhatsApp:**
    - uputstvo za Meta Business (verifikacija, aplikacija, broj, trajni token, šablon za odobrenje);
    - Phone number ID, token (ne prikazuje se ponovo), ime i jezik šablona;
    - probna poruka;
    - dnevnik sa delimično sakrivenim brojem.
  - Dok podaci nisu uneti i slanje nije uključeno, modul ne radi ništa.

### Provereno
- **Klizač, izolovani podaci „TCen Zzz“** (oglasi: 1000/h 17–23 h, 4000 po smeni, 90.000 mesečno; radnik sa dnevnicom 5200):
  - po satu = 6000, a posle promene kraja smene na 01:00 = 8000;
  - po smeni = 4000; mesečno = 0;
  - filter 7500–8500 → samo „po satu“; 3500–5000 → samo „po smeni“; bez filtera → sva tri;
  - radnik je u 5000–5500, a nije u 3500–4500;
  - gost: filter se ignoriše, klizač je zaključan;
  - prijavljeni radnik (privremeni mu-plugin za prijavu, odmah obrisan): opseg 5.000–7.000 radi;
  - podaci, test-korisnik i keš su obrisani.
- **WhatsApp** (Meta API presretnut preko `pre_http_request`, ništa nije stvarno poslato; izolovani profili „TWa Zzz“):
  - normalizacija brojeva (064…, +381…, 00381…, 64…, fiksni, neispravan);
  - polje se pojavljuje posle telefona;
  - bez uključenog polja nema slanja, a sa uključenim ide 1 zahtev (ispravan URL, Bearer token, telo šablona sa 2 parametra);
  - greška API-ja se upisuje u dnevnik;
  - admin stranica se prikazuje bez grešaka;
  - podaci i dnevnik vraćeni, opcija `smena_whatsapp` nije upisana u bazu.

### Otvoreno
- WhatsApp zahteva podešavanje kod Meta-e (potvrda firme, broj, token, odobren šablon). Meta naplaćuje poslovne poruke po poruci.

---

## Unos 24 – Nova brend paleta (teget, žuta, plava) i baza znanja sa uputstvima „Kako?“ (2026-12-22)

### Zahtev
1. Brend boje: `#000B50`, `#FFC729`, `#1D6AE5`.
2. Baza znanja kao poseban modul, a pored akcija dugme koje otvara uputstvo u iskačućem prozoru (npr. otkazivanje smene).

### Urađeno
- **Paleta** (`src/tokeni.css`, `theme.json`, imejl šablon, SVG ikone u CSS-u, boje avatara):
  - brend i tekst `#000b50`;
  - primarna `#1d6ae5`, hover `#1756bf`;
  - isticanje žuta `#ffc729`, hover `#f5b400`; **tekst na žutoj je teget**, kontrast 11,6:1 (beli tekst ne bi bio čitljiv);
  - sekundarna `#e8f0fd` / `#0f4aa8`, siva `#f2f4f9`, prigušen tekst `#5a6280`;
  - akcenat svetlo žuta `#fff3cc` / `#5c4300`;
  - ivice `#e3e6f0` / `#d3d8e6`, senke na tegetu;
  - uspeh, upozorenje i greška nepromenjeni;
  - beli tekst na plavoj ima kontrast 4,95:1;
  - dugme u imejlu je žuto sa tegetnim tekstom.
- **Baza znanja – novi modul `pomoc/`** (README):
  - tip sadržaja `uputstvo` (Gutenberg, `/uputstvo/{adresa}/`) i teme `uputstvo_tema`; meni „Baza znanja“ u administraciji, sa kolonom „Ključ“ i stranicom „Kako se povezuje“ (stanje povezanih uputstava, vraćanje početnih);
  - **16 početnih uputstava** u 6 tema upisuje se jednom (`smena_pomoc_v1`): registracija, pretraga i filteri, profil radnika i lokala, raspored, prijava na oglas, CV, obaveštenja i praćenje, objava oglasa, prijave, dogovor u četu, **otkazivanje smene**, ocenjivanje, penali, pretplata, obaveštenja (imejl/WhatsApp); sadržaj je usklađen sa pravilima aplikacije;
  - stranica **/pomoc/** (pravi se sama): pretraga i teme sa uputstvima; stranica jednog uputstva sa ostalim iz iste teme;
  - **`smena_pomoc_link( 'kljuc' )`** prikazuje dugme „Kako?“; jedan zajednički `<dialog>` u podnožju puni se preko REST-a `smena/v1/pomoc/{ključ}`, sa kešom; bez JS-a ili ako učitavanje ne uspe, link vodi na stranicu uputstva; ako uputstvo ne postoji, dugme se ne prikazuje;
  - **17 dugmadi „Kako?“ na 14 ekrana**: otkazivanje i odustajanje (kartica smene), prijava na oglas, objava oglasa, traka dogovora u četu, raspored, pretplata, CV, ocene i penali, profil (radnik i lokal), obaveštenja, prijave i moji oglasi, filteri, registracija, podešavanja naloga;
  - link „Pomoć i uputstva“ u podnožju (novi filter `smena_futer_kolone`) i u meniju kontrolne table (nova akcija `smena_dash_meni_kraj`);
  - nova ikonica `pomoc` (krug sa upitnikom).

### Provereno
- PHP sintaksa svih izmenjenih i novih fajlova, `node --check` za JS, Tailwind build i ispravan JSON u `theme.json` – sve prolazi.
- **Uživo NIJE provereno:** Apache i MySQL u Laragonu su zaustavljeni (nema konekcije na bazu, sajt ne odgovara). Nisam ih pokretao.
  - Početna uputstva, teme i stranica /pomoc/ upisaće se pri prvom učitavanju sajta posle pokretanja.
  - Posle pokretanja treba proveriti: /pomoc/, jedno uputstvo, dugme „Kako?“ (iskačući prozor) i nove boje na glavnim stranama.

### Otvoreno
- Testiranje uživo i snimci ekrana kad Laragon bude pokrenut.
- Prezentacija (Unos 19) je još u staroj paleti.

---

## Unos 25 – Server blokira imejlove: izbor načina slanja (SMTP / API), Stanje sistema i obaveštenje (2026-12-22)

### Zahtev
Server blokira izlazne imejlove, iako dnevnik aplikacije kaže da su poslati. Treba obaveštenje u administraciji da nešto nije uključeno na serveru. Što može u kodu – rešiti odmah. Gde postoji izbor – opcija u administraciji sa kratkim objašnjenjem, po najnovijim standardima.

### Uzrok
`wp_mail()` preko PHP `mail()` vraća „uspeh“ čim server PRIMI poruku. Ako je server posle blokira, aplikacija to ne može da zna, pa je u dnevniku pisalo „poslat“.

### Urađeno
- **Način slanja** (`mejlovi/inc/prenos.php`, `prenos-admin.php`; tab **Tezgarenje → Imejlovi → Slanje**), važi za SVE imejlove sajta (aplikacija, WooCommerce, WordPress):
  - **Server (PHP mail)** – podrazumevano, uz objašnjenje zašto se ne preporučuje;
  - **SMTP sa prijavom** – TLS/STARTTLS 587, SSL 465, korisnik i lozinka (uputstvo za App Password kod Google-a i Microsoft-a); preko `phpmailer_init`;
  - **API preko HTTPS-a (preporučeno)** – Brevo, Postmark, SendGrid, Mailgun (EU/US); radi i kad hosting blokira SMTP portove; preko `pre_wp_mail`; podržava HTML, Reply-To, Cc, Bcc i priloge (Mailgun bez priloga);
  - tajni podaci se ne prikazuju ponovo i mogu u wp-config.php (`SMENA_SMTP_LOZINKA`, `SMENA_MAIL_API_KLJUC`);
  - ako je instaliran SMTP dodatak (WP Mail SMTP, FluentSMTP, Post SMTP, Easy WP SMTP), on ima prednost;
  - **provera da li je SMTP port otvoren** sa servera;
  - **probni imejl** pokazuje stvarnu grešku servisa ili servera;
  - napomena o SPF, DKIM i DMARC i adresi na domenu sajta;
  - podrazumevani pošiljalac „WordPress <wordpress@…>“ zamenjuje se imenom i adresom iz podešavanja.
- **Dnevnik:**
  - kod PHP mail() status je „**predat serveru**“ (narandžasto), a ne „poslat“;
  - kod SMTP/API status je „poslat“ ili „**greška: poruka servisa**“;
  - poslednja greška se pamti (`wp_mail_failed`) i briše posle uspešnog slanja.
- **Stanje sistema – novi modul `sistem/`:**
  - stranica **Tezgarenje → Stanje sistema** (broj grešaka u meniju);
  - provere: slanje imejlova (način, isključen mail(), poslednja greška), adresa pošiljaoca na domenu, zakazani poslovi (kašnjenje, WP-Cron ili pravi cron), PHP verzija, mbstring, spoljne veze (WP_HTTP_BLOCK_EXTERNAL), HTTPS, „Obeshrabri pretraživače“, WooCommerce;
  - svaka provera ima stanje, objašnjenje, rešenje i oznaku **„rešava se na serveru“ ili „rešava se u podešavanjima sajta“**, sa linkom „Reši →“;
  - **obaveštenje** na Kontrolnoj tabli WordPress-a i na stranicama Tezgarenja; preporuke mogu da se sakriju na 7 dana (vraćaju se kad se pojavi novi problem), a greške ne mogu da se sakriju;
  - staro mbstring obaveštenje iz `inc/kompatibilnost.php` prebačeno je ovde, da se ne duplira.
- **Tailwind:** u izvore su dodati moduli `pomoc/`, `mejlovi/`, `whatsapp/` i `sistem/`. Klase iz baze znanja nisu bile u CSS-u, pa je /pomoc/ imala 2 kolone umesto 3 i kartice bez razmaka.

### Provereno
- **API** (zahtevi presretnuti preko `pre_http_request`): Brevo, Postmark, SendGrid i Mailgun dobijaju ispravan URL, autorizaciju, pošiljaoca, primaoca, HTML, Cc, Reply-To i prilog (base64).
- HTTP 401 → `wp_mail` vraća false; dnevnik i Stanje sistema prikazuju „Servis je odbio imejl (HTTP 401): Key not found“; posle uspešnog slanja greška se briše.
- **SMTP** na zatvoren lokalni port: greška „SMTP Error: Could not connect to SMTP host“ upisana je za 2,3 s; provera porta daje „zatvoren“.
- **Server:** status u dnevniku je „predat serveru“.
- Stanje sistema (5 provera lokalno), tab „Slanje“ i obaveštenje na kontrolnoj tabli (3 stavke) prikazuju se bez grešaka.
- Dnevnik i poslednja greška vraćeni su na prethodno stanje; opcija načina slanja nije upisana u bazu.
- **Baza znanja (Unos 24) sada je proverena uživo:** 16 uputstava, 6 tema, /pomoc/, stranica uputstva i REST (200); iskačuće uputstvo „Kako?“ se otvara i učitava sadržaj; /pomoc/ ima 3 kolone posle ispravke izvora.

### Otvoreno (na serveru / kod tebe)
- Izabrati način slanja. Preporuka: **API preko HTTPS-a** (npr. Brevo, besplatno do 300 dnevno). Uneti adresu pošiljaoca na domenu, dodati SPF, DKIM i DMARC u DNS i poslati probni imejl.
- Pravi cron na serveru (uputstvo je u Stanju sistema).

---

## Unos 26 – Dnevnica po zanimanju (raspon), bedž „+N“, dužnosti i šabloni lokala, „Učitaj još“ (2026-12-23)

### Zahtev
1. Predlog cene kroz čet ostaje; proveriti interfejs na mobilnom.
2. Radnik koji je barmen (5.000) i konobar na proslavama (10.000+) treba da upiše obe cene; na kartici prikazati raspon bez opterećivanja interfejsa; „smena-cip is-vise“ prikazati na kraju kao bedž.
3. Dužnosti zaposlenog: šta da ponese (sanitarna, bela košulja…) i dužnosti u smeni (toalet papir, pribor, rezervacije…). Lokal ih pravi kao grupe (šablone) na svom profilu i koristi ih pri objavi oglasa i kao gotov odgovor u četu.
4. Umesto paginacije – dugme „Učitaj još“.

### Urađeno
- **Dnevnica po zanimanju:**
  - novo polje `dnevnice` (tip `cene`, `inc/fields.php`): za svako izabrano zanimanje jedan iznos; JS (odeljak 11) prikazuje samo redove izabranih zanimanja;
  - pri čuvanju se računa raspon: `dnevnica` = najmanja, `dnevnica_do` = najveća (oba su sada automatska polja);
  - stari profili sa jednom dnevnicom rade i dalje (ista dnevnica za sva zanimanja); `dnevnica_do` je jednokratno popunjen (`smena_dnevnica_do_v1`);
  - funkcije `smena_radnik_dnevnice()`, `smena_radnik_raspon()`, `smena_radnik_raspon_tekst()` → „5.000–10.000 RSD“.
- **Gde se raspon koristi:**
  - kartica radnika (mreža i lista) i sačuvani radnici;
  - istaknuta dnevnica na profilu, sa raspodelom po zanimanjima;
  - klizač na berzi radnika traži **preklapanje** raspona (dnevnica ≤ do i dnevnica_do ≥ od), a opseg ide od najmanje do najveće;
  - sortiranje „najveća“ ide po gornjoj granici, „najmanja“ po donjoj;
  - brisanje naloga briše i nova polja.
- **Bedž „+N“:** na kartici su najviše 2 specijalnosti u jednom redu (skraćene ako su duge), a ostale su u tegetnom kružnom bedžu „+N“ na kraju reda, sa nazivima u oblačiću (title).
- **Dužnosti i šabloni lokala:**
  - nova polja oglasa `duznosti` i `poneti` (tip `lista`, jedna stavka po redu, najviše 30, bez duplikata); uvoz prima `stavka|stavka`;
  - na oglasu se prikazuju kao liste sa kvačicama („Dužnosti u smeni“, „Šta da poneseš“);
  - **Kontrolna tabla → Šabloni** (novi tab za lokale, `dashboard/inc/sabloni.php`, `views/sabloni.php`; stranica se pravi sama): pravljenje, izmena i brisanje šablona (naziv, vrsta, stavke); „Dodaj predložene šablone“ (sala i kuhinja – šta poneti; sala i šank – dužnosti);
  - u formi oglasa, ispod svake liste stoje dugmad „+ naziv šablona“ koja dodaju stavke bez duplikata (JS odeljak 12), i link „Uredi šablone“;
  - **čet:** lokal vidi svoje šablone pored brzih pitanja; klik ubacuje „Ponesi: / Dužnosti u smeni:“ sa stavkama u novim redovima. Čet čuva prelome redova (`whitespace-pre-line`).
- **„Učitaj još“** (`views/partials/pagination.php`, JS odeljak 10):
  - dugme „Učitaj još 20“, traka napretka i „Prikazano X od N“;
  - sledeća strana se učitava u pozadini, a kartice se dodaju u `[data-lista]` (poslovi, radnici, lokali); fokus ide na prvu novu karticu (pristupačnost);
  - bez JS-a ili ako učitavanje ne uspe, dugme vodi na sledeću stranu; na strani >1 stoji „← Prikaži od početka“.

### Provereno
- PHP sintaksa svih 18 izmenjenih i novih fajlova, `node --check` (smena.js, chat.js) i Tailwind build – sve prolazi.
- **Uživo NIJE provereno:** Apache i MySQL u Laragonu su ponovo zaustavljeni (nema procesa). Nisam ih pokretao. Ostaje:
  - profil radnika (dnevnica po zanimanju, prikaz samo izabranih);
  - kartica i bedž;
  - „Učitaj još“ na sve tri liste;
  - šabloni (stranica, forma oglasa, prikaz na oglasu);
  - **čet na mobilnom** (traka pregovora „Predloži cenu“, šabloni, prelomi redova).

### Otvoreno
- Testiranje uživo i snimci ekrana (posebno čet na mobilnom) kad Laragon bude pokrenut.

---

## Unos 27 – Test podaci za novu strukturu + Pomoćni konobar i Pomoćni radnik na šanku (2026-12-23)

### Zahtev
Dopuniti `docs/primeri-uvoza/test-podaci.json` da se vide najnovije izmene. Dodati dva tipa radnika: pomoćni konobar i pomoćni radnik na šanku (popularno „raner“ i „perač“, ali na aplikaciji pristojni nazivi).

### Urađeno
- **Zanimanja:** `pomocni-konobar` = „Pomoćni konobar“ (grupa specijalnosti Sala) i `pomocni-sanker` = „Pomoćni radnik na šanku“ (Šank i bar), u `smena_zanimanja()` i `smena_zanimanje_grupe()`.
- **Uvoz – nove mogućnosti:**
  - tip `cene` („Barmen:5000|Konobar:10000“ ili objekat) i tip `lista` („a|b“ ili niz);
  - posle uvoza radnika računa se raspon `dnevnica`/`dnevnica_do` (`inc/filteri.php`);
  - posebne kolone preko novog filtera `smena_uvoz_posebne_kolone` (meta petlja ih preskače, a obrađuju ih moduli na `smena_uvezen_red`):
    - `sabloni` kod lokala (`dashboard/inc/sabloni.php`);
    - `prati` kod radnika (`dashboard/inc/pracenje.php`, upozorenje za nepostojeći lokal ili radnika bez naloga).
- **Ispravka:** `smena_lista_iz_teksta()` kod duplikata sa različitim velikim slovima sada zadržava prvi oblik.
- **`test-podaci.json`** (skripta `dopuni-test-podatke.py`, polazi od rezervne kopije):
  - svih 66 radnika ima `dnevnice` po zanimanju; 56 ima raspon; Marko Jovanović 2: barmen 5.000, konobar 10.000; 18 ima `stalno`; 18 ima `prati`;
  - 6 novih radnika i 6 novih oglasa za pomoćnog konobara i pomoćnog radnika na šanku, uključujući naknadu po satu i mesečnu;
  - 16 lokala ima šablone (sala, šank, kuhinja, proslave), a 7 namerno nema;
  - 80 oglasa ima dužnosti i „šta poneti“; 6 oglasa ima više zanimanja (jedna osoba);
  - 4 prijave i 6 poruka za nove radnike, sa šablonima u više redova i dogovorom o ceni.
- `docs/primeri-uvoza/README.md` (nova sekcija sa kolonama, šta probati i nalozima) i `docs/UVOZ-PODATAKA.md` (novi tipovi i posebne kolone).

### Provereno
- **Fajl** je proveren pravilima uvoza, sa listama opcija pročitanim iz same teme (PHP): zanimanja, specijalnosti po grupama zanimanja, tip lokala, doba, angažovanja, naknada, sve veze po nazivu, jedinstveni naslovi i imejlovi, struktura šablona → **0 nalaza**.
- **PHP parseri uvoza** (sa zamenama za WP funkcije): `Barmen:5000|Konobar:10000` → `{barmen:5000, konobar:10000}`; `Pomoćni radnik na šanku:3500|Šanker:5.000` → `{pomocni-sanker:3500, sanker:5000}`; lista sa duplikatom → 2 stavke; nazivi novih zanimanja → ključevi.
- PHP sintaksa svih izmenjenih fajlova je ispravna.
- **Pravi uvoz u bazu NIJE rađen.** Laragon (Apache i MySQL) je zaustavljen, a podaci se ne uvoze u lokalnu bazu bez dogovora.
- Rezervna kopija prethodnog fajla je u scratchpad-u (`test-podaci.backup-2026-12-23.json`).

---

## Unos 28 – Refaktor prema WordPress standardima + mesečna pretplata sa automatskom obnovom (2026-12-24)

### Zahtev
Sve kroz standardnu WordPress funkcionalnost: liste poslova, radnika i lokala kao arhive CPT-a (ne blok-šablon stranice), baza znanja kao poseban CPT, meta polja registrovana standardnim funkcijama sa jasnim spiskom, stil meta polja u jednom CSS fajlu za administraciju i sajt, zadržati dodatne meta tabele. Mesečna pretplata: 30 dana + 2 dana gratis, redovni imejlovi, lokal sam bira automatsku obnovu – kao deo teme u jednom fajlu, bez dodatka. Stare adrese ostaju.

### Urađeno
- **Arhive CPT-a** (`inc/arhive.php`, novo):
  - `has_archive` = `berza-poslova` / `berza-radnika` / `lokali`;
  - šabloni `templates/archive-oglas.html`, `archive-radnik.html`, `archive-poslodavac.html`;
  - glavni upit preko `pre_get_posts` koristi postojeće graditelje upita (`smena_berza_poslova_args`, `smena_berza_radnika_args`, `smena_berza_lokala_args`);
  - stari parametar `?str=` radi i dalje, a naslovna i dalje ugrađuje liste;
  - sortiranje lokala je prebačeno u SQL, da standardno straničenje radi;
  - stare stranice sa istim adresama su jednokratno u nacrtu (opcija `smena_arhive_v1`).
- **Prilagođeno arhivama:** straničenje, forme filtera i sortiranja, aktivna stavka menija, SEO (noindex za filtrirane i strane 2+, opisi).
- **Meta polja** (`inc/meta-polja.php`, novo):
  - `register_meta()` za sva polja sa formi (iz `smena_fields`) i interna polja;
  - nova admin stranica **Tezgarenje → Meta polja** sa ključem, opisom, tipom i mestom unosa;
  - podaci ostaju u `wp_smena_{tip}_meta`.
- **`assets/css/backend-meta.css`** (novo): jedan stil polja (oznaka, unos, pomoć, čekboks, čipovi, dnevnice, kalendar, filteri). Učitava se na sajtu i na ekranima izmene radnika, lokala, oglasa i prijava. Ista pravila su uklonjena iz `src/tailwind.css` i `src/izgled.css`, a inline `<style>` iz meta-kutije.
- **Mesečna pretplata** (`inc/pretplata-mesecna.php`, novo – ceo životni ciklus):
  - jedna uplata = 30 + 2 dana (`smena_pretplata_sa_gratisom`); poništena uplata oduzima istih 32 dana;
  - prekidač **„Automatska obnova“** na `/pretplata/` (meta `auto_obnova`, podrazumevano isključeno, vidi se i pre prve uplate);
  - uključeno → 3 dana pre isteka porudžbina „Čeka plaćanje“ za sledeći mesec (način plaćanja kao poslednji put) i imejl sa linkom; ne pravi se dupla ako lokal već ima neplaćenu porudžbinu pretplate;
  - isključeno → podsetnik 5 dana pre isteka; bez WooCommerce-a i uključena obnova dobija podsetnik;
  - novi imejlovi `pretplata_aktivirana` i `pretplata_obnova` (Tezgarenje → Imejlovi), uz postojeće `pretplata_istice` i `pretplata_istekla`;
  - iz `inc/pretplata.php` premeštene su aktivacija, status i podsetnici; uklonjeni su stari handler „Otkaži obnovu“ (`smena_handle_obnova`), poruke i polje `obnova_otkazana` (u meta-kutiji je sada `auto_obnova`).
- **Dokumentacija:** `docs/NAPLATA.md` (model pretplate, kod, meta polja), `docs/PREGLED-APLIKACIJE.md` (adrese i nova sekcija „WordPress standardi“), uputstvo `pretplata-i-placanje` u `pomoc/inc/sadrzaj.php`.

### Provereno
- `php -l` za sve izmenjene i nove fajlove – bez grešaka.
- `npm run build` – uspešan.
- **Uživo NIJE testirano:** Laragon (Apache i MySQL) je zaustavljen.

### Otvoreno
- **Test uživo kad Laragon radi:**
  - arhive na starim adresama, filteri i sortiranje, `/page/2/` i „Učitaj još“, sortiranje lokala;
  - stranica Meta polja i izgled meta-kutija;
  - prekidač automatske obnove i porudžbina obnove (na izolovanom test lokalu);
  - posle prvog učitavanja proveriti Podešavanja → Stalne veze (rewrite pravila se osvežavaju jednom sama).
- **Uputstvo „Pretplata, paketi i plaćanje“** je već upisano u bazu, pa novi tekst iz izvora važi samo za nove instalacije. Postojeće uputstvo treba izmeniti u Bazi znanja.
- Stara vrednost `obnova_otkazana` ostaje u bazi neiskorišćena. Automatsku obnovu svaki lokal uključuje sam.

---

## Unos 29 – Liste izbora kao WordPress taksonomije + novi podaci za uvoz (2026-12-25)

### Zahtev
Sve kroz nezavisne WordPress tipove: radnici kao CPT, a njihove veštine i ostale liste izbora kao taksonomije, da se uređuju u administraciji. Svaki tip sadržaja treba da ima svoj šablon po WordPress standardu. Izgled i funkcionalnost se ne menjaju, struktura baze ostaje (podnosi mnogo podataka). Potrebni su novi podaci za uvoz po novoj strukturi.

### Urađeno
- **`inc/taksonomije.php` (novo):**
  - taksonomije `zanimanje` (radnik, oglas), `specijalnost` (radnik; hijerarhijska grupa → specijalnost), `tip_lokala` (lokal, oglas, radnik), `angazovanje` (oglas `vrsta`, radnik `angazovanja`) i `doba_dana` (radnik);
  - meni u administraciji ispod svakog tipa sadržaja (Radnici → Zanimanja…); prava na uređivanje pojmova ima administrator;
  - zanimanje ima polje „Grupe specijalnosti“ (term meta `grupe`);
  - javne stranice pojmova: `/zanimanje/{slug}/` i `/tip-lokala/{slug}/`.
- **Bez menjanja ostatka teme:** `smena_meta()`, `smena_update_meta()`, `smena_delete_meta()` i `smena_meta_sve()` (`inc/meta-tabele.php`) za ova polja čitaju i upisuju pojmove.
  - Upisuju se samo postojeći pojmovi, pa korisnik iz forme ne može da napravi nov pojam.
  - Okida se ista akcija `updated_{tip}_meta`, pa prenos tipa lokala na oglase radi kao ranije.
- **Opcije iz pojmova:** `smena_zanimanja()`, `smena_specijalizacije()`, `smena_zanimanje_grupe()`, `smena_tipovi_lokala()`, `smena_vrste_angazovanja()` i `smena_doba_dana()` (`inc/helpers.php`) čitaju se iz taksonomija. Keš u toku zahteva se osvežava kad se doda pojam (važno za uvoz).
- **Filteri lista** (berza poslova, radnika, lokali, „za mene“, obaveštenja) koriste `tax_query` (`smena_tax_uslov`). Zanimanje radnika se i dalje traži i među specijalnostima.
- **Jednokratni prenos** (opcija `smena_taksonomije_v1`): upis podrazumevanih pojmova, pa prenos postojećih vrednosti iz `wp_smena_*_meta` u pojmove.
  - Vrednost kojoj nije pronađen pojam postaje nov pojam, da se ništa ne izgubi.
  - Preneti meta redovi se brišu.
  - Osvežavaju se adrese (rewrite).
- **Šabloni:**
  - `templates/taxonomy-zanimanje.html` (berza poslova za zanimanje);
  - `templates/taxonomy-tip_lokala.html` (lokali tog tipa);
  - `templates/taxonomy-uputstvo_tema.html` (baza znanja).
  - CPT šabloni `single-*` i `archive-*` već postoje.
- **Meta polja:** ključevi taksonomija se više ne registruju kao meta. Stranica Tezgarenje → Meta polja ima nov odeljak „Taksonomije“, sa poljem u formi, brojem pojmova i linkom za uređivanje.
- **Uvoz (`inc/uvoz.php`):**
  - nov tip `pojam` (CSV kolone `taksonomija;naziv;slug;roditelj;grupe;opis`) i JSON ključ `taksonomije`, koji se uvozi pre svega ostalog;
  - postojeći pojmovi se preskaču;
  - novi pojmovi dobijaju oznaku uvoza i brišu se sa uvozom;
  - CSV šablon za pojmove.
- **Novi podaci za uvoz:**
  - `0-taksonomije.csv` sa 47 pojmova;
  - `test-podaci.json` i `sve-zajedno.json` počinju odeljkom `taksonomije`;
  - novi pojmovi Somelijer, Sparivanje vina i hrane i Vinoteka;
  - novi zapisi: Vinoteka Podrum, Vuk Radović, Teodora Ilić – somelijer, 2 oglasa, 2 prijave i 2 poruke.
  - Rezervne kopije starih fajlova su u scratchpad-u (`*.pre-taksonomija.json`).
- **Dokumentacija:** `docs/BAZA-PODATAKA.md` (nov odeljak 1a, primeri upita i SQL), `docs/UVOZ-PODATAKA.md`, `docs/primeri-uvoza/README.md`, `docs/PREGLED-APLIKACIJE.md`.

### Provereno
- `php -l` za sve fajlove u `inc/` i `functions.php` – bez grešaka.
- `npm run build` – uspešan.
- **Podaci za uvoz** su provereni skriptom: svaka vrednost postoji kao pojam (po slugu ili nazivu) i dnevnice su vezane za postojeća zanimanja → **0 nalaza** u oba fajla.
- **Uživo NIJE testirano:** Laragon je zaustavljen, a prenos postojećih vrednosti u pojmove se pokreće pri prvom učitavanju sajta.

### Otvoreno
- **Posle prvog učitavanja proveriti:**
  - Tezgarenje → Meta polja → Taksonomije: broj pojmova;
  - da radnici, oglasi i lokali imaju ista zanimanja, specijalnosti i tipove kao pre prenosa;
  - filtere na sve tri liste;
  - `/zanimanje/konobar/` i `/tip-lokala/restoran/`;
  - izmenu naziva pojma u administraciji.
- Redosled više zanimanja na kartici sada prati redosled pojmova (redom kako su dodati), a ne redosled kojim ih je korisnik štiklirao.
- Prenos briše stare meta redove ovih polja. Ako treba vraćanje, potrebna je rezervna kopija baze pre prvog učitavanja.

## Unos 30 – 2026-12-25 – Uputstvo za nove projekte

### Zahtev
Izdvojiti način realizacije (CPT, taksonomije, meta tabele, šabloni, uvoz) u poseban README, sa jasnim uputstvima za sledeće projekte, da se ne ponove greške sa početka ovog projekta.

### Urađeno
- Nov fajl `docs/za-nove-projekte/README.md`:
  - pravilo odluke: CPT / taksonomija / meta / posebna tabela / opcija;
  - struktura teme;
  - CPT sa arhivama na lepim adresama i glavni upit u `pre_get_posts`;
  - meta tabele po tipu i jedan API za podatke;
  - taksonomije: proverena podešavanja, mapa polje → taksonomija, liste izbora, filteri, term meta;
  - šabloni po hijerarhiji;
  - uvoz, administracija, bezbednost, jednokratne migracije;
  - kontrolna lista za nov projekt i tabela zamki na koje smo naleteli;
  - gde je sve to u kodu Tezgarenja.

### Provereno
- Primeri u uputstvu su upoređeni sa stvarnim kodom (`inc/meta-tabele.php`, `inc/taksonomije.php`, `inc/arhive.php`). Kod teme nije menjan.

### Otvoreno
- Ništa novo.

## Unos 31 – 2026-12-25 – Naslovna kao stranica, meni iz Izgled → Meniji, slike i ikonice

### Zahtev
- Naslovna treba da ostane prodajna (SEO), ali kao stranica koja se uređuje blokovima, a ne da otvara oglase.
- U navigaciji odmah Radnici, Oglasi, Poslodavci, O nama i Kontakt; ostalo u podmenije. Sve se kontroliše iz Izgled → Meniji.
- Dodati slike i ikonice.

### Urađeno
- **Naslovna:**
  - `templates/front-page.html` prikazuje sadržaj stranice (blok „Sadržaj stranice"), kao `page-info.html`;
  - stranica „Početna" se postavlja za naslovnu u Podešavanja → Čitanje (pri aktivaciji i jednokratno, opcija `smena_pocetna_v2`), samo ako naslovna nije već izabrana;
  - prijavljeni više ne dobijaju berzu na naslovnoj; `views/pocetna.php` (stari ekran) prikazuje isti sadržaj;
  - `inc/seo.php`: „pocetna" izbačena sa liste za noindex (inače bi naslovna dobila noindex); opis i FAQ naslovne čitaju se iz stranice izabrane za naslovnu (`smena_pocetna_id()`);
  - donji meni na telefonu ne označava „Poslovi" na naslovnoj.
- **Meni** (`inc/info-stranice.php`, `views/partials/header.php`):
  - `smena_meni_stablo()` – meni sa dva nivoa; prvi nivo u traci, podstavke u padajućem meniju; u fioci na telefonu podstavke uvučene;
  - stavka „arhiva tipa" je aktivna i na jednom zapisu i na stranicama pojmova;
  - ikonica stavke iz CSS klase `ikona-{ime}`;
  - nov podrazumevani meni: Radnici · Oglasi · Poslodavci · O nama · Kontakt · Više ▾ (Kako funkcioniše, Za radnike, Za poslodavce, Česta pitanja, Pomoć);
  - postojeći sajt jednokratno dobija nov meni „Glavni meni (navigacija 2026)" (opcija `smena_meni_v2`); stari meni ostaje;
  - bez dodeljenog menija: samo Radnici · Oglasi · Poslodavci;
  - deo dugmadi desno u zaglavlju prikazuje se od `xl`, da traka ne bude pretrpana.
- **Slike i ikonice:**
  - 7 originalnih SVG ilustracija u bojama teme (`assets/images/smena/`), 19 ikonica (`assets/images/smena/ikone/`, iz `smena_icon()`), nove ikonice `novac, telefon, stit, info, koverta`;
  - pomoćnici `smena_b_hero()`, `smena_b_slika()`, `smena_b_ikona()`, `smena_slika_url()` (relativne adrese);
  - svih 7 šablona (`patterns/smena-*.php`) ima hero sa ilustracijom, kartice imaju ikonice;
  - stranice koje nikad nisu menjane dobijaju nov sadržaj sa slikama (jednokratno; stari sadržaj ostaje u Revizijama); izmenjene se ne diraju;
  - stilovi u `src/info.css` i `src/izgled.css`.
- **Dokumentacija:** `docs/STRANICE-I-SEO.md` (meniji, naslovna, slike), `docs/PREGLED-APLIKACIJE.md`.

### Provereno
- `php -l` za izmenjene PHP fajlove – bez grešaka; `npm run build` – uspešan.
- Ilustracije i šablon naslovne renderovani van WordPress-a (pravi CSS teme + CSS blokova) i pregledani na snimku: hero u dve kolone, kartice sa ikonicama.
- **Uživo NIJE testirano** (Laragon zaustavljen).

### Otvoreno
- Posle pokretanja proveriti: Podešavanja → Čitanje (Početna je naslovna), naslovnu kao gost i prijavljen, Izgled → Meniji (nov meni dodeljen), padajući meni i fioku na telefonu, `smena_pocetna_v2` (koje stranice su osvežene).
- Ako su stranice ranije menjane, slike se dodaju ručno (šablon ili blok „Slika").

## Unos 32 – 2026-12-25 – Slike iz Medijateke na svim informativnim stranicama

### Zahtev
Ilustracije i ikonice su dodate u Medijateku. Proći kroz sve stranice i urediti ih tako da svaka ima svoju sliku, kako je planirano.

### Urađeno
- **Stanje pre izmene:** svih 26 SVG-ova u Medijateci (#2503–#2528); jednokratni prelazi `smena_pocetna_v2` i `smena_meni_v2` već su prošli (Početna je naslovna, nov meni je dodeljen); nijedna stranica nije bila osvežena (sve su menjane 11.12, pa ih automatski prelaz nije dirao).
- **Stranice** (skripta preko WP-a, ne kroz temu): u postojeći sadržaj je ubačeno, bez prepisivanja teksta:
  - hero u dve kolone sa ilustracijom iz Medijateke: Početna #2507, Za radnike #2508, Za poslodavce #2505, Kako funkcioniše #2503, O nama #2509, Česta pitanja #2506, Kontakt #2504;
  - 19 ikonica na karticama (blokovi „Slika" sa ID-jem priloga);
  - provera: svi blokovi se parsiraju, nema HTML-a van blokova; drugo pokretanje ne menja ništa.
  - Stari sadržaj: Revizije stranica + rezervna kopija `stranice-pre-slika.json` u scratchpad-u.
- **Alt tekst** upisan za 7 ilustracija u Medijateci.
- **`smena_b_slika()`** prvo koristi prilog iz Medijateke istog imena (`smena_slika_prilog()`), pa šabloni ubačeni kasnije takođe koriste Medijateku.
- **Safe SVG** je pri otpremanju izbacio `feDropShadow`, pa su bele kartice u ilustracijama bile nevidljive. Senke su prepravljene u providne oblike (bez filtera), fajlovi ažurirani u temi i preko istih fajlova u `uploads/2026/12/` (isti prilozi i ID-jevi). Kartica „Smena večeras" proširena.
- **Dokumentacija:** `docs/STRANICE-I-SEO.md` (Medijateka, Safe SVG), `docs/za-nove-projekte/README.md` (nove zamke).

### Provereno
- Uživo (Laragon radi): snimci naslovne na računaru, svih 6 ostalih stranica i naslovne i kontakta na telefonu (390 px) – ilustracije, kartice sa senkama, ikonice i meni Radnici · Oglasi · Poslodavci · O nama · Kontakt · Više su ispravni.
- `php -l inc/info-stranice.php` – bez grešaka.

### Otvoreno
- Na telefonu plavo dugme četa pokriva poslednju stavku donjeg menija – postojalo i ranije, nije deo ovog zadatka.

## Unos 33 – 2026-12-27 – Uklonjen sistem podešavanja imejlova (slanje preko SMTP dodatka)

### Zahtev
Kompletan sistem podešavanja imejlova je nepotreban i treba ga ukloniti; SMTP i alat za slanje (npr. Brevo) biće podešeni dodatkom. Imejlovi moraju i dalje da rade, ali bez podešavanja kroz naš interfejs.

### Urađeno
- **Obrisano:** `mejlovi/inc/admin.php` (Tezgarenje → Imejlovi: lista, izmena tekstova, pregled, probni, dnevnik, pošiljalac), `prenos.php` i `prenos-admin.php` (SMTP/API slanje, `phpmailer_init` i `pre_wp_mail` – sukobili bi se sa SMTP dodatkom), `tipovi.php` (spisak/podešavanja po vrsti).
- **Ostalo:** `mejlovi/inc/slanje.php` – `smena_email()` sa istim potpisom (svih 9 poziva radi bez izmene), HTML brend šablon, slanje preko `wp_mail()`; zaglavlje `X-Tezgarenje-Tip`; filteri `smena_email_salji` i `smena_mejl_podnozje`; ime pošiljaoca „WordPress“ → „Tezgarenje“.
- Stare „zamene“ izbačene iz poziva u četu i praćenju lokala; filter `smena_mejl_tipovi` izbačen iz `inc/pretplata-mesecna.php`.
- **Baza:** jednokratno brisanje opcija `smena_mejlovi`, `smena_mejl_podesavanja`, `smena_mejl_prenos`, `smena_mejl_dnevnik`, `smena_mejl_poslednja_greska` (pri prvom ulasku u administraciju, opcija `smena_mejl_ocisceno_v1`). Pre toga provereno: nije bilo prilagođenih tekstova ni SMTP/API podešavanja, samo 8 redova dnevnika.
- **Stanje sistema:** dve provere (način slanja, pošiljalac) zamenjene jednom – da li je aktivan SMTP dodatak (WP Mail SMTP, FluentSMTP, Post SMTP, Easy WP SMTP, Brevo).
- **Dokumentacija:** `mejlovi/README.md` (tok slanja, uputstvo za Brevo korak po korak, spisak svih 13 imejlova), `docs/PREGLED-APLIKACIJE.md`, `docs/NAPLATA.md`, komentari u kodu.

### Provereno
- `php -l` za sve izmenjene fajlove – bez grešaka.
- Uživo: `smena_email()` sa presretanjem (`pre_wp_mail`, ništa nije poslato) – primalac, naslov, HTML sa dugmetom, zaglavlja ispravni; ime pošiljaoca „Tezgarenje“; stranica Imejlovi više ne postoji.
- Naslovna, kontakt, berza poslova i prijava rade (200, bez grešaka). Ispravljena greška u Stanju sistema (`$domen`) nastala uklanjanjem provere.

### Otvoreno
- Na produkciji: instalirati SMTP dodatak i povezati Brevo (uputstvo u `mejlovi/README.md`), poslati probni imejl.

## Unos 34 – 2026-12-27 – Vraćena stranica Imejlovi, bez tabova „Slanje“ i „Podešavanja“

### Zahtev
Nismo se razumeli u Unosu 33: stranica `page=smena-mejlovi` treba da ostane kakva je bila, samo bez tabova „Slanje (server / SMTP / API)“ i „Podešavanja“.

### Urađeno
- **Vraćeni fajlovi** `mejlovi/inc/tipovi.php`, `admin.php` i `slanje.php` (rekonstruisani iz zapisa sesije: prvo pisanje + sve kasnije izmene po redu; provereno da se broj redova i delovi pročitani pre brisanja tačno poklapaju).
- **Uklonjeno:** tab „Slanje“ (`prenos.php`, `prenos-admin.php` ostaju obrisani) i tab „Podešavanja“ (forma i obrada `admin_post_smena_mejl_podesavanja`). Opšta podešavanja su stalna u `smena_mejl_podesavanja()` (HTML, ime „Tezgarenje“, adresa iz SMTP dodatka, podnožje). Stare adrese tabova otvaraju listu.
- **Ostalo kao ranije:** lista svih 13 imejlova (uključi/isključi, naslov, zaglavlje, tekst, oznake), pregled, probni imejl, tab „Poslato“, spisak WooCommerce imejlova; „zamene“ u četu i praćenju lokala; spisak imejlova pretplate u `inc/pretplata-mesecna.php`.
- Status u dnevniku (`smena_mejl_status()`): „poslat“ kad je aktivan SMTP dodatak, „predat serveru“ bez njega, „greška: …“ (poruka iz `wp_mail_failed`).
- Stanje sistema ostaje sa proverom SMTP dodatka (Unos 33).
- **Dokumentacija:** `mejlovi/README.md` (stranica sa 2 taba + uputstvo za Brevo), `docs/PREGLED-APLIKACIJE.md`, `docs/NAPLATA.md`.

### Provereno
- `php -l` – bez grešaka.
- Uživo kao administrator (CLI): tabovi samo „Imejlovi“ i „Poslato“; `tab=slanje` i `tab=podesavanja` prikazuju listu; izmena imejla (9 polja) radi; 13 imejlova; `smena_email()` sa presretanjem → status „predat serveru“ (probni red uklonjen iz dnevnika).

### Napomena
- Jednokratno čišćenje iz Unosa 33 je već bilo prošlo: obrisan je samo stari dnevnik (8 redova). Prilagođenih tekstova ni podešavanja nije bilo, pa ništa drugo nije izgubljeno. Kod za čišćenje je uklonjen.

## Unos 35 – 2026-12-28 – Zakonske stranice, promotivni imejlovi, „Oglas nije za tebe“, WooCommerce imejlovi na srpskom

### Zahtev
Potrebne su sve zakonske stranice; u nekom trenutku slaće se promotivni imejlovi klijentima. Kuvar koji gleda oglas za šankera treba umesto „Prijavi se“ i ostalog da vidi da oglas nije za njega. Proveriti rad imejlova; imejl posle registracije treba da radi prema WooCommerce registraciji.

### Urađeno
- **Nov modul `pravno/`** (`pravno.php`, `inc/podaci.php`, `inc/stranice.php`, `inc/saglasnost.php`, `README.md`):
  - 5 stranica (blokovi, šablon „page-info“, šabloni `patterns/smena-{slug}.php`): Uslovi korišćenja, Politika privatnosti, Politika kolačića, Uslovi pretplate i plaćanja (odustanak 14 dana + obrazac, reklamacije 8/15 dana, vansudsko rešavanje), Podaci o pružaocu usluge. Napravljene jednom (opcija `smena_pravne_v1`; stranice #2537–#2541).
  - Podešavanja → Privatnost pokazuje na novu Politiku privatnosti (#2538; ranije WordPress-ov nacrt #3), WooCommerce „Uslovi i odredbe“ na Uslove pretplate (#2540) – na plaćanju se prihvataju uslovi.
  - **Tezgarenje → Pravni podaci**: podaci o firmi (naziv, sedište, MB, PIB, registar, imejlovi, PDV, telefon, sud) → kratki kod `[smena_firma polje="…"]` u tekstu stranica; neupisano: administrator vidi „upiši: …“, posetilac crticu; upozorenje u Stanju sistema.
  - Linkovi na zakonske stranice u donjoj traci podnožja; u registraciji linkovi na Uslove i Politiku privatnosti.
  - **Promotivni imejlovi:** neoznačeno polje pri registraciji, prekidač u Podešavanjima naloga, odjava jednim klikom (`?smena_odjava=ID&k=ključ`, GET i POST), evidencija saglasnosti (vreme, izvor), `smena_promo_mejl_posalji()` (samo saglasnima, `List-Unsubscribe` zaglavlja), vrsta imejla `promo_novosti`, CSV za Brevo, kolona u Korisnicima. Pri registraciji se pamte datum i verzija prihvaćenih Uslova.
  - WooCommerce „Order Attribution“ (kolačići `sbjs_*`) isključen → samo neophodni kolačići, baner nije potreban.
- **„Ovaj oglas nije za tebe“:** `smena_oglas_za_radnika()` / `smena_oglas_nije_za_mene()` (`inc/filteri.php`); na oglasu okvir umesto prijave i četa, sa dugmadima „Pogledaj oglase za: …“ i „Dodaj zanimanje u profil“; na karticama (berza, pregled, sačuvano) prigušeno „Nije za tebe“; server odbija prijavu (`nije_za_zanimanje`, i u četu). Poziv lokala nije ograničen.
- **WooCommerce imejlovi kupcu na srpskom** (`mejlovi/inc/woocommerce.php`): nov nalog, promena lozinke, porudžbina na čekanju / u obradi / završena – samo dok se pravi imejl za kupca (WooCommerce podešavanja ostaju netaknuta). Ime pošiljaoca „Tezgarenje“ ako je prazno; valuta „RSD“ umesto „рсд“.
- **Dokumentacija:** `pravno/README.md`, `mejlovi/README.md`, `docs/PREGLED-APLIKACIJE.md`, `docs/STRANICE-I-SEO.md`.

### Provereno
- `php -l` svih izmenjenih fajlova, `npm run build`.
- Uživo: 5 stranica + registracija → 200, bez PHP grešaka, kratki kodovi obrađeni; snimci (Uslovi, registracija, oglas sa okvirom, imejl novog naloga).
- Test na izolovanim podacima (`TEST-PRAVNO`, imejlovi presretnuti – ništa nije poslato): registracija radnika preko `wc_create_new_customer()` → imejl „Tezgarenje: tvoj nalog je napravljen“ na srpskom, uslovi i saglasnost upisani; registracija lokala bez saglasnosti → bez zapisa; lozinka → „Tezgarenje: promena lozinke“; porudžbina (samo u memoriji) → srpski tekst i tabela, „2.990 RSD“; promo samo saglasnom korisniku, sa zaglavljima za odjavu; odjava GET (pogrešan ključ odbijen, ispravan odjavljuje + evidencija) i POST 200; kuvar: oglas za šankera „nije za tebe“, server odbija prijavu, poziv lokala radi, oglas za kuvara normalan.
- Test podaci obrisani (0 objava, 0 korisnika, 0 redova istorije); dnevnik imejlova vraćen na 8 redova.

### Otvoreno
- Upisati podatke firme u Tezgarenje → Pravni podaci (do tada Stanje sistema upozorava).
- Tekstove pre produkcije da pročita pravnik (18+, WhatsApp prenos van Evrope, odustanak).
- Na produkciji: WooCommerce „From address“ na domenu i adresa prodavnice (u dnu WooCommerce imejlova lokalno piše samo „Serbia“).

## Unos 36 – 2026-12-28 – Logo sajta iz WordPress-a (Prilagodi), oštar na retina ekranima

### Zahtev
Logo u `views/partials/header.php` bio je upisan u kod (ikonica + naziv) i nije mogao da se menja kroz WordPress. Treba da se bira u WordPress-u i da može da se otpremi duplo veći logo zbog gustine piksela.

### Urađeno
- **Nov fajl `inc/logo.php`:**
  - `add_theme_support( 'custom-logo' )` sa predlogom 448 × 96 px (2× prikaza) i slobodnom širinom i visinom (premešteno iz `inc/setup.php`).
  - Izgled → Prilagodi → Identitet sajta: „Logo (podnožje i Google)“ (standardni `custom_logo`), novo „Logo za zelenu traku (zaglavlje)“ (`smena_logo_tamna`, svetla verzija za tamnu traku; prazno = standardni logo) i „Prikaži naziv sajta pored logoa“ (`smena_logo_naziv`). Opisi polja kažu koju veličinu otpremiti. Blok tema sada prikazuje stavku „Prilagodi“ u meniju Izgled.
  - `smena_sajt_logo_html( $mesto, $klasa )`: slika u punoj veličini (bez umanjenih kopija), `width`/`height` = pola stvarne veličine; bez logoa – znak (pribor) + naziv kao ranije. Naziv se sada čita iz Podešavanja → Opšte → Naslov sajta, ne iz konstante.
- Zaglavlje, mobilni meni (fioka) i podnožje koriste `smena_sajt_logo_html()`.
- CSS `.smena-sajt-logo` (`src/izgled.css`): visina 40 px / 48 px od 768 px, najviše 176 / 224 px širine, `object-fit: contain`.
- `docs/DIZAJN.md`, opis fajlova u `functions.php`.

### Provereno
- `php -l`, `npm run build`.
- Bez logoa: početna 200, izgled kao ranije.
- Sa privremenim test logoima 448 × 96 (svetli i tamni): u zaglavlju i fioci tamni, u podnožju svetli, `width="224" height="48"`; snimci računar 1280 px i telefon 375 px na 2× gustini – oštro, telefon staje (logo, Prijava, meni).
- Prilagodi: tri polja u odeljku Identitet sajta.
- Test slike obrisane, podešavanja logoa vraćena na prazno.

### Napomena
- Prvo ime funkcije `smena_logo_html` već je postojalo u `inc/ui.php` (logo lokala) → sajt je nekoliko sekundi vraćao grešku 500 dok funkcije nisu preimenovane u `smena_sajt_logo_*`.

### Otvoreno
- Otpremiti pravi logo: Izgled → Prilagodi → Identitet sajta (po potrebi i svetlu verziju za zelenu traku).

## Unos 37 – 2026-12-30 – Klasična PHP tema: header.php / footer.php, šablon po CPT-u, SEO prepušten dodatku

### Zahtev
`inc/seo.php` je upravljao SEO-om cele teme; SEO će raditi dodatak (Yoast / Rank Math). Vratiti klasičnu strukturu: `header.php` i `footer.php` u korenu teme, svaki CPT ima svoj šablon i ceo HTML + PHP ekrana je u njemu (pomoćne funkcije ostaju u `inc/`). Dogovoreno: noindex i JobPosting ostaju u teme; tema postaje klasična (bez `templates/*.html` i `parts/*.html`); deo koji se koristi samo na jednom mestu ide direktno u šablon, deo sa 2+ mesta u `template-parts/`; ekrani aplikacije su `page-{slug}.php`, moduli ostaju u folderima.

### Urađeno
- **Obrisano:** `inc/seo.php`, `templates/`, `parts/`, ceo folder `views/` (uključujući `views/pocetna.php` i `smena_landing_html()`), `pomoc/views/uputstvo.php`; iz `theme.json` izbačeni `templateParts` i `customTemplates`.
- **Koren teme:** `header.php` (head, viewport, link „Preskoči na sadržaj“, meni, logo, fioka), `footer.php` (podnožje, donja navigacija na telefonu, `wp_footer`), `index.php` (blog, arhiva, pretraga – srpska forma), `single.php`, `page.php`, `front-page.php`, `404.php`.
- **Šablon po CPT-u (ceo HTML):** `single-oglas.php` (sa karticom „O lokalu“), `single-radnik.php` (sa trakom dana), `single-poslodavac.php`, `single-uputstvo.php`; `archive-oglas.php`, `archive-radnik.php` (kartica radnika u šablonu), `archive-poslodavac.php` (kartica lokala u šablonu); `taxonomy-zanimanje.php` / `taxonomy-tip_lokala.php` učitavaju odgovarajuću arhivu, `taxonomy-uputstvo_tema.php` bazu znanja.
- **Ekrani aplikacije:** `page-objavi-smenu.php`, `page-moje-smene.php`, `page-istorija.php`, `page-profil.php`, `page-ocene.php`, `page-pretplata.php`, `page-prijava.php`, `page-registracija.php` (WordPress ih bira po slugu stranice).
- **`page-templates/`:** `info.php` („Informativna stranica (SEO)“) i `tekst.php` („Tekstualna stranica (sa naslovom)“).
- **`template-parts/`** (premešteno iz `views/partials/`, čita `$args`): card-oglas, vrsta-oznaka, cena-istaknuta, podeli, profil-hero, ocene-lista, hero, berza-filteri (klizač cene uključen u fajl), rezultati-traka, pagination, datum-izbor, tabs-smene, prijava-card, forma-prijava, kontakt-forma, najnovije-smene. Svi pozivi → `get_template_part()`, i u modulima.
- **`inc/pretrazivaci.php` (novo):** noindex (WordPress, Yoast, Rank Math) za privatne ekrane, profile radnika, istekle/popunjene oglase i filtrirane liste; izbacivanje iz mape sajta; JobPosting za aktivan oglas. Filteri `smena_noindex_stranice`, `smena_indeksiraj_radnike`, `smena_job_posting`. `lang="sr-Latn-RS"` premešten u `inc/setup.php`.
- **`inc/shortcodes.php`:** ostali samo kratki kodovi modula i delova u sadržaju (`smena_kontakt`, `smena_najnovije`, `smena_raspored`, `smena_poruke`, `smena_cv`, kontrolna tabla, pomoć); omot ekrana `smena_ekran_pocetak()` / `smena_ekran_kraj()` (obaveštenja, tipografski navodnici, `loading`/`srcset` slika – kao što je radila blok tema).
- **Jednokratni prelaz** (`smena_prelaz_klasicna_tema`, opcija `smena_klasicna_tema_v1`): stranice sa starim blok šablonima prebačene na `page-templates/info.php` (12) ili podrazumevani (6); stranicama čiji je jedini sadržaj bio stari kratki kod sadržaj je ispražnjen (profil, prijava, ocene…).
- **CSS:** `.wp-site-blocks` → `.smena-sajt`, `.smena-preskoci`; Tailwind `@source` čita koren teme, `template-parts/`, `page-templates/`, `woocommerce/`. Dugmad na 404 bez podvlačenja.
- **Usput ispravljeno:** na listi lokala „Warning: Undefined variable $smena_po“ i „Prikazano 1 od …“ (sada 18 od 42).
- **Dokumentacija:** `readme.txt`, `docs/STRANICE-I-SEO.md` (šta tema još radi, šta podesiti u SEO dodatku), `docs/PREGLED-APLIKACIJE.md`, `docs/DIZAJN.md`, `docs/NAPLATA.md`, `docs/OGLAS-I-LOKAL.md`, `docs/za-nove-projekte/README.md` (odeljak 2 i 6 – klasična tema), README modula, komentari u `smena.js`, `izgled.css`, `inc/arhive.php`.

### Provereno
- `php -l` svih novih i izmenjenih fajlova, `npm run build`.
- 72 adrese (gost, radnik, poslodavac – izolovani nalozi TEST-STRUKT) snimljene pre i posle: isti statusi (69 × 200, nepostojeća 404), bez PHP grešaka; `<main>`, zaglavlje i podnožje isti, osim očekivanih razlika (klase omotača, `fetchpriority` hero slike, lenji logo u podnožju, ispravka lokala, forma pretrage).
- Skup CSS klasa isti kao ranije (osim `wp-site-blocks` → `smena-sajt`, `smena-preskoci`).
- Plaćanje (privremeno isključen „Uskoro“ režim prodavnice, pa vraćen na „yes“): blok plaćanja se prikazuje kroz `page.php`.
- Snimci: početna, oglas, berza, 404, prijava.
- Test nalozi obrisani (0 korisnika, 0 objava, 0 WooCommerce sesija, 0 redova istorije).

### Otvoreno
- Instalirati SEO dodatak i podesiti naslovnu (bez toga je naslov samo „Tezgarenje“), tipove sadržaja, arhive i sliku za deljenje – vidi `docs/STRANICE-I-SEO.md` odeljak 3. JobPosting ne uključivati u dodatku (daje ga tema).
- Uređivač sajta (Izgled → Uređivač) više ne postoji; meniji (Izgled → Meniji), Prilagodi i blok editor za stranice rade.
- WooCommerce je u režimu „Uskoro – samo prodavnica“: kupci ne mogu da plate. Na produkciji prebaciti na „Uživo“ (WooCommerce → Podešavanja → Vidljivost sajta).
- `styles/` (stilske varijante Twenty Twenty-Five) se više ne koriste – mogu da se obrišu.

## Unos 38 – 2026-12-30 – Ekrani naloga kao kratki kodovi (kao WooCommerce), potvrda i prikaz lozinke, zakonske stranice u administraciji

### Zahtev
Zakonske stranice treba da se vide i uređuju kroz administraciju. Stranice kao registracija i prijava treba da budu popunjene kao WooCommerce stranice, sa svojim kratkim kodom. Na registraciji treba potvrda lozinke i mogućnost da se lozinka vidi.

### Urađeno
- **Ekrani naloga → kratki kodovi** (folder `ekrani/`, umesto `page-{slug}.php` iz Unosa 37): `[smena_prijava]`, `[smena_registracija]`, `[smena_profil]`, `[smena_objavi_smenu]`, `[smena_moje_smene]`, `[smena_istorija]`, `[smena_ocene]`, `[smena_pretplata]`. Ceo HTML ekrana je u `ekrani/{slug}.php`; okvir (poruke, bočni meni kontrolne table) dodaje `inc/shortcodes.php`. Stranice prikazuje `page.php`.
- `smena_app_pages()` ima kratki kod za svaku stranicu (aktivacija teme ga upisuje); jednokratno `smena_prelaz_kratki_kodovi()` (opcija `smena_kratki_kodovi_v1`) upisalo je kratke kodove u 8 postojećih praznih stranica – stranice sa sadržajem se ne diraju.
- **Lozinka:** nov deo `template-parts/polje-lozinka.php` (polje + dugme „oko“, `aria-pressed`, ikonica `oko-skriveno` u `inc/ui.php`), CSS `.smena-lozinka` (`src/tailwind.css`), JS odeljak 13 u `smena.js` (prikaz/sakrivanje, provera „Ponovi lozinku“ odmah). Koriste ga registracija (lozinka + **Ponovi lozinku**), prijava, nova lozinka (WooCommerce), Podešavanja naloga, Brisanje naloga. Polje je bez klase `woocommerce-Input`, pa WooCommerce ne dodaje svoje drugo dugme.
- **Server:** `inc/auth.php` – registracija odbija različite lozinke („Lozinke se ne poklapaju…“); poređenje u istom obliku u kom WooCommerce daje lozinku (bez `wp_unslash`), da lozinka sa navodnikom radi.
- **Zakonske stranice:** već su obične stranice sa punim tekstom; na **Tezgarenje → Pravni podaci** tabela sada ima stanje, datum poslednje izmene, dugmad **Uredi tekst** i **Pogledaj**, i „Napravi stranice koje nedostaju“ (admin-post `smena_pravne_napravi`, postojeće stranice se ne menjaju).
- Tailwind `@source "../ekrani"`.
- Dokumentacija: `readme.txt`, `functions.php`, `docs/PREGLED-APLIKACIJE.md`, `docs/NAPLATA.md`, `docs/DIZAJN.md`, `docs/za-nove-projekte/README.md`, `pravno/README.md`.

### Provereno
- `php -l`, `npm run build` (izgrađen CSS isti pre dodavanja stilova lozinke – nijedna klasa nije izgubljena).
- 8 ekrana × gost / radnik / poslodavac (izolovani nalozi TEST-STRUKT) pre i posle: isti statusi (200/302), isti `<main>` – jedina razlika je omot sadržaja stranice `entry-content` (kao Poruke i CV).
- U pregledaču (headless Edge, CDP): „oko“ prebacuje polje u tekst i nazad, `aria-pressed` / natpis se menjaju, ikonica se menja; različite lozinke → „Lozinke se ne poklapaju.“, iste → ispravno; 0 WooCommerce dugmadi (nema duplikata).
- Server: iste → bez greške; različite i prazna potvrda → greška; lozinka sa `"`, `'` i `\` → bez greške.
- Podešavanja naloga (3 polja) i Brisanje naloga (1) imaju dugme; snimci prijave i registracije.
- Tabela na Pravni podaci: 5 stranica, objavljene, dugmad.
- Test nalozi obrisani (0 korisnika, objava, sesija, redova istorije).

### Otvoreno
- Ako se kratki kod obriše iz sadržaja stranice (npr. `[smena_prijava]`), ekran se ne prikazuje – isto kao kod WooCommerce stranica.

## Unos 39 – 2026-12-30 – Bočni meni naloga (sve iz Brzih veza, popunjenost na vrhu, Obriši nalog na dnu), prijava i registracija kroz [woocommerce_my_account]

### Zahtev
Sve iz „Brze veze“ (kontrolna tabla) treba da bude i u bočnom meniju. „Obriši nalog“ skroz na dnu, izdvojeno. Popunjenost profila na vrhu. Prijava i registracija treba da idu preko WooCommerce / WordPress kratkog koda, jer će se dodavati prijava Google nalogom.

### Urađeno
- **Tabovi** (`dashboard/inc/tabovi.php`): podstranice (`'pod'`) su postale stavke menija – poslodavac: + Pronađi radnike, Istorija i podaci, Ocene i pouzdanost; radnik: + Prijave i pozivi, Moj raspored, Istorija i podaci, Ocene i pouzdanost, Paketi. Nova oznaka `'veza' => true` (Pronađi radnike → berza radnika): samo link, berza ne postaje stranica kontrolne table (bez bočnog menija, nije zaštićena, nije `noindex`) – preskače se u `smena_dash_stranice()`, `smena_dash_aktivna()`, `smena_dash_aktivni_tab()`.
- **Okvir** (`dashboard/views/okvir.php`): popunjenost profila odmah ispod imena (kartica, traka + %, „Dopuni profil →“ dok nije 100%); „Obriši nalog“ izdvojen na dnu (`mt-auto`, linija, manja slova), ne u listi.
- **Prijava i registracija:** stranice `/prijava/` i `/registracija/` u sadržaju imaju `[woocommerce_my_account]` (jednokratno `smena_prelaz_woo_prijava`, opcija `smena_woo_prijava_v1`; `smena_app_pages()` za nove instalacije). Ceo HTML obe forme je u prepisanom WooCommerce šablonu `woocommerce/myaccount/form-login.php` (na `/registracija/` registracija, inače prijava), sa svim WooCommerce kukama – dodaci za Google / Facebook prijavu se kače bez izmena. Obrisani `ekrani/prijava.php`, `ekrani/registracija.php`, `template-parts/forma-prijava.php` i kratki kodovi `[smena_prijava]` / `[smena_registracija]`.
- `inc/auth.php`: preusmeravanje gosta sa „Moj nalog“ na `/prijava/` vezano za ID stranice „Moj nalog“ (inače bi se `/prijava/` preusmeravala sama na sebe, jer je `is_account_page()` tačno na svakoj stranici sa `[woocommerce_my_account]`).
- **CSS** (van `@layer`, `src/tailwind.css`): WooCommerce okvir / razmak forme `form.login` / `form.register` poništen; visina logoa sajta premeštena van sloja – WooCommerce `.woocommerce-page img { height: auto }` je logo prikazivao u punoj veličini (to se dešavalo i na korpi i plaćanju).
- Dokumentacija: `dashboard/README.md`, `readme.txt`, `functions.php`, `docs/PREGLED-APLIKACIJE.md`, `docs/za-nove-projekte/README.md`.

### Provereno
- `php -l`, `npm run build`.
- Prijava / registracija pre i posle: isti `<main>` osim omota (`.woocommerce` umesto `smena-screen`), poruka „Lozinka je promenjena“ i dalje se prikazuje; `/my-account/` → `/prijava/` (302), zaboravljena lozinka 200.
- Pravi test kroz WooCommerce (imejlovi za @example.invalid presretnuti privremenim mu-pluginom, posle obrisanim zajedno sa folderom `mu-plugins`): registracija sa različitim lozinkama → „Lozinke se ne poklapaju“, nalog se ne pravi; ispravna → 302 na profil, uloga radnik, profil, prihvaćeni uslovi; prijava pogrešnom lozinkom → greška na srpskom; ispravnom → berza poslova; sa `redirect_to` → tražena strana.
- U pregledaču: forma bez WooCommerce okvira, 2 dugmeta „oko“, 0 WooCommerce dugmadi; logo 40 px na prijavi, korpi i naslovnoj.
- Kontrolna tabla (radnik i poslodavac, računar i fioka na telefonu): snimci; aktivna stavka tačna na istoriji, ocenama, pretplati, prijavama, rasporedu, brisanju naloga; berza radnika za gosta 200, za poslodavca bez bočnog menija; istorija za gosta → prijava, ocene javne.
- Test nalozi obrisani (0 korisnika, objava, sesija, redova istorije).

### Otvoreno
- Dodatak za Google prijavu: u njegovim podešavanjima uključiti prikaz na WooCommerce formama za prijavu i registraciju (kuke `woocommerce_login_form_end` / `woocommerce_register_form_end`). Nova polja registracije (uloga, ime, uslovi) Google prijava ne šalje – posle prve prijave Google nalogom korisniku treba izbor uloge (dogovoriti kad se izabere dodatak).

## Unos 40 – 2026-12-30 – Administracija: Prijave i pozivi (pregled svih aktivnosti i upravljanje, i posle potvrde obe strane)

### Zahtev
U administraciji pregled svih aktivnosti: ko se gde prijavio na smenu i ko je kome poslao poziv, da se prati celo dešavanje. Upravljanje svim prijavama, i kada je sve prihvaćeno sa obe strane, ako postoji opravdan razlog.

### Urađeno
- Novi modul **`aktivnosti/`** (`aktivnosti.php`, `inc/upit.php`, `inc/upravljanje.php`, `views/lista.php`, `views/detalji.php`, `views/vidzet.php`, `README.md`), učitan iz `functions.php`.
- **Tezgarenje → Prijave i pozivi** (broj otvorenih pored naziva): kartice (čeka, dogovor, potvrđene predstojeće, otkazano + nedolazak), statusi sa brojevima, filteri (vrsta, datum smene od–do, pretraga po radniku, lokalu, oglasu ili broju), tabela od 30 redova po strani.
- **Detalji prijave:** obe strane (profil, uređivanje, imejl, pouzdanost, ograničen nalog), smena i slobodna mesta, cena, poruka, potvrde, ocene, razlog, penal; **tok događaja** (istorija + izmene administratora); poslednjih 30 poruka u četu.
- **Upravljanje** (`smena_akt_promeni_status()`): bilo koji status, uz obavezan razlog. Otkazivanje: administrator (opravdano, bez penala) / na teret radnika / na teret lokala (penal). Nedolazak sa ili bez penala. Poništavanje penala upisanog zbog te prijave. Ispravka brojača završenih smena, potvrda i popunjenosti oglasa. Sistemska poruka u četu obema stranama (imejl ako nisu u aplikaciji), zapis u Istoriji obe strane (oznaka „!“, vrsta `admin_izmena`) i u polju `admin_izmene`. Kuka `smena_akt_status_promenjen`.
- **Vidžet** na Kontrolnoj tabli WordPress-a: brojevi + poslednjih 8 promena.
- Stari ekran CPT-a `prijava` sklonjen iz menija, preusmerava na novi; stari meta box „Detalji“ (izmena statusa bez penala i obaveštenja) uklonjen iz `inc/cpt-prijava.php`.
- `ekrani/istorija.php`: oznaka za `admin_izmena`.
- Dokumentacija: `aktivnosti/README.md`, `docs/PREGLED-APLIKACIJE.md` (tok smene, administracija, moduli), `readme.txt`.

### Provereno
- `php -l`; prikaz kao administrator bez upozorenja: lista (379 prijava, filteri po statusu, vrsti i datumu, 3. strana), detalji, vidžet; oko 0,7 s.
- Pretraga po lokalu, radniku, oglasu i broju nalazi tačnu prijavu.
- Funkcionalni test na izdvojenim test nalozima (radnik, lokal, oglas, prijava): prazan razlog odbijen; opravdano otkazivanje → 0 penala, oglas ponovo otvoren; ponovo potvrđeno → popunjen; otkazivanje na teret radnika → penal 1; poništavanje → 0; nedolazak sa penalom → 1; završena uz poništavanje → 0 nedolazaka, 1 završena kod obe strane; vraćeno na potvrđeno → 0 završenih; 6 poruka u četu, zapisi u Istoriji radnika (snimak `/istorija/` sa „!“), imejl ograničen na 1 u 15 min.
- Forma preko HTTP-a (privremeni administrator): ispravna → 302 sa porukom „sačuvano“; prazan razlog → poruka o grešci; loš nonce → 403.
- Snimci liste, detalja i vidžeta.
- Svi test podaci obrisani (korisnici, profili, oglas, prijava, čet, istorija, sesije, privremeni administrator): 0 ostataka.

### Otvoreno
- Nema masovnih akcija (izmena više prijava odjednom) – svaka izmena traži poseban razlog, namerno.
