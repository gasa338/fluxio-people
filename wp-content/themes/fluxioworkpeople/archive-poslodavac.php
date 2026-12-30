<?php
/**
 * LOKALI – arhiva tipa "poslodavac" (/lokali/): lista lokala sa brojem trenutno aktivnih oglasa.
 * Podrazumevano: najviše aktivnih oglasa prvo. Isti šablon koristi i lista po tipu lokala (taxonomy-tip_lokala.php).
 * Upit i filteri iz adrese: inc/arhive.php, inc/filteri.php.
 *
 * Kartica lokala je ovde u šablonu (koristi se samo na ovoj listi).
 * Zajednički delovi: template-parts/hero.php, berza-filteri.php, rezultati-traka.php, pagination.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Glavni upit arhive /lokali/ i filteri – inc/arhive.php.
list( $smena_query, $smena_filters ) = smena_arhiva_upit( 'lokali' );
$smena_ids     = wp_list_pluck( $smena_query->posts, 'ID' );
$smena_detalji = $smena_ids ? smena_lokali_aktivni_oglasi( $smena_ids, true ) : array(); // Broj, najraniji i najveća naknada aktivnih oglasa – samo za lokale na strani.
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<?php
get_template_part(
	'template-parts/hero',
	null,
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
			<?php get_template_part( 'template-parts/berza-filteri', null, array( 'tip' => 'lokali', 'filters' => $smena_filters ) ); ?>
		</div>

		<section class="flex min-w-0 flex-col gap-5">
			<?php get_template_part( 'template-parts/rezultati-traka', null, array( 'ukupno' => $smena_query->found_posts, 'jedan' => 'lokal', 'dva' => 'lokala', 'pet' => 'lokala', 'filters' => $smena_filters, 'sortovi' => array_merge( array( '' => 'Najviše oglasa', 'hitno' => 'Najhitniji oglasi' ), smena_vidi_detalje_oglasa() ? array( 'naknada' => 'Najveća ponuđena naknada' ) : array(), array( 'ocena' => 'Najbolje ocenjeni', 'novo' => 'Najnoviji' ) ) ) ); ?>

			<?php if ( $smena_ids ) : ?>
				<?php $smena_prikaz = smena_prikaz(); ?>
				<div class="<?php echo esc_attr( smena_prikaz_klase( $smena_prikaz ) ); ?>" data-lista>
					<?php foreach ( $smena_ids as $smena_id ) : ?>
						<?php
						// Kartica lokala (po uzoru na "jobi" company card): broj aktivnih oglasa (zelena oznaka sa pulsirajućom tačkom)
						// i najveća ponuđena naknada. Zeleni ugao = najbolje ocenjen lokal (prosek ≥ 4,5 i bar 3 ocene).
						$smena_k_detalji = isset( $smena_detalji[ $smena_id ] ) ? $smena_detalji[ $smena_id ] : array();
						$smena_k_oglasa  = isset( $smena_detalji[ $smena_id ] ) ? $smena_detalji[ $smena_id ]['broj'] : 0;
						$smena_k_lista = 'lista' === $smena_prikaz;
						$smena_k_broj  = (int) smena_meta( $smena_id, 'broj_ocena', 0 );
						$smena_k_pros  = (float) smena_meta( $smena_id, 'prosek', 0 );
						$smena_k_top   = $smena_k_broj >= 3 && $smena_k_pros >= 4.5;
						$smena_k_link  = get_permalink( $smena_id );
						$smena_k_info  = implode( ' · ', array_filter( array( smena_label( smena_tipovi_lokala(), smena_meta( $smena_id, 'tip_lokala' ) ), trim( explode( ',', (string) smena_meta( $smena_id, 'grad' ) )[0] ) ) ) );
						$smena_k_ocena = $smena_k_broj ? '★ ' . number_format( $smena_k_pros, 1, ',', '' ) . ' · ' . $smena_k_broj . ' ' . smena_plural( $smena_k_broj, 'ocena', 'ocene', 'ocena' ) : 'Nov lokal';
						$smena_k_max   = ! empty( $smena_k_detalji['naknada'] ) && smena_vidi_detalje_oglasa() ? 'do ' . smena_rsd( $smena_k_detalji['naknada'] ) : '';
						$smena_k_uziv  = $smena_k_oglasa ? '<span class="smena-uzivo">' . (int) $smena_k_oglasa . ' ' . esc_html( smena_plural( (int) $smena_k_oglasa, 'aktivan oglas', 'aktivna oglasa', 'aktivnih oglasa' ) ) . '</span>' : '<span class="text-xs text-muted-foreground">Trenutno bez oglasa</span>';
						?>
						<?php if ( $smena_k_lista ) : ?>
							<article class="smena-kartica flex-row items-center gap-4 p-4 sm:p-5">
								<?php if ( $smena_k_top ) : ?><span class="smena-ugao" title="Najbolje ocenjen"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
								<?php echo smena_logo_html( $smena_id, 'size-14 text-xl sm:size-16' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<div class="grid min-w-0 flex-1 gap-x-6 gap-y-1 md:grid-cols-[1.4fr_1fr_auto] md:items-center">
									<div class="min-w-0">
										<a href="<?php echo esc_url( $smena_k_link ); ?>" class="block truncate font-display text-base font-semibold text-foreground no-underline after:absolute after:inset-0 hover:text-primary sm:text-lg"><?php echo esc_html( get_the_title( $smena_id ) ); ?></a>
										<p class="truncate text-sm text-muted-foreground"><?php echo esc_html( $smena_k_info . ' · ' . $smena_k_ocena ); ?></p>
									</div>
									<p class="text-sm font-semibold text-foreground"><?php echo esc_html( $smena_k_max ); ?></p>
									<div><?php echo $smena_k_uziv; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
								</div>
								<span class="hidden text-sm font-bold text-primary sm:inline">Pogledaj →</span>
							</article>
						<?php else : ?>
							<article class="smena-kartica text-center">
								<?php if ( $smena_k_top ) : ?><span class="smena-ugao" title="Najbolje ocenjen"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
								<div class="flex flex-1 flex-col items-center px-5 pt-6 pb-5">
									<?php echo smena_logo_html( $smena_id, 'size-20 text-3xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<a href="<?php echo esc_url( $smena_k_link ); ?>" class="mt-4 font-display text-xl leading-tight font-semibold text-foreground no-underline after:absolute after:inset-0 hover:text-primary"><?php echo esc_html( get_the_title( $smena_id ) ); ?></a>
									<p class="mt-1.5 text-sm text-muted-foreground"><?php echo esc_html( $smena_k_info ); ?></p>
									<p class="mt-1 text-xs font-semibold text-foreground"><?php echo esc_html( $smena_k_ocena ); ?></p>
									<div class="mt-3"><?php echo $smena_k_uziv; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
								</div>
								<div class="grid grid-cols-2 border-t border-border text-sm font-bold">
									<span class="py-3 <?php echo $smena_k_oglasa ? 'text-success-foreground' : 'text-muted-foreground'; ?>"><?php echo $smena_k_max ? esc_html( $smena_k_max ) : (int) $smena_k_oglasa . ' ' . esc_html( smena_plural( (int) $smena_k_oglasa, 'oglas', 'oglasa', 'oglasa' ) ); ?></span>
									<span class="border-l border-border py-3 text-primary">Pogledaj →</span>
								</div>
							</article>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<?php get_template_part( 'template-parts/pagination', null, array( 'query' => $smena_query ) ); ?>
			<?php else : ?>
				<div class="rounded-2xl bg-secondary p-8 text-center">
					<p class="font-display text-lg font-semibold">Nema lokala za izabrane filtere.</p>
					<p class="smena-muted mt-1">Promeni grad ili tip lokala.</p>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
<?php smena_ekran_kraj( 'lokali' ); ?>
</main>
<?php
get_footer();
