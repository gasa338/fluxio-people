<?php
/**
 * MESEČNA PRETPLATA LOKALA – ceo životni ciklus na jednom mestu (bez dodatka za pretplate).
 *
 *  1. Trajanje: jedna uplata = 30 dana + 2 dana gratis (SMENA_DANA_PRETPLATE + SMENA_PRETPLATA_GRATIS).
 *     Nova uplata se nadovezuje na postojeći istek (smena_pomeri_istek, inc/pretplata.php).
 *  2. Automatska obnova: lokal je SAM uključuje ili isključuje u svom nalogu (Kontrolna tabla → Pretplata).
 *     Plaćanje je pouzećem ili uplatom na račun, pa "automatska obnova" znači: SMENA_PRETPLATA_OBNOVA_DANA dana pre isteka
 *     sistem sam napravi porudžbinu za sledeći mesec i pošalje imejl sa linkom za plaćanje. Kad se uplata potvrdi,
 *     pretplata se produžava (inc/naplata-woocommerce.php → smena_wc_porudzbina_placena).
 *  3. Imejlovi (Tezgarenje → Imejlovi): pretplata aktivirana · porudžbina obnove · podsetnik pred istek · pretplata istekla.
 *  4. Dnevna provera (WP-Cron "smena_dnevni_posao"): obnove + podsetnici, svaki imejl jednom za isti datum isteka.
 *
 * Meta polja lokala: pretplata_do, pretplata_izvor, auto_obnova, obnova_porudzbina, podsetnik (inc/meta-polja.php).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_CENA_PRETPLATE', 2990 );      // RSD mesečno – koristi se ako WooCommerce nije aktivan.
define( 'SMENA_DANA_PRETPLATE', 30 );        // Jedna uplata pretplate = 30 dana …
define( 'SMENA_PRETPLATA_GRATIS', 2 );       // … + 2 dana gratis.
define( 'SMENA_PODSETNIK_DANA', 5 );         // Podsetnik pred istek (dana ranije).
define( 'SMENA_PRETPLATA_OBNOVA_DANA', 3 );  // Automatska obnova: porudžbina se pravi toliko dana pre isteka.

/* -------------------------------------------------------------------------
 * Aktivacija i stanje
 * ---------------------------------------------------------------------- */

/**
 * Plaćeni dani + gratis dani: za svaki plaćeni mesec (30 dana) još SMENA_PRETPLATA_GRATIS dana.
 * Isto pravilo važi i kad se plaćena porudžbina poništi (oduzima se isti broj dana).
 */
function smena_pretplata_sa_gratisom( $dana ) {
	$dana = (int) $dana;
	return $dana + SMENA_PRETPLATA_GRATIS * max( 1, intdiv( $dana, SMENA_DANA_PRETPLATE ) );
}

/**
 * Aktiviraj (produži) pretplatu. Poziva se posle uplate, promoa za nove korisnike ili ručno.
 * Plaćena pretplata dobija i gratis dane: za svaki plaćeni mesec + SMENA_PRETPLATA_GRATIS.
 *
 * @param string $izvor 'uplata' (plaćeno) ili 'promo' (probni period).
 */
function smena_aktiviraj_pretplatu( $poslodavac_id, $dana = SMENA_DANA_PRETPLATE, $izvor = 'uplata' ) {
	$dana = 'uplata' === $izvor ? smena_pretplata_sa_gratisom( $dana ) : (int) $dana;
	// Tokom globalnog promoa plaćeni dani počinju da teku tek posle njegovog kraja.
	$promo_do = smena_promo_globalni_aktivan( 'poslodavac' ) ? smena_promo()['globalno_do'] : '';
	if ( $promo_do && (string) smena_meta( $poslodavac_id, 'pretplata_do' ) < $promo_do ) {
		smena_update_meta( $poslodavac_id, 'pretplata_do', $promo_do );
	}
	$do = smena_pomeri_istek( $poslodavac_id, 'pretplata_do', $dana );
	smena_update_meta( $poslodavac_id, 'pretplata_izvor', 'promo' === $izvor ? 'promo' : 'uplata' );
	smena_update_meta( $poslodavac_id, 'pretplata_zahtev', '' );
	smena_update_meta( $poslodavac_id, 'obnova_porudzbina', '' ); // Obnova je plaćena – sledeća se pravi pred novi istek.
	if ( 'uplata' === $izvor ) {
		smena_pretplata_mejl_aktivirana( $poslodavac_id, $do, $dana );
	}
	do_action( 'smena_pretplata_aktivirana', $poslodavac_id, $do );
	return $do;
}

