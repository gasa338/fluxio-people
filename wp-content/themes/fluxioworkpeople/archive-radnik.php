<?php
/**
 * BERZA RADNIKA – arhiva tipa "radnik" (/berza-radnika/). Poslodavac vidi ko je kad slobodan i poziva ga na smenu.
 * Sortirano po oceni radnika (od najviše), po dve kartice u redu na mobilnom.
 * Upit i filteri iz adrese: inc/arhive.php, inc/filteri.php.
 *
 * Kartica radnika je ovde u šablonu (koristi se samo na ovoj listi).
 * Zajednički delovi: template-parts/hero.php, berza-filteri.php, rezultati-traka.php, pagination.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Glavni upit arhive /berza-radnika/ (ili nov upit na početnoj) i filteri iz adrese – inc/arhive.php.
list( $smena_query, $smena_filters ) = smena_arhiva_upit( 'berza-radnika' );
$smena_vidi_dnevnicu = smena_poslodavac_aktivan() || current_user_can( 'manage_options' ); // Sortiranje po dnevnici samo uz pretplatu.
$smena_pristup = smena_poslodavac_aktivan() || current_user_can( 'manage_options' );
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<?php
get_template_part(
	'template-parts/hero',
	null,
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
			<?php get_template_part( 'template-parts/berza-filteri', null, array( 'tip' => 'radnici', 'filters' => $smena_filters ) ); ?>
		</div>

		<section class="flex min-w-0 flex-col gap-5">
			<?php if ( ! $smena_pristup ) : ?>
				<div class="flex flex-col gap-2 rounded-2xl bg-warning p-4 text-sm text-warning-foreground sm:flex-row sm:items-center sm:justify-between">
					<p><strong>Fotografije, kontakt i dnevnica su zaštićeni.</strong> Vidljivi su poslodavcima sa pretplatom.</p>
					<a class="font-bold whitespace-nowrap text-warning-foreground underline" href="<?php echo esc_url( smena_page_url( 'pretplata' ) ); ?>">Pogledaj pretplatu →</a>
				</div>
			<?php endif; ?>

			<?php get_template_part( 'template-parts/rezultati-traka', null, array( 'ukupno' => $smena_query->found_posts, 'jedan' => 'dostupan radnik', 'dva' => 'dostupna radnika', 'pet' => 'dostupnih radnika', 'filters' => $smena_filters, 'sortovi' => array_merge( array( '' => 'Najbolje ocenjeni', 'hitno' => 'Slobodni najranije' ), $smena_vidi_dnevnicu ? array( 'dnevnica' => 'Najveća tražena dnevnica', 'dnevnica-min' => 'Najmanja tražena dnevnica' ) : array(), array( 'novo' => 'Najnoviji' ) ) ) ); ?>

			<?php if ( $smena_query->have_posts() ) : ?>
				<?php $smena_prikaz = smena_prikaz(); ?>
				<div class="<?php echo esc_attr( smena_prikaz_klase( $smena_prikaz ) ); ?>" data-lista>
					<?php foreach ( $smena_query->posts as $smena_post ) : ?>
						<?php
						// Kartica radnika (po uzoru na "jobi" candidate card). Bez pretplate: fotografija zamućena (pravi se na serveru),
						// dnevnica zaključana. Zeleni ugao = "traži posao"; zelena tačka = slobodan ove nedelje.
						$smena_k_lista   = 'lista' === $smena_prikaz;
						$smena_k_pristup = smena_vidi_kontakt_radnika( $smena_post->ID );
						$smena_k_broj    = (int) smena_meta( $smena_post->ID, 'broj_ocena', 0 );
						$smena_k_spec    = (array) smena_meta( $smena_post->ID, 'specijalizacije', array() );
						$smena_k_sledeci = smena_dostupnost_sledeci( $smena_post->ID );
						$smena_k_uloga   = smena_current_role();
						$smena_k_grad    = trim( explode( ',', (string) smena_meta( $smena_post->ID, 'grad' ) )[0] );
						// Dnevnica kao raspon "5.000–10.000 RSD" (radnik upisuje dnevnicu po zanimanju – inc/filteri.php).
						$smena_k_dnev    = $smena_k_pristup ? ( smena_radnik_raspon_tekst( $smena_post->ID ) ? smena_radnik_raspon_tekst( $smena_post->ID ) : '–' ) : '🔒 uz pretplatu';
						$smena_k_ocena   = $smena_k_broj ? '★ ' . number_format( (float) smena_meta( $smena_post->ID, 'prosek' ), 1, ',', '' ) . ' (' . $smena_k_broj . ')' : 'Nov profil';
						$smena_k_poruka  = 'poslodavac' === $smena_k_uloga ? smena_page_url( 'poruke', array( 'sa' => $smena_post->ID ) ) : ( $smena_k_uloga ? get_permalink( $smena_post->ID ) : smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) );
						$smena_k_slob    = $smena_k_sledeci ? 'Slobodan ' . $smena_k_sledeci['tekst'] : 'Nema slobodnih termina';
						// Oznaka "Stalno zaposlenje": radnik je dostupan i za stalni posao (polje na profilu, filter na berzi radnika).
						$smena_k_stalno  = smena_radnik_stalno( $smena_post->ID ) ? '<span class="smena-vrsta is-stalno" title="Dostupan i za stalno zaposlenje">Stalno zaposlenje</span>' : '';

						ob_start();
						?>
						<span class="relative shrink-0">
							<?php echo smena_logo_html( $smena_post->ID, $smena_k_lista ? 'size-14 text-lg sm:size-16 sm:text-xl' : 'size-20 text-2xl', $smena_k_pristup ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php if ( smena_radnik_dostupan_nedelja( $smena_post->ID ) ) : ?>
								<span class="absolute top-0.5 right-0.5 size-3 rounded-full border-2 border-card bg-online" title="Slobodan ove nedelje"></span>
							<?php endif; ?>
						</span>
						<?php
						$smena_k_avatar = ob_get_clean();
						?>
						<?php if ( $smena_k_lista ) : ?>
							<article class="smena-kartica flex-row items-center gap-4 p-4 sm:p-5">
								<?php if ( smena_radnik_trazi_posao( $smena_post->ID ) ) : ?><span class="smena-ugao" title="Traži posao"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
								<?php echo $smena_k_avatar; // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<div class="grid min-w-0 flex-1 gap-x-6 gap-y-1 md:grid-cols-[1.4fr_1fr_1fr] md:items-center">
									<div class="min-w-0">
										<a href="<?php echo esc_url( get_permalink( $smena_post->ID ) ); ?>" class="block truncate font-display text-base font-semibold text-foreground no-underline hover:text-primary sm:text-lg"><?php echo esc_html( get_the_title( $smena_post->ID ) ); ?></a>
										<p class="truncate text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_post->ID, 'zanimanje' ) ) . ' · ' . $smena_k_ocena ); ?></p>
										<?php echo $smena_k_stalno ? '<span class="mt-1 block">' . $smena_k_stalno . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
									</div>
									<p class="text-sm"><span class="text-muted-foreground">Dnevnica:</span> <strong class="font-semibold"><?php echo esc_html( $smena_k_dnev ); ?></strong></p>
									<p class="text-sm"><span class="font-semibold"><?php echo esc_html( $smena_k_grad ); ?></span> <span class="block text-xs <?php echo $smena_k_sledeci ? 'text-success-foreground' : 'text-muted-foreground'; ?>"><?php echo esc_html( $smena_k_slob ); ?></span></p>
								</div>
								<div class="flex shrink-0 items-center gap-2">
									<?php echo smena_sacuvano_dugme( $smena_post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<a href="<?php echo esc_url( get_permalink( $smena_post->ID ) ); ?>" class="hidden min-h-9 items-center rounded-full bg-primary px-4 text-xs font-bold text-white no-underline hover:bg-brand sm:inline-flex">Profil</a>
								</div>
							</article>
						<?php else : ?>
							<article class="smena-kartica items-center p-5 text-center">
								<?php if ( smena_radnik_trazi_posao( $smena_post->ID ) ) : ?><span class="smena-ugao" title="Traži posao"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
								<?php echo smena_sacuvano_dugme( $smena_post->ID, 'absolute top-3 right-3 z-10' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<span class="mt-1"><?php echo $smena_k_avatar; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
								<a href="<?php echo esc_url( get_permalink( $smena_post->ID ) ); ?>" class="mt-3 font-display text-lg leading-tight font-semibold text-foreground no-underline hover:text-primary"><?php echo esc_html( get_the_title( $smena_post->ID ) ); ?></a>
								<p class="text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_post->ID, 'zanimanje' ) ) ); ?></p>
								<p class="mt-1 text-xs font-semibold text-foreground"><?php echo esc_html( $smena_k_ocena ); ?></p>
								<?php echo $smena_k_stalno ? '<span class="mt-2">' . $smena_k_stalno . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php if ( $smena_k_spec ) : ?>
									<?php // Najviše 2 specijalnosti u jednom redu; ostale su u bedžu "+N" na kraju reda (nazivi ostalih u title). ?>
									<div class="smena-cipovi mt-3">
										<span class="smena-cipovi-lista">
											<?php foreach ( array_slice( $smena_k_spec, 0, 2 ) as $smena_k_s ) : ?>
												<span class="smena-cip"><?php echo esc_html( smena_label( smena_specijalizacije_flat(), $smena_k_s ) ); ?></span>
											<?php endforeach; ?>
										</span>
										<?php if ( count( $smena_k_spec ) > 2 ) : ?>
											<span class="smena-cip-bedz" title="<?php echo esc_attr( 'Još: ' . implode( ', ', array_map( fn( $s ) => smena_label( smena_specijalizacije_flat(), $s ), array_slice( $smena_k_spec, 2 ) ) ) ); ?>">+<?php echo (int) ( count( $smena_k_spec ) - 2 ); ?></span>
										<?php endif; ?>
									</div>
								<?php endif; ?>
								<div class="mt-4 grid w-full grid-cols-2 gap-2 text-sm">
									<div><p class="text-muted-foreground">Dnevnica</p><p class="font-semibold text-foreground"><?php echo esc_html( $smena_k_pristup ? $smena_k_dnev : '🔒' ); ?></p></div>
									<div><p class="text-muted-foreground">Lokacija</p><p class="truncate font-semibold text-foreground"><?php echo esc_html( $smena_k_grad ); ?></p></div>
								</div>
								<p class="mt-2 text-xs font-semibold <?php echo $smena_k_sledeci ? 'text-success-foreground' : 'text-muted-foreground'; ?>"><?php echo esc_html( $smena_k_slob ); ?></p>
								<div class="mt-auto grid w-full grid-cols-2 gap-2 pt-4">
									<a href="<?php echo esc_url( get_permalink( $smena_post->ID ) ); ?>" class="inline-flex min-h-10 items-center justify-center rounded-full bg-primary px-2 text-sm font-bold text-white no-underline hover:bg-brand">Profil</a>
									<a href="<?php echo esc_url( $smena_k_poruka ); ?>" class="inline-flex min-h-10 items-center justify-center rounded-full border border-primary px-2 text-sm font-bold text-primary no-underline hover:bg-secondary">Poruka</a>
								</div>
							</article>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<?php get_template_part( 'template-parts/pagination', null, array( 'query' => $smena_query ) ); ?>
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
<?php smena_ekran_kraj( 'berza-radnika' ); ?>
</main>
<?php
get_footer();
