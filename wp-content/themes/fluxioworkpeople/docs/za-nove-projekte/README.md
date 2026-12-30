# Kako graditi WordPress aplikaciju (tema) – uputstvo za nove projekte

Ovo uputstvo je izvučeno iz projekta **Tezgarenje** (tema `fluxioworkpeople`). Tamo smo aplikaciju prvo napravili „na svoj način“, pa je kasnije morala dva puta da se prepravlja na WordPress standard:

1. liste (berza poslova, radnika, lokala) bile su **WordPress stranice sa kratkim kodom**, umesto arhiva tipova sadržaja;
2. izbori (zanimanja, tipovi lokala, vrste angažovanja…) bili su **nizovi u PHP kodu**, umesto taksonomija – svaka nova stavka je tražila programera.

U novom projektu ovo se radi **od prvog dana**. Prefiks `prj_` u primerima zameni prefiksom projekta (npr. `smena_`).

---

## 1. Pravilo odluke: gde ide koji podatak

Pre pisanja koda, za SVAKI podatak odgovori na pitanje iz tabele.

| Pitanje | Odgovor DA → | Primer (Tezgarenje) |
|---|---|---|
| Da li je to „stvar“ koja ima svoju stranicu, autora, status, listu? | **Tip sadržaja (CPT)** | radnik, poslodavac (lokal), oglas, prijava, ocena, uputstvo |
| Da li je to **izbor sa liste** koji administrator treba da dodaje, preimenuje ili briše? Da li se po njemu filtrira ili ima smisla stranica „svi sa ovom vrednošću“? | **Taksonomija** | zanimanje, specijalnost, tip lokala, vrsta angažovanja, doba dana |
| Da li je to slobodna vrednost jednog zapisa (tekst, broj, datum, cena, telefon)? | **Meta polje** (u sopstvenoj meta tabeli tipa) | grad, naknada, dnevnica, telefon, pretplata_do |
| Da li ima mnogo redova po zapisu, sa svojim kolonama i upitima po vremenu (kalendar, poruke, log)? | **Posebna tabela** | dostupnost po danima, razgovori i poruke u četu |
| Da li je to podešavanje cele aplikacije? | **Opcija** (`get_option`) | cene, promo period, verzija baze |

**Zlatno pravilo:** ako lista izbora postoji kao `array( 'konobar' => 'Konobar', … )` u PHP-u – to je greška, to je taksonomija.
Izuzetak: tehničke liste koje korisnik nikad ne menja (npr. `po_satu | po_smeni`) mogu da ostanu u kodu.

---

## 2. Struktura teme

```
tema/
  functions.php            – samo uključuje fajlove iz inc/ redom (bez logike)
  inc/
    meta-tabele.php        – meta tabele po tipu + JEDINI API za čitanje/upis podataka
    taksonomije.php        – registracija taksonomija, podrazumevani pojmovi, liste izbora
    cpt-radnik.php         – CPT, kolone u adminu, upit za listu (jedan fajl po CPT-u)
    cpt-oglas.php
    arhive.php             – glavni upit arhiva (pre_get_posts), filteri iz adrese
    meta-polja.php         – register_meta() + admin stranica "Meta polja"
    uvoz.php               – uvoz CSV/JSON (taksonomije → profili → ostalo)
    helpers.php            – kratke pomoćne funkcije (liste izbora čitaju iz taksonomija)
  header.php, footer.php   – zaglavlje i podnožje (klasična PHP tema)
  index.php, page.php, single.php, front-page.php, 404.php
  single-{cpt}.php         – jedan fajl po CPT-u, ceo HTML + PHP ekrana je u njemu
  archive-{cpt}.php        – lista tog CPT-a
  taxonomy-{tax}.php       – stranica pojma (obično samo učita archive-{cpt}.php)
  ekrani/{slug}.php        – ekrani naloga kao kratki kodovi; stranica ima [prj_{slug}] u sadržaju (kao WooCommerce)
  page-templates/          – šabloni koje urednik bira za stranicu („Template Name:“)
  template-parts/          – SAMO delovi koji se koriste na 2+ mesta (get_template_part)
  modul/                   – veći moduli u svom folderu (modul.php, inc/, views/, README.md)
  docs/
    DNEVNIK-RADA.md        – unos posle svakog zadatka
    BAZA-PODATAKA.md       – šta je gde u bazi
    primeri-uvoza/         – podaci za uvoz, uvek u skladu sa trenutnom strukturom
```

