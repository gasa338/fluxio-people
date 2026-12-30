<?php
/**
 * Jedna prijava / poziv: ko je kome poslao, smena, cena, potvrde, tok događaja, razgovor u četu
 * i UPRAVLJANJE – promena statusa u bilo kom trenutku (i kad su obe strane potvrdile), uz obavezan razlog.
 *
 * Promenljiva: $id (ID prijave) – iz aktivnosti/aktivnosti.php.
 * Obrada forme: aktivnosti/inc/upravljanje.php (admin-post.php?action=smena_akt_status).
 *
 * Deo modula aktivnosti/ (vidi aktivnosti/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_p      = smena_prijava_data( $id );
$smena_oglas  = $smena_p['oglas_id'];
$smena_fmt    = smena_format_datuma();
$smena_penal  = smena_akt_penal( $id );
$smena_tok    = smena_akt_tok( $id );
$smena_rzg    = function_exists( 'smena_chat_razgovor' ) ? smena_chat_razgovor( $smena_p['radnik_id'], $smena_p['poslodavac_id'], $smena_oglas ) : null;
$smena_poruke = $smena_rzg ? array_slice( smena_chat_poruke( (int) $smena_rzg['id'] ), -30 ) : array();
$smena_poziv  = 'poziv' === $smena_p['tip'];

/**
 * Red sa stranom (radnik ili lokal): ime, linkovi, imejl, pouzdanost.
 */
