<?php
/**
 * CV – prikaz: kratak pregled na profilu radnika i ceo CV (iskačući prozor).
 *
 * Privatna polja ('privatno' => true: telefon, imejl, datum rođenja, link) vide samo:
 * sam radnik, administrator i poslodavci sa pretplatom (smena_vidi_kontakt_radnika).
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * "2021-03" → "mart 2021".
 */
function smena_cv_mesec( $ym ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', (string) $ym, $m ) ) {
		return '';
	}
	return smena_meseci()[ (int) $m[2] ] . ' ' . $m[1];
}

/**
 * Period radnog mesta: "mart 2021 – danas".
 */
function smena_cv_period( $red ) {
	$od = smena_cv_mesec( isset( $red['od'] ) ? $red['od'] : '' );
	$do = ! empty( $red['do'] ) ? smena_cv_mesec( $red['do'] ) : 'danas';
	return trim( $od . ' – ' . $do, ' –' );
}

/**
 * Prikazna vrednost polja (tekst). Prazno ako polje nije popunjeno ili je privatno a korisnik nema pristup.
 */
function smena_cv_vrednost_tekst( $polje, $v, $podaci = array(), $kljuc = '', $pristup = true ) {
	if ( ! empty( $polje['privatno'] ) && ! $pristup ) {
		return '';
	}
	switch ( $polje['tip'] ) {
		case 'select':
			$opcije = smena_cv_opcije( $polje );
			return isset( $opcije[ $v ] ) && '' !== $v ? $opcije[ $v ] : '';
		case 'checkboxes':
			$lista = array_map( fn( $k ) => smena_cv_opcije( $polje )[ $k ] ?? $k, (array) $v );
			if ( ! empty( $polje['ostalo'] ) && ! empty( $podaci[ $kljuc . '_ostalo' ] ) ) {
				$lista = array_merge( $lista, array_map( 'trim', explode( ',', $podaci[ $kljuc . '_ostalo' ] ) ) );
			}
			return implode( ' · ', array_filter( $lista ) );
		case 'date':
			return $v ? smena_datum_dugo( $v ) : '';
		case 'month':
			return smena_cv_mesec( $v );
		default:
			return is_array( $v ) ? '' : (string) $v;
	}
}

/**
 * Kratak pregled za profil radnika: poslednje radno mesto, obrazovanje, jezici, sertifikati.
 * Vraća niz redova [ 'naziv' => …, 'tekst' => … ] (prazno ako CV nije popunjen).
 */
function smena_cv_sazetak( $radnik_id ) {
	$p    = smena_cv_podaci( $radnik_id );
	$out  = array();
	$rad  = isset( $p['iskustva'] ) ? (array) $p['iskustva'] : array();
	if ( $rad ) {
		$r     = $rad[0];
		$out[] = array( 'naziv' => empty( $r['do'] ) ? 'Trenutno radi' : 'Poslednje radno mesto', 'tekst' => trim( $r['pozicija'] . ' · ' . $r['objekat'] . ( $r['lokacija'] ? ', ' . $r['lokacija'] : '' ), ' ·' ) . ' (' . smena_cv_period( $r ) . ')' );
		if ( count( $rad ) > 1 ) {
			$out[] = array( 'naziv' => 'Iskustvo', 'tekst' => count( $rad ) . ' ' . smena_plural( count( $rad ), 'radno mesto', 'radna mesta', 'radnih mesta' ) . ' u CV-u' );
		}
	}
	$skole = isset( $p['skole'] ) ? (array) $p['skole'] : array();
	if ( $skole ) {
		$out[] = array( 'naziv' => 'Obrazovanje', 'tekst' => trim( $skole[0]['skola'] . ( $skole[0]['smer'] ? ' – ' . $skole[0]['smer'] : '' ) ) );
	}
	$jezici = isset( $p['jezici_lista'] ) ? (array) $p['jezici_lista'] : array();
	if ( $jezici ) {
		$out[] = array( 'naziv' => 'Jezici', 'tekst' => implode( ', ', array_map( fn( $j ) => $j['jezik'] . ( $j['nivo'] ? ' ' . $j['nivo'] : '' ), $jezici ) ) );
	}
	$obuke = smena_cv_vrednost_tekst( array( 'tip' => 'checkboxes', 'opcije' => 'lista:sertifikati', 'ostalo' => true ), isset( $p['obuke'] ) ? $p['obuke'] : array(), $p, 'obuke' );
	if ( $obuke ) {
		$out[] = array( 'naziv' => 'Sertifikati', 'tekst' => $obuke );
	}
	return $out;
}

/**
 * Da li radnik ima CV za prikaz (bar sažetak ili jedno radno mesto / škola).
 */
function smena_cv_ima( $radnik_id ) {
	$p = smena_cv_podaci( $radnik_id );
	return smena_cv_popunjeno( $p['sazetak'] ?? '' ) || ! empty( $p['iskustva'] ) || ! empty( $p['skole'] );
}