/**
 * Stanje pretplate za prikaz: [ 'aktivna' => bool, 'tekst' => '…' ].
 */
function smena_pretplata_status( $poslodavac_id ) {
	$do = (string) smena_meta( $poslodavac_id, 'pretplata_do' );
	if ( smena_promo_globalni_aktivan( 'poslodavac' ) ) {
		$tekst = 'Promo period – sve besplatno ' . smena_promo_do_tekst();
		if ( $do > (string) smena_promo()['globalno_do'] && smena_promo()['globalno_do'] ) {
			$tekst .= ', zatim plaćena pretplata do ' . rtrim( smena_datum_dugo( $do ), '.' );
		}
		return array( 'aktivna' => true, 'tekst' => $tekst );
	}
	if ( $do && $do >= current_time( 'Y-m-d' ) ) {
		$probni = 'promo' === smena_meta( $poslodavac_id, 'pretplata_izvor' );
		return array( 'aktivna' => true, 'tekst' => ( $probni ? 'Probni period do ' : 'Pretplata je aktivna do ' ) . smena_datum_dugo( $do ) );
	}
	return array( 'aktivna' => false, 'tekst' => 'Pretplata nije aktivna' );
}

/**
 * Da li je lokal uključio automatsku obnovu (podrazumevano NE – bira sam u svom nalogu).
 */
function smena_auto_obnova( $poslodavac_id ) {
	return (bool) smena_meta( $poslodavac_id, 'auto_obnova' );
}

/**
 * Stari naziv (pre automatske obnove) – ostaje zbog postojećih poziva.
 */
function smena_obnova_ukljucena( $poslodavac_id ) {
	return smena_auto_obnova( $poslodavac_id );
}

/* -------------------------------------------------------------------------
 * Izbor automatske obnove (u nalogu lokala)
 * ---------------------------------------------------------------------- */

/**
 * Prekidač "Automatska obnova" sa objašnjenjem (Kontrolna tabla → Pretplata).
 */
function smena_pretplata_obnova_html( $poslodavac_id ) {
	$da = smena_auto_obnova( $poslodavac_id );
	ob_start();
	?>
	<div class="flex flex-col gap-3 rounded-xl border border-border p-4">
		<?php echo smena_form_open( 'smena_auto_obnova', 'class="flex flex-col gap-3"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<label class="smena-check items-start">
				<input type="checkbox" name="auto_obnova" value="1" <?php checked( $da ); ?> onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
				<span><strong>Automatska obnova</strong>
					<span class="block font-normal text-muted-foreground"><?php echo $da
						? esc_html( SMENA_PRETPLATA_OBNOVA_DANA . ' dana pre isteka napravićemo porudžbinu za sledeći mesec i poslati ti imejl sa linkom za plaćanje (pouzeće ili uplata na račun). Pretplata se produžava kad uplata stigne.' )
						: esc_html( 'Isključeno: pretplatu produžavaš sam. ' . SMENA_PODSETNIK_DANA . ' dana pre isteka stiže podsetnik imejlom.' ); ?></span>
				</span>
			</label>
			<noscript><button type="submit" class="smena-btn-outline smena-btn-sm w-auto">Sačuvaj</button></noscript>
		</form>
		<p class="smena-help m-0">Svaka plaćena pretplata traje <?php echo (int) SMENA_DANA_PRETPLATE; ?> dana + <?php echo (int) SMENA_PRETPLATA_GRATIS; ?> dana gratis. Novac se nikad ne skida sam – uvek plaćaš porudžbinu.</p>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Uključi / isključi automatsku obnovu.
 */
function smena_handle_auto_obnova() {
	list( $profil, $uloga ) = smena_form_guard( 'smena_auto_obnova' );
	if ( 'poslodavac' !== $uloga ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'nema_pristup' );
	}
	$da = ! empty( $_POST['auto_obnova'] ); // phpcs:ignore WordPress.Security.NonceVerification -- smena_form_guard proverava nonce.
	smena_update_meta( $profil, 'auto_obnova', $da ? '1' : '' );
	smena_istorija_dodaj( $profil, 'pretplata', $da ? 'Uključena automatska obnova pretplate' : 'Isključena automatska obnova pretplate' );
	smena_redirect( smena_page_url( 'pretplata' ), $da ? 'auto_obnova_ukljucena' : 'auto_obnova_iskljucena' );
}
add_action( 'admin_post_smena_auto_obnova', 'smena_handle_auto_obnova' );

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['auto_obnova_ukljucena']  = array( 'ok', 'Automatska obnova je uključena. Pred istek stiže porudžbina za sledeći mesec.' );
		$p['auto_obnova_iskljucena'] = array( 'ok', 'Automatska obnova je isključena. Podsetićemo te imejlom pred istek.' );
		return $p;
	}
);