$smena_strana = function ( $profil ) {
	$korisnik = get_userdata( smena_profile_user_id( $profil ) );
	echo '<strong>' . esc_html( get_the_title( $profil ) ) . '</strong>';
	echo ' &nbsp; <a href="' . esc_url( get_permalink( $profil ) ) . '" target="_blank" rel="noopener">profil</a>';
	echo ' · <a href="' . esc_url( get_edit_post_link( $profil ) ) . '">uredi</a>';
	if ( $korisnik ) {
		echo ' · <a href="mailto:' . esc_attr( $korisnik->user_email ) . '">' . esc_html( $korisnik->user_email ) . '</a>';
	}
	echo '<br><span class="smena-akt-mali">' . esc_html( smena_pouzdanost_text( $profil ) ) . ( smena_je_ogranicen( $profil ) ? ' · <strong style="color:#b0301c">ograničen nalog</strong>' : '' ) . '</span>';
};
?>
<style>
	.smena-akt-oznaka { display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; white-space:nowrap; vertical-align:middle; }
	.smena-akt-mreza { display:grid; grid-template-columns:minmax(0,3fr) minmax(0,2fr); gap:20px; align-items:start; }
	@media (max-width:1100px) { .smena-akt-mreza { grid-template-columns:1fr; } }
	.smena-akt-kutija { background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:16px 20px; margin-bottom:20px; }
	.smena-akt-kutija h2 { margin-top:0; font-size:16px; }
	.smena-akt-mali { color:#646970; font-size:12px; }
	.smena-akt-podaci th { width:150px; text-align:left; vertical-align:top; padding:6px 10px 6px 0; }
	.smena-akt-podaci td { padding:6px 0; vertical-align:top; }
	.smena-akt-tok { margin:0; padding:0; list-style:none; border-left:2px solid #dcdcde; }
	.smena-akt-tok li { margin:0 0 10px; padding-left:14px; position:relative; }
	.smena-akt-tok li::before { content:""; position:absolute; left:-6px; top:5px; width:10px; height:10px; border-radius:50%; background:#8c8f94; }
	.smena-akt-tok li.is-admin::before { background:#d63638; }
	.smena-akt-cet { max-height:420px; overflow:auto; display:flex; flex-direction:column; gap:6px; }
	.smena-akt-cet .p { padding:6px 10px; border-radius:10px; max-width:85%; }
	.smena-akt-cet .p-radnik { background:#f0f6fc; align-self:flex-start; }
	.smena-akt-cet .p-poslodavac { background:#edfaef; align-self:flex-end; }
	.smena-akt-cet .p-sistem { background:#f6f7f7; align-self:center; font-size:12px; text-align:center; }
	.smena-akt-forma label { display:block; margin:10px 0 4px; font-weight:600; }
	.smena-akt-forma .smena-akt-opcija { font-weight:400; margin:4px 0; }
	.smena-akt-forma textarea { width:100%; }
</style>
<div class="wrap">
	<p><a href="<?php echo esc_url( smena_akt_url() ); ?>">← Sve prijave i pozivi</a></p>
	<h1><?php echo $smena_poziv ? 'Poziv' : 'Prijava'; ?> #<?php echo (int) $id; ?> &nbsp;<?php echo smena_akt_oznaka( $smena_p['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>

	<?php if ( isset( $_GET['sacuvano'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-success is-dismissible"><p>Izmena je sačuvana<?php echo '2' === $_GET['sacuvano'] ? ' i obe strane su obaveštene u četu' : ' (bez obaveštenja stranama)'; // phpcs:ignore WordPress.Security.NonceVerification ?>.</p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['greska'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
		<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['greska'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
	<?php endif; ?>

	<div class="smena-akt-mreza">
		<div>
			<div class="smena-akt-kutija">
				<h2>Podaci</h2>
				<table class="smena-akt-podaci">
					<tr><th>Vrsta</th><td><?php echo $smena_poziv ? '<strong>Poziv</strong> – lokal je pozvao radnika' : '<strong>Prijava</strong> – radnik se prijavio na oglas'; ?> · poslato <?php echo esc_html( get_the_date( $smena_fmt . ' H:i', $id ) ); ?></td></tr>
					<tr><th>Radnik</th><td><?php $smena_strana( $smena_p['radnik_id'] ); ?></td></tr>
					<tr><th>Lokal</th><td><?php $smena_strana( $smena_p['poslodavac_id'] ); ?></td></tr>
					<tr>
						<th>Smena</th>
						<td>
							<strong><?php echo esc_html( get_the_title( $smena_oglas ) ); ?></strong>
							&nbsp; <a href="<?php echo esc_url( get_permalink( $smena_oglas ) ); ?>" target="_blank" rel="noopener">oglas</a> · <a href="<?php echo esc_url( get_edit_post_link( $smena_oglas ) ); ?>">uredi</a><br>
							<?php echo esc_html( smena_datum_dugo( smena_meta( $smena_oglas, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $smena_oglas, 'vreme_od' ), smena_meta( $smena_oglas, 'vreme_do' ) ) ); ?><br>
							<span class="smena-akt-mali">Traženo radnika: <?php echo (int) max( 1, (int) smena_meta( $smena_oglas, 'broj_radnika', 1 ) ); ?> · slobodnih mesta: <?php echo (int) smena_oglas_slobodna_mesta( $smena_oglas ); ?></span>
						</td>
					</tr>
					<tr><th>Cena</th><td><?php echo esc_html( smena_rsd( $smena_p['naknada'] ) ); ?> <span class="smena-akt-mali"><?php echo (int) smena_meta( $id, 'naknada_dogovor' ) ? '(dogovorena)' : ( (int) smena_meta( $id, 'naknada_predlog' ) ? '(predlog u četu)' : '(iz oglasa)' ); ?></span></td></tr>
					<?php if ( $smena_p['poruka'] ) : ?>
						<tr><th>Poruka uz <?php echo $smena_poziv ? 'poziv' : 'prijavu'; ?></th><td><?php echo esc_html( $smena_p['poruka'] ); ?></td></tr>
					<?php endif; ?>
					<tr><th>Potvrde</th><td>Radnik: <?php echo $smena_p['potvrda_radnik'] ? '✔ potvrdio' : '—'; ?> &nbsp; · &nbsp; Lokal: <?php echo $smena_p['potvrda_poslodavac'] ? '✔ potvrdio' : '—'; ?></td></tr>
					<?php if ( in_array( $smena_p['status'], array( 'zavrsena' ), true ) ) : ?>
						<tr><th>Ocene</th><td>Radnik ocenio lokal: <?php echo $smena_p['ocenio_radnik'] ? '✔' : '—'; ?> &nbsp; · &nbsp; Lokal ocenio radnika: <?php echo $smena_p['ocenio_poslodavac'] ? '✔' : '—'; ?></td></tr>
					<?php endif; ?>
					<?php if ( $smena_p['razlog'] ) : ?>
						<tr><th>Razlog</th><td><?php echo $smena_p['otkazao'] ? 'Otkazao: <strong>' . esc_html( $smena_p['otkazao'] ) . '</strong> · ' : ''; ?><?php echo esc_html( $smena_p['razlog'] ); ?></td></tr>
					<?php endif; ?>
					<?php if ( $smena_penal ) : ?>
						<tr><th>Penal</th><td><?php echo esc_html( get_the_title( $smena_penal[0] ) . ' – ' . ( 'nedolasci' === $smena_penal[1] ? 'nedolazak' : 'otkazivanje' ) ); ?> <span class="smena-akt-mali">(upisan zbog ove prijave; može da se poništi ispod)</span></td></tr>
					<?php endif; ?>
				</table>
			</div>

			<div class="smena-akt-kutija">
				<h2>Tok događaja</h2>
				<?php if ( ! $smena_tok ) : ?>
					<p class="smena-akt-mali">Još nema zapisa.</p>
				<?php else : ?>
					<ul class="smena-akt-tok">
						<?php foreach ( $smena_tok as $smena_d ) : ?>
							<li class="<?php echo $smena_d['admin'] ? 'is-admin' : ''; ?>">
								<span class="smena-akt-mali"><?php echo esc_html( mysql2date( $smena_fmt . ' H:i', $smena_d['kada'] ) ); ?></span><br>
								<?php echo esc_html( $smena_d['tekst'] ); ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="smena-akt-kutija">
				<h2>Razgovor u četu <?php echo $smena_poruke ? '<span class="smena-akt-mali">(poslednjih ' . count( $smena_poruke ) . ')</span>' : ''; ?></h2>
				<?php if ( ! $smena_poruke ) : ?>
					<p class="smena-akt-mali">Radnik i lokal nisu pisali jedno drugom o ovoj smeni.</p>
				<?php else : ?>
					<div class="smena-akt-cet">
						<?php foreach ( $smena_poruke as $smena_m ) : ?>
							<div class="p p-<?php echo esc_attr( $smena_m['od'] ); ?>">
								<span class="smena-akt-mali"><?php echo esc_html( ( 'radnik' === $smena_m['od'] ? get_the_title( $smena_p['radnik_id'] ) : ( 'poslodavac' === $smena_m['od'] ? get_the_title( $smena_p['poslodavac_id'] ) : 'Sistem' ) ) . ' · ' . mysql2date( $smena_fmt . ' H:i', $smena_m['kreirano'] ) ); ?></span><br>
								<?php echo esc_html( $smena_m['tekst'] ); ?>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<div>
			<div class="smena-akt-kutija" id="upravljanje">
				<h2>Upravljanje</h2>
				<p class="smena-akt-mali">Promena važi odmah, i kad su obe strane već potvrdile. Obe strane vide razlog (u četu i u istoriji naloga), a izmena ostaje u toku događaja.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="smena-akt-forma" onsubmit="return confirm('Sačuvati izmenu statusa?');">
					<input type="hidden" name="action" value="smena_akt_status">
					<input type="hidden" name="prijava" value="<?php echo (int) $id; ?>">
					<?php wp_nonce_field( 'smena_akt_status_' . $id ); ?>

					<label for="smena-akt-status">Novi status</label>
					<select id="smena-akt-status" name="status">
						<?php foreach ( smena_prijava_statusi() as $smena_s => $smena_naziv ) : ?>
							<option value="<?php echo esc_attr( $smena_s ); ?>" <?php selected( $smena_p['status'], $smena_s ); ?>><?php echo esc_html( $smena_naziv . ( $smena_s === $smena_p['status'] ? ' (sada)' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>

					<div data-smena-akt="otkazana">
						<label>Ko otkazuje?</label>
						<div class="smena-akt-opcija"><label class="smena-akt-opcija"><input type="radio" name="ko" value="administrator" checked> Administrator – <strong>opravdan razlog, bez penala</strong></label></div>
						<div class="smena-akt-opcija"><label class="smena-akt-opcija"><input type="radio" name="ko" value="radnik"> Radnik (penal radniku za otkazivanje)</label></div>
						<div class="smena-akt-opcija"><label class="smena-akt-opcija"><input type="radio" name="ko" value="poslodavac"> Lokal (penal lokalu za otkazivanje)</label></div>
					</div>

					<div data-smena-akt="nedolazak">
						<label class="smena-akt-opcija"><input type="checkbox" name="penal_nedolazak" value="1"> Upiši penal radniku za nedolazak (bez kvačice = opravdan nedolazak)</label>
					</div>

					<?php if ( $smena_penal ) : ?>
						<label class="smena-akt-opcija"><input type="checkbox" name="ponisti_penal" value="1" checked> Poništi penal koji je upisan zbog ove prijave (<?php echo esc_html( get_the_title( $smena_penal[0] ) ); ?>, −1)</label>
					<?php endif; ?>

					<label for="smena-akt-razlog">Razlog (obavezno)</label>
					<textarea id="smena-akt-razlog" name="razlog" rows="3" required placeholder="Npr. radnik je dostavio lekarsko uverenje; lokal je zatvoren zbog kvara…"></textarea>

					<label class="smena-akt-opcija"><input type="checkbox" name="obavesti" value="1" checked> Obavesti radnika i lokal (poruka u četu; imejl ako nisu u aplikaciji)</label>

					<p class="smena-akt-mali">„Potvrđeno“ zauzima mesto na oglasu: kad se popune sva mesta, ostale otvorene prijave za taj oglas se zatvaraju same. Otkazivanje oslobađa mesto i oglas je ponovo otvoren.</p>
					<?php submit_button( 'Sačuvaj izmenu', 'primary', 'submit', false ); ?>
				</form>
				<script>
					( function () {
						var izbor = document.getElementById( 'smena-akt-status' );
						function prikazi() {
							document.querySelectorAll( '[data-smena-akt]' ).forEach( function ( el ) {
								el.style.display = el.getAttribute( 'data-smena-akt' ) === izbor.value ? '' : 'none';
							} );
						}
						izbor.addEventListener( 'change', prikazi );
						prikazi();
					} )();
				</script>
			</div>
		</div>
	</div>
</div>
