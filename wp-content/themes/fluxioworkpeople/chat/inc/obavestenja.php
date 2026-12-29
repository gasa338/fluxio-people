<?php
/**
 * Čet – online status i obaveštenja (bedž u aplikaciji, imejl kad korisnik nije online).
 *
 * Deo modula chat/ (vidi chat/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Online status i obaveštenja
 * ---------------------------------------------------------------------- */

/**
 * Zabeleži aktivnost trenutnog korisnika (najviše jednom u 30 s).
 */
function smena_chat_aktivnost() {
	$uid = get_current_user_id();
	if ( $uid && (int) get_user_meta( $uid, 'smena_aktivan', true ) < time() - 30 ) {
		update_user_meta( $uid, 'smena_aktivan', time() );
	}
}
add_action(
	'template_redirect',
	function () {
		if ( smena_current_role() ) {
			smena_chat_aktivnost();
		}
	}
);

/**
 * Da li je vlasnik profila trenutno u aplikaciji.
 */
function smena_chat_online( $profile_id ) {
	$uid = smena_profile_user_id( $profile_id );
	return $uid && (int) get_user_meta( $uid, 'smena_aktivan', true ) >= time() - SMENA_CHAT_ONLINE;
}

/**
 * Tekst statusa: "online" / "aktivan pre 5 min" / "aktivan juče".
 */
function smena_chat_status_tekst( $profile_id ) {
	if ( smena_chat_online( $profile_id ) ) {
		return 'online';
	}
	$t = (int) get_user_meta( smena_profile_user_id( $profile_id ), 'smena_aktivan', true );
	return $t ? 'aktivan pre ' . human_time_diff( $t ) : 'nije bio aktivan';
}

/**
 * Obavesti drugu stranu: u aplikaciji (bedž nepročitanih) uvek, a IMEJLOM ako nije online.
 * Imejl najviše jednom na SMENA_CHAT_MEJL_PAUZA minuta po razgovoru (da ne bude spama).
 */
function smena_chat_obavesti( $razgovor_id, $od, $tip, $tekst ) {
	global $wpdb;
	$r = smena_chat_razgovor_po_id( $razgovor_id );
	if ( ! $r ) {
		return;
	}
	$primaoci = 'sistem' === $od ? array( 'radnik', 'poslodavac' ) : array( 'radnik' === $od ? 'poslodavac' : 'radnik' );
	foreach ( $primaoci as $uloga ) {
		$profil = (int) $r[ $uloga . '_id' ];
		if ( smena_chat_online( $profil ) ) {
			continue; // Online je – vidi poruku odmah u aplikaciji.
		}
		$poslednji_mejl = $r[ 'mejl_' . $uloga ];
		if ( $poslednji_mejl && strtotime( $poslednji_mejl ) > strtotime( current_time( 'mysql' ) ) - SMENA_CHAT_MEJL_PAUZA * MINUTE_IN_SECONDS ) {
			continue; // Imejl za ovaj razgovor je već poslat u poslednjih 15 minuta.
		}
		$user = get_userdata( smena_profile_user_id( $profil ) );
		if ( ! $user ) {
			continue;
		}
		$druga   = 'radnik' === $uloga ? (int) $r['poslodavac_id'] : (int) $r['radnik_id'];
		$o_oglas = $r['oglas_id'] ? ' (smena: ' . get_the_title( (int) $r['oglas_id'] ) . ')' : '';
		$naslov  = 'sistem' === $od ? 'Tezgarenje: promena u dogovoru' . $o_oglas : 'Tezgarenje: nova poruka od ' . get_the_title( $druga );
		$isecak  = mb_substr( wp_strip_all_tags( $tekst ), 0, 300 );
		$link    = add_query_arg( 'r', (int) $r['id'], smena_page_url( 'poruke' ) );
		smena_email( // Vrste imejlova: mejlovi/inc/tipovi.php.
			'sistem' === $od ? 'cet_dogovor' : 'cet_poruka',
			$user->user_email,
			$naslov,
			( 'sistem' === $od ? '' : get_the_title( $druga ) . $o_oglas . " ti je poslao poruku:\n\n" ) . $isecak . "\n\n"
			. 'Odgovori u aplikaciji: ' . $link . "\n\n"
			. 'Ovaj imejl stiže jer nisi bio u aplikaciji. Dok si u aplikaciji, poruke stižu odmah.',
			array(
				'zamene' => array( '{od}' => get_the_title( $druga ), '{smena}' => $r['oglas_id'] ? get_the_title( (int) $r['oglas_id'] ) : '' ),
				'dugme'  => array( 'Otvori razgovor', $link ),
			)
		);
		// Isto obaveštenje i na drugim kanalima (npr. WhatsApp – whatsapp/inc/slanje.php), po istim pravilima.
		do_action( 'smena_cet_van_aplikacije', $profil, $druga, $r, $od, $link );
		$wpdb->update( smena_chat_tabela_razgovori(), array( 'mejl_' . $uloga => current_time( 'mysql' ) ), array( 'id' => (int) $r['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
