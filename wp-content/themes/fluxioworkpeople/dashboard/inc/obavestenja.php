<?php
/**
 * Obaveštenja o poslovima (Job Alert) – samo radnik.
 *
 * Radnik sačuva pretragu (naziv, zanimanje, grad, vrsta angažovanja) i učestalost (dnevno / nedeljno).
 * Jednom dnevno (WP-Cron "smena_obavestenja_sat") dobija imejl sa NOVIM oglasima od prošlog slanja.
 * Čuva se u user meta "smena_obavestenja": [ id => [ naziv, zanimanje, grad, vrsta, ucestalost, poslato ] ].
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_OBAVESTENJA_MAX', 10 );

function smena_obavestenja_ucestalosti() {
	return array(
		'dnevno'  => 'Dnevno',
		'nedeljno' => 'Nedeljno',
	);
}

/**
 * Obaveštenja korisnika.
 */
function smena_obavestenja( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	return array_filter( (array) get_user_meta( $user_id, 'smena_obavestenja', true ), 'is_array' );
}

/**
 * Filteri berze poslova za jedno obaveštenje.
 */
function smena_obavestenje_filteri( $o ) {
	return array(
		'zanimanje' => $o['zanimanje'],
		'grad'      => $o['grad'],
		'vrsta'     => $o['vrsta'],
	);
}

/**
 * Broj otvorenih oglasa koji odgovaraju obaveštenju.
 */
function smena_obavestenje_broj( $o ) {
	return (int) smena_berza_poslova_query( smena_obavestenje_filteri( $o ) )->found_posts;
}

/**
 * Dodaj / obriši obaveštenje.
 */
function smena_handle_obavestenja() {
	list( , $uloga ) = smena_form_guard( 'smena_obavestenja' );
	if ( 'radnik' !== $uloga ) {
		smena_redirect( smena_page_url( 'kontrolna-tabla' ), 'nema_pristup' );
	}
	$uid   = get_current_user_id();
	$lista = smena_obavestenja( $uid );
	// phpcs:disable WordPress.Security.NonceVerification -- nonce u smena_form_guard.
	if ( ! empty( $_POST['obrisi'] ) ) {
		unset( $lista[ sanitize_key( wp_unslash( $_POST['obrisi'] ) ) ] );
		update_user_meta( $uid, 'smena_obavestenja', $lista );
		smena_redirect( smena_page_url( 'obavestenja' ), 'obavestenje_obrisano' );
	}
	if ( count( $lista ) >= SMENA_OBAVESTENJA_MAX ) {
		smena_redirect( smena_page_url( 'obavestenja' ), 'obavestenje_max' );
	}
	$zanimanje  = isset( $_POST['zanimanje'] ) ? sanitize_key( wp_unslash( $_POST['zanimanje'] ) ) : '';
	$vrsta      = isset( $_POST['vrsta'] ) ? sanitize_key( wp_unslash( $_POST['vrsta'] ) ) : '';
	$ucestalost = isset( $_POST['ucestalost'] ) ? sanitize_key( wp_unslash( $_POST['ucestalost'] ) ) : '';
	$o          = array(
		'naziv'      => mb_substr( sanitize_text_field( isset( $_POST['naziv'] ) ? wp_unslash( $_POST['naziv'] ) : '' ), 0, 60 ),
		'zanimanje'  => isset( smena_zanimanja()[ $zanimanje ] ) ? $zanimanje : '',
		'grad'       => mb_substr( sanitize_text_field( isset( $_POST['grad'] ) ? wp_unslash( $_POST['grad'] ) : '' ), 0, 60 ),
		'vrsta'      => isset( smena_vrste_angazovanja()[ $vrsta ] ) ? $vrsta : '',
		'ucestalost' => isset( smena_obavestenja_ucestalosti()[ $ucestalost ] ) ? $ucestalost : 'dnevno',
		'poslato'    => current_time( 'mysql' ), // Šalju se samo oglasi objavljeni posle ovog trenutka.
	);
	// phpcs:enable
	if ( ! $o['naziv'] ) {
		$o['naziv'] = $o['zanimanje'] ? smena_zanimanja()[ $o['zanimanje'] ] : 'Svi oglasi';
	}
	$lista[ 'o' . wp_generate_password( 8, false, false ) ] = $o;
	update_user_meta( $uid, 'smena_obavestenja', $lista );
	smena_redirect( smena_page_url( 'obavestenja' ), 'obavestenje_dodato' );
}
add_action( 'admin_post_smena_obavestenja', 'smena_handle_obavestenja' );

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['obavestenje_dodato']   = array( 'ok', 'Obaveštenje je sačuvano. Javićemo ti imejlom čim se pojave novi oglasi.' );
		$p['obavestenje_obrisano'] = array( 'ok', 'Obaveštenje je obrisano.' );
		$p['obavestenje_max']      = array( 'error', 'Možeš imati najviše ' . SMENA_OBAVESTENJA_MAX . ' obaveštenja.' );
		return $p;
	}
);

