<?php
/**
 * Penali i pouzdanost – za obe strane.
 *
 * Pravila (predlog iz dizajna):
 *  - Pre obostrane potvrde: bez penala (odbijanje, povlačenje).
 *  - Nedolazak ili otkazivanje potvrđene smene: upisuje se u evidenciju profila.
 *  - Ponavljanje prekršaja (SMENA_PENAL_LIMIT): privremeno ograničenje novih prijava (radnik)
 *    ili novih oglasa/poziva (poslodavac).
 *  - Bez automatske kazne bez provere: administrator može da ispravi brojače na profilu
 *    (pravo na prigovor) i tako skine ograničenje.
 *  - Nema novčanih kazni.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SMENA_PENAL_LIMIT' ) ) {
	define( 'SMENA_PENAL_LIMIT', 3 );
}

/**
 * Upiši prekršaj. $tip = 'nedolasci' | 'otkazivanja'.
 */
function smena_dodaj_penal( $profile_id, $tip ) {
	if ( ! in_array( $tip, array( 'nedolasci', 'otkazivanja' ), true ) || ! $profile_id ) {
		return;
	}
	smena_update_meta( $profile_id, $tip, (int) smena_meta( $profile_id, $tip, 0 ) + 1 );
	do_action( 'smena_penal', $profile_id, $tip );
}

/**
 * Ukupan broj prekršaja profila.
 */
function smena_broj_prekrsaja( $profile_id ) {
	return (int) smena_meta( $profile_id, 'nedolasci', 0 ) + (int) smena_meta( $profile_id, 'otkazivanja', 0 );
}

/**
 * Da li je profil privremeno ograničen.
 */
function smena_je_ogranicen( $profile_id ) {
	return smena_broj_prekrsaja( $profile_id ) >= SMENA_PENAL_LIMIT;
}

/**
 * Tekst pouzdanosti za profil: "32 završene smene · 0 nedolazaka".
 */
function smena_pouzdanost_text( $profile_id ) {
	$zavrsene = (int) smena_meta( $profile_id, 'zavrsene', 0 );
	$text     = $zavrsene . ' ' . smena_plural( $zavrsene, 'završena smena', 'završene smene', 'završenih smena' );

	if ( 'radnik' === get_post_type( $profile_id ) ) {
		$n     = (int) smena_meta( $profile_id, 'nedolasci', 0 );
		$text .= ' · ' . $n . ' ' . smena_plural( $n, 'nedolazak', 'nedolaska', 'nedolazaka' );
	}

	$o = (int) smena_meta( $profile_id, 'otkazivanja', 0 );
	if ( $o ) {
		$text .= ' · ' . $o . ' ' . smena_plural( $o, 'otkazivanje', 'otkazivanja', 'otkazivanja' );
	}
	return $text;
}

/**
 * Provera pre nove prijave / oglasa / poziva.
 * Vraća '' ako je sve u redu, ili kod poruke (ogranicen | neocenjeno).
 */
function smena_moze_dalje( $profile_id, $role ) {
	if ( smena_je_ogranicen( $profile_id ) ) {
		return 'ogranicen';
	}
	if ( smena_neocenjene( $profile_id, $role ) ) {
		return 'neocenjeno';
	}
	return '';
}
