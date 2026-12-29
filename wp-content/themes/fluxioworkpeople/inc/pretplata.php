<?php
/**
 * Pretplata poslodavca, oznaka "traži posao" za radnike i pravila vidljivosti podataka.
 *
 * Plaćeni period se čuva kao datum u meta poljima profila:
 *   poslodavac → pretplata_do (wp_smena_poslodavac_meta)   radnik → oznaka_do (wp_smena_radnik_meta)
 * Sve plaćene opcije važe dok je taj datum >= danas. Kad uplata za sledeći mesec
 * ne stigne, datum prođe i plaćene opcije se same isključe.
 *
 * Kako stiže uplata:
 *  - bez WooCommerce-a: korisnik šalje ZAHTEV, administrator ručno upisuje datum u adminu;
 *  - sa WooCommerce-om: inc/naplata-woocommerce.php poziva smena_aktiviraj_pretplatu() /
 *    smena_aktiviraj_oznaku() kada porudžbina postane plaćena (vidi docs/NAPLATA.md).
 *
 * Mesečna pretplata lokala (30 + 2 dana, automatska obnova, imejlovi, dnevna provera): inc/pretplata-mesecna.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_CENA_OZNAKE', 490 );     // RSD za oznaku – koristi se ako WooCommerce nije aktivan.
define( 'SMENA_DANA_OZNAKE', 7 );       // Jedna uplata oznake = 7 dana.
define( 'SMENA_CENA_RASPORED', 399 );   // RSD mesečno za "Privatni raspored" (radnik) – koristi se ako WooCommerce nije aktivan.

/**
 * Paketi "Privatni raspored" (radnik upisuje smene van Smene, dobija podsetnike i zaštitu od preklapanja).
 * Cena je srazmerna broju meseci (399 × meseci) dok se u WooCommerce proizvodu ne promeni.
 */
function smena_raspored_paketi() {
	return array(
		'raspored-1'  => array( 'meseci' => 1, 'dana' => 30, 'naziv' => 'Privatni raspored – 1 mesec' ),
		'raspored-3'  => array( 'meseci' => 3, 'dana' => 90, 'naziv' => 'Privatni raspored – 3 meseca' ),
		'raspored-6'  => array( 'meseci' => 6, 'dana' => 180, 'naziv' => 'Privatni raspored – 6 meseci' ),
		'raspored-12' => array( 'meseci' => 12, 'dana' => 365, 'naziv' => 'Privatni raspored – 12 meseci' ),
	);
}

/**
 * Da li je WooCommerce aktivan (tada se plaća kroz korpu, a ne preko zahteva).
 */
function smena_woo_aktivan() {
	return class_exists( 'WooCommerce' );
}

/**
 * Cena paketa ('pretplata' | 'oznaka'). WooCommerce fajl je menja cenom iz proizvoda.
 */
function smena_cena( $paket ) {
	$raspored = smena_raspored_paketi();
	if ( isset( $raspored[ $paket ] ) ) {
		$cena = SMENA_CENA_RASPORED * $raspored[ $paket ]['meseci'];
	} else {
		$cena = 'oznaka' === $paket ? SMENA_CENA_OZNAKE : SMENA_CENA_PRETPLATE;
	}
	return (float) apply_filters( 'smena_cena', $cena, $paket );
}

/**
 * Da li poslodavac (profil) ima aktivnu pretplatu.
 */
function smena_ima_pretplatu( $poslodavac_id ) {
	if ( smena_promo_globalni_aktivan( 'poslodavac' ) && 'poslodavac' === get_post_type( $poslodavac_id ) ) {
		return true; // Globalni promo period (inc/promo.php).
	}
	$do = smena_meta( $poslodavac_id, 'pretplata_do' );
	return $do && $do >= current_time( 'Y-m-d' );
}

/**
 * Pomeri datum isteka ($key = 'pretplata_do' | 'oznaka_do') za $dana dana.
 * Ako je period već istekao, računa se od danas. Negativan broj dana skraćuje period
 * (koristi se kad se plaćena porudžbina otkaže ili refundira).
 */
function smena_pomeri_istek( $profile_id, $key, $dana ) {
	$danas = current_time( 'Y-m-d' );
	$do    = (string) smena_meta( $profile_id, $key );
	$od    = $dana > 0 ? max( $danas, $do ) : ( $do ? $do : $danas );
	$novi  = gmdate( 'Y-m-d', strtotime( $od . ' ' . ( $dana >= 0 ? '+' : '' ) . (int) $dana . ' days' ) );
	if ( $dana < 0 && $novi <= $danas ) {
		// Poništena uplata koja je počela danas vraća datum na danas, a "do danas" bi još važilo – zato juče (isteklo).
		$novi = gmdate( 'Y-m-d', strtotime( $danas . ' -1 day' ) );
	}
	smena_update_meta( $profile_id, $key, $novi );
	return $novi;
}

/**
 * Aktiviraj (produži) oznaku "traži posao" za radnika na $dana dana.
 */
function smena_aktiviraj_oznaku( $radnik_id, $dana = SMENA_DANA_OZNAKE ) {
	$do = smena_pomeri_istek( $radnik_id, 'oznaka_do', $dana );
	smena_update_meta( $radnik_id, 'oznaka_zahtev', '' );
	do_action( 'smena_oznaka_aktivirana', $radnik_id, $do );
	return $do;
}

/**
 * Aktiviraj (produži) Privatni raspored radniku za $dana dana.
 */
function smena_aktiviraj_raspored( $radnik_id, $dana ) {
	$do = smena_pomeri_istek( $radnik_id, 'raspored_do', $dana );
	smena_update_meta( $radnik_id, 'raspored_zahtev', '' );
	do_action( 'smena_raspored_aktiviran', $radnik_id, $do );
	return $do;
}

/**
 * Da li radnik ima Privatni raspored (plaćen ili tokom globalnog promoa za radnike).
 */
function smena_ima_raspored_plus( $radnik_id ) {
	if ( smena_promo_globalni_aktivan( 'radnik' ) && 'radnik' === get_post_type( $radnik_id ) ) {
		return true;
	}
	$do = (string) smena_meta( $radnik_id, 'raspored_do' );
	return $do && $do >= current_time( 'Y-m-d' );
}

/**
 * Zakaži dnevni posao (WP-Cron) ako još nije zakazan.
 */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'smena_dnevni_posao' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'smena_dnevni_posao' );
		}
	}
);

/**
 * Da li TRENUTNI korisnik sme da vidi zaštićene podatke radnika
 * (fotografiju, telefon, imejl, traženu dnevnicu).
 *
 * Pravilo: samo poslodavac sa aktivnom pretplatom, administrator ili sam radnik.
 */
function smena_vidi_kontakt_radnika( $radnik_id ) {
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	if ( get_current_user_id() && smena_profile_user_id( $radnik_id ) === get_current_user_id() ) {
		return true;
	}
	return 'poslodavac' === smena_current_role() && smena_ima_pretplatu( smena_current_profile_id() );
}

/**
 * Da li TRENUTNI korisnik vidi naknadu i tačnu adresu na oglasu.
 *
 * Pravilo: svaki prijavljeni korisnik (radnik ili poslodavac); gosti ne.
 */
function smena_vidi_detalje_oglasa() {
	return is_user_logged_in();
}

/**
 * Da li trenutni poslodavac može da objavljuje oglase, poziva radnike i piše u četu.
 */
function smena_poslodavac_aktivan() {
	return 'poslodavac' === smena_current_role() && smena_ima_pretplatu( smena_current_profile_id() );
}
