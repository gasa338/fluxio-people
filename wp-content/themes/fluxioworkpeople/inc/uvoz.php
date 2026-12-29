<?php
/**
 * Bulk uvoz podataka (za testiranje): CSV ili JSON → radnici, poslodavci, oglasi…
 *
 * Svi uvezeni zapisi dobijaju oznaku uvoza (meta "uvoz"), pa se jednim klikom mogu obrisati.
 *
 * Načini pokretanja:
 *  - admin: Alati → Smena uvoz (upload fajla, šabloni kolona, brisanje uvoza);
 *  - WP-CLI: wp smena uvoz podaci.csv --tip=radnik --oznaka=test1
 *            wp smena obrisi-uvoz test1
 *  - PHP:   smena_uvoz( 'radnik', $redovi, array( 'oznaka' => 'test1' ) );
 *
 * Format kolona i primeri: docs/UVOZ-PODATAKA.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redosled uvoza kada JSON sadrži više tipova (prvo oni na koje se drugi pozivaju).
 * Pojmovi taksonomija (ključ "taksonomije" u JSON-u, tip "pojam" u CSV-u) se uvoze pre svega.
 */
function smena_uvoz_tipovi() {
	return array( 'poslodavac', 'radnik', 'oglas', 'prijava', 'ocena', 'poruka' );
}

/**
 * Kolone koje NISU meta podaci (idu u wp_posts ili služe za nalog/vezu).
 */
function smena_uvoz_osnovne_kolone() {
	return array( 'naslov', 'opis', 'status', 'datum_objave', 'nalog_email', 'nalog_lozinka', 'slika_id', 'slika_url' );
}

/**
 * Kolone koje se zadaju NAZIVOM (naslovom) umesto ID-jem: kolona => [ post tip, meta ključ ].
 * Npr. u oglasu kolona "poslodavac" = "Restoran Terasa" → poslodavac_id = 123.
 */
function smena_uvoz_veze() {
	return array(
		'poslodavac' => array( 'poslodavac', 'poslodavac_id' ),
		'radnik'     => array( 'radnik', 'radnik_id' ),
		'oglas'      => array( 'oglas', 'oglas_id' ),
		'prijava'    => array( 'prijava', 'prijava_id' ),
	);
}

/**
 * Spisak kolona za CSV šablon jednog tipa (osnovne + veze + sva polja iz smena_fields()).
 */
function smena_uvoz_kolone( $tip ) {
	if ( 'pojam' === $tip ) {
		return array( 'taksonomija', 'naziv', 'slug', 'roditelj', 'grupe', 'opis' );
	}
	$kolone = array( 'naslov', 'opis', 'status' );
	if ( in_array( $tip, array( 'radnik', 'poslodavac' ), true ) ) {
		$kolone = array_merge( $kolone, array( 'nalog_email', 'nalog_lozinka', 'slika_url' ) );
	}
	if ( 'oglas' === $tip ) {
		$kolone[] = 'poslodavac';
	}
	foreach ( smena_fields( $tip ) as $key => $field ) {
		if ( 'oglas' === $tip && in_array( $key, array_merge( array( 'poslodavac_id', 'prosek' ), smena_oglas_polja_lokala() ), true ) ) {
			continue; // poslodavac_id = kolona "poslodavac"; tip lokala, kuhinja, šank i ocena dolaze sa profila lokala.
		}
		if ( 'termini' === $field['type'] ) {
			$kolone[] = 'dan'; // "2026-12-20 16:00-23:00|2026-12-21" – vidi smena_uvoz_termini().
			continue;
		}
		if ( in_array( $key, array( 'dostupnost_od', 'dostupnost_do' ), true ) ) {
			continue;
		}
		$kolone[] = $key;
	}
	return array_values( array_unique( $kolone ) );
}

/* -------------------------------------------------------------------------
 * Glavna funkcija
 * ---------------------------------------------------------------------- */

/**
 * Uvezi niz redova jednog tipa.
 *
 * @param string $tip    radnik | poslodavac | oglas | prijava | ocena | poruka
 * @param array  $redovi niz asocijativnih nizova (kolona => vrednost)
 * @param array  $opcije 'oznaka' (string, podrazumevano "uvoz-GGGGMMDD-HHMM"),
 *                       'status' (podrazumevani status posta, "publish"),
 *                       'lozinka' (podrazumevana lozinka za nove naloge).
 * @return array [ 'uvezeno' => int, 'ids' => int[], 'greske' => [ broj reda => poruka ], 'oznaka' => string ]
 */
function smena_uvoz( $tip, $redovi, $opcije = array() ) {
	$opcije = wp_parse_args(
		$opcije,
		array(
			'oznaka'  => 'uvoz-' . current_time( 'Ymd-Hi' ),
			'status'  => 'publish',
			'lozinka' => '',
		)
	);
	$izvestaj = array( 'uvezeno' => 0, 'ids' => array(), 'greske' => array(), 'upozorenja' => array(), 'oznaka' => sanitize_key( $opcije['oznaka'] ) );

	if ( 'pojam' === $tip ) {
		return smena_uvoz_pojmovi( $redovi, $izvestaj ); // Pojmovi taksonomija (zanimanja, specijalnosti, tipovi lokala…).
	}
	if ( ! smena_meta_tip( $tip ) ) {
		$izvestaj['greske'][0] = 'Nepoznat tip: ' . $tip;
		return $izvestaj;
	}

	// Brži bulk upis.
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 0 );
	}
	$GLOBALS['smena_uvoz_u_toku'] = true; // Npr. uvezeni oglasi ne šalju imejl pratiocima lokala (dashboard/inc/pracenje.php).
	wp_defer_term_counting( true ); // Keš se NE gasi: upiti tokom uvoza (veze, ocene) moraju da vide nove zapise.

	foreach ( array_values( (array) $redovi ) as $i => $red ) {
		$broj_reda = $i + 1;
		smena_uvoz_upozorenja( true ); // Novi red – prazna lista upozorenja.
		$rezultat  = smena_uvoz_red( $tip, (array) $red, $opcije, $izvestaj['oznaka'] );
		foreach ( smena_uvoz_upozorenja() as $u ) {
			$izvestaj['upozorenja'][] = 'red ' . $broj_reda . ': ' . $u;
		}
		if ( is_wp_error( $rezultat ) ) {
			$izvestaj['greske'][ $broj_reda ] = $rezultat->get_error_message();
		} else {
			$izvestaj['ids'][] = $rezultat;
			$izvestaj['uvezeno']++;
		}
	}

	wp_defer_term_counting( false );
	$GLOBALS['smena_uvoz_u_toku'] = false;
	return $izvestaj;
}

