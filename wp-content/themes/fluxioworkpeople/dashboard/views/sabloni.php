<?php
/**
 * Šabloni lokala (Kontrolna tabla → Šabloni): "Šta poneti" i "Dužnosti u smeni" – koriste se pri objavi oglasa i u četu.
 *
 * Deo modula dashboard/ (vidi dashboard/README.md, dashboard/inc/sabloni.php).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

if ( 'poslodavac' !== smena_current_role() ) {
	echo '<div class="rounded-3xl bg-card p-6 shadow-soft"><p>Šabloni su za lokale.</p></div>';
	return;
}
$smena_profil = smena_current_profile_id();
$smena_lista  = smena_sabloni( $smena_profil );
$smena_uredi  = isset( $_GET['uredi'] ) ? sanitize_key( $_GET['uredi'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$smena_trenut = array( 'id' => '', 'naziv' => '', 'vrsta' => 'duznosti', 'stavke' => array() );
foreach ( $smena_lista as $smena_s ) {
	if ( $smena_s['id'] === $smena_uredi ) {
		$smena_trenut = $smena_s;
	}
}
$smena_vrste = smena_sabloni_vrste();
?>
<div class="flex flex-col gap-6 pt-2">
	<div>
		<h1 class="smena-dash-naslov">Šabloni</h1>
		<p class="mt-1 max-w-2xl text-sm text-muted-foreground">Napravi jednom liste koje stalno ponavljaš – šta radnik treba da ponese i koje su dužnosti u smeni. Pri objavi oglasa ih ubacuješ jednim klikom, a u četu ih šalješ kao gotov odgovor.</p>
	</div>

	<div class="grid gap-6 lg:grid-cols-[1fr_380px]">
		<section class="flex flex-col gap-4" aria-label="Moji šabloni">
			<?php if ( $smena_lista ) : ?>
				<?php foreach ( $smena_lista as $smena_s ) : ?>
					<article class="rounded-3xl bg-card p-5 shadow-soft">
						<div class="flex flex-wrap items-start justify-between gap-3">
							<div>
								<p class="smena-kicker"><?php echo esc_html( $smena_vrste[ $smena_s['vrsta'] ] ?? '' ); ?></p>
								<h2 class="font-display text-lg font-bold text-foreground"><?php echo esc_html( $smena_s['naziv'] ); ?></h2>
							</div>
							<div class="flex items-center gap-2">
								<a class="smena-btn-outline smena-btn-sm w-auto" href="<?php echo esc_url( add_query_arg( 'uredi', $smena_s['id'], smena_page_url( 'sabloni' ) ) ); ?>#sablon-forma">Izmeni</a>
								<?php echo smena_form_open( 'smena_sabloni', 'onsubmit="return confirm(\'Obrisati šablon?\')"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<input type="hidden" name="akcija" value="obrisi"><input type="hidden" name="id" value="<?php echo esc_attr( $smena_s['id'] ); ?>">
									<button type="submit" class="smena-ikona-dugme" aria-label="Obriši šablon <?php echo esc_attr( $smena_s['naziv'] ); ?>"><?php echo smena_icon( 'kanta', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
								</form>
							</div>
						</div>
						<ul class="smena-cekliste mt-3">
							<?php foreach ( $smena_s['stavke'] as $smena_st ) : ?>
								<li><?php echo smena_icon( 'check', 'size-4 shrink-0 text-primary' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $smena_st ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					</article>
				<?php endforeach; ?>
			<?php else : ?>
				<div class="rounded-3xl bg-card p-6 shadow-soft">
					<p class="font-semibold">Još nemaš šablone.</p>
					<p class="mt-1 text-sm text-muted-foreground">Počni od predloženih (sala, kuhinja, šank) i prilagodi ih svom lokalu.</p>
				</div>
			<?php endif; ?>
			<?php echo smena_form_open( 'smena_sabloni' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<input type="hidden" name="akcija" value="predlozi">
				<button type="submit" class="smena-link">+ Dodaj predložene šablone</button>
			</form>
		</section>

		<aside id="sablon-forma" class="rounded-3xl bg-card p-5 shadow-soft lg:sticky lg:top-24 lg:self-start">
			<h2 class="font-display text-xl font-semibold"><?php echo $smena_trenut['id'] ? 'Izmeni šablon' : 'Novi šablon'; ?></h2>
			<?php echo smena_form_open( 'smena_sabloni', 'class="mt-4 flex flex-col gap-4"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<input type="hidden" name="akcija" value="sacuvaj"><input type="hidden" name="id" value="<?php echo esc_attr( $smena_trenut['id'] ); ?>">
				<div class="smena-field">
					<label class="smena-label" for="s-naziv">Naziv šablona</label>
					<input id="s-naziv" name="naziv" class="smena-input" maxlength="60" required value="<?php echo esc_attr( $smena_trenut['naziv'] ); ?>" placeholder="npr. Proslave – dužnosti">
				</div>
				<fieldset class="smena-field">
					<legend class="smena-label">Vrsta liste</legend>
					<div class="smena-chips">
						<?php foreach ( $smena_vrste as $smena_v => $smena_n ) : ?>
							<label class="smena-chip-check"><input type="radio" name="vrsta" value="<?php echo esc_attr( $smena_v ); ?>" <?php checked( $smena_trenut['vrsta'], $smena_v ); ?>><span><?php echo esc_html( $smena_n ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<div class="smena-field">
					<label class="smena-label" for="s-stavke">Stavke – svaka u novom redu</label>
					<textarea id="s-stavke" name="stavke" rows="7" class="smena-input" required placeholder="Sanitarna knjižica&#10;Bela košulja&#10;Crne pantalone"><?php echo esc_textarea( implode( "\n", $smena_trenut['stavke'] ) ); ?></textarea>
					<p class="smena-help">Najviše <?php echo (int) SMENA_SABLON_STAVKI; ?> stavki.</p>
				</div>
				<button type="submit" class="smena-btn">Sačuvaj šablon</button>
				<?php if ( $smena_trenut['id'] ) : ?>
					<a class="smena-link self-center" href="<?php echo esc_url( smena_page_url( 'sabloni' ) ); ?>">Odustani</a>
				<?php endif; ?>
			</form>
		</aside>
	</div>
</div>
