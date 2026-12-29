<?php
/**
 * Šablon CV-a: TOPLI – zaglavlje u boji terakote, veštine kao oznake, vremenska linija iskustva.
 * Dobija $m (vidi smena_cv_pdf_model()).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
$n = $m['naslovi'];
?><!doctype html>
<html lang="sr"><head><meta charset="utf-8"><title>CV – <?php echo esc_html( $m['ime'] ); ?></title>
<style>
	@page { margin: 0 0 14mm; }
	body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.45; color: #2b2320; margin: 0; }
	.glava { background: #c4572e; color: #fff; padding: 14mm 16mm 10mm; }
	.glava table { width: 100%; border-collapse: collapse; }
	.glava td { vertical-align: middle; }
	.foto { width: 74pt; height: 74pt; border-radius: 37pt; border: 2.5pt solid #fff; }
	h1 { font-size: 24pt; margin: 0; line-height: 1.1; }
	.uloga { font-size: 11pt; margin: 3pt 0 6pt; color: #ffe3d6; }
	.kontakt { font-size: 8.5pt; }
	.kontakt span { margin-right: 12pt; }
	.telo { padding: 6mm 16mm 0; }
	h2 { color: #c4572e; font-size: 11pt; margin: 14pt 0 7pt; }
	.sazetak { background: #fbefe9; padding: 8pt 10pt; border-radius: 6pt; }
	.linija { border-left: 2pt solid #f0c7b5; margin-left: 4pt; padding-left: 12pt; }
	.posao { margin-bottom: 10pt; position: relative; page-break-inside: avoid; }
	.tacka { position: absolute; left: -17.5pt; top: 2pt; width: 7pt; height: 7pt; border-radius: 4pt; background: #c4572e; }
	.naslov { font-weight: bold; font-size: 10pt; }
	.meta { color: #8a6f64; font-size: 8pt; }
	ul { margin: 3pt 0 0 12pt; padding: 0; }
	.oznaka { display: inline-block; background: #fbefe9; color: #8a3a1c; border-radius: 8pt; padding: 2pt 7pt; margin: 0 3pt 4pt 0; font-size: 8pt; }
	.dva { width: 100%; border-collapse: collapse; }
	.dva td { width: 50%; vertical-align: top; padding-right: 10pt; }
	.mali { color: #8a6f64; }
</style></head>
<body>
	<div class="glava">
		<table><tr>
			<td>
				<h1><?php echo esc_html( $m['ime'] ); ?></h1>
				<p class="uloga"><?php echo esc_html( implode( ' · ', array_filter( array( $m['zanimanje'], $m['godine'] ) ) ) ); ?></p>
				<div class="kontakt"><?php foreach ( $m['kontakt'] as $k ) : ?><span><?php echo esc_html( $k[1] ); ?></span> <?php endforeach; ?></div>
			</td>
			<?php if ( $m['foto'] ) : ?><td style="width:80pt;text-align:right"><img class="foto" src="<?php echo esc_attr( $m['foto'] ); ?>" alt=""></td><?php endif; ?>
		</tr></table>
	</div>
	<div class="telo">
		<?php if ( $m['sazetak'] ) : ?>
			<h2><?php echo esc_html( $n['sazetak'] ); ?></h2>
			<div class="sazetak"><?php echo nl2br( esc_html( $m['sazetak'] ) ); ?></div>
		<?php endif; ?>

		<?php if ( $m['iskustva'] ) : ?>
			<h2><?php echo esc_html( $n['rad'] ); ?></h2>
			<div class="linija">
				<?php foreach ( $m['iskustva'] as $r ) : ?>
					<div class="posao"><div class="tacka"></div>
						<div class="naslov"><?php echo esc_html( $r['pozicija'] . ( $r['objekat'] ? ' · ' . $r['objekat'] : '' ) ); ?></div>
						<div class="meta"><?php echo esc_html( implode( ' · ', array_filter( array( $r['period'], $r['lokacija'] ) ) ) ); ?></div>
						<?php if ( $r['zadaci'] ) : ?><ul><?php foreach ( $r['zadaci'] as $z ) : ?><li><?php echo esc_html( $z ); ?></li><?php endforeach; ?></ul><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $m['strucne'] || $m['meke'] ) : ?>
			<h2><?php echo esc_html( $n['vestine'] ); ?></h2>
			<div><?php foreach ( array_merge( $m['strucne'], $m['meke'] ) as $v ) : ?><span class="oznaka"><?php echo esc_html( $v ); ?></span> <?php endforeach; ?></div>
		<?php endif; ?>

		<table class="dva"><tr>
			<td>
				<?php if ( $m['skole'] ) : ?>
					<h2><?php echo esc_html( $n['obrazovanje'] ); ?></h2>
					<?php foreach ( $m['skole'] as $s ) : ?><div style="margin-bottom:5pt"><b><?php echo esc_html( $s['naslov'] ); ?></b><br><span class="mali"><?php echo esc_html( $s['detalji'] ); ?></span></div><?php endforeach; ?>
				<?php endif; ?>
				<?php if ( $m['jezici'] ) : ?>
					<h2><?php echo esc_html( $n['jezici'] ); ?></h2>
					<?php foreach ( $m['jezici'] as $j ) : ?><div><?php echo esc_html( $j[0] ); ?> <span class="mali"><?php echo esc_html( $j[1] ); ?></span></div><?php endforeach; ?>
				<?php endif; ?>
			</td>
			<td>
				<?php if ( $m['sertifikati'] ) : ?>
					<h2><?php echo esc_html( $n['sertifikati'] ); ?></h2>
					<?php foreach ( $m['sertifikati'] as $v ) : ?><div>✓ <?php echo esc_html( $v ); ?></div><?php endforeach; ?>
				<?php endif; ?>
				<?php if ( $m['licno'] || $m['dodatno'] ) : ?>
					<h2>Lični podaci</h2>
					<?php foreach ( array_merge( $m['licno'], $m['dodatno'] ) as $l ) : ?><div><span class="mali"><?php echo esc_html( $l[0] ); ?>:</span> <?php echo esc_html( $l[1] ); ?></div><?php endforeach; ?>
				<?php endif; ?>
			</td>
		</tr></table>
	</div>
</body></html>
