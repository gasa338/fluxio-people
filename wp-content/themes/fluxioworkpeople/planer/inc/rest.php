<?php
/**
 * Planer – REST API za iskačući prozor u "Moj raspored" (bez ponovnog učitavanja strane).
 *
 *   GET  /wp-json/smena/v1/planer                     kalendar (30 dana)
 *   POST /wp-json/smena/v1/planer/dan                 dostupnost dana: datum, slobodan (0/1), od, do, ponovi (0/1 – isti dan u nedelji do kraja perioda)
 *   POST /wp-json/smena/v1/planer/uobicajeno          uobičajeno vreme: od, do
 *   POST /wp-json/smena/v1/planer/privatna            privatna smena: datum, od, do, naziv, napomena (Privatni raspored)
 *   POST /wp-json/smena/v1/planer/privatna-obrisi     id
 *
 * Samo prijavljeni RADNIK, samo svoji podaci, uz WordPress nonce (X-WP-Nonce) i najviše 60 izmena u minuti.
 * Svaki odgovor vraća ceo kalendar, pa JS samo ponovo iscrta mrežu.
 *
 * Deo modula planer/ (vidi planer/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Odgovor: kalendar + stanje paketa.
 */
function smena_planer_odgovor( $radnik_id, $dodatno = array() ) {
	return rest_ensure_response(
		array(
			'dani'       => smena_planer_mesec_radnik( $radnik_id ),
			'plus'       => smena_ima_raspored_plus( $radnik_id ),
			'uobicajeno' => array( 'od' => (string) smena_meta( $radnik_id, 'sati_od' ), 'do' => (string) smena_meta( $radnik_id, 'sati_do' ) ),
		) + $dodatno
	);
}

/**
 * Ograničenje izmena (60 u minuti po korisniku).
 */
function smena_planer_ograniceno() {
	$kljuc = 'smena_planer_limit_' . get_current_user_id();
	$broj  = (int) get_transient( $kljuc );
	if ( $broj >= 60 ) {
		return true;
	}
	set_transient( $kljuc, $broj + 1, MINUTE_IN_SECONDS );
	return false;
}

add_action(
	'rest_api_init',
	function () {
		$samo_radnik = function () {
			return is_user_logged_in() && 'radnik' === smena_current_role() && smena_current_profile_id();
		};
		$izmena = function ( $povratni ) {
			return function ( WP_REST_Request $req ) use ( $povratni ) {
				if ( smena_planer_ograniceno() ) {
					return new WP_Error( 'smena_planer', 'Previše izmena odjednom. Sačekaj malo.', array( 'status' => 429 ) );
				}
				return $povratni( $req, smena_current_profile_id() );
			};
		};

		register_rest_route(
			'smena/v1',
			'/planer',
			array(
				'methods'             => 'GET',
				'permission_callback' => $samo_radnik,
				'callback'            => fn() => smena_planer_odgovor( smena_current_profile_id() ),
			)
		);

		register_rest_route(
			'smena/v1',
			'/planer/dan',
			array(
				'methods'             => 'POST',
				'permission_callback' => $samo_radnik,
				'args'                => array(
					'datum'    => array( 'type' => 'string', 'required' => true, 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
					'slobodan' => array( 'type' => 'boolean', 'default' => true ),
					'od'       => array( 'type' => 'string', 'default' => '', 'pattern' => '^(\d{2}:\d{2})?$' ),
					'do'       => array( 'type' => 'string', 'default' => '', 'pattern' => '^(\d{2}:\d{2})?$' ),
					'ponovi'   => array( 'type' => 'boolean', 'default' => false ),
				),
				'callback'            => $izmena(
					function ( $req, $radnik ) {
						$datumi = array( $req['datum'] );
						if ( $req['ponovi'] ) { // Isti dan u nedelji, svake nedelje do kraja perioda.
							$kraj = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +' . ( SMENA_DOSTUPNOST_DANA - 1 ) . ' days' ) );
							for ( $d = gmdate( 'Y-m-d', strtotime( $req['datum'] . ' +7 days' ) ); $d <= $kraj; $d = gmdate( 'Y-m-d', strtotime( $d . ' +7 days' ) ) ) {
								$datumi[] = $d;
							}
						}
						foreach ( $datumi as $d ) {
							$rez = smena_dostupnost_postavi_dan( $radnik, $d, (bool) $req['slobodan'], $req['od'], $req['do'] );
							if ( is_wp_error( $rez ) ) {
								return $rez;
							}
						}
						return smena_planer_odgovor( $radnik, array( 'poruka' => count( $datumi ) > 1 ? 'Sačuvano za ' . count( $datumi ) . ' dana.' : 'Sačuvano.' ) );
					}
				),
			)
		);

		register_rest_route(
			'smena/v1',
			'/planer/uobicajeno',
			array(
				'methods'             => 'POST',
				'permission_callback' => $samo_radnik,
				'args'                => array(
					'od' => array( 'type' => 'string', 'default' => '', 'pattern' => '^(\d{2}:\d{2})?$' ),
					'do' => array( 'type' => 'string', 'default' => '', 'pattern' => '^(\d{2}:\d{2})?$' ),
				),
				'callback'            => $izmena(
					function ( $req, $radnik ) {
						smena_update_meta( $radnik, 'sati_od', $req['od'] );
						smena_update_meta( $radnik, 'sati_do', $req['do'] );
						return smena_planer_odgovor( $radnik, array( 'poruka' => 'Uobičajeno vreme je sačuvano.' ) );
					}
				),
			)
		);

		register_rest_route(
			'smena/v1',
			'/planer/privatna',
			array(
				'methods'             => 'POST',
				'permission_callback' => $samo_radnik,
				'args'                => array(
					'datum'    => array( 'type' => 'string', 'required' => true, 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
					'od'       => array( 'type' => 'string', 'required' => true, 'pattern' => '^\d{2}:\d{2}$' ),
					'do'       => array( 'type' => 'string', 'required' => true, 'pattern' => '^\d{2}:\d{2}$' ),
					'naziv'    => array( 'type' => 'string', 'required' => true ),
					'napomena' => array( 'type' => 'string', 'default' => '' ),
				),
				'callback'            => $izmena(
					function ( $req, $radnik ) {
						$rez = smena_privatna_dodaj( $radnik, $req['datum'], $req['od'], $req['do'], $req['naziv'], $req['napomena'] );
						if ( is_wp_error( $rez ) ) {
							return $rez;
						}
						return smena_planer_odgovor( $radnik, array( 'poruka' => $rez['upozorenje'] ? $rez['upozorenje'] : 'Smena je dodata u tvoj raspored.' ) );
					}
				),
			)
		);

		register_rest_route(
			'smena/v1',
			'/planer/privatna-obrisi',
			array(
				'methods'             => 'POST',
				'permission_callback' => $samo_radnik,
				'args'                => array( 'id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ) ),
				'callback'            => $izmena(
					function ( $req, $radnik ) {
						return smena_privatna_obrisi( $radnik, $req['id'] )
							? smena_planer_odgovor( $radnik, array( 'poruka' => 'Smena je obrisana.' ) )
							: new WP_Error( 'smena_planer', 'Smena nije pronađena.', array( 'status' => 404 ) );
					}
				),
			)
		);
	}
);
