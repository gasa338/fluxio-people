<?php
/**
 * Kontrolna tabla (pregled): statistike + najvažnije liste + brze veze ka ostalim ekranima.
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_uloga  = smena_current_role();
$smena_profil = smena_current_profile_id();
if ( ! $smena_uloga || ! $smena_profil ) {
	return;
}
$smena_danas = current_time( 'Y-m-d' );
$smena_sve   = smena_get_prijave( array( $smena_uloga . '_id' => $smena_profil ) );
$smena_broj  = array( 'ceka' => 0, 'dogovor' => 0, 'potvrdjena' => 0, 'zavrsena' => 0 );
foreach ( $smena_sve as $smena_pid ) {
	$smena_s = (string) smena_meta( $smena_pid, 'status', 'ceka' );
	if ( isset( $smena_broj[ $smena_s ] ) ) {
		++$smena_broj[ $smena_s ];
	}
}

if ( 'poslodavac' === $smena_uloga ) {
	$smena_oglasi  = smena_oglasi_poslodavca( $smena_profil, array( 'publish', 'draft' ) );
	$smena_aktivni = array_filter( $smena_oglasi, fn( $o ) => 'publish' === $o->post_status && smena_meta( $o->ID, 'datum' ) >= $smena_danas );
	$smena_stat    = array(
		array( count( $smena_aktivni ), 'Aktivnih oglasa', 'dokument', smena_page_url( 'moje-smene' ) ),
		array( $smena_broj['ceka'] + $smena_broj['dogovor'], 'Prijava u toku', 'profil', smena_page_url( 'moje-smene' ) ),
		array( $smena_broj['potvrdjena'], 'Potvrđenih smena', 'check', smena_page_url( 'moje-smene' ) ),
		array( count( smena_sacuvano_ids() ), 'Sačuvanih radnika', 'obelezi', smena_page_url( 'sacuvano' ) ),
	);
	$smena_veze = array(
		array( 'Pronađi radnike', 'Berza radnika sa dostupnošću', smena_page_url( 'berza-radnika' ) ),
		array( 'Istorija i podaci', 'Sve što se dešavalo + izvoz', smena_page_url( 'istorija' ) ),
		array( 'Ocene i pouzdanost', 'Kako te radnici ocenjuju', smena_page_url( 'ocene' ) ),
		array( 'Pretplata', smena_pretplata_status( $smena_profil )['tekst'], smena_page_url( 'pretplata' ) ),
	);
} else {
	$smena_smene = smena_raspored_smene( $smena_profil, $smena_danas, '9999-12-31', smena_zauzet_statusi() );
	$smena_stat  = array(
		array( $smena_broj['ceka'] + $smena_broj['dogovor'], 'Prijava i poziva', 'dokument', smena_page_url( 'moje-smene' ) ),
		array( count( $smena_smene ), 'Dogovorenih smena', 'smene', smena_page_url( 'raspored' ) ),
		array( count( smena_sacuvano_ids() ), 'Sačuvanih oglasa', 'obelezi', smena_page_url( 'sacuvano' ) ),
		array( function_exists( 'smena_cv_popunjenost' ) ? smena_cv_popunjenost( $smena_profil ) . '%' : '–', 'CV popunjen', 'olovka', smena_page_url( 'cv' ) ),
	);
	$smena_veze = array(
		array( 'Prijave i pozivi', 'Odgovori, dogovori, potvrde', smena_page_url( 'moje-smene' ) ),
		array( 'Moj raspored', 'Kalendar, slobodni dani, privatne smene', smena_page_url( 'raspored' ) ),
		array( 'Istorija i podaci', 'Evidencija i izvoz', smena_page_url( 'istorija' ) ),
		array( 'Ocene i pouzdanost', 'Kako te lokali ocenjuju', smena_page_url( 'ocene' ) ),
		array( 'Paketi', 'Oznaka „traži posao", privatni raspored, CV PDF', smena_page_url( 'pretplata' ) ),
	);
	$smena_preporuka = smena_berza_poslova_query( array( 'za_radnika' => $smena_profil ) )->posts;
}
?>
<div class="flex flex-col gap-6 pt-2 lg:gap-8">
	<div class="flex flex-wrap items-end justify-between gap-3">
		<div>
			<p class="text-sm font-semibold text-muted-foreground">Zdravo, <?php echo esc_html( strtok( get_the_title( $smena_profil ), ' ' ) ); ?> 👋</p>
			<h1 class="smena-dash-naslov">Kontrolna tabla</h1>
		</div>
		<?php if ( $smena_broj['ceka'] + $smena_broj['dogovor'] ) : ?>
			<a class="smena-btn-lime" href="<?php echo esc_url( smena_page_url( 'moje-smene' ) ); ?>">Odgovori na prijave →</a>
		<?php endif; ?>
	</div>

	<!-- Statistike: 2 u redu na mobilnom, 4 na desktopu -->
	<div class="grid grid-cols-2 gap-3 md:gap-5 xl:grid-cols-4">
		<?php foreach ( $smena_stat as $smena_s ) : ?>
			<a class="smena-stat" href="<?php echo esc_url( $smena_s[3] ); ?>">
				<span class="flex flex-col">
					<span class="smena-stat-broj"><?php echo esc_html( is_int( $smena_s[0] ) ? str_pad( (string) $smena_s[0], 2, '0', STR_PAD_LEFT ) : $smena_s[0] ); ?></span>
					<span class="text-sm text-muted-foreground"><?php echo esc_html( $smena_s[1] ); ?></span>
				</span>
				<span class="smena-stat-ikona hidden sm:grid"><?php echo smena_icon( $smena_s[2], 'size-6' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			</a>
		<?php endforeach; ?>
	</div>

	<div class="grid grid-cols-1 gap-5 xl:grid-cols-[1.5fr_1fr] xl:gap-8">
		<section class="min-w-0 rounded-3xl bg-card shadow-soft">
			<?php if ( 'poslodavac' === $smena_uloga ) : ?>
				<div class="flex items-center justify-between border-b border-border px-5 py-4 md:px-7">
					<h2 class="font-display text-lg font-semibold">Moji oglasi</h2>
					<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'moje-smene' ) ); ?>">Svi oglasi →</a>
				</div>
				<?php if ( $smena_oglasi ) : ?>
					<ul class="divide-y divide-border">
						<?php foreach ( array_slice( $smena_oglasi, 0, 6 ) as $smena_o ) : ?>
							<?php
							$smena_prijava = count( smena_get_prijave( array( 'oglas_id' => $smena_o->ID ) ) );
							$smena_prosao  = smena_meta( $smena_o->ID, 'datum' ) < $smena_danas;
							?>
							<li class="flex items-center gap-4 px-5 py-4 md:px-7">
								<?php echo smena_logo_html( $smena_profil, 'size-11 text-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<a class="min-w-0 flex-1 no-underline" href="<?php echo esc_url( smena_page_url( 'moje-smene', array( 'oglas_id' => $smena_o->ID ) ) ); ?>">
									<span class="block truncate font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_o ) ); ?></span>
									<span class="block text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_vrste_angazovanja(), smena_meta( $smena_o->ID, 'vrsta' ) ) . ' · ' . smena_datum_kratko( smena_meta( $smena_o->ID, 'datum' ) ) ); ?></span>
								</a>
								<span class="hidden text-sm text-muted-foreground sm:block"><?php echo (int) $smena_prijava; ?> <?php echo esc_html( smena_plural( $smena_prijava, 'prijava', 'prijave', 'prijava' ) ); ?></span>
								<span class="smena-status <?php echo 'draft' === $smena_o->post_status ? 'text-warning-foreground' : ( $smena_prosao ? 'text-muted-foreground' : 'text-online' ); ?>"><?php echo 'draft' === $smena_o->post_status ? 'Nacrt' : ( $smena_prosao ? 'Završen' : 'Aktivan' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<div class="flex flex-col items-start gap-3 p-6 md:p-7">
						<p class="text-muted-foreground">Još nemaš oglase. Objavi prvu smenu – radnici se javljaju već istog dana.</p>
						<a class="smena-btn-dark" href="<?php echo esc_url( smena_page_url( 'objavi-smenu' ) ); ?>">Objavi oglas</a>
					</div>
				<?php endif; ?>
			<?php else : ?>
				<div class="flex items-center justify-between border-b border-border px-5 py-4 md:px-7">
					<h2 class="font-display text-lg font-semibold">Sledeće smene</h2>
					<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'raspored' ) ); ?>">Raspored →</a>
				</div>
				<?php if ( $smena_smene ) : ?>
					<ul class="divide-y divide-border">
						<?php foreach ( array_slice( $smena_smene, 0, 5 ) as $smena_s ) : ?>
							<li class="flex items-center gap-4 px-5 py-4 md:px-7">
								<span class="grid w-14 shrink-0 place-items-center rounded-2xl bg-secondary py-2 text-center leading-tight">
									<span class="text-[11px] font-bold text-muted-foreground uppercase"><?php echo esc_html( smena_dani_kratko()[ (int) gmdate( 'w', strtotime( $smena_s['datum'] ) ) ] ); ?></span>
									<span class="font-display text-xl font-bold text-foreground"><?php echo esc_html( gmdate( 'j', strtotime( $smena_s['datum'] ) ) ); ?></span>
								</span>
								<a class="min-w-0 flex-1 no-underline" href="<?php echo esc_url( get_permalink( $smena_s['oglas_id'] ) ); ?>">
									<span class="block truncate font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_s['poslodavac_id'] ) ); ?></span>
									<span class="block text-sm text-muted-foreground"><?php echo esc_html( smena_vreme( $smena_s['od'], $smena_s['do'] ) . ' · ' . smena_label( smena_zanimanja(), smena_meta( $smena_s['oglas_id'], 'zanimanje' ) ) ); ?></span>
								</a>
								<?php if ( $smena_s['zarada'] ) : ?><span class="font-semibold text-primary"><?php echo esc_html( smena_rsd( $smena_s['zarada'] ) ); ?></span><?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<div class="flex flex-col items-start gap-3 p-6 md:p-7">
						<p class="text-muted-foreground">Nemaš dogovorenih smena. Označi slobodne dane i prijavi se na oglase.</p>
						<a class="smena-btn-dark" href="<?php echo esc_url( smena_page_url( 'berza-poslova', array( 'za_mene' => 1 ) ) ); ?>">Oglasi za mene</a>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $smena_preporuka ) ) : ?>
					<div class="flex items-center justify-between border-y border-border px-5 py-4 md:px-7">
						<h2 class="font-display text-lg font-semibold">Oglasi za mene</h2>
						<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'berza-poslova', array( 'za_mene' => 1 ) ) ); ?>">Svi →</a>
					</div>
					<ul class="divide-y divide-border">
						<?php foreach ( array_slice( $smena_preporuka, 0, 4 ) as $smena_o ) : ?>
							<?php $smena_lokal = (int) smena_meta( $smena_o->ID, 'poslodavac_id' ); ?>
							<li class="flex items-center gap-4 px-5 py-4 md:px-7">
								<?php echo smena_logo_html( $smena_lokal, 'size-11 text-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<a class="min-w-0 flex-1 no-underline" href="<?php echo esc_url( get_permalink( $smena_o ) ); ?>">
									<span class="block truncate font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_o ) ); ?></span>
									<span class="block text-sm text-muted-foreground"><?php echo esc_html( get_the_title( $smena_lokal ) . ' · ' . smena_datum_kratko( smena_meta( $smena_o->ID, 'datum' ) ) ); ?></span>
								</a>
								<a class="<?php echo esc_attr( smena_oglas_dugme_klasa( $smena_o->ID ) ); ?>" href="<?php echo esc_url( get_permalink( $smena_o ) ); ?>"><?php echo esc_html( smena_oglas_dugme_tekst( $smena_o->ID ) ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>
		</section>

		<section class="flex flex-col gap-3 self-start rounded-3xl bg-card p-5 shadow-soft md:p-7">
			<h2 class="font-display text-lg font-semibold">Brze veze</h2>
			<?php foreach ( $smena_veze as $smena_v ) : ?>
				<a href="<?php echo esc_url( $smena_v[2] ); ?>" class="group flex items-center justify-between gap-3 rounded-2xl border border-border px-4 py-3 no-underline transition-colors hover:border-primary hover:bg-secondary">
					<span class="min-w-0">
						<span class="block font-semibold text-foreground"><?php echo esc_html( $smena_v[0] ); ?></span>
						<span class="block truncate text-sm text-muted-foreground"><?php echo esc_html( $smena_v[1] ); ?></span>
					</span>
					<span class="text-primary transition-transform group-hover:translate-x-0.5">→</span>
				</a>
			<?php endforeach; ?>
		</section>
	</div>
</div>
