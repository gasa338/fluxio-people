<?php
/**
 * Forma za prijavu – WooCommerce prijava (ista polja, nonce i kuke kao woocommerce/templates/myaccount/form-login.php).
 * Obrađuje je WooCommerce (WC_Form_Handler::process_login → wp_signon), tema je samo stilizuje.
 *
 * Koriste je: views/login.php (/prijava/) i woocommerce/myaccount/form-login.php ("Moj nalog").
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?>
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
		<input class="smena-input woocommerce-Input input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true">
	</div>

	<?php do_action( 'woocommerce_login_form' ); ?>

	<label class="smena-check text-sm" for="rememberme">
		<input class="woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" checked>
		<span>Zapamti me na ovom uređaju</span>
	</label>

	<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
	<button type="submit" class="smena-btn woocommerce-form-login__submit" name="login" value="Prijavi se">Prijavi se</button>

	<?php do_action( 'woocommerce_login_form_end' ); // WooCommerce ovde sam dodaje skriveno polje "redirect" iz ?redirect_to=… ?>

</form>
