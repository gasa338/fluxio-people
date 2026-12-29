<?php
/**
 * Obaveštenja o poslovima (Job Alert) – tabela kao u dizajnu + forma za novo obaveštenje.
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

if ( 'radnik' !== smena_current_role() ) {
	echo '<div class="rounded-3xl bg-card p-6 shadow-soft"><p>Obaveštenja o poslovima su za radnike.</p></div>';
	return;
}
$smena_lista = smena_obavestenja();
?>
<div class="flex flex-col gap-6 pt-2">
	<div class="flex flex-wrap items-end justify-between gap-3">
		<div>
			<h1 class="smena-dash-naslov">Obaveštenja o poslovima</h1>
			<?php echo smena_pomoc_link( 'obavestenja-o-poslovima', 'Kako rade obaveštenja?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
			<p class="mt-1 text-sm text-muted-foreground">Sačuvaj pretragu – javljamo ti imejlom kad se pojave novi oglasi.</p>
		</div>
		<button type="button" class="smena-btn-dark" data-fioka-otvori="novo-obavestenje" aria-controls="novo-obavestenje">+ Novo obaveštenje</button>
	</div>

	<div class="overflow-hidden rounded-3xl bg-card p-3 shadow-soft md:p-6">
		<?php if ( $smena_lista ) : ?>
			<!-- Desktop: tabela; mobilni: kartice (ista HTML struktura, različit raspored) -->
			<table class="smena-tabela hidden md:table">
				<thead><tr><th>Naziv</th><th>Uslovi</th><th>Oglasa</th><th>Učestalost</th><th class="text-right">Akcije</th></tr></thead>
				<tbody>
					<?php foreach ( $smena_lista as $smena_k => $smena_o ) : ?>
						<?php $smena_url = add_query_arg( array_filter( smena_obavestenje_filteri( $smena_o ) ), smena_page_url( 'berza-poslova' ) ); ?>
						<tr>
							<td class="font-semibold"><?php echo esc_html( $smena_o['naziv'] ); ?></td>
							<td>
								<?php if ( $smena_o['vrsta'] ) : ?>
									<span class="block text-xs font-semibold <?php echo in_array( $smena_o['vrsta'], array( 'vise-smena', 'sezona' ), true ) ? 'text-success-foreground' : 'text-warning-foreground'; ?>"><?php echo esc_html( smena_vrste_angazovanja()[ $smena_o['vrsta'] ] ); ?></span>
								<?php endif; ?>
								<span class="block"><?php echo esc_html( implode( ' · ', array_filter( array( $smena_o['zanimanje'] ? smena_zanimanja()[ $smena_o['zanimanje'] ] : 'Sva zanimanja', $smena_o['grad'] ? $smena_o['grad'] : 'cela Srbija' ) ) ) ); ?></span>
							</td>
							<td><a class="smena-link" href="<?php echo esc_url( $smena_url ); ?>"><?php echo (int) smena_obavestenje_broj( $smena_o ); ?> pronađeno</a></td>
							<td><?php echo esc_html( smena_obavestenja_ucestalosti()[ $smena_o['ucestalost'] ] ); ?></td>
							<td class="text-right">
								<?php echo smena_form_open( 'smena_obavestenja', 'class="inline" onsubmit="return confirm(\'Obrisati obaveštenje?\')"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									<button type="submit" name="obrisi" value="<?php echo esc_attr( $smena_k ); ?>" class="smena-ikona-dugme ml-auto" aria-label="Obriši obaveštenje <?php echo esc_attr( $smena_o['naziv'] ); ?>"><?php echo smena_icon( 'kanta', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<ul class="flex flex-col divide-y divide-border md:hidden">
				<?php foreach ( $smena_lista as $smena_k => $smena_o ) : ?>
					<li class="flex items-center gap-3 p-3">
						<div class="min-w-0 flex-1">
							<p class="font-semibold"><?php echo esc_html( $smena_o['naziv'] ); ?></p>
							<p class="text-sm text-muted-foreground"><?php echo esc_html( implode( ' · ', array_filter( array( $smena_o['vrsta'] ? smena_vrste_angazovanja()[ $smena_o['vrsta'] ] : '', $smena_o['grad'], smena_obavestenja_ucestalosti()[ $smena_o['ucestalost'] ] ) ) ) ); ?></p>
							<a class="smena-link" href="<?php echo esc_url( add_query_arg( array_filter( smena_obavestenje_filteri( $smena_o ) ), smena_page_url( 'berza-poslova' ) ) ); ?>"><?php echo (int) smena_obavestenje_broj( $smena_o ); ?> pronađeno →</a>
						</div>
						<?php echo smena_form_open( 'smena_obavestenja', 'onsubmit="return confirm(\'Obrisati obaveštenje?\')"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<button type="submit" name="obrisi" value="<?php echo esc_attr( $smena_k ); ?>" class="smena-ikona-dugme" aria-label="Obriši obaveštenje"><?php echo smena_icon( 'kanta', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="p-4 text-muted-foreground">Nemaš obaveštenja. Napravi prvo – npr. „Barmen, Novi Sad, dnevno".</p>
		<?php endif; ?>
	</div>

	<?php /* Lokali koje radnik prati – imejl kad objave nov oglas (dashboard/inc/pracenje.php). */ ?>
	<?php $smena_prati = array_filter( smena_pracenja(), fn( $id ) => 'publish' === get_post_status( $id ) ); ?>
	<section class="rounded-3xl bg-card p-5 shadow-soft md:p-6" aria-labelledby="pracenje-naslov">
		<h2 id="pracenje-naslov" class="font-display text-xl font-semibold">Lokali koje pratiš</h2>
		<p class="mt-1 text-sm text-muted-foreground">Kad neki od njih objavi nov oglas, stiže ti imejl. Lokal zapratiš dugmetom „Prati lokal“ na njegovom profilu.</p>
		<?php if ( $smena_prati ) : ?>
			<ul class="mt-4 flex flex-col divide-y divide-border">
				<?php foreach ( $smena_prati as $smena_l ) : ?>
					<li class="flex items-center gap-3 py-3">
						<?php echo smena_avatar( $smena_l, 'size-11 text-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div class="min-w-0 flex-1">
							<a class="block truncate font-semibold text-foreground no-underline hover:text-primary" href="<?php echo esc_url( get_permalink( $smena_l ) ); ?>"><?php echo esc_html( get_the_title( $smena_l ) ); ?></a>
							<span class="text-xs text-muted-foreground"><?php echo esc_html( trim( smena_label( smena_tipovi_lokala(), smena_meta( $smena_l, 'tip_lokala' ) ) . ' · ' . smena_meta( $smena_l, 'grad' ), ' ·' ) ); ?></span>
						</div>
						<?php echo smena_prati_dugme( $smena_l, 'shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="mt-4 text-sm text-muted-foreground">Ne pratiš nijedan lokal. <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'lokali' ) ); ?>">Pogledaj lokale →</a></p>
		<?php endif; ?>
	</section>
</div>

<!-- Novo obaveštenje: fioka sleva (isto ponašanje kao filteri) -->
<div class="smena-fioka-pozadina" data-fioka-pozadina="novo-obavestenje"></div>
<aside id="novo-obavestenje" class="smena-fioka flex flex-col gap-4 p-6" data-fioka aria-label="Novo obaveštenje">
	<div class="flex items-center justify-between">
		<h2 class="font-display text-xl font-semibold">Novo obaveštenje</h2>
		<button type="button" class="smena-ikona-dugme" data-fioka-zatvori aria-label="Zatvori"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<?php echo smena_form_open( 'smena_obavestenja', 'class="flex flex-col gap-4"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div><label class="smena-label" for="o-naziv">Naziv</label><input id="o-naziv" name="naziv" class="smena-input" maxlength="60" placeholder="npr. Vikend šank"></div>
		<div>
			<label class="smena-label" for="o-zanimanje">Zanimanje</label>
			<select id="o-zanimanje" name="zanimanje" class="smena-input">
				<option value="">Sva zanimanja</option>
				<?php foreach ( smena_zanimanja() as $smena_v => $smena_l ) : ?>
					<option value="<?php echo esc_attr( $smena_v ); ?>" <?php selected( in_array( $smena_v, (array) smena_meta( smena_current_profile_id(), 'zanimanje', array() ), true ) ); ?>><?php echo esc_html( $smena_l ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div><label class="smena-label" for="o-grad">Grad</label><input id="o-grad" name="grad" class="smena-input" maxlength="60" value="<?php echo esc_attr( trim( explode( ',', (string) smena_meta( smena_current_profile_id(), 'grad' ) )[0] ) ); ?>" placeholder="Prazno = cela Srbija"></div>
		<div>
			<label class="smena-label" for="o-vrsta">Vrsta angažovanja</label>
			<select id="o-vrsta" name="vrsta" class="smena-input">
				<option value="">Sve vrste</option>
				<?php foreach ( smena_vrste_angazovanja() as $smena_v => $smena_l ) : ?>
					<option value="<?php echo esc_attr( $smena_v ); ?>"><?php echo esc_html( $smena_l ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<fieldset>
			<legend class="smena-label">Koliko često</legend>
			<div class="smena-chips">
				<?php foreach ( smena_obavestenja_ucestalosti() as $smena_v => $smena_l ) : ?>
					<label class="smena-chip-check"><input type="radio" name="ucestalost" value="<?php echo esc_attr( $smena_v ); ?>" <?php checked( 'dnevno', $smena_v ); ?>><span><?php echo esc_html( $smena_l ); ?></span></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<button type="submit" class="smena-btn">Sačuvaj obaveštenje</button>
		<p class="smena-help">Imejl stiže samo kad ima novih oglasa. Najviše <?php echo (int) SMENA_OBAVESTENJA_MAX; ?> obaveštenja.</p>
	</form>
</aside>
