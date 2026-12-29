<?php
/**
 * Prikaz dostupnosti radnika (samo čitanje): 7 dana vidljivo, ostalih 23 na horizontalni skrol.
 *
 * @var int  $radnik_id
 * @var bool $detalji   Da li se kod zauzetog dana vidi lokal (samo za samog radnika).
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_dani = array( 'N', 'P', 'U', 'S', 'Č', 'P', 'S' );
$detalji    = ! empty( $detalji );
?>
<div class="smena-dani-traka" role="list">
	<?php foreach ( smena_dostupnost_kalendar( $radnik_id ) as $smena_i => $smena_d ) : ?>
		<?php
		$smena_ts    = strtotime( $smena_d['datum'] );
		$smena_mesec = ( 0 === $smena_i || '1' === gmdate( 'j', $smena_ts ) ) ? mb_substr( smena_meseci()[ (int) gmdate( 'n', $smena_ts ) ], 0, 3 ) : '';
		$smena_klasa = array(
			'slobodan' => 'border-teal-900 bg-teal-900 text-white',
			'zauzet'   => 'border-amber-300 bg-orange-50 text-amber-800',
			'nema'     => 'border-grey-90 bg-white text-grey-46',
		)[ $smena_d['status'] ];
		if ( 'slobodan' === $smena_d['status'] ) {
			$smena_tekst = str_replace( ' h', '', smena_dostupnost_tekst( $smena_d['termin']['od_min'], $smena_d['termin']['do_min'] ) );
		} elseif ( 'zauzet' === $smena_d['status'] ) {
			$smena_tekst = 'zauzet';
		} else {
			$smena_tekst = '';
		}
		$smena_title = 'zauzet' === $smena_d['status'] && $detalji ? $smena_d['zauzet']['lokal'] . ' · ' . $smena_d['zauzet']['tekst'] : smena_datum_kratko( $smena_d['datum'] );
		?>
		<div role="listitem" title="<?php echo esc_attr( $smena_title ); ?>" class="flex min-h-16 flex-col items-center gap-0.5 rounded-xl border p-1 text-center <?php echo esc_attr( $smena_klasa ); ?>">
			<span class="text-xs opacity-80"><?php echo esc_html( $smena_dani[ (int) gmdate( 'w', $smena_ts ) ] ); ?></span>
			<span class="text-sm font-medium"><?php echo esc_html( gmdate( 'j', $smena_ts ) ); ?></span>
			<?php if ( $smena_mesec ) : ?>
				<span class="text-[10px] leading-3 opacity-80"><?php echo esc_html( $smena_mesec ); ?></span>
			<?php endif; ?>
			<?php if ( $smena_tekst ) : ?>
				<span class="text-[10px] leading-3 <?php echo 'slobodan' === $smena_d['status'] ? 'text-lime-200' : 'font-medium'; ?>"><?php echo esc_html( $smena_tekst ); ?></span>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
