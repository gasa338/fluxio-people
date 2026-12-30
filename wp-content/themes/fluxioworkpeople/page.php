<?php
/**
 * STRANICA – podrazumevani šablon: samo sadržaj iz blok editora, bez naslova.
 *
 * Koriste ga ekrani aplikacije koji imaju kratki kod u sadržaju (Profil [smena_profil], Moje smene,
 * Poruke, Raspored, CV, Kontrolna tabla, Pomoć…),
 * WooCommerce stranice (korpa, plaćanje, moj nalog, prijava i registracija – [woocommerce_my_account]) i obične stranice.
 * Ostali šabloni stranica:
 *   page-templates/info.php   – informativne stranice (O nama, Kontakt, pravne stranice…), bira se u editoru,
 *   page-templates/tekst.php  – tekstualna stranica sa naslovom, bira se u editoru,
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="sadrzaj" class="smena-main">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<div class="entry-content wp-block-post-content is-layout-flow">
			<?php the_content(); ?>
		</div>
	<?php endwhile; ?>
</main>
<?php
get_footer();
