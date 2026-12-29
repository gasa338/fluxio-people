<?php
/**
 * Lokali (/lokali/) – lista poslodavaca sa brojem trenutno aktivnih oglasa.
 * Podrazumevano: najviše aktivnih oglasa prvo.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Glavni upit arhive /lokali/ (ARHIVA tipa "poslodavac", templates/archive-poslodavac.html) i filteri – inc/arhive.php.
list( $smena_query, $smena_filters ) = smena_arhiva_upit( 'lokali' );
$smena_ids     = wp_list_pluck( $smena_query->posts, 'ID' );
$smena_detalji = $smena_ids ? smena_lokali_aktivni_oglasi( $smena_ids, true ) : array(); // Broj, najraniji i najveća naknada aktivnih oglasa – samo za lokale na strani.

echo smena_view( // phpcs:ignore WordPress.Security.EscapeOutput
	'partials/hero',
	array(
		'naslov'      => 'Lokali koji zapošljavaju',
		'podnaslov'   => 'Restorani, kafići, barovi i hoteli – vidi ko trenutno traži ljude.',
		'akcija'      => smena_page_url( 'lokali' ),
		'filters'     => $smena_filters,
		'drugo'       => 'tip_lokala',
	)
);
?>
<div class="smena-container py-8 md:py-14">
	<div class="lg:grid lg:grid-cols-[290px_1fr] lg:gap-10">
		<div class="lg:sticky lg:top-24 lg:self-start">
			<?php echo smena_view( 'partials/berza-filteri', array( 'tip' => 'lokali', 'filters' => $smena_filters ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>

		<section class="flex min-w-0 flex-col gap-5">
			<?php echo smena_view( 'partials/rezultati-traka', array( 'ukupno' => $smena_query->found_posts, 'jedan' => 'lokal', 'dva' => 'lokala', 'pet' => 'lokala', 'filters' => $smena_filters, 'sortovi' => array_merge( array( '' => 'Najviše oglasa', 'hitno' => 'Najhitniji oglasi' ), smena_vidi_detalje_oglasa() ? array( 'naknada' => 'Najveća ponuđena naknada' ) : array(), array( 'ocena' => 'Najbolje ocenjeni', 'novo' => 'Najnoviji' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php if ( $smena_ids ) : ?>
				<?php $smena_prikaz = smena_prikaz(); ?>
				<div class="<?php echo esc_attr( smena_prikaz_klase( $smena_prikaz ) ); ?>" data-lista>
					<?php foreach ( $smena_ids as $smena_id ) : ?>
						<?php echo smena_view( 'partials/card-lokal', array( 'lokal_id' => $smena_id, 'oglasa' => isset( $smena_detalji[ $smena_id ] ) ? $smena_detalji[ $smena_id ]['broj'] : 0, 'detalji' => isset( $smena_detalji[ $smena_id ] ) ? $smena_detalji[ $smena_id ] : array(), 'prikaz' => $smena_prikaz ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endforeach; ?>
				</div>
				<?php echo smena_view( 'partials/pagination', array( 'query' => null, 'ukupno' => $smena_query->found_posts, 'po_strani' => $smena_po, 'strana' => $smena_strana ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<div class="rounded-2xl bg-secondary p-8 text-center">
					<p class="font-display text-lg font-semibold">Nema lokala za izabrane filtere.</p>
					<p class="smena-muted mt-1">Promeni grad ili tip lokala.</p>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
