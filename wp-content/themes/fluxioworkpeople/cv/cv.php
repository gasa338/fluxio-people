<?php
/**
 * Modul CV – biografija radnika (folder cv/):
 *
 *   cv/cv.php              – ovaj fajl: učitavanje delova, JS
 *   cv/polja.php           – STRUKTURA POLJA (sekcije, polja, veza sa profilom) + podrazumevane liste
 *   cv/inc/baza.php        – tabela wp_smena_cv, čitanje, čišćenje i čuvanje
 *   cv/inc/forma.php       – iscrtavanje forme iz strukture + obrada slanja (admin-post: smena_cv)
 *   cv/inc/prikaz.php      – kratak pregled za profil i pomoćne funkcije za prikaz
 *   cv/inc/pdf.php         – preuzimanje u PDF-u (paket 99 RSD preko WooCommerce-a), šabloni, Dompdf
 *   cv/sabloni/*.php       – HTML šabloni za PDF (klasični, moderni, minimalni, topli)
 *   cv/vendor/             – biblioteka Dompdf (composer, cv/composer.json)
 *   cv/inc/admin.php       – admin: Smena → CV liste (stručne, meke veštine, sertifikati)
 *   cv/views/forma.php     – ekran "Moj CV" (/cv/)
 *   cv/views/pregled.php   – ceo CV (u iskačućem prozoru na profilu radnika)
 *   cv/views/sazetak.php   – kartica sa osnovnim podacima iz CV-a na profilu radnika
 *   cv/assets/cv.js        – dodavanje/uklanjanje redova (radna mesta, škole, jezici), otvaranje prozora
 *   cv/README.md           – dokumentacija
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_CV_DIR', SMENA_DIR . '/cv' );
define( 'SMENA_CV_URI', SMENA_URI . '/cv' );

require_once SMENA_CV_DIR . '/polja.php';
foreach ( array( 'baza', 'forma', 'prikaz', 'pdf', 'admin' ) as $smena_cv_deo ) {
	require_once SMENA_CV_DIR . '/inc/' . $smena_cv_deo . '.php';
}

/**
 * Poruke posle čuvanja.
 */
add_filter(
	'smena_messages',
	function ( $poruke ) {
		$poruke['cv_sacuvan']    = array( 'ok', 'CV je sačuvan. Poslodavci ga vide na tvom profilu.' );
		$poruke['cv_pdf_plati']  = array( 'error', 'Za preuzimanje PDF-a potrebna je uplata.' );
		$poruke['cv_pdf_prazno'] = array( 'error', 'Popuni bar sažetak ili jedno radno mesto pa preuzmi PDF.' );
		$poruke['cv_pdf_cekaj']  = array( 'error', 'Previše preuzimanja u kratkom roku. Pokušaj ponovo za sat vremena.' );
		return $poruke;
	}
);

/**
 * JS na ekranu "Moj CV" i na profilu radnika.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_page( 'cv' ) && ! is_singular( 'radnik' ) ) {
			return;
		}
		wp_enqueue_script( 'smena-cv', SMENA_CV_URI . '/assets/cv.js', array(), filemtime( SMENA_CV_DIR . '/assets/cv.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);
