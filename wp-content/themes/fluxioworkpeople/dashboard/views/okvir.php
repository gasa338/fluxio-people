<?php
/**
 * Okvir kontrolne table: bočni meni (desktop) / fioka sleva (mobilni) + gornja traka + sadržaj ekrana.
 *
 * Promenljive: $sadrzaj (HTML ekrana).
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_uloga   = smena_current_role();
$smena_profil  = smena_current_profile_id();
$smena_tabovi  = smena_dash_tabovi( $smena_uloga );
$smena_aktivan = smena_dash_aktivni_tab( $smena_uloga );
$smena_neproc  = smena_broj_neprocitanih( $smena_profil, $smena_uloga );
$smena_pop     = smena_dash_popunjenost( $smena_profil, $smena_uloga );

// Bočni meni (isti u koloni na desktopu i u fioci na mobilnom):
//  1. ime + popunjenost profila (na vrhu), 2. sve stranice naloga (i sve iz „Brze veze“), pomoć, odjava,
//  3. „Obriši nalog“ – posebno, skroz na dnu.
ob_start();
?>
<div class="flex flex-col items-center gap-2 text-center">
	<span class="relative">
		<?php echo smena_avatar( $smena_profil, 'size-20 text-2xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="absolute right-1 bottom-1 size-3.5 rounded-full border-2 border-card bg-online" title="Na mreži"></span>
	</span>
	<a href="<?php echo esc_url( get_permalink( $smena_profil ) ); ?>" class="font-display text-lg font-semibold text-foreground no-underline hover:text-primary"><?php echo esc_html( get_the_title( $smena_profil ) ); ?></a>
	<span class="text-xs font-semibold text-muted-foreground"><?php echo 'poslodavac' === $smena_uloga ? 'Poslodavac' : esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_profil, 'zanimanje' ) ) ); ?></span>
</div>

<?php // Popunjenost profila – na vrhu, odmah ispod imena. ?>
<a href="<?php echo esc_url( smena_page_url( 'radnik' === $smena_uloga ? 'cv' : 'profil' ) ); ?>" class="mt-5 block rounded-2xl bg-secondary px-4 py-3 no-underline transition-colors hover:bg-secondary/70">
	<span class="block text-xs font-semibold text-muted-foreground"><?php echo 'radnik' === $smena_uloga ? 'Popunjenost profila i CV-a' : 'Popunjenost profila lokala'; ?></span>
	<span class="mt-1 flex items-center gap-3">
		<span class="block h-1.5 flex-1 overflow-hidden rounded-full bg-brand"><span class="block h-full rounded-full bg-highlight" style="width: <?php echo (int) $smena_pop; ?>%"></span></span>
		<span class="font-display text-lg font-bold text-foreground"><?php echo (int) $smena_pop; ?>%</span>
	</span>
	<?php if ( $smena_pop < 100 ) : ?>
		<span class="mt-2 block text-xs font-semibold text-primary">Dopuni profil →</span>
	<?php endif; ?>
</a>

<nav class="mt-5 flex flex-col gap-1" aria-label="Kontrolna tabla">
	<?php foreach ( $smena_tabovi as $smena_slug => $smena_tab ) : ?>
		<?php
		if ( 'obrisi-nalog' === $smena_slug ) {
			continue; // Prikazuje se posebno, skroz na dnu.
		}
		$smena_klase = 'smena-dash-link' . ( $smena_slug === $smena_aktivan ? ' is-active' : '' );
		?>
		<a href="<?php echo esc_url( smena_page_url( $smena_slug ) ); ?>" class="<?php echo esc_attr( $smena_klase ); ?>"<?php echo $smena_slug === $smena_aktivan ? ' aria-current="page"' : ''; ?>>
			<?php echo smena_icon( $smena_tab['ikona'], 'size-5 shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="flex-1"><?php echo esc_html( $smena_tab['naziv'] ); ?></span>
			<?php if ( 'poruke' === $smena_slug && $smena_neproc ) : ?>
				<span class="smena-badge"><?php echo (int) $smena_neproc; ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
	<?php do_action( 'smena_dash_meni_kraj' ); // Npr. „Pomoć i uputstva“ (pomoc/inc/prikaz.php). ?>
	<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="smena-dash-link text-muted-foreground"><?php echo smena_icon( 'logout', 'size-5 shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Odjavi se</a>
</nav>

<?php if ( isset( $smena_tabovi['obrisi-nalog'] ) ) : ?>
	<?php // Obriši nalog – izdvojeno na dnu, manje istaknuto (nije cilj da se nalog briše). ?>
	<div class="mt-auto pt-8"><div class="border-t border-border pt-4">
		<a href="<?php echo esc_url( smena_page_url( 'obrisi-nalog' ) ); ?>" class="smena-dash-link is-opasno text-sm<?php echo 'obrisi-nalog' === $smena_aktivan ? ' is-active' : ''; ?>"<?php echo 'obrisi-nalog' === $smena_aktivan ? ' aria-current="page"' : ''; ?>>
			<?php echo smena_icon( $smena_tabovi['obrisi-nalog']['ikona'], 'size-4 shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="flex-1"><?php echo esc_html( $smena_tabovi['obrisi-nalog']['naziv'] ); ?></span>
		</a>
	</div></div>
<?php endif; ?>
<?php
$smena_meni = ob_get_clean();
?>
<div class="smena-dash">
	<aside class="smena-dash-strana"><?php echo $smena_meni; // phpcs:ignore WordPress.Security.EscapeOutput ?></aside>

	<!-- Mobilni: isti meni u fioci sleva -->
	<div class="smena-fioka-pozadina lg:hidden" data-fioka-pozadina="dash-meni"></div>
	<aside id="dash-meni" class="smena-fioka flex flex-col lg:hidden" aria-label="Meni kontrolne table" data-fioka>
		<button type="button" class="smena-ikona-dugme absolute top-4 right-4" data-fioka-zatvori aria-label="Zatvori meni"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<div class="flex flex-1 flex-col pt-2"><?php echo $smena_meni; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	</aside>

	<div class="smena-dash-glavno">
		<!-- Mobilni: traka sa menijem naloga (na desktopu je meni u levoj koloni). Glavna navigacija je ista na svim stranicama (zaglavlje + donji meni). -->
		<div class="smena-dash-traka lg:hidden">
			<button type="button" class="inline-flex min-h-10 items-center gap-2 rounded-full bg-card px-4 text-sm font-bold text-foreground shadow-sm" data-fioka-otvori="dash-meni" aria-controls="dash-meni"><?php echo smena_icon( 'meni', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( isset( $smena_tabovi[ $smena_aktivan ] ) ? $smena_tabovi[ $smena_aktivan ]['naziv'] : 'Moj nalog' ); ?></button>
			<a href="<?php echo esc_url( smena_page_url( 'poruke' ) ); ?>" class="relative ml-auto grid size-10 place-items-center rounded-full bg-card text-foreground shadow-sm" aria-label="Poruke<?php echo $smena_neproc ? esc_attr( ', ' . $smena_neproc . ' nepročitanih' ) : ''; ?>">
				<?php echo smena_icon( 'zvono', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( $smena_neproc ) : ?><span class="absolute top-1.5 right-2 size-2.5 rounded-full bg-destructive ring-2 ring-card"></span><?php endif; ?>
			</a>
		</div>

		<div class="smena-dash-sadrzaj"><?php echo $sadrzaj; // phpcs:ignore WordPress.Security.EscapeOutput -- ekran je već escape-ovan. ?></div>
	</div>
</div>