/**
 * Uvezi jedan red. Vraća ID novog posta ili WP_Error.
 */
function smena_uvoz_red( $tip, $red, $opcije, $oznaka ) {
	$red = array_change_key_case( array_map( 'smena_uvoz_ocisti', $red ), CASE_LOWER );

	if ( 'poruka' === $tip ) {
		return smena_uvoz_poruka( $red, $oznaka ); // Poruke su u tabelama četa, ne u wp_posts.
	}

	$naslov = isset( $red['naslov'] ) ? sanitize_text_field( $red['naslov'] ) : '';
	if ( '' === $naslov && in_array( $tip, array( 'radnik', 'poslodavac', 'oglas' ), true ) ) {
		return new WP_Error( 'naslov', 'Nedostaje kolona "naslov".' );
	}
	$naslov = '' === $naslov ? $tip : $naslov; // Prijava/ocena/poruka: naslov se dopunjuje posle uvoza.

	// 1. Nalog (samo radnik / poslodavac, ako je zadat imejl).
	$user_id = 0;
	if ( in_array( $tip, array( 'radnik', 'poslodavac' ), true ) && ! empty( $red['nalog_email'] ) ) {
		$user_id = smena_uvoz_nalog( $tip, $red, $opcije, $oznaka );
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}
	}

	// 2. Post.
	$post = array(
		'post_type'    => $tip,
		'post_title'   => $naslov,
		'post_content' => isset( $red['opis'] ) ? wp_kses_post( $red['opis'] ) : '',
		// Kod prijave kolona "status" je status PRIJAVE (ceka, dogovor…), pa je post uvek objavljen.
		'post_status'  => ( 'prijava' !== $tip && ! empty( $red['status'] ) ) ? sanitize_key( $red['status'] ) : $opcije['status'],
		'post_author'  => $user_id ? $user_id : get_current_user_id(),
	);
	if ( ! empty( $red['datum_objave'] ) ) {
		$post['post_date'] = sanitize_text_field( $red['datum_objave'] );
	}
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	if ( $user_id ) {
		update_user_meta( $user_id, 'smena_profile_id', $id );
	}

	// 3. Meta podaci.
	$polja = smena_fields( $tip );
	$veze  = smena_uvoz_veze();
	foreach ( $red as $kolona => $vrednost ) {
		$osnovna = in_array( $kolona, smena_uvoz_osnovne_kolone(), true ) && ! ( 'prijava' === $tip && 'status' === $kolona );
		if ( $osnovna || '' === $vrednost || array() === $vrednost ) {
			continue;
		}
		// Kolone koje obrađuju moduli posle upisa reda (akcija smena_uvezen_red): npr. "sabloni" lokala, "prati" radnika.
		if ( in_array( $kolona, apply_filters( 'smena_uvoz_posebne_kolone', array() ), true ) ) {
			continue;
		}

		// Veza po nazivu: "poslodavac" → poslodavac_id.
		if ( isset( $veze[ $kolona ] ) && ! is_numeric( $vrednost ) ) {
			$vezani = smena_uvoz_nadji_po_nazivu( $veze[ $kolona ][0], $vrednost );
			if ( ! $vezani ) {
				wp_delete_post( $id, true );
				return new WP_Error( 'veza', 'Ne postoji ' . $veze[ $kolona ][0] . ' sa nazivom "' . $vrednost . '".' );
			}
			smena_update_meta( $id, $veze[ $kolona ][1], $vezani );
			continue;
		}
		if ( isset( $veze[ $kolona ] ) ) {
			smena_update_meta( $id, $veze[ $kolona ][1], (int) $vrednost );
			continue;
		}

		// Dostupnost: "2026-12-20 16:00-23:00|2026-12-21" → tabela wp_smena_dostupnost.
		if ( 'dan' === $kolona || ( isset( $polja[ $kolona ] ) && 'termini' === $polja[ $kolona ]['type'] ) ) {
			$termini = smena_uvoz_termini( $vrednost );
			foreach ( $termini as $datum => $t ) { // Dan bez vremena = uobičajeno vreme iz kolona sati_od / sati_do (kao u formi).
				$termini[ $datum ]['od'] = '' === $t['od'] && ! empty( $red['sati_od'] ) ? $red['sati_od'] : $t['od'];
				$termini[ $datum ]['do'] = '' === $t['do'] && ! empty( $red['sati_do'] ) ? $red['sati_do'] : $t['do'];
			}
			if ( $termini && 'radnik' === $tip ) {
				smena_dostupnost_sacuvaj( $id, $termini, min( array_keys( $termini ) ), max( array_keys( $termini ) ) );
			}
			continue;
		}

		$field = isset( $polja[ $kolona ] ) ? $polja[ $kolona ] : array( 'type' => 'text' );
		// Nepoznata vrednost u listi izbora se preskače – ali se prijavljuje kao upozorenje.
		if ( in_array( $field['type'], array( 'select', 'checkboxes' ), true ) ) {
			foreach ( 'checkboxes' === $field['type'] ? smena_uvoz_lista( $vrednost ) : array( (string) $vrednost ) as $v ) {
				if ( '' === smena_uvoz_opcija( $field, $v ) ) {
					smena_uvoz_upozorenja( false, '"' . $naslov . '": nepoznata vrednost "' . $v . '" u polju "' . $kolona . '" – preskočeno' );
				}
			}
		}
		smena_update_meta( $id, sanitize_key( $kolona ), smena_uvoz_vrednost( $field, $vrednost ) );
	}

	// 4. Slika.
	if ( ! empty( $red['slika_id'] ) ) {
		set_post_thumbnail( $id, (int) $red['slika_id'] );
	} elseif ( ! empty( $red['slika_url'] ) ) {
		smena_uvoz_slika( $id, $red['slika_url'] );
	}

	// 5. Oznaka uvoza + izvedene vrednosti.
	smena_update_meta( $id, 'uvoz', $oznaka );
	if ( in_array( $tip, array( 'radnik', 'poslodavac' ), true ) ) {
		smena_profile_defaults( $id );
	}
	if ( 'oglas' === $tip ) {
		smena_oglas_sync_ocena( $id );
	}
	$greska = smena_uvoz_dopuni( $id, $tip, $red );
	if ( is_wp_error( $greska ) ) {
		wp_delete_post( $id, true );
		return $greska;
	}
	do_action( 'smena_uvezen_red', $id, $tip, $red );

	return $id;
}

