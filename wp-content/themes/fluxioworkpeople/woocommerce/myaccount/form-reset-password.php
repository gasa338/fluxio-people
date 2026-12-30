<?php
/**
 * Nova lozinka (link iz imejla) – WooCommerce forma u izgledu aplikacije.
 * (Original: woocommerce/templates/myaccount/form-reset-password.php – ista polja, nonce i kuke.)
 *
 * @package fluxioworkpeople
 * @version 9.2.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
<div class="mx-auto flex max-w-md flex-col gap-5">
	<div>
		<h2 class="smena-h1">Nova lozinka</h2>
		<p class="smena-lead mt-2"><?php echo apply_filters( 'woocommerce_reset_password_message', esc_html( 'Upiši novu lozinku dva puta.' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
	</div>

	<?php do_action( 'woocommerce_before_reset_password_form' ); ?>

	<form method="post" class="woocommerce-ResetPassword lost_reset_password flex flex-col gap-4">
		<div class="smena-field">
			<label class="smena-label" for="password_1">Nova lozinka</label>
			<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'password_1', 'name' => 'password_1', 'autocomplete' => 'new-password' ) ); ?>
		</div>
		<div class="smena-field">
			<label class="smena-label" for="password_2">Ponovi novu lozinku</label>
			<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'password_2', 'name' => 'password_2', 'autocomplete' => 'new-password', 'potvrda' => 'password_1' ) ); ?>
		</div>

		<input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>">
		<input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>">

		<?php do_action( 'woocommerce_resetpassword_form' ); ?>

		<input type="hidden" name="wc_reset_password" value="true">
		<button type="submit" class="smena-btn" value="Sačuvaj lozinku">Sačuvaj lozinku</button>

		<?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
	</form>

	<?php do_action( 'woocommerce_after_reset_password_form' ); ?>
</div>
</div>
