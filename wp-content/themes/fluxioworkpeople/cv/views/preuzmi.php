<?php
/**
 * Poslednji korak CV-a: izbor šablona i preuzimanje PDF-a (plaćeno – cv/inc/pdf.php).
 *
 * Promenljive: $radnik_id, $nazad (ključ prethodnog koraka).
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_pristup = smena_cv_pdf_pristup( $radnik_id );
$smena_ima     = smena_cv_ima( $radnik_id );
$smena_cena    = smena_cena( SMENA_CV_PDF_PAKET );
$smena_do      = (string) smena_meta( $radnik_id, 'cv_pdf_do' );
$smena_izabran = (string) get_user_meta( get_current_user_id(), 'smena_cv_sablon', true );
$smena_sabloni = smena_cv_sabloni();
if ( ! isset( $smena_sabloni[ $smena_izabran ] ) ) {
	$smena_izabran = (string) array_key_first( $smena_sabloni );
}
$smena_ceka = ( ! $smena_pristup && smena_woo_aktivan() && function_exists( 'smena_wc_porudzbina_ceka' ) ) ? smena_wc_porudzbina_ceka( SMENA_CV_PDF_PAKET ) : null;
?>
<section class="smena-card flex flex-col gap-5 p-5 sm:p-6" aria-labelledby="cv-preuzmi">
	<div class="flex flex-col gap-1">
		<p class="smena-kicker">Poslednji korak</p>
		<h2 id="cv-preuzmi" class="font-display text-xl font-bold">Preuzmi CV u PDF-u</h2>
		<p class="smena-help">Izaberi izgled. PDF se pravi od sačuvanog CV-a, spreman za slanje imejlom ili štampu.</p>
	</div>

	<?php if ( ! $smena_ima ) : ?>
		<p class="smena-notice smena-notice-error">Popuni bar sažetak ili jedno radno mesto pa se vrati ovde.</p>
	<?php endif; ?>

	<?php echo smena_form_open( 'smena_cv_pdf', 'class="flex flex-col gap-5" id="cv-pdf-forma"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<fieldset>
			<legend class="smena-label mb-3">Šablon</legend>
			<div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
				<?php foreach ( $smena_sabloni as $smena_k => $smena_s ) : ?>
					<?php $smena_slika = SMENA_CV_DIR . '/assets/sabloni/' . $smena_k . '.png'; ?>
					<label class="group flex cursor-pointer flex-col gap-2">
						<input type="radio" name="sablon" value="<?php echo esc_attr( $smena_k ); ?>" class="peer sr-only" <?php checked( $smena_k, $smena_izabran ); ?>>
						<span class="block overflow-hidden rounded-xl border-2 border-border bg-white shadow-soft transition peer-checked:border-primary peer-checked:ring-4 peer-checked:ring-primary/20 peer-focus-visible:ring-4 peer-focus-visible:ring-primary/40">
							<?php if ( file_exists( $smena_slika ) ) : ?>
								<img src="<?php echo esc_url( SMENA_CV_URI . '/assets/sabloni/' . $smena_k . '.png?v=' . filemtime( $smena_slika ) ); ?>" alt="<?php echo esc_attr( 'Izgled šablona ' . $smena_s['naziv'] ); ?>" class="block aspect-[210/297] w-full object-cover object-top" loading="lazy" width="397" height="561">
							<?php else : ?>
								<span class="grid aspect-[210/297] place-items-center text-sm text-muted-foreground"><?php echo esc_html( $smena_s['naziv'] ); ?></span>
							<?php endif; ?>
						</span>
						<span class="text-sm font-bold peer-checked:text-primary"><?php echo esc_html( $smena_s['naziv'] ); ?></span>
						<span class="-mt-1 text-xs text-muted-foreground"><?php echo esc_html( $smena_s['opis'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<?php if ( $smena_pristup ) : ?>
			<div class="flex flex-col gap-2 rounded-2xl bg-secondary p-4">
				<button type="submit" class="smena-btn" <?php disabled( ! $smena_ima ); ?>>Preuzmi PDF</button>
				<p class="smena-help m-0 text-center">
					<?php if ( smena_cv_pdf_promo() ) : ?>
						Besplatno tokom promo perioda <?php echo esc_html( smena_promo_do_tekst() ); ?>.
					<?php else : ?>
						Plaćeno – preuzimaš koliko puta želiš, u svim šablonima, i posle izmena CV-a, do <?php echo esc_html( smena_datum_dugo( $smena_do ) ); ?>
					<?php endif; ?>
				</p>
			</div>
		<?php endif; ?>
	</form>

	<?php if ( ! $smena_pristup ) : ?>
		<div class="flex flex-col gap-3 rounded-2xl border border-primary/30 bg-secondary p-4">
			<p class="font-display text-2xl font-bold text-primary"><?php echo esc_html( smena_rsd( $smena_cena ) ); ?> <span class="font-sans text-base font-normal text-muted-foreground">jednom</span></p>
			<p class="text-sm text-secondary-foreground">Posle uplate <?php echo (int) SMENA_CV_PDF_DANA; ?> dana preuzimaš CV u PDF-u koliko puta želiš, u svim šablonima – i posle svake izmene.</p>
			<?php if ( $smena_ceka ) : ?>
				<p class="smena-notice">Porudžbina #<?php echo (int) $smena_ceka->get_id(); ?> čeka uplatu. Preuzimanje se otključava čim uplata legne. <a class="smena-link" href="<?php echo esc_url( smena_wc_uplate_url() ); ?>">Uputstvo za uplatu →</a></p>
			<?php elseif ( smena_woo_aktivan() && function_exists( 'smena_kupi_form' ) ) : ?>
				<?php echo smena_kupi_form( SMENA_CV_PDF_PAKET, 'Plati ' . smena_rsd( $smena_cena ) . ' i preuzmi' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="smena-help m-0">Pouzećem ili uplatom na račun. Šablon možeš da izabereš i posle uplate.</p>
			<?php else : ?>
				<p class="smena-help m-0">Plaćanje trenutno nije dostupno. Pokušaj kasnije.</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $nazad ) : ?>
		<button type="submit" form="cv-nazad" class="smena-link self-start">← Nazad na CV</button>
	<?php endif; ?>
</section>
<?php if ( $nazad ) : ?>
	<?php // Nazad bez čuvanja (na ovom koraku nema izmena u formi CV-a). ?>
	<form id="cv-nazad" method="get" action="<?php echo esc_url( smena_page_url( 'cv' ) ); ?>" hidden><input type="hidden" name="korak" value="<?php echo esc_attr( $nazad ); ?>"></form>
<?php endif; ?>
