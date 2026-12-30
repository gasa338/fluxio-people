=== Smena (fluxioworkpeople) ===
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.4
License: GPLv2 or later

Mobile-first aplikacija koja spaja poslodavce u ugostiteljstvu sa radnicima.
Klasična PHP tema (header.php, footer.php, šabloni po WordPress hijerarhiji) sa theme.json
i Tailwind CSS-om za ekrane aplikacije. Stranice se uređuju u blok editoru; SEO radi SEO dodatak.

== Instalacija ==

1. Aktiviraj temu. Pri aktivaciji se automatski prave:
   - uloge "radnik" i "poslodavac"
   - stranice: berza-poslova, berza-radnika, objavi-smenu, moje-smene, poruke,
     profil, ocene, pretplata, prijava, registracija
2. Podešavanja → Permalinkovi: sačuvaj jednom (osvežava adrese /smena/, /radnik/, /lokal/).
3. CSS:  npm install  →  npm run build   (ili npm run watch tokom rada)

== Struktura ==

functions.php        – samo učitava fajlove iz /inc
inc/meta-tabele.php  – sopstvene meta tabele wp_smena_{tip}_meta + smena_meta(), smena_upit()…
inc/dostupnost.php   – dostupnost radnika po datumu i satu (tabela wp_smena_dostupnost), pretraga
planer/              – MODUL PLANER: Moj raspored (kalendar + iskačući prozor), preklapanje, podsetnici, privatne smene
inc/istorija.php     – istorija naloga (šta se kada desilo) + preuzimanje podataka (CSV)
dashboard/           – MODUL KONTROLNA TABLA: tabovi po ulozi, sačuvano, obaveštenja o poslovima, nalog, dashboard/README.md
cv/                  – MODUL CV: CV radnika (polja u cv/polja.php, tabela wp_smena_cv, /cv/, pregled na profilu), cv/README.md
chat/                – MODUL ČET na jednom mestu: PHP (chat/inc), ekran, JS, brza pitanja, chat/README.md
aktivnosti/          – MODUL AKTIVNOSTI (admin): Tezgarenje → Prijave i pozivi – sve prijave i pozivi, upravljanje statusom i penalima, aktivnosti/README.md
inc/promo.php        – promo period: globalni i za nove korisnike (Smena → Promo period, vidžet)
inc/info-stranice.php – informativne SEO stranice, meniji (Izgled → Meniji), kontakt forma
inc/pretrazivaci.php – noindex privatnih ekrana, izbacivanje iz mape sajta, JobPosting (ostali SEO = SEO dodatak)
patterns/smena-*.php – tekstovi informativnih stranica (šabloni sadržaja)
inc/uvoz.php         – bulk uvoz CSV/JSON za testiranje (Alati → Smena uvoz, wp smena uvoz)
inc/setup.php        – podrška teme, CSS/JS, uloge, stranice, zaštita wp-admina
inc/helpers.php      – liste opcija (zanimanja, specijalizacije, tipovi lokala…), formatiranje
inc/ui.php           – ikonice, navigacija, avatar, male forme za akcije
inc/fields.php       – SVA polja CPT-ova na jednom mestu + render + čuvanje + admin meta box
inc/cpt-radnik.php   – CPT radnik (dosije) + upit za berzu radnika
inc/cpt-poslodavac.php – CPT poslodavac (profil lokala)
inc/cpt-oglas.php    – CPT oglas (smena) + upit za berzu poslova
inc/cpt-prijava.php  – CPT prijava/poziv + tok statusa (ceka → dogovor → potvrdjena → zavrsena)
inc/cpt-ocena.php    – CPT ocena + prosek (sortiranje berzi)
inc/cpt-poruka.php   – CPT poruka (čet radnik ↔ poslodavac)
inc/penali.php       – nedolasci, otkazivanja, ograničenje posle SMENA_PENAL_LIMIT prekršaja
inc/pretplata.php    – pretplata poslodavca, oznaka "traži posao", ko sme da vidi kontakt/zaradu
inc/auth.php         – registracija, prijava, jedan nalog = jedan uređaj
inc/forms.php        – obrada svih frontend formi (admin-post.php)
inc/shortcodes.php   – shortcode-ovi modula + omot ekrana (smena_ekran_pocetak / smena_ekran_kraj)
inc/naplata-woocommerce.php – naplata kroz WooCommerce (učitava se samo ako je plugin aktivan)
docs/                – DNEVNIK-RADA.md (sve urađeno), DIZAJN.md, RADNIK-DOSTUPNOST.md, OGLAS-I-LOKAL.md, PROMO-PERIOD.md, STRANICE-I-SEO.md, BAZA-PODATAKA.md, UVOZ-PODATAKA.md,
                       NAPLATA.md, WOOCOMMERCE-PODESAVANJE.md
