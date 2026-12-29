<?php
/**
 * Praćenje lokala: radnik "zaprati" lokal i dobija imejl kad lokal objavi NOV oglas.
 *
 *  - dugme "Prati lokal" / "Pratiš ✓" na profilu lokala i u kratkom opisu lokala na oglasu (smena_prati_dugme)
 *  - spisak praćenih lokala u kontrolnoj tabli → Obaveštenja o poslovima
 *  - imejl "Lokal koji pratiš objavio je oglas" (mejlovi/inc/tipovi.php → pracenje_oglas),
 *    šalje se jednom po oglasu, preko WP-Cron-a (ne usporava objavu oglasa)
 *
 * Čuva se u user meta "smena_prati" = [ '123', '456' ] (ID-jevi profila lokala kao tekst, da bi pretraga LIKE '"123"' bila tačna).
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_PRATI_MAX', 100 ); // Najviše praćenih lokala po radniku.

/**
 * Lokali koje korisnik prati (ID-jevi).
 */
function smena_pracenja( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return array_map( 'intval', (array) get_user_meta( $user_id, 'smena_prati', true ) );
}

/**
 * Da li trenutni korisnik prati lokal.
 */
function smena_prati_li( $lokal_id ) {
	return is_user_logged_in() && in_array( (int) $lokal_id, smena_pracenja(), true );
}

/**
 * Korisnici (radnici) koji prate lokal.
 */
function smena_pratioci( $lokal_id, $samo_broj = false ) {
	$upit = array(
		'meta_key'     => 'smena_prati', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'   => '"' . (int) $lokal_id . '"', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_compare' => 'LIKE',
		'role'         => 'radnik',
		'fields'       => 'ID',
		'number'       => $samo_broj ? 1 : 5000,
		'count_total'  => $samo_broj,
	);
	$q = new WP_User_Query( $upit );
	return $samo_broj ? (int) $q->get_total() : array_map( 'intval', $q->get_results() );
}

/**
 * Dugme "Prati lokal" (radnik) / poziv na registraciju (gost). Poslodavci ga ne vide.
 */
function smena_prati_dugme( $lokal_id, $klasa = '' ) {
	$uloga = smena_current_role();
	if ( ! is_user_logged_in() ) {
		return '<a href="' . esc_url( smena_page_url( 'registracija', array( 'uloga' => 'radnik' ) ) ) . '" class="smena-btn-outline smena-btn-sm ' . esc_attr( $klasa ) . '">' . smena_icon( 'zvono', 'size-4' ) . ' Prati lokal</a>';
	}
	if ( 'radnik' !== $uloga ) {
		return '';
	}
	$da = smena_prati_li( $lokal_id );
	return smena_form_open( 'smena_prati', 'class="' . esc_attr( $klasa ) . '"' )
		. '<input type="hidden" name="id" value="' . (int) $lokal_id . '">'
		. '<button type="submit" class="' . ( $da ? 'smena-btn-dark' : 'smena-btn-outline' ) . ' smena-btn-sm w-full" aria-pressed="' . ( $da ? 'true' : 'false' ) . '" title="' . esc_attr( $da ? 'Klikni da prestaneš da pratiš' : 'Dobićeš imejl kad lokal objavi nov oglas' ) . '">'
		. smena_icon( $da ? 'check' : 'zvono', 'size-4' ) . ( $da ? ' Pratiš lokal' : ' Prati lokal' ) . '</button></form>';
}

/**
 * Prati / prestani da pratiš (prekidač).
 */
function smena_handle_prati() {
	list( , $uloga ) = smena_form_guard( 'smena_prati' );
	$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'radnik' !== $uloga || ! $id || 'poslodavac' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		smena_redirect( smena_back_url(), 'nema_pristup' );
	}
	$uid = get_current_user_id();
	$ids = smena_pracenja( $uid );
	if ( in_array( $id, $ids, true ) ) {
		$ids = array_values( array_diff( $ids, array( $id ) ) );
		$msg = 'prati_iskljuceno';
	} else {
		array_unshift( $ids, $id );
		$ids = array_slice( $ids, 0, SMENA_PRATI_MAX );
		$msg = 'prati_ukljuceno';
		smena_istorija_dodaj( smena_current_profile_id(), 'nalog', 'Pratiš lokal „' . get_the_title( $id ) . '“' );
	}
	update_user_meta( $uid, 'smena_prati', array_map( 'strval', $ids ) );
	smena_redirect( smena_back_url(), $msg );
}
add_action( 'admin_post_smena_prati', 'smena_handle_prati' );

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['prati_ukljuceno'] = array( 'ok', 'Pratiš lokal. Javićemo ti imejlom kad objavi nov oglas.' );
		$p['prati_iskljuceno'] = array( 'ok', 'Više ne pratiš ovaj lokal.' );
		return $p;
	}
);

