<?php
/**
 * PROFIL RADNIKA (single "radnik") – po uzoru na "Candidate Profile" iz dizajna.
 *
 *  Glavna kolona: Pregled (sažetak iz CV-a / veštine sa profila) · Radno iskustvo · Obrazovanje · Veštine ·
 *                 Dostupnost (30 dana) · Ocene (slajder). Dug tekst na mobilnom ima "Prikaži još".
 *  Bočno: panel sa fotografijom i podacima (dnevnica istaknuta) + poziv na smenu / čet.
 *  Na mobilnom panel ide PRVI (dnevnica se vidi bez skrolovanja), akcije posle sadržaja.
 *
 * Zaštićeno pretplatom: fotografija (bez pristupa zamućena), telefon, imejl, godine, tražena dnevnica.
 *
 * Zajednički delovi: template-parts/profil-hero.php, cena-istaknuta.php, podeli.php, ocene-lista.php.
 * Profili radnika se ne indeksiraju na Google-u (lični podaci) – inc/pretrazivaci.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

$smena_id       = get_queried_object_id();
$smena_pristup  = smena_vidi_kontakt_radnika( $smena_id );
$smena_role     = smena_current_role();
$smena_aktivan  = smena_poslodavac_aktivan();
$smena_svoj     = smena_profile_user_id( $smena_id ) === get_current_user_id();
$smena_spec     = (array) smena_meta( $smena_id, 'specijalizacije', array() );
$smena_tipovi   = (array) smena_meta( $smena_id, 'tip_lokala', array() );
$smena_doba     = (array) smena_meta( $smena_id, 'doba', array() );
$smena_iskustvo = (float) smena_meta( $smena_id, 'iskustvo', 0 );
$smena_cv       = function_exists( 'smena_cv_pdf_model' ) ? smena_cv_pdf_model( $smena_id ) : array();
$smena_sazetak  = ! empty( $smena_cv['sazetak'] ) ? $smena_cv['sazetak'] : (string) smena_meta( $smena_id, 'vestine' );
$smena_grad     = (string) smena_meta( $smena_id, 'grad' );

// Godine (iz datuma rođenja u CV-u) – privatno, samo uz pristup.
$smena_godine = '';
if ( $smena_pristup && function_exists( 'smena_cv_podaci' ) ) {
	$smena_rodj = (string) ( smena_cv_podaci( $smena_id )['datum_rodjenja'] ?? '' );
	if ( $smena_rodj ) {
		$smena_godine = (string) (int) floor( ( strtotime( current_time( 'Y-m-d' ) ) - strtotime( $smena_rodj ) ) / ( 365.25 * DAY_IN_SECONDS ) );
	}
}
$smena_kvalif = ! empty( $smena_cv['skole'][0] ) ? $smena_cv['skole'][0]['naslov'] : '';
$smena_jezici = ! empty( $smena_cv['jezici'] ) ? implode( ', ', array_map( fn( $j ) => trim( $j[0] . ' ' . $j[1] ), $smena_cv['jezici'] ) ) : (string) smena_meta( $smena_id, 'jezici' );

$smena_redovi = array_filter(
	array(
		'Zanimanje'           => smena_label( smena_zanimanja(), smena_meta( $smena_id, 'zanimanje' ) ),
		'Lokacija'            => $smena_grad,
		'Godine'              => $smena_godine,
		'Iskustvo'            => $smena_iskustvo ? str_replace( '.', ',', $smena_iskustvo ) . ' ' . smena_plural( (int) $smena_iskustvo, 'godina', 'godine', 'godina' ) : '',
		'Obrazovanje'         => $smena_kvalif,
		'Jezici'              => $smena_jezici,
		'Najviše mi odgovara' => implode( ' · ', array_filter( array( smena_label( smena_tipovi_lokala(), $smena_tipovi ), $smena_doba ? smena_label( smena_doba_dana(), $smena_doba ) . ' smene' : '' ) ) ),
		'Pouzdanost'          => smena_pouzdanost_text( $smena_id ),
		'Telefon'             => $smena_pristup ? (string) smena_meta( $smena_id, 'telefon' ) : '',
		'Imejl'               => $smena_pristup ? (string) smena_meta( $smena_id, 'email' ) : '',
	)
);
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<?php get_template_part( 'template-parts/profil-hero', null, array( 'naslov' => 'Profil radnika', 'mrvice' => array( array( 'Početna', home_url( '/' ) ), array( 'Radnici', smena_page_url( 'berza-radnika' ) ), array( get_the_title( $smena_id ) ) ) ) ); ?>
<div class="smena-container py-10 md:py-16">
	<div class="grid gap-10 lg:grid-cols-[1fr_360px] lg:gap-12">

		<?php /* ---------- Panel sa podacima (mobilni: prvi; desktop: desno gore) ---------- */ ?>
		<aside class="smena-profil-panel lg:col-start-2 lg:row-start-1" aria-label="Podaci o radniku">
			<div class="flex flex-col items-center text-center">
				<span class="relative">
					<?php echo smena_logo_html( $smena_id, 'size-24 text-3xl', $smena_pristup ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php if ( smena_radnik_dostupan_nedelja( $smena_id ) ) : ?><span class="absolute right-1.5 bottom-1.5 size-4 rounded-full border-2 border-secondary bg-online" title="Slobodan ove nedelje"></span><?php endif; ?>
				</span>
				<h1 class="mt-3 font-display text-2xl font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_id ) ); ?></h1>
				<p class="text-sm text-muted-foreground"><?php echo esc_html( smena_ocena_text( $smena_id, true ) ); ?></p>
				<div class="mt-2 flex flex-wrap justify-center gap-1.5">
					<?php if ( smena_radnik_trazi_posao( $smena_id ) ) : ?><span class="smena-vrsta bg-brand text-white">Traži posao</span><?php endif; ?>
					<?php if ( smena_radnik_stalno( $smena_id ) ) : ?><span class="smena-vrsta is-stalno">Dostupan i za stalno zaposlenje</span><?php endif; ?>
					<?php if ( smena_radnik_dostupan_nedelja( $smena_id ) ) : ?><span class="smena-vrsta bg-accent text-accent-foreground">Dostupan ove nedelje</span><?php endif; ?>
				</div>
				<?php if ( ! $smena_pristup ) : ?>
					<p class="mt-2 text-xs text-muted-foreground">Fotografija i kontakt su vidljivi poslodavcima sa pretplatom.</p>
				<?php endif; ?>
			</div>

			<?php // Tražena dnevnica – istaknuta (vidi se odmah, i na mobilnom). ?>
			<div class="mt-5"><?php get_template_part( 'template-parts/cena-istaknuta', null, array( 'radnik_id' => $smena_id, 'pristup' => $smena_pristup, 'klasa' => 'bg-card!' ) ); ?></div>

			<dl class="mt-3">
				<?php foreach ( $smena_redovi as $smena_n => $smena_v ) : ?>
					<div class="smena-profil-red"><dt><?php echo esc_html( $smena_n ); ?>:</dt><dd><?php echo esc_html( $smena_v ); ?></dd></div>
				<?php endforeach; ?>
			</dl>

			<?php if ( $smena_svoj ) : ?>
				<div class="mt-4 grid gap-2">
					<a class="smena-btn rounded-lg" href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>">Uredi profil</a>
					<a class="smena-btn-outline rounded-lg" href="<?php echo esc_url( smena_page_url( 'cv' ) ); ?>">Uredi CV<?php echo function_exists( 'smena_cv_popunjenost' ) ? ' (' . (int) smena_cv_popunjenost( $smena_id ) . '%)' : ''; ?></a>
				</div>
			<?php elseif ( ! $smena_pristup ) : ?>
				<a class="smena-btn mt-4 rounded-lg" href="<?php echo esc_url( is_user_logged_in() ? smena_page_url( 'pretplata' ) : smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>">Otključaj kontakt · pretplata</a>
			<?php endif; ?>
			<?php // Deljenje profila (radnik deli svoj profil, lokal ga šalje kolegi…). ?>
			<?php get_template_part( 'template-parts/podeli', null, array( 'url' => get_permalink( $smena_id ), 'naslov' => get_the_title( $smena_id ), 'tekst' => get_the_title( $smena_id ) . ' – ' . smena_label( smena_zanimanja(), smena_meta( $smena_id, 'zanimanje' ) ) . ' na Tezgarenju', 'klasa' => 'mt-2' ) ); ?>
		</aside>

		<?php /* ---------- Sadržaj ---------- */ ?>
		<div class="flex min-w-0 flex-col gap-12 lg:col-start-1 lg:row-span-2 lg:row-start-1">
			<?php if ( $smena_sazetak ) : ?>
				<section class="smena-okvir">
					<h2 class="smena-okvir-naslov">Pregled</h2>
					<div class="smena-skrati text-base leading-7 text-muted-foreground" data-skrati><?php echo nl2br( esc_html( $smena_sazetak ) ); ?></div>
					<button type="button" class="smena-link mt-2" data-skrati-dugme aria-expanded="false" hidden>Prikaži još</button>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $smena_cv['iskustva'] ) ) : ?>
				<section class="smena-okvir">
					<h2 class="smena-okvir-naslov">Radno iskustvo</h2>
					<div class="smena-skrati" data-skrati>
						<ol class="smena-vremeplov">
							<?php foreach ( $smena_cv['iskustva'] as $smena_i => $smena_r ) : ?>
								<li>
									<span class="smena-vremeplov-broj"><?php echo (int) $smena_i + 1; ?></span>
									<div>
										<p class="text-xs font-semibold text-primary"><?php echo esc_html( $smena_r['period'] ); ?></p>
										<p class="font-semibold text-foreground"><?php echo esc_html( $smena_r['pozicija'] . ( $smena_r['objekat'] ? ' (' . $smena_r['objekat'] . ')' : '' ) ); ?></p>
										<?php if ( $smena_r['lokacija'] ) : ?><p class="text-sm text-muted-foreground"><?php echo esc_html( $smena_r['lokacija'] ); ?></p><?php endif; ?>
										<?php if ( $smena_r['zadaci'] ) : ?>
											<ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted-foreground"><?php foreach ( $smena_r['zadaci'] as $smena_z ) : ?><li><?php echo esc_html( $smena_z ); ?></li><?php endforeach; ?></ul>
										<?php endif; ?>
									</div>
								</li>
							<?php endforeach; ?>
						</ol>
					</div>
					<button type="button" class="smena-link mt-2" data-skrati-dugme aria-expanded="false" hidden>Prikaži još</button>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $smena_cv['skole'] ) ) : ?>
				<section class="smena-okvir">
					<h2 class="smena-okvir-naslov">Obrazovanje</h2>
					<ol class="smena-vremeplov">
						<?php foreach ( $smena_cv['skole'] as $smena_i => $smena_s ) : ?>
							<li>
								<span class="smena-vremeplov-broj"><?php echo (int) $smena_i + 1; ?></span>
								<div>
									<p class="font-semibold text-foreground"><?php echo esc_html( $smena_s['naslov'] ); ?></p>
									<?php if ( $smena_s['detalji'] ) : ?><p class="text-sm text-muted-foreground"><?php echo esc_html( $smena_s['detalji'] ); ?></p><?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>

			<?php
			$smena_vestine = array_merge( array_map( fn( $s ) => smena_label( smena_specijalizacije_flat(), $s ), $smena_spec ), $smena_cv['strucne'] ?? array(), $smena_cv['meke'] ?? array() );
			$smena_vestine = array_values( array_unique( array_filter( $smena_vestine ) ) );
			?>
			<?php if ( $smena_vestine || ! empty( $smena_cv['sertifikati'] ) ) : ?>
				<section class="smena-okvir">
					<h2 class="smena-okvir-naslov">Veštine</h2>
					<div class="flex flex-wrap gap-2.5">
						<?php foreach ( $smena_vestine as $smena_v ) : ?>
							<span class="rounded-full bg-secondary px-4 py-2 text-sm text-foreground"><?php echo esc_html( $smena_v ); ?></span>
						<?php endforeach; ?>
					</div>
					<?php if ( ! empty( $smena_cv['sertifikati'] ) ) : ?>
						<p class="mt-4 text-sm"><span class="font-semibold text-foreground">Sertifikati:</span> <span class="text-muted-foreground"><?php echo esc_html( implode( ' · ', $smena_cv['sertifikati'] ) ); ?></span></p>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<section class="flex min-w-0 flex-col gap-3">
				<h2 class="font-display text-2xl font-semibold">Dostupnost · narednih <?php echo (int) SMENA_DOSTUPNOST_DANA; ?> dana</h2>
				<?php // Samo čitanje: 7 dana vidljivo, ostali na vodoravni skrol. Kod zauzetog dana lokal vidi samo sam radnik. ?>
				<?php $smena_dani_ime = array( 'N', 'P', 'U', 'S', 'Č', 'P', 'S' ); ?>
				<div class="smena-dani-traka" role="list">
					<?php foreach ( smena_dostupnost_kalendar( $smena_id ) as $smena_di => $smena_dan ) : ?>
						<?php
						$smena_ts    = strtotime( $smena_dan['datum'] );
						$smena_mesec = ( 0 === $smena_di || '1' === gmdate( 'j', $smena_ts ) ) ? mb_substr( smena_meseci()[ (int) gmdate( 'n', $smena_ts ) ], 0, 3 ) : '';
						$smena_dan_klasa = array(
							'slobodan' => 'border-teal-900 bg-teal-900 text-white',
							'zauzet'   => 'border-amber-300 bg-orange-50 text-amber-800',
							'nema'     => 'border-grey-90 bg-white text-grey-46',
						)[ $smena_dan['status'] ];
						if ( 'slobodan' === $smena_dan['status'] ) {
							$smena_dan_tekst = str_replace( ' h', '', smena_dostupnost_tekst( $smena_dan['termin']['od_min'], $smena_dan['termin']['do_min'] ) );
						} elseif ( 'zauzet' === $smena_dan['status'] ) {
							$smena_dan_tekst = 'zauzet';
						} else {
							$smena_dan_tekst = '';
						}
						$smena_dan_title = 'zauzet' === $smena_dan['status'] && $smena_svoj ? $smena_dan['zauzet']['lokal'] . ' · ' . $smena_dan['zauzet']['tekst'] : smena_datum_kratko( $smena_dan['datum'] );
						?>
						<div role="listitem" title="<?php echo esc_attr( $smena_dan_title ); ?>" class="flex min-h-16 flex-col items-center gap-0.5 rounded-xl border p-1 text-center <?php echo esc_attr( $smena_dan_klasa ); ?>">
							<span class="text-xs opacity-80"><?php echo esc_html( $smena_dani_ime[ (int) gmdate( 'w', $smena_ts ) ] ); ?></span>
							<span class="text-sm font-medium"><?php echo esc_html( gmdate( 'j', $smena_ts ) ); ?></span>
							<?php if ( $smena_mesec ) : ?>
								<span class="text-[10px] leading-3 opacity-80"><?php echo esc_html( $smena_mesec ); ?></span>
							<?php endif; ?>
							<?php if ( $smena_dan_tekst ) : ?>
								<span class="text-[10px] leading-3 <?php echo 'slobodan' === $smena_dan['status'] ? 'text-lime-200' : 'font-medium'; ?>"><?php echo esc_html( $smena_dan_tekst ); ?></span>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php
				$smena_slobodnih = count( array_filter( smena_dostupnost_kalendar( $smena_id ), fn( $d ) => 'slobodan' === $d['status'] ) );
				?>
				<p class="text-sm text-muted-foreground">
					<span class="smena-legenda is-slobodan ml-0">slobodan</span>
					<span class="smena-legenda is-zauzet">zauzet</span>
					· <?php echo (int) $smena_slobodnih; ?> <?php echo esc_html( smena_plural( $smena_slobodnih, 'slobodan dan', 'slobodna dana', 'slobodnih dana' ) ); ?> · prevuci za ostale dane
				</p>
			</section>

			<section class="flex min-w-0 flex-col gap-3">
				<h2 class="font-display text-2xl font-semibold">Ocene sa smena</h2>
				<?php get_template_part( 'template-parts/ocene-lista', null, array( 'profile_id' => $smena_id, 'limit' => 10, 'slajder' => true ) ); ?>
				<p class="smena-muted">Prikazuju se samo potvrđeni događaji. Radnik ima pravo na prigovor.</p>
			</section>
		</div>

		<?php /* ---------- Akcije (poziv na smenu, čet) ---------- */ ?>
		<div class="flex flex-col gap-4 lg:sticky lg:top-24 lg:col-start-2 lg:row-start-2 lg:self-start">
			<?php if ( 'poslodavac' === $smena_role && $smena_aktivan ) : ?>
				<?php
				$smena_oglasi = array_filter(
					smena_oglasi_poslodavca( smena_current_profile_id(), 'publish' ),
					fn( $o ) => smena_meta( $o->ID, 'datum' ) >= current_time( 'Y-m-d' )
				);
				?>
				<?php if ( $smena_oglasi ) : ?>
					<?php echo smena_form_open( 'smena_poziv', 'class="smena-profil-panel flex flex-col gap-3"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<h2 class="font-display text-lg font-semibold">Pozovi na smenu</h2>
						<input type="hidden" name="radnik_id" value="<?php echo (int) $smena_id; ?>">
						<label class="smena-label mb-0" for="smena-oglas">Oglas i termin</label>
						<select id="smena-oglas" name="oglas_id" class="smena-input" required>
							<?php foreach ( $smena_oglasi as $smena_o ) : ?>
								<option value="<?php echo (int) $smena_o->ID; ?>"><?php echo esc_html( get_the_title( $smena_o ) . ' · ' . smena_datum_kratko( smena_meta( $smena_o->ID, 'datum' ) ) ); ?></option>
							<?php endforeach; ?>
						</select>
						<label class="smena-label mb-0" for="smena-poziv-poruka">Poruka</label>
						<textarea id="smena-poziv-poruka" name="poruka" rows="3" class="smena-input" placeholder="Zdravo, tražimo pojačanje. Da li ti odgovaraju termin i uslovi?"></textarea>
						<button type="submit" class="smena-btn rounded-lg">Pošalji poziv</button>
						<p class="smena-help m-0 text-center">Poziv nije dogovor dok ga obe strane ne potvrde.</p>
					</form>
				<?php else : ?>
					<a class="smena-btn rounded-lg" href="<?php echo esc_url( smena_page_url( 'objavi-smenu' ) ); ?>">Objavi oglas da bi pozvao radnika</a>
				<?php endif; ?>
				<?php // Čet: o konkretnoj smeni (sa pregovorom) ili opšte pitanje. GET forma – razgovor se pravi tek pri prvoj poruci. ?>
				<form method="get" action="<?php echo esc_url( smena_page_url( 'poruke' ) ); ?>" class="smena-profil-panel flex flex-col gap-3">
					<h2 class="font-display text-lg font-semibold">Poruka za <?php echo esc_html( strtok( get_the_title( $smena_id ), ' ' ) ); ?></h2>
					<input type="hidden" name="sa" value="<?php echo (int) $smena_id; ?>">
					<label class="smena-label mb-0" for="smena-chat-oglas">Tema</label>
					<select id="smena-chat-oglas" name="oglas_id" class="smena-input">
						<?php foreach ( $smena_oglasi as $smena_o ) : ?>
							<option value="<?php echo (int) $smena_o->ID; ?>"><?php echo esc_html( 'O smeni: ' . get_the_title( $smena_o ) . ' · ' . smena_datum_kratko( smena_meta( $smena_o->ID, 'datum' ) ) ); ?></option>
						<?php endforeach; ?>
						<option value="0">Opšte pitanje (bez smene)</option>
					</select>
					<button type="submit" class="smena-btn-outline rounded-lg">Otvori čet</button>
				</form>
			<?php elseif ( 'poslodavac' === $smena_role || ! is_user_logged_in() ) : ?>
				<a class="smena-btn rounded-lg" href="<?php echo esc_url( is_user_logged_in() ? smena_page_url( 'pretplata' ) : smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>">Pozovi na smenu · uz pretplatu</a>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php smena_ekran_kraj( 'radnik' ); ?>
</main>
<?php
get_footer();
