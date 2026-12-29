<?php
/**
 * Planer – podaci za kalendare.
 *
 *  - smena_planer_mesec_radnik(): 30 dana od danas (u nedeljama pon–ned) – dostupnost, smene sa Smene, privatne smene.
 *  - smena_planer_mesec_lokal():  oglasi lokala u narednih 30 dana – broj potvrđenih / traženih radnika.
 *
 * Podatke kalendar crta u JS-u (planer/assets/planer.js); isti podaci idu i kroz REST.
 *
 * Deo modula planer/ (vidi planer/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Datumi kalendara: od ponedeljka tekuće nedelje do nedelje u kojoj je poslednji dan perioda.
 * Vraća [ datumi, prvi dan perioda, poslednji dan perioda ].
 */
function smena_planer_datumi() {
	$danas = current_time( 'Y-m-d' );
	$kraj  = gmdate( 'Y-m-d', strtotime( $danas . ' +' . ( SMENA_DOSTUPNOST_DANA - 1 ) . ' days' ) );
	$start = gmdate( 'Y-m-d', strtotime( $danas . ' -' . ( (int) gmdate( 'N', strtotime( $danas ) ) - 1 ) . ' days' ) );
	$stop  = gmdate( 'Y-m-d', strtotime( $kraj . ' +' . ( 7 - (int) gmdate( 'N', strtotime( $kraj ) ) ) . ' days' ) );
	$out   = array();
	for ( $d = $start; $d <= $stop; $d = gmdate( 'Y-m-d', strtotime( $d . ' +1 day' ) ) ) {
		$out[] = $d;
	}
	return array( $out, $danas, $kraj );
}

/**
 * Osnovni podaci o danu (broj, dan u nedelji, mesec).
 */
function smena_planer_dan_osnovno( $datum, $danas, $kraj ) {
	$ts = strtotime( $datum );
	return array(
		'datum'     => $datum,
		'broj'      => (int) gmdate( 'j', $ts ),
		'naslov'    => smena_datum_dugo( $datum ),
		'kratko'    => smena_datum_kratko( $datum ),
		'mesec'     => mb_substr( smena_meseci()[ (int) gmdate( 'n', $ts ) ], 0, 3 ),
		'danas'     => $datum === $danas,
		'u_periodu' => $datum >= $danas && $datum <= $kraj,
	);
}

/**
 * Smene radnika dogovorene preko Tezgarenja, po danu: [ datum => [ [ lokal, smena, vreme, url, chat ] ] ].
 */
function smena_planer_smene_radnika( $radnik_id, $od, $do ) {
	$out = array();
	foreach ( smena_get_prijave( array( 'radnik_id' => $radnik_id, 'status' => array( 'potvrdjena', 'zavrsena' ) ) ) as $prijava ) {
		$oglas = (int) smena_meta( $prijava, 'oglas_id' );
		$datum = (string) smena_meta( $oglas, 'datum' );
		if ( $datum < $od || $datum > $do ) {
			continue;
		}
		$lokal            = (int) smena_meta( $prijava, 'poslodavac_id' );
		$out[ $datum ][] = array(
			'lokal' => get_the_title( $lokal ),
			'smena' => get_the_title( $oglas ),
			'vreme' => explode( ' · ', smena_vreme( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) ) )[0],
			'cena'  => smena_rsd( smena_prijava_cena( $prijava ) ),
			'url'   => get_permalink( $oglas ),
			'chat'  => smena_page_url( 'poruke', array( 'sa' => $lokal, 'oglas_id' => $oglas ) ),
		);
	}
	return $out;
}

/**
 * Kalendar radnika (za JS i REST).
 */
function smena_planer_mesec_radnik( $radnik_id ) {
	list( $datumi, $danas, $kraj ) = smena_planer_datumi();
	$termini = smena_dostupnost_get( $radnik_id );
	$smene   = smena_planer_smene_radnika( $radnik_id, $datumi[0], end( $datumi ) );
	$privatne = array();
	foreach ( smena_privatne_smene( $radnik_id, $datumi[0], end( $datumi ) ) as $p ) {
		$privatne[ $p['datum'] ][] = $p;
	}
	$dani = array();
	foreach ( $datumi as $datum ) {
		$t      = isset( $termini[ $datum ] ) ? $termini[ $datum ] : null;
		$dani[] = smena_planer_dan_osnovno( $datum, $danas, $kraj ) + array(
			'termin'   => $t ? array( 'od' => $t['od'], 'do' => '24:00' === $t['do'] ? '' : $t['do'], 'tekst' => smena_dostupnost_tekst( $t['od_min'], $t['do_min'] ) ) : null,
			'smene'    => isset( $smene[ $datum ] ) ? $smene[ $datum ] : array(),
			'privatne' => isset( $privatne[ $datum ] ) ? $privatne[ $datum ] : array(),
		);
	}
	return $dani;
}

/**
 * Kalendar lokala: oglasi po danu sa brojem potvrđenih radnika.
 */
function smena_planer_mesec_lokal( $lokal_id ) {
	list( $datumi, $danas, $kraj ) = smena_planer_datumi();
	$po_danu = array();
	$oglasi  = smena_upit_ids(
		array(
			'post_type'   => 'oglas',
			'post_status' => array( 'publish', 'draft' ),
			'meta'        => array(
				array( 'key' => 'poslodavac_id', 'value' => $lokal_id ),
				array( 'key' => 'datum', 'value' => array( $datumi[0], end( $datumi ) ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
			),
		)
	);
	foreach ( $oglasi as $oglas ) {
		$potvrdjeni = smena_get_prijave( array( 'oglas_id' => $oglas, 'status' => array( 'potvrdjena', 'zavrsena' ) ) );
		$po_danu[ smena_meta( $oglas, 'datum' ) ][] = array(
			'smena'      => get_the_title( $oglas ),
			'vreme'      => explode( ' · ', smena_vreme( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) ) )[0],
			'potvrdjeno' => count( $potvrdjeni ),
			'trazeno'    => max( 1, (int) smena_meta( $oglas, 'broj_radnika', 1 ) ),
			'radnici'    => array_map( fn( $p ) => get_the_title( (int) smena_meta( $p, 'radnik_id' ) ), $potvrdjeni ),
			'nacrt'      => 'draft' === get_post_status( $oglas ),
			'url'        => smena_page_url( 'moje-smene', array( 'oglas_id' => $oglas ) ),
		);
	}
	$dani = array();
	foreach ( $datumi as $datum ) {
		$dani[] = smena_planer_dan_osnovno( $datum, $danas, $kraj ) + array( 'oglasi' => isset( $po_danu[ $datum ] ) ? $po_danu[ $datum ] : array() );
	}
	return $dani;
}
