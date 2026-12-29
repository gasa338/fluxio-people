<?php
/**
 * Planer – podsetnik veče pred smenu.
 *
 *  - Svakog sata (WP-Cron) posle SMENA_PODSETNIK_SAT (18 h) šalje imejl za sutrašnje smene:
 *      radniku: svaka potvrđena smena sa Smene + privatne smene (Privatni raspored);
 *      lokalu: jedan imejl po oglasu sa spiskom potvrđenih radnika.
 *  - Svaki podsetnik se šalje JEDNOM (meta "podsetnik_poslat" na prijavi/oglasu, kolona "podsetnik" za privatne).
 *  - U aplikaciji: traka "Danas/Sutra radiš …" na vrhu svake strane (smena_planer_traka_html).
 *
 * Deo modula planer/ (vidi planer/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pošalji podsetnike za sutra (poziva WP-Cron svakog sata).
 */
function smena_planer_posalji_podsetnike() {
	if ( (int) current_time( 'G' ) < SMENA_PODSETNIK_SAT ) {
		return;
	}
	$sutra = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +1 day' ) );

	// 1. Smene sa Smene (potvrđene) – radniku po smeni, lokalu po oglasu.
	$oglasi = smena_upit_ids(
		array(
			'post_type'   => 'oglas',
			'post_status' => array( 'publish', 'private', 'draft' ),
			'meta'        => array( array( 'key' => 'datum', 'value' => $sutra ) ),
		)
	);
	foreach ( $oglasi as $oglas ) {
		$potvrdjene = smena_get_prijave( array( 'oglas_id' => $oglas, 'status' => array( 'potvrdjena' ) ) );
		$vreme      = explode( ' · ', smena_vreme( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) ) )[0];
		$lokal      = (int) smena_meta( $oglas, 'poslodavac_id' );
		$adresa     = trim( smena_meta( $oglas, 'adresa' ) . ', ' . smena_meta( $oglas, 'grad' ), ', ' );
		$imena      = array();

		foreach ( $potvrdjene as $prijava ) {
			$radnik  = (int) smena_meta( $prijava, 'radnik_id' );
			$imena[] = get_the_title( $radnik );
			if ( smena_meta( $prijava, 'podsetnik_poslat' ) ) {
				continue;
			}
			smena_planer_mejl(
				$radnik,
				'Tezgarenje: sutra radiš – ' . get_the_title( $lokal ) . ' u ' . $vreme,
				"Podsetnik: sutra (" . smena_datum_dugo( $sutra ) . ") imaš smenu.\n\n"
				. 'Smena: ' . get_the_title( $oglas ) . "\nLokal: " . get_the_title( $lokal ) . "\nVreme: " . $vreme . "\nAdresa: " . $adresa . "\nCena: " . smena_rsd( smena_prijava_cena( $prijava ) ) . "\n\n"
				. 'Čet sa lokalom: ' . smena_page_url( 'poruke', array( 'sa' => $lokal, 'oglas_id' => $oglas ) ) . "\n"
				. 'Moj raspored: ' . smena_page_url( 'raspored' )
			);
			smena_update_meta( $prijava, 'podsetnik_poslat', 1 );
			smena_istorija_dodaj( $radnik, 'podsetnik', 'Podsetnik: sutra radiš ' . get_the_title( $oglas ) . ' – ' . get_the_title( $lokal ) . ', ' . $vreme, $prijava );
		}
		if ( $imena && ! smena_meta( $oglas, 'podsetnik_poslat' ) ) {
			smena_planer_mejl(
				$lokal,
				'Tezgarenje: sutra – ' . get_the_title( $oglas ) . ' (' . count( $imena ) . ' ' . smena_plural( count( $imena ), 'radnik', 'radnika', 'radnika' ) . ')',
				'Podsetnik: sutra (' . smena_datum_dugo( $sutra ) . ', ' . $vreme . ") je smena „" . get_the_title( $oglas ) . "\".\n\n"
				. "Potvrđeni radnici:\n- " . implode( "\n- ", $imena ) . "\n\n"
				. 'Moje smene: ' . smena_page_url( 'moje-smene', array( 'oglas_id' => $oglas ) ),
				'podsetnik_lokal'
			);
			smena_update_meta( $oglas, 'podsetnik_poslat', 1 );
			smena_istorija_dodaj( $lokal, 'podsetnik', 'Podsetnik: sutra smena „' . get_the_title( $oglas ) . '" – ' . implode( ', ', $imena ), $oglas );
		}
	}

	// 2. Privatne smene (samo ako radnik ima aktivan Privatni raspored).
	global $wpdb;
	$privatne = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . smena_privatne_tabela() . ' WHERE datum = %s AND podsetnik = 0', $sutra ), ARRAY_A ); // phpcs:ignore WordPress.DB
	foreach ( (array) $privatne as $r ) {
		$p = smena_privatna_za_prikaz( $r );
		if ( smena_ima_raspored_plus( (int) $r['radnik_id'] ) ) {
			smena_planer_mejl(
				(int) $r['radnik_id'],
				'Tezgarenje: sutra radiš – ' . $p['naziv'] . ' ' . $p['vreme'],
				'Podsetnik iz tvog privatnog rasporeda: sutra (' . smena_datum_dugo( $sutra ) . ') radiš u ' . $p['naziv'] . ', ' . $p['vreme'] . '.' . ( $p['napomena'] ? "\nNapomena: " . $p['napomena'] : '' ) . "\n\nMoj raspored: " . smena_page_url( 'raspored' ),
				'podsetnik_privatna'
			);
			smena_istorija_dodaj( (int) $r['radnik_id'], 'podsetnik', 'Podsetnik: sutra radiš ' . $p['naziv'] . ', ' . $p['vreme'] . ' (privatni raspored)' );
		}
		$wpdb->update( smena_privatne_tabela(), array( 'podsetnik' => 1 ), array( 'id' => (int) $r['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
add_action( 'smena_planer_sat', 'smena_planer_posalji_podsetnike' );

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'smena_planer_sat' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'smena_planer_sat' );
		}
	}
);

