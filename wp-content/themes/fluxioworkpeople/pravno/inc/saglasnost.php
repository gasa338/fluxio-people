<?php
/**
 * Saglasnosti korisnika:
 *   - prihvatanje Uslova korišćenja pri registraciji (datum + verzija uslova),
 *   - PROMOTIVNI IMEJLOVI (novosti, popusti, akcije) – samo uz izričitu saglasnost.
 *
 * Zakon o elektronskoj trgovini, Zakon o oglašavanju i Zakon o zaštiti podataka o ličnosti:
 *   - promotivni imejl sme da se pošalje samo onome ko je unapred pristao (polje NIJE unapred označeno),
 *   - svaki promotivni imejl ima link za odjavu (radi bez prijave, jednim klikom),
 *   - saglasnost se povlači jednako lako kao što se daje, a mora da se dokaže (čuva se kada i gde je data/povučena).
 *
 * Gde korisnik daje/povlači saglasnost:
 *   - registracija (views/registracija.php)            – polje „Želim da primam novosti i ponude…“
 *   - Kontrolna tabla → Podešavanja naloga             – prekidač „Promotivni imejlovi“
 *   - link „Odjavi se“ u dnu svakog promotivnog imejla – ?smena_odjava=ID&k=token
 *
 * Slanje: smena_promo_mejl_posalji( $user_id, $naslov, $tekst ) – šalje SAMO onima koji su pristali.
 * Spisak za Brevo (ili drugi alat za kampanje): Tezgarenje → Pravni podaci → „Preuzmi CSV“.
 *
 * Servisni imejlovi (poruke u četu, podsetnici, pretplata, računi) nisu promotivni i ne zavise od ove saglasnosti.
 *
 * Deo modula pravno/ (vidi pravno/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Stanje saglasnosti
 * ---------------------------------------------------------------------- */

/**
 * Da li je korisnik pristao na promotivne imejlove.
 */
function smena_promo_saglasan( $user_id ) {
	return '1' === (string) get_user_meta( $user_id, 'smena_promo_mejl', true );
}

/**
 * Upiši saglasnost (true) ili odjavu (false) + zapis u evidenciju (dokaz: kada i gde).
 *
 * @param string $izvor 'registracija' | 'podešavanja naloga' | 'link u imejlu' | 'administrator'
 */
function smena_promo_postavi( $user_id, $da, $izvor ) {
	$bilo = smena_promo_saglasan( $user_id );
	update_user_meta( $user_id, 'smena_promo_mejl', $da ? '1' : '0' );
	if ( $bilo === (bool) $da ) {
		return; // Bez promene (npr. registracija bez saglasnosti) – nema zapisa u evidenciji.
	}
	$evidencija   = (array) get_user_meta( $user_id, 'smena_promo_mejl_evidencija', true );
	$evidencija[] = array(
		'vreme' => current_time( 'mysql' ),
		'akcija' => $da ? 'saglasnost' : 'odjava',
		'izvor' => $izvor,
	);
	update_user_meta( $user_id, 'smena_promo_mejl_evidencija', array_slice( array_filter( $evidencija ), -50 ) );
	if ( function_exists( 'smena_istorija_dodaj' ) && get_user_meta( $user_id, 'smena_profile_id', true ) ) {
		smena_istorija_dodaj( (int) get_user_meta( $user_id, 'smena_profile_id', true ), 'nalog', $da ? 'Uključeni promotivni imejlovi (' . $izvor . ')' : 'Odjava sa promotivnih imejlova (' . $izvor . ')' );
	}
}

/**
 * Datum poslednje saglasnosti (za izvoz). Prazno ako je nema.
 */
function smena_promo_datum( $user_id ) {
	foreach ( array_reverse( (array) get_user_meta( $user_id, 'smena_promo_mejl_evidencija', true ) ) as $z ) {
		if ( is_array( $z ) && 'saglasnost' === $z['akcija'] ) {
			return $z['vreme'];
		}
	}
	return '';
}

/* -------------------------------------------------------------------------
 * Registracija (WooCommerce tok – vidi inc/auth.php)
 * ---------------------------------------------------------------------- */

/**
 * Posle registracije: zapamti prihvaćene uslove (datum + verzija) i izbor za promotivne imejlove.
 */
