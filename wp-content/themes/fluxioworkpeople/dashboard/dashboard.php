<?php
/**
 * Modul KONTROLNA TABLA (folder dashboard/):
 *
 *   dashboard/dashboard.php            – ovaj fajl: učitavanje, stranice, okvir oko ekrana, JS
 *   dashboard/inc/tabovi.php           – TABOVI po ulozi (bočni meni) – ovde se dodaju/menjaju stavke
 *   dashboard/inc/sacuvano.php         – sačuvani oglasi (radnik) i sačuvani radnici (poslodavac)
 *   dashboard/inc/obavestenja.php      – obaveštenja o novim oglasima (Job Alert) + imejl
 *   dashboard/inc/sabloni.php          – šabloni lokala: "Šta poneti" i "Dužnosti u smeni" (oglas i čet)
 *   dashboard/inc/pracenje.php         – praćenje lokala (radnik dobija imejl kad lokal objavi nov oglas)
 *   dashboard/inc/nalog.php            – podešavanja naloga (imejl, lozinka) i brisanje naloga
 *   dashboard/views/okvir.php          – bočni meni + gornja traka (oko svakog ekrana kontrolne table)
 *   dashboard/views/pregled.php        – Kontrolna tabla (statistike, sledeće smene, oglasi)
 *   dashboard/views/sacuvano.php       – Sačuvani oglasi / Sačuvani radnici
 *   dashboard/views/obavestenja.php    – Obaveštenja o poslovima
 *   dashboard/views/podesavanja.php    – Podešavanja naloga
 *   dashboard/views/obrisi-nalog.php   – Brisanje naloga
 *   dashboard/README.md                – dokumentacija
 *
 * Postojeći ekrani (profil, CV, poruke, moje smene, objavi smenu, pretplata…) se NE menjaju:
 * okvir kontrolne table se dodaje oko njih automatski (filter smena_ekran_html).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_DASH_DIR', SMENA_DIR . '/dashboard' );

foreach ( array( 'tabovi', 'sacuvano', 'obavestenja', 'pracenje', 'sabloni', 'nalog' ) as $smena_dash_deo ) {
	require_once SMENA_DASH_DIR . '/inc/' . $smena_dash_deo . '.php';
}

/**
 * Nove stranice (prave se kao i ostale stranice aplikacije – smena_app_pages).
 */
add_filter(
	'smena_app_pages',
	function ( $stranice ) {
		return array_merge(
			$stranice,
			array(
				'kontrolna-tabla' => array( 'Kontrolna tabla', 'smena_kontrolna_tabla' ),
				'sacuvano'        => array( 'Sačuvano', 'smena_sacuvano' ),
				'obavestenja'     => array( 'Obaveštenja o poslovima', 'smena_obavestenja' ),
				'podesavanja'     => array( 'Podešavanja naloga', 'smena_podesavanja' ),
				'obrisi-nalog'    => array( 'Obriši nalog', 'smena_obrisi_nalog' ),
			)
		);
	}
);

add_filter(
	'smena_shortcodes',
	function ( $kodovi ) {
		return array_merge(
			$kodovi,
			array(
				'smena_kontrolna_tabla' => 'dashboard/views/pregled',
				'smena_sacuvano'        => 'dashboard/views/sacuvano',
				'smena_obavestenja'     => 'dashboard/views/obavestenja',
				'smena_podesavanja'     => 'dashboard/views/podesavanja',
				'smena_obrisi_nalog'    => 'dashboard/views/obrisi-nalog',
			)
		);
	}
);

// Ekrani kontrolne table su samo za prijavljene i ne indeksiraju se.
// Izuzetak: Pretplata je i javni cenovnik (gost je vidi, Google je indeksira) – u kontrolnoj tabli je samo tab.
add_filter( 'smena_zasticene_stranice', fn( $s ) => array_merge( $s, array_diff( smena_dash_stranice(), smena_dash_javne_stranice() ) ) );
add_filter( 'smena_seo_noindex_stranice', fn( $s ) => array_merge( $s, array_diff( smena_dash_stranice(), smena_dash_javne_stranice() ) ) );

/**
 * Stranice iz menija kontrolne table koje su ujedno javne.
 */
function smena_dash_javne_stranice() {
	return array( 'pretplata', 'ocene' );
}

/**
 * Okvir kontrolne table oko ekrana (bočni meni + gornja traka).
 */
add_filter(
	'smena_ekran_html',
	function ( $html ) {
		if ( ! smena_dash_aktivna() ) {
			return $html;
		}
		return smena_view( 'dashboard/views/okvir', array( 'sadrzaj' => $html ) );
	}
);

add_filter(
	'body_class',
	function ( $klase ) {
		if ( smena_dash_aktivna() ) {
			$klase[] = 'smena-u-kontrolnoj-tabli';
		}
		return $klase;
	}
);
