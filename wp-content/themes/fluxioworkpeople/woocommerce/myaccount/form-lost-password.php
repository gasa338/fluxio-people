<?php
/**
 * Zaboravljena lozinka – WooCommerce forma u izgledu aplikacije.
 * (Original: woocommerce/templates/myaccount/form-lost-password.php – ista polja, nonce i kuke.)
 *
 * @package fluxioworkpeople
 * @version 9.2.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
<div class="mx-auto flex max-w-md flex-col gap-5">
	<div>
		<h2 class="smena-h1">Zaboravljena lozinka</h2>
		<p class="smena-lead mt-2"><?php echo apply_filters( 'woocommerce_lost_password_message', esc_html( 'Upiši imejl adresu naloga. Poslaćemo ti link za novu lozinku.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	</div>

	<?php do_action( 'woocommerce_before_lost_password_form' ); ?>

	<form method="post" class="woocommerce-ResetPassword lost_reset_password flex flex-col gap-4">
		<div class="smena-field">
			<label class="smena-label" for="user_login">Imejl adresa</label>
			<input class="smena-input woocommerce-Input input-text" type="text" name="user_login" id="user_login" autocomplete="username" inputmode="email" required aria-required="true">
		</div>

		<?php do_action( 'woocommerce_lostpassword_form' ); ?>

		<input type="hidden" name="wc_reset_password" value="true">
		<button type="submit" class="smena-btn" value="Pošalji link">Pošalji link</button>

		<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
	</form>

	<?php do_action( 'woocommerce_after_lost_password_form' ); ?>

	<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">← Nazad na prijavu</a>
</div>
</div>