/* -------------------------------------------------------------------------
 * Slanje (jednom dnevno)
 * ---------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'smena_obavestenja_sat' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'smena_obavestenja_sat' );
		}
	}
);
add_action( 'smena_obavestenja_sat', 'smena_obavestenja_posalji_sve' );

/**
 * Prođi kroz sve radnike sa obaveštenjima i pošalji imejlove.
 */
function smena_obavestenja_posalji_sve() {
	$korisnici = get_users(
		array(
			'meta_key'     => 'smena_obavestenja', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_compare' => 'EXISTS',
			'fields'       => 'ID',
			'number'       => 2000,
		)
	);
	foreach ( $korisnici as $uid ) {
		smena_obavestenja_posalji( (int) $uid );
	}
}

/**
 * Pošalji jednom korisniku novе oglase za svako obaveštenje kome je došao red.
 * Vraća broj poslatih imejlova.
 */
function smena_obavestenja_posalji( $uid ) {
	$korisnik = get_userdata( $uid );
	$lista    = smena_obavestenja( $uid );
	if ( ! $korisnik || ! $lista ) {
		return 0;
	}
	$poslato = 0;
	$sada    = current_time( 'mysql' );
	foreach ( $lista as $kljuc => $o ) {
		$razmak = 'nedeljno' === $o['ucestalost'] ? 7 * DAY_IN_SECONDS : DAY_IN_SECONDS - HOUR_IN_SECONDS;
		if ( strtotime( $sada ) - strtotime( $o['poslato'] ) < $razmak ) {
			continue;
		}
		$upit  = smena_berza_poslova_query( smena_obavestenje_filteri( $o ) );
		$novi  = array_filter( $upit->posts, fn( $p ) => $p->post_date > $o['poslato'] );
		$lista[ $kljuc ]['poslato'] = $sada;
		if ( ! $novi ) {
			continue;
		}
		$redovi = array();
		foreach ( array_slice( $novi, 0, 10 ) as $p ) {
			$redovi[] = '• ' . smena_label( smena_zanimanja(), smena_meta( $p->ID, 'zanimanje' ) ) . ' – ' . get_the_title( (int) smena_meta( $p->ID, 'poslodavac_id' ) ) . ', ' . smena_meta( $p->ID, 'grad' ) . ', ' . smena_datum_kratko( smena_meta( $p->ID, 'datum' ) ) . "\n  " . get_permalink( $p );
		}
		$telo = "Zdravo,\n\nnovi oglasi za tvoje obaveštenje „" . $o['naziv'] . "\":\n\n" . implode( "\n\n", $redovi )
			. "\n\nSve oglase vidiš ovde: " . add_query_arg( array_filter( smena_obavestenje_filteri( $o ) ), smena_page_url( 'berza-poslova' ) )
			. "\n\nObaveštenja menjaš ili gasiš u kontrolnoj tabli: " . smena_page_url( 'obavestenja' ) . "\n\nTezgarenje";
		if ( smena_email( 'posao_obavestenje', $korisnik->user_email, 'Novi oglasi: ' . $o['naziv'] . ' (' . count( $novi ) . ')', $telo ) ) {
			++$poslato;
		}
	}
	update_user_meta( $uid, 'smena_obavestenja', $lista );
	return $poslato;
}
