<?php
/**
 * Šablon CV-a: MINIMALNI – crno-beli, gust, bez slike i ukrasa (čitljiv i programima za zapošljavanje).
 * Dobija $m (vidi smena_cv_pdf_model()).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
$n = $m['naslovi'];
?><!doctype html>
<html lang="sr"><head><meta charset="utf-8"><title>CV – <?php echo esc_html( $m['ime'] ); ?></title>
<style>
	@page { margin: 15mm 17mm; }
	body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.4; color: #000; }
	h1 { font-size: 18pt; margin: 0; }
	.pod { margin: 2pt 0 0; }
	h2 { font-size: 9.5pt; text-transform: uppercase; letter-spacing: 1pt; margin: 12pt 0 4pt; }
	.tab { width: 100%; border-collapse: collapse; }
	.tab td { vertical-align: top; padding: 0 0 6pt; }
	.levo { width: 36mm; white-space: nowrap; color: #444; font-size: 8pt; padding-right: 8pt; }
	.b { font-weight: bold; }
	ul { margin: 2pt 0 0 12pt; padding: 0; }
	li { margin-bottom: 1pt; }
	.tr { page-break-inside: avoid; }
</style></head>
<body>
	<h1><?php echo esc_html( $m['ime'] ); ?></h1>
	<p class="pod"><?php echo esc_html( implode( ' | ', array_filter( array_merge( array( $m['zanimanje'] ), array_map( fn( $k ) => $k[1], $m['kontakt'] ) ) ) ) ); ?></p>

	<?php if ( $m['sazetak'] || $m['godine'] ) : ?>
		<h2><?php echo esc_html( $n['sazetak'] ); ?></h2>
		<div><?php echo nl2br( esc_html( trim( $m['sazetak'] . ( $m['godine'] ? "\n" . $m['godine'] . '.' : '' ) ) ) ); ?></div>
	<?php endif; ?>

	<?php if ( $m['iskustva'] ) : ?>
		<h2><?php echo esc_html( $n['rad'] ); ?></h2>
		<table class="tab">
			<?php foreach ( $m['iskustva'] as $r ) : ?>
				<tr class="tr">
					<td class="levo"><?php echo esc_html( $r['period'] ); ?></td>
					<td><span class="b"><?php echo esc_html( $r['pozicija'] ); ?></span>, <?php echo esc_html( implode( ', ', array_filter( array( $r['objekat'], $r['lokacija'] ) ) ) ); ?>
						<?php if ( $r['zadaci'] ) : ?><ul><?php foreach ( $r['zadaci'] as $z ) : ?><li><?php echo esc_html( $z ); ?></li><?php endforeach; ?></ul><?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
	<?php endif; ?>

	<?php if ( $m['skole'] ) : ?>
		<h2><?php echo esc_html( $n['obrazovanje'] ); ?></h2>
		<?php foreach ( $m['skole'] as $s ) : ?><div><span class="b"><?php echo esc_html( $s['naslov'] ); ?></span><?php echo $s['detalji'] ? ' – ' . esc_html( $s['detalji'] ) : ''; ?></div><?php endforeach; ?>
	<?php endif; ?>

	<?php
	$smena_redovi = array_filter(
		array(
			'Stručne veštine' => implode( ', ', $m['strucne'] ),
			'Lične veštine'   => implode( ', ', $m['meke'] ),
			'Jezici'          => implode( ', ', array_map( fn( $j ) => trim( $j[0] . ' ' . $j[1] ), $m['jezici'] ) ),
			'Sertifikati'     => implode( ', ', $m['sertifikati'] ),
		)
	);
	foreach ( array_merge( $m['licno'], $m['dodatno'] ) as $l ) {
		$smena_redovi[ $l[0] ] = $l[1];
	}
	?>
	<?php if ( $smena_redovi ) : ?>
		<h2>Veštine i ostalo</h2>
		<table class="tab">
			<?php foreach ( $smena_redovi as $smena_k => $smena_v ) : ?>
				<tr><td class="levo"><?php echo esc_html( $smena_k ); ?></td><td><?php echo esc_html( $smena_v ); ?></td></tr>
			<?php endforeach; ?>
		</table>
	<?php endif; ?>
</body></html>
