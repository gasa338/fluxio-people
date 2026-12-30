<?php
/**
 * Upiti za pregled prijava i poziva: filteri, lista, brojači, poslednje promene, tok događaja.
 *
 * Deo modula aktivnosti/ (vidi aktivnosti/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Boje statusa (pozadina, tekst) za oznake u administraciji.
 */
function smena_akt_boje() {
	return array(
		'ceka'       => array( '#fff4d6', '#7a5500' ),
		'dogovor'    => array( '#e3edff', '#1d4ed8' ),
		'potvrdjena' => array( '#dcf5e6', '#14713d' ),
		'zavrsena'   => array( '#e8e8ef', '#33334d' ),
		'odbijena'   => array( '#f3f3f3', '#666' ),
		'povucena'   => array( '#f3f3f3', '#666' ),
		'otkazana'   => array( '#fde5e1', '#b0301c' ),
		'nedolazak'  => array( '#fde5e1', '#b0301c' ),
	);
}

/**
 * Oznaka statusa (HTML).
 */
function smena_akt_oznaka( $status ) {
	$boje  = smena_akt_boje();
	$boja  = isset( $boje[ $status ] ) ? $boje[ $status ] : array( '#eee', '#333' );
	$naziv = smena_label( smena_prijava_statusi(), $status );
	return '<span class="smena-akt-oznaka" style="background:' . esc_attr( $boja[0] ) . ';color:' . esc_attr( $boja[1] ) . '">' . esc_html( $naziv ? $naziv : $status ) . '</span>';
}

/**
 * Broj prijava po statusu: [ 'ceka' => 12, … ].
 */
function smena_akt_broj_po_statusu() {
	static $broj = null;
	if ( null !== $broj ) {
		return $broj;
	}
	global $wpdb;
	$t     = $wpdb->prefix . 'smena_prijava_meta';
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB
		"SELECT m.meta_value AS s, COUNT(*) AS n FROM {$t} m INNER JOIN {$wpdb->posts} p ON p.ID = m.prijava_id AND p.post_type = 'prijava' AND p.post_status = 'publish' WHERE m.meta_key = 'status' GROUP BY m.meta_value", // phpcs:ignore WordPress.DB.PreparedSQL
		ARRAY_A
	);
	$broj = array();
	foreach ( (array) $redovi as $r ) {
		$broj[ $r['s'] ] = (int) $r['n'];
	}
	return $broj;
}

/**
 * Filteri iz adrese: status, tip, s (pretraga), od / do (datum smene), str (strana).
 */
function smena_akt_filteri() {
	// phpcs:disable WordPress.Security.NonceVerification
	$f = array(
		'status' => isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '',
		'tip'    => isset( $_GET['tip'] ) ? sanitize_key( $_GET['tip'] ) : '',
		's'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
		'od'     => isset( $_GET['od'] ) ? sanitize_text_field( wp_unslash( $_GET['od'] ) ) : '',
		'do'     => isset( $_GET['do'] ) ? sanitize_text_field( wp_unslash( $_GET['do'] ) ) : '',
		'str'    => isset( $_GET['str'] ) ? max( 1, absint( $_GET['str'] ) ) : 1,
	);
	// phpcs:enable
	if ( ! isset( smena_prijava_statusi()[ $f['status'] ] ) ) {
		$f['status'] = '';
	}
	if ( ! in_array( $f['tip'], array( 'prijava', 'poziv' ), true ) ) {
		$f['tip'] = '';
	}
	foreach ( array( 'od', 'do' ) as $k ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f[ $k ] ) ) {
			$f[ $k ] = '';
		}
	}
	return $f;
}

/**
 * Lista prijava i poziva po filterima (WP_Query, 30 po strani, najnovije prvo).
 */
function smena_akt_upit( $f ) {
	$meta = array( 'relation' => 'AND' );
	if ( $f['status'] ) {
		$meta[] = array( 'key' => 'status', 'value' => $f['status'] );
	}
	if ( $f['tip'] ) {
		$meta[] = array( 'key' => 'tip', 'value' => $f['tip'] );
	}

	$samo = null; // null = bez ograničenja; niz = samo ovi ID-jevi prijava.

	// Datum smene (od / do): prvo oglasi u tom periodu, pa prijave za te oglase.
	if ( $f['od'] || $f['do'] ) {
		$oglasi = smena_upit_ids(
			array(
				'post_type'   => 'oglas',
				'post_status' => 'any',
				'meta'        => array(
					array(
						'key'     => 'datum',
						'value'   => array( $f['od'] ? $f['od'] : '0000-01-01', $f['do'] ? $f['do'] : '9999-12-31' ),
						'compare' => 'BETWEEN',
						'type'    => 'DATE',
					),
				),
			)
		);
		$meta[] = array( 'key' => 'oglas_id', 'value' => $oglasi ? $oglasi : array( 0 ), 'compare' => 'IN' );
	}

	// Pretraga: ime radnika, naziv lokala ili naziv oglasa.
	if ( '' !== $f['s'] ) {
		global $wpdb;
		$like     = '%' . $wpdb->esc_like( $f['s'] ) . '%';
		$profili  = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('radnik','poslodavac','oglas') AND post_title LIKE %s", $like ) ) ); // phpcs:ignore WordPress.DB
		$samo     = array();
		if ( $profili ) {
			foreach ( array( 'radnik_id', 'poslodavac_id', 'oglas_id' ) as $kljuc ) {
				$samo = array_merge( $samo, smena_upit_ids( array( 'post_type' => 'prijava', 'post_status' => 'publish', 'meta' => array( array( 'key' => $kljuc, 'value' => $profili, 'compare' => 'IN' ) ) ) ) );
			}
		}
		if ( ctype_digit( $f['s'] ) && 'prijava' === get_post_type( (int) $f['s'] ) ) {
			$samo[] = (int) $f['s']; // Pretraga po broju (ID) prijave.
		}
		$samo = $samo ? array_values( array_unique( $samo ) ) : array( 0 );
	}

	$args = array(
		'post_type'      => 'prijava',
		'post_status'    => 'publish',
		'posts_per_page' => 30,
		'paged'          => $f['str'],
		'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'meta'           => $meta,
	);
	if ( null !== $samo ) {
		$args['post__in'] = $samo;
	}
	return smena_upit( $args );
}

