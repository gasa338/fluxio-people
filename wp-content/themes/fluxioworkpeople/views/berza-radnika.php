<?php
/**
 * Berza radnika – poslodavac pregleda ko je kad dostupan i kontaktira ih za smene. ARHIVA tipa "radnik" (templates/archive-radnik.html).
 * Sortirano po oceni radnika (od najviše), po dve kartice u redu na mobilnom.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Glavni upit arhive /berza-radnika/ (ili nov upit na početnoj) i filteri iz adrese – inc/arhive.php.
list( $smena_query, $smena_filters ) = smena_arhiva_upit( 'berza-radnika' );
$smena_vidi_dnevnicu = smena_poslodavac_aktivan() || current_user_can( 'manage_options' ); // Sortiranje po dnevnici samo uz pretplatu.
$smena_pristup = smena_poslodavac_aktivan() || current_user_can( 'manage_options' );
?>
<?php
echo smena_view( // phpcs:ignore WordPress.Security.EscapeOutput
	'partials/hero',
	array(
		'naslov'      => 'Radnici za tvoju smenu',
		'podnaslov'   => 'Pogledaj ko je slobodan i pozovi ga – danas, za vikend ili za celu sezonu.',
		'akcija'      => smena_page_url( 'berza-radnika' ),
		'filters'     => $smena_filters,
	)
);
?>
<div class="smena-container py-8 md:py-14">
	<div class="lg:grid lg:grid-cols-[290px_1fr] lg:gap-10">
		<div class="lg:sticky lg:top-24 lg:self-start">
			<?php echo smena_view( 'partials/berza-filteri', array( 'tip' => 'radnici', 'filters' => $smena_filters ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>

		<section class="flex min-w-0 flex-col gap-5">
			<?php if ( ! $smena_pristup ) : ?>
				<div class="flex flex-col gap-2 rounded-2xl bg-warning p-4 text-sm text-warning-foreground sm:flex-row sm:items-center sm:justify-between">
					<p><strong>Fotografije, kontakt i dnevnica su zaštićeni.</strong> Vidljivi su poslodavcima sa pretplatom.</p>
					<a class="font-bold whitespace-nowrap text-warning-foreground underline" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">Pogledaj pretplatu →</a>
				</div>
			<?php endif; ?>

			<?php echo smena_view( 'partials/rezultati-traka', array( 'ukupno' => $smena_query->found_posts, 'jedan' => 'dostupan radnik', 'dva' => 'dostupna radnika', 'pet' => 'dostupnih radnika', 'filters' => $smena_filters, 'sortovi' => array_merge( array( '' => 'Najbolje ocenjeni', 'hitno' => 'Slobodni najranije' ), $smena_vidi_dnevnicu ? array( 'dnevnica' => 'Najveća tražena dnevnica', 'dnevnica-min' => 'Najmanja tražena dnevnica' ) : array(), array( 'novo' => 'Najnoviji' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php if ( $smena_query->have_posts() ) : ?>
				<?php $smena_prikaz = smena_prikaz(); ?>
				<div class="<?php echo esc_attr( smena_prikaz_klase( $smena_prikaz ) ); ?>" data-lista>
					<?php foreach ( $smena_query->posts as $smena_post ) : ?>
						<?php echo smena_view( 'partials/card-radnik', array( 'radnik_id' => $smena_post->ID, 'prikaz' => $smena_prikaz ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endforeach; ?>
				</div>
				<?php echo smena_view( 'partials/pagination', array( 'query' => $smena_query ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<div class="rounded-2xl bg-secondary p-8 text-center">
					<p class="font-display text-lg font-semibold">Nema dostupnih radnika za izabrane filtere.</p>
					<p class="smena-muted mt-1">Probaj period „Ovog meseca" ili drugi grad.</p>
				</div>
			<?php endif; ?>
			<p class="smena-muted">Zeleni ugao = radnik aktivno traži posao. Zelena tačka = slobodan ove nedelje.</p>
		</section>
	</div>
</div>
