<?php
/**
 * Brisanje naloga (uz lozinku i upisanu reč OBRIŠI).
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="flex flex-col gap-6 pt-2">
	<h1 class="smena-dash-naslov">Obriši nalog</h1>

	<div class="grid max-w-3xl gap-5 rounded-3xl bg-card p-5 shadow-soft md:p-8">
		<div class="flex items-start gap-4">
			<span class="grid size-12 shrink-0 place-items-center rounded-full bg-warning text-destructive"><?php echo smena_icon( 'kanta', 'size-6' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<div>
				<h2 class="font-display text-lg font-semibold">Brisanje je trajno</h2>
				<ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-muted-foreground">
					<li>Brišu se nalog, kontakt podaci, fotografija, CV, sačuvano i obaveštenja.</li>
					<li>Profil se više ne prikazuje u pretrazi.</li>
					<li>Dogovorene smene i ocene ostaju kod druge strane kao „Obrisan nalog".</li>
					<li>Plaćeni paketi se ne vraćaju.</li>
				</ul>
				<a class="smena-link mt-3 inline-block" href="<?php echo esc_url( smena_page_url( 'istorija' ) ); ?>">Pre brisanja preuzmi svoje podatke (CSV) →</a>
			</div>
		</div>

		<?php echo smena_form_open( 'smena_obrisi_nalog', 'class="grid gap-4 md:grid-cols-2" onsubmit="return confirm(\'Sigurno brišeš nalog? Ovo ne može da se vrati.\')"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div>
				<label class="smena-label" for="b-potvrda">Upiši OBRIŠI</label>
				<input id="b-potvrda" name="potvrda" class="smena-input" required autocomplete="off" pattern="[Oo][Bb][Rr][Ii][ŠšSs][Ii]">
			</div>
			<div>
				<label class="smena-label" for="b-lozinka">Lozinka</label>
				<?php get_template_part( 'template-parts/polje-lozinka', null, array( 'id' => 'b-lozinka', 'name' => 'lozinka', 'autocomplete' => 'current-password' ) ); ?>
			</div>
			<button type="submit" class="smena-btn bg-destructive hover:bg-destructive/90 md:col-span-2 md:w-auto md:justify-self-start">Trajno obriši nalog</button>
		</form>
	</div>
</div>
