<?php
/**
 * Registracija (/registracija/) – WooCommerce registracija sa izgledom aplikacije.
 * Ista polja, nonce i kuke kao woocommerce/templates/myaccount/form-login.php (deo "Register").
 * Obrađuje je WooCommerce (WC_Form_Handler::process_registration → wc_create_new_customer).
 * Dodatna polja (uloga, ime, uslovi) tema čita u inc/auth.php preko WooCommerce filtera.
 *
 * Posle registracije korisnik popunjava profil na stranici /profil/.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_uloga = smena_auth_staro( 'smena_uloga' );
if ( ! $smena_uloga ) {
	$smena_uloga = isset( $_GET['uloga'] ) ? sanitize_key( $_GET['uloga'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}
$smena_uloga = 'poslodavac' === $smena_uloga ? 'poslodavac' : 'radnik';
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
	<div class="mx-auto flex max-w-md flex-col gap-5">
		<div>
			<h1 class="smena-h1"><?php echo 'poslodavac' === $smena_uloga ? 'Pronađi ljude za svoju smenu.' : 'Tvoja sledeća smena počinje ovde.'; ?></h1>
			<p class="smena-lead mt-2"><?php echo 'poslodavac' === $smena_uloga ? 'Napravi nalog lokala. Pretplata otključava kontakte, čet i objavu oglasa.' : 'Napravi besplatan nalog. Poslodavci pronalaze tebe, a ti biraš angažovanje.'; ?></p>
		</div>

		<?php if ( function_exists( 'WC' ) ) : ?>
			<?php do_action( 'woocommerce_before_customer_login_form' ); // Poruke (greške) iz WooCommerce-a. ?>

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
						<input class="smena-input woocommerce-Input input-text" type="password" name="password" id="reg_password" autocomplete="new-password" minlength="8" required aria-required="true">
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

				<?php do_action( 'woocommerce_register_form_end' ); ?>

			</form>

			<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
		<?php else : ?>
			<div class="smena-notice smena-notice-error">Registracija trenutno nije dostupna (WooCommerce nije aktivan).</div>
		<?php endif; ?>

		<?php echo smena_pomoc_link( 'registracija-i-nalog', 'Pomoć oko naloga' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
		<p class="smena-muted">Već imaš nalog? <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">Prijavi se</a></p>
	</div>
</div>
