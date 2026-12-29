<?php
/**
 * Planer – zaštita od preklapanja smena.
 *
 * Radnik ne može da PRIHVATI (ni lokal da potvrdi) smenu koja se vremenski preklapa sa:
 *   - drugom smenom dogovorenom preko Tezgarenja (status "potvrđena"),
 *   - privatnom smenom iz njegovog rasporeda (privatne-smene.php).
 * Smene preko ponoći se računaju ispravno (npr. 21–03 h i sutradan 02–10 h se preklapaju).
 *
 * Kači se na filter "smena_provera_prihvatanja" (čet i Moje smene) i "smena_chat_stanje" (upozorenje u četu).
 *
 * Deo modula planer/ (vidi planer/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Apsolutni minut: broj dana od 1970. × 1440 + minuti u danu (da bi se smene preko ponoći porede jednostavno).
 */
function smena_planer_abs( $datum, $min ) {
	return (int) floor( strtotime( $datum . ' 00:00:00 UTC' ) / DAY_IN_SECONDS ) * 1440 + (int) $min;
}

/**
 * Zauzeti intervali radnika u periodu (± 1 dan zbog smena preko ponoći):
 * niz [ 'od' => abs, 'do' => abs, 'opis' => tekst, 'prijava' => ID ili 0, 'privatna' => bool ].
 */
function smena_planer_intervali( $radnik_id, $od_datuma, $do_datuma, $izuzmi_prijavu = 0 ) {
	$od_datuma = gmdate( 'Y-m-d', strtotime( $od_datuma . ' -1 day' ) );
	$do_datuma = gmdate( 'Y-m-d', strtotime( $do_datuma . ' +1 day' ) );
	$out       = array();

	foreach ( smena_get_prijave( array( 'radnik_id' => $radnik_id, 'status' => array( 'potvrdjena' ) ) ) as $prijava ) {
		if ( (int) $prijava === (int) $izuzmi_prijavu ) {
			continue;
		}
		$oglas = (int) smena_meta( $prijava, 'oglas_id' );
		$datum = (string) smena_meta( $oglas, 'datum' );
		if ( $datum < $od_datuma || $datum > $do_datuma ) {
			continue;
		}
		list( $s, $e ) = smena_opseg_min( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) );
		$out[]         = array(
			'od'       => smena_planer_abs( $datum, $s ),
			'do'       => smena_planer_abs( $datum, $e ),
			'opis'     => get_the_title( (int) smena_meta( $prijava, 'poslodavac_id' ) ) . ', ' . smena_datum_kratko( $datum ) . ' ' . smena_dostupnost_tekst( $s, $e ),
			'prijava'  => (int) $prijava,
			'privatna' => false,
		);
	}
	foreach ( smena_privatne_smene( $radnik_id, $od_datuma, $do_datuma ) as $p ) {
		$out[] = array(
			'od'       => smena_planer_abs( $p['datum'], $p['od_min'] ),
			'do'       => smena_planer_abs( $p['datum'], $p['do_min'] ),
			'opis'     => $p['naziv'] . ', ' . smena_datum_kratko( $p['datum'] ) . ' ' . $p['vreme'] . ' (privatni raspored)',
			'prijava'  => 0,
			'privatna' => true,
		);
	}
	return $out;
}

/**
 * Opis prve smene sa kojom se interval preklapa, ili '' ako nema preklapanja.
 */
function smena_planer_preklapanje( $radnik_id, $datum, $od_min, $do_min, $izuzmi_prijavu = 0 ) {
	$s = smena_planer_abs( $datum, $od_min );
	$e = smena_planer_abs( $datum, $do_min );
	foreach ( smena_planer_intervali( $radnik_id, $datum, $datum, $izuzmi_prijavu ) as $i ) {
		if ( $s < $i['do'] && $i['od'] < $e ) {
			return $i['opis'];
		}
	}
	return '';
}

/**
 * Preklapanje za prijavu (smenu iz oglasa).
 */
function smena_planer_preklapanje_prijave( $prijava_id ) {
	$oglas  = (int) smena_meta( $prijava_id, 'oglas_id' );
	$radnik = (int) smena_meta( $prijava_id, 'radnik_id' );
	list( $s, $e ) = smena_opseg_min( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) );
	return smena_planer_preklapanje( $radnik, (string) smena_meta( $oglas, 'datum' ), $s, $e, $prijava_id );
}

/**
 * Zabrana prihvatanja smene koja se preklapa (radnik ili lokal klikće "Prihvatam" / "Potvrdi").
 * Lokalu se ne otkrivaju detalji privatnog rasporeda radnika.
 */
add_filter(
	'smena_provera_prihvatanja',
	function ( $ok, $prijava_id, $role ) {
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		$preklapanje = smena_planer_preklapanje_prijave( $prijava_id );
		if ( ! $preklapanje ) {
			return $ok;
		}
		return new WP_Error(
			'preklapanje',
			'radnik' === $role
				? 'Ova smena se preklapa sa: ' . $preklapanje . '. Prvo izmeni ili otkaži tu smenu.'
				: 'Radnik je u to vreme već zauzet drugom smenom, pa ova smena ne može da se potvrdi.'
		);
	},
	10,
	3
);

/**
 * Upozorenje u četu pre nego što se klikne "Prihvatam".
 */
add_filter(
	'smena_chat_stanje',
	function ( $s, $razgovor, $role ) {
		$s['preklapanje'] = false;
		if ( empty( $s['ima_oglas'] ) || ! in_array( $s['status'], array( '', 'ceka', 'dogovor' ), true ) ) {
			return $s;
		}
		$oglas = (int) $razgovor['oglas_id'];
		list( $od, $do ) = smena_opseg_min( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) );
		$preklapanje = smena_planer_preklapanje( (int) $razgovor['radnik_id'], (string) smena_meta( $oglas, 'datum' ), $od, $do, (int) $razgovor['prijava_id'] );
		if ( $preklapanje ) {
			$s['preklapanje']  = true;
			$s['status_tekst'] = 'radnik' === $role
				? '⚠ Preklapa se sa tvojom smenom: ' . $preklapanje . '. Ne možeš je prihvatiti dok to ne promeniš.'
				: '⚠ Radnik je u to vreme već zauzet drugom smenom.';
		}
		return $s;
	},
	10,
	3
);
