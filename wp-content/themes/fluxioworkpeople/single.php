<?php
/**
 * JEDNA OBJAVA (novost) i svaki tip sadržaja koji nema svoj šablon.
 * Oglas, radnik, lokal i uputstvo imaju svoje: single-oglas.php, single-radnik.php, single-poslodavac.php, single-uputstvo.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="sadrzaj" class="smena-main smena-container smena-prose has-global-padding is-layout-constrained">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article <?php post_class(); ?>>
			<h1 class="smena-h1"><?php the_title(); ?></h1>
			<p class="smena-muted"><?php echo esc_html( get_the_date() ); ?></p>
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'large', array( 'style' => 'border-radius:12px' ) ); ?>
			<?php endif; ?>
			<div class="entry-content wp-block-post-content is-layout-constrained">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
