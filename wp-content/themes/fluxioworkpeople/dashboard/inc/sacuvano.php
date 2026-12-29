<?php
/**
 * Sačuvano: radnik čuva oglase, poslodavac čuva radnike.
 *
 * Čuva se u user meta "smena_sacuvano" (niz ID-jeva, najnovije prvo, najviše SMENA_SACUVANO_MAX).
 * Dugme na kartici je mala POST forma (smena_sacuvano_dugme) – radi i bez JS-a.
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_SACUVANO_MAX', 200 );

/**
 * Koji tip objave čuva koja uloga.
 */
function smena_sacuvano_tip( $uloga ) {
	return 'poslodavac' === $uloga ? 'radnik' : ( 'radnik' === $uloga ? 'oglas' : '' );
}

/**
 * Sirova lista iz user meta (bez nula i duplikata).
 */
function smena_sacuvano_sirovo( $user_id ) {
	return array_values( array_unique( array_filter( array_map( 'intval', (array) get_user_meta( $user_id, 'smena_sacuvano', true ) ) ) ) );
}

/**
 * Sačuvani ID-jevi trenutnog korisnika (samo postojeći, objavljeni).
 */
function smena_sacuvano_ids( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	$ids     = smena_sacuvano_sirovo( $user_id );
	$tip     = smena_sacuvano_tip( smena_current_role( $user_id ) );
	return array_values( array_filter( $ids, fn( $id ) => $tip && get_post_type( $id ) === $tip && 'publish' === get_post_status( $id ) ) );
}

function smena_je_sacuvano( $post_id ) {
	return is_user_logged_in() && in_array( (int) $post_id, smena_sacuvano_sirovo( get_current_user_id() ), true );
}

/**
 * Dugme "sačuvaj" za karticu. Prazno ako uloga ne može da sačuva taj tip.
 * Gost dobija link na prijavu.
 */
function smena_sacuvano_dugme( $post_id, $klasa = '' ) {
	$tip = get_post_type( $post_id );
	if ( ! is_user_logged_in() ) {
		return '<a href="' . esc_url( smena_page_url( 'prijava' ) ) . '" class="smena-ikona-dugme ' . esc_attr( $klasa ) . '" aria-label="Prijavi se da sačuvaš">' . smena_icon( 'oglas' === $tip ? 'obelezi' : 'srce', 'size-4' ) . '</a>';
	}
	if ( smena_sacuvano_tip( smena_current_role() ) !== $tip ) {
		return '';
	}
	$da = smena_je_sacuvano( $post_id );
	return smena_form_open( 'smena_sacuvano', 'class="' . esc_attr( $klasa ) . '"' )
		. '<input type="hidden" name="id" value="' . (int) $post_id . '">'
		. '<button type="submit" class="smena-ikona-dugme' . ( $da ? ' is-active' : '' ) . '" aria-pressed="' . ( $da ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $da ? 'Ukloni iz sačuvanih' : 'Sačuvaj' ) . '">'
		. smena_icon( 'oglas' === $tip ? 'obelezi' : 'srce', 'size-4' ) . '</button></form>';
}

/**
 * Sačuvaj / ukloni (prekidač).
 */
function smena_handle_sacuvano() {
	list( , $uloga ) = smena_form_guard( 'smena_sacuvano' );
	$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$tip = smena_sacuvano_tip( $uloga );
	if ( ! $id || get_post_type( $id ) !== $tip || 'publish' !== get_post_status( $id ) ) {
		smena_redirect( smena_back_url(), 'greska' );
	}
	$uid = get_current_user_id();
	$ids = smena_sacuvano_sirovo( $uid );
	if ( in_array( $id, $ids, true ) ) {
		$ids = array_values( array_diff( $ids, array( $id ) ) );
		$msg = 'sacuvano_uklonjeno';
	} else {
		array_unshift( $ids, $id );
		$ids = array_slice( $ids, 0, SMENA_SACUVANO_MAX );
		$msg = 'sacuvano_dodato';
	}
	update_user_meta( $uid, 'smena_sacuvano', $ids );
	smena_redirect( smena_back_url(), $msg );
}
add_action( 'admin_post_smena_sacuvano', 'smena_handle_sacuvano' );

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['sacuvano_dodato']    = array( 'ok', 'Sačuvano. Nalaziš ga u kontrolnoj tabli → Sačuvano.' );
		$p['sacuvano_uklonjeno'] = array( 'ok', 'Uklonjeno iz sačuvanih.' );
		return $p;
	}
);
