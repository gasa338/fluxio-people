<?php
/**
 * Upravljanje prijavom od strane ADMINISTRATORA – u bilo kom statusu, i kad su obe strane već potvrdile
 * (npr. opravdan razlog: bolest, zatvoren lokal, greška u oglasu).
 *
 * Šta se dešava pri promeni:
 *  - razlog je obavezan i čuva se u zapisu izmena (meta "admin_izmene", JSON) – vidi se u toku događaja;
 *  - penali: otkazivanje kao administrator = opravdano, BEZ penala; može i otkazivanje na teret radnika ili lokala
 *    (penal kao da su sami otkazali); penal koji je ranije upisan za ovu prijavu može da se poništi (−1);
 *  - završene smene: brojač "zavrsene" na oba profila se povećava/smanjuje kad se ulazi u / izlazi iz statusa "zavrsena";
 *  - potvrda: "potvrdjena" upisuje potvrde obe strane i dogovorenu cenu; "ceka" briše potvrde;
 *  - oglas: popunjenost se preračunava (ako se mesto oslobodi, oglas je ponovo otvoren);
 *  - obaveštenje: sistemska poruka u četu radnika i lokala (stiže i imejlom ako nisu u aplikaciji);
 *  - istorija naloga obe strane dobija zapis (inc/istorija.php, po statusu) + zapis sa razlogom.
 *
 * Deo modula aktivnosti/ (vidi aktivnosti/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Zapis izmena administratora za prijavu (najstarije prvo).
 * Red: [ 'kada', 'ko', 'bilo', 'sada', 'razlog', 'penal' ].
 */
function smena_akt_admin_izmene( $prijava_id ) {
	$izmene = json_decode( (string) smena_meta( $prijava_id, 'admin_izmene' ), true );
	return is_array( $izmene ) ? $izmene : array();
}

/**
 * Penal koji je trenutno upisan zbog ove prijave: [ profil_id, 'otkazivanja'|'nedolasci' ] ili null.
 * (Otkazivanje radnika ili lokala → penal onome ko je otkazao; nedolazak → penal radniku.)
 */
function smena_akt_penal( $prijava_id ) {
	if ( smena_meta( $prijava_id, 'penal_ponisten' ) ) {
		return null;
	}
	$status  = smena_meta( $prijava_id, 'status' );
	$otkazao = smena_meta( $prijava_id, 'otkazao' );
	if ( 'otkazana' === $status && in_array( $otkazao, array( 'radnik', 'poslodavac' ), true ) ) {
		return array( (int) smena_meta( $prijava_id, $otkazao . '_id' ), 'otkazivanja' );
	}
	if ( 'nedolazak' === $status ) {
		return array( (int) smena_meta( $prijava_id, 'radnik_id' ), 'nedolasci' );
	}
	return null;
}

/**
 * Promena statusa od strane administratora.
 *
 * @param int    $prijava_id ID prijave.
 * @param string $nova       Novi status (ključ iz smena_prijava_statusi()).
 * @param string $razlog     Obavezno objašnjenje.
 * @param array  $opcije     'ko' => 'administrator'|'radnik'|'poslodavac' (samo za "otkazana"),
 *                           'penal_nedolazak' => bool (samo za "nedolazak"),
 *                           'ponisti_penal' => bool (poništi penal koji je ranije upisan za ovu prijavu),
 *                           'obavesti' => bool (sistemska poruka u četu obema stranama).
 * @return true|WP_Error
 */
