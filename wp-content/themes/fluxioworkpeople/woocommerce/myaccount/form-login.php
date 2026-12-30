<?php
/**
 * PRIJAVA i REGISTRACIJA – WooCommerce šablon "myaccount/form-login.php", prepisan u temi
 * (original: wp-content/plugins/woocommerce/templates/myaccount/form-login.php).
 *
 * Prikazuje ga WooCommerce kratki kod [woocommerce_my_account] kad gost otvori stranicu:
 *  - /registracija/  → forma za registraciju,
 *  - /prijava/       → forma za prijavu (i "Moj nalog", ako ga WooCommerce prikaže gostu).
 * Obe stranice u sadržaju imaju samo [woocommerce_my_account] (Stranice → Uredi).
 *
 * Forme imaju ista polja, nonce i kuke kao original, pa dodaci za prijavu (Google / Facebook prijava,
 * captcha, 2FA) koji se kače na WooCommerce rade bez izmena u temi:
 *   woocommerce_before_customer_login_form / woocommerce_after_customer_login_form
 *   woocommerce_login_form_start / woocommerce_login_form / woocommerce_login_form_end
 *   woocommerce_register_form_tag / woocommerce_register_form_start / woocommerce_register_form / woocommerce_register_form_end
 *
 * Obrađuje WooCommerce: WC_Form_Handler::process_login (wp_signon) i process_registration (wc_create_new_customer).
 * Dodatna polja registracije (uloga, ime, uslovi, ponovljena lozinka, promo) čita inc/auth.php.
 *
 * @package fluxioworkpeople
 * @version 9.9.0
 */

defined( 'ABSPATH' ) || exit;

$smena_registracija = is_page( 'registracija' );

