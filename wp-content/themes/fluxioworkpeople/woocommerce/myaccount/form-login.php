<?php
/**
 * WooCommerce "Moj nalog" za gosta – prijava u izgledu aplikacije.
 * (Original: woocommerce/templates/myaccount/form-login.php. Registracija je na /registracija/.)
 *
 * Gost koji otvori /my-account/ se preusmerava na /prijava/ (inc/auth.php); ovaj šablon se vidi
 * samo kad WooCommerce sam prikaže formu (npr. posle neuspešne prijave poslate na "Moj nalog").
 *
 * @package fluxioworkpeople
 * @version 9.9.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="smena-container smena-nalog py-8 lg:py-16">
<div class="mx-auto flex max-w-md flex-col gap-5">
	<?php do_action( 'woocommerce_before_customer_login_form' ); ?>

	<h2 class="smena-h1">Prijava</h2>
	<?php echo smena_view( 'partials/forma-prijava' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<p class="smena-muted">Nemaš nalog? <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'registracija' ) ); ?>">Napravi nalog</a></p>

	<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
</div>
</div>
