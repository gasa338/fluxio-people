<?php
/**
 * Kartica oglasa (po uzoru na "jobi" job card): logo lokala, oznaka vrste, naslov, naknada, termin, lokacija, "Prijavi se"
 * (radniku drugog zanimanja prigušeno "Nije za tebe" – smena_oglas_nije_za_mene() u inc/filteri.php).
 * Smena danas ili sutra je istaknuta (svetla limeta + oznaka "Hitno").
 *
 * @var int    $oglas_id
 * @var string $prikaz   'grid' (kartica) | 'lista' (red)
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/card-oglas', null, array( 'oglas_id' => …, 'prikaz' => … ) ).
$oglas_id = $args['oglas_id'] ?? null;
$prikaz   = $args['prikaz'] ?? null;

$smena_lista  = isset( $prikaz ) && 'lista' === $prikaz;
$smena_lokal  = (int) smena_meta( $oglas_id, 'poslodavac_id' );
$smena_broj   = (int) smena_meta( $smena_lokal, 'broj_ocena', 0 );
$smena_datum  = (string) smena_meta( $oglas_id, 'datum' );
$smena_hitno  = $smena_datum && $smena_datum <= gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +1 day' ) );
$smena_grad   = trim( explode( ',', (string) smena_meta( $oglas_id, 'grad' ) )[0] );
$smena_termin = smena_datum_kratko( $smena_datum ) . ' · ' . smena_vreme( smena_meta( $oglas_id, 'vreme_od' ), smena_meta( $oglas_id, 'vreme_do' ) );

ob_start();
if ( smena_vidi_detalje_oglasa() ) {
	echo '<strong class="font-bold text-foreground">' . esc_html( smena_rsd( smena_meta( $oglas_id, 'naknada', 0 ) ) ) . '</strong> <span class="text-muted-foreground">/ ' . esc_html( mb_strtolower( smena_label( smena_naknada_tipovi(), smena_meta( $oglas_id, 'naknada_tip', 'po-smeni' ) ) ) ) . '</span>';
} else {
	echo '<span class="inline-flex items-center gap-1 text-muted-foreground">' . smena_icon( 'lock', 'size-4' ) . ' Naknada posle prijave</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
}
$smena_naknada = ob_get_clean();

ob_start();
get_template_part( 'template-parts/vrsta-oznaka', null, array( 'oglas_id' => $oglas_id ) );
$smena_oznake = ob_get_clean() . ( $smena_hitno ? '<span class="smena-vrsta bg-highlight text-highlight-foreground">Hitno</span>' : '' );
// Jedna osoba za više poslova istovremeno (npr. šank i sala): "Šanker + Konobar".
if ( count( smena_oglas_zanimanja( $oglas_id ) ) > 1 ) {
	$smena_oznake .= '<span class="smena-vrsta bg-secondary text-secondary-foreground" title="Jedna osoba radi sve navedeno">' . esc_html( smena_oglas_zanimanja_tekst( $oglas_id ) ) . '</span>';
}
$smena_lokal_tekst = get_the_title( $smena_lokal ) . ( $smena_broj ? ' · ★ ' . number_format( (float) smena_meta( $smena_lokal, 'prosek' ), 1, ',', '' ) : '' );
?>
<?php if ( $smena_lista ) : ?>
	<article class="smena-kartica flex-row items-center gap-4 p-4 sm:p-5<?php echo $smena_hitno ? ' is-istaknuta' : ''; ?>">
		<?php echo smena_logo_html( $smena_lokal, 'size-12 text-sm sm:size-14' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="grid min-w-0 flex-1 gap-x-6 gap-y-1 md:grid-cols-[1.6fr_1fr_1fr] md:items-center">
			<div class="min-w-0">
				<div class="flex flex-wrap items-center gap-1.5"><?php echo $smena_oznake; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<a href="<?php echo esc_url( get_permalink( $oglas_id ) ); ?>" class="mt-1 block truncate font-display text-base font-semibold text-foreground no-underline after:absolute after:inset-0 hover:text-primary sm:text-lg"><?php echo esc_html( get_the_title( $oglas_id ) ); ?></a>
				<p class="truncate text-sm text-muted-foreground"><?php echo esc_html( $smena_lokal_tekst ); ?></p>
			</div>
			<p class="text-sm"><?php echo $smena_naknada; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<p class="text-sm text-muted-foreground"><?php echo esc_html( $smena_termin ); ?> <span class="font-semibold text-foreground md:block">· <?php echo esc_html( $smena_grad ); ?></span></p>
		</div>
		<div class="flex shrink-0 flex-col items-end gap-2 sm:flex-row sm:items-center">
			<?php echo smena_sacuvano_dugme( $oglas_id, 'relative z-10' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="<?php echo esc_attr( smena_oglas_dugme_klasa( $oglas_id ) ); ?> relative z-10 hidden sm:inline-flex"><?php echo esc_html( smena_oglas_dugme_tekst( $oglas_id ) ); ?></span>
		</div>
	</article>
<?php else : ?>
	<article class="smena-kartica gap-3 p-5 sm:p-6<?php echo $smena_hitno ? ' is-istaknuta' : ''; ?>">
		<div class="flex items-start justify-between gap-2">
			<?php echo smena_logo_html( $smena_lokal, 'size-12 text-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo smena_sacuvano_dugme( $oglas_id, 'relative z-10' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<div class="mt-2 flex flex-wrap items-center gap-1.5"><?php echo $smena_oznake; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<a href="<?php echo esc_url( get_permalink( $oglas_id ) ); ?>" class="line-clamp-2 font-display text-lg leading-snug font-semibold text-foreground no-underline after:absolute after:inset-0 hover:text-primary"><?php echo esc_html( get_the_title( $oglas_id ) ); ?></a>
		<p class="-mt-1 truncate text-sm text-muted-foreground"><?php echo esc_html( $smena_lokal_tekst ); ?></p>
		<p class="text-sm"><?php echo $smena_naknada; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		<p class="text-sm text-muted-foreground"><?php echo esc_html( $smena_termin ); ?></p>
		<div class="mt-auto flex items-center justify-between gap-2 pt-3">
			<span class="text-sm font-semibold text-foreground"><?php echo esc_html( $smena_grad ); ?></span>
			<span class="<?php echo esc_attr( smena_oglas_dugme_klasa( $oglas_id ) ); ?> relative z-10"><?php echo esc_html( smena_oglas_dugme_tekst( $oglas_id ) ); ?></span>
		</div>
	</article>
<?php endif; ?>