Pravila koda: jednostavno, „školski“, bez apstraktnih klasa, jedan modul = jedan fajl (ili folder). Sve je u **temi** (ne u dodatku), osim ako klijent ne traži drugačije.

---

## 3. Tipovi sadržaja (CPT) – arhive na „lepim“ adresama

```php
register_post_type( 'oglas', array(
	'labels'       => array( 'name' => 'Oglasi', 'singular_name' => 'Oglas' ),
	'public'       => true,
	'has_archive'  => 'berza-poslova',              // Lista = ARHIVA, ne stranica sa kratkim kodom.
	'rewrite'      => array( 'slug' => 'oglas', 'with_front' => false ),
	'supports'     => array( 'title', 'editor', 'author', 'thumbnail' ),
	'show_in_rest' => false,
) );
```

- **Javni** tipovi (radnik, lokal, oglas): `public => true`, `has_archive` = adresa liste.
- **Privatni** tipovi (prijava, ocena): `public => false`, `show_ui => true` – vide se samo u administraciji.
- Posle promene adresa: `flush_rewrite_rules()` **jednom** (vidi odeljak 10), nikad na svakom učitavanju.

### Glavni upit arhive

Lista koristi **glavni upit** WordPress-a. Filteri iz adrese (`?grad=…&zanimanje[]=…`) primenjuju se u `pre_get_posts`:

```php
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'oglas' ) ) {
		return;
	}
	$f = prj_filteri_iz_adrese();                     // Čita $_GET, sanitizuje.
	$q->set( 'posts_per_page', 20 );
	$q->set( 'tax_query', prj_tax_uslovi( $f ) );      // Taksonomije (odeljak 5).
	$q->set( 'prj_meta', prj_meta_uslovi( $f ) );      // Meta tabela (odeljak 4).
	$GLOBALS['prj_filteri'] = $f;                      // Ekran koristi iste filtere.
} );
```

Paginacija je standardna (`/berza-poslova/page/2/`). Isti `*_args()` se koristi i van arhive (npr. početna strana), pa postoji **jedno** mesto gde se pravi upit liste.

---

## 4. Meta podaci u sopstvenim tabelama (za mnogo podataka)

`wp_postmeta` je jedna tabela za ceo sajt (i za WooCommerce i za dodatke). Za aplikaciju sa hiljadama zapisa svaki CPT dobija **svoju** meta tabelu, istog oblika kao `wp_postmeta`, pa radi sa standardnim WordPress funkcijama (`get_metadata`, `update_meta_cache`, `WP_Meta_Query`).

```php
// Prijavi tabelu WordPress-u: posle ovoga get_metadata( 'oglas', … ) koristi wp_prj_oglas_meta.
global $wpdb;
$wpdb->oglasmeta = $wpdb->prefix . 'prj_oglas_meta';

// Napravi tabelu (dbDelta, samo kad se promeni verzija baze).
dbDelta( "CREATE TABLE {$wpdb->prefix}prj_oglas_meta (
  meta_id bigint(20) unsigned NOT NULL auto_increment,
  oglas_id bigint(20) unsigned NOT NULL default '0',
  meta_key varchar(255) default NULL,
  meta_value longtext,
  PRIMARY KEY  (meta_id),
  KEY oglas_id (oglas_id),
  KEY meta_key (meta_key(191)),
  KEY kljuc_vrednost (meta_key(191),meta_value(32))
) {$wpdb->get_charset_collate()};" );
```

Obavezno uz tabele:

- kolona se zove `{tip}_id` (WordPress pravilo);
- indeks `kljuc_vrednost` – filteri po vrednosti su brzi;
- posle svakog upisa `wp_cache_set_posts_last_changed()` (na akcijama `added_/updated_/deleted_{tip}_meta`), inače WP_Query vraća keširan stari rezultat;
- kad se post trajno obriše (`deleted_post`), obriši i njegove meta redove;
- `register_meta( 'oglas', 'naknada', … )` za svako polje – tip objekta je **naziv CPT-a**, ne `'post'`. Admin stranica „Meta polja“ prikazuje sva registrovana polja.

### JEDAN API za podatke

U ostatku teme **nikad** ne pozivaj `get_post_meta()` ili `get_the_terms()` direktno za polja aplikacije. Koristi samo:

```php
prj_meta( $post_id, 'grad' );                 // čitanje
prj_update_meta( $post_id, 'grad', 'Niš' );   // upis
prj_delete_meta( $post_id, 'grad' );          // brisanje
prj_meta_sve( $post_id );                     // sva polja
prj_upit( $args );                            // WP_Query + uslovi po meta tabeli ('meta' => …)
```

Zašto: kad se kasnije promeni **gde** se podatak čuva (postmeta → sopstvena tabela → taksonomija), menja se samo ovaj sloj, a 300+ mesta u kodu ostaje isto. Tako je u Tezgarenju prelaz na taksonomije urađen bez diranja ekrana i formi.

---

## 5. Taksonomije – izbori koje administrator uređuje

### Registracija (proverena podešavanja)

```php
register_taxonomy( 'zanimanje', array( 'radnik', 'oglas' ), array(
	'labels'             => array( 'name' => 'Zanimanja', 'singular_name' => 'Zanimanje' ),
	'hierarchical'       => false,                 // true za grupe → stavke (npr. specijalnost).
	'public'             => true,                  // Ima stranicu /zanimanje/konobar/.
	'publicly_queryable' => true,
	'rewrite'            => array( 'slug' => 'zanimanje', 'with_front' => false ),
	'query_var'          => false,                 // VAŽNO: filter u adresi ?zanimanje[]= se inače sudara sa WordPress-om.
	'show_ui'            => true,
	'show_admin_column'  => false,                 // Kolone pravi cpt-*.php.
	'meta_box_cb'        => false,                 // Bira se u formama teme, ne u WP kutiji.
	'show_in_rest'       => false,
	'capabilities'       => array(
		'manage_terms' => 'manage_options',        // Pojmove uređuje SAMO administrator.
		'edit_terms'   => 'manage_options',
		'delete_terms' => 'manage_options',
		'assign_terms' => 'edit_posts',
	),
) );
```

Registruj na `init` sa prioritetom **5** (pre ostalog koda koji ih koristi).

### Polje → taksonomija (mapa)

Jedna funkcija kaže koje je polje taksonomija i da li ima jednu ili više vrednosti:

```php
function prj_tax_polja() {
	return array(
		'radnik' => array( 'zanimanje' => array( 'zanimanje', false ),   // false = više vrednosti (niz)
		                   'tip_lokala' => array( 'tip_lokala', false ) ),
		'oglas'  => array( 'vrsta'     => array( 'angazovanje', true ) ), // true = jedna vrednost
	);
}
```

`prj_meta()` / `prj_update_meta()` prvo pogledaju ovu mapu. Ako je polje taksonomija:

- **čitanje** vraća slug (ili niz slugova) iz `get_the_terms()` – isti oblik kao ranije iz meta;
- **upis** poziva `wp_set_object_terms()` **samo sa postojećim slugovima** (korisnik iz forme ne može da napravi nov pojam);
- posle upisa pokreni `do_action( "updated_{$tip}_meta", … )` da postojeći kod koji sluša izmene radi isto.

### Liste izbora iz pojmova

```php
function prj_zanimanja() {                       // [ 'konobar' => 'Konobar', … ]
	return prj_tax_opcije( 'zanimanje' );
}
```

`prj_tax_opcije()` čita `get_terms( hide_empty => false, orderby => term_id )` i kešira u `static` promenljivoj. Ključ keša uključuje broj akcija `created_term`/`edited_term`/`delete_term` u tom zahtevu – inače uvoz koji doda pojam pa odmah radnika sa njim ne bi video nov pojam.
Dok taksonomije još nisu upisane (prvo pokretanje), vraćaju se **podrazumevane** vrednosti iz `prj_tax_podrazumevano()`.