/* -------------------------------------------------------------------------
 * Imejl pratiocima kad lokal objavi nov oglas
 * ---------------------------------------------------------------------- */

/**
 * Oglas je prvi put objavljen → zakaži slanje (za minut, preko WP-Cron-a).
 * Ne šalje se tokom uvoza test podataka.
 */
add_action(
	'transition_post_status',
	function ( $novi, $stari, $post ) {
		if ( 'oglas' !== $post->post_type || 'publish' !== $novi || 'publish' === $stari || ! empty( $GLOBALS['smena_uvoz_u_toku'] ) ) {
			return;
		}
		if ( ! wp_next_scheduled( 'smena_pracenje_posalji', array( (int) $post->ID ) ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'smena_pracenje_posalji', array( (int) $post->ID ) );
		}
	},
	10,
	3
);

/**
 * Pošalji imejl svim pratiocima lokala (jednom po oglasu). Vraća broj poslatih.
 */
function smena_pracenje_posalji( $oglas_id ) {
	$oglas_id = (int) $oglas_id;
	if ( 'publish' !== get_post_status( $oglas_id ) || smena_meta( $oglas_id, 'pratioci_obavesteni' ) ) {
		return 0;
	}
	smena_update_meta( $oglas_id, 'pratioci_obavesteni', current_time( 'mysql' ) );
	$lokal = (int) smena_meta( $oglas_id, 'poslodavac_id' );
	if ( ! $lokal ) {
		return 0;
	}
	$link    = get_permalink( $oglas_id );
	$termin  = smena_datum_kratko( smena_meta( $oglas_id, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $oglas_id, 'vreme_od' ), smena_meta( $oglas_id, 'vreme_do' ) ) . ' · ' . trim( explode( ',', (string) smena_meta( $oglas_id, 'grad' ) )[0] );
	$posao   = smena_oglas_zanimanja_tekst( $oglas_id );
	$poslato = 0;
	foreach ( smena_pratioci( $lokal ) as $uid ) {
		$user = get_userdata( $uid );
		if ( ! $user ) {
			continue;
		}
		$ok = smena_email(
			'pracenje_oglas',
			$user->user_email,
			'Tezgarenje: ' . get_the_title( $lokal ) . ' traži – ' . get_the_title( $oglas_id ),
			get_the_title( $lokal ) . " je objavio novi oglas.\n\n" . get_the_title( $oglas_id ) . ( $posao ? "\n" . $posao : '' ) . "\n" . $termin
				. "\n\nPogledaj oglas: " . $link
				. "\n\nImejl stiže jer pratiš ovaj lokal. Praćenje gasiš na profilu lokala ili u kontrolnoj tabli: " . smena_page_url( 'obavestenja' ),
			array(
				'zamene' => array( '{lokal}' => get_the_title( $lokal ), '{oglas}' => get_the_title( $oglas_id ) ),
				'dugme'  => array( 'Pogledaj oglas', $link ),
			)
		);
		$poslato += $ok ? 1 : 0;
	}
	return $poslato;
}
add_action( 'smena_pracenje_posalji', 'smena_pracenje_posalji' );

/* -------------------------------------------------------------------------
 * Uvoz (inc/uvoz.php): kolona "prati" kod radnika – nazivi lokala "Lokal A|Lokal B".
 * Radnik mora imati nalog (kolona nalog_email); lokali moraju biti uvezeni pre radnika.
 * ---------------------------------------------------------------------- */

add_filter( 'smena_uvoz_posebne_kolone', fn( $k ) => array_merge( $k, array( 'prati' ) ) );

add_action(
	'smena_uvezen_red',
	function ( $id, $tip, $red ) {
		if ( 'radnik' !== $tip || empty( $red['prati'] ) ) {
			return;
		}
		$uid = smena_profile_user_id( $id );
		if ( ! $uid ) {
			smena_uvoz_upozorenja( false, '"' . get_the_title( $id ) . '": kolona "prati" traži nalog (nalog_email) – preskočeno' );
			return;
		}
		$ids = array();
		foreach ( is_array( $red['prati'] ) ? $red['prati'] : smena_uvoz_lista( $red['prati'] ) as $naziv ) {
			$lokal = smena_uvoz_nadji_po_nazivu( 'poslodavac', $naziv );
			if ( $lokal ) {
				$ids[] = (string) $lokal;
			} else {
				smena_uvoz_upozorenja( false, '"' . get_the_title( $id ) . '": lokal "' . $naziv . '" za praćenje ne postoji – preskočeno' );
			}
		}
		update_user_meta( $uid, 'smena_prati', array_values( array_unique( $ids ) ) );
	},
	10,
	3
);
