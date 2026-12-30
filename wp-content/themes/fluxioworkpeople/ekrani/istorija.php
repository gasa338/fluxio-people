<?php
/**
 * ISTORIJA I PODACI (stranica /istorija/) – šta se kada desilo na nalogu (radnik i lokal) + preuzimanje podataka (CSV).
 * Događaje upisuje inc/istorija.php.
 *
 * Kratki kod [smena_istorija] – stranica /istorija/ ga ima u sadržaju (Stranice → Uredi), kao WooCommerce stranice.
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
	echo '<div class="smena-container py-10"><p class="smena-lead">Istorija je dostupna radnicima i lokalima.</p></div>';
else :

$smena_po_strani = 50;
$smena_strana    = isset( $_GET['str'] ) ? max( 1, absint( $_GET['str'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
$smena_dogadjaji = smena_istorija( $smena_profil, $smena_po_strani + 1, ( $smena_strana - 1 ) * $smena_po_strani );
$smena_jos       = count( $smena_dogadjaji ) > $smena_po_strani;
$smena_dogadjaji = array_slice( $smena_dogadjaji, 0, $smena_po_strani );

// Ikonica / boja po vrsti događaja.
$smena_vrsta = function ( $tip ) {
	if ( in_array( $tip, array( 'prijava_potvrdjena', 'prijava_zavrsena' ), true ) ) {
		return array( '✓', 'bg-primary text-primary-foreground' );
	}
	if ( in_array( $tip, array( 'prijava_otkazana', 'prijava_nedolazak', 'prijava_odbijena', 'prijava_povucena' ), true ) ) {
		return array( '✕', 'bg-warning text-warning-foreground' );
	}
	if ( in_array( $tip, array( 'cena' ), true ) ) {
		return array( 'RSD', 'bg-highlight text-highlight-foreground' );
	}
	if ( 0 === strpos( $tip, 'ocena' ) ) {
		return array( '★', 'bg-highlight text-highlight-foreground' );
	}
	if ( 'podsetnik' === $tip ) {
		return array( '🔔', 'bg-secondary text-secondary-foreground' );
	}
	if ( 'admin_izmena' === $tip ) { // Izmena administratora (aktivnosti/inc/upravljanje.php).
		return array( '!', 'bg-brand text-white' );
	}
	return array( '•', 'bg-secondary text-secondary-foreground' );
};
$smena_dan_naslov = function ( $datum ) {
	$danas = current_time( 'Y-m-d' );
	if ( $datum === $danas ) {
		return 'Danas';
	}
	if ( gmdate( 'Y-m-d', strtotime( $danas . ' -1 day' ) ) === $datum ) {
		return 'Juče';
	}
	return smena_datum_dugo( $datum );
};
?>
<div class="smena-container py-8 md:py-12">
	<div class="mx-auto flex max-w-3xl flex-col gap-6">
		<?php if ( 'radnik' === $smena_role ) : ?>
			<?php get_template_part( 'template-parts/tabs-smene', null, array( 'aktivan' => 'istorija' ) ); ?>
		<?php endif; ?>
		<div class="flex flex-wrap items-end justify-between gap-4">
			<div class="flex flex-col gap-2">
				<h1 class="smena-h1">Istorija i podaci</h1>
				<p class="smena-lead">Sve što se dešavalo na tvom nalogu: prijave, pozivi, prihvaćene smene i cene, otkazivanja, ocene i uplate – sa datumom i vremenom.</p>
			</div>
			<?php echo smena_form_open( 'smena_izvoz' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<button type="submit" class="smena-btn-outline smena-btn-sm w-auto">Preuzmi moje podatke (CSV)</button>
			</form>
		</div>

		<?php if ( ! $smena_dogadjaji ) : ?>
			<p class="smena-card p-6 text-muted-foreground">Još nema događaja. Kad pošalješ prijavu, dobiješ poziv ili prihvatiš smenu, to će se pojaviti ovde.</p>
		<?php else : ?>
			<ol class="flex flex-col gap-6">
				<?php
				$smena_tekuci = '';
				foreach ( $smena_dogadjaji as $smena_d ) :
					$smena_datum = substr( $smena_d['kreirano'], 0, 10 );
					if ( $smena_datum !== $smena_tekuci ) :
						if ( $smena_tekuci ) {
							echo '</ol></li>';
						}
						$smena_tekuci = $smena_datum;
						?>
						<li class="flex flex-col gap-3">
							<h2 class="smena-section-title"><?php echo esc_html( $smena_dan_naslov( $smena_datum ) ); ?></h2>
							<ol class="smena-card divide-y divide-border p-0">
					<?php endif; ?>
					<?php list( $smena_ikona, $smena_boja ) = $smena_vrsta( $smena_d['tip'] ); ?>
					<li class="flex items-start gap-3 p-4">
						<span class="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold <?php echo esc_attr( $smena_boja ); ?>" aria-hidden="true"><?php echo esc_html( $smena_ikona ); ?></span>
						<div class="min-w-0 flex-1">
							<p class="text-sm leading-6 text-foreground"><?php echo esc_html( $smena_d['tekst'] ); ?></p>
							<p class="text-xs text-muted-foreground"><?php echo esc_html( mysql2date( get_option( 'time_format' ), $smena_d['kreirano'] ) ); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
				</ol></li>
			</ol>
			<div class="flex justify-between gap-3">
				<?php if ( $smena_strana > 1 ) : ?>
					<a class="smena-pill" href="<?php echo esc_url( add_query_arg( 'str', $smena_strana - 1 ) ); ?>">← Novije</a>
				<?php endif; ?>
				<?php if ( $smena_jos ) : ?>
					<a class="smena-pill ml-auto" href="<?php echo esc_url( add_query_arg( 'str', $smena_strana + 1 ) ); ?>">Starije →</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>
