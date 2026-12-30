<?php
/**
 * Vidžet na Početnoj strani administracije: koliko prijava čeka, dogovori u toku i poslednje promene.
 *
 * Deo modula aktivnosti/ (vidi aktivnosti/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_broj = smena_akt_broj_po_statusu();
$smena_fmt  = smena_format_datuma();
?>
<p>
	<a href="<?php echo esc_url( smena_akt_url( array( 'status' => 'ceka' ) ) ); ?>"><strong><?php echo (int) ( $smena_broj['ceka'] ?? 0 ); ?></strong> čeka odgovor</a> ·
	<a href="<?php echo esc_url( smena_akt_url( array( 'status' => 'dogovor' ) ) ); ?>"><strong><?php echo (int) ( $smena_broj['dogovor'] ?? 0 ); ?></strong> dogovor u toku</a> ·
	<a href="<?php echo esc_url( smena_akt_url( array( 'status' => 'potvrdjena' ) ) ); ?>"><strong><?php echo (int) ( $smena_broj['potvrdjena'] ?? 0 ); ?></strong> potvrđeno</a>
</p>
<h3 style="margin:12px 0 6px">Poslednje promene</h3>
<ul style="margin:0">
	<?php foreach ( smena_akt_poslednje( 8 ) as $smena_r ) : ?>
		<?php $smena_p = smena_prijava_data( $smena_r['prijava'] ); ?>
		<li style="margin-bottom:6px">
			<span style="color:#646970"><?php echo esc_html( mysql2date( $smena_fmt . ' H:i', $smena_r['kada'] ) ); ?></span> –
			<a href="<?php echo esc_url( smena_akt_url( array( 'prijava' => $smena_r['prijava'] ) ) ); ?>"><?php echo esc_html( get_the_title( $smena_p['radnik_id'] ) . ( 'poziv' === $smena_p['tip'] ? ' ← ' : ' → ' ) . get_the_title( $smena_p['poslodavac_id'] ) ); ?></a>:
			<?php echo esc_html( smena_label( smena_prijava_statusi(), $smena_r['status'] ) ); ?>
		</li>
	<?php endforeach; ?>
</ul>
<p style="margin-bottom:0"><a class="button" href="<?php echo esc_url( smena_akt_url() ); ?>">Sve prijave i pozivi</a></p>
