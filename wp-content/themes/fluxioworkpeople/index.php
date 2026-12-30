<?php
/**
 * OSNOVNI ŠABLON – lista objava (novosti), arhiva kategorija/oznaka i pretraga.
 * Koristi se kad za stranu ne postoji određeniji šablon (single-oglas.php, archive-oglas.php, page.php…).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_search() ) {
	/* translators: %s: pojam pretrage */
	$smena_naslov = sprintf( 'Rezultati pretrage: %s', get_search_query() );
} elseif ( is_archive() ) {
	$smena_naslov = wp_strip_all_tags( get_the_archive_title() );
} else {
	$smena_naslov = 'Novosti';
}
?>
<main id="sadrzaj" class="smena-main smena-container smena-prose has-global-padding is-layout-constrained">
	<h1 class="smena-h1"><?php echo esc_html( $smena_naslov ); ?></h1>

	<?php if ( is_search() ) : ?>
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="mb-6 flex gap-2">
			<label class="sr-only" for="smena-pretraga">Pretraga</label>
			<input id="smena-pretraga" class="smena-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" required>
			<button type="submit" class="smena-btn">Traži</button>
		</form>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="flex flex-col gap-4">
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article <?php post_class( 'smena-card' ); ?>>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_navigation( array( 'prev_text' => 'Starije', 'next_text' => 'Novije' ) ); ?>
	<?php else : ?>
		<p class="smena-muted">Nema rezultata.</p>
	<?php endif; ?>
</main>
<?php
get_footer();
