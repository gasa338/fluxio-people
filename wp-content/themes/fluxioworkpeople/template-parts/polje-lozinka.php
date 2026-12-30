<?php
/**
 * Polje za lozinku sa dugmetom „Prikaži lozinku“ (oko). Klik prebacuje tačkice ↔ tekst (smena.js, odeljak 13).
 *
 * Koriste ga: woocommerce/myaccount/form-login.php (prijava; registracija: lozinka + potvrda),
 * woocommerce/myaccount/form-reset-password.php, dashboard/views/podesavanja.php, dashboard/views/obrisi-nalog.php.
 *
 * Namerno BEZ klase "woocommerce-Input": tako WooCommerce ne dodaje svoje, drugo dugme (woocommerce.js).
 *
 * Args:
 *   id           – id polja (za <label for>)
 *   name         – ime polja u formi
 *   autocomplete – "new-password" (nova lozinka) ili "current-password" (prijava)
 *   minlength    – najmanje znakova (0 = bez ograničenja)
 *   required     – obavezno polje (podrazumevano da)
 *   placeholder  – tekst u praznom polju
 *   potvrda      – id polja čiju vrednost ovo polje mora da ponovi (npr. "reg_password" za „Ponovi lozinku“)
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_l_id      = $args['id'] ?? 'lozinka';
$smena_l_name    = $args['name'] ?? 'password';
$smena_l_auto    = $args['autocomplete'] ?? 'current-password';
$smena_l_min     = (int) ( $args['minlength'] ?? 0 );
$smena_l_obavezno = $args['required'] ?? true;
$smena_l_ph      = $args['placeholder'] ?? '';
$smena_l_potvrda = $args['potvrda'] ?? '';
?>
<div class="smena-lozinka">
	<input
		class="smena-input input-text"
		type="password"
		id="<?php echo esc_attr( $smena_l_id ); ?>"
		name="<?php echo esc_attr( $smena_l_name ); ?>"
		autocomplete="<?php echo esc_attr( $smena_l_auto ); ?>"
		<?php if ( $smena_l_min ) : ?>minlength="<?php echo esc_attr( $smena_l_min ); ?>"<?php endif; ?>
		<?php if ( $smena_l_obavezno ) : ?>required aria-required="true"<?php endif; ?>
		<?php if ( $smena_l_ph ) : ?>placeholder="<?php echo esc_attr( $smena_l_ph ); ?>"<?php endif; ?>
		<?php if ( $smena_l_potvrda ) : ?>data-smena-potvrda="<?php echo esc_attr( $smena_l_potvrda ); ?>"<?php endif; ?>
	>
	<button type="button" class="smena-lozinka-oko" aria-controls="<?php echo esc_attr( $smena_l_id ); ?>" aria-pressed="false" aria-label="Prikaži lozinku" title="Prikaži lozinku">
		<?php echo smena_icon( 'oko', 'size-5 smena-oko-pokazi' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo smena_icon( 'oko-skriveno', 'size-5 smena-oko-sakrij' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</button>
</div>
