<?php
/**
 * Ceo CV radnika (sadržaj iskačućeg prozora na profilu).
 *
 * Promenljive: $radnik_id, $pristup (da li korisnik vidi privatna polja).
 * Prikazuje sve sekcije iz strukture redom; prazne sekcije se preskaču.
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_p = smena_cv_podaci( $radnik_id );
?>
<div class="flex flex-col gap-6">
	<?php foreach ( smena_cv_struktura() as $smena_sk => $smena_sekcija ) : ?>
		<?php
		ob_start();
		foreach ( $smena_sekcija['polja'] as $smena_k => $smena_polje ) {
			$smena_v = isset( $smena_p[ $smena_k ] ) ? $smena_p[ $smena_k ] : '';
			if ( isset( $smena_polje['profil'] ) && 'naslov' === $smena_polje['profil'] ) {
				continue; // Ime je već u naslovu prozora.
			}

			if ( 'ponavljanje' === $smena_polje['tip'] ) {
				foreach ( (array) $smena_v as $smena_red ) {
					$smena_podpolja = $smena_polje['polja'];
					$smena_naslov   = '';
					$smena_detalji  = array();
					if ( isset( $smena_podpolja['od'] ) ) {
						// Radno mesto: pozicija · objekat, lokacija, period, zadaci.
						echo '<div class="flex flex-col gap-1 border-l-2 border-primary/40 pl-4">';
						echo '<p class="font-bold">' . esc_html( trim( $smena_red['pozicija'] . ' · ' . $smena_red['objekat'], ' ·' ) ) . '</p>';
						echo '<p class="text-sm text-muted-foreground">' . esc_html( trim( smena_cv_period( $smena_red ) . ( $smena_red['lokacija'] ? ' · ' . $smena_red['lokacija'] : '' ), ' ·' ) ) . '</p>';
						if ( ! empty( $smena_red['zadaci'] ) ) {
							echo '<ul class="mt-1 list-disc pl-5 text-sm">';
							foreach ( array_filter( array_map( 'trim', explode( "\n", $smena_red['zadaci'] ) ) ) as $smena_z ) {
								echo '<li>' . esc_html( ltrim( $smena_z, '-•* ' ) ) . '</li>';
							}
							echo '</ul>';
						}
						echo '</div>';
						continue;
					}
					// Ostala ponavljanja (škole, jezici): sva podpolja u jednom redu.
					foreach ( $smena_podpolja as $smena_pk => $smena_pp ) {
						$smena_t = smena_cv_vrednost_tekst( $smena_pp, isset( $smena_red[ $smena_pk ] ) ? $smena_red[ $smena_pk ] : '' );
						if ( '' !== $smena_t ) {
							$smena_detalji[] = $smena_t;
						}
					}
					if ( $smena_detalji ) {
						echo '<p><span class="font-bold">' . esc_html( array_shift( $smena_detalji ) ) . '</span>' . ( $smena_detalji ? ' <span class="text-muted-foreground">· ' . esc_html( implode( ' · ', $smena_detalji ) ) . '</span>' : '' ) . '</p>';
					}
				}
				continue;
			}

			$smena_t = smena_cv_vrednost_tekst( $smena_polje, $smena_v, $smena_p, $smena_k, $pristup );
			if ( 'number' === $smena_polje['tip'] && '' !== $smena_t ) {
				$smena_t = str_replace( '.', ',', $smena_t ) . ' ' . smena_plural( (int) $smena_t, 'godina', 'godine', 'godina' );
			}
			if ( '' === $smena_t ) {
				continue;
			}
			if ( 'textarea' === $smena_polje['tip'] ) {
				echo '<p class="whitespace-pre-line">' . esc_html( $smena_t ) . '</p>';
			} else {
				echo '<p class="text-sm"><span class="text-muted-foreground">' . esc_html( $smena_polje['label'] ) . ':</span> ' . esc_html( $smena_t ) . '</p>';
			}
		}
		$smena_html = trim( ob_get_clean() );
		if ( '' === $smena_html ) {
			continue;
		}
		?>
		<section class="flex flex-col gap-3">
			<h3 class="smena-kicker"><?php echo esc_html( preg_replace( '/^\d+\.\s*/', '', $smena_sekcija['naslov'] ) ); ?></h3>
			<?php echo $smena_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escape iznad. ?>
		</section>
	<?php endforeach; ?>

	<?php if ( ! $pristup ) : ?>
		<p class="flex items-center gap-2 text-sm text-muted-foreground"><?php echo smena_icon( 'lock', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Kontakt i lični podaci su vidljivi poslodavcima sa pretplatom.</p>
	<?php endif; ?>
	<?php if ( ! empty( $smena_p['_azurirano'] ) ) : ?>
		<p class="smena-muted">CV ažuriran <?php echo esc_html( smena_datum_dugo( substr( $smena_p['_azurirano'], 0, 10 ) ) ); ?></p>
	<?php endif; ?>
</div>
