<?php
/**
 * Ocene koje je profil dobio – lista ili slajder (profil radnika/lokala).
 *
 * @var int  $profile_id
 * @var int  $limit
 * @var bool $slajder  true = vodoravni slajder sa strelicama
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/ocene-lista', null, array( 'profile_id' => …, 'limit' => …, 'slajder' => … ) ).
$profile_id = $args['profile_id'] ?? null;
$limit      = $args['limit'] ?? null;
$slajder    = $args['slajder'] ?? null;

$smena_ocene   = smena_ocene_za( $profile_id, isset( $limit ) ? $limit : 3 );
$smena_ukupno  = (int) smena_meta( $profile_id, 'broj_ocena', 0 );
$smena_slajder = ! empty( $slajder );

if ( ! $smena_ocene ) : ?>
	<p class="smena-muted">Još nema ocena. Ocene se pojavljuju posle stvarno završenih smena.</p>
	<?php
	return;
endif;
$smena_id = 'ocene-' . (int) $profile_id;
?>
<?php if ( $smena_slajder && count( $smena_ocene ) > 1 ) : ?>
	<div class="flex justify-end gap-2">
		<button type="button" class="smena-ikona-dugme" data-slajder-dugme="nazad" aria-controls="<?php echo esc_attr( $smena_id ); ?>" aria-label="Prethodne ocene">‹</button>
		<button type="button" class="smena-ikona-dugme" data-slajder-dugme="napred" aria-controls="<?php echo esc_attr( $smena_id ); ?>" aria-label="Sledeće ocene">›</button>
	</div>
<?php endif; ?>
<div id="<?php echo esc_attr( $smena_id ); ?>" class="<?php echo $smena_slajder ? 'smena-slajder' : 'flex flex-col gap-3'; ?>">
	<?php foreach ( $smena_ocene as $smena_ocena_id ) : ?>
		<?php
		$smena_od    = (int) smena_meta( $smena_ocena_id, 'od_id' );
		$smena_prij  = (int) smena_meta( $smena_ocena_id, 'prijava_id' );
		$smena_oglas = (int) smena_meta( $smena_prij, 'oglas_id' );
		$smena_tekst = get_post_field( 'post_content', $smena_ocena_id );
		$smena_br    = (float) smena_meta( $smena_ocena_id, 'ocena' );
		?>
		<figure class="flex flex-col gap-3 rounded-2xl border border-border bg-card p-5 sm:p-6">
			<p class="text-base tracking-widest text-[#f2b705]" aria-label="<?php echo esc_attr( 'Ocena ' . number_format( $smena_br, 1, ',', '' ) . ' od 5' ); ?>"><?php echo esc_html( str_repeat( '★', (int) round( $smena_br ) ) . str_repeat( '☆', 5 - (int) round( $smena_br ) ) ); ?></p>
			<?php if ( $smena_tekst ) : ?>
				<blockquote class="text-base leading-7 text-foreground">„<?php echo esc_html( $smena_tekst ); ?>“</blockquote>
			<?php endif; ?>
			<figcaption class="mt-auto flex items-center gap-3">
				<?php echo smena_logo_html( $smena_od, 'size-10 text-xs', 'poslodavac' === get_post_type( $smena_od ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span>
					<span class="block text-sm font-semibold text-foreground"><?php echo esc_html( get_the_title( $smena_od ) ); ?></span>
					<span class="block text-xs text-muted-foreground">Završena smena<?php echo $smena_oglas ? ' · ' . esc_html( smena_datum_dugo( smena_meta( $smena_oglas, 'datum' ) ) ) : ''; ?></span>
				</span>
			</figcaption>
		</figure>
	<?php endforeach; ?>
</div>
<?php if ( $smena_ukupno > count( $smena_ocene ) ) : ?>
	<p class="smena-muted">Prikazano <?php echo (int) count( $smena_ocene ); ?> od <?php echo (int) $smena_ukupno; ?> ocena.</p>
<?php endif; ?>
