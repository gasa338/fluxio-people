<?php
/**
 * Berza poslova – radnik pregleda smene i aplicira. Prikazuje se kao ARHIVA tipa "oglas" (templates/archive-oglas.html).
 * Izgled po uzoru na "jobi": hero sa pretragom, filteri (na mobilnom fioka sleva), kartice, paginacija.
 * Podrazumevano po oceni poslodavca (od najviše), po dve kartice u redu na mobilnom.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Glavni upit arhive /berza-poslova/ (ili nov upit kad se ekran prikazuje na početnoj) i filteri iz adrese – inc/arhive.php.
list( $smena_query, $smena_filters ) = smena_arhiva_upit( 'berza-poslova' );
?>
<?php
echo smena_view( // phpcs:ignore WordPress.Security.EscapeOutput
	'partials/hero',
	array(
		'naslov'      => 'Poslovi u ugostiteljstvu',
		'podnaslov'   => 'Smene, sezona i stalni posao – konobari, šankeri, kuvari i baristi.',
		'akcija'      => smena_page_url( 'berza-poslova' ),
		'filters'     => $smena_filters,
	)
);
?>
<div class="smena-container py-8 md:py-14">
	<div class="lg:grid lg:grid-cols-[290px_1fr] lg:gap-10">
		<div class="lg:sticky lg:top-24 lg:self-start">
			<?php echo smena_view( 'partials/berza-filteri', array( 'tip' => 'poslovi', 'filters' => $smena_filters ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>

		<section class="flex min-w-0 flex-col gap-5">
			<?php echo smena_view( 'partials/rezultati-traka', array( 'ukupno' => $smena_query->found_posts, 'jedan' => 'otvoren oglas', 'dva' => 'otvorena oglasa', 'pet' => 'otvorenih oglasa', 'filters' => $smena_filters, 'sortovi' => array_merge( array( '' => 'Najbolje ocenjeni', 'hitno' => 'Najhitnije' ), smena_vidi_detalje_oglasa() ? array( 'naknada' => 'Najveća naknada', 'naknada-min' => 'Najmanja naknada' ) : array(), array( 'novo' => 'Najnovije' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

			<?php if ( $smena_query->have_posts() ) : ?>
				<?php $smena_prikaz = smena_prikaz(); ?>
				<div class="<?php echo esc_attr( smena_prikaz_klase( $smena_prikaz ) ); ?>" data-lista>
					<?php foreach ( $smena_query->posts as $smena_post ) : ?>
						<?php echo smena_view( 'partials/card-oglas', array( 'oglas_id' => $smena_post->ID, 'prikaz' => $smena_prikaz ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php endforeach; ?>
				</div>
				<?php echo smena_view( 'partials/pagination', array( 'query' => $smena_query ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php else : ?>
				<div class="rounded-2xl bg-secondary p-8 text-center">
					<p class="font-display text-lg font-semibold">Nema otvorenih oglasa za izabrane filtere.</p>
					<p class="smena-muted mt-1">Promeni grad ili datum, ili sačuvaj pretragu i javićemo ti kad se pojave.</p>
					<?php if ( 'radnik' === smena_current_role() ) : ?>
						<a class="smena-btn-dark mt-4" href="<?php echo esc_url( smena_page_url( 'obavestenja' ) ); ?>">Napravi obaveštenje</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<p class="smena-muted">
				<?php echo is_user_logged_in() ? 'Ocena se odnosi na poslodavca. Smene danas i sutra su označene kao „Hitno".' : 'Naknada i tačna adresa vidljivi su prijavljenim korisnicima. Ocena se odnosi na poslodavca.'; ?>
			</p>
		</section>
	</div>
</div>