/* -------------------------------------------------------------------------
 * Porudžbina obnove (WooCommerce)
 * ---------------------------------------------------------------------- */

/**
 * Napravi porudžbinu za sledeći mesec (status "Na čekanju uplate") i pošalji imejl sa linkom za plaćanje.
 * Vraća ID porudžbine ili 0.
 */
function smena_pretplata_napravi_obnovu( $poslodavac_id ) {
	if ( ! function_exists( 'wc_create_order' ) || ! function_exists( 'smena_wc_proizvod_id' ) ) {
		return 0;
	}
	$uid      = smena_profile_user_id( $poslodavac_id );
	$user     = $uid ? get_userdata( $uid ) : false;
	$proizvod = wc_get_product( smena_wc_proizvod_id( 'pretplata' ) );
	if ( ! $user || ! $proizvod ) {
		return 0;
	}
	// Lokal već ima neplaćenu porudžbinu pretplate (npr. sam je naručio sledeći mesec) – ne pravimo drugu.
	foreach ( wc_get_orders( array( 'customer_id' => $uid, 'status' => array( 'pending', 'on-hold' ), 'limit' => 10 ) ) as $postojeca ) {
		if ( isset( smena_wc_paketi_porudzbine( $postojeca )['pretplata'] ) ) {
			smena_update_meta( $poslodavac_id, 'obnova_porudzbina', (string) smena_meta( $poslodavac_id, 'pretplata_do' ) );
			return $postojeca->get_id();
		}
	}
	// Način plaćanja kao u poslednjoj plaćenoj porudžbini (uplata na račun ili pouzeće).
	$prethodne = wc_get_orders( array( 'customer_id' => $uid, 'status' => array( 'completed', 'processing' ), 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
	$nacin     = $prethodne ? $prethodne[0]->get_payment_method() : 'bacs';

	$order = wc_create_order( array( 'customer_id' => $uid, 'created_via' => 'tezgarenje_obnova' ) );
	if ( is_wp_error( $order ) ) {
		return 0;
	}
	$order->add_product( $proizvod, 1 );
	$order->set_billing_email( $user->user_email );
	$order->set_billing_first_name( get_the_title( $poslodavac_id ) );
	$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
	if ( isset( $gateways[ $nacin ] ) ) {
		$order->set_payment_method( $gateways[ $nacin ] );
	}
	$order->calculate_totals();
	$order->update_meta_data( '_smena_obnova', (string) smena_meta( $poslodavac_id, 'pretplata_do' ) );
	$order->add_order_note( 'Tezgarenje: automatska obnova pretplate (ističe ' . smena_meta( $poslodavac_id, 'pretplata_do' ) . ').' );
	$order->update_status( 'pending' );
	$order->save();

	smena_update_meta( $poslodavac_id, 'obnova_porudzbina', (string) smena_meta( $poslodavac_id, 'pretplata_do' ) ); // Za koji istek je napravljena.
	smena_istorija_dodaj( $poslodavac_id, 'pretplata', 'Napravljena porudžbina za obnovu pretplate #' . $order->get_order_number() );

	$do   = (string) smena_meta( $poslodavac_id, 'pretplata_do' );
	$link = $order->get_checkout_payment_url();
	smena_email(
		'pretplata_obnova',
		$user->user_email,
		'Tezgarenje: porudžbina za obnovu pretplate #' . $order->get_order_number(),
		'Tvoja pretplata ističe ' . smena_datum_dugo( $do ) . ". Uključena je automatska obnova, pa smo napravili porudžbinu za sledeći mesec ("
			. SMENA_DANA_PRETPLATE . ' dana + ' . SMENA_PRETPLATA_GRATIS . ' dana gratis).' . "\n\nIznos: " . wp_strip_all_tags( wc_price( $order->get_total() ) )
			. "\nPlati ovde (pouzeće ili uplata na račun): " . $link
			. "\n\nAutomatsku obnovu možeš da isključiš u kontrolnoj tabli: " . smena_page_url( 'pretplata' ),
		array( 'dugme' => array( 'Plati obnovu', $link ) )
	);
	return $order->get_id();
}

/* -------------------------------------------------------------------------
 * Dnevna provera: obnove + podsetnici + istek
 * ---------------------------------------------------------------------- */

function smena_pretplata_dnevno() {
	$danas   = current_time( 'Y-m-d' );
	$granica = gmdate( 'Y-m-d', strtotime( $danas . ' +' . max( SMENA_PODSETNIK_DANA, SMENA_PRETPLATA_OBNOVA_DANA ) . ' days' ) );
	$juce    = gmdate( 'Y-m-d', strtotime( $danas . ' -1 day' ) );
	$ids     = smena_upit_ids(
		array(
			'post_type'   => 'poslodavac',
			'post_status' => 'publish',
			'meta'        => array( array( 'key' => 'pretplata_do', 'value' => array( $juce, $granica ), 'compare' => 'BETWEEN', 'type' => 'DATE' ) ),
		)
	);
	foreach ( $ids as $id ) {
		$do   = (string) smena_meta( $id, 'pretplata_do' );
		$dana = (int) floor( ( strtotime( $do ) - strtotime( $danas ) ) / DAY_IN_SECONDS );
		$user = get_userdata( smena_profile_user_id( $id ) );
		if ( ! $user ) {
			continue;
		}

		// 1. Automatska obnova: porudžbina SMENA_PRETPLATA_OBNOVA_DANA dana pre isteka (jednom za isti istek).
		if ( $dana >= 0 && $dana <= SMENA_PRETPLATA_OBNOVA_DANA && smena_auto_obnova( $id ) && $do !== (string) smena_meta( $id, 'obnova_porudzbina' ) ) {
			if ( smena_pretplata_napravi_obnovu( $id ) ) {
				continue; // Imejl o obnovi zamenjuje podsetnik.
			}
			// Bez WooCommerce-a porudžbina ne može da se napravi – lokal dobija običan podsetnik (ispod).
		}

		// 2. Podsetnik pred istek / 3. obaveštenje o isteku (jednom za isti istek).
		$vrsta = $dana < 0 ? 'isteklo' : ( $dana <= SMENA_PODSETNIK_DANA ? 'pre' : '' );
		if ( ! $vrsta || smena_meta( $id, 'podsetnik' ) === $do . '-' . $vrsta ) {
			continue;
		}
		if ( 'pre' === $vrsta && smena_auto_obnova( $id ) && ( $do === (string) smena_meta( $id, 'obnova_porudzbina' ) || $dana > SMENA_PRETPLATA_OBNOVA_DANA ) && smena_woo_aktivan() ) {
			continue; // Uključena automatska obnova – stiže (ili je stigao) imejl sa porudžbinom.
		}
		if ( 'pre' === $vrsta ) {
			$naslov = 'Tezgarenje: pretplata ističe ' . smena_datum_dugo( $do );
			$tekst  = "Pretplata za {$user->display_name} važi do " . smena_datum_dugo( $do ) . ".\n\n"
				. 'Da bi i sledećeg meseca video kontakte radnika, objavljivao oglase i koristio čet, produži pretplatu (' . SMENA_DANA_PRETPLATE . ' dana + ' . SMENA_PRETPLATA_GRATIS . " dana gratis): " . smena_page_url( 'pretplata' )
				. "\n\nSavet: uključi automatsku obnovu na istoj stranici – porudžbina za sledeći mesec stiže sama.";
		} else {
			$naslov = 'Tezgarenje: pretplata je istekla';
			$tekst  = 'Pretplata je istekla ' . smena_datum_dugo( $do ) . ". Plaćene opcije su isključene dok ne stigne nova uplata.\n\nProduži pretplatu: " . smena_page_url( 'pretplata' );
		}
		smena_email( 'pre' === $vrsta ? 'pretplata_istice' : 'pretplata_istekla', $user->user_email, $naslov, $tekst, array( 'dugme' => array( 'Produži pretplatu', smena_page_url( 'pretplata' ) ) ) );
		smena_update_meta( $id, 'podsetnik', $do . '-' . $vrsta );
	}
}
add_action( 'smena_dnevni_posao', 'smena_pretplata_dnevno' );

/* -------------------------------------------------------------------------
 * Imejlovi pretplate (spisak: Tezgarenje → Imejlovi)
 * ---------------------------------------------------------------------- */

/**
 * Potvrda posle plaćene pretplate.
 */
function smena_pretplata_mejl_aktivirana( $poslodavac_id, $do, $dana ) {
	$user = get_userdata( smena_profile_user_id( $poslodavac_id ) );
	if ( ! $user || ! function_exists( 'smena_email' ) ) {
		return;
	}
	smena_email(
		'pretplata_aktivirana',
		$user->user_email,
		'Tezgarenje: pretplata je aktivna do ' . smena_datum_dugo( $do ),
		'Hvala! Uplata je potvrđena i pretplata je aktivna do ' . smena_datum_dugo( $do ) . ' (' . ( $dana - SMENA_PRETPLATA_GRATIS ) . ' dana + ' . SMENA_PRETPLATA_GRATIS . " dana gratis).\n\nSada vidiš kontakte radnika, objavljuješ oglase, pozivaš radnike i koristiš čet.\n\n"
			. ( smena_auto_obnova( $poslodavac_id ) ? 'Automatska obnova je uključena: ' . SMENA_PRETPLATA_OBNOVA_DANA . ' dana pre isteka stiže porudžbina za sledeći mesec.' : 'Automatska obnova je isključena: ' . SMENA_PODSETNIK_DANA . ' dana pre isteka stiže podsetnik. Možeš da je uključiš ovde: ' . smena_page_url( 'pretplata' ) ),
		array( 'dugme' => array( 'Objavi oglas', smena_page_url( 'objavi-smenu' ) ) )
	);
}

add_filter(
	'smena_mejl_tipovi',
	function ( $tipovi ) {
		$tipovi['pretplata_aktivirana'] = array(
			'naziv'    => 'Pretplata je aktivirana',
			'opis'     => 'Potvrda posle potvrđene uplate: do kada važi (30 + 2 dana gratis) i da li je uključena automatska obnova.',
			'primalac' => 'Lokal',
			'kada'     => 'Uplata za pretplatu je potvrđena',
			'grupa'    => 'Pretplata',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: pretplata je aktivna do 25.01.2027', "Hvala! Uplata je potvrđena i pretplata je aktivna do 25.01.2027 (30 dana + 2 dana gratis)." ),
		);
		$tipovi['pretplata_obnova']     = array(
			'naziv'    => 'Porudžbina za obnovu pretplate',
			'opis'     => 'Automatska obnova: porudžbina za sledeći mesec i link za plaćanje (pouzeće ili uplata na račun).',
			'primalac' => 'Lokal',
			'kada'     => SMENA_PRETPLATA_OBNOVA_DANA . ' dana pre isteka, ako je lokal uključio automatsku obnovu',
			'grupa'    => 'Pretplata',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: porudžbina za obnovu pretplate #1234', "Tvoja pretplata ističe 25.01.2027. Uključena je automatska obnova, pa smo napravili porudžbinu za sledeći mesec.\n\nPlati ovde: " . home_url( '/' ) ),
		);
		return $tipovi;
	}
);