add_action(
	'woocommerce_created_customer',
	function ( $user_id ) {
		if ( empty( $_POST['register'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- nonce proverava WooCommerce.
			return;
		}
		if ( ! empty( $_POST['smena_uslovi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_user_meta( $user_id, 'smena_uslovi_prihvaceni', current_time( 'mysql' ) );
			update_user_meta( $user_id, 'smena_uslovi_verzija', SMENA_USLOVI_VERZIJA );
		}
		smena_promo_postavi( $user_id, ! empty( $_POST['smena_promo_mejl'] ), 'registracija' ); // phpcs:ignore WordPress.Security.NonceVerification
	},
	15
);

/* -------------------------------------------------------------------------
 * Podešavanja naloga: prekidač
 * ---------------------------------------------------------------------- */

function smena_handle_promo_mejl() {
	smena_form_guard( 'smena_promo_mejl' );
	smena_promo_postavi( get_current_user_id(), ! empty( $_POST['promo'] ), 'podešavanja naloga' ); // phpcs:ignore WordPress.Security.NonceVerification -- nonce u smena_form_guard.
	smena_redirect( smena_page_url( 'podesavanja' ), ! empty( $_POST['promo'] ) ? 'promo_ukljucen' : 'promo_iskljucen' ); // phpcs:ignore WordPress.Security.NonceVerification
}
add_action( 'admin_post_smena_promo_mejl', 'smena_handle_promo_mejl' );

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['promo_ukljucen']   = array( 'ok', 'Uključeni su promotivni imejlovi. Odjava je moguća bilo kada.' );
		$p['promo_iskljucen']  = array( 'ok', 'Isključeni su promotivni imejlovi. Obaveštenja o smenama, porukama i pretplati i dalje stižu.' );
		$p['promo_odjavljen']  = array( 'ok', 'Odjavljen si sa promotivnih imejlova. Obaveštenja o smenama, porukama i pretplati i dalje stižu.' );
		$p['promo_odjava_los'] = array( 'error', 'Link za odjavu nije ispravan. Odjavi se u Kontrolna tabla → Podešavanja naloga.' );
		return $p;
	}
);

/* -------------------------------------------------------------------------
 * Odjava jednim klikom (link u imejlu, bez prijave)
 * ---------------------------------------------------------------------- */

/**
 * Tajni ključ linka za odjavu (ne može da se pogodi, a ne ističe – stari imejlovi i dalje rade).
 */
function smena_promo_odjava_kljuc( $user_id ) {
	return substr( wp_hash( 'smena_odjava|' . (int) $user_id ), 0, 24 );
}

/**
 * Link za odjavu sa promotivnih imejlova.
 */
function smena_promo_odjava_url( $user_id ) {
	return add_query_arg(
		array(
			'smena_odjava' => (int) $user_id,
			'k'            => smena_promo_odjava_kljuc( $user_id ),
		),
		home_url( '/' )
	);
}

/**
 * Obrada linka. GET (klik) → odjava + poruka na Politici privatnosti.
 * POST (dugme „Odjavi se“ u Gmail-u/Outlook-u, List-Unsubscribe-Post) → odjava + odgovor 200.
 */
add_action(
	'init',
	function () {
		if ( empty( $_GET['smena_odjava'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- potpisan link (ključ).
			return;
		}
		$uid   = absint( $_GET['smena_odjava'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$k     = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ok    = $uid && get_userdata( $uid ) && hash_equals( smena_promo_odjava_kljuc( $uid ), $k );
		if ( $ok ) {
			smena_promo_postavi( $uid, false, 'link u imejlu' );
		}
		if ( 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			status_header( $ok ? 200 : 400 );
			exit;
		}
		$cilj = add_query_arg( 'smena_msg', $ok ? 'promo_odjavljen' : 'promo_odjava_los', smena_pravna_url( 'politika-privatnosti' ) ) . '#promotivni-imejlovi';
		wp_safe_redirect( $cilj );
		exit;
	},
	5
);

/* -------------------------------------------------------------------------
 * Slanje promotivnog imejla
 * ---------------------------------------------------------------------- */

/**
 * Pošalji promotivni imejl jednom korisniku – SAMO ako je pristao. Dodaje link za odjavu i zaglavlja
 * List-Unsubscribe (dugme „Odjavi se“ u Gmail-u i Outlook-u).
 *
 *   foreach ( smena_promo_primaoci() as $uid ) {
 *       smena_promo_mejl_posalji( $uid, 'Tezgarenje: 30 dana pretplate za 1 dinar', "Samo ovog meseca…", array( 'Pogledaj ponudu', smena_page_url( 'pretplata' ) ) );
 *   }
 *
 * @return bool poslato
 */
function smena_promo_mejl_posalji( $user_id, $naslov, $tekst, $dugme = array() ) {
	$user = get_userdata( $user_id );
	if ( ! $user || ! smena_promo_saglasan( $user_id ) ) {
		return false;
	}
	$odjava = smena_promo_odjava_url( $user_id );
	$tekst  = trim( $tekst ) . "\n\n—\nOvaj imejl dobijaš jer si pristao na novosti i ponude aplikacije " . SMENA_NAZIV . ".\nOdjava jednim klikom: " . $odjava;
	return smena_email(
		'promo_novosti',
		$user->user_email,
		$naslov,
		$tekst,
		array(
			'dugme'   => $dugme,
			'zamene'  => array( '{odjava}' => $odjava ),
			'headers' => array( 'List-Unsubscribe: <' . $odjava . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' ),
		)
	);
}

/**
 * ID-jevi korisnika koji su pristali na promotivne imejlove.
 *
 * @return int[]
 */
function smena_promo_primaoci() {
	return array_map(
		'intval',
		get_users(
			array(
				'meta_key'   => 'smena_promo_mejl', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'     => 'ID',
			)
		)
	);
}

/**
 * Vrsta imejla u spisku (Tezgarenje → Imejlovi): tekst, uključivanje, pregled i probno slanje.
 */
add_filter(
	'smena_mejl_tipovi',
	function ( $tipovi ) {
		$tipovi['promo_novosti'] = array(
			'naziv'    => 'Promotivni imejl (novosti i ponude)',
			'opis'     => 'Novosti, popusti i akcije. Šalje se SAMO korisnicima koji su pristali (registracija ili Podešavanja naloga); u dnu je uvek link za odjavu.',
			'primalac' => 'Radnik i lokal (uz saglasnost)',
			'kada'     => 'Kad administrator pokrene slanje (smena_promo_mejl_posalji)',
			'grupa'    => 'Promocije',
			'zamene'   => array( '{odjava}' => 'link za odjavu sa promotivnih imejlova' ),
			'primer'   => array( 'Tezgarenje: nove funkcije za lokale', "Od danas možeš da sačuvaš šablon oglasa i objaviš smenu u dva klika.\n\n—\nOvaj imejl dobijaš jer si pristao na novosti i ponude aplikacije Tezgarenje.\nOdjava jednim klikom: " . home_url( '/?smena_odjava=…' ) ),
		);
		return $tipovi;
	}
);

/* -------------------------------------------------------------------------
 * Administracija: broj saglasnosti + izvoz (Tezgarenje → Pravni podaci)
 * ---------------------------------------------------------------------- */

/**
 * Kutija na stranici Pravni podaci.
 */
function smena_promo_mejl_admin_kutija() {
	$broj = count( smena_promo_primaoci() );
	?>
	<h2 id="promotivni-imejlovi">Promotivni imejlovi – saglasnosti</h2>
	<p><strong><?php echo (int) $broj; ?></strong> <?php echo esc_html( smena_plural( $broj, 'korisnik je pristao', 'korisnika su pristala', 'korisnika je pristalo' ) ); ?> na novosti i ponude imejlom.</p>
	<p>Promotivni imejl sme da dobije samo korisnik sa ovog spiska. Ako kampanje šalješ iz Brevo-a (ili drugog alata), uvezi ovaj CSV neposredno pre slanja i u alatu uključi link za odjavu – odjave iz alata ne stižu automatski u aplikaciju, pa ih pre sledeće kampanje prenesi i ovde (ili šalji kroz <code>smena_promo_mejl_posalji()</code>, koja odjavu beleži sama).</p>
	<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smena_promo_csv' ), 'smena_promo_csv' ) ); ?>">Preuzmi CSV (imejl, ime, uloga, datum saglasnosti)</a></p>
	<?php
}

/**
 * CSV sa korisnicima koji su pristali.
 */
add_action(
	'admin_post_smena_promo_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_promo_csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=tezgarenje-promo-saglasnosti-' . gmdate( 'Y-m-d' ) . '.csv' );
		$izlaz = fopen( 'php://output', 'w' );
		fwrite( $izlaz, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- BOM da Excel prepozna UTF-8.
		fputcsv( $izlaz, array( 'EMAIL', 'IME', 'ULOGA', 'SAGLASNOST_OD' ) );
		foreach ( smena_promo_primaoci() as $uid ) {
			$u = get_userdata( $uid );
			if ( ! $u ) {
				continue;
			}
			// Zaštita od Excel formula (=, +, -, @ na početku).
			$red = array_map( fn( $v ) => preg_match( '/^[=+\-@]/', (string) $v ) ? "'" . $v : $v, array( $u->user_email, $u->display_name, smena_current_role( $uid ), smena_promo_datum( $uid ) ) );
			fputcsv( $izlaz, $red );
		}
		fclose( $izlaz ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

/**
 * Korisnici (wp-admin): kolona „Promo imejlovi“.
 */
add_filter(
	'manage_users_columns',
	function ( $kolone ) {
		$kolone['smena_promo'] = 'Promo imejlovi';
		return $kolone;
	}
);
add_filter(
	'manage_users_custom_column',
	function ( $izlaz, $kolona, $user_id ) {
		if ( 'smena_promo' !== $kolona ) {
			return $izlaz;
		}
		return smena_promo_saglasan( $user_id ) ? '✓ od ' . esc_html( mysql2date( 'd.m.Y', smena_promo_datum( $user_id ) ) ) : '—';
	},
	10,
	3
);
