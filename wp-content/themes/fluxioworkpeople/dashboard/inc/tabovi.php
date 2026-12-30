<?php
/**
 * Tabovi kontrolne table (bočni meni) po ulozi.
 *
 * TAB: 'slug-stranice' => [ 'naziv', 'ikona' (smena_icon), 'pod' => [ stranice koje pripadaju ovom tabu ],
 *                           'veza' => true (samo link u meniju, npr. berza – nije stranica kontrolne table) ]
 * Redosled = redosled u meniju. Sve iz „Brze veze“ (dashboard/views/pregled.php) je i u meniju.
 * "obrisi-nalog" se u meniju prikazuje posebno, skroz na dnu (dashboard/views/okvir.php).
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tabovi za ulogu ('radnik' | 'poslodavac').
 */
function smena_dash_tabovi( $uloga ) {
	if ( 'poslodavac' === $uloga ) {
		$tabovi = array(
			'kontrolna-tabla' => array( 'naziv' => 'Kontrolna tabla', 'ikona' => 'dash' ),
			'profil'          => array( 'naziv' => 'Moj profil', 'ikona' => 'profil' ),
			'moje-smene'      => array( 'naziv' => 'Moji oglasi', 'ikona' => 'dokument' ),
			'poruke'          => array( 'naziv' => 'Poruke', 'ikona' => 'poruke' ),
			'objavi-smenu'    => array( 'naziv' => 'Objavi oglas', 'ikona' => 'olovka' ),
			'berza-radnika'   => array( 'naziv' => 'Pronađi radnike', 'ikona' => 'pretraga', 'veza' => true ),
			'sacuvano'        => array( 'naziv' => 'Sačuvani radnici', 'ikona' => 'obelezi' ),
			'istorija'        => array( 'naziv' => 'Istorija i podaci', 'ikona' => 'lista' ),
			'ocene'           => array( 'naziv' => 'Ocene i pouzdanost', 'ikona' => 'star' ),
			'pretplata'       => array( 'naziv' => 'Pretplata', 'ikona' => 'torba' ),
			'podesavanja'     => array( 'naziv' => 'Podešavanja naloga', 'ikona' => 'podesavanja' ),
			'obrisi-nalog'    => array( 'naziv' => 'Obriši nalog', 'ikona' => 'kanta' ),
		);
	} else {
		$tabovi = array(
			'kontrolna-tabla' => array( 'naziv' => 'Kontrolna tabla', 'ikona' => 'dash' ),
			'profil'          => array( 'naziv' => 'Moj profil', 'ikona' => 'profil' ),
			'cv'              => array( 'naziv' => 'CV', 'ikona' => 'dokument' ),
			'moje-smene'      => array( 'naziv' => 'Prijave i pozivi', 'ikona' => 'check' ),
			'raspored'        => array( 'naziv' => 'Moj raspored', 'ikona' => 'smene' ),
			'poruke'          => array( 'naziv' => 'Poruke', 'ikona' => 'poruke' ),
			'obavestenja'     => array( 'naziv' => 'Obaveštenja o poslovima', 'ikona' => 'zvono' ),
			'sacuvano'        => array( 'naziv' => 'Sačuvani oglasi', 'ikona' => 'obelezi' ),
			'istorija'        => array( 'naziv' => 'Istorija i podaci', 'ikona' => 'lista' ),
			'ocene'           => array( 'naziv' => 'Ocene i pouzdanost', 'ikona' => 'star' ),
			'pretplata'       => array( 'naziv' => 'Paketi', 'ikona' => 'torba' ),
			'podesavanja'     => array( 'naziv' => 'Podešavanja naloga', 'ikona' => 'podesavanja' ),
			'obrisi-nalog'    => array( 'naziv' => 'Obriši nalog', 'ikona' => 'kanta' ),
		);
	}
	return apply_filters( 'smena_dash_tabovi', $tabovi, $uloga );
}

/**
 * Sve stranice kontrolne table (obe uloge, sa podstranicama).
 */
function smena_dash_stranice() {
	$out = array();
	foreach ( array( 'radnik', 'poslodavac' ) as $uloga ) {
		foreach ( smena_dash_tabovi( $uloga ) as $slug => $tab ) {
			if ( ! empty( $tab['veza'] ) ) {
				continue; // Samo link (npr. berza radnika) – nije stranica kontrolne table.
			}
			$out[] = $slug;
			$out   = array_merge( $out, isset( $tab['pod'] ) ? $tab['pod'] : array() );
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Slug trenutne stranice ('' ako nije stranica).
 */
function smena_dash_slug() {
	if ( function_exists( 'smena_arhiva_slug' ) && smena_arhiva_slug() ) {
		return smena_arhiva_slug(); // Arhiva liste (berza-poslova, berza-radnika, lokali).
	}
	$obj = get_queried_object();
	return ( $obj instanceof WP_Post && 'page' === $obj->post_type ) ? $obj->post_name : '';
}

/**
 * Da li se trenutna stranica prikazuje u okviru kontrolne table
 * (prijavljen radnik ili poslodavac sa profilom, na stranici iz menija).
 */
function smena_dash_aktivna() {
	static $da = null;
	if ( null !== $da ) {
		return $da;
	}
	$uloga = smena_current_role();
	$da    = false;
	if ( $uloga && smena_current_profile_id() && ! is_admin() ) {
		$slug = smena_dash_slug();
		foreach ( smena_dash_tabovi( $uloga ) as $s => $tab ) {
			if ( empty( $tab['veza'] ) && ( $slug === $s || in_array( $slug, isset( $tab['pod'] ) ? $tab['pod'] : array(), true ) ) ) {
				$da = true;
			}
		}
	}
	return $da;
}

/**
 * Aktivni tab (za podstranicu – njen roditelj).
 */
function smena_dash_aktivni_tab( $uloga ) {
	$slug = smena_dash_slug();
	foreach ( smena_dash_tabovi( $uloga ) as $s => $tab ) {
		if ( empty( $tab['veza'] ) && ( $slug === $s || in_array( $slug, isset( $tab['pod'] ) ? $tab['pod'] : array(), true ) ) ) {
			return $s;
		}
	}
	return '';
}

/**
 * Popunjenost profila u procentima (polja profila koja imaju vrednost; za radnika i CV).
 */
function smena_dash_popunjenost( $profil_id, $uloga ) {
	$polja = array_filter( smena_fields( $uloga ), fn( $p ) => empty( $p['ekran'] ) && ( ! isset( $p['admin_only'] ) || ! $p['admin_only'] ) );
	$ima   = 0;
	foreach ( array_keys( $polja ) as $kljuc ) {
		$v    = smena_meta( $profil_id, $kljuc );
		$ima += ( is_array( $v ) ? (bool) array_filter( $v ) : '' !== trim( (string) $v ) ) ? 1 : 0;
	}
	$profil = count( $polja ) ? $ima / count( $polja ) : 1;
	$profil = ( $profil + ( has_post_thumbnail( $profil_id ) ? 1 : 0 ) * 0.1 ) / 1.1;
	if ( 'radnik' === $uloga && function_exists( 'smena_cv_popunjenost' ) ) {
		return (int) round( ( $profil * 100 + smena_cv_popunjenost( $profil_id ) ) / 2 );
	}
	return (int) round( $profil * 100 );
}