function smena_akt_promeni_status( $prijava_id, $nova, $razlog, $opcije = array() ) {
	$razlog = trim( (string) $razlog );
	if ( 'prijava' !== get_post_type( $prijava_id ) || ! isset( smena_prijava_statusi()[ $nova ] ) ) {
		return new WP_Error( 'greska', 'Nepoznata prijava ili status.' );
	}
	if ( '' === $razlog ) {
		return new WP_Error( 'razlog', 'Upiši razlog izmene – vide ga obe strane i ostaje u zapisu.' );
	}
	$opcije = wp_parse_args( $opcije, array( 'ko' => 'administrator', 'penal_nedolazak' => false, 'ponisti_penal' => false, 'obavesti' => true ) );
	$p      = smena_prijava_data( $prijava_id );
	$bilo   = $p['status'];
	$napomena_penal = array();

	// 1. Penal koji je ranije upisan za ovu prijavu – poništi ako je tako izabrano.
	$stari_penal = smena_akt_penal( $prijava_id );
	if ( $stari_penal && $opcije['ponisti_penal'] ) {
		list( $profil, $vrsta ) = $stari_penal;
		smena_update_meta( $profil, $vrsta, max( 0, (int) smena_meta( $profil, $vrsta, 0 ) - 1 ) );
		$napomena_penal[] = 'poništen penal (' . get_the_title( $profil ) . ', ' . $vrsta . ')';
	}
	smena_update_meta( $prijava_id, 'penal_ponisten', '' );

	// 2. Brojač završenih smena na oba profila.
	if ( 'zavrsena' === $bilo && 'zavrsena' !== $nova ) {
		foreach ( array( $p['radnik_id'], $p['poslodavac_id'] ) as $profil ) {
			smena_update_meta( $profil, 'zavrsene', max( 0, (int) smena_meta( $profil, 'zavrsene', 0 ) - 1 ) );
		}
	} elseif ( 'zavrsena' !== $bilo && 'zavrsena' === $nova ) {
		foreach ( array( $p['radnik_id'], $p['poslodavac_id'] ) as $profil ) {
			smena_update_meta( $profil, 'zavrsene', (int) smena_meta( $profil, 'zavrsene', 0 ) + 1 );
		}
	}

	// 3. Polja koja zavise od statusa.
	if ( 'ceka' === $nova ) {
		smena_update_meta( $prijava_id, 'potvrda_radnik', '' );
		smena_update_meta( $prijava_id, 'potvrda_poslodavac', '' );
	}
	if ( in_array( $nova, array( 'potvrdjena', 'zavrsena', 'nedolazak' ), true ) ) {
		smena_update_meta( $prijava_id, 'potvrda_radnik', 1 );
		smena_update_meta( $prijava_id, 'potvrda_poslodavac', 1 );
		if ( ! (int) smena_meta( $prijava_id, 'naknada_dogovor' ) ) {
			smena_update_meta( $prijava_id, 'naknada_dogovor', smena_prijava_cena( $prijava_id ) );
		}
	}
	if ( 'otkazana' === $nova ) {
		$ko = in_array( $opcije['ko'], array( 'radnik', 'poslodavac' ), true ) ? $opcije['ko'] : 'administrator';
		smena_update_meta( $prijava_id, 'otkazao', $ko );
		smena_update_meta( $prijava_id, 'razlog', $razlog );
		if ( 'administrator' !== $ko ) {
			$profil = 'radnik' === $ko ? $p['radnik_id'] : $p['poslodavac_id'];
			smena_dodaj_penal( $profil, 'otkazivanja' );
			$napomena_penal[] = 'penal za otkazivanje (' . get_the_title( $profil ) . ')';
		} else {
			$napomena_penal[] = 'opravdano, bez penala';
		}
	} elseif ( 'nedolazak' === $nova ) {
		smena_update_meta( $prijava_id, 'otkazao', '' );
		smena_update_meta( $prijava_id, 'razlog', $razlog );
		if ( $opcije['penal_nedolazak'] ) {
			smena_dodaj_penal( $p['radnik_id'], 'nedolasci' );
			$napomena_penal[] = 'penal za nedolazak (' . get_the_title( $p['radnik_id'] ) . ')';
		} else {
			smena_update_meta( $prijava_id, 'penal_ponisten', 1 ); // Nedolazak bez penala (opravdan).
			$napomena_penal[] = 'nedolazak bez penala';
		}
	} else {
		smena_update_meta( $prijava_id, 'otkazao', '' );
		smena_update_meta( $prijava_id, 'razlog', '' );
	}

	// 4. Zapis izmene (pre promene statusa, da se vidi u toku događaja).
	$izmene   = smena_akt_admin_izmene( $prijava_id );
	$korisnik = wp_get_current_user();
	$izmene[] = array(
		'kada'   => current_time( 'mysql' ),
		'ko'     => $korisnik && $korisnik->exists() ? $korisnik->display_name : 'sistem',
		'bilo'   => $bilo,
		'sada'   => $nova,
		'razlog' => $razlog,
		'penal'  => implode( ', ', $napomena_penal ),
	);
	smena_update_meta( $prijava_id, 'admin_izmene', wp_json_encode( $izmene, JSON_UNESCAPED_UNICODE ) );

	// 5. Novi status (istorija naloga obe strane se upisuje sama – inc/istorija.php) + popunjenost oglasa.
	smena_update_meta( $prijava_id, 'status', $nova );
	smena_oglas_update_popunjen( $p['oglas_id'] );

	// 6. Zapis sa razlogom u istoriji naloga obe strane.
	$tekst = 'Administrator Tezgarenja: ' . smena_label( smena_prijava_statusi(), $bilo ) . ' → ' . smena_label( smena_prijava_statusi(), $nova ) . ' (smena „' . get_the_title( $p['oglas_id'] ) . '“). Razlog: ' . $razlog;
	smena_istorija_dodaj( $p['radnik_id'], 'admin_izmena', $tekst, $prijava_id );
	smena_istorija_dodaj( $p['poslodavac_id'], 'admin_izmena', $tekst, $prijava_id );

	// 7. Obaveštenje u četu (i imejlom, ako nisu u aplikaciji – chat/inc/obavestenja.php).
	if ( $opcije['obavesti'] && function_exists( 'smena_chat_razgovor' ) ) {
		$razgovor = smena_chat_razgovor( $p['radnik_id'], $p['poslodavac_id'], $p['oglas_id'], true );
		if ( $razgovor ) {
			smena_chat_upisi( (int) $razgovor['id'], 'sistem', 'info', $tekst );
		}
	}

	do_action( 'smena_akt_status_promenjen', $prijava_id, $bilo, $nova, $razlog );
	return true;
}

