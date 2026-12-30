<?php
/**
 * Modul AKTIVNOSTI (folder aktivnosti/): pregled i upravljanje svim prijavama i pozivima u administraciji.
 *
 *   aktivnosti/aktivnosti.php       – ovaj fajl: učitavanje, meni, preusmeravanje sa starog ekrana CPT-a "prijava"
 *   aktivnosti/inc/upit.php         – lista sa filterima, brojači po statusu, poslednje promene
 *   aktivnosti/inc/upravljanje.php  – promena statusa od strane administratora (penali, završene smene, obaveštenja, zapis)
 *   aktivnosti/views/lista.php      – Tezgarenje → Prijave i pozivi (tabela)
 *   aktivnosti/views/detalji.php    – jedna prijava/poziv: podaci, tok događaja, razgovor, upravljanje
 *   aktivnosti/views/vidzet.php     – vidžet na Početnoj strani administracije
 *   aktivnosti/README.md            – dokumentacija
 *
 * Podaci su postojeći CPT "prijava" (inc/cpt-prijava.php); modul ne pravi nove tabele.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'upit', 'upravljanje' ) as $smena_akt_deo ) {
	require_once SMENA_DIR . '/aktivnosti/inc/' . $smena_akt_deo . '.php';
}

/**
 * Adresa ekrana (lista ili detalji jedne prijave).
 */
function smena_akt_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=smena-aktivnosti' ) );
}

/**
 * Meni: Tezgarenje → Prijave i pozivi (broj = prijave koje čekaju odgovor ili su u dogovoru).
 */
add_action(
	'admin_menu',
	function () {
		$broj   = smena_akt_broj_po_statusu();
		$otvori = (int) ( $broj['ceka'] ?? 0 ) + (int) ( $broj['dogovor'] ?? 0 );
		add_submenu_page(
			'smena-promo',
			'Prijave i pozivi',
			'Prijave i pozivi' . ( $otvori ? ' <span class="awaiting-mod">' . (int) $otvori . '</span>' : '' ),
			'manage_options',
			'smena-aktivnosti',
			function () {
				$id = isset( $_GET['prijava'] ) ? absint( $_GET['prijava'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
				if ( $id && 'prijava' === get_post_type( $id ) ) {
					require SMENA_DIR . '/aktivnosti/views/detalji.php';
				} else {
					require SMENA_DIR . '/aktivnosti/views/lista.php';
				}
			},
			1 // Odmah ispod „Promo period“.
		);
	},
	20
);

/**
 * Stari ekran CPT-a (Prijave i pozivi u levom meniju i „Uredi prijavu“) → novi pregled.
 * CPT ostaje (show_ui), ali bez stavke u meniju – sve ide kroz Tezgarenje → Prijave i pozivi.
 */
add_filter(
	'register_post_type_args',
	function ( $args, $tip ) {
		if ( 'prijava' === $tip ) {
			$args['show_in_menu'] = false;
		}
		return $args;
	},
	10,
	2
);
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( 'edit.php' === $pagenow && isset( $_GET['post_type'] ) && 'prijava' === $_GET['post_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( smena_akt_url() );
			exit;
		}
		if ( 'post.php' === $pagenow && isset( $_GET['post'], $_GET['action'] ) && 'edit' === $_GET['action'] && 'prijava' === get_post_type( absint( $_GET['post'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( smena_akt_url( array( 'prijava' => absint( $_GET['post'] ) ) ) );
			exit;
		}
	}
);

/**
 * Vidžet na Početnoj strani administracije: brojači i poslednje promene.
 */
add_action(
	'wp_dashboard_setup',
	function () {
		if ( current_user_can( 'manage_options' ) ) {
			wp_add_dashboard_widget(
				'smena_aktivnosti',
				'Tezgarenje – prijave i pozivi',
				function () {
					require SMENA_DIR . '/aktivnosti/views/vidzet.php';
				}
			);
		}
	}
);