### Filtriranje

```php
$tax = array( 'relation' => 'AND' );
if ( $f['zanimanje'] ) {
	$tax[] = array( 'taxonomy' => 'zanimanje', 'field' => 'slug', 'terms' => $f['zanimanje'], 'operator' => 'IN' );
}
$args['tax_query'] = count( $tax ) > 1 ? $tax : array();
```

### Dodatni podaci na pojmu

Ako pojam nosi podešavanje (npr. „koje grupe specijalnosti vidi ovo zanimanje“) – to je **term meta** (`update_term_meta`), sa poljem na formi pojma (`{tax}_add_form_fields`, `{tax}_edit_form_fields`, čuvanje na `created_{tax}`/`edited_{tax}` uz nonce i `manage_options`).

### Slug je ključ, naziv je slobodan

U podacima se čuva **slug**. Naziv pojma administrator menja slobodno; slug se ne menja kad su na njega vezani drugi podaci (npr. dnevnica po zanimanju `dnevnica_konobar`). Napiši to u dokumentaciji projekta.

---

## 6. Šabloni po WordPress hijerarhiji (klasična PHP tema)

Tema je **klasična** (bez `templates/*.html` i `parts/*.html`). Svaki javni CPT i svaka javna taksonomija ima svoj PHP šablon u korenu teme:

| Šablon | Kada se koristi |
|---|---|
| `single-oglas.php` | jedan oglas |
| `archive-oglas.php` | lista oglasa (`/berza-poslova/`) |
| `taxonomy-zanimanje.php` | `/zanimanje/konobar/` – oglasi za to zanimanje |
| `taxonomy-tip_lokala.php` | `/tip-lokala/restoran/` – lokali tog tipa |

Pravila:

- **Ceo HTML ekrana je u šablonu** (sa PHP-om koji ga puni). Pomoćne funkcije (upiti, provere, formatiranje) ostaju u `inc/`.
- Deo koji se koristi samo na jednom mestu piše se direktno u šablonu. Tek kad se isti deo javlja na **2+ mesta**, ide u `template-parts/` i učitava se sa `get_template_part( 'template-parts/x', null, $args )`; u delu: `$x = $args['x'] ?? null;`.
- Promenljive u šablonima imaju prefiks projekta (`$prj_…`) – šabloni dele globalni opseg.
- **Ekrani naloga** (prijava, registracija, profil…) nisu `page-{slug}.php`, nego **kratki kodovi** kao kod WooCommerce-a: stranica `/prijava/` u sadržaju ima `[prj_prijava]`, a kratki kod učitava `ekrani/prijava.php` (ceo HTML ekrana). Tako u Stranice → Uredi stranica nije prazna i vidi se šta je na njoj. Kratki kod se upisuje pri aktivaciji teme (i jednokratno u postojeće prazne stranice).
- **Prijava i registracija** idu kroz WooCommerce kratki kod `[woocommerce_my_account]` i prepisan šablon `woocommerce/myaccount/form-login.php` (sa svim WooCommerce kukama) – samo tako se dodaci za Google / Facebook prijavu povežu bez dorade. Pažnja: `is_account_page()` je tada tačno i na tim stranama (preusmeravanja „Moj nalog“ vezati za ID stranice), a WooCommerce CSS (van slojeva) dodaje okvir formama i `.woocommerce-page img { height: auto }` – poništiti van `@layer`.

```php
<?php
get_header();
$prj_oglas = get_queried_object();
?>
<main id="sadrzaj" class="prj-main">
	<h1><?php echo esc_html( get_the_title( $prj_oglas ) ); ?></h1>
	<?php get_template_part( 'template-parts/podeli', null, array( 'url' => get_permalink( $prj_oglas ) ) ); ?>
</main>
<?php
get_footer();
```

Stranica pojma koristi **isti šablon** kao arhiva (`taxonomy-zanimanje.php` = `get_template_part( 'archive-oglas' );`); pojam sa stranice postaje podrazumevani filter (`is_tax( 'zanimanje' ) ? array( get_queried_object()->slug ) : array()`), a naslov se podesi filterom `document_title_parts` („Poslovi: Konobar“).