/**
 * Uvoz pojmova taksonomija. Kolone:
 *   taksonomija  zanimanje | specijalnost | tip_lokala | angazovanje | doba_dana
 *   naziv        "Somelijer"
 *   slug         "somelijer" (prazno = iz naziva)
 *   roditelj     samo za specijalnost: naziv grupe ("Sala"); grupa se pravi ako ne postoji
 *   grupe        samo za zanimanje: grupe specijalnosti koje vidi ("Sala|Šank i bar")
 *   opis         opis pojma (nije obavezan)
 * Postojeći pojam (isti slug) se ne menja i ne broji. Novi pojmovi dobijaju oznaku uvoza (brišu se sa uvozom).
 */
function smena_uvoz_pojmovi( $redovi, $izvestaj ) {
	foreach ( array_values( (array) $redovi ) as $i => $red ) {
		$red   = array_change_key_case( array_map( 'smena_uvoz_ocisti', (array) $red ), CASE_LOWER );
		$tax   = isset( $red['taksonomija'] ) ? sanitize_key( $red['taksonomija'] ) : '';
		$naziv = isset( $red['naziv'] ) ? sanitize_text_field( $red['naziv'] ) : '';
		$slug  = ! empty( $red['slug'] ) ? sanitize_title( $red['slug'] ) : sanitize_title( $naziv );
		if ( ! isset( smena_taksonomije()[ $tax ] ) || '' === $naziv ) {
			$izvestaj['greske'][ $i + 1 ] = 'Nepoznata taksonomija "' . $tax . '" ili prazan naziv.';
			continue;
		}
		if ( get_term_by( 'slug', $slug, $tax ) ) {
			continue; // Pojam već postoji (npr. podrazumevana zanimanja) – ne menja se.
		}
		$roditelj = 0;
		if ( 'specijalnost' === $tax && ! empty( $red['roditelj'] ) ) {
			$roditelj = smena_tax_dodaj_pojam( $tax, smena_tax_grupa_slug( $red['roditelj'] ), sanitize_text_field( $red['roditelj'] ) );
		}
		$id = smena_tax_dodaj_pojam( $tax, $slug, $naziv, $roditelj, isset( $red['opis'] ) ? sanitize_text_field( $red['opis'] ) : '' );
		if ( ! $id ) {
			$izvestaj['greske'][ $i + 1 ] = 'Pojam "' . $naziv . '" nije upisan.';
			continue;
		}
		update_term_meta( $id, 'uvoz', $izvestaj['oznaka'] );
		if ( 'zanimanje' === $tax && ! empty( $red['grupe'] ) ) {
			update_term_meta( $id, 'grupe', array_map( 'smena_tax_grupa_slug', smena_uvoz_lista( $red['grupe'] ) ) );
		}
		$izvestaj['ids'][] = $id;
		$izvestaj['uvezeno']++;
	}
	return $izvestaj;
}

/**
 * Dopuna posle uvoza za prijave, ocene i poruke (veze, podrazumevane vrednosti, naslov, prosek).
 *
 *  prijava: poslodavac iz oglasa, tip "prijava", status "ceka" (ako nisu zadati).
 *  ocena:   kolone "prijava" + "ocenjuje" (radnik | poslodavac) + "ocena" (1–5) → od_id, za_id, prosek profila.
 *  poruka:  kolona "od" (radnik | poslodavac), tekst u koloni "opis".
 */
function smena_uvoz_dopuni( $id, $tip, $red ) {
	if ( 'prijava' === $tip ) {
		$oglas = (int) smena_meta( $id, 'oglas_id' );
		$radnik = (int) smena_meta( $id, 'radnik_id' );
		if ( ! $oglas || ! $radnik ) {
			return new WP_Error( 'veza', 'Prijava mora imati kolone "oglas" i "radnik".' );
		}
		if ( ! smena_meta( $id, 'poslodavac_id' ) ) {
			smena_update_meta( $id, 'poslodavac_id', (int) smena_meta( $oglas, 'poslodavac_id' ) );
		}
		if ( ! smena_meta( $id, 'tip' ) ) {
			smena_update_meta( $id, 'tip', 'prijava' );
		}
		if ( ! isset( smena_prijava_statusi()[ smena_meta( $id, 'status' ) ] ) ) {
			smena_update_meta( $id, 'status', 'ceka' );
		}
		if ( empty( $red['naslov'] ) ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => get_the_title( $radnik ) . ' → ' . get_the_title( $oglas ) ) );
		}
		smena_oglas_update_popunjen( $oglas );
	}

	if ( 'ocena' === $tip && ! empty( $red['ocenjuje'] ) ) {
		$prijava = (int) smena_meta( $id, 'prijava_id' );
		$uloga   = 'poslodavac' === $red['ocenjuje'] ? 'poslodavac' : 'radnik';
		if ( ! $prijava ) {
			return new WP_Error( 'veza', 'Ocena mora imati kolonu "prijava" (naslov prijave).' );
		}
		$od = (int) smena_meta( $prijava, 'radnik' === $uloga ? 'radnik_id' : 'poslodavac_id' );
		$za = (int) smena_meta( $prijava, 'radnik' === $uloga ? 'poslodavac_id' : 'radnik_id' );
		smena_update_meta( $id, 'od_id', $od );
		smena_update_meta( $id, 'za_id', $za );
		smena_update_meta( $id, 'ocena', max( 1, min( 5, (int) smena_meta( $id, 'ocena', 5 ) ) ) );
		smena_update_meta( $prijava, 'ocenio_' . $uloga, 1 );
		if ( empty( $red['naslov'] ) ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => get_the_title( $od ) . ' → ' . get_the_title( $za ) . ' (' . smena_meta( $id, 'ocena' ) . ')' ) );
		}
		smena_recalc_ocena( $za );
	}

	return true;
}