/**
 * Poslednja promena (iz istorije) za više prijava: [ prijava_id => 'Y-m-d H:i:s' ].
 */
function smena_akt_poslednje_promene( $ids ) {
	$ids = array_filter( array_map( 'intval', (array) $ids ) );
	if ( ! $ids ) {
		return array();
	}
	global $wpdb;
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB
		'SELECT objekat_id, MAX(kreirano) AS kada FROM ' . smena_istorija_tabela() . " WHERE tip LIKE 'prijava\\_%' AND objekat_id IN (" . implode( ',', $ids ) . ') GROUP BY objekat_id', // phpcs:ignore WordPress.DB.PreparedSQL
		ARRAY_A
	);
	$out = array();
	foreach ( (array) $redovi as $r ) {
		$out[ (int) $r['objekat_id'] ] = $r['kada'];
	}
	return $out;
}

/**
 * Tok događaja jedne prijave (najstarije prvo): zapisi iz istorije (strana lokala – da se ne dupliraju)
 * i izmene administratora. Svaki red: [ 'kada', 'tekst', 'admin' (bool) ].
 */
function smena_akt_tok( $prijava_id ) {
	global $wpdb;
	$lokal  = (int) smena_meta( $prijava_id, 'poslodavac_id' );
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB
		$wpdb->prepare( 'SELECT tip, tekst, kreirano FROM ' . smena_istorija_tabela() . " WHERE objekat_id = %d AND profil_id = %d AND tip LIKE 'prijava\\_%%' ORDER BY kreirano ASC, id ASC", $prijava_id, $lokal ), // phpcs:ignore WordPress.DB.PreparedSQL
		ARRAY_A
	);
	$tok = array();
	foreach ( (array) $redovi as $r ) {
		$tok[] = array( 'kada' => $r['kreirano'], 'tekst' => $r['tekst'], 'admin' => false );
	}
	foreach ( smena_akt_admin_izmene( $prijava_id ) as $iz ) {
		$tekst = 'Administrator (' . $iz['ko'] . '): ' . smena_label( smena_prijava_statusi(), $iz['bilo'] ) . ' → ' . smena_label( smena_prijava_statusi(), $iz['sada'] );
		if ( $iz['penal'] ) {
			$tekst .= ' · ' . $iz['penal'];
		}
		$tekst .= ' · Razlog: ' . $iz['razlog'];
		$tok[]  = array( 'kada' => $iz['kada'], 'tekst' => $tekst, 'admin' => true );
	}
	// Po vremenu; u istoj sekundi prvo izmena administratora, pa njena posledica (promena statusa iz istorije).
	usort( $tok, fn( $a, $b ) => strcmp( $a['kada'], $b['kada'] ) ?: ( (int) $b['admin'] - (int) $a['admin'] ) );
	return $tok;
}

/**
 * Poslednje promene na svim prijavama (za vidžet): [ [ 'prijava', 'status', 'kada' ], … ].
 */
function smena_akt_poslednje( $broj = 8 ) {
	global $wpdb;
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB
		$wpdb->prepare(
			'SELECT i.objekat_id, i.tip, i.kreirano FROM ' . smena_istorija_tabela() . " i INNER JOIN {$wpdb->posts} p ON p.ID = i.profil_id AND p.post_type = 'poslodavac' WHERE i.tip LIKE 'prijava\\_%%' ORDER BY i.kreirano DESC, i.id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL
			$broj
		),
		ARRAY_A
	);
	$out = array();
	foreach ( (array) $redovi as $r ) {
		if ( 'prijava' === get_post_type( (int) $r['objekat_id'] ) ) {
			$out[] = array( 'prijava' => (int) $r['objekat_id'], 'status' => substr( $r['tip'], 8 ), 'kada' => $r['kreirano'] );
		}
	}
	return $out;
}