**SEO** radi SEO dodatak (Yoast, Rank Math). Tema dodaje samo ono što dodatak ne zna: `noindex` za privatne ekrane i JobPosting (vidi Tezgarenje `inc/pretrazivaci.php`).

---

## 7. Uvoz podataka – uvek prati strukturu

Format uvoza se menja **zajedno** sa strukturom baze. Kad dodaš taksonomiju, odmah dopuni uvoz i primere.

- Redosled: **taksonomije → poslodavci/radnici → oglasi → prijave → ocene → poruke**.
- JSON počinje ključem `"taksonomije"`; CSV `0-taksonomije.csv` (kolone `taksonomija;naziv;slug;roditelj;grupe;opis`).
- Postojeći pojam (isti slug) se **preskače**, ne prepisuje.
- Svaki uvezeni zapis (post, pojam, korisnik, red u tabeli) dobija oznaku uvoza (`uvoz = uvoz-YYYYMMDD-HHMM`), pa se **ceo uvoz briše jednim klikom**.
- Vrednosti u podacima su **slugovi** pojmova; skripta za proveru pre uvoza: svaka vrednost postoji kao pojam → 0 nalaza.

---

## 8. Administracija

- Taksonomije se uređuju u meniju svog CPT-a (Radnici → Zanimanja).
- Admin stranica „Meta polja“: sva `register_meta` polja + tabela taksonomija (polje → taksonomija, broj pojmova, link za uređivanje).
- Kolone u listama postova prave `cpt-*.php` (`manage_{tip}_posts_columns`).

---

## 9. Bezbednost i pravila pristupa

- Uređivanje pojmova: `manage_options`; dodela pojmova: `edit_posts`.
- Forme: nonce + `current_user_can` + sanitizacija (`sanitize_text_field`, `sanitize_title` za slugove, `absint`).
- Iz forme se upisuju **samo postojeći** pojmovi.
- Zaštićeni podaci (telefon, cena) se proveravaju u jednoj funkciji (npr. `prj_vidi_kontakt()`), i ta pravila važe i za sortiranje (gost ne sortira po ceni koju ne vidi).

---

## 10. Promene baze na postojećem sajtu (migracije)

Svaka promena strukture je **jednokratni prelaz** vezan za opciju:

```php
add_action( 'init', function () {
	if ( get_option( 'prj_taksonomije_v1' ) ) {
		return;                                   // Već urađeno.
	}
	prj_tax_upisi_podrazumevano();               // Podrazumevani pojmovi.
	$broj = prj_tax_prenesi_iz_meta();           // Stare vrednosti → pojmovi.
	update_option( 'prj_taksonomije_v1', current_time( 'mysql' ) . ' · preneto ' . $broj );
	flush_rewrite_rules( false );                // Nove adrese.
}, 30 );
```

- Prenos ne sme da izgubi podatak: vrednost koje nema među pojmovima postaje nov pojam.
- Stari red se briše **tek posle** uspešnog upisa novog.
- **Pre prvog učitavanja na produkciji: rezervna kopija baze.**
- Verzija meta tabela: konstanta `PRJ_DB_VERZIJA` + opcija `prj_db_verzija`; `dbDelta` samo kad se razlikuju.

---

## 11. Kontrolna lista za nov projekt

Na početku:

- [ ] Popisan svaki podatak i razvrstan po tabeli iz odeljka 1 (CPT / taksonomija / meta / tabela / opcija).
- [ ] Nijedna lista izbora nije PHP niz (osim tehničkih).
- [ ] Liste su arhive CPT-a (`has_archive`), ne stranice sa kratkim kodom.
- [ ] Svaki javni CPT ima `single-*` i `archive-*`; svaka javna taksonomija `taxonomy-*`.
- [ ] Meta tabela po CPT-u + jedan API (`prj_meta…`) + `register_meta`.
- [ ] Taksonomije: `query_var => false`, `meta_box_cb => false`, capabilities kao u odeljku 5.
- [ ] Filteri preko `tax_query` (taksonomije) i meta uslova (ostalo), u **jednoj** `*_args()` funkciji po listi.
- [ ] Uvoz: taksonomije prve, oznaka uvoza, brisanje uvoza, primeri u `docs/primeri-uvoza/`.
- [ ] Jednokratne migracije sa opcijom + `flush_rewrite_rules` samo tada.
- [ ] Dokumentacija: `BAZA-PODATAKA.md`, `UVOZ-PODATAKA.md`, `DNEVNIK-RADA.md`.

