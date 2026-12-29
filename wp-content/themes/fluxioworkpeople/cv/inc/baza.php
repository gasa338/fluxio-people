<?php
/**
 * CV – baza i čuvanje.
 *
 * Tabela wp_smena_cv (ključ/vrednost, kao postmeta – novo polje ne menja bazu):
 *   id | radnik_id | kljuc | vrednost | azurirano     UNIQUE (radnik_id, kljuc)
 * Nizovi (izbori, ponavljanja) se čuvaju kao JSON.
 *
 * Polja sa 'profil' se NE čuvaju ovde: čitaju se iz profila radnika i čuvaju nazad u profil (jedan izvor podatka).
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_cv_tabela() {
	global $wpdb;
	return $wpdb->prefix . 'smena_cv';
}

/**
 * Napravi tabelu (pri nadogradnji baze – SMENA_DB_VERZIJA).
 */
function smena_cv_instaliraj() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = smena_cv_tabela();
	dbDelta(
		"CREATE TABLE {$t} (
  id bigint(20) unsigned NOT NULL auto_increment,
  radnik_id bigint(20) unsigned NOT NULL default '0',
  kljuc varchar(64) NOT NULL default '',
  vrednost longtext NOT NULL,
  azurirano datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY radnik_kljuc (radnik_id,kljuc)
) {$wpdb->get_charset_collate()};"
	);
}
add_action( 'smena_db_instalacija', 'smena_cv_instaliraj' );

/**
 * Brisanje radnika briše i njegov CV.
 */
