<?php
/**
 * UPUTSTVA PO TEMI (/pomoc/tema/nalog/…) – isti ekran kao stranica Pomoć (modul pomoc/views/pocetna.php),
 * sa izabranom temom.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="sadrzaj" class="smena-main">
	<?php echo do_shortcode( '[smena_pomoc]' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Ekran modula pomoc/. ?>
</main>
<?php
get_footer();
