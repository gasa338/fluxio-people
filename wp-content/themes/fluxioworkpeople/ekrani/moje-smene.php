<?php
/**
 * MOJE SMENE (stranica /moje-smene/).
 *  - Radnik: pozivi, prijave, dogovori, potvrđene smene i istorija.
 *  - Poslodavac: moji oglasi; ?oglas=ID prikazuje prijave za jednu smenu.
 *
 * Kratki kod [smena_moje_smene] – stranica /moje-smene/ ga ima u sadržaju (Stranice → Uredi), kao WooCommerce stranice.
 * Okvir ekrana (poruke, bočni meni kontrolne table) dodaje inc/shortcodes.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

?>
<?php
$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();

if ( ! $smena_role || ! $smena_profil ) :
	echo '<div class="smena-container py-10"><p class="smena-lead">Ovaj ekran je dostupan radnicima i poslodavcima.</p></div>';
else :

$smena_sve = smena_get_prijave( array( $smena_role . '_id' => $smena_profil ) );

/**
 * Raspodela prijava po grupama.
 */
$smena_grupe = array(
	'akcija'     => array(), // čeka MOJ odgovor ili moju potvrdu
	'poslato'    => array(), // čeka odgovor druge strane
	'potvrdjene' => array(),
	'istorija'   => array(),
);
foreach ( $smena_sve as $smena_pid ) {
	$smena_p = smena_prijava_data( $smena_pid );
	if ( 'ceka' === $smena_p['status'] ) {
		$smena_grupe[ smena_prijava_primalac( $smena_p ) === $smena_role ? 'akcija' : 'poslato' ][] = $smena_pid;
	} elseif ( 'dogovor' === $smena_p['status'] ) {
		$smena_grupe[ $smena_p[ 'potvrda_' . $smena_role ] ? 'poslato' : 'akcija' ][] = $smena_pid;
	} elseif ( 'potvrdjena' === $smena_p['status'] ) {
		$smena_grupe['potvrdjene'][] = $smena_pid;
	} else {
		$smena_grupe['istorija'][] = $smena_pid;
	}
}

$smena_neocenjene = smena_neocenjene( $smena_profil, $smena_role );

/* ===================================================================
 * POSLODAVAC – prijave za jedan oglas (?oglas=ID)
 * ================================================================ */