add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		if ( $post && 'radnik' === $post->post_type ) {
			global $wpdb;
			$wpdb->delete( smena_cv_tabela(), array( 'radnik_id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Liste za izbor (admin)
 * ---------------------------------------------------------------------- */

/**
 * Liste (stručne, meke, sertifikati…) – iz admina ili podrazumevane.
 */
function smena_cv_liste() {
	return wp_parse_args( (array) get_option( 'smena_cv_liste', array() ), smena_cv_liste_podrazumevano() );
}

/**
 * Opcije polja: niz ili 'lista:ime' (lista iz admina; vrednost = naziv).
 */
function smena_cv_opcije( $polje ) {
	if ( empty( $polje['opcije'] ) ) {
		return array();
	}
	if ( is_string( $polje['opcije'] ) && 0 === strpos( $polje['opcije'], 'lista:' ) ) {
		$liste = smena_cv_liste();
		$ime   = substr( $polje['opcije'], 6 );
		$lista = isset( $liste[ $ime ] ) ? (array) $liste[ $ime ] : array();
		return $lista ? array_combine( $lista, $lista ) : array();
	}
	return (array) $polje['opcije'];
}

/* -------------------------------------------------------------------------
 * Čitanje
 * ---------------------------------------------------------------------- */

/**
 * Svi podaci CV-a radnika: [ kljuc => vrednost ] (polja iz profila su uključena).
 * Za checkboxes sa 'ostalo' postoji i ključ "{kljuc}_ostalo".
 */
function smena_cv_podaci( $radnik_id ) {
	$kes = wp_cache_get( (int) $radnik_id, 'smena_cv' );
	if ( is_array( $kes ) ) {
		return $kes;
	}
	global $wpdb;
	$redovi = $wpdb->get_results( $wpdb->prepare( 'SELECT kljuc, vrednost FROM ' . smena_cv_tabela() . ' WHERE radnik_id = %d', $radnik_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$sacuvano = array();
	foreach ( (array) $redovi as $r ) {
		$v                         = json_decode( $r['vrednost'], true );
		$sacuvano[ $r['kljuc'] ] = ( JSON_ERROR_NONE === json_last_error() && is_array( $v ) ) ? $v : $r['vrednost'];
	}

	$out = array();
	foreach ( smena_cv_struktura() as $sekcija ) {
		foreach ( $sekcija['polja'] as $kljuc => $polje ) {
			if ( ! empty( $polje['profil'] ) ) {
				$out[ $kljuc ] = 'naslov' === $polje['profil'] ? get_the_title( $radnik_id ) : (string) smena_meta( $radnik_id, $polje['profil'] );
				continue;
			}
			$prazno        = in_array( $polje['tip'], array( 'checkboxes', 'ponavljanje' ), true ) ? array() : '';
			$out[ $kljuc ] = isset( $sacuvano[ $kljuc ] ) ? $sacuvano[ $kljuc ] : $prazno;
			if ( ! empty( $polje['ostalo'] ) ) {
				$out[ $kljuc . '_ostalo' ] = isset( $sacuvano[ $kljuc . '_ostalo' ] ) ? $sacuvano[ $kljuc . '_ostalo' ] : '';
			}
		}
	}
	$out['_azurirano'] = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(azurirano) FROM ' . smena_cv_tabela() . ' WHERE radnik_id = %d', $radnik_id ) ); // phpcs:ignore WordPress.DB
	wp_cache_set( (int) $radnik_id, $out, 'smena_cv' );
	return $out;
}

/**
 * Da li polje ima vrednost.
 */
function smena_cv_popunjeno( $v ) {
	return is_array( $v ) ? (bool) array_filter( $v ) : '' !== trim( (string) $v );
}

/**
 * Da li je sekcija popunjena: sva njena obavezna polja su popunjena,
 * a sekcija bez obaveznih polja kad je bar jedno polje popunjeno.
 */
function smena_cv_sekcija_gotova( $sekcija, $podaci ) {
	$obavezna = array_filter( $sekcija['polja'], fn( $p ) => ! empty( $p['obavezno'] ) );
	$polja    = $obavezna ? $obavezna : $sekcija['polja'];
	$ok       = (bool) $obavezna;
	foreach ( $polja as $kljuc => $p ) {
		$ima = smena_cv_popunjeno( isset( $podaci[ $kljuc ] ) ? $podaci[ $kljuc ] : '' ) || ( ! empty( $p['ostalo'] ) && smena_cv_popunjeno( isset( $podaci[ $kljuc . '_ostalo' ] ) ? $podaci[ $kljuc . '_ostalo' ] : '' ) );
		$ok  = $obavezna ? ( $ok && $ima ) : ( $ok || $ima );
	}
	return $ok;
}

/**
 * Popunjenost CV-a u procentima (udeo popunjenih sekcija).
 */
function smena_cv_popunjenost( $radnik_id ) {
	$podaci  = smena_cv_podaci( $radnik_id );
	$sekcije = smena_cv_struktura();
	$gotovo  = count( array_filter( $sekcije, fn( $sk ) => smena_cv_sekcija_gotova( $sk, $podaci ) ) );
	return (int) round( 100 * $gotovo / max( 1, count( $sekcije ) ) );
}

/* -------------------------------------------------------------------------
 * Čišćenje i čuvanje
 * ---------------------------------------------------------------------- */

/**
 * Očisti jednu vrednost prema tipu polja. Vraća čistu vrednost (string ili niz).
 */
function smena_cv_ocisti( $polje, $v ) {
	$max = isset( $polje['max'] ) ? (int) $polje['max'] : 0;
	switch ( $polje['tip'] ) {
		case 'textarea':
			return mb_substr( sanitize_textarea_field( (string) $v ), 0, $max ? $max : 2000 );
		case 'email':
			$v = sanitize_email( (string) $v );
			return is_email( $v ) ? $v : '';
		case 'tel':
			return mb_substr( trim( preg_replace( '/[^0-9+()\/\-\s]/', '', (string) $v ) ), 0, 30 );
		case 'url':
			$v = esc_url_raw( trim( (string) $v ), array( 'http', 'https' ) );
			return mb_substr( $v, 0, 300 );
		case 'date':
			return ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) && $v <= current_time( 'Y-m-d' ) && $v >= '1940-01-01' ) ? $v : '';
		case 'month':
			return preg_match( '/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', (string) $v ) ? $v : '';
		case 'number':
			return ( '' === (string) $v ) ? '' : (string) min( 60, max( 0, round( (float) str_replace( ',', '.', (string) $v ), 1 ) ) );
		case 'select':
			$opcije = smena_cv_opcije( $polje );
			return isset( $opcije[ (string) $v ] ) ? (string) $v : '';
		case 'checkboxes':
			$opcije = smena_cv_opcije( $polje );
			return array_values( array_intersect( array_map( 'strval', (array) $v ), array_map( 'strval', array_keys( $opcije ) ) ) );
		case 'ponavljanje':
			$redovi = array();
			foreach ( array_values( (array) $v ) as $red ) {
				$cist = array();
				foreach ( $polje['polja'] as $k => $p ) {
					$cist[ $k ] = smena_cv_ocisti( $p, isset( $red[ $k ] ) ? $red[ $k ] : '' );
				}
				if ( array_filter( $cist, 'smena_cv_popunjeno' ) ) {
					$redovi[] = $cist;
				}
			}
			// Radno iskustvo i sl.: od najnovijeg (prazno "do" = i sada) ka starijem.
			if ( isset( $polje['polja']['od'] ) ) {
				usort( $redovi, fn( $a, $b ) => strcmp( ( $b['do'] ? $b['do'] : '9999' ) . $b['od'], ( $a['do'] ? $a['do'] : '9999' ) . $a['od'] ) );
			}
			return array_slice( $redovi, 0, $max ? $max : 20 );
		default:
			return mb_substr( sanitize_text_field( (string) $v ), 0, $max ? $max : 200 );
	}
}

/**
 * Sačuvaj CV iz forme. Polja sa 'profil' se upisuju u profil radnika.
 *
 * @param int   $radnik_id
 * @param array $ulaz       $_POST['cv'] (wp_unslash)
 */
function smena_cv_sacuvaj( $radnik_id, $ulaz ) {
	global $wpdb;
	$t    = smena_cv_tabela();
	$sada = current_time( 'mysql' );

	foreach ( smena_cv_struktura() as $sekcija ) {
		foreach ( $sekcija['polja'] as $kljuc => $polje ) {
			$v = smena_cv_ocisti( $polje, isset( $ulaz[ $kljuc ] ) ? $ulaz[ $kljuc ] : '' );

			// Veza sa profilom: jedan izvor podatka.
			if ( ! empty( $polje['profil'] ) ) {
				if ( 'naslov' === $polje['profil'] ) {
					if ( '' !== $v ) {
						wp_update_post( array( 'ID' => $radnik_id, 'post_title' => $v ) );
					}
				} elseif ( '' !== $v || empty( $polje['obavezno'] ) ) {
					smena_update_meta( $radnik_id, $polje['profil'], $v );
				}
				continue;
			}

			$vrednosti = array( $kljuc => $v );
			if ( ! empty( $polje['ostalo'] ) ) {
				$vrednosti[ $kljuc . '_ostalo' ] = mb_substr( sanitize_text_field( isset( $ulaz[ $kljuc . '_ostalo' ] ) ? $ulaz[ $kljuc . '_ostalo' ] : '' ), 0, 300 );
			}
			foreach ( $vrednosti as $k => $vr ) {
				if ( smena_cv_popunjeno( $vr ) ) {
					$wpdb->replace( $t, array( 'radnik_id' => (int) $radnik_id, 'kljuc' => $k, 'vrednost' => is_array( $vr ) ? wp_json_encode( $vr, JSON_UNESCAPED_UNICODE ) : $vr, 'azurirano' => $sada ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				} else {
					$wpdb->delete( $t, array( 'radnik_id' => (int) $radnik_id, 'kljuc' => $k ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
		}
	}
	wp_cache_delete( (int) $radnik_id, 'smena_cv' );
	do_action( 'smena_cv_sacuvan', $radnik_id );
}

/**
 * Izmena profila radnika (ime, grad, telefon…) briše keš CV-a, jer CV čita ta polja iz profila.
 */
add_action(
	'save_post_radnik',
	function ( $post_id ) {
		wp_cache_delete( (int) $post_id, 'smena_cv' );
	}
);
