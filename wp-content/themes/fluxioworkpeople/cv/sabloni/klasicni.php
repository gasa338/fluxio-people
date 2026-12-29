<?php
/**
 * Šablon CV-a: KLASIČNI – jedna kolona, serifni naslovi.
 * Dobija $m (vidi smena_cv_pdf_model()). Dompdf: bez flex/grid – tabele, float, position.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
$n = $m['naslovi'];
?><!doctype html>
<html lang="sr"><head><meta charset="utf-8"><title>CV – <?php echo esc_html( $m['ime'] ); ?></title>
<style>
	@page { margin: 15mm 18mm 14mm; }
	body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; line-height: 1.45; color: #222; }
	h1 { font-family: "DejaVu Serif", serif; font-size: 24pt; margin: 0; color: #111; font-weight: normal; letter-spacing: .5pt; }
	.uloga { font-size: 11pt; color: #555; margin: 2pt 0 8pt; }
	.kontakt { color: #333; font-size: 9pt; border-top: 1.5pt solid #111; border-bottom: .5pt solid #bbb; padding: 5pt 0; }
	.kontakt span { margin-right: 14pt; }
	h2 { font-family: "DejaVu Serif", serif; font-size: 11.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: #111; margin: 13pt 0 6pt; padding-bottom: 3pt; border-bottom: .5pt solid #bbb; font-weight: normal; }
	.stavka { margin-bottom: 9pt; page-break-inside: avoid; }
	.red { width: 100%; border-collapse: collapse; }
	.red td { padding: 0; vertical-align: top; }
	.period { text-align: right; color: #666; font-size: 8.5pt; white-space: nowrap; }
	.naslov { font-weight: bold; }
	.mesto { color: #555; font-style: italic; }
	ul { margin: 3pt 0 0 14pt; padding: 0; }
	li { margin-bottom: 1.5pt; }
	.dva { width: 100%; border-collapse: collapse; }
	.dva td { width: 50%; vertical-align: top; padding-right: 12pt; }
	.mali { color: #555; }
	.foto { float: right; width: 70pt; height: 70pt; border-radius: 35pt; margin-left: 12pt; }
</style></head>
<body>
	<?php if ( $m['foto'] ) : ?><img class="foto" src="<?php echo esc_attr( $m['foto'] ); ?>" alt=""><?php endif; ?>
	<h1><?php echo esc_html( $m['ime'] ); ?></h1>
	<p class="uloga"><?php echo esc_html( implode( ' · ', array_filter( array( $m['zanimanje'], $m['godine'] ) ) ) ); ?></p>
	<div class="kontakt">
		<?php foreach ( $m['kontakt'] as $k ) : ?><span><?php echo esc_html( $k[1] ); ?></span> <?php endforeach; ?>
	</div>

	<?php if ( $m['sazetak'] ) : ?>
		<h2><?php echo esc_html( $n['sazetak'] ); ?></h2>
		<p style="margin:0"><?php echo nl2br( esc_html( $m['sazetak'] ) ); ?></p>
	<?php endif; ?>

	<?php if ( $m['iskustva'] ) : ?>
		<h2><?php echo esc_html( $n['rad'] ); ?></h2>
		<?php foreach ( $m['iskustva'] as $r ) : ?>
			<div class="stavka">
				<table class="red"><tr>
					<td><span class="naslov"><?php echo esc_html( $r['pozicija'] ); ?></span><?php echo $r['objekat'] ? ' — ' . esc_html( $r['objekat'] ) : ''; ?><?php echo $r['lokacija'] ? ', <span class="mesto">' . esc_html( $r['lokacija'] ) . '</span>' : ''; ?></td>
					<td class="period"><?php echo esc_html( $r['period'] ); ?></td>
				</tr></table>
				<?php if ( $r['zadaci'] ) : ?><ul><?php foreach ( $r['zadaci'] as $z ) : ?><li><?php echo esc_html( $z ); ?></li><?php endforeach; ?></ul><?php endif; ?>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( $m['skole'] ) : ?>
		<h2><?php echo esc_html( $n['obrazovanje'] ); ?></h2>
		<?php foreach ( $m['skole'] as $s ) : ?>
			<div class="stavka"><span class="naslov"><?php echo esc_html( $s['naslov'] ); ?></span><?php echo $s['detalji'] ? '<br><span class="mali">' . esc_html( $s['detalji'] ) . '</span>' : ''; ?></div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( $m['strucne'] || $m['meke'] ) : ?>
		<h2><?php echo esc_html( $n['vestine'] ); ?></h2>
		<table class="dva"><tr>
			<td><?php if ( $m['strucne'] ) : ?><span class="naslov">Stručne</span><ul><?php foreach ( $m['strucne'] as $v ) : ?><li><?php echo esc_html( $v ); ?></li><?php endforeach; ?></ul><?php endif; ?></td>
			<td><?php if ( $m['meke'] ) : ?><span class="naslov">Lične</span><ul><?php foreach ( $m['meke'] as $v ) : ?><li><?php echo esc_html( $v ); ?></li><?php endforeach; ?></ul><?php endif; ?></td>
		</tr></table>
	<?php endif; ?>

	<table class="dva"><tr>
		<td>
			<?php if ( $m['jezici'] ) : ?>
				<h2><?php echo esc_html( $n['jezici'] ); ?></h2>
				<?php foreach ( $m['jezici'] as $j ) : ?><div><?php echo esc_html( $j[0] ); ?><?php echo $j[1] ? ' <span class="mali">– ' . esc_html( $j[1] ) . '</span>' : ''; ?></div><?php endforeach; ?>
			<?php endif; ?>
		</td>
		<td>
			<?php if ( $m['sertifikati'] ) : ?>
				<h2><?php echo esc_html( $n['sertifikati'] ); ?></h2>
				<?php foreach ( $m['sertifikati'] as $v ) : ?><div><?php echo esc_html( $v ); ?></div><?php endforeach; ?>
			<?php endif; ?>
		</td>
	</tr></table>

	<?php if ( $m['licno'] || $m['dodatno'] ) : ?>
		<h2>Lični podaci</h2>
		<div><?php echo implode( ' &nbsp;·&nbsp; ', array_map( fn( $l ) => '<span class="mali">' . esc_html( $l[0] ) . ':</span> ' . esc_html( $l[1] ), array_merge( $m['licno'], $m['dodatno'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
	<?php endif; ?>
</body></html>
