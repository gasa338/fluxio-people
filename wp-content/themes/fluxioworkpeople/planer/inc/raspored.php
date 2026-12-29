<?php
/**
 * "Moj raspored" – radnikov ekran za planiranje slobodnih dana i ličnu evidenciju dogovorenih smena.
 *
 *  - Planiranje: narednih SMENA_DOSTUPNOST_DANA (30) dana, uvek od danas (prošli dani nestaju sami).
 *  - Dogovorene smene: potvrđene smene od danas (datum, lokal, vreme, adresa, naknada).
 *  - Evidencija po mesecu: sve dogovorene smene u mesecu + zbir smena, sati i zarade (procena).
 *
 * Ekran vidi samo radnik, i samo svoje podatke. Dokumentacija: docs/RADNIK-DOSTUPNOST.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Statusi koji ulaze u evidenciju (dogovor je postignut). Zbir računa samo potvrđene i završene.
 */
function smena_evidencija_statusi() {
	return array( 'potvrdjena', 'zavrsena', 'otkazana', 'nedolazak' );
}

/**
 * Dogovorene smene radnika u periodu datuma (po datumu oglasa), sortirane po datumu.
 *
 * @return array Niz: [ 'prijava_id', 'oglas_id', 'poslodavac_id', 'status', 'datum', 'od', 'do', 'sati', 'zarada' ].
 */
function smena_raspored_smene( $radnik_id, $od_datuma, $do_datuma, $statusi = array() ) {
	$statusi = $statusi ? $statusi : smena_evidencija_statusi();
	$out     = array();
	foreach ( smena_get_prijave( array( 'radnik_id' => $radnik_id, 'status' => $statusi ) ) as $prijava_id ) {
		$oglas = (int) smena_meta( $prijava_id, 'oglas_id' );
		$datum = (string) smena_meta( $oglas, 'datum' );
		if ( $datum < $od_datuma || $datum > $do_datuma ) {
			continue;
		}
		$od    = smena_meta( $oglas, 'vreme_od' );
		$do    = smena_meta( $oglas, 'vreme_do' );
		$out[] = array(
			'prijava_id'    => (int) $prijava_id,
			'oglas_id'      => $oglas,
			'poslodavac_id' => (int) smena_meta( $prijava_id, 'poslodavac_id' ),
			'status'        => smena_meta( $prijava_id, 'status' ),
			'datum'         => $datum,
			'od'            => $od,
			'do'            => $do,
			'sati'          => smena_sati( $od, $do ),
			'zarada'        => smena_zarada_smene( $oglas, $prijava_id ),
		);
	}
	usort( $out, fn( $a, $b ) => strcmp( $a['datum'] . $a['od'], $b['datum'] . $b['od'] ) );
	return $out;
}

/**
 * Zarada za jednu smenu (procena): po smeni / dnevnica = iznos; po satu = iznos × sati; mesečno = 0 (ne računa se po smeni).
 */
function smena_zarada_smene( $oglas_id, $prijava_id = 0 ) {
	// Dogovorena cena iz četa (ako postoji) ima prednost nad cenom iz oglasa.
	$iznos = $prijava_id ? (float) smena_prijava_cena( $prijava_id ) : (float) smena_meta( $oglas_id, 'naknada', 0 );
	switch ( smena_meta( $oglas_id, 'naknada_tip', 'po-smeni' ) ) {
		case 'po-satu':
			return $iznos * smena_sati( smena_meta( $oglas_id, 'vreme_od' ), smena_meta( $oglas_id, 'vreme_do' ) );
		case 'mesecno':
			return 0;
		default:
			return $iznos;
	}
}

/**
 * Zbir za evidenciju: broj smena, sati i zarada (samo potvrđene i završene).
 */
function smena_raspored_zbir( $smene ) {
	$zbir = array( 'smena' => 0, 'sati' => 0, 'zarada' => 0 );
	foreach ( $smene as $s ) {
		if ( in_array( $s['status'], array( 'potvrdjena', 'zavrsena' ), true ) ) {
			$zbir['smena']++;
			$zbir['sati']   += $s['sati'];
			$zbir['zarada'] += $s['zarada'];
		}
	}
	return $zbir;
}

/**
 * Čuvanje rasporeda (uobičajeno vreme + slobodni dani). Dani sa dogovorenom smenom ostaju kakvi su bili.
 */
function smena_handle_raspored() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_raspored' );
	if ( 'radnik' !== $role ) {
		smena_redirect( smena_page_url( 'moje-smene' ), 'nema_pristup' );
	}
	$data = isset( $_POST['smena'] ) ? (array) $_POST['smena'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification -- sanitizacija u smena_save_fields, nonce u smena_form_guard.
	smena_save_fields( $profile_id, 'radnik', $data, false, 'raspored' );
	smena_redirect( smena_page_url( 'raspored' ), 'raspored_sacuvan' );
}
add_action( 'admin_post_smena_raspored', 'smena_handle_raspored' );
