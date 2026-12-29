<?php
/**
 * Čet – pregovor o smeni: stanje, prihvatam / odbijam / nova cena, veza sa prijavama.
 *
 * Deo modula chat/ (vidi chat/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Pregovor o smeni (prihvatam / odbijam / nova cena)
 * ---------------------------------------------------------------------- */

/**
 * Stanje pregovora za prikaz u četu (iz ugla $role).
 */
function smena_chat_stanje( $razgovor, $role ) {
	$oglas = (int) $razgovor['oglas_id'];
	$druga = 'radnik' === $role ? 'poslodavac' : 'radnik';
	$s     = array(
		'ima_oglas'      => (bool) $oglas,
		'status'         => '',
		'status_tekst'   => '',
		'cena'           => $oglas ? (int) smena_meta( $oglas, 'naknada', 0 ) : 0,
		'cena_tekst'     => '',
		'predlog_od'     => '',
		'moja_potvrda'   => false,
		'druga_potvrda'  => false,
		'mesta_slobodno' => $oglas ? smena_oglas_slobodna_mesta( $oglas ) : 0,
		'mesta_ukupno'   => $oglas ? max( 1, (int) smena_meta( $oglas, 'broj_radnika', 1 ) ) : 0,
		'moze_pregovor'  => false,
		'druga_online'   => smena_chat_online( (int) $razgovor[ $druga . '_id' ] ),
		'druga_status'   => smena_chat_status_tekst( (int) $razgovor[ $druga . '_id' ] ),
		'procitao_druga' => (int) $razgovor[ 'procitao_' . $druga ],
		'moze_pisati'    => 'radnik' === $role || smena_poslodavac_aktivan(),
	);
	if ( ! $oglas ) {
		return $s;
	}
	$prijava = (int) $razgovor['prijava_id'];
	if ( $prijava ) {
		$p                   = smena_prijava_data( $prijava );
		$s['status']         = $p['status'];
		$s['cena']           = smena_prijava_cena( $prijava );
		$s['predlog_od']     = (string) smena_meta( $prijava, 'predlog_od' );
		$s['moja_potvrda']   = (bool) $p[ 'potvrda_' . $role ];
		$s['druga_potvrda']  = (bool) $p[ 'potvrda_' . $druga ];
	}
	// Pregovor je otvoren dok smena nije prošla, nije zaključena i ima slobodnog mesta.
	$otvoren            = in_array( $s['status'], array( '', 'ceka', 'dogovor' ), true ) && smena_meta( $oglas, 'datum' ) >= current_time( 'Y-m-d' ) && $s['mesta_slobodno'] > 0;
	$s['moze_pregovor'] = $otvoren && $s['moze_pisati'] && 'publish' === get_post_status( $oglas );
	$s['cena_tekst']    = smena_rsd( $s['cena'] ) . ' / ' . smena_label( smena_naknada_tipovi(), smena_meta( $oglas, 'naknada_tip', 'po-smeni' ) );

	if ( 'potvrdjena' === $s['status'] ) {
		$s['status_tekst'] = 'Smena je dogovorena ✓';
	} elseif ( in_array( $s['status'], array( 'odbijena', 'povucena' ), true ) ) {
		$s['status_tekst'] = 'Pregovor je završen – ponuda je odbijena.';
	} elseif ( $s['status'] && ! in_array( $s['status'], array( 'ceka', 'dogovor' ), true ) ) {
		$s['status_tekst'] = smena_label( smena_prijava_statusi(), $s['status'] );
	} elseif ( ! $s['mesta_slobodno'] ) {
		$s['status_tekst'] = 'Sva mesta na ovoj smeni su popunjena – pregovor više nije moguć.';
	} elseif ( $s['moja_potvrda'] && ! $s['druga_potvrda'] ) {
		$s['status_tekst'] = 'Prihvatio si – čeka se druga strana.';
	} elseif ( ! $s['moja_potvrda'] && $s['druga_potvrda'] ) {
		$s['status_tekst'] = 'Druga strana je prihvatila – na tebi je da prihvatiš ili odbiješ.';
	} else {
		$s['status_tekst'] = 'Dogovorite detalje. Smena važi kad je obe strane prihvate.';
	}
	return apply_filters( 'smena_chat_stanje', $s, $razgovor, $role );
}

