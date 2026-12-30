<?php
/**
 * Template Name: Informativna stranica (SEO)
 *
 * INFORMATIVNA STRANICA – sekcije iz blok editora preko cele širine (O nama, Kako funkcioniše, Kontakt,
 * Česta pitanja, pravne stranice…). Naslov je u samom sadržaju (hero sekcija), pa se ovde ne ispisuje.
 * Bira se u editoru: Stranica → Šablon → "Informativna stranica (SEO)".
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="sadrzaj" class="smena-main smena-info">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<div class="entry-content wp-block-post-content is-layout-flow">
			<?php the_content(); ?>
		</div>
	<?php endwhile; ?>
</main>
<?php
get_footer();
