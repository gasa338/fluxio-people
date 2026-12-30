<?php
/**
 * Nalozi: prijava, registracija i zaboravljena lozinka preko WOOCOMMERCE / WORDPRESS-a.
 *
 * Tema NE obrađuje prijavu i registraciju sama. Forme na /prijava/ i /registracija/ šalju ista polja
 * i iste nonce-ove kao WooCommerce forma "Moj nalog", pa ih obrađuje WooCommerce (WC_Form_Handler):
 *   - prijava:      wp_signon() → filteri authenticate, wp_authenticate_user, akcija wp_login…
 *   - registracija: wc_create_new_customer() → wp_insert_user(), user_register, woocommerce_created_customer,
 *                   imejl "Novi nalog" iz WooCommerce-a…
 *   - lozinka:      WooCommerce "Zaboravljena lozinka" (/my-account/lost-password/).
 * Zato rade i svi dodaci koji se kače na te kuke (captcha, 2FA, zaštita od napada, newsletter…).
 *
 * Tema samo DOPUNJUJE tok kroz zvanične kuke:
 *   - uloga (radnik/poslodavac) i ime          → woocommerce_new_customer_data
 *   - obavezna polja (ime, uslovi, lozinka 8+, ponovljena lozinka) → woocommerce_process_registration_errors
 *   - profil radnika/lokala posle registracije → woocommerce_created_customer (+ akcija smena_registrovan)
 *   - kuda posle prijave/registracije          → woocommerce_login_redirect / woocommerce_registration_redirect
 *   - poruke na srpskom                        → gettext_woocommerce / gettext_default
 *
 * Stranice /prijava/ i /registracija/ imaju WooCommerce kratki kod [woocommerce_my_account]; izgled obe forme je u
 * woocommerce/myaccount/form-login.php (prepisan WC šablon), pa se dodaci za Google prijavu kače bez izmena.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Jedan nalog ne može biti prijavljen na više uređaja istovremeno:
 * prijava na novom uređaju odjavljuje sve prethodne sesije.
 */
add_action(
	'set_logged_in_cookie',
	function ( $cookie, $expire, $expiration, $user_id, $scheme, $token ) {
		if ( $token && smena_is_app_user( $user_id ) ) {
			WP_Session_Tokens::get_instance( $user_id )->destroy_others( $token );
		}
	},
	10,
	6
);

/* -------------------------------------------------------------------------
 * WooCommerce podešavanja koja aplikacija traži
 * ---------------------------------------------------------------------- */

/*
 * Aplikacija se bez registracije ne može koristiti, pa je registracija na "Moj nalog" uvek uključena.
 * Lozinku bira korisnik u formi (ne šalje se imejlom). Korisničko ime: po podešavanju WooCommerce-a
 * (podrazumevano se pravi iz imejla; prijava ionako ide imejlom).
 */
add_filter( 'pre_option_woocommerce_enable_myaccount_registration', fn() => 'yes' );
add_filter( 'pre_option_woocommerce_registration_generate_password', fn() => 'no' );

/* -------------------------------------------------------------------------
 * Registracija – dopune WooCommerce toka
 * ---------------------------------------------------------------------- */

/**
 * Uloga iz forme registracije (radnik ili poslodavac). Prazno ako forma nije naša.
 */
