<?php
/**
 * Naplata preko WooCommerce-a (pouzećem ili uplatom na račun).
 *
 * Učitava se SAMO kada je WooCommerce aktivan (vidi functions.php).
 * Detaljan opis toka: docs/NAPLATA.md, podešavanje prodavnice: docs/WOOCOMMERCE-PODESAVANJE.md.
 *
 * Ukratko:
 *  1. Postoje dva skrivena virtuelna proizvoda, svaki ima meta "_smena_paket":
 *     "pretplata" (poslodavac, 30 dana) i "oznaka" (radnik, 7 dana).
 *  2. Dugme "Plati" na sajtu ubacuje proizvod u korpu i vodi na naplatu (checkout).
 *  3. Kada porudžbina pređe u status "U obradi" ili "Završeno", pretplata/oznaka se produžava.
 *     - Pouzećem (cod): WooCommerce je odmah stavlja u "U obradi" → aktivno odmah
 *       (može da se isključi konstantom SMENA_POUZECE_ODMAH).
 *     - Uplata na račun (bacs): porudžbina čeka u statusu "Na čekanju"; administrator je
 *       prebacuje u "Završeno" kada novac legne → tek tada se aktivira.
 *  4. Ako se plaćena porudžbina otkaže, refundira ili ne uspe, dani se oduzimaju.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SMENA_POUZECE_ODMAH' ) ) {
	// true  = plaćanje pouzećem aktivira paket čim se porudžbina napravi;
	// false = i pouzeće čeka da administrator porudžbinu označi kao "Završeno".
	define( 'SMENA_POUZECE_ODMAH', true );
}

/* -------------------------------------------------------------------------
 * Paketi i proizvodi
 * ---------------------------------------------------------------------- */

/**
 * Paketi koje aplikacija prodaje: ključ => [naziv, uloga koja sme da ga kupi, broj dana].
 */
function smena_wc_paketi() {
	$paketi = array(
		'pretplata' => array( 'naziv' => 'Tezgarenje pretplata – 1 mesec (+2 dana gratis)', 'uloga' => 'poslodavac', 'dana' => SMENA_DANA_PRETPLATE, 'cena' => SMENA_CENA_PRETPLATE, 'kljuc' => 'pretplata_do' ),
		'oznaka'    => array( 'naziv' => 'Oznaka „traži posao" – 7 dana', 'uloga' => 'radnik', 'dana' => SMENA_DANA_OZNAKE, 'cena' => SMENA_CENA_OZNAKE, 'kljuc' => 'oznaka_do' ),
	);
	foreach ( smena_raspored_paketi() as $paket => $info ) {
		$paketi[ $paket ] = array( 'naziv' => $info['naziv'], 'uloga' => 'radnik', 'dana' => $info['dana'], 'cena' => SMENA_CENA_RASPORED * $info['meseci'], 'kljuc' => 'raspored_do' );
	}
	// Moduli dodaju svoje pakete (npr. cv/ – "CV u PDF-u"). Polja: naziv, uloga, dana, cena, kljuc (meta "važi do").
	return apply_filters( 'smena_wc_paketi', $paketi );
}

define( 'SMENA_WC_PROIZVODI_VERZIJA', 3 ); // Povećaj kad se doda nov paket – proizvodi koji nedostaju se prave sami.

/**
 * ID WooCommerce proizvoda za paket (prvi objavljen proizvod sa meta _smena_paket = $paket).
 */
