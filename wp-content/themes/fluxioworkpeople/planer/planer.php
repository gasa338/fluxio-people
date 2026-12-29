<?php
/**
 * Modul PLANER – raspored, kalendari, podsetnici, privatne smene, zaštita od preklapanja (folder planer/):
 *
 *   planer/planer.php               – ovaj fajl: podešavanja, učitavanje delova, JS
 *   planer/inc/raspored.php         – "Moj raspored": dogovorene smene, evidencija, zarada
 *   planer/inc/kalendar.php         – podaci za kalendar radnika i lokala
 *   planer/inc/privatne-smene.php   – privatne smene (plaćeni "Privatni raspored"), tabela wp_smena_privatne_smene
 *   planer/inc/preklapanje.php      – zabrana prihvatanja smene koja se preklapa
 *   planer/inc/podsetnici.php       – imejl veče pred smenu + traka u aplikaciji
 *   planer/inc/rest.php             – REST API za iskačući prozor (/wp-json/smena/v1/planer)
 *   planer/views/raspored.php       – ekran "Moj raspored" (radnik)
 *   planer/views/partials/kalendar-lokal.php – kalendar smena za lokal (Moje smene)
 *   planer/assets/planer.js         – kalendar + iskačući prozori
 *   planer/README.md                – dokumentacija
 *
 * Modul je pripremljen da se kasnije poveže sa posebnim alatom (planerom): sve ide kroz funkcije i REST.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_PLANER_DIR', SMENA_DIR . '/planer' );
define( 'SMENA_PLANER_URI', SMENA_URI . '/planer' );
define( 'SMENA_PODSETNIK_SAT', 18 ); // Od koliko sati se šalje podsetnik za sutrašnje smene.

foreach ( array( 'raspored', 'kalendar', 'privatne-smene', 'preklapanje', 'podsetnici', 'rest' ) as $smena_planer_deo ) {
	require_once SMENA_PLANER_DIR . '/inc/' . $smena_planer_deo . '.php';
}

/**
 * JS kalendara na stranicama Moj raspored (radnik) i Moje smene (lokal).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_user_logged_in() || ! is_page( array( 'raspored', 'moje-smene' ) ) ) {
			return;
		}
		wp_enqueue_script( 'smena-planer', SMENA_PLANER_URI . '/assets/planer.js', array(), filemtime( SMENA_PLANER_DIR . '/assets/planer.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'smena-planer',
			'smenaPlaner',
			array(
				'api'   => esc_url_raw( rest_url( 'smena/v1/planer' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			)
		);
	}
);
