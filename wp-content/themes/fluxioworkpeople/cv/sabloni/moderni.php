<?php
/**
 * Šablon CV-a: MODERNI – tamnozelena bočna kolona (kontakt, veštine, jezici), desno iskustvo.
 * Dobija $m (vidi smena_cv_pdf_model()). Bočna pozadina je position:fixed da bi išla na svaku stranu.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
$n = $m['naslovi'];
?><!doctype html>
<html lang="sr"><head><meta charset="utf-8"><title>CV – <?php echo esc_html( $m['ime'] ); ?></title>
<style>
	@page { margin: 0; }
	body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.45; color: #1f2a24; margin: 0; }
	.pozadina { position: fixed; left: 0; top: 0; bottom: 0; width: 66mm; background: #12372a; z-index: -1; }
	.strana { width: 100%; border-collapse: collapse; }
	.strana td { vertical-align: top; }
	.levo { width: 50mm; color: #e6efe9; padding: 16mm 7mm 12mm 9mm; } /* 50 + 16 razmaka = 66mm, kao pozadina */
	.desno { padding: 16mm 14mm 12mm 10mm; }
	.foto { width: 84pt; height: 84pt; border-radius: 42pt; margin-bottom: 12pt; border: 2pt solid #8fd3a8; }
	.levo h3 { color: #8fd3a8; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 1.5pt; margin: 16pt 0 5pt; }
	.levo .stavka { margin-bottom: 4pt; }
	.levo .mali { color: #a9c3b4; font-size: 7.5pt; display: block; }
	h1 { font-size: 22pt; margin: 0; color: #12372a; line-height: 1.1; }
	.uloga { color: #2f7a55; font-size: 11pt; font-weight: bold; margin: 4pt 0 0; }
	h2 { font-size: 10pt; text-transform: uppercase; letter-spacing: 1.5pt; color: #12372a; margin: 18pt 0 8pt; padding-bottom: 3pt; border-bottom: 1.5pt solid #8fd3a8; }
	.posao { margin-bottom: 10pt; page-break-inside: avoid; }
	.posao .naslov { font-weight: bold; font-size: 10pt; }
	.posao .meta { color: #5b6b62; font-size: 8pt; }
	ul { margin: 3pt 0 0 12pt; padding: 0; }
	li { margin-bottom: 1.5pt; }
	.jez { width: 100%; border-collapse: collapse; color: #e6efe9; }
	.jez td { padding: 0 0 4pt; }
	.nivo { text-align: right; color: #8fd3a8; font-weight: bold; }
</style></head>
<body>
	<div class="pozadina"></div>
	<table class="strana"><tr>
		<td class="levo">
			<?php if ( $m['foto'] ) : ?><img class="foto" src="<?php echo esc_attr( $m['foto'] ); ?>" alt=""><?php endif; ?>
			<h3 style="margin-top:0">Kontakt</h3>
			<?php foreach ( $m['kontakt'] as $k ) : ?><div class="stavka"><span class="mali"><?php echo esc_html( $k[0] ); ?></span><?php echo esc_html( $k[1] ); ?></div><?php endforeach; ?>

			<?php if ( $m['strucne'] ) : ?>
				<h3>Stručne veštine</h3>
				<?php foreach ( $m['strucne'] as $v ) : ?><div class="stavka">• <?php echo esc_html( $v ); ?></div><?php endforeach; ?>
			<?php endif; ?>
			<?php if ( $m['meke'] ) : ?>
				<h3>Lične veštine</h3>
				<?php foreach ( $m['meke'] as $v ) : ?><div class="stavka">• <?php echo esc_html( $v ); ?></div><?php endforeach; ?>
			<?php endif; ?>
			<?php if ( $m['jezici'] ) : ?>
				<h3><?php echo esc_html( $n['jezici'] ); ?></h3>
				<table class="jez"><?php foreach ( $m['jezici'] as $j ) : ?><tr><td><?php echo esc_html( $j[0] ); ?></td><td class="nivo"><?php echo esc_html( $j[1] ); ?></td></tr><?php endforeach; ?></table>
			<?php endif; ?>
			<?php if ( $m['licno'] || $m['dodatno'] ) : ?>
				<h3>Lični podaci</h3>
				<?php foreach ( array_merge( $m['licno'], $m['dodatno'] ) as $l ) : ?><div class="stavka"><span class="mali"><?php echo esc_html( $l[0] ); ?></span><?php echo esc_html( $l[1] ); ?></div><?php endforeach; ?>
			<?php endif; ?>
		</td>
		<td class="desno">
			<h1><?php echo esc_html( $m['ime'] ); ?></h1>
			<p class="uloga"><?php echo esc_html( implode( ' · ', array_filter( array( $m['zanimanje'], $m['godine'] ) ) ) ); ?></p>

			<?php if ( $m['sazetak'] ) : ?>
				<h2><?php echo esc_html( $n['sazetak'] ); ?></h2>
				<p style="margin:0"><?php echo nl2br( esc_html( $m['sazetak'] ) ); ?></p>
			<?php endif; ?>

			<?php if ( $m['iskustva'] ) : ?>
				<h2><?php echo esc_html( $n['rad'] ); ?></h2>
				<?php foreach ( $m['iskustva'] as $r ) : ?>
					<div class="posao">
						<div class="naslov"><?php echo esc_html( $r['pozicija'] ); ?></div>
						<div class="meta"><?php echo esc_html( implode( ' · ', array_filter( array( $r['objekat'], $r['lokacija'], $r['period'] ) ) ) ); ?></div>
						<?php if ( $r['zadaci'] ) : ?><ul><?php foreach ( $r['zadaci'] as $z ) : ?><li><?php echo esc_html( $z ); ?></li><?php endforeach; ?></ul><?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ( $m['skole'] ) : ?>
				<h2><?php echo esc_html( $n['obrazovanje'] ); ?></h2>
				<?php foreach ( $m['skole'] as $s ) : ?>
					<div class="posao"><div class="naslov"><?php echo esc_html( $s['naslov'] ); ?></div><div class="meta"><?php echo esc_html( $s['detalji'] ); ?></div></div>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ( $m['sertifikati'] ) : ?>
				<h2><?php echo esc_html( $n['sertifikati'] ); ?></h2>
				<ul><?php foreach ( $m['sertifikati'] as $v ) : ?><li><?php echo esc_html( $v ); ?></li><?php endforeach; ?></ul>
			<?php endif; ?>
		</td>
	</tr></table>
</body></html>
