<?php
/**
 * Istorija naloga – šta se kada desilo (za radnika i za lokal), na stranici "Istorija i podaci".
 *
 * Tabela wp_smena_istorija: id | profil_id | tip | tekst | objekat_id | kreirano
 * Događaji se upisuju automatski (kuke):
 *   - prijava/poziv: poslata, dogovor, PRIHVAĆENA (kada i po kojoj ceni), odbijena, povučena, otkazana, završena, nedolazak
 *   - predlog nove cene u četu
 *   - ocena data / dobijena
 *   - pretplata, oznaka, privatni raspored aktivirani
 *   - podsetnik pred smenu, napravljen nalog
 *
 * Izvoz: CSV (istorija + dogovorene smene) – korisnik preuzima svoje podatke.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_istorija_tabela() {
	global $wpdb;
	return $wpdb->prefix . 'smena_istorija';
}

/**
 * Tabela + popuna istorije za postojeće prijave (pri nadogradnji baze).
 */
function smena_istorija_instaliraj() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = smena_istorija_tabela();
	dbDelta(
		"CREATE TABLE {$t} (
  id bigint(20) unsigned NOT NULL auto_increment,
  profil_id bigint(20) unsigned NOT NULL default '0',
  tip varchar(30) NOT NULL default '',
  tekst text NOT NULL,
  objekat_id bigint(20) unsigned NOT NULL default '0',
  kreirano datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY profil (profil_id,kreirano)
) {$wpdb->get_charset_collate()};"
	);
	// Postojeće prijave: upiši njihovo trenutno stanje (sa datumom prijave), da istorija ne bude prazna.
	foreach ( get_posts( array( 'post_type' => 'prijava', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $prijava ) {
		smena_istorija_prijava( $prijava, get_post_field( 'post_date', $prijava ) );
	}
}
add_action( 'smena_db_instalacija', 'smena_istorija_instaliraj' );

/**
 * Upiši događaj.
 */
function smena_istorija_dodaj( $profil_id, $tip, $tekst, $objekat_id = 0, $kada = '' ) {
	global $wpdb;
	if ( ! $profil_id ) {
		return;
	}
	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		smena_istorija_tabela(),
		array(
			'profil_id'  => (int) $profil_id,
			'tip'        => sanitize_key( $tip ),
			'tekst'      => wp_strip_all_tags( (string) $tekst ),
			'objekat_id' => (int) $objekat_id,
			'kreirano'   => $kada ? $kada : current_time( 'mysql' ),
		)
	);
}

/**
 * Istorija profila, najnovije prvo.
 */
function smena_istorija( $profil_id, $broj = 50, $od = 0 ) {
	global $wpdb;
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB
		$wpdb->prepare( 'SELECT * FROM ' . smena_istorija_tabela() . ' WHERE profil_id = %d ORDER BY kreirano DESC, id DESC LIMIT %d OFFSET %d', $profil_id, $broj, $od ), // phpcs:ignore WordPress.DB.PreparedSQL
		ARRAY_A
	);
	return $redovi ? $redovi : array();
}

/* -------------------------------------------------------------------------
 * Događaji
 * ---------------------------------------------------------------------- */

/**
 * Prijava: upiši promenu statusa (jednom po statusu) za radnika i za lokal.
 */
