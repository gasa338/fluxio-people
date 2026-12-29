<?php
/**
 * Kartica "CV" na profilu radnika: osnovni podaci (poslednje radno mesto, obrazovanje, jezici…)
 * i dugme koje otvara ceo CV u iskačućem prozoru.
 *
 * Promenljive: $radnik_id, $pristup.
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_svoj = smena_profile_user_id( $radnik_id ) === get_current_user_id();

if ( ! smena_cv_ima( $radnik_id ) ) {
	if ( $smena_svoj ) {
		echo '<section id="cv" class="smena-card flex flex-col gap-2 p-5 sm:p-6"><h2 class="text-base font-medium">CV</h2><p class="smena-help">Još nemaš CV. Lokali češće zovu radnike sa popunjenim iskustvom.</p><a class="smena-link" href="' . esc_url( smena_page_url( 'cv' ) ) . '">Napravi CV →</a></section>';
	}
	return;
}

$smena_redovi = smena_cv_sazetak( $radnik_id );
$smena_p      = smena_cv_podaci( $radnik_id );
?>
<section id="cv" class="smena-card flex flex-col gap-4 p-5 sm:p-6" aria-labelledby="cv-naslov">
	<div class="flex items-center justify-between gap-3">
		<h2 id="cv-naslov" class="text-base font-medium">CV</h2>
		<?php if ( $smena_svoj ) : ?>
			<a class="smena-link text-sm" href="<?php echo esc_url( smena_page_url( 'cv' ) ); ?>">Izmeni CV (<?php echo (int) smena_cv_popunjenost( $radnik_id ); ?>%)</a>
		<?php endif; ?>
	</div>

	<?php if ( smena_cv_popunjeno( $smena_p['sazetak'] ) ) : ?>
		<p class="line-clamp-3 text-base text-muted-foreground"><?php echo esc_html( $smena_p['sazetak'] ); ?></p>
	<?php endif; ?>

	<?php if ( $smena_redovi ) : ?>
		<dl class="grid gap-3 sm:grid-cols-2">
			<?php foreach ( $smena_redovi as $smena_r ) : ?>
				<div class="flex flex-col gap-0.5">
					<dt class="text-xs font-bold tracking-wide text-muted-foreground uppercase"><?php echo esc_html( $smena_r['naziv'] ); ?></dt>
					<dd class="text-sm"><?php echo esc_html( $smena_r['tekst'] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>

	<button type="button" class="smena-btn-outline sm:w-auto sm:self-start" data-cv-otvori="cv-ceo">Pogledaj ceo CV</button>

	<dialog id="cv-ceo" class="smena-dialog" aria-labelledby="cv-ceo-naslov">
		<div class="mb-5 flex items-start justify-between gap-3">
			<div>
				<p class="smena-kicker">CV</p>
				<h2 id="cv-ceo-naslov" class="font-display text-2xl font-bold"><?php echo esc_html( get_the_title( $radnik_id ) ); ?></h2>
			</div>
			<button type="button" class="smena-btn-outline smena-btn-sm w-auto" data-cv-zatvori aria-label="Zatvori">✕</button>
		</div>
		<?php echo smena_view( 'cv/views/pregled', array( 'radnik_id' => $radnik_id, 'pristup' => $pristup ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</dialog>
</section>
