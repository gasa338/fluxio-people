<?php
/**
 * Pomoć i uputstva (/pomoc/) – početna baze znanja: pretraga + teme sa uputstvima.
 *
 * Deo modula pomoc/ (vidi pomoc/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_q = isset( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 80 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$smena_teme = get_terms( array( 'taxonomy' => 'uputstvo_tema', 'hide_empty' => true ) );
$smena_red  = array_flip( array_keys( smena_pomoc_teme() ) );
if ( ! is_wp_error( $smena_teme ) ) {
	usort( $smena_teme, fn( $a, $b ) => ( $smena_red[ $a->slug ] ?? 99 ) <=> ( $smena_red[ $b->slug ] ?? 99 ) );
}

echo smena_view( 'partials/profil-hero', array( 'naslov' => 'Pomoć i uputstva', 'mrvice' => array( array( 'Početna', home_url( '/' ) ), array( 'Pomoć' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
?>
<div class="smena-container py-10 md:py-14">
	<form method="get" action="<?php echo esc_url( smena_page_url( 'pomoc' ) ); ?>" class="mx-auto flex max-w-2xl gap-2" role="search">
		<label class="sr-only" for="pomoc-q">Pretraži uputstva</label>
		<input id="pomoc-q" type="search" name="q" value="<?php echo esc_attr( $smena_q ); ?>" class="smena-input" placeholder="Šta te zanima? npr. otkazivanje, pretplata, raspored">
		<button type="submit" class="smena-btn w-auto px-6">Traži</button>
	</form>

	<?php if ( '' !== $smena_q ) : ?>
		<?php $smena_rez = get_posts( array( 'post_type' => 'uputstvo', 'post_status' => 'publish', 's' => $smena_q, 'posts_per_page' => 30 ) ); ?>
		<section class="mx-auto mt-10 max-w-3xl">
			<h2 class="font-display text-xl font-bold">Rezultati za „<?php echo esc_html( $smena_q ); ?>“ (<?php echo (int) count( $smena_rez ); ?>)</h2>
			<?php if ( $smena_rez ) : ?>
				<ul class="mt-4 flex flex-col gap-3">
					<?php foreach ( $smena_rez as $smena_u ) : ?>
						<li><a class="smena-pomoc-kartica" href="<?php echo esc_url( get_permalink( $smena_u ) ); ?>"><strong><?php echo esc_html( get_the_title( $smena_u ) ); ?></strong><span><?php echo esc_html( get_the_excerpt( $smena_u ) ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="mt-3 text-muted-foreground">Nema uputstva za tu reč. Probaj drugu reč ili nam piši preko <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'kontakt' ) ); ?>">kontakt stranice</a>.</p>
			<?php endif; ?>
			<p class="mt-6"><a class="smena-link" href="<?php echo esc_url( smena_page_url( 'pomoc' ) ); ?>">← Sva uputstva</a></p>
		</section>
	<?php else : ?>
		<div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
			<?php foreach ( (array) $smena_teme as $smena_t ) : ?>
				<?php $smena_u = get_posts( array( 'post_type' => 'uputstvo', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'tax_query' => array( array( 'taxonomy' => 'uputstvo_tema', 'terms' => $smena_t->term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery ?>
				<section class="smena-card flex flex-col gap-3 p-6">
					<h2 class="font-display text-xl font-bold text-foreground"><?php echo esc_html( $smena_t->name ); ?></h2>
					<ul class="flex flex-col gap-2">
						<?php foreach ( $smena_u as $smena_p ) : ?>
							<li><a class="smena-pomoc-stavka" href="<?php echo esc_url( get_permalink( $smena_p ) ); ?>"><?php echo esc_html( get_the_title( $smena_p ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endforeach; ?>
		</div>
		<p class="mt-10 text-center text-muted-foreground">Nisi našao odgovor? Piši nam preko <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'kontakt' ) ); ?>">kontakt stranice</a>.</p>
	<?php endif; ?>
</div>