/**
 * Poruka u čet (tabele wp_smena_chat_*): kolone radnik, poslodavac (nazivi ili ID), opciono oglas,
 * "od" (radnik | poslodavac) i "opis" (tekst). Vraća ID poruke ili WP_Error.
 */
function smena_uvoz_poruka( $red, $oznaka ) {
	$id_ili_naziv = function ( $tip, $v ) {
		return is_numeric( $v ) ? (int) $v : smena_uvoz_nadji_po_nazivu( $tip, (string) $v );
	};
	$radnik     = ! empty( $red['radnik'] ) ? $id_ili_naziv( 'radnik', $red['radnik'] ) : 0;
	$poslodavac = ! empty( $red['poslodavac'] ) ? $id_ili_naziv( 'poslodavac', $red['poslodavac'] ) : 0;
	$oglas      = ! empty( $red['oglas'] ) ? $id_ili_naziv( 'oglas', $red['oglas'] ) : 0;
	if ( ! $radnik || ! $poslodavac ) {
		return new WP_Error( 'veza', 'Poruka mora imati postojeće kolone "radnik" i "poslodavac".' );
	}
	$tekst = smena_chat_ocisti( isset( $red['opis'] ) ? $red['opis'] : '' );
	if ( is_wp_error( $tekst ) ) {
		return $tekst;
	}
	// Oznaku uvoza dobija SAMO razgovor napravljen ovim uvozom – postojeći razgovor se nikad ne označava
	// (inače bi brisanje uvoza obrisalo i stare poruke).
	$postojao = smena_chat_razgovor( $radnik, $poslodavac, $oglas );
	$razgovor = $postojao ? $postojao : smena_chat_razgovor( $radnik, $poslodavac, $oglas, true );
	if ( ! $postojao ) {
		global $wpdb;
		$wpdb->update( smena_chat_tabela_razgovori(), array( 'uvoz' => $oznaka ), array( 'id' => (int) $razgovor['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return smena_chat_upisi( (int) $razgovor['id'], 'poslodavac' === ( isset( $red['od'] ) ? $red['od'] : '' ) ? 'poslodavac' : 'radnik', 'tekst', $tekst, null, '', false );
}

/* -------------------------------------------------------------------------
 * Pomoćne funkcije uvoza
 * ---------------------------------------------------------------------- */

/**
 * Datum iz fajla: "2026-12-20" ili RELATIVNO od danas: "+3" (za 3 dana), "-2" (pre 2 dana), "0" (danas).
 * Relativni datumi drže test podatke uvek aktuelnim.
 */
function smena_uvoz_datum( $v ) {
	$v = trim( (string) $v );
	if ( preg_match( '/^[+-]?\d{1,3}$/', $v ) ) {
		return gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' ' . ( '-' === $v[0] ? '' : '+' ) . (int) $v . ' days' ) );
	}
	return $v;
}

/**
 * Upozorenja za red koji se trenutno uvozi (red se uvozi, ali nešto je preskočeno).
 *
 * @param bool   $resetuj true = isprazni listu (početak novog reda)
 * @param string $dodaj   poruka koja se dodaje
 * @return string[]
 */
function smena_uvoz_upozorenja( $resetuj = false, $dodaj = '' ) {
	static $lista = array();
	if ( $resetuj ) {
		$lista = array();
	}
	if ( '' !== $dodaj ) {
		$lista[] = $dodaj;
	}
	return $lista;
}

/**
 * Očisti ćeliju: skini razmake; nizove (iz JSON-a) ostavi kao nizove.
 */
function smena_uvoz_ocisti( $v ) {
	if ( is_array( $v ) ) {
		return array_map( 'smena_uvoz_ocisti', $v );
	}
	return is_string( $v ) ? trim( $v ) : ( null === $v ? '' : (string) $v );
}

/**
 * Broj iz srpskog ili engleskog zapisa: "6.000" → 6000, "4,8" → 4.8, "1.250,50" → 1250.5, "4.8" → 4.8.
 */
function smena_uvoz_broj( $v ) {
	$v = str_replace( array( ' ', "\xC2\xA0" ), '', (string) $v );
	if ( false !== strpos( $v, ',' ) && false !== strpos( $v, '.' ) ) {
		$v = str_replace( array( '.', ',' ), array( '', '.' ), $v ); // 1.250,50
	} elseif ( false !== strpos( $v, ',' ) ) {
		$v = str_replace( ',', '.', $v );                            // 4,8
	} elseif ( preg_match( '/^\d{1,3}(\.\d{3})+$/', $v ) ) {
		$v = str_replace( '.', '', $v );                             // 6.000
	}
	return (float) $v;
}

/**
 * Dostupnost iz fajla: "2026-12-20 16:00-23:00|2026-12-21|2026-12-22 18-02"
 * (bez vremena = ceo dan; "18-02" prelazi ponoć). JSON može i: [ { "datum": "…", "od": "16:00", "do": "23:00" } ].
 *
 * @return array [ 'YYYY-MM-DD' => [ 'od' => 'HH:MM', 'do' => 'HH:MM' ] ]
 */
function smena_uvoz_termini( $v ) {
	$out = array();
	foreach ( (array) ( is_array( $v ) ? $v : smena_uvoz_lista( $v ) ) as $stavka ) {
		if ( is_array( $stavka ) ) {
			$datum = isset( $stavka['datum'] ) ? smena_uvoz_datum( $stavka['datum'] ) : '';
			$od    = isset( $stavka['od'] ) ? $stavka['od'] : '';
			$do    = isset( $stavka['do'] ) ? $stavka['do'] : '';
		} elseif ( preg_match( '/^(\d{4}-\d{2}-\d{2}|[+-]?\d{1,3})(?:\s+(\d{1,2})(?::(\d{2}))?\s*[-–]\s*(\d{1,2})(?::(\d{2}))?)?$/u', trim( $stavka ), $m ) ) {
			$datum = smena_uvoz_datum( $m[1] );
			$od    = isset( $m[2] ) && '' !== $m[2] ? sprintf( '%02d:%02d', $m[2], isset( $m[3] ) ? (int) $m[3] : 0 ) : '';
			$do    = isset( $m[4] ) && '' !== $m[4] ? sprintf( '%02d:%02d', $m[4] % 24, isset( $m[5] ) ? (int) $m[5] : 0 ) : '';
		} else {
			continue;
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $datum ) ) {
			$out[ $datum ] = array( 'od' => $od, 'do' => $do );
		}
	}
	ksort( $out );
	return $out;
}

/**
 * Vrednost sa više stavki: JSON niz ili tekst odvojen sa "|" (npr. "riba|meso|tartar").
 */
function smena_uvoz_lista( $v ) {
	$lista = is_array( $v ) ? $v : explode( '|', (string) $v );
	return array_values( array_filter( array_map( 'trim', $lista ), 'strlen' ) );
}

/**
 * Pretvori vrednost iz fajla u vrednost za bazu prema tipu polja.
 * Za select/checkboxes prihvata i ključ ("kuvar") i naziv ("Kuvar").
 */
function smena_uvoz_vrednost( $field, $v ) {
	switch ( $field['type'] ) {
		case 'number':
			return smena_uvoz_broj( $v );
		case 'checkbox':
			return in_array( strtolower( (string) $v ), array( '1', 'da', 'yes', 'true', 'x' ), true ) ? '1' : '';
		case 'email':
			return sanitize_email( (string) $v );
		case 'textarea':
			return sanitize_textarea_field( (string) $v );
		case 'select':
			return smena_uvoz_opcija( $field, (string) $v );
		case 'cene': // Dnevnica po zanimanju: "Barmen:5000|Konobar:10000" ili { "barmen": 5000 }.
			$out = array();
			$par = is_array( $v ) ? $v : array();
			if ( ! is_array( $v ) ) {
				foreach ( smena_uvoz_lista( $v ) as $deo ) {
					if ( false !== strpos( $deo, ':' ) ) {
						list( $k, $iznos ) = array_map( 'trim', explode( ':', $deo, 2 ) );
						$par[ $k ] = $iznos;
					}
				}
			}
			foreach ( $par as $k => $iznos ) {
				$z = smena_uvoz_opcija( array( 'options' => smena_zanimanja() ), (string) $k );
				if ( $z && smena_uvoz_broj( $iznos ) > 0 ) {
					$out[ $z ] = (int) smena_uvoz_broj( $iznos );
				}
			}
			return $out;
		case 'lista': // "Sanitarna knjižica|Bela košulja" ili niz.
			return smena_lista_iz_teksta( implode( "\n", is_array( $v ) ? $v : smena_uvoz_lista( $v ) ) );
		case 'date':
			$v = smena_uvoz_datum( $v );
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
		case 'checkboxes':
			return array_values( array_filter( array_map( fn( $x ) => smena_uvoz_opcija( $field, $x ), smena_uvoz_lista( $v ) ) ) );
		default:
			return is_array( $v ) ? array_map( 'sanitize_text_field', $v ) : sanitize_text_field( (string) $v );
	}
}

/**
 * Pronađi ključ opcije po ključu ili nazivu (bez obzira na velika/mala slova).
 * Ako polje nema listu opcija, vraća očišćen tekst.
 */
function smena_uvoz_opcija( $field, $v ) {
	$opcije = array();
	if ( ! empty( $field['groups'] ) ) {
		foreach ( $field['groups'] as $grupa ) {
			$opcije += $grupa;
		}
	} elseif ( ! empty( $field['options'] ) ) {
		$opcije = $field['options'];
	}
	if ( ! $opcije ) {
		return sanitize_text_field( $v );
	}
	foreach ( $opcije as $kljuc => $naziv ) {
		if ( 0 === strcasecmp( (string) $kljuc, $v ) || 0 === strcasecmp( $naziv, $v ) || mb_strtolower( $naziv ) === mb_strtolower( $v ) ) {
			return (string) $kljuc;
		}
	}
	return ''; // Nepoznata opcija se ne upisuje.
}

/**
 * ID posta po tačnom naslovu (za veze po nazivu).
 */
function smena_uvoz_nadji_po_nazivu( $tip, $naziv ) {
	global $wpdb;
	return (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_title = %s AND post_status NOT IN ('trash','auto-draft') ORDER BY ID DESC LIMIT 1",
			$tip,
			$naziv
		)
	);
}

