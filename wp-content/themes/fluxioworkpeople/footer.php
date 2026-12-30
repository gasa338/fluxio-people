<?php
/**
 * PODNOŽJE SAJTA – učitava ga svaki šablon sa get_footer().
 *
 *  - poziv na akciju + kolone linkova + pravne informacije + donja traka (po uzoru na "jobi"),
 *    meni podnožja: Izgled → Meniji → "Podnožje" (kolona "Informacije");
 *    u kontrolnoj tabli podnožje se ne prikazuje (samo razmak za donju navigaciju),
 *  - donja navigacija na mobilnom, po ulozi (smena_nav_items() u inc/ui.php):
 *    aktivna stavka = tamna pilula sa ikonicom u boji limete; poslodavac ima istaknuto dugme "Objavi" u sredini,
 *  - zatvara <div class="smena-sajt"> iz header.php + wp_footer().
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_u_tabli = function_exists( 'smena_dash_aktivna' ) && smena_dash_aktivna();
$smena_futer = smena_meni_stavke( 'smena_futer' );
$smena_role  = smena_current_role();
$smena_kol   = array(
	'Usluge'    => array(
		array( 'Berza poslova', smena_page_url( 'berza-poslova' ) ),
		array( 'Berza radnika', smena_page_url( 'berza-radnika' ) ),
		array( 'Lokali', smena_page_url( 'lokali' ) ),
		array( 'Pretplata', smena_page_url( 'pretplata' ) ),
	),
	'Nalog'     => $smena_role
		? array(
			array( 'Kontrolna tabla', smena_page_url( 'kontrolna-tabla' ) ),
			array( 'Poruke', smena_page_url( 'poruke' ) ),
			array( 'Podešavanja naloga', smena_page_url( 'podesavanja' ) ),
			array( 'Odjavi se', wp_logout_url( home_url( '/' ) ) ),
		)
		: array(
			array( 'Napravi nalog', smena_page_url( 'registracija' ) ),
			array( 'Prijava', smena_page_url( 'prijava' ) ),
			array( 'Pravila i ocene', smena_page_url( 'ocene' ) ),
		),
);
$smena_kol = apply_filters( 'smena_futer_kolone', $smena_kol ); // Npr. modul pomoc/ dodaje „Pomoć i uputstva“.
if ( $smena_futer ) {
	$smena_kol = array( 'Informacije' => array_map( fn( $s ) => array( $s['naslov'], $s['url'] ), $smena_futer ) ) + $smena_kol;
}

// Donja navigacija (mobilni).
$smena_active = smena_nav_active();
$smena_unread = ( $smena_role && smena_current_profile_id() ) ? smena_broj_neprocitanih( smena_current_profile_id(), $smena_role ) : 0;
$smena_items  = smena_nav_items();
?>
<footer class="smena-site-footer">
<?php if ( ! $smena_u_tabli ) : ?>
<div class="smena-container">
	<!-- Poziv na akciju -->
	<div class="mt-20 flex flex-col gap-6 border-y border-border py-12 md:flex-row md:items-center md:justify-between md:py-16">
		<div>
			<p class="smena-cta-title">Sve smene na jednom mestu.</p>
			<p class="mt-2 text-lg text-muted-foreground">Napravi nalog i nađi posao ili radnike – još danas.</p>
		</div>
		<div class="flex flex-wrap gap-3">
			<a href="<?php echo esc_url( smena_page_url( 'berza-poslova' ) ); ?>" class="inline-flex min-h-12 items-center rounded-lg border-2 border-brand px-6 text-sm font-bold text-brand no-underline hover:bg-secondary">Tražiš posao?</a>
			<a href="<?php echo esc_url( $smena_role ? smena_page_url( 'objavi-smenu' ) : smena_page_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ); ?>" class="inline-flex min-h-12 items-center rounded-lg bg-highlight px-6 text-sm font-bold text-highlight-foreground no-underline hover:bg-highlight-hover">Objavi oglas</a>
		</div>
	</div>

	<div class="grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_1fr]">
		<div class="flex flex-col gap-3">
			<?php echo smena_sajt_logo_html( 'podnozje', 'self-start text-foreground' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Logo: Izgled → Prilagodi → Identitet sajta (inc/logo.php). ?>
			<p class="max-w-xs text-sm leading-7 text-muted-foreground">Posao u ugostiteljstvu, smenu po smenu. Konobari, kuvari, šankeri i baristi – za lokale u celoj Srbiji.</p>
		</div>
		<?php foreach ( $smena_kol as $smena_naslov => $smena_linkovi ) : ?>
			<nav class="flex flex-col gap-3" aria-label="<?php echo esc_attr( $smena_naslov ); ?>">
				<p class="font-display text-lg font-semibold text-foreground"><?php echo esc_html( $smena_naslov ); ?></p>
				<?php foreach ( $smena_linkovi as $smena_l ) : ?>
					<a class="text-sm text-muted-foreground no-underline hover:text-primary" href="<?php echo esc_url( $smena_l[1] ); ?>"><?php echo esc_html( $smena_l[0] ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endforeach; ?>
	</div>

	<?php // Zakonske stranice (modul pravno/): uslovi, privatnost, kolačići, uslovi plaćanja, podaci o firmi. ?>
	<?php $smena_pravno = function_exists( 'smena_pravni_linkovi' ) ? smena_pravni_linkovi() : array(); ?>
	<?php if ( $smena_pravno ) : ?>
		<nav class="flex flex-wrap gap-x-5 gap-y-2 border-t border-border py-5 text-sm" aria-label="Pravne informacije">
			<?php foreach ( $smena_pravno as $smena_l ) : ?>
				<a class="text-muted-foreground no-underline hover:text-primary" href="<?php echo esc_url( $smena_l[1] ); ?>"><?php echo esc_html( $smena_l[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<div class="flex flex-col gap-2 border-t border-border py-6 text-sm md:flex-row md:items-center md:justify-between">
		<p class="font-semibold text-foreground"><?php echo esc_html( SMENA_NAZIV ); ?> · posao u ugostiteljstvu</p>
		<p class="text-muted-foreground">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( SMENA_NAZIV ); ?>. Realizacija: <strong class="font-semibold text-foreground"><?php echo esc_html( SMENA_FIRMA ); ?></strong>. Sva prava zadržana.</p>
	</div>
</div>
<div class="h-24 lg:hidden" aria-hidden="true"></div>
<?php endif; ?>

<!-- Donja navigacija aplikacije (samo mobilni) -->
<nav class="smena-dole" aria-label="Navigacija aplikacije">
	<ul class="grid items-end" style="grid-template-columns: repeat(<?php echo count( $smena_items ); ?>, minmax(0, 1fr));">
		<?php foreach ( $smena_items as $smena_key => $smena_item ) : ?>
			<?php $smena_akt = $smena_key === $smena_active; ?>
			<li>
				<a href="<?php echo esc_url( $smena_item['url'] ); ?>" class="smena-dole-link<?php echo $smena_akt ? ' is-active' : ''; ?>"<?php echo $smena_akt ? ' aria-current="page"' : ''; ?>>
					<?php if ( ! empty( $smena_item['istaknuto'] ) ) : ?>
						<span class="smena-dole-plus"><?php echo smena_icon( $smena_item['ikona'], 'size-6 stroke-[2.4]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php else : ?>
						<span class="smena-dole-ikona"><?php echo smena_icon( $smena_item['ikona'], 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span><?php echo esc_html( $smena_item['label'] ); ?></span>
					<?php if ( 'poruke' === $smena_key && $smena_unread ) : ?>
						<span class="smena-badge absolute top-0.5 left-1/2 ml-2"><?php echo (int) $smena_unread; ?></span>
					<?php endif; ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
</footer>
</div><!-- .smena-sajt -->

<?php wp_footer(); ?>
</body>
</html>
