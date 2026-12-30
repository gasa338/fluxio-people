<?php
/**
 * Template Name: Tekstualna stranica (sa naslovom)
 *
 * TEKSTUALNA STRANICA – naslov stranice + tekst u uskoj koloni (za duže tekstove bez sekcija).
 * Bira se u editoru: Stranica → Šablon → "Tekstualna stranica (sa naslovom)".
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="sadrzaj" class="smena-main smena-container smena-prose has-global-padding is-layout-constrained">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<h1 class="smena-h1"><?php the_title(); ?></h1>
		<div class="entry-content wp-block-post-content is-layout-constrained">
			<?php the_content(); ?>
		</div>
	<?php endwhile; ?>
</main>
<?php
get_footer();