/**
 * Napravi nalog (ili iskoristi postojeći bez profila) za radnika / poslodavca.
 */
function smena_uvoz_nalog( $tip, $red, $opcije, $oznaka ) {
	$email = sanitize_email( $red['nalog_email'] );
	if ( $email !== $red['nalog_email'] ) {
		// Npr. ćirilično "о" umesto latiničnog "o" – WordPress bi ga tiho izbacio i napravio drugi imejl.
		return new WP_Error( 'email', 'nalog_email sadrži nedozvoljen znak (ćirilica, razmak…): ' . $red['nalog_email'] );
	}
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'email', 'Neispravan nalog_email: ' . $red['nalog_email'] );
	}
	$user = get_user_by( 'email', $email );
	if ( $user ) {
		if ( get_user_meta( $user->ID, 'smena_profile_id', true ) ) {
			return new WP_Error( 'email', 'Nalog ' . $email . ' već ima profil.' );
		}
		return $user->ID;
	}
	$lozinka = ! empty( $red['nalog_lozinka'] ) ? $red['nalog_lozinka'] : ( $opcije['lozinka'] ? $opcije['lozinka'] : wp_generate_password( 16 ) );
	$user_id = wp_insert_user(
		array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => $lozinka,
			'display_name' => sanitize_text_field( $red['naslov'] ),
			'role'         => $tip,
		)
	);
	if ( ! is_wp_error( $user_id ) ) {
		update_user_meta( $user_id, 'smena_uvoz', $oznaka );
	}
	return $user_id;
}

/**
 * Preuzmi sliku sa URL-a i postavi je kao istaknutu sliku profila.
 */
function smena_uvoz_slika( $post_id, $url ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$att = media_sideload_image( esc_url_raw( $url ), $post_id, null, 'id' );
	if ( ! is_wp_error( $att ) ) {
		set_post_thumbnail( $post_id, $att );
	}
}

/* -------------------------------------------------------------------------
 * Čitanje fajlova
 * ---------------------------------------------------------------------- */

/**
 * Pročitaj CSV u niz redova. Prvi red su nazivi kolona.
 * Separator se prepoznaje sam (";" iz Excela ili ","). Kodiranje: UTF-8.
 */
