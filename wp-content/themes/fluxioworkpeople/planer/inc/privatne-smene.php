<?php
/**
 * Planer – privatne smene (plaćena opcija "Privatni raspored" za radnika).
 *
 * Radnik upisuje smene koje NISU dogovorene preko Tezgarenja (drugi posao, stalni lokal…), pa:
 *   - dobija podsetnik veče pred smenu,
 *   - aplikacija ne dozvoljava da prihvati smenu na Tezgarenju koja se preklapa (preklapanje.php),
 *   - sve vidi u kalendaru "Moj raspored".
 *
 * Tabela wp_smena_privatne_smene: id | radnik_id | datum | od_min | do_min | naziv | napomena | podsetnik | kreirano
 * Vreme u minutima kao u dostupnosti (preko ponoći: do_min + 1440).
 *
 * Deo modula planer/ (vidi planer/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_privatne_tabela() {
	global $wpdb;
	return $wpdb->prefix . 'smena_privatne_smene';
}

/**
 * Napravi tabelu (poziva se pri nadogradnji baze).
 */
function smena_privatne_instaliraj() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = smena_privatne_tabela();
	dbDelta(
		"CREATE TABLE {$t} (
  id bigint(20) unsigned NOT NULL auto_increment,
  radnik_id bigint(20) unsigned NOT NULL default '0',
  datum date NOT NULL,
  od_min smallint(5) unsigned NOT NULL default '0',
  do_min smallint(5) unsigned NOT NULL default '0',
  naziv varchar(120) NOT NULL default '',
  napomena varchar(255) NOT NULL default '',
  podsetnik tinyint(1) unsigned NOT NULL default '0',
  kreirano datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY radnik_datum (radnik_id,datum),
  KEY datum (datum)
) {$wpdb->get_charset_collate()};"
	);
}
add_action( 'smena_db_instalacija', 'smena_privatne_instaliraj' );

/**
 * Privatne smene radnika u periodu: niz [ id, datum, od, do, od_min, do_min, naziv, napomena, vreme ].
 */
function smena_privatne_smene( $radnik_id, $od_datuma, $do_datuma ) {
	global $wpdb;
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( 'SELECT * FROM ' . smena_privatne_tabela() . ' WHERE radnik_id = %d AND datum BETWEEN %s AND %s ORDER BY datum, od_min', $radnik_id, $od_datuma, $do_datuma ), // phpcs:ignore WordPress.DB.PreparedSQL
		ARRAY_A
	);
	return array_map( 'smena_privatna_za_prikaz', $redovi ? $redovi : array() );
}

/**
 * Red iz tabele → podaci za prikaz.
 */
function smena_privatna_za_prikaz( $r ) {
	return array(
		'id'       => (int) $r['id'],
		'datum'    => $r['datum'],
		'od'       => smena_min_u_vreme( $r['od_min'] ),
		'do'       => smena_min_u_vreme( $r['do_min'] ),
		'od_min'   => (int) $r['od_min'],
		'do_min'   => (int) $r['do_min'],
		'naziv'    => $r['naziv'],
		'napomena' => $r['napomena'],
		'vreme'    => smena_dostupnost_tekst( $r['od_min'], $r['do_min'] ),
	);
}

/**
 * Dodaj privatnu smenu. Vraća [ 'id' => …, 'upozorenje' => tekst ili '' ] ili WP_Error.
 */
function smena_privatna_dodaj( $radnik_id, $datum, $od, $do, $naziv, $napomena = '' ) {
	global $wpdb;
	if ( ! smena_ima_raspored_plus( $radnik_id ) ) {
		return new WP_Error( 'smena_planer', 'Privatne smene su deo paketa „Privatni raspored".', array( 'status' => 402 ) );
	}
	$danas = current_time( 'Y-m-d' );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $datum ) || $datum < $danas || $datum > gmdate( 'Y-m-d', strtotime( $danas . ' +365 days' ) ) ) {
		return new WP_Error( 'smena_planer', 'Izaberi datum od danas do godinu dana unapred.', array( 'status' => 400 ) );
	}
	if ( null === smena_vreme_u_min( $od ) || null === smena_vreme_u_min( $do ) ) {
		return new WP_Error( 'smena_planer', 'Upiši vreme od i do (npr. 16:00 i 23:00).', array( 'status' => 400 ) );
	}
	$naziv = mb_substr( trim( sanitize_text_field( $naziv ) ), 0, 120 );
	if ( '' === $naziv ) {
		return new WP_Error( 'smena_planer', 'Upiši gde radiš (npr. naziv lokala).', array( 'status' => 400 ) );
	}
	$broj = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . smena_privatne_tabela() . ' WHERE radnik_id = %d AND datum >= %s', $radnik_id, $danas ) ); // phpcs:ignore WordPress.DB
	if ( $broj >= 200 ) {
		return new WP_Error( 'smena_planer', 'Dostignut je najveći broj upisanih smena (200).', array( 'status' => 400 ) );
	}
	list( $od_min, $do_min ) = smena_opseg_min( $od, $do );

	// Upozorenje (ne zabrana): preklapanje sa smenom dogovorenom na Tezgarenju ili drugom privatnom.
	$upozorenje = smena_planer_preklapanje( $radnik_id, $datum, $od_min, $do_min );

	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		smena_privatne_tabela(),
		array(
			'radnik_id' => (int) $radnik_id,
			'datum'     => $datum,
			'od_min'    => $od_min,
			'do_min'    => $do_min,
			'naziv'     => $naziv,
			'napomena'  => mb_substr( sanitize_text_field( $napomena ), 0, 255 ),
			'kreirano'  => current_time( 'mysql' ),
		)
	);
	do_action( 'smena_privatna_dodata', (int) $wpdb->insert_id, $radnik_id );
	return array( 'id' => (int) $wpdb->insert_id, 'upozorenje' => $upozorenje ? 'Pažnja: preklapa se sa – ' . $upozorenje . '.' : '' );
}

/**
 * Obriši privatnu smenu (samo svoju).
 */
function smena_privatna_obrisi( $radnik_id, $id ) {
	global $wpdb;
	return (bool) $wpdb->delete( smena_privatne_tabela(), array( 'id' => (int) $id, 'radnik_id' => (int) $radnik_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Brisanje radnika briše i njegove privatne smene.
 */
add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		if ( $post && 'radnik' === $post->post_type ) {
			global $wpdb;
			$wpdb->delete( smena_privatne_tabela(), array( 'radnik_id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	},
	10,
	2
);

/**
 * Zahtev za aktivaciju kad WooCommerce nije aktivan (administrator ručno upisuje "Privatni raspored aktivan do").
 */
function smena_handle_raspored_zahtev() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_raspored_zahtev' );
	if ( 'radnik' !== $role ) {
		smena_redirect( smena_page_url( 'raspored' ), 'nema_pristup' );
	}
	smena_update_meta( $profile_id, 'raspored_zahtev', '1' );
	smena_redirect( smena_page_url( 'raspored' ) . '#privatni-raspored', 'raspored_zahtev' );
}
add_action( 'admin_post_smena_raspored_zahtev', 'smena_handle_raspored_zahtev' );