template-parts/      – delovi koji se koriste na 2+ mesta (get_template_part)
src/tokeni.css       – dizajn tokeni (boje, fontovi, radijusi, senke) – vidi docs/DIZAJN.md
src/tailwind.css     – komponente .smena-* (Tailwind v4)
header.php, footer.php – zaglavlje (meni, logo) i podnožje + donja navigacija na telefonu
index.php, page.php, single.php, front-page.php, 404.php – osnovni šabloni
single-oglas.php, single-radnik.php, single-poslodavac.php, single-uputstvo.php – jedan šablon po CPT-u (ceo HTML)
archive-oglas.php, archive-radnik.php, archive-poslodavac.php – berze (liste CPT-ova)
taxonomy-zanimanje.php, taxonomy-tip_lokala.php, taxonomy-uputstvo_tema.php – stranice pojmova
woocommerce/myaccount/form-login.php – prijava i registracija: stranice /prijava/ i /registracija/ imaju [woocommerce_my_account]
ekrani/              – ekrani naloga kao kratki kodovi (kao WooCommerce stranice): /profil/ ima [smena_profil] u sadržaju;
                       isto [smena_objavi_smenu], [smena_moje_smene], [smena_istorija], [smena_ocene], [smena_pretplata]
page-templates/      – izbor za stranicu: „Informativna stranica (SEO)", „Tekstualna stranica (sa naslovom)"

== Dodavanje novog polja ==

Dodaj jedan red u smena_fields() u inc/fields.php. Polje se automatski pojavljuje
u admin meta boxu, u formi na frontendu i čuva se kao meta_key "{kljuc}" u tabeli
wp_smena_{tip}_meta (struktura baze se ne menja). Vidi docs/BAZA-PODATAKA.md.

== Baza podataka ==

Podaci aplikacije nisu u wp_postmeta nego u tabelama wp_smena_radnik_meta, _poslodavac_meta,
_oglas_meta, _prijava_meta, _ocena_meta, _poruka_meta (ista struktura kao wp_postmeta).
Tabele se prave same pri učitavanju teme; stari podaci se prenose automatski.

== Test podaci ==

Alati → Smena uvoz (CSV/JSON) ili WP-CLI "wp smena uvoz". Vidi docs/UVOZ-PODATAKA.md.

== Pravila vidljivosti ==

- Gost: vidi berze, bez zarade, tačne adrese, fotografija i kontakata radnika.
- Prijavljeni radnik: vidi zaradu i adresu na oglasima, prijavljuje se i piše u četu besplatno.
- Poslodavac bez pretplate: vidi berzu radnika bez fotografije, kontakta i dnevnice;
  može da sačuva nacrt oglasa.
- Poslodavac sa pretplatom: sve gore + objava oglasa, pozivi, čet.

== Plaćanje ==

Mesečna pretplata poslodavca (30 dana) i oznaka "traži posao" za radnike (7 dana).
- Sa WooCommerce-om: plaćanje pouzećem ili uplatom na račun, aktivacija preko statusa porudžbine.
  Vidi docs/NAPLATA.md i docs/WOOCOMMERCE-PODESAVANJE.md.
- Bez WooCommerce-a: korisnik šalje zahtev, administrator ručno upisuje
  "Pretplata aktivna do" (poslodavac) ili "Oznaka aktivna do" (radnik).

== Zasluge ==

Zasnovano na Twenty Twenty-Five (WordPress.org, GPLv2). Font REM (SIL Open Font License).