function smena_istorija_prijava( $prijava, $kada = '' ) {
	$status = (string) smena_meta( $prijava, 'status' );
	$radnik = (int) smena_meta( $prijava, 'radnik_id' );
	$lokal  = (int) smena_meta( $prijava, 'poslodavac_id' );
	$oglas  = (int) smena_meta( $prijava, 'oglas_id' );
	if ( ! $status || ! $radnik || ! $lokal || ! $oglas || smena_meta( $prijava, 'istorija_status' ) === $status ) {
		return;
	}
	smena_update_meta( $prijava, 'istorija_status', $status );

	$smena  = '„' . get_the_title( $oglas ) . '" (' . smena_datum_kratko( smena_meta( $oglas, 'datum' ) ) . ', ' . explode( ' · ', smena_vreme( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) ) )[0] . ')';
	$r_ime  = get_the_title( $radnik );
	$l_ime  = get_the_title( $lokal );
	$poziv  = 'poziv' === smena_meta( $prijava, 'tip' );
	$cena   = smena_rsd( smena_prijava_cena( $prijava ) );
	$tekst  = array(
		'ceka'       => array( $poziv ? $l_ime . ' te je pozvao na smenu ' . $smena : 'Poslao si prijavu za smenu ' . $smena . ' – ' . $l_ime, $poziv ? 'Pozvao si radnika ' . $r_ime . ' na smenu ' . $smena : $r_ime . ' se prijavio za smenu ' . $smena ),
		'dogovor'    => array( 'Dogovor u toku sa ' . $l_ime . ' za smenu ' . $smena, 'Dogovor u toku sa radnikom ' . $r_ime . ' za smenu ' . $smena ),
		'potvrdjena' => array( 'PRIHVAĆENA smena ' . $smena . ' – ' . $l_ime . ', cena ' . $cena, 'PRIHVAĆEN radnik ' . $r_ime . ' za smenu ' . $smena . ', cena ' . $cena ),
		'odbijena'   => array( 'Ponuda za smenu ' . $smena . ' je odbijena', 'Ponuda radniku ' . $r_ime . ' za smenu ' . $smena . ' je odbijena' ),
		'povucena'   => array( 'Ponuda za smenu ' . $smena . ' je povučena', 'Ponuda radniku ' . $r_ime . ' za smenu ' . $smena . ' je povučena' ),
		'otkazana'   => array( 'Otkazana smena ' . $smena . ' (otkazao: ' . smena_meta( $prijava, 'otkazao' ) . ')', 'Otkazana smena ' . $smena . ' sa radnikom ' . $r_ime . ' (otkazao: ' . smena_meta( $prijava, 'otkazao' ) . ')' ),
		'zavrsena'   => array( 'Završena smena ' . $smena . ' – ' . $l_ime, 'Završena smena ' . $smena . ' – radnik ' . $r_ime ),
		'nedolazak'  => array( 'Evidentiran nedolazak na smenu ' . $smena, 'Evidentiran nedolazak radnika ' . $r_ime . ' na smenu ' . $smena ),
	);
	if ( isset( $tekst[ $status ] ) ) {
		smena_istorija_dodaj( $radnik, 'prijava_' . $status, $tekst[ $status ][0], $prijava, $kada );
		smena_istorija_dodaj( $lokal, 'prijava_' . $status, $tekst[ $status ][1], $prijava, $kada );
	}
}
foreach ( array( 'added_prijava_meta', 'updated_prijava_meta' ) as $smena_hook ) {
	add_action(
		$smena_hook,
		function ( $meta_id, $prijava, $kljuc ) {
			if ( in_array( $kljuc, array( 'status', 'poslodavac_id' ), true ) ) {
				smena_istorija_prijava( $prijava );
			}
		},
		20,
		3
	);
}

/**
 * Predlog nove cene u četu.
 */
add_action(
	'smena_chat_poruka',
	function ( $poruka_id, $razgovor_id, $od, $tip ) {
		if ( 'cena' !== $tip ) {
			return;
		}
		$r = smena_chat_razgovor_po_id( $razgovor_id );
		global $wpdb;
		$tekst = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT tekst FROM ' . smena_chat_tabela_poruke() . ' WHERE id = %d', $poruka_id ) ); // phpcs:ignore WordPress.DB
		foreach ( array( 'radnik_id', 'poslodavac_id' ) as $k ) {
			smena_istorija_dodaj( (int) $r[ $k ], 'cena', $tekst . ' (smena „' . get_the_title( (int) $r['oglas_id'] ) . '")', (int) $r['oglas_id'] );
		}
	},
	10,
	4
);

/**
 * Ocena: data (od) i dobijena (za).
 */
