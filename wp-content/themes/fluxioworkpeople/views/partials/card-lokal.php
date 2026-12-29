<?php
/**
 * Kartica lokala (po uzoru na "jobi" company card) + broj trenutno aktivnih oglasa
 * (zelena oznaka sa pulsirajućom tačkom) i najveća ponuđena naknada.
 * Zeleni ugao = najbolje ocenjen lokal (prosek ≥ 4,5 i bar 3 ocene).
 *
 * @var int    $lokal_id
 * @var int    $oglasa   broj aktivnih oglasa
 * @var array  $detalji  [ 'prvi' => najraniji termin, 'naknada' => najveća naknada ] (opciono)
 * @var string $prikaz   'grid' | 'lista'
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_lista = isset( $prikaz ) && 'lista' === $prikaz;
$smena_broj  = (int) smena_meta( $lokal_id, 'broj_ocena', 0 );
$smena_pros  = (float) smena_meta( $lokal_id, 'prosek', 0 );
$smena_top   = $smena_broj >= 3 && $smena_pros >= 4.5;
$smena_link  = get_permalink( $lokal_id );
$smena_info  = implode( ' · ', array_filter( array( smena_label( smena_tipovi_lokala(), smena_meta( $lokal_id, 'tip_lokala' ) ), trim( explode( ',', (string) smena_meta( $lokal_id, 'grad' ) )[0] ) ) ) );
$smena_ocena = $smena_broj ? '★ ' . number_format( $smena_pros, 1, ',', '' ) . ' · ' . $smena_broj . ' ' . smena_plural( $smena_broj, 'ocena', 'ocene', 'ocena' ) : 'Nov lokal';
$smena_max   = ! empty( $detalji['naknada'] ) && smena_vidi_detalje_oglasa() ? 'do ' . smena_rsd( $detalji['naknada'] ) : '';
$smena_uziv  = $oglasa ? '<span class="smena-uzivo">' . (int) $oglasa . ' ' . esc_html( smena_plural( (int) $oglasa, 'aktivan oglas', 'aktivna oglasa', 'aktivnih oglasa' ) ) . '</span>' : '<span class="text-xs text-muted-foreground">Trenutno bez oglasa</span>';
?>
<?php if ( $smena_lista ) : ?>
	<article class="smena-kartica flex-row items-center gap-4 p-4 sm:p-5">
		<?php if ( $smena_top ) : ?><span class="smena-ugao" title="Najbolje ocenjen"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
		<?php echo smena_logo_html( $lokal_id, 'size-14 text-xl sm:size-16' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="grid min-w-0 flex-1 gap-x-6 gap-y-1 md:grid-cols-[1.4fr_1fr_auto] md:items-center">
			<div class="min-w-0">
				<a href="<?php echo esc_url( $smena_link ); ?>" class="block truncate font-display text-base font-semibold text-foreground no-underline after:absolute after:inset-0 hover:text-primary sm:text-lg"><?php echo esc_html( get_the_title( $lokal_id ) ); ?></a>
				<p class="truncate text-sm text-muted-foreground"><?php echo esc_html( $smena_info . ' · ' . $smena_ocena ); ?></p>
			</div>
			<p class="text-sm font-semibold text-foreground"><?php echo esc_html( $smena_max ); ?></p>
			<div><?php echo $smena_uziv; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</div>
		<span class="hidden text-sm font-bold text-primary sm:inline">Pogledaj →</span>
	</article>
<?php else : ?>
	<article class="smena-kartica text-center">
		<?php if ( $smena_top ) : ?><span class="smena-ugao" title="Najbolje ocenjen"><?php echo smena_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
		<div class="flex flex-1 flex-col items-center px-5 pt-6 pb-5">
			<?php echo smena_logo_html( $lokal_id, 'size-20 text-3xl' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<a href="<?php echo esc_url( $smena_link ); ?>" class="mt-4 font-display text-xl leading-tight font-semibold text-foreground no-underline after:absolute after:inset-0 hover:text-primary"><?php echo esc_html( get_the_title( $lokal_id ) ); ?></a>
			<p class="mt-1.5 text-sm text-muted-foreground"><?php echo esc_html( $smena_info ); ?></p>
			<p class="mt-1 text-xs font-semibold text-foreground"><?php echo esc_html( $smena_ocena ); ?></p>
			<div class="mt-3"><?php echo $smena_uziv; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		</div>
		<div class="grid grid-cols-2 border-t border-border text-sm font-bold">
			<span class="py-3 <?php echo $oglasa ? 'text-success-foreground' : 'text-muted-foreground'; ?>"><?php echo $smena_max ? esc_html( $smena_max ) : (int) $oglasa . ' ' . esc_html( smena_plural( (int) $oglasa, 'oglas', 'oglasa', 'oglasa' ) ); ?></span>
			<span class="border-l border-border py-3 text-primary">Pogledaj →</span>
		</div>
	</article>
<?php endif; ?>