/**
 * Pregovor: $akcija = 'prihvati' | 'odbij' | 'cena'. Vraća true ili WP_Error.
 */
function smena_chat_pregovor( $razgovor, $role, $akcija, $iznos = 0 ) {
	$oglas  = (int) $razgovor['oglas_id'];
	$radnik = (int) $razgovor['radnik_id'];
	$s      = smena_chat_stanje( $razgovor, $role );
	$ime    = get_the_title( (int) $razgovor[ $role . '_id' ] );

	if ( ! $oglas || ! $s['moze_pregovor'] ) {
		return new WP_Error( 'smena_chat', 'Pregovor za ovu smenu nije moguć.', array( 'status' => 409 ) );
	}
	$blok = smena_moze_dalje( (int) $razgovor[ $role . '_id' ], $role );
	if ( $blok && 'odbij' !== $akcija ) {
		return new WP_Error( 'smena_chat', smena_messages()[ $blok ][1], array( 'status' => 403 ) );
	}

	// Prijava se pravi tek kad pregovor počne (prihvatanje ili nova cena).
	$prijava = (int) $razgovor['prijava_id'];
	if ( ! $prijava || ! in_array( smena_meta( $prijava, 'status' ), array( 'ceka', 'dogovor' ), true ) ) {
		if ( 'odbij' === $akcija ) {
			smena_chat_upisi( $razgovor['id'], 'sistem', 'odbio', $ime . ' nije zainteresovan za ovu smenu.' );
			return true;
		}
		$prijava = smena_create_prijava( 'radnik' === $role ? 'prijava' : 'poziv', $oglas, $radnik );
		if ( is_wp_error( $prijava ) && 'nije_za_zanimanje' === $prijava->get_error_code() ) {
			// Kuvar ne može sam da se prijavi na oglas za šankera; lokal ga može pozvati (poziv nije ograničen).
			return new WP_Error( 'smena_chat', 'Ovaj oglas traži drugo zanimanje od onog u tvom profilu. Lokal može da te pozove na smenu, ili dodaj zanimanje u profil.', array( 'status' => 409 ) );
		}
		if ( is_wp_error( $prijava ) ) {
			$prijava = smena_chat_nadji_prijavu( $oglas, $radnik );
		}
		if ( ! $prijava ) {
			return new WP_Error( 'smena_chat', 'Prijava ne može da se napravi.', array( 'status' => 409 ) );
		}
		smena_chat_postavi_prijavu( $razgovor['id'], $prijava );
	}
	$druga = 'radnik' === $role ? 'poslodavac' : 'radnik';

	switch ( $akcija ) {
		case 'cena':
			$iznos = (int) $iznos;
			if ( $iznos < 1 || $iznos > 10000000 ) {
				return new WP_Error( 'smena_chat', 'Upiši cenu u dinarima (ceo broj).', array( 'status' => 400 ) );
			}
			// Nova cena poništava ranija prihvatanja: predlagač je prihvata, druga strana mora ponovo.
			smena_update_meta( $prijava, 'naknada_predlog', $iznos );
			smena_update_meta( $prijava, 'predlog_od', $role );
			smena_update_meta( $prijava, 'potvrda_' . $role, 1 );
			smena_update_meta( $prijava, 'potvrda_' . $druga, '' );
			smena_update_meta( $prijava, 'status', 'dogovor' );
			smena_chat_upisi( $razgovor['id'], $role, 'cena', $ime . ' predlaže cenu ' . smena_rsd( $iznos ) . ' / ' . smena_label( smena_naknada_tipovi(), smena_meta( $oglas, 'naknada_tip', 'po-smeni' ) ) . '.', $iznos );
			return true;

		case 'odbij':
			$p = smena_prijava_data( $prijava );
			smena_update_meta( $prijava, 'status', $role === smena_prijava_primalac( $p ) ? 'odbijena' : 'povucena' );
			smena_chat_upisi( $razgovor['id'], $role, 'odbio', $ime . ' je odbio smenu. Pregovor je završen bez posledica.' );
			return true;

		case 'prihvati':
			if ( ! smena_meta( $prijava, 'potvrda_' . $druga ) && 'poslodavac' === $role && ! smena_oglas_slobodna_mesta( $oglas ) ) {
				return new WP_Error( 'smena_chat', 'Sva mesta na ovoj smeni su već popunjena.', array( 'status' => 409 ) );
			}
			// Provera pre prihvatanja (npr. preklapanje sa drugom smenom radnika – modul planer/).
			$provera = apply_filters( 'smena_provera_prihvatanja', true, $prijava, $role );
			if ( is_wp_error( $provera ) ) {
				return new WP_Error( 'smena_chat', $provera->get_error_message(), array( 'status' => 409 ) );
			}
			smena_update_meta( $prijava, 'potvrda_' . $role, 1 );
			if ( ! smena_meta( $prijava, 'potvrda_' . $druga ) ) {
				smena_update_meta( $prijava, 'status', 'dogovor' );
				smena_chat_upisi( $razgovor['id'], $role, 'prihvatio', $ime . ' prihvata smenu uz cenu ' . smena_rsd( smena_prijava_cena( $prijava ) ) . '.' );
				return true;
			}
			// Obe strane su prihvatile → potvrđena smena (ako ima slobodnog mesta).
			if ( ! smena_oglas_slobodna_mesta( $oglas ) ) {
				smena_update_meta( $prijava, 'potvrda_' . $role, '' );
				return new WP_Error( 'smena_chat', 'U međuvremenu su sva mesta popunjena.', array( 'status' => 409 ) );
			}
			smena_update_meta( $prijava, 'naknada_dogovor', smena_prijava_cena( $prijava ) );
			smena_update_meta( $prijava, 'status', 'potvrdjena' );
			smena_oglas_update_popunjen( $oglas );
			smena_chat_upisi( $razgovor['id'], 'sistem', 'potvrdjeno', 'Smena je dogovorena: ' . smena_datum_dugo( smena_meta( $oglas, 'datum' ) ) . ', ' . smena_vreme( smena_meta( $oglas, 'vreme_od' ), smena_meta( $oglas, 'vreme_do' ) ) . ', ' . smena_rsd( smena_prijava_cena( $prijava ) ) . '.' );
			do_action( 'smena_chat_dogovoreno', $prijava, $razgovor['id'] );
			return true;
	}
	return new WP_Error( 'smena_chat', 'Nepoznata akcija.', array( 'status' => 400 ) );
}

