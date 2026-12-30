<?php
/**
 * Tezgarenje → Prijave i pozivi: sve prijave (radnik → oglas) i pozivi (lokal → radnik) na jednom mestu.
 * Filteri: status (tabovi sa brojem), vrsta, pretraga (radnik, lokal, oglas ili broj prijave), datum smene od–do.
 * Klik na red → detalji i upravljanje (views/detalji.php).
 *
 * Deo modula aktivnosti/ (vidi aktivnosti/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_f      = smena_akt_filteri();
$smena_upit   = smena_akt_upit( $smena_f );
$smena_broj   = smena_akt_broj_po_statusu();
$smena_promene = smena_akt_poslednje_promene( wp_list_pluck( $smena_upit->posts, 'ID' ) );
$smena_ukupno = array_sum( $smena_broj );
$smena_danas  = current_time( 'Y-m-d' );
$smena_fmt    = smena_format_datuma();

// Adresa sa trenutnim filterima (bez strane), za tabove i straničenje.
$smena_osnova = array_filter( array( 'tip' => $smena_f['tip'], 's' => $smena_f['s'], 'od' => $smena_f['od'], 'do' => $smena_f['do'] ) );
?>
<style>
	.smena-akt-oznaka { display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; white-space:nowrap; }
	.smena-akt-filteri { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin:12px 0; }
	.smena-akt-filteri label { display:flex; flex-direction:column; gap:2px; font-size:12px; color:#50575e; }
	.smena-akt-filteri input[type=search] { min-width:240px; }
	.smena-akt-tabela td { vertical-align:middle; }
	.smena-akt-tabela .smena-akt-mali { color:#646970; font-size:12px; }
	.smena-akt-kartice { display:flex; flex-wrap:wrap; gap:12px; margin:16px 0; }
	.smena-akt-kartica { background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:12px 16px; min-width:150px; text-decoration:none; color:#1d2327; }
	.smena-akt-kartica strong { display:block; font-size:24px; line-height:1.2; }
	.smena-akt-kartica:hover { border-color:#2271b1; }
</style>
<div class="wrap">
	<h1 class="wp-heading-inline">Prijave i pozivi</h1>
	<p class="description">Sve prijave radnika na oglase i pozivi lokala radnicima, sa trenutnim stanjem. Klikni na red za detalje: tok događaja, razgovor i upravljanje (promena statusa i otkazivanje i kad su obe strane potvrdile).</p>

	<div class="smena-akt-kartice">
		<a class="smena-akt-kartica" href="<?php echo esc_url( smena_akt_url( array( 'status' => 'ceka' ) ) ); ?>"><strong><?php echo (int) ( $smena_broj['ceka'] ?? 0 ); ?></strong>čeka odgovor</a>
		<a class="smena-akt-kartica" href="<?php echo esc_url( smena_akt_url( array( 'status' => 'dogovor' ) ) ); ?>"><strong><?php echo (int) ( $smena_broj['dogovor'] ?? 0 ); ?></strong>dogovor u toku</a>
		<a class="smena-akt-kartica" href="<?php echo esc_url( smena_akt_url( array( 'status' => 'potvrdjena', 'od' => $smena_danas ) ) ); ?>"><strong><?php echo (int) smena_akt_upit( array( 'status' => 'potvrdjena', 'tip' => '', 's' => '', 'od' => $smena_danas, 'do' => '', 'str' => 1 ) )->found_posts; ?></strong>potvrđenih predstojećih smena</a>
		<a class="smena-akt-kartica" href="<?php echo esc_url( smena_akt_url( array( 'status' => 'otkazana' ) ) ); ?>"><strong><?php echo (int) ( $smena_broj['otkazana'] ?? 0 ) + (int) ( $smena_broj['nedolazak'] ?? 0 ); ?></strong>otkazano / nedolazak</a>
	</div>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( smena_akt_url( $smena_osnova ) ); ?>"<?php echo '' === $smena_f['status'] ? ' class="current"' : ''; ?>>Sve <span class="count">(<?php echo (int) $smena_ukupno; ?>)</span></a></li>
		<?php foreach ( smena_prijava_statusi() as $smena_s => $smena_naziv ) : ?>
			<li> | <a href="<?php echo esc_url( smena_akt_url( array_merge( $smena_osnova, array( 'status' => $smena_s ) ) ) ); ?>"<?php echo $smena_s === $smena_f['status'] ? ' class="current"' : ''; ?>><?php echo esc_html( $smena_naziv ); ?> <span class="count">(<?php echo (int) ( $smena_broj[ $smena_s ] ?? 0 ); ?>)</span></a></li>
		<?php endforeach; ?>
	</ul>
	<div class="clear"></div>

	<form method="get" class="smena-akt-filteri">
		<input type="hidden" name="page" value="smena-aktivnosti">
		<?php if ( $smena_f['status'] ) : ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( $smena_f['status'] ); ?>">
		<?php endif; ?>
		<label>Pretraga
			<input type="search" name="s" value="<?php echo esc_attr( $smena_f['s'] ); ?>" placeholder="Radnik, lokal, oglas ili broj">
		</label>
		<label>Vrsta
			<select name="tip">
				<option value="">Prijave i pozivi</option>
				<option value="prijava" <?php selected( $smena_f['tip'], 'prijava' ); ?>>Prijave (radnik → oglas)</option>
				<option value="poziv" <?php selected( $smena_f['tip'], 'poziv' ); ?>>Pozivi (lokal → radnik)</option>
			</select>
		</label>
		<label>Smena od
			<input type="date" name="od" value="<?php echo esc_attr( $smena_f['od'] ); ?>">
		</label>
		<label>Smena do
			<input type="date" name="do" value="<?php echo esc_attr( $smena_f['do'] ); ?>">
		</label>
		<button class="button">Filtriraj</button>
		<?php if ( $smena_osnova ) : ?>
			<a class="button-link" href="<?php echo esc_url( smena_akt_url( $smena_f['status'] ? array( 'status' => $smena_f['status'] ) : array() ) ); ?>">Poništi filtere</a>
		<?php endif; ?>
	</form>

	<table class="widefat striped smena-akt-tabela">
		<thead>
			<tr>
				<th>#</th>
				<th>Vrsta</th>
				<th>Radnik</th>
				<th>Lokal</th>
				<th>Smena</th>
				<th>Cena</th>
				<th>Status</th>
				<th>Poslato / poslednja promena</th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( ! $smena_upit->posts ) : ?>
				<tr><td colspan="9">Nema prijava ni poziva za izabrane filtere.</td></tr>
			<?php endif; ?>
			<?php foreach ( $smena_upit->posts as $smena_post ) : ?>
				<?php
				$smena_p     = smena_prijava_data( $smena_post->ID );
				$smena_datum = smena_meta( $smena_p['oglas_id'], 'datum' );
				$smena_link  = smena_akt_url( array( 'prijava' => $smena_post->ID ) );
				?>
				<tr>
					<td><a href="<?php echo esc_url( $smena_link ); ?>"><?php echo (int) $smena_post->ID; ?></a></td>
					<td>
						<?php if ( 'poziv' === $smena_p['tip'] ) : ?>
							<strong>Poziv</strong><br><span class="smena-akt-mali">lokal → radnik</span>
						<?php else : ?>
							<strong>Prijava</strong><br><span class="smena-akt-mali">radnik → oglas</span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( get_the_title( $smena_p['radnik_id'] ) ); ?></td>
					<td><?php echo esc_html( get_the_title( $smena_p['poslodavac_id'] ) ); ?></td>
					<td>
						<?php echo esc_html( get_the_title( $smena_p['oglas_id'] ) ); ?><br>
						<span class="smena-akt-mali"><?php echo esc_html( smena_datum_kratko( $smena_datum ) . ' · ' . smena_vreme( smena_meta( $smena_p['oglas_id'], 'vreme_od' ), smena_meta( $smena_p['oglas_id'], 'vreme_do' ) ) ); ?><?php echo $smena_datum && $smena_datum < $smena_danas ? ' · prošla' : ''; ?></span>
					</td>
					<td><?php echo esc_html( smena_rsd( $smena_p['naknada'] ) ); ?></td>
					<td><?php echo smena_akt_oznaka( $smena_p['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td class="smena-akt-mali">
						<?php echo esc_html( get_the_date( $smena_fmt . ' H:i', $smena_post ) ); ?>
						<?php if ( ! empty( $smena_promene[ $smena_post->ID ] ) && substr( $smena_promene[ $smena_post->ID ], 0, 16 ) !== get_the_date( 'Y-m-d H:i', $smena_post ) ) : ?>
							<br>promena: <?php echo esc_html( mysql2date( $smena_fmt . ' H:i', $smena_promene[ $smena_post->ID ] ) ); ?>
						<?php endif; ?>
					</td>
					<td><a class="button button-small" href="<?php echo esc_url( $smena_link ); ?>">Detalji</a></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( $smena_upit->max_num_pages > 1 ) : ?>
		<div class="tablenav"><div class="tablenav-pages">
			<span class="displaying-num"><?php echo (int) $smena_upit->found_posts; ?> ukupno</span>
			<?php
			echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput
				array(
					'base'      => add_query_arg( 'str', '%#%', smena_akt_url( array_merge( $smena_osnova, $smena_f['status'] ? array( 'status' => $smena_f['status'] ) : array() ) ) ),
					'format'    => '',
					'current'   => $smena_f['str'],
					'total'     => $smena_upit->max_num_pages,
					'prev_text' => '‹',
					'next_text' => '›',
				)
			);
			?>
		</div></div>
	<?php endif; ?>
</div>
