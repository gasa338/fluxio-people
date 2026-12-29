<?php
/**
 * Moj raspored (samo radnik) – modul planer/:
 *  1. KALENDAR narednih 30 dana: klik na dan otvara iskačući prozor (dostupnost, smene tog dana, privatne smene),
 *  2. dogovorene smene od danas,
 *  3. lična evidencija po mesecu (smene, sati, zarada – procena),
 *  4. paket "Privatni raspored" (smene van Tezgarenja + podsetnici + zaštita od preklapanja).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();

if ( 'radnik' !== $smena_role || ! $smena_profil ) {
	echo '<div class="smena-container py-10"><div class="smena-card p-6"><p class="smena-lead">Raspored je ekran za radnike.</p><a class="smena-link" href="' . esc_url( smena_page_url( 'moje-smene' ) ) . '">Idi na Moje smene →</a></div></div>';
	return;
}

$smena_danas = current_time( 'Y-m-d' );

// Dogovorene smene od danas.
$smena_buduce = smena_raspored_smene( $smena_profil, $smena_danas, '9999-12-31', smena_zauzet_statusi() );

// Evidencija za izabrani mesec (?mesec=YYYY-MM).
$smena_mesec = isset( $_GET['mesec'] ) && preg_match( '/^\d{4}-\d{2}$/', $_GET['mesec'] ) ? sanitize_text_field( $_GET['mesec'] ) : current_time( 'Y-m' ); // phpcs:ignore WordPress.Security.NonceVerification
$smena_prvi  = $smena_mesec . '-01';
$smena_posl  = gmdate( 'Y-m-t', strtotime( $smena_prvi ) );
$smena_evid  = smena_raspored_smene( $smena_profil, $smena_prvi, $smena_posl );
$smena_zbir  = smena_raspored_zbir( $smena_evid );
$smena_ts    = strtotime( $smena_prvi );
$smena_naziv = smena_meseci()[ (int) gmdate( 'n', $smena_ts ) ] . ' ' . gmdate( 'Y', $smena_ts );
$smena_pre   = gmdate( 'Y-m', strtotime( $smena_prvi . ' -1 month' ) );
$smena_posle = gmdate( 'Y-m', strtotime( $smena_prvi . ' +1 month' ) );

$smena_plus     = smena_ima_raspored_plus( $smena_profil );
$smena_plus_do  = (string) smena_meta( $smena_profil, 'raspored_do' );
$smena_kalendar = array(
	'dani'       => smena_planer_mesec_radnik( $smena_profil ),
	'plus'       => $smena_plus,
	'uobicajeno' => array( 'od' => (string) smena_meta( $smena_profil, 'sati_od' ), 'do' => (string) smena_meta( $smena_profil, 'sati_do' ) ),
);
?>
<div class="smena-container py-8 md:py-12">
	<div class="flex flex-col gap-8">
		<div class="flex flex-col gap-3">
			<?php echo smena_view( 'partials/tabs-smene', array( 'aktivan' => 'raspored' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<h1 class="smena-h1">Moj raspored</h1>
			<?php echo smena_pomoc_link( 'moj-raspored', 'Kako se koristi raspored?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<p class="smena-lead">Klikni na dan da označiš kada si slobodan, vidiš dogovorene smene ili upišeš smenu van Tezgarenja. Kalendar uvek pokazuje narednih <?php echo (int) SMENA_DOSTUPNOST_DANA; ?> dana.</p>
		</div>

		<!-- 1. Kalendar (crta ga planer/assets/planer.js iz JSON podataka ispod) -->
		<section class="smena-card flex flex-col gap-4 p-4 sm:p-6" aria-labelledby="kalendar-naslov">
			<div class="flex flex-wrap items-center justify-between gap-3">
				<h2 id="kalendar-naslov" class="font-display text-xl font-bold">Narednih <?php echo (int) SMENA_DOSTUPNOST_DANA; ?> dana</h2>
				<button type="button" class="smena-btn-outline smena-btn-sm w-auto" data-planer-uobicajeno>Uobičajeno vreme: <span data-planer-uobicajeno-tekst></span></button>
			</div>
			<div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
				<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-secondary ring-1 ring-primary/40"></span>slobodan</span>
				<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-primary"></span>smena na Tezgarenju</span>
				<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-warning ring-1 ring-warning-border"></span>privatna smena</span>
			</div>
			<div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-muted-foreground sm:gap-2">
				<span>Pon</span><span>Uto</span><span>Sre</span><span>Čet</span><span>Pet</span><span>Sub</span><span>Ned</span>
			</div>
			<div class="grid grid-cols-7 gap-1 sm:gap-2" data-planer-mreza aria-live="polite"></div>
			<p class="hidden rounded-xl bg-success px-4 py-2 text-sm font-semibold text-success-foreground" data-planer-poruka role="status"></p>
			<noscript><p class="smena-notice smena-notice-error">Za kalendar je potreban JavaScript.</p></noscript>
			<script type="application/json" id="planer-podaci"><?php echo wp_json_encode( $smena_kalendar, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
		</section>

		<!-- Iskačući prozor: jedan dan -->
		<dialog class="smena-dialog" data-planer-dialog aria-labelledby="planer-dan-naslov">
			<form method="dialog" class="flex items-start justify-between gap-4">
				<div>
					<p class="smena-kicker">Dan</p>
					<h2 id="planer-dan-naslov" class="font-display text-2xl font-bold" data-dan-naslov></h2>
				</div>
				<button class="flex size-10 shrink-0 items-center justify-center rounded-full border border-border bg-card" aria-label="Zatvori"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</form>

			<div class="mt-5 flex flex-col gap-5">
				<div class="flex flex-col gap-2" data-dan-smene></div>

				<form class="flex flex-col gap-3 rounded-2xl bg-muted p-4" data-dan-dostupnost>
					<label class="smena-check font-bold"><input type="checkbox" name="slobodan" value="1"> Slobodan sam ovog dana</label>
					<div class="grid grid-cols-2 gap-3" data-dan-vreme>
						<div><label class="smena-label" for="planer-od">Od</label><input id="planer-od" type="time" name="od" class="smena-input"></div>
						<div><label class="smena-label" for="planer-do">Do</label><input id="planer-do" type="time" name="do" class="smena-input"></div>
					</div>
					<p class="smena-help mt-0">Prazno = uobičajeno vreme. Ako je „do" manje od „od", smena prelazi ponoć.</p>
					<label class="smena-check text-sm"><input type="checkbox" name="ponovi" value="1"> <span>Isto za <span data-dan-ime-nedelje></span> do kraja perioda</span></label>
					<button type="submit" class="smena-btn">Sačuvaj dan</button>
				</form>

				<div class="flex flex-col gap-3" data-dan-privatne-blok>
					<div class="flex items-center justify-between gap-2">
						<h3 class="font-display text-lg font-bold">Privatne smene</h3>
						<span class="smena-tag">van Tezgarenja</span>
					</div>
					<div class="flex flex-col gap-2" data-dan-privatne></div>
					<form class="flex flex-col gap-3 rounded-2xl border border-border p-4" data-dan-privatna-forma>
						<div><label class="smena-label" for="planer-naziv">Gde radiš</label><input id="planer-naziv" name="naziv" maxlength="120" class="smena-input" placeholder="npr. Kafana Kod Mike" required></div>
						<div class="grid grid-cols-2 gap-3">
							<div><label class="smena-label" for="planer-p-od">Od</label><input id="planer-p-od" type="time" name="od" class="smena-input" required></div>
							<div><label class="smena-label" for="planer-p-do">Do</label><input id="planer-p-do" type="time" name="do" class="smena-input" required></div>
						</div>
						<div><label class="smena-label" for="planer-napomena">Napomena · opciono</label><input id="planer-napomena" name="napomena" maxlength="255" class="smena-input"></div>
						<button type="submit" class="smena-btn-outline">Dodaj privatnu smenu</button>
					</form>
					<p class="hidden rounded-2xl bg-secondary p-4 text-sm text-secondary-foreground" data-dan-plus-ponuda>
						Upiši i smene van Tezgarenja: dobićeš podsetnik veče pred smenu, a aplikacija neće dozvoliti da prihvatiš smenu koja se preklapa.
						<a class="font-bold" href="#privatni-raspored" data-zatvori-dialog>Privatni raspored – od <?php echo esc_html( smena_rsd( smena_cena( 'raspored-1' ) ) ); ?> mesečno →</a>
					</p>
				</div>
				<p class="hidden rounded-xl bg-warning p-3 text-sm font-semibold text-warning-foreground" data-dan-greska role="alert"></p>
			</div>
		</dialog>

		<!-- Iskačući prozor: uobičajeno vreme -->
		<dialog class="smena-dialog" data-planer-dialog-uobicajeno aria-labelledby="planer-uob-naslov">
			<form method="dialog" class="flex items-start justify-between gap-4">
				<h2 id="planer-uob-naslov" class="font-display text-2xl font-bold">Uobičajeno vreme</h2>
				<button class="flex size-10 shrink-0 items-center justify-center rounded-full border border-border bg-card" aria-label="Zatvori"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</form>
			<form class="mt-5 flex flex-col gap-3" data-uobicajeno-forma>
				<p class="smena-muted">Upisuje se automatski kad označiš dan bez posebnog vremena.</p>
				<div class="grid grid-cols-2 gap-3">
					<div><label class="smena-label" for="planer-u-od">Od</label><input id="planer-u-od" type="time" name="od" class="smena-input"></div>
					<div><label class="smena-label" for="planer-u-do">Do</label><input id="planer-u-do" type="time" name="do" class="smena-input"></div>
				</div>
				<button type="submit" class="smena-btn">Sačuvaj</button>
			</form>
		</dialog>

		<div class="lg:grid lg:grid-cols-[1fr_380px] lg:gap-12">
			<div class="flex flex-col gap-8">
		<!-- 3. Lična evidencija -->
				<section class="flex flex-col gap-3" aria-labelledby="evidencija">
			<div class="flex flex-wrap items-center justify-between gap-3">
				<h2 id="evidencija" class="smena-section-title">Moja evidencija · <?php echo esc_html( $smena_naziv ); ?></h2>
				<div class="flex gap-2">
					<a class="smena-pill" href="<?php echo esc_url( add_query_arg( 'mesec', $smena_pre, smena_page_url( 'raspored' ) ) ); ?>#evidencija">← Prethodni</a>
					<a class="smena-pill" href="<?php echo esc_url( add_query_arg( 'mesec', $smena_posle, smena_page_url( 'raspored' ) ) ); ?>#evidencija">Sledeći →</a>
				</div>
			</div>
			<p class="smena-muted">Samo ti vidiš ovu evidenciju.</p>

			<div class="grid grid-cols-3 gap-2">
				<div class="rounded-xl bg-gray-200 p-3"><p class="text-xs text-grey-46">Smena</p><p class="text-xl font-medium"><?php echo (int) $smena_zbir['smena']; ?></p></div>
				<div class="rounded-xl bg-gray-200 p-3"><p class="text-xs text-grey-46">Sati</p><p class="text-xl font-medium"><?php echo esc_html( str_replace( '.', ',', (string) $smena_zbir['sati'] ) ); ?></p></div>
				<div class="rounded-xl bg-gray-200 p-3"><p class="text-xs text-grey-46">Zarada (procena)</p><p class="text-xl font-medium"><?php echo esc_html( smena_rsd( $smena_zbir['zarada'] ) ); ?></p></div>
			</div>

			<?php if ( ! $smena_evid ) : ?>
				<p class="smena-card p-5 sm:p-6 text-sm text-grey-46">U ovom mesecu nema dogovorenih smena.</p>
			<?php else : ?>
				<div class="smena-card divide-y divide-grey-90 p-0">
					<?php foreach ( $smena_evid as $smena_s ) : ?>
						<?php $smena_racuna = in_array( $smena_s['status'], array( 'potvrdjena', 'zavrsena' ), true ); ?>
						<div class="grid grid-cols-[4.5rem_1fr_auto] items-center gap-3 p-3 text-sm <?php echo $smena_racuna ? '' : 'opacity-60'; ?>">
							<span class="font-medium"><?php echo esc_html( smena_datum_kratko( $smena_s['datum'] ) ); ?></span>
							<span class="min-w-0">
								<span class="block truncate font-medium text-gray-800"><?php echo esc_html( get_the_title( $smena_s['poslodavac_id'] ) ); ?></span>
								<span class="text-grey-46"><?php echo esc_html( smena_vreme( $smena_s['od'], $smena_s['do'] ) . ' · ' . smena_label( smena_prijava_statusi(), $smena_s['status'] ) ); ?></span>
							</span>
							<span class="text-right font-medium"><?php echo $smena_racuna && $smena_s['zarada'] ? esc_html( smena_rsd( $smena_s['zarada'] ) ) : '—'; ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="smena-help mt-0">Zarada je procena iz oglasa (po satu × sati). Otkazane smene i nedolasci se vide, ali ne ulaze u zbir.</p>
			<?php endif; ?>
		</section>
			</div>
			<div class="mt-8 flex flex-col gap-8 lg:mt-0">
			<section class="flex flex-col gap-3" aria-labelledby="dogovorene">
				<h2 id="dogovorene" class="smena-section-title">Dogovorene smene</h2>
				<?php if ( ! $smena_buduce ) : ?>
					<p class="smena-card p-5 sm:p-6 text-sm text-grey-46">Još nemaš potvrđenih smena. Kad ti lokal i ti potvrdite smenu, ona se pojavljuje ovde, a taj dan je u rasporedu označen kao zauzet.</p>
				<?php endif; ?>
				<?php foreach ( $smena_buduce as $smena_s ) : ?>
					<article class="smena-card flex gap-3 p-5 sm:p-6">
						<div class="flex w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-teal-900 py-2 text-white">
							<span class="text-xs"><?php echo esc_html( smena_dani_kratko()[ (int) gmdate( 'w', strtotime( $smena_s['datum'] ) ) ] ); ?></span>
							<span class="text-xl font-medium leading-6"><?php echo esc_html( gmdate( 'j', strtotime( $smena_s['datum'] ) ) ); ?></span>
							<span class="text-[10px]"><?php echo esc_html( mb_substr( smena_meseci()[ (int) gmdate( 'n', strtotime( $smena_s['datum'] ) ) ], 0, 3 ) ); ?></span>
						</div>
						<div class="flex min-w-0 flex-col gap-0.5 text-sm">
							<a class="truncate text-base font-medium text-gray-800 no-underline hover:underline" href="<?php echo esc_url( get_permalink( $smena_s['oglas_id'] ) ); ?>"><?php echo esc_html( get_the_title( $smena_s['poslodavac_id'] ) ); ?></a>
							<span class="text-teal-900"><?php echo esc_html( smena_vreme( $smena_s['od'], $smena_s['do'] ) . ' · ' . smena_label( smena_zanimanja(), smena_meta( $smena_s['oglas_id'], 'zanimanje' ) ) ); ?></span>
							<span class="text-grey-46"><?php echo esc_html( trim( smena_meta( $smena_s['oglas_id'], 'adresa' ) . ', ' . smena_meta( $smena_s['oglas_id'], 'grad' ), ', ' ) ); ?></span>
							<span class="font-medium"><?php echo esc_html( smena_rsd( smena_meta( $smena_s['oglas_id'], 'naknada', 0 ) ) . ' / ' . smena_label( smena_naknada_tipovi(), smena_meta( $smena_s['oglas_id'], 'naknada_tip', 'po-smeni' ) ) ); ?></span>
							<a class="smena-link mt-1" href="<?php echo esc_url( smena_page_url( 'poruke', array( 'sa' => $smena_s['poslodavac_id'], 'oglas_id' => $smena_s['oglas_id'] ) ) ); ?>">Čet sa lokalom →</a>
						</div>
					</article>
				<?php endforeach; ?>
			</section>

				<!-- 4. Privatni raspored (plaćena opcija) -->
				<section id="privatni-raspored" class="smena-card flex scroll-mt-28 flex-col gap-4 p-5 sm:p-6" aria-labelledby="plus-naslov">
					<p class="smena-kicker">Za radnike</p>
					<h2 id="plus-naslov" class="font-display text-2xl font-bold">Privatni raspored</h2>
					<p class="smena-muted">Upiši i smene koje radiš van Tezgarenja. Dobijaš podsetnik veče pred svaku smenu, a aplikacija ti ne dozvoljava da prihvatiš smenu koja se preklapa – nikad dva posla u isto vreme.</p>
					<?php if ( $smena_plus ) : ?>
						<p class="smena-notice"><?php echo $smena_plus_do >= current_time( 'Y-m-d' ) ? esc_html( 'Aktivan do ' . smena_datum_dugo( $smena_plus_do ) ) : 'Aktivan tokom promo perioda'; ?></p>
					<?php endif; ?>
					<div class="grid grid-cols-2 gap-2">
						<?php foreach ( smena_raspored_paketi() as $smena_paket => $smena_info ) : ?>
							<?php $smena_cena_p = smena_cena( $smena_paket ); // Cena iz WooCommerce proizvoda (ista kao pri naplati). ?>
							<div class="flex flex-col gap-1 rounded-2xl border border-border bg-background p-3">
								<p class="text-xs font-bold text-muted-foreground"><?php echo esc_html( $smena_info['meseci'] . ' ' . smena_plural( $smena_info['meseci'], 'mesec', 'meseca', 'meseci' ) ); ?></p>
								<p class="font-display text-xl font-bold"><?php echo esc_html( smena_rsd( $smena_cena_p ) ); ?></p>
								<?php if ( $smena_info['meseci'] > 1 ) : ?>
									<p class="text-xs text-muted-foreground"><?php echo esc_html( smena_rsd( round( $smena_cena_p / $smena_info['meseci'] ) ) . ' mesečno' ); ?></p>
								<?php endif; ?>
								<?php if ( smena_woo_aktivan() ) : ?>
									<div class="mt-2"><?php echo smena_kupi_form( $smena_paket, 'Izaberi', 'smena-btn smena-btn-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
					<?php if ( ! smena_woo_aktivan() ) : ?>
						<?php if ( smena_meta( $smena_profil, 'raspored_zahtev' ) ) : ?>
							<p class="rounded-xl bg-muted p-3 text-sm">Zahtev je poslat – aktiviramo čim se potvrdi plaćanje.</p>
						<?php else : ?>
							<?php echo smena_form_open( 'smena_raspored_zahtev' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<button type="submit" class="smena-btn">Zatraži aktivaciju</button>
							</form>
						<?php endif; ?>
					<?php endif; ?>
				</section>
			</div>
		</div>
	</div>
</div>