/**
 * Poveži razgovor sa prijavom.
 */
function smena_chat_postavi_prijavu( $razgovor_id, $prijava_id ) {
	global $wpdb;
	$wpdb->update( smena_chat_tabela_razgovori(), array( 'prijava_id' => (int) $prijava_id ), array( 'id' => (int) $razgovor_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Nova prijava/poziv van četa (dugme "Prijavi se", "Pozovi") → poveži sa postojećim razgovorom o tom oglasu.
 */
add_action(
	'added_prijava_meta',
	function ( $meta_id, $prijava_id, $kljuc, $vrednost ) {
		if ( 'radnik_id' !== $kljuc ) {
			return;
		}
		$oglas      = (int) smena_meta( $prijava_id, 'oglas_id' );
		$poslodavac = (int) smena_meta( $oglas, 'poslodavac_id' );
		$r          = $oglas ? smena_chat_razgovor( (int) $vrednost, $poslodavac, $oglas ) : null;
		if ( $r ) {
			smena_chat_postavi_prijavu( $r['id'], $prijava_id );
		}
	},
	10,
	4
);

/**
 * Kad se smena popuni, radnicima čiji je pregovor zatvoren javi u četu (i imejlom ako nisu online).
 */
add_action(
	'smena_prijava_zatvorena_popunjeno',
	function ( $prijava, $oglas ) {
		$radnik     = (int) smena_meta( $prijava, 'radnik_id' );
		$poslodavac = (int) smena_meta( $oglas, 'poslodavac_id' );
		$r          = smena_chat_razgovor( $radnik, $poslodavac, $oglas );
		if ( $r ) {
			smena_chat_upisi( (int) $r['id'], 'sistem', 'odbio', 'Sva mesta na smeni „' . get_the_title( $oglas ) . '" su popunjena – pregovor je zatvoren. Hvala na interesovanju!' );
		}
	},
	10,
	2
);
