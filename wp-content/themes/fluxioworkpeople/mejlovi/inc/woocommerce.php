<?php
/**
 * WooCommerce imejlovi KUPCU na srpskom: nov nalog (posle registracije), promena lozinke, porudžbine.
 *
 * Registraciju obrađuje WooCommerce (inc/auth.php), pa imejl „Nalog je napravljen“ šalje WooCommerce
 * (WooCommerce → Podešavanja → Imejlovi → „Account created“). Sajt je na engleskom (en_US), pa tema prevodi
 * podrazumevane tekstove tih imejlova – ALI samo dok WooCommerce pravi imejl za kupca
 * (kuke woocommerce_allow_switching_email_locale / woocommerce_allow_restoring_email_locale),
 * da se ne menja tekst u WooCommerce podešavanjima ni u imejlovima administratoru.
 *
 * Tekst koji administrator sam upiše u podešavanjima imejla (naslov, zaglavlje, dodatni sadržaj) ima prednost –
 * prevodi se samo podrazumevani engleski tekst.
 *
 * Deo modula mejlovi/ (vidi mejlovi/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * [ engleski tekst => srpski ] za imejlove kupcu.
 */
function smena_wc_mejl_prevodi() {
	return array(
		// Opšte.
		'Hi %s,'                                     => 'Zdravo, %s,',
		'Hi,'                                        => 'Zdravo,',
		'My account'                                 => 'Moj nalog',
		'Username: <b>%s</b>'                        => 'Korisničko ime: <b>%s</b>',
		'Username: %s'                               => 'Korisničko ime: %s',

		// Nov nalog (registracija).
		'Your {site_title} account has been created!' => '{site_title}: tvoj nalog je napravljen',
		'Welcome to {site_title}'                    => 'Dobro došao na {site_title}',
		'Thanks for creating an account on %s. Here’s a copy of your user details.' => 'Hvala što si napravio nalog – dobro došao na %s. Ovo su podaci tvog naloga.',
		'Thanks for creating an account on %1$s. Your username is %2$s. You can access your account area to view orders, change your password, and more at: %3$s' => 'Hvala što si napravio nalog – dobro došao na %1$s. Korisničko ime: %2$s. Prijavljuješ se imejl adresom i lozinkom koju si izabrao: %3$s',
		'You can access your account area to view orders, change your password, and more via the link below:' => 'Prijavljuješ se imejl adresom i lozinkom koju si izabrao. Sledeći korak: popuni profil, da bi te lokali (ili radnici) pronašli.',
		'Set your new password.'                     => 'Postavi lozinku.',
		'Click here to set your new password.'       => 'Klikni ovde da postaviš lozinku.',
		'We look forward to seeing you soon.'        => 'Vidimo se u aplikaciji!',

		// Promena lozinke.
		'Reset your password for {site_title}'       => '{site_title}: promena lozinke',
		'Password Reset Request for {site_title}'    => '{site_title}: promena lozinke',
		'Reset your password'                        => 'Promeni lozinku',
		'Password Reset Request'                     => 'Promena lozinke',
		'Someone has requested a new password for the following account on %s:' => 'Neko je zatražio novu lozinku za tvoj nalog (%s):',
		'If you didn’t make this request, just ignore this email. If you’d like to proceed, reset your password via the link below:' => 'Ako to nisi bio ti, samo zanemari ovaj imejl – lozinka ostaje ista. Ako jesi, novu lozinku postavljaš preko linka:',
		'If you didn\'t make this request, just ignore this email. If you\'d like to proceed:' => 'Ako to nisi bio ti, samo zanemari ovaj imejl. Ako jesi:',
		'Click here to reset your password'          => 'Klikni ovde da promeniš lozinku',
		'Thanks for reading.'                        => 'Tim Tezgarenja',

		// Porudžbine (pretplata i dodaci).
		'Your order from {site_title} is on hold'    => '{site_title}: porudžbina čeka uplatu',
		'Your {site_title} order has been received!' => '{site_title}: primili smo tvoju porudžbinu',
		'Your order is on hold'                      => 'Porudžbina čeka uplatu',
		'Thank you for your order'                   => 'Hvala na porudžbini',
		'Thanks for your order. It’s on-hold until we confirm that payment has been received.' => 'Hvala na porudžbini. Uključićemo je čim potvrdimo da je uplata stigla.',
		'We’ve received your order and it’s currently on hold until we can confirm your payment has been processed.' => 'Primili smo tvoju porudžbinu. Uključićemo je čim potvrdimo da je uplata stigla.',
		'Here’s a reminder of what you’ve ordered:'  => 'Šta si poručio:',
		'Just to let you know &mdash; we’ve received your order, and it is now being processed.' => 'Primili smo tvoju porudžbinu i obrađujemo je.',
		'Your order from {site_title} is on its way!' => '{site_title}: uplata je potvrđena',
		'Your {site_title} order is now complete'    => '{site_title}: uplata je potvrđena',
		'Good things are heading your way!'          => 'Plaćeno – usluga je uključena',
		'Thanks for shopping with us'                => 'Hvala na uplati',
		'Thanks for shopping with us.'               => 'Hvala na uplati.',
		'We have finished processing your order.'    => 'Uplata je potvrđena i usluga je uključena.',
		'Thanks again! If you need any help with your order, please contact us at {store_email}.' => 'Hvala još jednom! Ako ti treba pomoć oko porudžbine, piši nam na {store_email}.',
		'We look forward to fulfilling your order soon.' => 'Uključujemo uslugu čim stigne uplata.',
		'Thanks for using {site_url}!'               => 'Hvala što koristiš {site_url}!',
		'Order summary'                              => 'Pregled porudžbine',
		'Order #%s'                                  => 'Porudžbina br. %s',
		'[Order #%s]'                                => '[Porudžbina br. %s]',
		'Product'                                    => 'Usluga',
		'Quantity'                                   => 'Količina',
		'Price'                                      => 'Cena',
		'Free!'                                      => 'Besplatno',
		'Note:'                                      => 'Napomena:',
		'Customer note'                              => 'Napomena kupca',
		'Subtotal:'                                  => 'Međuzbir:',
		'Discount:'                                  => 'Popust:',
		'Total:'                                     => 'Ukupno:',
		'Payment method:'                            => 'Način plaćanja:',
		'Billing address'                            => 'Podaci za račun',
		'Our bank details'                           => 'Podaci za uplatu',
		'Bank'                                       => 'Banka',
		'Account number'                             => 'Broj računa',
	);
}

