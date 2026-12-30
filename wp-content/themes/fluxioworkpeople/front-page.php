<?php
/**
 * NASLOVNA – stranica izabrana u Podešavanja → Čitanje (stranica "Početna"), uređuje se u blok editoru.
 * Ako je za naslovnu izabrana lista objava, koristi se index.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

if ( is_home() ) {
	get_template_part( 'index' );
	return;
}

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