add_action(
	'added_ocena_meta',
	function ( $meta_id, $ocena_id, $kljuc, $vrednost ) {
		if ( 'ocena' !== $kljuc ) {
			return;
		}
		$od = (int) smena_meta( $ocena_id, 'od_id' );
		$za = (int) smena_meta( $ocena_id, 'za_id' );
		smena_istorija_dodaj( $od, 'ocena_data', 'Ocenio si ' . get_the_title( $za ) . ' ocenom ' . (int) $vrednost . '/5', $ocena_id );
		smena_istorija_dodaj( $za, 'ocena_dobijena', 'Dobio si ocenu ' . (int) $vrednost . '/5 od ' . get_the_title( $od ), $ocena_id );
	},
	10,
	4
);

add_action( 'smena_pretplata_aktivirana', fn( $id, $do ) => smena_istorija_dodaj( $id, 'pretplata', ( 'promo' === smena_meta( $id, 'pretplata_izvor' ) ? 'Probni period' : 'Pretplata' ) . ' aktivna do ' . smena_datum_dugo( $do ) ), 10, 2 );
add_action( 'smena_oznaka_aktivirana', fn( $id, $do ) => smena_istorija_dodaj( $id, 'oznaka', 'Oznaka „traži posao" aktivna do ' . smena_datum_dugo( $do ) ), 10, 2 );
add_action( 'smena_raspored_aktiviran', fn( $id, $do ) => smena_istorija_dodaj( $id, 'raspored', 'Privatni raspored aktivan do ' . smena_datum_dugo( $do ) ), 10, 2 );
add_action( 'smena_registrovan', fn( $user_id, $profil_id ) => smena_istorija_dodaj( $profil_id, 'nalog', 'Napravljen nalog na Tezgarenju' ), 5, 2 );

/* -------------------------------------------------------------------------
 * Izvoz podataka (CSV)
 * ---------------------------------------------------------------------- */

/**
 * Preuzmi svoje podatke: istorija + dogovorene smene, CSV (Excel, ";" i UTF-8 BOM).
 */
function smena_handle_izvoz() {
	list( $profil, $role ) = smena_form_guard( 'smena_izvoz' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=smena-moji-podaci-' . current_time( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$csv = function ( $red ) use ( $out ) {
		// Zaštita od formula u Excelu (=, +, -, @ na početku ćelije).
		$red = array_map( fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v, $red );
		fputcsv( $out, $red, ';', '"', '\\' );
	};
	$csv( array( 'Profil', get_the_title( $profil ), 'Uloga', $role, 'Izvezeno', current_time( 'mysql' ) ) );
	$csv( array() );
	$csv( array( 'ISTORIJA' ) );
	$csv( array( 'Vreme', 'Događaj', 'Opis' ) );
	foreach ( smena_istorija( $profil, 5000 ) as $d ) {
		$csv( array( $d['kreirano'], $d['tip'], $d['tekst'] ) );
	}
	$csv( array() );
	$csv( array( 'DOGOVORENE SMENE' ) );
	$csv( array( 'Datum', 'Od', 'Do', 'Smena', 'radnik' === $role ? 'Lokal' : 'Radnik', 'Cena (RSD)', 'Status' ) );
	foreach ( smena_get_prijave( array( $role . '_id' => $profil, 'status' => array( 'potvrdjena', 'zavrsena', 'otkazana', 'nedolazak' ) ) ) as $prijava ) {
		$oglas = (int) smena_meta( $prijava, 'oglas_id' );
		$csv(
			array(
				smena_meta( $oglas, 'datum' ),
				smena_meta( $oglas, 'vreme_od' ),
				smena_meta( $oglas, 'vreme_do' ),
				get_the_title( $oglas ),
				get_the_title( (int) smena_meta( $prijava, 'radnik' === $role ? 'poslodavac_id' : 'radnik_id' ) ),
				smena_prijava_cena( $prijava ),
				smena_label( smena_prijava_statusi(), smena_meta( $prijava, 'status' ) ),
			)
		);
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
add_action( 'admin_post_smena_izvoz', 'smena_handle_izvoz' );

/**
 * Brisanje profila briše i njegovu istoriju.
 */
add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		if ( $post && in_array( $post->post_type, array( 'radnik', 'poslodavac' ), true ) ) {
			global $wpdb;
			$wpdb->delete( smena_istorija_tabela(), array( 'profil_id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	},
	10,
	2
);
