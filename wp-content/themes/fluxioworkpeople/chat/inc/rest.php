<?php
/**
 * Čet – REST API /wp-json/smena/v1/chat (cookie autentikacija + X-WP-Nonce).
 *
 * Deo modula chat/ (vidi chat/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * REST API: /wp-json/smena/v1/chat (cookie autentikacija + X-WP-Nonce)
 * ---------------------------------------------------------------------- */

/**
 * Razgovor iz zahteva: ?r=ID ili ?sa=ID&oglas_id=ID. $napravi = napravi ako ne postoji.
 * Vraća [ razgovor (ili null), uloga, [ radnik, poslodavac, oglas ] ] ili WP_Error.
 */
function smena_chat_iz_zahteva( WP_REST_Request $req, $napravi = false ) {
	$r = (int) $req->get_param( 'r' );
	if ( $r ) {
		$razgovor = smena_chat_razgovor_po_id( $r );
		$uloga    = smena_chat_moja_uloga( $razgovor );
		if ( ! $uloga ) {
			return new WP_Error( 'smena_chat', 'Nemaš pristup ovom razgovoru.', array( 'status' => 403 ) );
		}
		return array( $razgovor, $uloga, array( (int) $razgovor['radnik_id'], (int) $razgovor['poslodavac_id'], (int) $razgovor['oglas_id'] ) );
	}
	$par = smena_chat_proveri_par( $req->get_param( 'sa' ), $req->get_param( 'oglas_id' ) );
	if ( is_wp_error( $par ) ) {
		return $par;
	}
	$razgovor = smena_chat_razgovor( $par[0], $par[1], $par[2], $napravi );
	return array( $razgovor, smena_current_role(), $par );
}

/**
 * Odgovor: nove poruke + stanje pregovora.
 */
function smena_chat_odgovor( $razgovor, $uloga, $posle ) {
	if ( ! $razgovor ) {
		return array( 'r' => 0, 'poruke' => array(), 'stanje' => null );
	}
	$poruke = array_map( 'smena_chat_za_prikaz', smena_chat_poruke( (int) $razgovor['id'], (int) $posle ) );
	smena_chat_procitano( $razgovor, $uloga );
	return array(
		'r'      => (int) $razgovor['id'],
		'poruke' => $poruke,
		'stanje' => smena_chat_stanje( smena_chat_razgovor_po_id( (int) $razgovor['id'] ), $uloga ),
	);
}

add_action(
	'rest_api_init',
	function () {
		$samo_ulogovani = function () {
			return is_user_logged_in() && smena_current_role() && smena_current_profile_id();
		};
		$id_arg = array(
			'r'        => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
			'sa'       => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
			'oglas_id' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
		);

		// Čitanje: nove poruke posle ID-a + stanje + online status.
		register_rest_route(
			'smena/v1',
			'/chat',
			array(
				'methods'             => 'GET',
				'permission_callback' => $samo_ulogovani,
				'args'                => $id_arg + array( 'posle' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ),
				'callback'            => function ( WP_REST_Request $req ) {
					smena_chat_aktivnost();
					$x = smena_chat_iz_zahteva( $req );
					if ( is_wp_error( $x ) ) {
						return $x;
					}
					return rest_ensure_response( smena_chat_odgovor( $x[0], $x[1], $req->get_param( 'posle' ) ) );
				},
			)
		);

		// Slanje poruke (samo tekst).
		register_rest_route(
			'smena/v1',
			'/chat/poruka',
			array(
				'methods'             => 'POST',
				'permission_callback' => $samo_ulogovani,
				'args'                => $id_arg + array(
					'tekst' => array( 'type' => 'string', 'required' => true ),
					'posle' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					smena_chat_aktivnost();
					if ( $req->get_file_params() ) {
						return new WP_Error( 'smena_chat', 'Fajlovi se ne mogu slati u četu.', array( 'status' => 400 ) );
					}
					if ( 'poslodavac' === smena_current_role() && ! smena_poslodavac_aktivan() ) {
						return new WP_Error( 'smena_chat', 'Čet sa radnicima je deo pretplate poslodavca.', array( 'status' => 402 ) );
					}
					$tekst = smena_chat_ocisti( $req->get_param( 'tekst' ) );
					if ( is_wp_error( $tekst ) ) {
						return $tekst;
					}
					if ( smena_chat_ograniceno() ) {
						return new WP_Error( 'smena_chat', 'Šalješ poruke prebrzo. Sačekaj malo.', array( 'status' => 429 ) );
					}
					$x = smena_chat_iz_zahteva( $req, true );
					if ( is_wp_error( $x ) ) {
						return $x;
					}
					smena_chat_upisi( (int) $x[0]['id'], $x[1], 'tekst', $tekst );
					return rest_ensure_response( smena_chat_odgovor( smena_chat_razgovor_po_id( (int) $x[0]['id'] ), $x[1], $req->get_param( 'posle' ) ) );
				},
			)
		);

		// Pregovor: prihvatam / odbijam / nova cena.
		register_rest_route(
			'smena/v1',
			'/chat/pregovor',
			array(
				'methods'             => 'POST',
				'permission_callback' => $samo_ulogovani,
				'args'                => $id_arg + array(
					'akcija' => array( 'type' => 'string', 'enum' => array( 'prihvati', 'odbij', 'cena' ), 'required' => true ),
					'iznos'  => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
					'posle'  => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
				),
				'callback'            => function ( WP_REST_Request $req ) {
					smena_chat_aktivnost();
					if ( smena_chat_ograniceno() ) {
						return new WP_Error( 'smena_chat', 'Previše zahteva. Sačekaj malo.', array( 'status' => 429 ) );
					}
					$x = smena_chat_iz_zahteva( $req, true );
					if ( is_wp_error( $x ) ) {
						return $x;
					}
					$rez = smena_chat_pregovor( $x[0], $x[1], $req->get_param( 'akcija' ), $req->get_param( 'iznos' ) );
					if ( is_wp_error( $rez ) ) {
						return $rez;
					}
					return rest_ensure_response( smena_chat_odgovor( smena_chat_razgovor_po_id( (int) $x[0]['id'] ), $x[1], $req->get_param( 'posle' ) ) );
				},
			)
		);
	}
);
