<?php
/**
 * PROFIL LOKALA (single "poslodavac") – isti raspored kao profil radnika ("Candidate Profile" iz dizajna).
 *
 *  Glavna kolona: Pregled (opis, "Prikaži još" na mobilnom) · Trenutni oglasi (LISTA) · Ocene radnika (SLAJDER).
 *  Bočno: panel sa logom i podacima lokala + poruka lokalu / uređivanje.
 *
 * Zajednički delovi: template-parts/profil-hero.php, podeli.php, card-oglas.php, ocene-lista.php.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();

$smena_id = get_queried_object_id();

$smena_vlasnik = smena_current_profile_id() === $smena_id;
$smena_kuhinja = (string) smena_meta( $smena_id, 'tip_kuhinje' );
$smena_oglasi  = array_values(
	array_filter(
		smena_oglasi_poslodavca( $smena_id, 'publish' ),
		fn( $o ) => smena_meta( $o->ID, 'datum' ) >= current_time( 'Y-m-d' ) && ! smena_meta( $o->ID, 'popunjen' )
	)
);
usort( $smena_oglasi, fn( $a, $b ) => strcmp( (string) smena_meta( $a->ID, 'datum' ), (string) smena_meta( $b->ID, 'datum' ) ) ); // Najbliži termin prvi.
$smena_opis   = wp_strip_all_tags( (string) get_post_field( 'post_content', $smena_id ) );
$smena_adresa = is_user_logged_in() ? trim( smena_meta( $smena_id, 'adresa' ) . ', ' . smena_meta( $smena_id, 'grad' ), ', ' ) : (string) smena_meta( $smena_id, 'grad' );

$smena_redovi = array_filter(
	array(
		'Tip lokala'       => smena_label( smena_tipovi_lokala(), smena_meta( $smena_id, 'tip_lokala' ) ),
		'Kuhinja'          => $smena_kuhinja,
		'Lokacija'         => $smena_adresa . ( is_user_logged_in() ? '' : ' · tačna adresa posle prijave' ),
		'Aktivnih oglasa'  => (string) count( $smena_oglasi ),
		'Pouzdanost'       => smena_pouzdanost_text( $smena_id ) . ( smena_meta( $smena_id, 'potvrdjen' ) ? ' · potvrđen poslodavac' : '' ),
		'Događaji'         => (string) smena_meta( $smena_id, 'dogadjaji' ),
	)
);
?>
<main id="sadrzaj" class="smena-main">
<?php smena_ekran_pocetak(); ?>
<?php get_template_part( 'template-parts/profil-hero', null, array( 'naslov' => 'Profil lokala', 'mrvice' => array( array( 'Početna', home_url( '/' ) ), array( 'Lokali', smena_page_url( 'lokali' ) ), array( get_the_title( $smena_id ) ) ) ) ); ?>
<div class="smena-container py-10 md:py-16">
	<div class="grid gap-10 lg:grid-cols-[1fr_360px] lg:gap-12">

		<aside class="smena-profil-panel lg:col-start-2 lg:row-start-1" aria-label="Podaci o lokalu">
			<div class="flex flex-col items-center text-center">
				<?php echo smena_logo_html( $smena_id, 'size-24 text-3xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<h1 class="mt-3 font-display text-2xl font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_id ) ); ?></h1>
				<p class="text-sm text-muted-foreground"><?php echo esc_html( smena_ocena_text( $smena_id, true ) ); ?></p>
				<?php if ( $smena_oglasi ) : ?>
					<span class="smena-uzivo mt-2"><?php echo (int) count( $smena_oglasi ); ?> <?php echo esc_html( smena_plural( count( $smena_oglasi ), 'aktivan oglas', 'aktivna oglasa', 'aktivnih oglasa' ) ); ?></span>
				<?php endif; ?>
			</div>
			<dl class="mt-4">
				<?php foreach ( $smena_redovi as $smena_n => $smena_v ) : ?>
					<div class="smena-profil-red"><dt><?php echo esc_html( $smena_n ); ?>:</dt><dd><?php echo esc_html( $smena_v ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<?php if ( is_user_logged_in() && smena_meta( $smena_id, 'adresa' ) ) : ?>
				<a class="smena-link mt-2 inline-block" href="<?php echo esc_url( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $smena_adresa ) ); ?>" target="_blank" rel="noopener">Otvori u mapama ↗</a>
			<?php endif; ?>

			<div class="mt-4 grid gap-2">
				<?php if ( $smena_vlasnik ) : ?>
					<a class="smena-btn rounded-lg" href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>">Uredi profil lokala</a>
					<a class="smena-btn-outline rounded-lg" href="<?php echo esc_url( smena_page_url( 'objavi-smenu' ) ); ?>">Objavi oglas</a>
				<?php elseif ( 'radnik' === smena_current_role() ) : ?>
					<a class="smena-btn rounded-lg" href="<?php echo esc_url( smena_page_url( 'poruke', array( 'sa' => $smena_id ) ) ); ?>">Pošalji poruku lokalu</a>
				<?php elseif ( ! is_user_logged_in() ) : ?>
					<a class="smena-btn rounded-lg" href="<?php echo esc_url( smena_page_url( 'registracija', array( 'uloga' => 'radnik' ) ) ); ?>">Napravi profil i prijavi se</a>
				<?php endif; ?>
				<?php // Praćenje lokala: radnik dobija imejl kad lokal objavi nov oglas (dashboard/inc/pracenje.php). ?>
				<?php echo smena_prati_dugme( $smena_id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php $smena_pratilaca = smena_pratioci( $smena_id, true ); ?>
				<?php if ( $smena_pratilaca ) : ?>
					<p class="text-center text-xs text-muted-foreground"><?php echo esc_html( $smena_vlasnik ? 'Tvoj lokal prati ' : 'Lokal prati ' ); ?><strong class="text-foreground"><?php echo (int) $smena_pratilaca; ?></strong> <?php echo esc_html( smena_plural( $smena_pratilaca, 'radnik', 'radnika', 'radnika' ) ); ?></p>
				<?php endif; ?>
				<?php get_template_part( 'template-parts/podeli', null, array( 'url' => get_permalink( $smena_id ), 'naslov' => get_the_title( $smena_id ), 'tekst' => get_the_title( $smena_id ) . ' traži ljude na Tezgarenju' ) ); ?>
			</div>
		</aside>

		<div class="flex min-w-0 flex-col gap-12 lg:col-start-1 lg:row-span-2 lg:row-start-1">
			<?php if ( $smena_opis ) : ?>
				<section class="smena-okvir">
					<h2 class="smena-okvir-naslov">Pregled</h2>
					<div class="smena-skrati text-base leading-7 text-muted-foreground" data-skrati><?php echo nl2br( esc_html( $smena_opis ) ); ?></div>
					<button type="button" class="smena-link mt-2" data-skrati-dugme aria-expanded="false" hidden>Prikaži još</button>
				</section>
			<?php endif; ?>

			<section class="flex min-w-0 flex-col gap-4">
				<div class="flex items-end justify-between gap-3">
					<h2 class="font-display text-2xl font-semibold">Trenutni oglasi</h2>
					<?php if ( $smena_oglasi ) : ?><span class="text-sm text-muted-foreground"><?php echo (int) count( $smena_oglasi ); ?> otvoreno</span><?php endif; ?>
				</div>
				<?php if ( $smena_oglasi ) : ?>
					<div class="flex flex-col gap-3">
						<?php foreach ( $smena_oglasi as $smena_o ) : ?>
							<?php get_template_part( 'template-parts/card-oglas', null, array( 'oglas_id' => $smena_o->ID, 'prikaz' => 'lista' ) ); ?>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="rounded-2xl bg-secondary p-6 text-center text-muted-foreground">Trenutno nema otvorenih oglasa.</p>
				<?php endif; ?>
			</section>

			<section class="flex min-w-0 flex-col gap-3">
				<h2 class="font-display text-2xl font-semibold">Šta kažu radnici</h2>
				<?php get_template_part( 'template-parts/ocene-lista', null, array( 'profile_id' => $smena_id, 'limit' => 10, 'slajder' => true ) ); ?>
				<p class="smena-muted">Potvrđena otkazivanja prikazuju se u pouzdanosti. Ocene se ne uređuju na profilu.</p>
			</section>
		</div>
	</div>
</div>
<?php smena_ekran_kraj( 'poslodavac' ); ?>
</main>
<?php
get_footer();
