<?php
/**
 * Potvrda: link za novu lozinku je poslat – u izgledu aplikacije.
 * (Original: woocommerce/templates/myaccount/lost-password-confirmation.php – iste kuke.)
 *
 * @package fluxioworkpeople
 * @version 3.9.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
<div class="mx-auto flex max-w-md flex-col gap-5">
	<h2 class="smena-h1">Proveri imejl</h2>

	<?php do_action( 'woocommerce_before_lost_password_confirmation_message' ); ?>

	<div class="smena-notice" role="status"><?php echo esc_html( apply_filters( 'woocommerce_lost_password_confirmation_message', 'Ako nalog sa tom adresom postoji, poslali smo link za novu lozinku. Imejl može da stigne za nekoliko minuta – proveri i spam. Sačekaj bar 10 minuta pre novog pokušaja.' ) ); ?></div>

	<?php do_action( 'woocommerce_after_lost_password_confirmation_message' ); ?>

	<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">← Nazad na prijavu</a>
</div>
</div>