/**
 * Imejl vlasniku profila.
 */
function smena_planer_mejl( $profil_id, $naslov, $tekst, $tip = 'podsetnik_radnik' ) {
	$user = get_userdata( smena_profile_user_id( $profil_id ) );
	if ( $user ) {
		smena_email( $tip, $user->user_email, $naslov, $tekst ); // Vrste imejlova: mejlovi/inc/tipovi.php.
	}
}

/**
 * Traka u aplikaciji: današnje i sutrašnje smene (radnik) / sutrašnji radnici (lokal).
 */
function smena_planer_traka_html() {
	$role   = smena_current_role();
	$profil = smena_current_profile_id();
	if ( ! $role || ! $profil ) {
		return '';
	}
	$danas  = current_time( 'Y-m-d' );
	$sutra  = gmdate( 'Y-m-d', strtotime( $danas . ' +1 day' ) );
	$stavke = array();

	if ( 'radnik' === $role ) {
		foreach ( smena_planer_intervali( $profil, $danas, $sutra ) as $i ) {
			$datum = gmdate( 'Y-m-d', (int) floor( $i['od'] / 1440 ) * DAY_IN_SECONDS );
			if ( $datum === $danas || $datum === $sutra ) {
				// "Lokal, Sre, 10. dec 18–23 h" → "Danas: Lokal, 18–23 h"
				$stavke[] = ( $datum === $danas ? 'Danas' : 'Sutra' ) . ': ' . str_replace( ', ' . smena_datum_kratko( $datum ) . ' ', ', ', $i['opis'] );
			}
		}
	} else {
		foreach ( smena_upit_ids( array( 'post_type' => 'oglas', 'post_status' => 'publish', 'meta' => array( array( 'key' => 'poslodavac_id', 'value' => $profil ), array( 'key' => 'datum', 'value' => array( $danas, $sutra ), 'compare' => 'IN' ) ) ) ) as $oglas ) {
			$broj = count( smena_get_prijave( array( 'oglas_id' => $oglas, 'status' => array( 'potvrdjena' ) ) ) );
			if ( $broj ) {
				$stavke[] = ( smena_meta( $oglas, 'datum' ) === $danas ? 'Danas' : 'Sutra' ) . ': ' . get_the_title( $oglas ) . ' – ' . $broj . ' ' . smena_plural( $broj, 'radnik', 'radnika', 'radnika' );
			}
		}
	}
	if ( ! $stavke ) {
		return '';
	}
	return '<div class="border-b border-border bg-secondary text-secondary-foreground"><p class="smena-container flex flex-wrap items-center gap-x-3 gap-y-1 py-2 text-sm font-semibold">'
		. '<span aria-hidden="true">🔔</span>' . esc_html( implode( ' · ', array_slice( $stavke, 0, 3 ) ) )
		. ' <a class="font-bold underline underline-offset-4" href="' . esc_url( smena_page_url( 'radnik' === $role ? 'raspored' : 'moje-smene' ) ) . '">Pogledaj raspored</a></p></div>';
}
