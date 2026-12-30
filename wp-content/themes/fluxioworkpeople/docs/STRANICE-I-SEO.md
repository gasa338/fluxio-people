# Informativne stranice, meniji i SEO

Kod: [`inc/info-stranice.php`](../inc/info-stranice.php), [`inc/pretrazivaci.php`](../inc/pretrazivaci.php), šabloni stranica [`page-templates/`](../page-templates/), šabloni u [`patterns/smena-*.php`](../patterns/), stilovi u [`src/info.css`](../src/info.css).

---

## 1. Meniji

Tema ima dve lokacije za obične WordPress menije. Meniji se uređuju u **Izgled → Meniji**:

| Lokacija | Gde se prikazuje | Podrazumevani meni |
|---|---|---|
| **Glavni meni** (`smena_glavni`) | zaglavlje: desktop u traci pored logotipa · mobilni: fioka (dugme ☰) | Radnici · Oglasi · Poslodavci · O nama · Kontakt · **Više ▾** (Kako funkcioniše, Za radnike, Za poslodavce, Česta pitanja, Pomoć) |
| **Meni u podnožju** (`smena_futer`) | kolona „Informacije" u podnožju (desktop i mobilni) | Kako funkcioniše, Za radnike, Za poslodavce, Česta pitanja, O nama, Kontakt |

**Celo zaglavlje se vodi iz Izgled → Meniji** – i liste aplikacije (Radnici, Oglasi, Poslodavci) su obične stavke menija:

- **Prvi nivo** se vidi odmah u traci. **Podstavka** (stavku prevuci malo udesno ispod druge stavke) ide u padajući meni roditelja. Ti odlučuješ šta je napolju, a šta u podmeniju.
- **Roditelj bez linka** (npr. „Više"): prilagođeni link sa adresom `#`. Ako roditelj ima pravu adresu, ona je prva stavka u njegovom padajućem meniju.
- **Liste aplikacije:** u Izgled → Meniji, kutije „Radnici", „Oglasi", „Lokali" → kartica „Prikaži sve" → stavka „Sva …" (arhiva). Stavka je aktivna i na jednom oglasu/profilu i na stranicama `/zanimanje/…`, `/tip-lokala/…`.
- **Ikonica stavke:** Opcije ekrana (gore desno) → uključi „CSS klase", pa stavci upiši klasu `ikona-{ime}`, npr. `ikona-koverta`. Imena: `profil, torba, zgrada, srce, koverta, info, pomoc, star, smene, poruke, telefon, novac, stit, lock, oko, pin, zvono, pretraga` (sve iz `smena_icon()` u `inc/ui.php`). Ikonice se vide u padajućem meniju i u fioci na telefonu.
- **Prilagođeni link** (npr. Instagram): ako uključiš „Otvori u novoj kartici", tema dodaje `target="_blank" rel="noopener"`.
- Ako nijedan meni nije dodeljen lokaciji, zaglavlje prikazuje samo Radnici · Oglasi · Poslodavci.
- Postojeći sajt je jednokratno dobio nov meni **„Glavni meni (navigacija 2026)"** (opcija `smena_meni_v2`). Stari meni je ostao u listi menija i može da se vrati izborom lokacije.
- Pomoćne funkcije (`inc/info-stranice.php`): `smena_meni_stablo( 'smena_glavni' )` → `[ [ 'naslov', 'url', 'aktivna', 'novi', 'ikona', 'deca' => [ … ] ], … ]`; `smena_meni_stavke()` = isto (podnožje koristi samo prvi nivo).

## 2. Stranice

Pri aktivaciji teme (`smena_napravi_info_stranice()`) prave se stranice koje već ne postoje. Postojeće stranice i menije funkcija ne dira.

| Stranica | Adresa | Šablon sadržaja | Ciljane pretrage (primeri) |
|---|---|---|---|
| Početna | `/` | `smena-pocetna` | posao u ugostiteljstvu, radnici za ugostiteljstvo |
| Kako funkcioniše | `/kako-funkcionise/` | `smena-kako-funkcionise` | kako naći posao konobar, aplikacija za smene |
| Za radnike | `/za-radnike/` | `smena-za-radnike` | posao konobar, posao kuvar, posao šanker, sezonski posao |
| Za poslodavce | `/za-poslodavce/` | `smena-za-poslodavce` | konobar za proslavu, kuvar za sezonu, radnici za restoran |
| O nama | `/o-nama/` | `smena-o-nama` | brend, poverenje |
| Česta pitanja | `/cesta-pitanja/` | `smena-cesta-pitanja` | pitanja o ceni, otkazivanju, ocenama |
| Kontakt | `/kontakt/` | `smena-kontakt` | kontakt + forma |

**Zakonske stranice** prave se posebno (modul `pravno/`, `smena_napravi_pravne_stranice()`, šabloni `patterns/smena-{slug}.php`): `/uslovi-koriscenja/`, `/politika-privatnosti/`, `/politika-kolacica/`, `/uslovi-pretplate/`, `/podaci-o-pruzaocu/`. Indeksiraju se normalno; linkovi su u donjoj traci podnožja. Detalji: [pravno/README.md](../pravno/README.md).

### Početna strana

- Naslovna je **obična WordPress stranica „Početna"**, izabrana u **Podešavanja → Čitanje → Statična stranica**. Šablon `front-page.php` prikazuje njen sadržaj, pa se naslovna **uređuje u blok editoru** (Stranice → Početna): dodaješ, brišeš i premeštaš blokove kao na bilo kojoj stranici.
- **Svi vide isto** – gost, Google, radnik i poslodavac. Liste aplikacije su u meniju (Radnici, Oglasi, Poslodavci); naslovna više ne otvara berzu za prijavljene.
- Ako u Čitanju izabereš drugu stranicu, ona postaje naslovna (tema to ne menja). SEO opis naslovne se upisuje u SEO dodatku.
- Adresa `/pocetna/` se preusmerava na `/` (301), da ne bi postojao dupli sadržaj.
- Blok **„Aktuelne smene"** se puni sam iz berze poslova: 6 najbolje ocenjenih aktuelnih oglasa.
- Jednokratni prelaz na postojećem sajtu: opcija `smena_pocetna_v2` (postavlja „Početna" za naslovnu ako naslovna nije izabrana).

### Slike i ikonice

- Ilustracije su u `assets/images/smena/` (SVG, boje teme): `pocetna, radnik, lokal, dogovor, tim, pitanja, kontakt`. Ikonice kartica: `assets/images/smena/ikone/*.svg`.
- U sadržaju su obični blokovi **„Slika"**: u editoru klikni sliku → **Zameni** → izaberi fotografiju iz Medijateke.
- **Medijateka:** ilustracije i ikonice su dodate i u Medijateku (`uploads/2026/12/`), a stranice koriste te priloge (blok „Slika" sa ID-jem, npr. Početna → #2507). `smena_b_slika()` prvo traži prilog istog imena fajla u Medijateci, a tek ako ga nema koristi fajl iz teme. Alt tekst ilustracija je upisan u Medijateci.
- **Safe SVG:** dodatak pri otpremanju briše SVG efekte (`<filter>`, `feDropShadow`) i element sa takvim efektom postaje nevidljiv. Zato ilustracije nemaju efekte – senka je običan providan oblik ispod kartice. Pri crtanju novih SVG-ova ne koristiti filtere.
- Pomoćnici za šablone: `smena_b_hero( $tekst, 'radnik.svg', 'alt' )` (tekst levo, slika desno), `smena_b_ikona( 'star' )` (ikonica na kartici), `smena_b_slika( $fajl, $alt, $klasa )`.
- Stranice koje **nikad nisu menjane** posle pravljenja dobile su nov sadržaj sa slikama automatski (stari sadržaj je u Revizijama). Izmenjene stranice nisu dirane – slike na njih dodaješ ubacivanjem šablona (dugme **+** → Šabloni → „Smena – stranice") ili bloka „Slika".

### Šablon stranice „Informativna stranica (SEO)"

Fajl je `page-templates/info.php`, a sadrži zaglavlje, sadržaj stranice preko cele širine i podnožje. Za pravne i obične tekstove postoji i „Tekstualna stranica (sa naslovom)" (`page-templates/tekst.php`).
Novu stranicu ovog tipa praviš ovako:
1. Stranice → Dodaj novu. WordPress nudi šablone iz kategorije **„Smena – stranice"**. Izaberi jedan kao početni sadržaj.
2. U desnoj koloni izaberi **Šablon → Informativna stranica (SEO)**.
3. Meta opis upiši u polju SEO dodatka (Yoast / Rank Math) ispod editora.

### Uređivanje tekstova

Svaka sekcija je običan blok: Grupa, Naslov, Pasus, Lista, Dugmad, Kolone, Detalji. Tekst se menja direktno u editoru. Klase sekcija određuju izgled, i vide se u bloku → Napredno → Dodatne CSS klase:

| Klasa | Izgled |
|---|---|
| `smena-sekcija` | sekcija sa razmakom (svaka sekcija je ima) |
| `smena-hero` | uvodna sekcija |
| `smena-sekcija-bela` | bela pozadina |
| `smena-cta-traka` | tamnozelena traka sa pozivom na akciju |
| `smena-display` | veliki naslov H1 |
| `smena-naslov-sekcije` | naslov sekcije H2 |
| `smena-nadnaslov` | mali zeleni natpis iznad naslova |
| `smena-uvod` | veći uvodni tekst |
| `smena-kartice` (Kolone) | kolone kao kartice |
| `smena-dva-dela` (Kolone) | dva dela sa većim razmakom |
| `smena-lista-check` | lista sa kvačicama |
| `smena-koraci` (numerisana lista) | numerisani koraci kao kartice |
| `smena-tagovi` | lista kao „čipovi" |
| `smena-faq` (Detalji) | pitanje i odgovor na rasklapanje |
| `smena-dugme-obrub` (Dugme) | sekundarno dugme |
| `smena-podaci` (Pasus) | kartica sa podacima |

### ⚠️ Popuni pre objave sajta

Na stranicama **O nama** i **Kontakt** postoje mesta u [uglastim zagradama] koja treba popuniti:
- `[Naziv firme]`, `[Ulica i broj]`, `[PIB]`, `[MB]`, `[imejl adresa]`, `[broj telefona]`, `[radno vreme]`;
- tekst o timu na stranici O nama.

Konkretni podaci o firmi grade poverenje i kod ljudi i kod Google-a.

### Kontakt forma

- Kratki kod `[smena_kontakt]` (blok „Kratki kod"). Šalje imejl na **administratorsku adresu** (Podešavanja → Opšte). Drugu adresu postavljaš filterom `smena_kontakt_email`.
- **Zaštita od spama:** skriveno polje za botove i najviše jedna poruka u minutu sa iste IP adrese.
- **Reply-To** je adresa pošiljaoca, pa „Odgovori" u imejlu ide direktno korisniku.
- Na produkciji je potreban SMTP dodatak, inače imejlovi ne stižu pouzdano.

## 3. SEO – radi SEO dodatak, tema samo dopunjuje (`inc/pretrazivaci.php`)

Tema **ne ispisuje** naslove, meta opise, Open Graph, canonical ni WebSite/Organization/FAQ. Sve to radi SEO dodatak (preporuka **Yoast SEO** ili **Rank Math**). Bez dodatka WordPress daje samo osnovni `<title>` („Naziv stranice – Naziv sajta").

Tema i dalje radi samo ono što dodatak ne zna o aplikaciji:

| Šta | Kako |
|---|---|
| `lang` | `sr-Latn-RS`, i kada je admin na engleskom (`inc/setup.php`, filter `smena_jezik`) |
| noindex | Objavi smenu, Moje smene, Raspored, Istorija, Poruke, Profil, CV, Prijava, korpa, plaćanje, Moj nalog, prodavnica, **profili radnika** (lični podaci), **istekli i popunjeni oglasi**, filtrirane i stranične verzije berzi (`?grad=…`, `/page/2/`). Radi za WordPress, Yoast i Rank Math. |
| mapa sajta | iz mape (WordPress, Yoast, Rank Math) izbačeni su privatni ekrani, profili radnika i istekli oglasi |
| JSON-LD oglas | **`JobPosting`** (Google for Jobs) za objavljen, aktivan oglas: naziv, opis, datum objave, važi do, vrsta angažovanja, lokal, grad. **Bez naknade i tačne adrese**, jer pravila aplikacije dozvoljavaju da ih vide samo prijavljeni korisnici |

**Filteri:** `smena_noindex_stranice` (lista slugova), `smena_indeksiraj_radnike` (true = profili radnika se indeksiraju), `smena_job_posting` (izmena JobPosting podataka).

### Šta podesiti u SEO dodatku

1. **Naslovna:** naslov i opis (npr. „Tezgarenje – Posao u ugostiteljstvu i radnici za lokale"). Bez toga je naslov samo „Tezgarenje", jer slogan u Podešavanja → Opšte nije upisan.
2. **Tipovi sadržaja:** obrazac naslova i opisa za Oglas i Lokal (poslodavac); za **Radnik** isključi prikaz u pretrazi (tema ionako daje noindex).
3. **Arhive:** naslovi berzi (`/berza-poslova/`, `/lokali/`) i stranica pojmova (`/zanimanje/…`, `/tip-lokala/…`).
4. **Schema:** ostavi Organization/WebSite dodatku; JobPosting ne uključuj u dodatku (već ga daje tema – inače bi bio dupli).
5. **Društvene mreže:** podrazumevana slika za deljenje (logo ili ilustracija).

### Pre puštanja u rad (produkcija)

1. **Podešavanja → Čitanje → isključi „Obeshrabri pretraživače"**. Lokalno je uključeno, pa je zato ceo sajt sada `noindex` i sitemap je prazan.
2. Podešavanja → Opšte: naziv sajta i slogan. Izgled → Prilagodi → Identitet sajta: logo i ikonica sajta (koriste se za Google i deljenje linkova).
3. Popuni podatke u [uglastim zagradama] (O nama, Kontakt).
4. **Google Search Console:** dodaj domen i pošalji mapu sajta iz SEO dodatka (Yoast i Rank Math: `/sitemap_index.xml`; bez dodatka `/wp-sitemap.xml`).
5. Proveri oglas u [Rich Results Test](https://search.google.com/test/rich-results) (JobPosting).
6. Obriši ili sakrij „Sample Page" i podesi „Privacy Policy" na srpskom (pravni tekst neka pregleda pravnik).

### Saveti za sadržaj

- Jedna stranica = jedna glavna tema i jedan H1. Šabloni su tako napravljeni.
- Lokalne stranice donose posete, npr. „Posao konobar Beograd" ili „Posao kuvar Novi Sad". Napravi ih iz šablona „Za radnike", sa konkretnim tekstom za grad.
- Oglasi su najvredniji sadržaj za Google for Jobs. Dobar naslov („Konobar za vikend – riblji restoran") i opis od bar 2–3 rečenice čine razliku.

## 4. Napomene

- **Novi fajlovi u `/patterns`** se ne vide dok se ne osveži keš šablona. To se radi samo pri aktivaciji teme, a ručno sa `wp_get_theme()->delete_pattern_cache()` ili povećanjem verzije u `style.css`.
- **Posle izmene stilova** pokreni `npm run build`. Pravi `assets/css/smena.css` (sajt) i `assets/css/editor-info.css` (editor).
