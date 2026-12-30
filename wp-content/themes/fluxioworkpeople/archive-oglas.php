<?php
/**
 * BERZA POSLOVA – arhiva tipa "oglas" (/berza-poslova/). Radnik pregleda smene i prijavljuje se.
 * Isti šablon koristi i lista oglasa po zanimanju (taxonomy-zanimanje.php).
 *
 * Izgled po uzoru na "jobi": hero sa pretragom, filteri (na mobilnom fioka sleva), kartice, "Učitaj još".
 * Podrazumevano po oceni poslodavca (od najviše), po dve kartice u redu na mobilnom.
 * Upit i filteri iz adrese: inc/arhive.php, inc/filteri.php.
 *
 * Zajednički delovi: template-parts/hero.php, berza-filteri.php, rezultati-traka.php, card-oglas.php, pagination.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Glavni upit arhive /berza-poslova/ (ili nov upit kad se ekran prikazuje na početnoj) i filteri iz adrese – inc/arhive.php.
list( $smena_query, $smena_filters ) = smena_arhiva_upit( 'berza-poslova' );
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<?php
get_template_part(
	'template-parts/hero',
	null,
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
			<?php get_template_part( 'template-parts/berza-filteri', null, array( 'tip' => 'poslovi', 'filters' => $smena_filters ) ); ?>
		</div>

		<section class="flex min-w-0 flex-col gap-5">
			<?php get_template_part( 'template-parts/rezultati-traka', null, array( 'ukupno' => $smena_query->found_posts, 'jedan' => 'otvoren oglas', 'dva' => 'otvorena oglasa', 'pet' => 'otvorenih oglasa', 'filters' => $smena_filters, 'sortovi' => array_merge( array( '' => 'Najbolje ocenjeni', 'hitno' => 'Najhitnije' ), smena_vidi_detalje_oglasa() ? array( 'naknada' => 'Najveća naknada', 'naknada-min' => 'Najmanja naknada' ) : array(), array( 'novo' => 'Najnovije' ) ) ) ); ?>

			<?php if ( $smena_query->have_posts() ) : ?>
				<?php $smena_prikaz = smena_prikaz(); ?>
				<div class="<?php echo esc_attr( smena_prikaz_klase( $smena_prikaz ) ); ?>" data-lista>
					<?php foreach ( $smena_query->posts as $smena_post ) : ?>
						<?php get_template_part( 'template-parts/card-oglas', null, array( 'oglas_id' => $smena_post->ID, 'prikaz' => $smena_prikaz ) ); ?>
					<?php endforeach; ?>
				</div>
				<?php get_template_part( 'template-parts/pagination', null, array( 'query' => $smena_query ) ); ?>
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
<?php smena_ekran_kraj( 'berza-poslova' ); ?>
</main>
<?php
get_footer();
