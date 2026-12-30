<?php
/**
 * UPUTSTVO (single "uputstvo", modul pomoc/): sadržaj uputstva + ostala uputstva iz iste teme.
 * Spisak tema i pretraga (/pomoc/, /pomoc/tema/…) su u modulu: pomoc/views/pocetna.php.
 *
 * Zajednički deo: template-parts/profil-hero.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

$smena_id   = get_queried_object_id();
$smena_post = get_post( $smena_id );
$smena_tema = wp_get_post_terms( $smena_id, 'uputstvo_tema' );
$smena_tema = $smena_tema && ! is_wp_error( $smena_tema ) ? $smena_tema[0] : null;
$smena_jos  = $smena_tema ? get_posts( array( 'post_type' => 'uputstvo', 'post_status' => 'publish', 'posts_per_page' => 8, 'post__not_in' => array( $smena_id ), 'orderby' => array( 'menu_order' => 'ASC' ), 'tax_query' => array( array( 'taxonomy' => 'uputstvo_tema', 'terms' => $smena_tema->term_id ) ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<?php get_template_part( 'template-parts/profil-hero', null, array( 'naslov' => 'Pomoć i uputstva', 'mrvice' => array( array( 'Pomoć', smena_page_url( 'pomoc' ) ), array( $smena_tema ? $smena_tema->name : 'Uputstvo' ) ) ) ); ?>
<div class="smena-container py-10 md:py-14">
	<div class="grid gap-10 lg:grid-cols-[1fr_320px]">
		<article class="smena-card p-6 md:p-10">
			<h1 class="smena-h1"><?php echo esc_html( get_the_title( $smena_id ) ); ?></h1>
			<?php if ( has_excerpt( $smena_id ) ) : ?>
				<p class="smena-lead mt-2"><?php echo esc_html( get_the_excerpt( $smena_id ) ); ?></p>
			<?php endif; ?>
			<div class="smena-uputstvo-tekst mt-6"><?php echo smena_pomoc_html( $smena_post ); // phpcs:ignore WordPress.Security.EscapeOutput -- sadržaj iz Gutenberga (the_content). ?></div>
		</article>
		<aside class="flex flex-col gap-4">
			<?php if ( $smena_jos ) : ?>
				<section class="smena-card p-6">
					<h2 class="font-display text-lg font-bold"><?php echo esc_html( $smena_tema->name ); ?></h2>
					<ul class="mt-3 flex flex-col gap-2">
						<?php foreach ( $smena_jos as $smena_p ) : ?>
							<li><a class="smena-pomoc-stavka" href="<?php echo esc_url( get_permalink( $smena_p ) ); ?>"><?php echo esc_html( get_the_title( $smena_p ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
			<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'pomoc' ) ); ?>">← Sva uputstva</a>
		</aside>
	</div>
</div>
<?php smena_ekran_kraj( 'uputstvo' ); ?>
</main>
<?php
get_footer();