Pre predaje:

- [ ] `php -l` za sve PHP fajlove, build stilova prolazi.
- [ ] Testiranje samo na izolovanim podacima (jedinstveni nazivi, posle obrisati).
- [ ] Administrator može da doda novo zanimanje bez programera i ono se odmah vidi u formi, filteru i na kartici.

---

## 12. Zamke na koje smo naleteli

| Zamka | Rešenje |
|---|---|
| Taksonomija `zanimanje` „pojede“ filter `?zanimanje[]=` u adresi arhive | `'query_var' => false` |
| WP_Query vraća stari rezultat posle upisa u sopstvenu meta tabelu | `wp_cache_set_posts_last_changed()` na meta akcijama i posle `wp_set_object_terms` |
| Uvoz doda pojam, a odmah posle toga lista izbora ga ne vidi | ključ `static` keša uključuje `did_action( 'created_term' )` itd. |
| Glavni upit stranice pojma radi nepotreban težak upit (ekran pravi svoj) | u `pre_get_posts`: `posts_per_page => 1`, `no_found_rows => true` |
| Redosled više vrednosti (npr. zanimanja) se promeni posle prelaska na taksonomiju | redosled prati redosled pojmova (`term_id`); napisati u dokumentaciji |
| Korisnik preko forme ubaci nepostojeću vrednost i napravi nov pojam | upisivati samo slugove koji već postoje (`get_term_by( 'slug', … )`) |
| `flush_rewrite_rules()` na svakom učitavanju usporava sajt | samo u jednokratnoj migraciji |
| Stara STRANICA i nova arhiva imaju istu adresu | stranica u nacrt (ne brisati), pa `flush_rewrite_rules` |
| Naslovna kao poseban ekran (prijavljeni dobijaju listu) – ne može da se uređuje | naslovna = obična stranica (Podešavanja → Čitanje), `front-page.php` prikazuje sadržaj stranice (`the_content()`) |
| Meni delom u kodu, delom u Izgled → Meniji | ceo meni iz Izgled → Meniji, dva nivoa (podstavke = padajući meni), ikonica preko CSS klase stavke |
| SVG otpremljen kroz Safe SVG izgubi senke i delove crteža | u SVG-u ne koristiti `<filter>`/`feDropShadow`; senka = providan oblik |
| Slike u sadržaju sa apsolutnom adresom puknu posle selidbe na domen | relativne adrese (`wp_make_link_relative`) i prilozi iz Medijateke sa ID-jem |

---

## 13. Gde je to urađeno u Tezgarenju (za uvid u pun kod)

- `inc/meta-tabele.php` – meta tabele i API (`smena_meta`, `smena_upit`) sa rutiranjem u taksonomije
- `inc/taksonomije.php` – registracija, podrazumevani pojmovi, liste izbora, migracija, term meta, stranice pojmova
- `inc/arhive.php` – arhive na starim adresama, glavni upit, filteri
- `inc/cpt-radnik.php`, `inc/cpt-oglas.php`, `inc/cpt-poslodavac.php` – CPT i upiti lista (`tax_query`)
- `inc/meta-polja.php` – `register_meta` i admin stranica
- `inc/uvoz.php` + `docs/primeri-uvoza/` – uvoz sa taksonomijama
- `single-*.php`, `archive-*.php`, `taxonomy-*.php`, `ekrani/` (kratki kodovi), `template-parts/`
- `inc/pretrazivaci.php` – noindex i JobPosting uz SEO dodatak
- `docs/BAZA-PODATAKA.md` – opis baze; `docs/DNEVNIK-RADA.md` Unosi 28–29 – tok prelaza