function smena_uvoz_procitaj_csv( $putanja ) {
	$sadrzaj = file_get_contents( $putanja ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( false === $sadrzaj ) {
		return new WP_Error( 'fajl', 'Fajl ne može da se pročita.' );
	}
	$sadrzaj   = preg_replace( '/^\xEF\xBB\xBF/', '', $sadrzaj ); // BOM.
	$prva      = strtok( $sadrzaj, "\n" );
	$separator = substr_count( $prva, ';' ) > substr_count( $prva, ',' ) ? ';' : ',';

	$fh = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	fwrite( $fh, $sadrzaj ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	rewind( $fh );

	$zaglavlje = null;
	$redovi    = array();
	while ( ( $red = fgetcsv( $fh, 0, $separator, '"', '\\' ) ) !== false ) {
		if ( array( null ) === $red ) {
			continue; // Prazan red.
		}
		if ( null === $zaglavlje ) {
			$zaglavlje = array_map( fn( $k ) => strtolower( trim( $k ) ), $red );
			continue;
		}
		$red      = array_pad( array_slice( $red, 0, count( $zaglavlje ) ), count( $zaglavlje ), '' );
		$redovi[] = array_combine( $zaglavlje, $red );
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return $redovi;
}

/**
 * Uvezi CSV fajl jednog tipa.
 */
function smena_uvoz_csv( $putanja, $tip, $opcije = array() ) {
	$redovi = smena_uvoz_procitaj_csv( $putanja );
	if ( is_wp_error( $redovi ) ) {
		return array( 'uvezeno' => 0, 'ids' => array(), 'greske' => array( $redovi->get_error_message() ), 'oznaka' => '' );
	}
	return smena_uvoz( $tip, $redovi, $opcije );
}

/**
 * Uvezi JSON fajl. Dva formata:
 *   1) niz redova jednog tipa:           [ { "naslov": "…", … }, … ]          (potreban $tip)
 *   2) objekat sa više tipova odjednom:  { "poslodavac": [ … ], "radnik": [ … ], "oglas": [ … ] }
 *
 * @return array Izveštaj po tipu: [ 'radnik' => izveštaj, … ]
 */
function smena_uvoz_json( $putanja, $tip = '', $opcije = array() ) {
	$podaci = json_decode( (string) file_get_contents( $putanja ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $podaci ) ) {
		return array( 'json' => array( 'uvezeno' => 0, 'ids' => array(), 'greske' => array( 'Neispravan JSON: ' . json_last_error_msg() ), 'oznaka' => '' ) );
	}
	if ( isset( $opcije['oznaka'] ) === false ) {
		$opcije['oznaka'] = 'uvoz-' . current_time( 'Ymd-Hi' );
	}
	if ( array_keys( $podaci ) === range( 0, count( $podaci ) - 1 ) ) {
		return array( $tip => smena_uvoz( $tip, $podaci, $opcije ) );
	}
	$izvestaj = array();
	// Prvo pojmovi taksonomija – radnici i oglasi ih odmah koriste.
	if ( ! empty( $podaci['taksonomije'] ) ) {
		$izvestaj['pojam'] = smena_uvoz( 'pojam', $podaci['taksonomije'], $opcije );
	}
	foreach ( smena_uvoz_tipovi() as $t ) {
		if ( ! empty( $podaci[ $t ] ) ) {
			$izvestaj[ $t ] = smena_uvoz( $t, $podaci[ $t ], $opcije );
		}
	}
	return $izvestaj;
}

/* -------------------------------------------------------------------------
 * Pregled i brisanje uvoza
 * ---------------------------------------------------------------------- */

/**
 * Lista uvoza: [ 'oznaka' => [ 'radnik' => 12, 'oglas' => 30 ] ].
 */
function smena_uvoz_lista_oznaka() {
	global $wpdb;
	$out = array();
	foreach ( smena_meta_tipovi() as $tip ) {
		$tabela = smena_meta_tabela( $tip );
		$redovi = $wpdb->get_results( "SELECT meta_value AS oznaka, COUNT(*) AS broj FROM {$tabela} WHERE meta_key = 'uvoz' GROUP BY meta_value" ); // phpcs:ignore WordPress.DB
		foreach ( (array) $redovi as $r ) {
			$out[ $r->oznaka ][ $tip ] = (int) $r->broj;
		}
	}
	$pojmovi = $wpdb->get_results( "SELECT meta_value AS oznaka, COUNT(*) AS broj FROM {$wpdb->termmeta} WHERE meta_key = 'uvoz' GROUP BY meta_value" ); // phpcs:ignore WordPress.DB
	foreach ( (array) $pojmovi as $r ) {
		$out[ $r->oznaka ]['pojam'] = (int) $r->broj;
	}
	$chat = $wpdb->get_results( 'SELECT r.uvoz AS oznaka, COUNT(p.id) AS broj FROM ' . smena_chat_tabela_razgovori() . ' r JOIN ' . smena_chat_tabela_poruke() . " p ON p.razgovor_id = r.id WHERE r.uvoz <> '' GROUP BY r.uvoz" ); // phpcs:ignore WordPress.DB
	foreach ( (array) $chat as $r ) {
		$out[ $r->oznaka ]['poruka'] = (int) $r->broj;
	}
	return $out;
}

/**
 * Obriši sve što je uvezeno pod oznakom (postove, njihove meta podatke, slike i napravljene naloge).
 *
 * @return array [ 'postova' => int, 'naloga' => int ]
 */
function smena_uvoz_obrisi( $oznaka ) {
	$oznaka = sanitize_key( $oznaka );
	$broj   = array( 'postova' => 0, 'naloga' => 0 );
	if ( '' === $oznaka ) {
		return $broj;
	}
	// 1. Uvezeni postovi, po tipu.
	$po_tipu = array();
	foreach ( smena_uvoz_tipovi() as $tip ) {
		$po_tipu[ $tip ] = smena_upit_ids(
			array(
				'post_type'   => $tip,
				'post_status' => 'any',
				'meta'        => array( array( 'key' => 'uvoz', 'value' => $oznaka ) ),
			)
		);
	}

	// 2. Prijave, ocene i poruke nastale tokom testiranja na uvezenim profilima/oglasima.
	$profili = array_merge( $po_tipu['radnik'], $po_tipu['poslodavac'], $po_tipu['oglas'] );
	if ( $profili ) {
		$veze = array(
			'prijava' => array( 'radnik_id', 'poslodavac_id', 'oglas_id' ),
			'ocena'   => array( 'za_id', 'od_id' ),
		);
		foreach ( $veze as $tip => $kljucevi ) {
			$uslovi = array( 'relation' => 'OR' );
			foreach ( $kljucevi as $kljuc ) {
				$uslovi[] = array( 'key' => $kljuc, 'value' => $profili, 'compare' => 'IN' );
			}
			$po_tipu[ $tip ] = array_unique( array_merge( $po_tipu[ $tip ], smena_upit_ids( array( 'post_type' => $tip, 'post_status' => 'any', 'meta' => $uslovi ) ) ) );
		}
	}

	// Razgovori i poruke iz uvoza (razgovori uvezenih profila se brišu i sami, pri brisanju profila).
	global $wpdb;
	$razgovori = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . smena_chat_tabela_razgovori() . ' WHERE uvoz = %s', $oznaka ) ); // phpcs:ignore WordPress.DB
	if ( $razgovori ) {
		$lista = implode( ',', array_map( 'intval', $razgovori ) );
		$broj['postova'] += (int) $wpdb->query( 'DELETE FROM ' . smena_chat_tabela_poruke() . " WHERE razgovor_id IN ({$lista})" ); // phpcs:ignore WordPress.DB
		$wpdb->query( 'DELETE FROM ' . smena_chat_tabela_razgovori() . " WHERE id IN ({$lista})" ); // phpcs:ignore WordPress.DB
	}

	// 3. Brisanje (prvo zavisni zapisi, pa profili).
	foreach ( array_reverse( smena_uvoz_tipovi() ) as $tip ) {
		foreach ( $po_tipu[ $tip ] as $id ) {
			$slika = get_post_thumbnail_id( $id );
			if ( $slika && (int) get_post_field( 'post_parent', $slika ) === $id ) {
				wp_delete_attachment( $slika, true );
			}
			wp_delete_post( $id, true );
			$broj['postova']++;
		}
	}
	// 4. Pojmovi taksonomija dodati ovim uvozom (term meta "uvoz").
	foreach ( array_keys( smena_taksonomije() ) as $tax ) {
		$pojmovi = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => 'uvoz', 'meta_value' => $oznaka ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( is_wp_error( $pojmovi ) ? array() : $pojmovi as $term_id ) {
			wp_delete_term( (int) $term_id, $tax );
			$broj['postova']++;
		}
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( get_users( array( 'meta_key' => 'smena_uvoz', 'meta_value' => $oznaka, 'fields' => 'ID' ) ) as $user_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		wp_delete_user( (int) $user_id );
		$broj['naloga']++;
	}
	return $broj;
}

/* -------------------------------------------------------------------------
 * Admin: Alati → Smena uvoz
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_management_page( 'Smena uvoz', 'Smena uvoz', 'manage_options', 'smena-uvoz', 'smena_uvoz_admin_stranica' );
	}
);

/**
 * Admin stranica: upload, šabloni, lista uvoza.
 */
function smena_uvoz_admin_stranica() {
	$izvestaj = get_transient( 'smena_uvoz_izvestaj_' . get_current_user_id() );
	delete_transient( 'smena_uvoz_izvestaj_' . get_current_user_id() );
	$akcija = esc_url( admin_url( 'admin-post.php' ) );
	?>
	<div class="wrap">
		<h1>Tezgarenje uvoz</h1>
		<p>Bulk uvoz test podataka iz CSV ili JSON fajla. Opis kolona: <code>docs/UVOZ-PODATAKA.md</code> u temi.</p>

		<?php if ( $izvestaj ) : ?>
			<div class="notice notice-info"><pre style="white-space:pre-wrap"><?php echo esc_html( $izvestaj ); ?></pre></div>
		<?php endif; ?>

		<h2>1. Uvezi fajl</h2>
		<form method="post" action="<?php echo $akcija; // phpcs:ignore WordPress.Security.EscapeOutput ?>" enctype="multipart/form-data">
			<?php wp_nonce_field( 'smena_uvoz' ); ?>
			<input type="hidden" name="action" value="smena_uvoz">
			<table class="form-table">
				<tr><th>Fajl (.csv ili .json)</th><td><input type="file" name="fajl" accept=".csv,.json" required></td></tr>
				<tr><th>Tip podataka</th><td>
					<select name="tip">
						<option value="">JSON sa više tipova</option>
						<option value="pojam">pojam (taksonomije)</option>
						<?php foreach ( smena_uvoz_tipovi() as $tip ) : ?>
							<option value="<?php echo esc_attr( $tip ); ?>"><?php echo esc_html( $tip ); ?></option>
						<?php endforeach; ?>
					</select>
				</td></tr>
				<tr><th>Oznaka uvoza</th><td><input type="text" name="oznaka" class="regular-text" placeholder="npr. test-beograd"> <p class="description">Prazno = uvoz-datum-vreme. Po oznaci se uvoz kasnije briše.</p></td></tr>
				<tr><th>Lozinka za nove naloge</th><td><input type="text" name="lozinka" class="regular-text" placeholder="ako red nema kolonu nalog_lozinka"></td></tr>
			</table>
			<?php submit_button( 'Uvezi' ); ?>
		</form>

		<h2>2. Šabloni kolona (CSV)</h2>
		<p>
			<?php foreach ( array( 'pojam', 'radnik', 'poslodavac', 'oglas' ) as $tip ) : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smena_uvoz_sablon&tip=' . $tip ), 'smena_uvoz_sablon' ) ); ?>"><?php echo esc_html( $tip ); ?>.csv</a>
			<?php endforeach; ?>
		</p>

		<h2>3. Uvezeni podaci</h2>
		<?php $lista = smena_uvoz_lista_oznaka(); ?>
		<?php if ( ! $lista ) : ?>
			<p>Nema uvezenih podataka.</p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:720px">
				<thead><tr><th>Oznaka</th><th>Zapisa</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $lista as $oznaka => $po_tipu ) : ?>
					<tr>
						<td><code><?php echo esc_html( $oznaka ); ?></code></td>
						<td><?php echo esc_html( implode( ', ', array_map( fn( $t, $n ) => "$t: $n", array_keys( $po_tipu ), $po_tipu ) ) ); ?></td>
						<td>
							<form method="post" action="<?php echo $akcija; // phpcs:ignore WordPress.Security.EscapeOutput ?>" onsubmit="return confirm('Trajno obrisati sve iz uvoza <?php echo esc_js( $oznaka ); ?>?');">
								<?php wp_nonce_field( 'smena_uvoz_obrisi' ); ?>
								<input type="hidden" name="action" value="smena_uvoz_obrisi">
								<input type="hidden" name="oznaka" value="<?php echo esc_attr( $oznaka ); ?>">
								<button class="button button-link-delete">Obriši uvoz</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Tekstualni izveštaj za prikaz posle uvoza.
 */
function smena_uvoz_izvestaj_tekst( $po_tipu ) {
	$linije = array();
	foreach ( $po_tipu as $tip => $iz ) {
		$linije[] = sprintf( '%s: uvezeno %d (oznaka: %s)', $tip, $iz['uvezeno'], $iz['oznaka'] );
		foreach ( array_slice( $iz['greske'], 0, 50, true ) as $red => $greska ) {
			$linije[] = sprintf( '  red %s: %s', $red, $greska );
		}
		if ( count( $iz['greske'] ) > 50 ) {
			$linije[] = '  … još ' . ( count( $iz['greske'] ) - 50 ) . ' grešaka';
		}
		$upoz = isset( $iz['upozorenja'] ) ? $iz['upozorenja'] : array();
		if ( $upoz ) {
			$linije[] = '  Upozorenja (' . count( $upoz ) . '):';
			foreach ( array_slice( $upoz, 0, 50 ) as $u ) {
				$linije[] = '    ' . $u;
			}
		}
	}
	return implode( "\n", $linije );
}

add_action(
	'admin_post_smena_uvoz',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_uvoz' );

		$fajl    = isset( $_FILES['fajl'] ) ? $_FILES['fajl'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$tip     = isset( $_POST['tip'] ) ? sanitize_key( wp_unslash( $_POST['tip'] ) ) : '';
		$opcije  = array_filter(
			array(
				'oznaka'  => isset( $_POST['oznaka'] ) ? sanitize_key( wp_unslash( $_POST['oznaka'] ) ) : '',
				'lozinka' => isset( $_POST['lozinka'] ) ? sanitize_text_field( wp_unslash( $_POST['lozinka'] ) ) : '',
			)
		);
		$ext = $fajl ? strtolower( pathinfo( $fajl['name'], PATHINFO_EXTENSION ) ) : '';

		if ( ! $fajl || UPLOAD_ERR_OK !== $fajl['error'] || ! in_array( $ext, array( 'csv', 'json' ), true ) ) {
			$tekst = 'Izaberi .csv ili .json fajl.';
		} elseif ( 'csv' === $ext && ! $tip ) {
			$tekst = 'Za CSV izaberi tip podataka.';
		} elseif ( 'csv' === $ext ) {
			$tekst = smena_uvoz_izvestaj_tekst( array( $tip => smena_uvoz_csv( $fajl['tmp_name'], $tip, $opcije ) ) );
		} else {
			$tekst = smena_uvoz_izvestaj_tekst( smena_uvoz_json( $fajl['tmp_name'], $tip, $opcije ) );
		}

		set_transient( 'smena_uvoz_izvestaj_' . get_current_user_id(), $tekst, 300 );
		wp_safe_redirect( admin_url( 'tools.php?page=smena-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_smena_uvoz_obrisi',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_uvoz_obrisi' );
		$oznaka = isset( $_POST['oznaka'] ) ? sanitize_key( wp_unslash( $_POST['oznaka'] ) ) : '';
		$broj   = smena_uvoz_obrisi( $oznaka );
		set_transient( 'smena_uvoz_izvestaj_' . get_current_user_id(), sprintf( 'Uvoz "%s" obrisan: %d zapisa, %d naloga.', $oznaka, $broj['postova'], $broj['naloga'] ), 300 );
		wp_safe_redirect( admin_url( 'tools.php?page=smena-uvoz' ) );
		exit;
	}
);

add_action(
	'admin_post_smena_uvoz_sablon',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_uvoz_sablon' );
		$tip = isset( $_GET['tip'] ) ? sanitize_key( wp_unslash( $_GET['tip'] ) ) : '';
		if ( ! smena_meta_tip( $tip ) && 'pojam' !== $tip ) {
			wp_die( 'Nepoznat tip.' );
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=smena-' . $tip . '.csv' );
		echo "\xEF\xBB\xBF" . implode( ';', smena_uvoz_kolone( $tip ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- BOM da Excel prepozna UTF-8.
		exit;
	}
);

/* -------------------------------------------------------------------------
 * WP-CLI: wp smena uvoz / wp smena obrisi-uvoz / wp smena kolone
 * ---------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'smena uvoz',
		function ( $args, $assoc ) {
			$putanja = $args[0];
			$tip     = isset( $assoc['tip'] ) ? $assoc['tip'] : '';
			$opcije  = array_filter( array( 'oznaka' => isset( $assoc['oznaka'] ) ? $assoc['oznaka'] : '', 'lozinka' => isset( $assoc['lozinka'] ) ? $assoc['lozinka'] : '' ) );
			$po_tipu = 'json' === strtolower( pathinfo( $putanja, PATHINFO_EXTENSION ) )
				? smena_uvoz_json( $putanja, $tip, $opcije )
				: array( $tip => smena_uvoz_csv( $putanja, $tip, $opcije ) );
			WP_CLI::log( smena_uvoz_izvestaj_tekst( $po_tipu ) );
		},
		array( 'shortdesc' => 'Uvezi CSV/JSON. Primer: wp smena uvoz radnici.csv --tip=radnik --oznaka=test1 [--lozinka=Test123!]' )
	);
	WP_CLI::add_command(
		'smena obrisi-uvoz',
		function ( $args ) {
			$broj = smena_uvoz_obrisi( $args[0] );
			WP_CLI::success( sprintf( 'Obrisano %d zapisa i %d naloga.', $broj['postova'], $broj['naloga'] ) );
		},
		array( 'shortdesc' => 'Obriši sve iz jednog uvoza. Primer: wp smena obrisi-uvoz test1' )
	);
	WP_CLI::add_command(
		'smena kolone',
		function ( $args ) {
			WP_CLI::log( implode( ';', smena_uvoz_kolone( $args[0] ) ) );
		},
		array( 'shortdesc' => 'Ispiši kolone CSV šablona za tip. Primer: wp smena kolone radnik' )
	);
}