if ( $smena_registracija ) {
	$smena_uloga = smena_auth_staro( 'smena_uloga' );
	if ( ! $smena_uloga ) {
		$smena_uloga = isset( $_GET['uloga'] ) ? sanitize_key( $_GET['uloga'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}
	$smena_uloga = 'poslodavac' === $smena_uloga ? 'poslodavac' : 'radnik';
}
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
	<div class="mx-auto flex max-w-md flex-col gap-5">

		<?php echo smena_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- Poruke teme (?smena_msg=…), npr. „Lozinka je promenjena“. ?>

		<?php if ( $smena_registracija ) : ?>

			<?php /* ================= REGISTRACIJA ================= */ ?>
			<div>
				<h1 class="smena-h1"><?php echo 'poslodavac' === $smena_uloga ? 'Pronađi ljude za svoju smenu.' : 'Tvoja sledeća smena počinje ovde.'; ?></h1>
				<p class="smena-lead mt-2"><?php echo 'poslodavac' === $smena_uloga ? 'Napravi nalog lokala. Pretplata otključava kontakte, čet i objavu oglasa.' : 'Napravi besplatan nalog. Poslodavci pronalaze tebe, a ti biraš angažovanje.'; ?></p>
			</div>

			<?php do_action( 'woocommerce_before_customer_login_form' ); // Poruke (greške) iz WooCommerce-a; dodaci (npr. Google prijava). ?>

			<form method="post" class="woocommerce-form woocommerce-form-register register flex flex-col gap-4" action="<?php echo esc_url( smena_page_url( 'registracija' ) ); ?>" <?php do_action( 'woocommerce_register_form_tag' ); ?>>

				<?php do_action( 'woocommerce_register_form_start' ); ?>

				<div class="flex gap-1 rounded-xl bg-grey-96 p-1" role="radiogroup" aria-label="Uloga">
					<label class="smena-tab-radio"><input type="radio" name="smena_uloga" value="radnik" <?php checked( $smena_uloga, 'radnik' ); ?>><span>Radnik</span></label>
					<label class="smena-tab-radio"><input type="radio" name="smena_uloga" value="poslodavac" <?php checked( $smena_uloga, 'poslodavac' ); ?>><span>Poslodavac</span></label>
				</div>

				<div class="smena-field">
					<label class="smena-label" for="reg_ime">Ime i prezime ili naziv lokala</label>
					<input class="smena-input input-text" id="reg_ime" name="smena_ime" value="<?php echo esc_attr( smena_auth_staro( 'smena_ime' ) ); ?>" required autocomplete="name">
				</div>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>
					<div class="smena-field">
						<label class="smena-label" for="reg_username">Korisničko ime</label>
						<input class="smena-input woocommerce-Input input-text" type="text" name="username" id="reg_username" autocomplete="username" value="<?php echo esc_attr( smena_auth_staro( 'username' ) ); ?>" required aria-required="true">
					</div>
				<?php endif; ?>

				<div class="smena-field">
					<label class="smena-label" for="reg_email">Imejl adresa</label>
					<input class="smena-input woocommerce-Input input-text" type="email" name="email" id="reg_email" autocomplete="email" value="<?php echo esc_attr( smena_auth_staro( 'email' ) ); ?>" required aria-required="true">
				</div>

				<?php if ( 'no' === get_option( 'woocommerce_registration_generate_password' ) ) : ?>
					<div class="smena-field">
						<label class="smena-label" for="reg_password">Lozinka · najmanje 8 znakova</label>
						<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'reg_password', 'name' => 'password', 'autocomplete' => 'new-password', 'minlength' => 8 ) ); ?>
					</div>
					<div class="smena-field">
						<label class="smena-label" for="reg_password2">Ponovi lozinku</label>
						<?php // Mora da bude ista kao lozinka: proverava smena.js (odmah) i inc/auth.php (pri slanju). ?>
						<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'reg_password2', 'name' => 'smena_lozinka2', 'autocomplete' => 'new-password', 'minlength' => 8, 'potvrda' => 'reg_password' ) ); ?>
					</div>
				<?php else : ?>
					<p class="smena-help">Link za postavljanje lozinke stiže na tvoj imejl.</p>
				<?php endif; ?>

				<?php do_action( 'woocommerce_register_form' ); // Npr. tekst o privatnosti iz WooCommerce-a, captcha dodaci. ?>

				<?php // Obavezno: uslovi (datum i verzija se pamte – pravno/inc/saglasnost.php). Link se otvara u novom tabu da se forma ne izgubi. ?>
				<label class="smena-check text-sm"><input type="checkbox" name="smena_uslovi" value="1" required <?php checked( (bool) smena_auth_staro( 'smena_uslovi' ) ); ?>> <span>Prihvatam <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'uslovi-koriscenja' ) ); ?>" target="_blank" rel="noopener">Uslove korišćenja</a> i potvrđujem da sam pročitao/la <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'politika-privatnosti' ) ); ?>" target="_blank" rel="noopener">Politiku privatnosti</a>.</span></label>

				<?php // Nije obavezno i NIJE unapred označeno (zakon traži izričitu saglasnost za promotivne imejlove). ?>
				<label class="smena-check text-sm"><input type="checkbox" name="smena_promo_mejl" value="1" <?php checked( (bool) smena_auth_staro( 'smena_promo_mejl' ) ); ?>> <span>Želim da primam novosti i ponude Tezgarenja imejlom (nije obavezno). Odjava je moguća bilo kada.</span></label>

				<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
				<button type="submit" class="smena-btn woocommerce-form-register__submit" name="register" value="Napravi nalog">Napravi nalog</button>

				<?php do_action( 'woocommerce_register_form_end' ); // Npr. dugme „Nastavi sa Google nalogom“. ?>

			</form>

			<?php do_action( 'woocommerce_after_customer_login_form' ); ?>

			<?php echo smena_pomoc_link( 'registracija-i-nalog', 'Pomoć oko naloga' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<p class="smena-muted">Već imaš nalog? <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">Prijavi se</a></p>

		<?php else : ?>

			<?php /* ================= PRIJAVA ================= */ ?>
			<div>
				<h1 class="smena-h1">Dobro došao nazad.</h1>
				<p class="smena-lead mt-2">Prijavi se i nastavi gde si stao.</p>
			</div>

			<?php do_action( 'woocommerce_before_customer_login_form' ); // Poruke (greške) iz WooCommerce-a; dodaci (npr. Google prijava). ?>

			<form method="post" class="woocommerce-form woocommerce-form-login login flex flex-col gap-4" action="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">

				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<div class="smena-field">
					<label class="smena-label" for="username">Imejl adresa</label>
					<input class="smena-input woocommerce-Input input-text" type="text" name="username" id="username" autocomplete="username" inputmode="email" value="<?php echo esc_attr( smena_auth_staro( 'username' ) ); ?>" required aria-required="true">
				</div>
				<div class="smena-field">
					<div class="flex items-center justify-between gap-3">
						<label class="smena-label" for="password">Lozinka</label>
						<a class="smena-link text-sm" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Zaboravljena lozinka?</a>
					</div>
					<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password' ) ); ?>
				</div>

				<?php do_action( 'woocommerce_login_form' ); ?>

				<label class="smena-check text-sm" for="rememberme">
					<input class="woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" checked>
					<span>Zapamti me na ovom uređaju</span>
				</label>

				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
				<button type="submit" class="smena-btn woocommerce-form-login__submit" name="login" value="Prijavi se">Prijavi se</button>

				<?php do_action( 'woocommerce_login_form_end' ); // WooCommerce ovde dodaje skriveno polje "redirect" iz ?redirect_to=…; dodaci npr. dugme „Prijavi se Google nalogom“. ?>

			</form>

			<?php do_action( 'woocommerce_after_customer_login_form' ); ?>

			<p class="smena-muted">Jedan nalog – jedan uređaj. Prijavom ovde odjavljuješ se sa drugih uređaja.</p>

			<div class="smena-card flex flex-col gap-2 p-5 sm:p-6">
				<p class="font-medium">Nemaš nalog?</p>
				<div class="grid grid-cols-2 gap-2">
					<a class="smena-btn-outline smena-btn-sm" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'radnik' ) ) ); ?>">Tražim posao</a>
					<a class="smena-btn-outline smena-btn-sm" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>">Tražim radnike</a>
				</div>
			</div>

		<?php endif; ?>

	</div>
</div>