function smena_wc_proizvod_id( $paket ) {
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_smena_paket', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $paket, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Napravi proizvode za pakete ako ne postoje (jednom, kad administrator otvori admin).
 * Posle toga cenu i naziv menjaš u Proizvodi → izmeni proizvod.
 */
function smena_wc_napravi_proizvode() {
	if ( ! current_user_can( 'manage_woocommerce' ) || (int) get_option( 'smena_wc_proizvodi' ) >= SMENA_WC_PROIZVODI_VERZIJA ) {
		return;
	}
	foreach ( smena_wc_paketi() as $paket => $info ) {
		if ( smena_wc_proizvod_id( $paket ) ) {
			continue;
		}
		$product = new WC_Product_Simple();
		$product->set_name( $info['naziv'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' ); // Ne prikazuje se u prodavnici.
		$product->set_regular_price( (string) $info['cena'] );
		$product->set_virtual( true );                // Nema dostave.
		$product->set_sold_individually( true );      // Najviše 1 komad u korpi.
		$product->update_meta_data( '_smena_paket', $paket );
		$product->save();
	}
	update_option( 'smena_wc_proizvodi', SMENA_WC_PROIZVODI_VERZIJA );
}
add_action( 'admin_init', 'smena_wc_napravi_proizvode' );

/**
 * Polje "Smena paket" na kartici proizvoda (Opšte), da administrator vidi/promeni vezu.
 */
add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		$opcije = array( '' => '— nije Smena paket —' );
		foreach ( smena_wc_paketi() as $paket => $info ) {
			$opcije[ $paket ] = $info['naziv'];
		}
		woocommerce_wp_select(
			array(
				'id'          => '_smena_paket',
				'label'       => 'Smena paket',
				'options'     => $opcije,
				'desc_tip'    => true,
				'description' => 'Kada se ovaj proizvod plati, aplikacija produžava izabrani paket.',
			)
		);
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		if ( isset( $_POST['_smena_paket'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce proverava nonce.
			$product->update_meta_data( '_smena_paket', sanitize_key( wp_unslash( $_POST['_smena_paket'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);

/**
 * Cena na sajtu = TAČNO cena koju WooCommerce naplaćuje: trenutna cena proizvoda (uključuje akcijsku cenu)
 * u prikazu kakav je podešen u prodavnici (sa ili bez PDV-a – wc_get_price_to_display).
 * Promena cene na proizvodu se odmah vidi svuda u aplikaciji – nigde nema zakucane cene.
 */
add_filter(
	'smena_cena',
	function ( $cena, $paket ) {
		static $kes = array();
		if ( ! isset( $kes[ $paket ] ) ) {
			$product        = wc_get_product( smena_wc_proizvod_id( $paket ) );
			$kes[ $paket ] = ( $product && '' !== $product->get_price() ) ? (float) wc_get_price_to_display( $product ) : null;
		}
		return null === $kes[ $paket ] ? $cena : $kes[ $paket ];
	},
	10,
	2
);

/**
 * Na stranici proizvoda u adminu: napomena da se ova cena prikazuje u aplikaciji.
 */
add_action(
	'woocommerce_product_options_pricing',
	function () {
		global $post;
		$paket = $post ? get_post_meta( $post->ID, '_smena_paket', true ) : '';
		if ( $paket ) {
			echo '<p class="form-field"><strong>Tezgarenje:</strong> ova cena (ili akcijska, ako je postavljena) se prikazuje korisnicima u aplikaciji i naplaćuje se pri kupovini – uvek je ista.</p>';
		}
	}
);

/**
 * Sa WooCommerce-om radnik više ne štiklira "zahtev za oznaku" u profilu,
 * nego kupuje oznaku dugmetom (polje ostaje samo u adminu).
 */
add_filter(
	'smena_fields',
	function ( $fields, $post_type ) {
		if ( 'radnik' === $post_type && isset( $fields['oznaka_zahtev'] ) ) {
			$fields['oznaka_zahtev']['admin'] = true;
		}
		return $fields;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Kupovina: dugme na sajtu → korpa → naplata
 * ---------------------------------------------------------------------- */

/**
 * Forma sa dugmetom "Plati" za paket (koristi se u ekrani/pretplata.php i ekrani/profil.php).
 */
function smena_kupi_form( $paket, $label, $style = 'smena-btn' ) {
	return smena_form_open( 'smena_kupi' )
		. '<input type="hidden" name="paket" value="' . esc_attr( $paket ) . '">'
		. '<button type="submit" class="' . esc_attr( $style ) . '">' . esc_html( $label ) . '</button>'
		. '</form>';
}

/**
 * Obrada dugmeta: isprazni korpu, ubaci paket i preusmeri na naplatu.
 */
function smena_handle_kupi() {
	list( , $role ) = smena_form_guard( 'smena_kupi' );
	$paket  = isset( $_POST['paket'] ) ? sanitize_key( wp_unslash( $_POST['paket'] ) ) : '';
	$paketi = smena_wc_paketi();

	if ( ! isset( $paketi[ $paket ] ) || $paketi[ $paket ]['uloga'] !== $role ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'placanje_uloga' );
	}
	$product_id = smena_wc_proizvod_id( $paket );
	if ( ! $product_id ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'placanje_greska' );
	}

	wc_load_cart(); // admin-post.php nije frontend, pa korpu učitavamo ručno.
	WC()->cart->empty_cart();
	if ( ! WC()->cart->add_to_cart( $product_id, 1 ) ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'placanje_greska' );
	}
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}
add_action( 'admin_post_smena_kupi', 'smena_handle_kupi' );

/**
 * Zaštita i ako neko doda proizvod direktno (?add-to-cart=ID): samo prava uloga.
 */
add_filter(
	'woocommerce_add_to_cart_validation',
	function ( $ok, $product_id ) {
		$paket  = get_post_meta( $product_id, '_smena_paket', true );
		$paketi = smena_wc_paketi();
		if ( $paket && ( ! isset( $paketi[ $paket ] ) || $paketi[ $paket ]['uloga'] !== smena_current_role() ) ) {
			wc_add_notice( 'Ovaj paket nije namenjen tvom tipu naloga.', 'error' );
			return false;
		}
		return $ok;
	},
	10,
	2
);

/**
 * Prodavnica i stranice proizvoda nisu deo aplikacije – korisnike vraćamo na /pretplata/.
 */
add_action(
	'template_redirect',
	function () {
		if ( current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( is_shop() || is_product() || is_product_taxonomy() ) {
			wp_safe_redirect( smena_page_url( 'pretplata' ) );
			exit;
		}
	}
);

/* -------------------------------------------------------------------------
 * Porudžbina → aktivacija paketa
 * ---------------------------------------------------------------------- */

/**
 * Profil (radnik/poslodavac) kupca iz porudžbine.
 */
function smena_wc_profil_porudzbine( $order ) {
	return (int) get_user_meta( $order->get_customer_id(), 'smena_profile_id', true );
}

/**
 * Smena paketi u porudžbini: [ 'pretplata' => 30 ] (broj dana × količina).
 */
function smena_wc_paketi_porudzbine( $order ) {
	$paketi = smena_wc_paketi();
	$nadjeno = array();
	foreach ( $order->get_items() as $item ) {
		$paket = get_post_meta( $item->get_product_id(), '_smena_paket', true );
		if ( isset( $paketi[ $paket ] ) ) {
			$nadjeno[ $paket ] = ( isset( $nadjeno[ $paket ] ) ? $nadjeno[ $paket ] : 0 ) + $paketi[ $paket ]['dana'] * max( 1, (int) $item->get_quantity() );
		}
	}
	return $nadjeno;
}

/**
 * Porudžbina je plaćena (status "U obradi" ili "Završeno") → produži paket.
 * Meta _smena_aktivirano sprečava dvostruko produženje (npr. U obradi → Završeno).
 */
function smena_wc_porudzbina_placena( $order_id, $order = null ) {
	$order = $order ? $order : wc_get_order( $order_id );
	if ( ! $order || $order->get_meta( '_smena_aktivirano' ) ) {
		return;
	}
	if ( 'cod' === $order->get_payment_method() && ! SMENA_POUZECE_ODMAH && ! $order->has_status( 'completed' ) ) {
		return; // Pouzeće čeka ručnu potvrdu.
	}

	$profil = smena_wc_profil_porudzbine( $order );
	$paketi = smena_wc_paketi_porudzbine( $order );
	if ( ! $profil || ! $paketi ) {
		return;
	}

	foreach ( $paketi as $paket => $dana ) {
		if ( 'pretplata' === $paket && 'poslodavac' === get_post_type( $profil ) ) {
			$do = smena_aktiviraj_pretplatu( $profil, $dana ); // + gratis dani i imejl potvrde (inc/pretplata-mesecna.php).
			$order->add_order_note( 'Tezgarenje: pretplata aktivna do ' . $do . '.' );
		} elseif ( 'oznaka' === $paket && 'radnik' === get_post_type( $profil ) ) {
			$do = smena_aktiviraj_oznaku( $profil, $dana );
			$order->add_order_note( 'Tezgarenje: oznaka „traži posao" aktivna do ' . $do . '.' );
		} elseif ( 0 === strpos( $paket, 'raspored-' ) && 'radnik' === get_post_type( $profil ) ) {
			$do = smena_aktiviraj_raspored( $profil, $dana );
			$order->add_order_note( 'Tezgarenje: privatni raspored aktivan do ' . $do . '.' );
		} elseif ( smena_wc_paketi()[ $paket ]['uloga'] === get_post_type( $profil ) ) {
			// Paket iz modula: modul ga aktivira preko filtera i vraća datum "važi do".
			$do = (string) apply_filters( 'smena_wc_aktiviraj_paket', '', $paket, $profil, $dana, $order );
			if ( $do ) {
				$order->add_order_note( 'Tezgarenje: ' . smena_wc_paketi()[ $paket ]['naziv'] . ' aktivno do ' . $do . '.' );
			}
		}
	}
	$order->update_meta_data( '_smena_aktivirano', '1' );
	$order->save();
}
add_action( 'woocommerce_order_status_processing', 'smena_wc_porudzbina_placena', 10, 2 );
add_action( 'woocommerce_order_status_completed', 'smena_wc_porudzbina_placena', 10, 2 );

/**
 * Plaćena porudžbina otkazana / refundirana / neuspela → oduzmi dane koje je dodala.
 */
function smena_wc_porudzbina_ponistena( $order_id, $order = null ) {
	$order = $order ? $order : wc_get_order( $order_id );
	if ( ! $order || ! $order->get_meta( '_smena_aktivirano' ) ) {
		return;
	}
	$profil = smena_wc_profil_porudzbine( $order );
	foreach ( smena_wc_paketi_porudzbine( $order ) as $paket => $dana ) {
		$key = smena_wc_paketi()[ $paket ]['kljuc'];
		if ( 'pretplata' === $paket ) {
			$dana = smena_pretplata_sa_gratisom( $dana ); // Oduzmi i gratis dane koje je uplata donela.
		}
		$do  = smena_pomeri_istek( $profil, $key, -$dana );
		$order->add_order_note( 'Tezgarenje: uplata poništena, ' . $key . ' vraćeno na ' . $do . '.' );
	}
	$order->delete_meta_data( '_smena_aktivirano' );
	$order->save();
}
add_action( 'woocommerce_order_status_cancelled', 'smena_wc_porudzbina_ponistena', 10, 2 );
add_action( 'woocommerce_order_status_refunded', 'smena_wc_porudzbina_ponistena', 10, 2 );
add_action( 'woocommerce_order_status_failed', 'smena_wc_porudzbina_ponistena', 10, 2 );

/* -------------------------------------------------------------------------
 * Prikaz u aplikaciji
 * ---------------------------------------------------------------------- */

/**
 * Neplaćena porudžbina trenutnog korisnika za paket (status "Na čekanju" ili "Čeka plaćanje").
 */
function smena_wc_porudzbina_ceka( $paket ) {
	if ( ! is_user_logged_in() ) {
		return null;
	}
	$orders = wc_get_orders(
		array(
			'customer_id' => get_current_user_id(),
			'status'      => array( 'on-hold', 'pending' ),
			'limit'       => 10,
		)
	);
	foreach ( $orders as $order ) {
		if ( isset( smena_wc_paketi_porudzbine( $order )[ $paket ] ) ) {
			return $order;
		}
	}
	return null;
}

/**
 * Link na listu porudžbina (Moj nalog → Porudžbine) – tu su računi i uputstvo za uplatu.
 */
function smena_wc_uplate_url() {
	return wc_get_account_endpoint_url( 'orders' );
}

/**
 * Posle naplate (stranica "Porudžbina primljena"): jasna poruka i povratak u aplikaciju.
 */
add_action(
	'woocommerce_thankyou',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! smena_wc_paketi_porudzbine( $order ) ) {
			return;
		}
		$aktivno = (bool) $order->get_meta( '_smena_aktivirano' );
		echo '<div class="smena-notice my-6">';
		echo $aktivno
			? 'Uplata je evidentirana i paket je aktivan.'
			: 'Paket će biti aktiviran čim uplata legne na račun. Uputstvo za uplatu je iznad i poslato je na tvoj imejl.';
		$povratak = apply_filters( 'smena_wc_povratak_url', smena_page_url( 'pretplata' ), array_keys( smena_wc_paketi_porudzbine( $order ) ) );
		echo ' <a class="font-medium underline" href="' . esc_url( $povratak ) . '">Nazad u aplikaciju →</a></div>';
	},
	20
);