/**
 * Obrada forme sa ekrana detalja (admin-post.php?action=smena_akt_status).
 */
add_action(
	'admin_post_smena_akt_status',
	function () {
		$id = isset( $_POST['prijava'] ) ? absint( $_POST['prijava'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_akt_status_' . $id );
		// phpcs:disable WordPress.Security.NonceVerification -- provereno iznad (check_admin_referer).
		$rezultat = smena_akt_promeni_status(
			$id,
			isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '',
			isset( $_POST['razlog'] ) ? sanitize_textarea_field( wp_unslash( $_POST['razlog'] ) ) : '',
			array(
				'ko'              => isset( $_POST['ko'] ) ? sanitize_key( $_POST['ko'] ) : 'administrator',
				'penal_nedolazak' => ! empty( $_POST['penal_nedolazak'] ),
				'ponisti_penal'   => ! empty( $_POST['ponisti_penal'] ),
				'obavesti'        => ! empty( $_POST['obavesti'] ),
			)
		);
		// phpcs:enable
		$args = array( 'prijava' => $id );
		if ( is_wp_error( $rezultat ) ) {
			$args['greska'] = rawurlencode( $rezultat->get_error_message() );
		} else {
			$args['sacuvano'] = empty( $_POST['obavesti'] ) ? 1 : 2; // 2 = obe strane obaveštene. phpcs:ignore WordPress.Security.NonceVerification
		}
		wp_safe_redirect( smena_akt_url( $args ) . '#upravljanje' );
		exit;
	}
);