function smena_reg_uloga() {
	if ( empty( $_POST['register'] ) || empty( $_POST['smena_uloga'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Nonce proverava WooCommerce pre ovih kuka.
		return '';
	}
	return 'poslodavac' === $_POST['smena_uloga'] ? 'poslodavac' : 'radnik'; // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Ime i prezime ili naziv lokala iz forme registracije.
 */
function smena_reg_ime() {
	return isset( $_POST['smena_ime'] ) ? sanitize_text_field( wp_unslash( $_POST['smena_ime'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Provera obaveznih polja pre nego što WooCommerce napravi nalog.
 */
add_filter(
	'woocommerce_process_registration_errors',
	function ( $greske, $username, $password, $email ) {
		if ( ! smena_reg_uloga() ) {
			return $greske;
		}
		if ( '' === smena_reg_ime() ) {
			$greske->add( 'smena_ime', 'Upiši ime i prezime ili naziv lokala.' );
		}
		if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) && strlen( (string) $password ) < 8 ) {
			$greske->add( 'smena_lozinka', 'Lozinka mora imati najmanje 8 znakova.' );
		}
		// Potvrda lozinke (polje „Ponovi lozinku“ – woocommerce/myaccount/form-login.php).
		if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) {
			// Bez wp_unslash: WooCommerce i $password daje u istom (neočišćenom) obliku, pa se porede isto.
			$ponovljena = isset( $_POST['smena_lozinka2'] ) ? (string) $_POST['smena_lozinka2'] : ''; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			if ( (string) $password !== $ponovljena ) {
				$greske->add( 'smena_lozinka2', 'Lozinke se ne poklapaju. Upiši istu lozinku u oba polja.' );
			}
		}
		if ( empty( $_POST['smena_uslovi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$greske->add( 'smena_uslovi', 'Potrebno je da prihvatiš Uslove korišćenja i Politiku privatnosti.' );
		}
		return $greske;
	},
	10,
	4
);

/**
 * Podaci novog korisnika: uloga aplikacije umesto "customer" i ime za prikaz.
 */
add_filter(
	'woocommerce_new_customer_data',
	function ( $podaci ) {
		$uloga = smena_reg_uloga();
		if ( ! $uloga ) {
			return $podaci;
		}
		$ime                    = smena_reg_ime();
		$podaci['role']         = $uloga;
		$podaci['display_name'] = $ime;
		$podaci['nickname']     = $ime;
		if ( 'radnik' === $uloga ) {
			$delovi               = preg_split( '/\s+/u', $ime, 2 );
			$podaci['first_name'] = $delovi[0];
			$podaci['last_name']  = isset( $delovi[1] ) ? $delovi[1] : '';
		}
		$podaci['source'] = 'tezgarenje';
		return $podaci;
	}
);

/**
 * Posle registracije: svaki korisnik dobija svoj profil (radnik ili poslodavac) – kao nacrt dok ga ne popuni.
 */
function smena_posle_registracije( $user_id ) {
	$user  = get_userdata( $user_id );
	$uloga = $user ? smena_current_role( $user_id ) : '';
	if ( ! $uloga || get_user_meta( $user_id, 'smena_profile_id', true ) ) {
		return;
	}
	$ime        = $user->display_name ? $user->display_name : $user->user_email;
	$profile_id = wp_insert_post(
		array(
			'post_type'   => $uloga,
			'post_status' => 'draft',
			'post_title'  => $ime,
			'post_author' => $user_id,
		)
	);
	if ( ! $profile_id || is_wp_error( $profile_id ) ) {
		return;
	}
	update_user_meta( $user_id, 'smena_profile_id', $profile_id );
	smena_update_meta( $profile_id, 'email', $user->user_email );
	smena_profile_defaults( $profile_id );
	do_action( 'smena_registrovan', $user_id, $profile_id, $uloga ); // Npr. promo za nove korisnike (inc/promo.php), istorija.
}
add_action( 'woocommerce_created_customer', 'smena_posle_registracije', 20 );

/**
 * Posle registracije → popunjavanje profila.
 */
add_filter(
	'woocommerce_registration_redirect',
	function ( $url ) {
		return smena_current_role() ? add_query_arg( 'smena_msg', 'registrovan', smena_page_url( 'profil' ) ) : $url;
	}
);

/* -------------------------------------------------------------------------
 * Prijava – kuda posle
 * ---------------------------------------------------------------------- */

/**
 * Posle prijave: tamo odakle je korisnik došao (zaštićena stranica), inače berza po ulozi.
 */
add_filter(
	'woocommerce_login_redirect',
	function ( $url, $user ) {
		$put       = wp_parse_url( (string) $url, PHP_URL_PATH );
		$put       = trim( (string) $put, '/' );
		$bez_cilja = in_array( $put, array( '', 'prijava', 'registracija' ), true ) || ( function_exists( 'wc_get_page_permalink' ) && 0 === strpos( (string) $url, wc_get_page_permalink( 'myaccount' ) ) );
		if ( ! $bez_cilja ) {
			return $url;
		}
		if ( user_can( $user, 'manage_options' ) ) {
			return admin_url();
		}
		$role = smena_current_role( $user->ID );
		if ( 'poslodavac' === $role ) {
			return smena_page_url( 'berza-radnika' );
		}
		return 'radnik' === $role ? smena_page_url( 'berza-poslova' ) : $url;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Stranice
 * ---------------------------------------------------------------------- */

add_action(
	'template_redirect',
	function () {
		if ( is_user_logged_in() ) {
			if ( is_page( array( 'prijava', 'registracija' ) ) ) {
				wp_safe_redirect( smena_page_url( 'profil' ) );
				exit;
			}
			return;
		}

		// "Moj nalog" (bez endpointa) za gosta = naša stranica za prijavu. Zaboravljena lozinka ostaje na WooCommerce-u.
		// Samo stranica "Moj nalog" – /prijava/ i /registracija/ takođe imaju [woocommerce_my_account] (is_account_page() je i tamo tačno).
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'myaccount' ) > 0 && is_page( wc_get_page_id( 'myaccount' ) ) && ! is_wc_endpoint_url() && 'GET' === $_SERVER['REQUEST_METHOD'] ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$nova_lozinka = ! empty( $_GET['password-reset'] ); // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce šalje ovde posle promene lozinke.
			if ( $nova_lozinka && function_exists( 'wc_clear_notices' ) ) {
				wc_clear_notices(); // Poruku prikazujemo na prijavi, na srpskom.
			}
			wp_safe_redirect( $nova_lozinka ? add_query_arg( 'smena_msg', 'lozinka_promenjena', smena_page_url( 'prijava' ) ) : smena_page_url( 'prijava' ) );
			exit;
		}

		// Stranice za koje je potreban nalog: gost ide na prijavu, pa se posle prijave vraća ovde.
		if ( is_page( apply_filters( 'smena_zasticene_stranice', array( 'objavi-smenu', 'moje-smene', 'raspored', 'istorija', 'poruke', 'profil', 'cv' ) ) ) ) {
			$ovde = home_url( add_query_arg( array() ) );
			wp_safe_redirect( add_query_arg( 'redirect_to', rawurlencode( $ovde ), smena_page_url( 'prijava' ) ) );
			exit;
		}
	}
);

/**
 * Cilj posle prijave iz adrese (?redirect_to=…), samo unutar sajta.
 */
function smena_login_cilj() {
	if ( empty( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return '';
	}
	return wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' ); // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Vrednost polja posle neuspešnog slanja (forma se ponovo prikaže sa porukom).
 */
function smena_auth_staro( $polje ) {
	return isset( $_POST[ $polje ] ) && is_string( $_POST[ $polje ] ) ? sanitize_text_field( wp_unslash( $_POST[ $polje ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}

/* -------------------------------------------------------------------------
 * Poruke na srpskom (sajt je na engleskom, pa bi WooCommerce i WordPress poruke bile na engleskom)
 * ---------------------------------------------------------------------- */

/**
 * [ engleski tekst => srpski ] za prijavu, registraciju i lozinku.
 */
function smena_auth_prevodi() {
	return array(
		// WooCommerce.
		'Error:'                                   => 'Greška:',
		'The following problems were found:'       => 'Proveri sledeće:',
		'Username is required.'                    => 'Upiši imejl adresu.',
		'Please provide a valid email address.'    => 'Upiši ispravnu imejl adresu.',
		'An account is already registered with %s. Please log in or use a different email address.' => 'Nalog sa adresom %s već postoji. Prijavi se ili upotrebi drugu adresu.',
		'Please provide a valid account username.' => 'Upiši ispravno korisničko ime.',
		'An account is already registered with that username. Please choose another.' => 'To korisničko ime je zauzeto. Izaberi drugo.',
		'Please create a password for your account.' => 'Upiši lozinku.',
		'Your account was created successfully. Your login details have been sent to your email address.' => 'Nalog je napravljen.',
		'Your account was created successfully and a password has been sent to your email address.' => 'Nalog je napravljen. Lozinka je poslata na tvoj imejl.',
		'Registration is disabled.'                => 'Registracija je trenutno isključena.',
		'Enter a username or email address.'       => 'Upiši imejl adresu.',
		'Invalid username or email.'               => 'Ne postoji nalog sa tom imejl adresom.',
		'Password reset is not allowed for this user' => 'Za ovaj nalog promena lozinke nije dozvoljena.',
		'Please enter your password.'              => 'Upiši novu lozinku.',
		'Passwords do not match.'                  => 'Lozinke se ne poklapaju.',
		'Your password has been reset successfully.' => 'Lozinka je promenjena. Prijavi se novom lozinkom.',
		'This key is invalid or has already been used. Please reset your password again if needed.' => 'Link za promenu lozinke nije ispravan ili je već iskorišćen. Zatraži novi.',
		'Lost your password?'                      => 'Zaboravljena lozinka?',
		'privacy policy'                           => 'Politici privatnosti',
		// WordPress (prijava).
		'<strong>Error:</strong> The username field is empty.' => '<strong>Greška:</strong> Upiši imejl adresu.',
		'<strong>Error:</strong> The email field is empty.'    => '<strong>Greška:</strong> Upiši imejl adresu.',
		'<strong>Error:</strong> The password field is empty.' => '<strong>Greška:</strong> Upiši lozinku.',
		'Unknown email address. Check again or try your username.' => 'Ne postoji nalog sa tom imejl adresom.',
		'<strong>Error:</strong> Unknown email address. Check again or try your username.' => '<strong>Greška:</strong> Ne postoji nalog sa tom imejl adresom.',
		'<strong>Error:</strong> The password you entered for the email address %s is incorrect.' => '<strong>Greška:</strong> Lozinka za adresu %s nije tačna.',
		'<strong>Error:</strong> The username <strong>%s</strong> is not registered on this site. If you are unsure of your username, try your email address instead.' => '<strong>Greška:</strong> Ne postoji nalog <strong>%s</strong>. Prijavi se imejl adresom.',
		'<strong>Error:</strong> The password you entered for the username %s is incorrect.' => '<strong>Greška:</strong> Lozinka za nalog %s nije tačna.',
		'<strong>Error:</strong> There is no account with that username or email address.' => '<strong>Greška:</strong> Ne postoji nalog sa tom imejl adresom.',
	);
}

/**
 * Prevod jedne poruke (samo na sajtu, ne u administraciji).
 */
function smena_auth_prevedi( $prevod, $tekst ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $prevod;
	}
	static $mapa = null;
	if ( null === $mapa ) {
		$mapa = smena_auth_prevodi();
	}
	return isset( $mapa[ $tekst ] ) && $prevod === $tekst ? $mapa[ $tekst ] : $prevod;
}
add_filter( 'gettext_woocommerce', 'smena_auth_prevedi', 10, 2 );

/**
 * Tekst o privatnosti ispod registracije (WooCommerce → Podešavanja → Nalozi i privatnost).
 * Ako je ostao podrazumevani engleski tekst – srpski. Tekst koji je administrator izmenio se ne dira.
 */
add_filter(
	'woocommerce_get_privacy_policy_text',
	function ( $tekst, $vrsta ) {
		$engleski = 'Your personal data will be used to support your experience throughout this website, to manage access to your account, and for other purposes described in our [privacy_policy].';
		if ( 'registration' === $vrsta && $engleski === $tekst ) {
			return 'Tvoje podatke koristimo samo za rad naloga i aplikacije, kako je opisano u [privacy_policy].';
		}
		return $tekst;
	},
	10,
	2
);
add_filter( 'gettext_default', 'smena_auth_prevedi', 10, 2 );