$smena_oglas = isset( $_GET['oglas_id'] ) ? absint( $_GET['oglas_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
if ( 'poslodavac' === $smena_role && $smena_oglas && (int) smena_meta( $smena_oglas, 'poslodavac_id' ) === $smena_profil ) :
	$smena_ids = smena_get_prijave( array( 'oglas_id' => $smena_oglas ) );
	// Kandidati po oceni, od najviše.
	usort(
		$smena_ids,
		fn( $a, $b ) => (float) smena_meta( (int) smena_meta( $b, 'radnik_id' ), 'prosek', 0 ) <=> (float) smena_meta( (int) smena_meta( $a, 'radnik_id' ), 'prosek', 0 )
	);
	$smena_nove = array_filter( $smena_ids, fn( $id ) => 'ceka' === smena_meta( $id, 'status' ) );
	$smena_broj = max( 1, (int) smena_meta( $smena_oglas, 'broj_radnika', 1 ) );
	?>
	<div class="smena-container py-8 md:py-12">
		<a href="<?php echo esc_url( smena_page_url( 'moje-smene' ) ); ?>" class="smena-link inline-flex items-center gap-1 mb-4"><?php echo smena_icon( 'back', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Moji oglasi</a>
		<div class="flex flex-col gap-4">
			<h1 class="smena-h1">Prijave za smenu</h1>
			<?php echo smena_pomoc_link( 'upravljanje-prijavama', 'Kako se prihvataju prijave?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<div class="rounded-xl bg-gray-200 p-4">
				<p class="text-base font-medium"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_oglas, 'zanimanje' ) ) . ' · ' . get_the_title( $smena_profil ) ); ?></p>
				<p class="text-sm text-teal-900">
					<?php echo esc_html( smena_datum_kratko( smena_meta( $smena_oglas, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $smena_oglas, 'vreme_od' ), smena_meta( $smena_oglas, 'vreme_do' ) ) ); ?><br>
					<?php echo esc_html( smena_rsd( smena_meta( $smena_oglas, 'naknada', 0 ) ) . ' · ' . $smena_broj . ' ' . smena_plural( $smena_broj, 'potreban radnik', 'potrebna radnika', 'potrebnih radnika' ) ); ?>
				</p>
			</div>
			<p class="text-base font-medium"><?php echo (int) count( $smena_nove ); ?> <?php echo esc_html( smena_plural( count( $smena_nove ), 'nova prijava', 'nove prijave', 'novih prijava' ) ); ?> · po oceni kandidata ↓</p>

			<?php if ( $smena_ids ) : ?>
				<div class="grid gap-3 md:grid-cols-2">
					<?php foreach ( $smena_ids as $smena_pid ) : ?>
						<?php get_template_part( 'template-parts/prijava-card', null, array( 'prijava_id' => $smena_pid, 'role' => 'poslodavac' ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="smena-card p-6 text-center">
					<p class="font-medium">Još nema prijava.</p>
					<p class="smena-muted mt-1">Pogledaj berzu radnika i pozovi dostupne ljude.</p>
					<a class="smena-btn mt-4" href="<?php echo esc_url( smena_page_url( 'berza-radnika' ) ); ?>">Otvori berzu radnika</a>
				</div>
			<?php endif; ?>

			<div class="rounded-xl bg-grey-96 p-4">
				<p class="text-base font-medium">Obe strane imaju izbor</p>
				<p class="smena-muted mt-1">Prihvatanje prijave otvara dogovor u četu. Tek obostrana potvrda zaključuje smenu. Odbijanje prijave pre toga nema penal. Posle potvrde: otkazivanje uz razlog i pregled pravila pouzdanosti.</p>
			</div>
		</div>
	</div>
	<?php
else :
?>
<div class="smena-container py-8 md:py-12">
	<div class="flex flex-col gap-6">
		<?php if ( 'radnik' === $smena_role ) : ?>
			<?php get_template_part( 'template-parts/tabs-smene', null, array( 'aktivan' => 'smene' ) ); ?>
		<?php endif; ?>
		<div class="flex flex-wrap items-end justify-between gap-3">
			<div>
				<h1 class="smena-h1"><?php echo 'poslodavac' === $smena_role ? 'Moji oglasi' : 'Prijave i pozivi'; ?></h1>
				<?php echo smena_pomoc_link( 'poslodavac' === $smena_role ? 'upravljanje-prijavama' : 'otkazivanje-smene', 'poslodavac' === $smena_role ? 'Kako se prihvataju prijave?' : 'Kako se otkazuje smena?' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="text-base text-teal-900">
					<?php echo esc_html( get_the_title( $smena_profil ) ); ?>
					<?php if ( 'radnik' === $smena_role ) : ?>
						· <?php echo esc_html( mb_strtolower( smena_label( smena_zanimanja(), smena_meta( $smena_profil, 'zanimanje' ) ) ) ); ?>
					<?php endif; ?>
				</p>
			</div>
			<?php if ( 'poslodavac' === $smena_role ) : ?>
				<a class="smena-btn w-auto px-5" href="<?php echo esc_url( smena_page_url( 'objavi-smenu' ) ); ?>"><?php echo smena_icon( 'plus', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Objavi smenu</a>
			<?php endif; ?>
		</div>

		<?php if ( 'poslodavac' === $smena_role ) : ?>
			<?php
			$smena_oglasi = smena_oglasi_poslodavca( $smena_profil );
			$smena_danas  = current_time( 'Y-m-d' );
			?>
			<!-- Moji oglasi (tabela kao u dizajnu; na mobilnom redovi kao kartice) -->
			<section class="rounded-3xl bg-card p-3 shadow-soft md:p-6" aria-label="Moji oglasi">
				<?php if ( $smena_oglasi ) : ?>
					<table class="smena-tabela is-kartice">
						<thead><tr><th>Oglas</th><th>Termin</th><th>Prijave</th><th>Status</th><th class="text-right">Akcija</th></tr></thead>
						<tbody>
							<?php foreach ( $smena_oglasi as $smena_o ) : ?>
								<?php
								$smena_sve_p = count( smena_get_prijave( array( 'oglas_id' => $smena_o->ID ) ) );
								$smena_n     = count( smena_get_prijave( array( 'oglas_id' => $smena_o->ID, 'status' => 'ceka' ) ) );
								$smena_dr    = 'draft' === $smena_o->post_status;
								$smena_pop   = smena_meta( $smena_o->ID, 'popunjen' );
								$smena_pr    = smena_meta( $smena_o->ID, 'datum' ) < $smena_danas;
								$smena_stat  = $smena_dr ? array( 'Nacrt', 'text-warning-foreground' ) : ( $smena_pop ? array( 'Popunjeno', 'text-primary' ) : ( $smena_pr ? array( 'Isteklo', 'text-destructive' ) : array( 'Aktivan', 'text-online' ) ) );
								?>
								<tr>
									<td>
										<a class="font-semibold text-foreground no-underline hover:text-primary" href="<?php echo esc_url( get_permalink( $smena_o ) ); ?>"><?php echo esc_html( get_the_title( $smena_o ) ); ?></a>
										<span class="block text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_vrste_angazovanja(), smena_meta( $smena_o->ID, 'vrsta' ) ) . ' · ' . trim( explode( ',', (string) smena_meta( $smena_o->ID, 'grad' ) )[0] ) ); ?></span>
									</td>
									<td class="max-md:col-start-1 max-md:text-sm max-md:text-muted-foreground"><?php echo esc_html( smena_datum_kratko( smena_meta( $smena_o->ID, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $smena_o->ID, 'vreme_od' ), smena_meta( $smena_o->ID, 'vreme_do' ) ) ); ?></td>
									<td class="max-md:col-start-1 max-md:text-sm">
										<?php if ( $smena_dr ) : ?>
											<span class="text-muted-foreground">–</span>
										<?php else : ?>
											<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'moje-smene', array( 'oglas_id' => $smena_o->ID ) ) ); ?>"><?php echo (int) $smena_sve_p; ?> <?php echo esc_html( smena_plural( $smena_sve_p, 'prijava', 'prijave', 'prijava' ) ); ?></a>
											<?php if ( $smena_n ) : ?><span class="smena-badge ml-1"><?php echo (int) $smena_n; ?> <?php echo esc_html( smena_plural( $smena_n, 'nova', 'nove', 'novih' ) ); ?></span><?php endif; ?>
										<?php endif; ?>
									</td>
									<td class="max-md:col-start-2 max-md:row-start-1"><span class="smena-status <?php echo esc_attr( $smena_stat[1] ); ?>"><?php echo esc_html( $smena_stat[0] ); ?></span></td>
									<td class="text-right max-md:col-start-2 max-md:row-start-2 max-md:row-span-2 max-md:self-center">
										<details class="smena-meni relative inline-block text-left">
											<summary class="smena-ikona-dugme list-none border-0" aria-label="Akcije za oglas"><?php echo smena_icon( 'tacke', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
											<div class="smena-card absolute right-0 z-20 mt-1 flex w-48 flex-col p-1.5 text-sm">
												<?php if ( ! $smena_dr ) : ?><a class="rounded-lg px-3 py-2 text-foreground no-underline hover:bg-secondary" href="<?php echo esc_url( smena_page_url( 'moje-smene', array( 'oglas_id' => $smena_o->ID ) ) ); ?>">Prijave</a><?php endif; ?>
												<a class="rounded-lg px-3 py-2 text-foreground no-underline hover:bg-secondary" href="<?php echo esc_url( smena_page_url( 'objavi-smenu', array( 'oglas_id' => $smena_o->ID ) ) ); ?>">Izmeni oglas</a>
												<a class="rounded-lg px-3 py-2 text-foreground no-underline hover:bg-secondary" href="<?php echo esc_url( get_permalink( $smena_o ) ); ?>">Pogledaj oglas</a>
												<?php if ( ! $smena_dr && ! $smena_pr ) : ?><a class="rounded-lg px-3 py-2 text-foreground no-underline hover:bg-secondary" href="<?php echo esc_url( smena_page_url( 'berza-radnika', array( 'zanimanje' => smena_meta( $smena_o->ID, 'zanimanje' ), 'datum' => smena_meta( $smena_o->ID, 'datum' ), 'od' => smena_meta( $smena_o->ID, 'vreme_od' ), 'do' => smena_meta( $smena_o->ID, 'vreme_do' ) ) ) ); ?>">Pronađi radnike</a><?php endif; ?>
											</div>
										</details>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<div class="p-6 text-center">
						<p class="font-medium">Još nemaš oglase.</p>
						<a class="smena-btn mt-4 w-auto" href="<?php echo esc_url( smena_page_url( 'objavi-smenu' ) ); ?>">Objavi prvu smenu</a>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( 'poslodavac' === $smena_role ) : ?>
			<?php echo smena_view( 'planer/views/partials/kalendar-lokal', array( 'lokal_id' => $smena_profil ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- Modul planer. ?>
			<a class="smena-link self-start" href="<?php echo esc_url( smena_page_url( 'istorija' ) ); ?>">Istorija i podaci lokala →</a>
		<?php endif; ?>

		<div class="smena-chips">
			<a href="#akcija" class="smena-pill <?php echo $smena_grupe['akcija'] ? 'is-active' : ''; ?>">Čeka tebe <?php echo (int) count( $smena_grupe['akcija'] ); ?></a>
			<a href="#poslato" class="smena-pill">Poslato <?php echo (int) count( $smena_grupe['poslato'] ); ?></a>
			<a href="#potvrdjeno" class="smena-pill">Potvrđeno <?php echo (int) count( $smena_grupe['potvrdjene'] ); ?></a>
		</div>

		<?php if ( $smena_neocenjene ) : ?>
			<div class="rounded-xl bg-lime-200 p-4 text-teal-900">
				<p class="font-medium">Imaš <?php echo (int) count( $smena_neocenjene ); ?> <?php echo esc_html( smena_plural( count( $smena_neocenjene ), 'neocenjenu smenu', 'neocenjene smene', 'neocenjenih smena' ) ); ?>.</p>
				<p class="text-sm">Ocenjivanje je obavezno pre nove prijave ili oglasa.</p>
				<a class="smena-link mt-1 inline-block" href="<?php echo esc_url( smena_page_url( 'ocene' ) ); ?>">Oceni sada →</a>
			</div>
		<?php endif; ?>

		<?php
		$smena_sekcije = array(
			'akcija'     => array( 'akcija', 'radnik' === $smena_role ? 'Pozivi i dogovori koji čekaju tebe' : 'Čeka tvoj odgovor' ),
			'poslato'    => array( 'poslato', 'radnik' === $smena_role ? 'Prijave i dogovori u toku' : 'Pozivi i dogovori u toku' ),
			'potvrdjeno' => array( 'potvrdjene', 'Potvrđene smene' ),
		);
		foreach ( $smena_sekcije as $smena_anchor => $smena_s ) :
			?>
			<section id="<?php echo esc_attr( $smena_anchor ); ?>" class="flex flex-col gap-3 scroll-mt-24">
				<h2 class="text-lg font-medium"><?php echo esc_html( $smena_s[1] ); ?></h2>
				<?php if ( $smena_grupe[ $smena_s[0] ] ) : ?>
					<div class="grid gap-3 md:grid-cols-2">
						<?php foreach ( $smena_grupe[ $smena_s[0] ] as $smena_pid ) : ?>
							<?php get_template_part( 'template-parts/prijava-card', null, array( 'prijava_id' => $smena_pid, 'role' => $smena_role ) ); ?>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="smena-muted">Ništa za sada.</p>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>

		<?php if ( $smena_grupe['istorija'] ) : ?>
			<details class="smena-card p-5 sm:p-6">
				<summary class="cursor-pointer text-base font-medium">Istorija (<?php echo (int) count( $smena_grupe['istorija'] ); ?>)</summary>
				<div class="mt-3 grid gap-3 md:grid-cols-2">
					<?php foreach ( $smena_grupe['istorija'] as $smena_pid ) : ?>
						<?php get_template_part( 'template-parts/prijava-card', null, array( 'prijava_id' => $smena_pid, 'role' => $smena_role ) ); ?>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endif; ?>

		<p class="smena-muted">Pre otkazivanja potvrđene smene prikazuju se posledice i traži razlog. Nedolazak se može prijaviti posle termina.</p>
	</div>
</div>
<?php endif; endif; ?>