/**
 * Prevod je uključen samo dok WooCommerce pravi imejl za kupca.
 */
$GLOBALS['smena_wc_mejl_kupcu'] = false;

add_filter(
	'woocommerce_allow_switching_email_locale',
	function ( $dozvoli, $email ) {
		$GLOBALS['smena_wc_mejl_kupcu'] = is_object( $email ) && method_exists( $email, 'is_customer_email' ) && $email->is_customer_email();
		return $dozvoli;
	},
	10,
	2
);
add_filter(
	'woocommerce_allow_restoring_email_locale',
	function ( $dozvoli ) {
		$GLOBALS['smena_wc_mejl_kupcu'] = false;
		return $dozvoli;
	}
);

/**
 * Prevedi podrazumevani engleski tekst (samo ako nije već preveden drugim prevodom).
 */
add_filter(
	'gettext_woocommerce',
	function ( $prevod, $tekst ) {
		if ( empty( $GLOBALS['smena_wc_mejl_kupcu'] ) || $prevod !== $tekst ) {
			return $prevod;
		}
		static $mapa = null;
		if ( null === $mapa ) {
			$mapa = smena_wc_mejl_prevodi();
		}
		return isset( $mapa[ $tekst ] ) ? $mapa[ $tekst ] : $prevod;
	},
	20,
	2
);

/**
 * „Dodatni sadržaj“ na dnu imejla WooCommerce čita iz podešavanja napravljenih pre prevoda, pa se prevodi ovde
 * (samo ako je ostao podrazumevani engleski tekst – tekst koji je administrator upisao se ne dira).
 */
foreach ( array( 'customer_new_account', 'customer_reset_password', 'customer_on_hold_order', 'customer_processing_order', 'customer_completed_order' ) as $smena_wc_id ) {
	add_filter(
		'woocommerce_email_additional_content_' . $smena_wc_id,
		function ( $sadrzaj, $objekat = null, $email = null ) {
			$sadrzaj = trim( (string) $sadrzaj );
			foreach ( smena_wc_mejl_prevodi() as $en => $sr ) {
				// WooCommerce je već zamenio oznake ({store_email}…), pa poredimo sa istom zamenom.
				$en_gotov = is_object( $email ) && method_exists( $email, 'format_string' ) ? $email->format_string( $en ) : $en;
				if ( $sadrzaj === $en || $sadrzaj === $en_gotov ) {
					return is_object( $email ) && method_exists( $email, 'format_string' ) ? $email->format_string( $sr ) : $sr;
				}
			}
			return $sadrzaj;
		},
		10,
		3
	);
}

/**
 * Ime pošiljaoca WooCommerce imejlova: ako u WooCommerce → Podešavanja → Imejlovi nije upisano – „Tezgarenje“
 * (isto kao imejlovi aplikacije). Adresu pošiljaoca određuje SMTP dodatak / WooCommerce podešavanje.
 */
add_filter(
	'woocommerce_email_from_name',
	function ( $ime ) {
		return '' === trim( (string) $ime ) ? SMENA_NAZIV : $ime;
	}
);

/**
 * Oznaka valute: WooCommerce za dinar podrazumevano piše ćirilicom („рсд“), a aplikacija svuda „RSD“ (smena_rsd()).
 */
add_filter(
	'woocommerce_currency_symbol',
	function ( $simbol, $valuta ) {
		return 'RSD' === $valuta ? 'RSD' : $simbol;
	},
	10,
	2
);
