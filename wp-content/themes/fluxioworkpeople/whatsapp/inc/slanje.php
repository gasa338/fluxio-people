<?php
/**
 * WhatsApp obaveštenja preko WhatsApp Business Cloud API-ja (Meta).
 *
 * Poslovna poruka korisniku se šalje preko ODOBRENOG ŠABLONA (Meta pravilo za poruke koje pokreće firma).
 * Šablon (npr. "nova_poruka") ima dva parametra: {{1}} = ko je poslao poruku, {{2}} = link na razgovor.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Podešavanja (Tezgarenje → WhatsApp).
 */
function smena_wa_podesavanja() {
	return wp_parse_args(
		get_option( 'smena_whatsapp', array() ),
		array(
			'ukljuceno'       => 0,
			'phone_number_id' => '',
			'token'           => '',
			'sablon'          => 'nova_poruka',
			'jezik'           => 'sr',
			'api'             => 'v21.0',
		)
	);
}

/**
 * Da li je slanje uključeno i podešeno.
 */
function smena_wa_aktivan() {
	$p = smena_wa_podesavanja();
	return ! empty( $p['ukljuceno'] ) && $p['phone_number_id'] && $p['token'] && $p['sablon'];
}

/**
 * Broj telefona u međunarodnom obliku bez "+" (Meta format): "064 123 4567" → "381641234567".
 * Vraća '' ako broj nije ispravan.
 */
function smena_wa_broj( $telefon ) {
	$b = preg_replace( '/\D+/', '', (string) $telefon );
	if ( 0 === strpos( $b, '00' ) ) {
		$b = substr( $b, 2 );
	} elseif ( 0 === strpos( $b, '0' ) ) {
		$b = '381' . substr( $b, 1 ); // Domaći broj (Srbija).
	} elseif ( preg_match( '/^6\d{7,8}$/', $b ) ) {
		$b = '381' . $b; // "64 123 4567" bez nule.
	}
	return preg_match( '/^[1-9]\d{7,14}$/', $b ) ? $b : '';
}

/**
 * Pošalji šablonsku poruku. $parametri = [ '{{1}}', '{{2}}' … ] redom.
 *
 * @return true|WP_Error
 */
function smena_wa_posalji( $broj, $parametri, $opis = '' ) {
	$p    = smena_wa_podesavanja();
	$broj = smena_wa_broj( $broj );
	if ( ! $broj ) {
		smena_wa_dnevnik_upis( '', $opis, 'neispravan broj' );
		return new WP_Error( 'smena_wa_broj', 'Neispravan broj telefona.' );
	}
	$telo = array(
		'messaging_product' => 'whatsapp',
		'to'                => $broj,
		'type'              => 'template',
		'template'          => array(
			'name'       => $p['sablon'],
			'language'   => array( 'code' => $p['jezik'] ),
			'components' => array(
				array(
					'type'       => 'body',
					'parameters' => array_map( fn( $t ) => array( 'type' => 'text', 'text' => mb_substr( (string) $t, 0, 120 ) ), array_values( $parametri ) ),
				),
			),
		),
	);
	$odgovor = wp_remote_post(
		'https://graph.facebook.com/' . rawurlencode( $p['api'] ) . '/' . rawurlencode( $p['phone_number_id'] ) . '/messages',
		array(
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Bearer ' . $p['token'],
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $telo ),
		)
	);
	if ( is_wp_error( $odgovor ) ) {
		smena_wa_dnevnik_upis( $broj, $opis, 'greška: ' . $odgovor->get_error_message() );
		return $odgovor;
	}
	$kod = (int) wp_remote_retrieve_response_code( $odgovor );
	if ( $kod < 200 || $kod >= 300 ) {
		$json   = json_decode( wp_remote_retrieve_body( $odgovor ), true );
		$poruka = isset( $json['error']['message'] ) ? $json['error']['message'] : 'HTTP ' . $kod;
		smena_wa_dnevnik_upis( $broj, $opis, 'greška: ' . $poruka );
		return new WP_Error( 'smena_wa_api', $poruka );
	}
	smena_wa_dnevnik_upis( $broj, $opis, 'poslato' );
	return true;
}

/**
 * Dnevnik WhatsApp poruka (poslednjih 200; broj se čuva delimično sakriven).
 */
function smena_wa_dnevnik() {
	return (array) get_option( 'smena_wa_dnevnik', array() );
}

function smena_wa_dnevnik_upis( $broj, $opis, $status ) {
	$d = smena_wa_dnevnik();
	array_unshift(
		$d,
		array(
			'vreme'  => current_time( 'mysql' ),
			'broj'   => $broj ? substr( $broj, 0, 6 ) . '•••' . substr( $broj, -2 ) : '–',
			'opis'   => mb_substr( (string) $opis, 0, 150 ),
			'status' => mb_substr( (string) $status, 0, 200 ),
		)
	);
	update_option( 'smena_wa_dnevnik', array_slice( $d, 0, 200 ), false );
}

/* -------------------------------------------------------------------------
 * Nova poruka u četu → WhatsApp (ista pravila kao imejl: samo ako korisnik nije u aplikaciji,
 * najviše jednom u 15 minuta po razgovoru – akcija smena_cet_van_aplikacije u chat/inc/obavestenja.php)
 * ---------------------------------------------------------------------- */

/**
 * Da li je korisnik (profil) uključio WhatsApp obaveštenja i ima ispravan broj.
 */
function smena_wa_profil_broj( $profil_id ) {
	if ( ! smena_meta( $profil_id, 'whatsapp' ) ) {
		return '';
	}
	return smena_wa_broj( smena_meta( $profil_id, 'telefon' ) );
}

add_action(
	'smena_cet_van_aplikacije',
	function ( $profil_id, $od_profila, $razgovor, $od, $link ) {
		if ( ! smena_wa_aktivan() ) {
			return;
		}
		$broj = smena_wa_profil_broj( $profil_id );
		if ( ! $broj ) {
			return;
		}
		$ko = 'sistem' === $od ? 'Tezgarenje (dogovor o smeni)' : get_the_title( $od_profila );
		smena_wa_posalji( $broj, array( $ko, $link ), 'Nova poruka u četu: ' . $ko );
	},
	10,
	5
);

/**
 * Polje u profilu (radnik i lokal), odmah posle broja telefona – samo kad je WhatsApp uključen u administraciji.
 */
add_filter(
	'smena_fields',
	function ( $polja, $tip ) {
		if ( ! in_array( $tip, array( 'radnik', 'poslodavac' ), true ) || ! isset( $polja['telefon'] ) || ! smena_wa_aktivan() ) {
			return $polja;
		}
		$novo = array();
		foreach ( $polja as $k => $v ) {
			$novo[ $k ] = $v;
			if ( 'telefon' === $k ) {
				$novo['whatsapp'] = array(
					'label' => 'Obaveštenja o novim porukama i na WhatsApp',
					'type'  => 'checkbox',
					'help'  => 'Na broj telefona iznad. Stiže samo kad nisi u aplikaciji, najviše jedno u 15 minuta po razgovoru. Isključuješ kad hoćeš.',
				) + ( isset( $v['section'] ) ? array( 'section' => $v['section'] ) : array() );
			}
		}
		return $novo;
	},
	10,
	2
);
