<?php
/**
 * Smena (fluxioworkpeople) – functions and definitions.
 *
 * Ovaj fajl samo učitava fajlove iz /inc i module. Svaka grupa funkcionalnosti
 * ima svoj fajl, da bi aplikacija bila laka za održavanje.
 *
 * ŠABLONI (klasična PHP tema, standardna WordPress hijerarhija):
 *  header.php, footer.php       – zaglavlje i podnožje (get_header() / get_footer())
 *  index.php, single.php, page.php, front-page.php, 404.php
 *  single-{tip}.php             – oglas, radnik, poslodavac, uputstvo: ceo HTML stranice je u fajlu
 *  archive-{tip}.php            – berza poslova, berza radnika, lokali
 *  taxonomy-{taksonomija}.php   – liste po zanimanju / tipu lokala / temi uputstva
 *  ekrani/{slug}.php            – ekrani naloga kao kratki kodovi: stranica /profil/ ima [smena_profil] u sadržaju
 *                                 (kao WooCommerce stranice); isto moje smene, objavi smenu, istorija, ocene, pretplata
 *  woocommerce/myaccount/form-login.php – prijava i registracija (stranice imaju [woocommerce_my_account])
 *  page-templates/              – šabloni stranica koji se biraju u editoru (Informativna, Tekstualna)
 *  template-parts/              – delovi koji se ponavljaju na 2+ mesta (kartica oglasa, filteri, paginacija…)
 *
 * FAJLOVI:
 *
 *  inc/kompatibilnost.php – zamena za PHP mbstring ako ga nema na serveru (učitava se prvi)
 *  inc/setup.php          – podrška teme, fontovi, CSS/JS, uloge korisnika, stranice
 *  inc/meta-tabele.php    – sopstvene meta tabele (wp_smena_*_meta) + funkcije za čitanje/upis/pretragu
 *  inc/taksonomije.php    – taksonomije (zanimanje, specijalnost, tip lokala, angažovanje, doba dana): pojmovi umesto meta vrednosti
 *  inc/info-stranice.php  – informativne SEO stranice (početna, kako funkcioniše…), meniji, kontakt forma
 *  inc/pretrazivaci.php   – noindex privatnih strana i profila radnika, mapa sajta, JobPosting (SEO radi SEO dodatak)
 *  inc/uvoz.php           – bulk uvoz podataka (CSV / JSON) za testiranje + admin stranica Alati → Smena uvoz
 *  inc/helpers.php        – liste opcija (zanimanja, tipovi lokala…), formatiranje, pomoćne funkcije
 *  inc/ui.php             – ikonice, navigacija, avatar, male forme za akcije
 *  inc/logo.php           – logo sajta (Izgled → Prilagodi → Identitet sajta), oštar na retina ekranima
 *  inc/dostupnost.php     – dostupnost radnika po datumu i satu (tabela wp_smena_dostupnost) + pretraga
 *  inc/arhive.php         – liste poslova, radnika i lokala kao ARHIVE tipova sadržaja (pre_get_posts, stare adrese)
 *  inc/filteri.php        – filteri lista i brza pretraga: višestruki izbor, datumi, zanimanja oglasa
 *  inc/istorija.php       – istorija naloga (šta se kada desilo) + izvoz podataka (CSV)
 *  planer/                – MODUL PLANER (raspored, kalendari, podsetnici, privatne smene) – vidi planer/planer.php
 *  inc/promo.php          – promo period (globalni i za nove korisnike), admin Smena → Promo period, vidžet
 *  inc/meta-polja.php     – register_meta() za sva meta polja (iz fields.php + interna) i pregled Tezgarenje → Meta polja
 *  inc/fields.php         – definicije polja + renderovanje/čuvanje (koristi se i u adminu i na frontendu)
 *  inc/cpt-radnik.php     – CPT "radnik" (dosije radnika)
 *  inc/cpt-poslodavac.php – CPT "poslodavac" (profil lokala)
 *  inc/cpt-oglas.php      – CPT "oglas" (smena koju objavljuje poslodavac)
 *  inc/cpt-prijava.php    – CPT "prijava" (prijava radnika ili poziv poslodavca + dogovor)
 *  inc/cpt-ocena.php      – CPT "ocena" + računanje proseka
 *  chat/                  – MODUL ČET (sve na jednom mestu: PHP, ekran, JS, dokumentacija) – vidi chat/chat.php
 *  cv/                    – MODUL CV (CV radnika: polja u cv/polja.php, tabela, forma, prikaz) – vidi cv/cv.php
 *  dashboard/             – MODUL KONTROLNA TABLA (tabovi po ulozi, sačuvano, obaveštenja o poslovima, nalog) – vidi dashboard/dashboard.php
 *  inc/penali.php         – penali i pouzdanost
 *  inc/pretplata.php      – pretplata poslodavca, oznaka "traži posao", pravila vidljivosti podataka
 *  inc/pretplata-mesecna.php – mesečna pretplata lokala: 30 + 2 dana, automatska obnova, imejlovi, dnevna provera
 *  inc/auth.php           – registracija, prijava, jedan uređaj po nalogu
 *  inc/forms.php          – obrada svih formi sa frontenda (admin-post.php)
 *  inc/shortcodes.php     – shortcode-ovi koji prikazuju ekrane iz /views
 *  inc/naplata-woocommerce.php – naplata preko WooCommerce-a (učitava se samo ako je plugin aktivan)
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_VERSION', '1.0.0' );
define( 'SMENA_NAZIV', 'Tezgarenje' );    // Naziv aplikacije (podnožje, imejlovi). Logo sajta: inc/logo.php.
define( 'SMENA_FIRMA', 'Fluxio Systems' ); // Firma koja realizuje aplikaciju (podnožje).
define( 'SMENA_DIR', get_template_directory() );
define( 'SMENA_URI', get_template_directory_uri() );

// Kompatibilnost sa serverom (npr. hosting bez PHP ekstenzije mbstring) – mora pre svega ostalog.
require_once SMENA_DIR . '/inc/kompatibilnost.php';

$smena_files = array(
	'setup',
	'meta-tabele',
	'taksonomije',
	'helpers',
	'ui',
	'logo',
	'fields',
	'meta-polja',
	'dostupnost',
	'filteri',
	'arhive',
	'cpt-radnik',
	'cpt-poslodavac',
	'cpt-oglas',
	'cpt-prijava',
	'cpt-ocena',
	'penali',
	'pretplata',
	'pretplata-mesecna',
	'promo',
	'auth',
	'forms',
	'istorija',
	'shortcodes',
	'info-stranice',
	'pretrazivaci',
	'uvoz',
);

foreach ( $smena_files as $smena_file ) {
	require_once SMENA_DIR . '/inc/' . $smena_file . '.php';
}

// Modul čet (folder chat/).
require_once SMENA_DIR . '/chat/chat.php';

// Modul planer (folder planer/): raspored, kalendari, podsetnici, privatne smene, preklapanje.
require_once SMENA_DIR . '/planer/planer.php';

// Modul CV (folder cv/): CV radnika – struktura polja, tabela wp_smena_cv, forma, prikaz na profilu.
require_once SMENA_DIR . '/cv/cv.php';

// Modul kontrolna tabla (folder dashboard/): bočni meni po ulozi, pregled, sačuvano, obaveštenja, nalog.
require_once SMENA_DIR . '/dashboard/dashboard.php';

// Modul IMEJLOVI: spisak svih imejlova, slanje u brend šablonu, Tezgarenje → Imejlovi; način slanja = SMTP dodatak (mejlovi/README.md).
require_once SMENA_DIR . '/mejlovi/mejlovi.php';

// Modul WHATSAPP: obaveštenje o novoj poruci u četu i na WhatsApp (Meta Cloud API) – whatsapp/README.md.
require_once SMENA_DIR . '/whatsapp/whatsapp.php';

// Modul POMOĆ: baza znanja (uputstva) + dugme „Kako?“ sa iskačućim uputstvom pored akcija – pomoc/README.md.
require_once SMENA_DIR . '/pomoc/pomoc.php';

// Modul PRAVNO: zakonske stranice (uslovi, privatnost, kolačići, plaćanje, podaci o firmi) + saglasnost za promotivne imejlove – pravno/README.md.
require_once SMENA_DIR . '/pravno/pravno.php';

// Modul AKTIVNOSTI: Tezgarenje → Prijave i pozivi – pregled svih prijava i poziva i upravljanje od strane administratora – aktivnosti/README.md.
require_once SMENA_DIR . '/aktivnosti/aktivnosti.php';

// Modul STANJE SISTEMA: provera servera (imejl, cron, PHP…) + obaveštenje u administraciji – sistem/sistem.php.
require_once SMENA_DIR . '/sistem/sistem.php';

// Naplata: samo ako je WooCommerce aktivan. Bez njega radi ručni "zahtev za pretplatu".
if ( smena_woo_aktivan() ) {
	require_once SMENA_DIR . '/inc/naplata-woocommerce.php';
}
