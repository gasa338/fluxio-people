<?php
/**
 * OGLAS – detalji jedne smene (single "oglas").
 *
 *  - levo: naslov, lokal, naknada (mobilni), kratko o lokalu, termin i adresa, opis, dužnosti, šta poneti;
 *  - desno: naknada (desktop) i akcije po ulozi:
 *      vlasnik oglasa → prijave, slobodni radnici, izmena;
 *      radnik drugog zanimanja → "Ovaj oglas nije za tebe" (inc/filteri.php);
 *      radnik → prijava / tvoja prijava + čet;
 *      gost → registracija / prijava;
 *  - deljenje oglasa.
 *
 * Zajednički delovi: template-parts/cena-istaknuta.php, template-parts/podeli.php.
 * Google for Jobs (JobPosting) i noindex isteklih oglasa: inc/pretrazivaci.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

$smena_id       = get_queried_object_id();
$smena_lokal    = (int) smena_meta( $smena_id, 'poslodavac_id' );
$smena_role     = smena_current_role();
$smena_profil   = smena_current_profile_id();
$smena_detalji  = smena_vidi_detalje_oglasa();
$smena_vlasnik  = 'poslodavac' === $smena_role && $smena_profil === $smena_lokal;
$smena_broj     = max( 1, (int) smena_meta( $smena_id, 'broj_radnika', 1 ) );
$smena_dogadjaj = smena_meta( $smena_id, 'dogadjaj' );

$smena_moja_prijava = 0;
if ( 'radnik' === $smena_role && $smena_profil ) {
	$smena_ids          = smena_get_prijave( array( 'oglas_id' => $smena_id, 'radnik_id' => $smena_profil ) );
	$smena_moja_prijava = $smena_ids ? (int) $smena_ids[0] : 0;
}

// Oglas traži drugo zanimanje od onog u profilu radnika → "Ovaj oglas nije za tebe" umesto prijave.
$smena_nije_za_mene = smena_oglas_nije_za_mene( $smena_id );

$smena_redovi = array(
	// Jedna osoba može raditi više poslova istovremeno (npr. šank i sala).
	'Posao'                  => ( count( smena_oglas_zanimanja( $smena_id ) ) > 1 ? 'Jedna osoba: ' : '' ) . smena_oglas_zanimanja_tekst( $smena_id ),
	'Termin'                 => smena_datum_dugo( smena_meta( $smena_id, 'datum' ) ) . ( smena_meta( $smena_id, 'trajanje' ) ? ' · ' . smena_meta( $smena_id, 'trajanje' ) : '' ),
	'Radno vreme i trajanje' => trim( smena_vreme( smena_meta( $smena_id, 'vreme_od' ), smena_meta( $smena_id, 'vreme_do' ) ) . ' · ' . mb_strtolower( smena_label( smena_vrste_angazovanja(), smena_meta( $smena_id, 'vrsta' ) ) ), ' ·' ),
	'Adresa'                 => $smena_detalji ? smena_meta( $smena_id, 'adresa' ) . ', ' . smena_meta( $smena_id, 'grad' ) : smena_meta( $smena_id, 'grad' ) . ' · tačna adresa posle prijave',
	'Događaj'                => trim( $smena_dogadjaj . ( smena_meta( $smena_id, 'zive_svirke' ) ? ' · živa svirka' : ' · bez žive muzike' ), ' ·' ),
);
$smena_redovi = array_filter( $smena_redovi, fn( $v ) => '' !== trim( $v, ' ·' ) );

// Kratko o lokalu.
$smena_lokal_ocena  = (int) smena_meta( $smena_lokal, 'broj_ocena', 0 );
$smena_lokal_podaci = array_filter(
	array(
		'Kuhinja'     => smena_meta( $smena_lokal, 'tip_kuhinje' ),
		'Šank i pića' => smena_meta( $smena_lokal, 'tip_sanka' ),
		'Događaji'    => smena_meta( $smena_lokal, 'dogadjaji' ),
		'Pouzdanost'  => smena_pouzdanost_text( $smena_lokal ),
	)
);
$smena_lokal_opis = wp_strip_all_tags( get_post_field( 'post_content', $smena_lokal ) );
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<div class="smena-container py-8 md:py-12">
	<a href="<?php echo esc_url( smena_page_url( 'berza-poslova' ) ); ?>" class="smena-link inline-flex items-center gap-1 mb-4"><?php echo smena_icon( 'back', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Berza poslova</a>

	<div class="lg:grid lg:grid-cols-[1fr_380px] lg:gap-12">
		<div class="flex min-w-0 flex-col gap-6">
			<div class="flex flex-col gap-2">
				<p class="smena-kicker">
					<?php echo esc_html( implode( ' · ', array_filter( array( smena_label( smena_vrste_angazovanja(), smena_meta( $smena_id, 'vrsta' ) ), $smena_broj . ' ' . smena_plural( $smena_broj, 'radnik', 'radnika', 'radnika' ) ) ) ) ); ?>
					<?php if ( 'draft' === get_post_status( $smena_id ) ) : ?> · nacrt<?php endif; ?>
				</p>
				<h1 class="smena-h1"><?php echo esc_html( get_the_title( $smena_id ) ); ?></h1>
				<p class="text-base font-medium text-gray-800"><?php echo esc_html( get_the_title( $smena_lokal ) ); ?> · <?php echo esc_html( smena_meta( $smena_id, 'grad' ) ); ?></p>
				<?php // Naknada istaknuta na mobilnom odmah ispod naslova (na desktopu je u bočnoj koloni). ?>
				<?php get_template_part( 'template-parts/cena-istaknuta', null, array( 'oglas_id' => $smena_id, 'pristup' => $smena_detalji, 'klasa' => 'lg:hidden' ) ); ?>
				<p class="text-sm font-medium text-teal-900"><?php echo esc_html( smena_ocena_text( $smena_lokal ) ); ?> ocene radnika</p>
				<?php $smena_slobodno = smena_oglas_slobodna_mesta( $smena_id ); ?>
				<p class="inline-flex self-start rounded-xl px-2 py-1 text-sm font-medium <?php echo $smena_slobodno ? 'bg-lime-200 text-teal-900' : 'bg-orange-50 text-amber-800'; ?>">
					<?php echo $smena_slobodno ? esc_html( 'Traži se još ' . $smena_slobodno . ' od ' . $smena_broj ) : 'Sva mesta su popunjena'; ?>
				</p>
			</div>

			<?php // Kratko o lokalu – da radnik brzo vidi s kim radi (podaci sa profila lokala; ceo profil je na linku). ?>
			<section class="smena-card flex flex-col gap-3 p-5 sm:p-6" aria-label="O lokalu">
				<div class="flex items-center gap-3">
					<?php echo smena_avatar( $smena_lokal, 'size-14 text-lg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="min-w-0">
						<p class="smena-kicker">O lokalu</p>
						<p class="truncate text-lg font-medium text-gray-800"><?php echo esc_html( get_the_title( $smena_lokal ) ); ?></p>
						<p class="text-sm text-grey-46">
							<?php echo esc_html( smena_label( smena_tipovi_lokala(), smena_meta( $smena_lokal, 'tip_lokala' ) ) ); ?>
							<?php echo smena_meta( $smena_lokal, 'grad' ) ? ' · ' . esc_html( smena_meta( $smena_lokal, 'grad' ) ) : ''; ?>
						</p>
					</div>
					<div class="ml-auto flex shrink-0 items-center gap-1 rounded-xl bg-lime-200 px-2 py-1 text-sm font-medium text-teal-900">
						<?php echo smena_icon( 'star', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php echo $smena_lokal_ocena ? esc_html( number_format( (float) smena_meta( $smena_lokal, 'prosek' ), 1, ',', '' ) . ' (' . $smena_lokal_ocena . ')' ) : 'Nov'; ?>
					</div>
				</div>

				<?php if ( $smena_lokal_podaci ) : ?>
					<dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
						<?php foreach ( $smena_lokal_podaci as $smena_lokal_dt => $smena_lokal_dd ) : ?>
							<dt class="text-grey-46"><?php echo esc_html( $smena_lokal_dt ); ?></dt>
							<dd class="font-medium text-gray-800"><?php echo esc_html( $smena_lokal_dd ); ?></dd>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>

				<?php if ( $smena_lokal_opis ) : ?>
					<p class="line-clamp-2 text-sm text-grey-46"><?php echo esc_html( $smena_lokal_opis ); ?></p>
				<?php endif; ?>

				<div class="flex flex-wrap items-center justify-between gap-3">
					<a class="smena-link" href="<?php echo esc_url( get_permalink( $smena_lokal ) ); ?>">Ceo profil lokala i sve ocene →</a>
					<?php echo smena_prati_dugme( $smena_lokal ); // phpcs:ignore WordPress.Security.EscapeOutput -- Praćenje lokala (dashboard/inc/pracenje.php). ?>
				</div>
			</section>

			<div class="smena-card divide-y divide-grey-90 p-0">
				<?php foreach ( $smena_redovi as $smena_label => $smena_value ) : ?>
					<div class="flex flex-col gap-1 p-4">
						<span class="text-sm text-grey-46"><?php echo esc_html( $smena_label ); ?></span>
						<span class="text-base text-gray-800"><?php echo esc_html( $smena_value ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>

			<?php
			$smena_sekcije = array(
				'Šta ćeš raditi'   => get_post_field( 'post_content', $smena_id ),
				'Šta je potrebno'  => smena_meta( $smena_id, 'vestine' ),
				'Šta obezbeđujemo' => smena_meta( $smena_id, 'dodatni_uslovi' ),
			);
			foreach ( $smena_sekcije as $smena_naslov => $smena_tekst ) :
				if ( ! trim( wp_strip_all_tags( $smena_tekst ) ) ) {
					continue;
				}
				?>
				<section class="flex flex-col gap-2">
					<h2 class="text-base font-medium text-gray-800"><?php echo esc_html( $smena_naslov ); ?></h2>
					<p class="text-base leading-6 text-grey-46"><?php echo nl2br( esc_html( wp_strip_all_tags( $smena_tekst ) ) ); ?></p>
				</section>
			<?php endforeach; ?>

			<?php // Liste sa oglasa: dužnosti u smeni i šta poneti (polja tipa "lista", šabloni lokala – dashboard/inc/sabloni.php). ?>
			<?php foreach ( array( 'duznosti' => 'Dužnosti u smeni', 'poneti' => 'Šta da poneseš' ) as $smena_k => $smena_naslov ) : ?>
				<?php $smena_stavke = smena_field_value( $smena_id, $smena_k, array( 'type' => 'lista' ) ); ?>
				<?php if ( $smena_stavke ) : ?>
					<section class="flex flex-col gap-2">
						<h2 class="text-base font-medium text-gray-800"><?php echo esc_html( $smena_naslov ); ?></h2>
						<ul class="smena-cekliste">
							<?php foreach ( $smena_stavke as $smena_st ) : ?>
								<li><?php echo smena_icon( 'check', 'size-4 shrink-0 text-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $smena_st ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<aside class="mt-6 flex flex-col gap-4 lg:mt-0 lg:sticky lg:top-24 lg:self-start">
			<?php get_template_part( 'template-parts/cena-istaknuta', null, array( 'oglas_id' => $smena_id, 'pristup' => $smena_detalji, 'klasa' => 'hidden lg:flex' ) ); ?>

			<?php if ( $smena_vlasnik ) : ?>
				<a class="smena-btn" href="<?php echo esc_url( smena_page_url( 'moje-smene', array( 'oglas_id' => $smena_id ) ) ); ?>">Prijave za ovu smenu (<?php echo (int) count( smena_get_prijave( array( 'oglas_id' => $smena_id ) ) ); ?>)</a>
				<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'berza-radnika', array( 'zanimanje' => smena_oglas_zanimanja( $smena_id ), 'datum' => array( smena_meta( $smena_id, 'datum' ) ) ) ) ); ?>">Pronađi slobodne radnike za ovu smenu</a>
				<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'objavi-smenu', array( 'oglas_id' => $smena_id ) ) ); ?>">Izmeni oglas</a>

			<?php elseif ( 'radnik' === $smena_role && $smena_nije_za_mene && ! $smena_moja_prijava ) : ?>
				<?php // Oglas traži drugo zanimanje (npr. kuvar gleda oglas za šankera): bez prijave i četa – inc/filteri.php. ?>
				<div class="smena-nije-za-tebe" role="note">
					<p class="smena-kicker">Ovaj oglas nije za tebe</p>
					<p class="font-medium text-foreground">Lokal traži: <?php echo esc_html( $smena_nije_za_mene['trazi'] ); ?>.</p>
					<p class="text-sm text-muted-foreground">
						<?php if ( $smena_nije_za_mene['ima'] ) : ?>
							U profilu si upisan kao: <strong class="text-foreground"><?php echo esc_html( $smena_nije_za_mene['ima'] ); ?></strong>. Na ovaj oglas mogu da se prijave samo radnici traženog zanimanja.
						<?php else : ?>
							U profilu još nemaš upisano zanimanje. Upiši ga da bi se prijavljivao na oglase.
						<?php endif; ?>
					</p>
					<?php if ( $smena_nije_za_mene['ima_lista'] ) : ?>
						<a class="smena-btn" href="<?php echo esc_url( smena_page_url( 'berza-poslova', array( 'zanimanje' => $smena_nije_za_mene['ima_lista'] ) ) ); ?>">Pogledaj oglase za: <?php echo esc_html( $smena_nije_za_mene['ima'] ); ?></a>
					<?php endif; ?>
					<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>">Radiš i ovaj posao? Dodaj zanimanje u profil</a>
				</div>

			<?php elseif ( 'radnik' === $smena_role ) : ?>
				<?php if ( $smena_moja_prijava ) : ?>
					<div class="smena-card p-5 sm:p-6">
						<p class="smena-kicker">Tvoja prijava</p>
						<p class="mt-1 font-medium"><?php echo esc_html( smena_label( smena_prijava_statusi(), smena_meta( $smena_moja_prijava, 'status' ) ) ); ?></p>
						<a class="smena-link mt-2 inline-block" href="<?php echo esc_url( smena_page_url( 'moje-smene' ) ); ?>">Otvori moje smene →</a>
					</div>
				<?php else : ?>
					<p class="smena-muted">Prijava je bez obaveze. Uslove dogovarate kroz čet; smena važi tek kada je oboje potvrdite.</p>
					<?php echo smena_form_open( 'smena_prijava', 'class="flex flex-col gap-3"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<input type="hidden" name="oglas_id" value="<?php echo (int) $smena_id; ?>">
						<?php echo smena_pomoc_link( 'prijava-na-oglas', 'Kako funkcioniše prijava?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
						<label class="smena-label" for="smena-poruka">Kratka poruka poslodavcu · opciono</label>
						<textarea id="smena-poruka" name="poruka" rows="3" class="smena-input" placeholder="Slobodan sam u tom terminu i imam iskustva…"></textarea>
						<button type="submit" class="smena-btn">Prijavi se za smenu</button>
					</form>
				<?php endif; ?>
				<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'poruke', array( 'sa' => $smena_lokal, 'oglas_id' => $smena_id ) ) ); ?>">Otvori čet o ovoj smeni</a>
				<p class="smena-muted text-center">U četu možeš da pitaš, predložiš drugu cenu i prihvatiš smenu.</p>
				<p class="smena-muted text-center">Ne odgovara ti ponuda? Preskoči je bez penala.</p>

			<?php elseif ( ! is_user_logged_in() ) : ?>
				<a class="smena-btn" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'radnik' ) ) ); ?>">Napravi besplatan profil i prijavi se</a>
				<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'prijava' ) ); ?>">Već imam nalog</a>
			<?php endif; ?>
			<?php // Deljenje oglasa (WhatsApp, Viber, Facebook… ili meni telefona). ?>
			<?php get_template_part( 'template-parts/podeli', null, array( 'url' => get_permalink( $smena_id ), 'naslov' => get_the_title( $smena_id ), 'tekst' => get_the_title( $smena_id ) . ' – ' . get_the_title( $smena_lokal ) . ', ' . smena_datum_kratko( smena_meta( $smena_id, 'datum' ) ) ) ); ?>
		</aside>
	</div>
</div>
<?php smena_ekran_kraj( 'oglas' ); ?>
</main>
<?php
get_footer();
