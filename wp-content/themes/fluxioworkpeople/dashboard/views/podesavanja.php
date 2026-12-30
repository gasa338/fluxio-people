<?php
/**
 * Podešavanja naloga: imejl za prijavu i lozinka + promotivni imejlovi (saglasnost – pravno/inc/saglasnost.php).
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_user = wp_get_current_user();
?>
<div class="flex flex-col gap-6 pt-2">
	<h1 class="smena-dash-naslov">Podešavanja naloga</h1>
	<?php echo smena_pomoc_link( 'obavestenja-i-imejlovi', 'Koja obaveštenja stižu?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>

	<div class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
		<?php echo smena_form_open( 'smena_podesavanja', 'class="flex flex-col gap-5 rounded-3xl bg-card p-5 shadow-soft md:p-8"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="grid gap-4 md:grid-cols-2">
				<div class="md:col-span-2">
					<label class="smena-label" for="n-email">Imejl za prijavu</label>
					<input id="n-email" type="email" name="email" class="smena-input" value="<?php echo esc_attr( $smena_user->user_email ); ?>" autocomplete="email">
					<p class="smena-help">Na ovu adresu stižu poruke iz četa, podsetnici i računi.</p>
				</div>
				<div>
					<label class="smena-label" for="n-nova">Nova lozinka</label>
					<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'n-nova', 'name' => 'nova', 'autocomplete' => 'new-password', 'minlength' => 8, 'required' => false, 'placeholder' => 'Prazno = bez promene' ) ); ?>
				</div>
				<div>
					<label class="smena-label" for="n-nova2">Ponovi novu lozinku</label>
					<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'n-nova2', 'name' => 'nova2', 'autocomplete' => 'new-password', 'minlength' => 8, 'required' => false, 'potvrda' => 'n-nova' ) ); ?>
				</div>
			</div>
			<div class="rounded-2xl bg-secondary p-4">
				<label class="smena-label" for="n-trenutna">Trenutna lozinka *</label>
				<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'n-trenutna', 'name' => 'trenutna', 'autocomplete' => 'current-password' ) ); ?>
				<p class="smena-help">Potrebna za svaku izmenu, radi tvoje sigurnosti.</p>
			</div>
			<button type="submit" class="smena-btn sm:w-auto sm:self-start">Sačuvaj izmene</button>
		</form>

		<div class="flex flex-col gap-5 self-start">
		<?php if ( function_exists( 'smena_promo_saglasan' ) ) : ?>
			<?php // Saglasnost za promotivne imejlove (pravno/inc/saglasnost.php) – daje se i povlači jednako lako. ?>
			<?php echo smena_form_open( 'smena_promo_mejl', 'class="flex flex-col gap-3 rounded-3xl bg-card p-5 shadow-soft md:p-7"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<h2 class="font-display text-lg font-semibold">Imejlovi</h2>
				<label class="smena-check text-sm"><input type="checkbox" name="promo" value="1" <?php checked( smena_promo_saglasan( $smena_user->ID ) ); ?>> <span><strong>Promotivni imejlovi</strong> – novosti, popusti i akcije Tezgarenja.</span></label>
				<p class="smena-help">Obaveštenja o porukama, smenama, pretplati i računima stižu uvek – ona nisu promotivna. <a class="smena-link" href="<?php echo esc_url( smena_page_url( 'politika-privatnosti' ) . '#promotivni-imejlovi' ); ?>">Više o imejlovima</a></p>
				<button type="submit" class="smena-btn-outline sm:w-auto sm:self-start">Sačuvaj</button>
			</form>
		<?php endif; ?>

		<div class="flex flex-col gap-3 rounded-3xl bg-card p-5 shadow-soft md:p-7">
			<h2 class="font-display text-lg font-semibold">Ostalo</h2>
			<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>">Ime, fotografija i podaci profila →</a>
			<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'istorija' ) ); ?>">Preuzmi svoje podatke (CSV) →</a>
			<?php if ( function_exists( 'smena_wc_uplate_url' ) ) : ?>
				<a class="smena-link" href="<?php echo esc_url( smena_wc_uplate_url() ); ?>">Moje uplate i računi →</a>
			<?php endif; ?>
			<a class="smena-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Odjavi se →</a>
			<p class="smena-help mt-2">Nalog je aktivan na jednom uređaju – prijava na drugom odjavljuje ovaj.</p>
		</div>
		</div>
	</div>
</div>
