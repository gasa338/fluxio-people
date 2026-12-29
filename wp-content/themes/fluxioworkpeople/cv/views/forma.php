<?php
/**
 * Ekran "Moj CV" (/cv/) – samo radnik. Forma U KORACIMA: jedna sekcija iz cv/polja.php = jedan korak,
 * poslednji korak je "Preuzmi PDF" (cv/views/preuzmi.php).
 *
 * Svaki prelazak (Dalje / Nazad / klik na korak) šalje formu i čuva CV – ništa se ne gubi.
 * Sve sekcije su u istoj formi (ostale su sakrivene), pa se uvek čuva ceo CV.
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_role   = smena_current_role();
$smena_profil = smena_current_profile_id();

if ( 'radnik' !== $smena_role || ! $smena_profil ) {
	echo '<div class="smena-container py-10"><div class="smena-card p-6"><p class="smena-lead">CV prave radnici na svom profilu.</p><a class="smena-link" href="' . esc_url( smena_page_url( 'profil' ) ) . '">Idi na profil →</a></div></div>';
	return;
}

$smena_podaci      = smena_cv_podaci( $smena_profil );
$smena_struktura   = smena_cv_struktura();
$smena_koraci      = smena_cv_koraci();
$smena_kljucevi    = array_keys( $smena_koraci );
$smena_korak       = smena_cv_trenutni_korak();
$smena_i           = (int) array_search( $smena_korak, $smena_kljucevi, true );
$smena_pre         = $smena_i > 0 ? $smena_kljucevi[ $smena_i - 1 ] : '';
$smena_posle       = isset( $smena_kljucevi[ $smena_i + 1 ] ) ? $smena_kljucevi[ $smena_i + 1 ] : '';
$smena_popunjenost = smena_cv_popunjenost( $smena_profil );
?>
<div class="smena-container py-6 md:py-12">
	<div class="mx-auto flex max-w-3xl flex-col gap-5">
		<div class="flex flex-col gap-2">
			<a href="<?php echo esc_url( smena_page_url( 'profil' ) ); ?>" class="smena-link inline-flex items-center gap-1"><?php echo smena_icon( 'back', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Profil</a>
			<div class="flex items-end justify-between gap-3">
				<h1 class="smena-h1">Moj CV</h1>
				<?php echo smena_pomoc_link( 'cv-i-pdf', 'Kako se pravi CV?' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Uputstvo (pomoc/). ?>
				<span class="text-sm font-bold text-muted-foreground"><?php echo (int) $smena_popunjenost; ?>% popunjeno</span>
			</div>
		</div>

		<?php echo smena_form_open( 'smena_cv', 'class="flex flex-col gap-5" novalidate data-cv-forma' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input type="hidden" name="bio" value="<?php echo esc_attr( $smena_korak ); ?>">
			<?php // Enter u polju = "Sačuvaj" (ostaje na koraku), a ne klik na prvi korak u traci. ?>
			<button type="submit" name="korak" value="<?php echo esc_attr( $smena_korak ); ?>" class="absolute size-0 overflow-hidden opacity-0" tabindex="-1" aria-hidden="true"></button>

			<!-- Traka koraka: klik na korak čuva i prelazi -->
			<nav aria-label="Koraci CV-a" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0">
				<ol class="flex min-w-max gap-2">
					<?php
					$smena_n = 0;
					foreach ( $smena_koraci as $smena_k => $smena_naziv ) :
						++$smena_n;
						$smena_aktivan = $smena_k === $smena_korak;
						$smena_gotov   = isset( $smena_struktura[ $smena_k ] ) && smena_cv_sekcija_gotova( $smena_struktura[ $smena_k ], $smena_podaci );
						$smena_klasa   = $smena_aktivan ? 'border-primary bg-primary text-primary-foreground' : ( $smena_gotov ? 'border-primary/40 bg-secondary text-secondary-foreground' : 'border-border bg-card text-muted-foreground' );
						?>
						<li>
							<button type="submit" name="korak" value="<?php echo esc_attr( $smena_k ); ?>" class="flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-bold whitespace-nowrap <?php echo esc_attr( $smena_klasa ); ?>" <?php echo $smena_aktivan ? 'aria-current="step"' : ''; ?> data-cv-korak-dugme="<?php echo (int) $smena_n; ?>">
								<span class="grid size-5 place-items-center rounded-full bg-background/30 text-xs"><?php echo $smena_gotov && ! $smena_aktivan ? '✓' : (int) $smena_n; ?></span>
								<?php echo esc_html( $smena_naziv ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ol>
			</nav>

			<?php
			$smena_n = 0;
			foreach ( $smena_struktura as $smena_sk => $smena_sekcija ) :
				++$smena_n;
				?>
				<section class="smena-card flex flex-col gap-4 p-5 sm:p-6" aria-labelledby="cv-<?php echo esc_attr( $smena_sk ); ?>" data-cv-sekcija <?php echo $smena_sk === $smena_korak ? '' : 'hidden'; ?>>
					<div class="flex flex-col gap-1">
						<p class="smena-kicker">Korak <?php echo (int) $smena_n; ?> od <?php echo count( $smena_koraci ); ?></p>
						<h2 id="cv-<?php echo esc_attr( $smena_sk ); ?>" class="font-display text-xl font-bold"><?php echo esc_html( preg_replace( '/^\d+\.\s*/', '', $smena_sekcija['naslov'] ) ); ?></h2>
						<?php if ( ! empty( $smena_sekcija['opis'] ) ) : ?>
							<p class="smena-help"><?php echo esc_html( $smena_sekcija['opis'] ); ?></p>
						<?php endif; ?>
					</div>
					<div class="grid gap-4 sm:grid-cols-2">
						<?php
						foreach ( $smena_sekcija['polja'] as $smena_k => $smena_p ) {
							echo smena_cv_polje_html( 'cv[' . $smena_k . ']', 'cv-' . $smena_k, $smena_p, isset( $smena_podaci[ $smena_k ] ) ? $smena_podaci[ $smena_k ] : '', $smena_podaci, $smena_k ); // phpcs:ignore WordPress.Security.EscapeOutput -- polja se escape-uju u smena_cv_polje_html.
						}
						?>
					</div>
				</section>
			<?php endforeach; ?>

			<?php if ( 'preuzmi' !== $smena_korak ) : ?>
				<p class="smena-notice smena-notice-error" role="alert" data-cv-greska hidden>Popuni polja označena zvezdicom (*) pa idi dalje.</p>
				<!-- Dugmad: na mobilnom uvek vidljiva iznad donjeg menija -->
				<div class="sticky bottom-20 z-10 grid grid-cols-[auto_1fr_auto] items-center gap-2 rounded-2xl border border-border bg-card/95 p-2 shadow-lift backdrop-blur md:bottom-4">
					<?php if ( $smena_pre ) : ?>
						<button type="submit" name="korak" value="<?php echo esc_attr( $smena_pre ); ?>" class="smena-btn-outline w-auto px-4">← Nazad</button>
					<?php else : ?>
						<span></span>
					<?php endif; ?>
					<button type="submit" name="korak" value="<?php echo esc_attr( $smena_korak ); ?>" class="smena-link justify-self-center text-sm">Sačuvaj</button>
					<button type="submit" name="korak" value="<?php echo esc_attr( $smena_posle ); ?>" class="smena-btn w-auto px-5" data-cv-dalje>
						<?php echo 'preuzmi' === $smena_posle ? 'Dalje: PDF →' : 'Dalje →'; ?>
					</button>
				</div>
				<p class="smena-help text-center">Sve se čuva pri svakom prelasku. Privatna polja vide samo poslodavci sa pretplatom.</p>
			<?php endif; ?>
		</form>

		<?php
		if ( 'preuzmi' === $smena_korak ) {
			echo smena_view( 'cv/views/preuzmi', array( 'radnik_id' => $smena_profil, 'nazad' => $smena_pre ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
	</div>
</div>
