<?php
/**
 * Prijava na nalog (/prijava/) – WooCommerce prijava sa izgledom aplikacije.
 * Kuke woocommerce_before/after_customer_login_form ispisuju i WooCommerce poruke (greške).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
	<div class="mx-auto flex max-w-md flex-col gap-5">
		<div>
			<h1 class="smena-h1">Dobro došao nazad.</h1>
			<p class="smena-lead mt-2">Prijavi se i nastavi gde si stao.</p>
		</div>

		<?php if ( function_exists( 'WC' ) ) : ?>
			<?php do_action( 'woocommerce_before_customer_login_form' ); ?>
			<?php echo smena_view( 'partials/forma-prijava' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
		<?php else : ?>
			<?php wp_login_form( array( 'redirect' => smena_login_cilj() ? smena_login_cilj() : smena_page_url( 'profil' ) ) ); ?>
		<?php endif; ?>

		<p class="smena-muted">Jedan nalog – jedan uređaj. Prijavom ovde odjavljuješ se sa drugih uređaja.</p>

		<div class="smena-card flex flex-col gap-2 p-5 sm:p-6">
			<p class="font-medium">Nemaš nalog?</p>
			<div class="grid grid-cols-2 gap-2">
				<a class="smena-btn-outline smena-btn-sm" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'radnik' ) ) ); ?>">Tražim posao</a>
				<a class="smena-btn-outline smena-btn-sm" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>">Tražim radnike</a>
			</div>
		</div>
	</div>
</div>
