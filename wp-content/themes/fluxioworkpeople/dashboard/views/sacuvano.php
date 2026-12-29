<?php
/**
 * Sačuvano: radnik → sačuvani oglasi, poslodavac → sačuvani radnici.
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_uloga = smena_current_role();
$smena_ids   = smena_sacuvano_ids();
$smena_radn  = 'poslodavac' === $smena_uloga;
?>
<div class="flex flex-col gap-6 pt-2">
	<div class="flex flex-wrap items-end justify-between gap-3">
		<h1 class="smena-dash-naslov"><?php echo $smena_radn ? 'Sačuvani radnici' : 'Sačuvani oglasi'; ?></h1>
		<span class="text-sm font-semibold text-muted-foreground"><?php echo count( $smena_ids ); ?> sačuvano</span>
	</div>

	<?php if ( ! $smena_ids ) : ?>
		<div class="flex flex-col items-start gap-3 rounded-3xl bg-card p-6 shadow-soft md:p-8">
			<p class="text-muted-foreground"><?php echo $smena_radn ? 'Klikni na srce na kartici radnika u berzi da ga sačuvaš za kasnije.' : 'Klikni na oznaku na kartici oglasa da ga sačuvaš za kasnije.'; ?></p>
			<a class="smena-btn-dark" href="<?php echo esc_url( smena_page_url( $smena_radn ? 'berza-radnika' : 'berza-poslova' ) ); ?>"><?php echo $smena_radn ? 'Berza radnika' : 'Berza poslova'; ?></a>
		</div>
	<?php endif; ?>

	<div class="flex flex-col gap-4">
		<?php foreach ( $smena_ids as $smena_id ) : ?>
			<?php if ( $smena_radn ) : ?>
				<?php
				$smena_pristup = smena_vidi_kontakt_radnika( $smena_id );
				$smena_spec    = array_slice( (array) smena_meta( $smena_id, 'specijalizacije', array() ), 0, 3 );
				?>
				<article class="grid grid-cols-[auto_1fr_auto] items-center gap-4 rounded-3xl bg-card p-4 shadow-soft md:grid-cols-[auto_1.4fr_1fr_1fr_auto] md:p-6">
					<?php echo smena_logo_html( $smena_id, 'size-14 text-lg md:size-20 md:text-2xl', $smena_pristup ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="min-w-0">
						<a class="font-display text-lg font-semibold text-foreground no-underline hover:text-primary" href="<?php echo esc_url( get_permalink( $smena_id ) ); ?>"><?php echo esc_html( get_the_title( $smena_id ) ); ?></a>
						<p class="text-sm text-muted-foreground"><?php echo esc_html( smena_label( smena_zanimanja(), smena_meta( $smena_id, 'zanimanje' ) ) ); ?></p>
						<?php if ( $smena_spec ) : ?>
							<div class="mt-2 hidden flex-wrap gap-1.5 sm:flex"><?php foreach ( $smena_spec as $smena_s ) : ?><span class="smena-cip"><?php echo esc_html( smena_label( smena_specijalizacije_flat(), $smena_s ) ); ?></span><?php endforeach; ?></div>
						<?php endif; ?>
					</div>
					<div class="hidden md:block">
						<p class="text-sm text-muted-foreground">Dnevnica</p>
						<p class="font-semibold"><?php echo $smena_pristup ? esc_html( smena_radnik_raspon_tekst( $smena_id ) ? smena_radnik_raspon_tekst( $smena_id ) : '–' ) : '🔒 uz pretplatu'; ?></p>
					</div>
					<div class="hidden md:block">
						<p class="text-sm text-muted-foreground">Lokacija</p>
						<p class="font-semibold"><?php echo esc_html( smena_meta( $smena_id, 'grad' ) ); ?></p>
					</div>
					<div class="flex items-center gap-2">
						<a class="smena-ikona-dugme" href="<?php echo esc_url( get_permalink( $smena_id ) ); ?>" aria-label="Pogledaj profil"><?php echo smena_icon( 'oko', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
						<?php echo smena_sacuvano_dugme( $smena_id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</article>
			<?php else : ?>
				<?php $smena_lokal = (int) smena_meta( $smena_id, 'poslodavac_id' ); ?>
				<article class="grid grid-cols-[auto_1fr_auto] items-center gap-4 rounded-3xl bg-card p-4 shadow-soft md:grid-cols-[auto_1.4fr_1fr_1fr_auto] md:p-6">
					<?php echo smena_logo_html( $smena_lokal, 'size-14 text-lg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="min-w-0">
						<?php echo smena_view( 'partials/vrsta-oznaka', array( 'oglas_id' => $smena_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<a class="mt-1 block font-display text-lg font-semibold text-foreground no-underline hover:text-primary" href="<?php echo esc_url( get_permalink( $smena_id ) ); ?>"><?php echo esc_html( get_the_title( $smena_id ) ); ?></a>
						<p class="text-sm text-muted-foreground"><?php echo esc_html( get_the_title( $smena_lokal ) ); ?></p>
					</div>
					<div class="hidden md:block">
						<p class="text-sm text-muted-foreground">Termin</p>
						<p class="font-semibold"><?php echo esc_html( smena_datum_kratko( smena_meta( $smena_id, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $smena_id, 'vreme_od' ), smena_meta( $smena_id, 'vreme_do' ) ) ); ?></p>
					</div>
					<div class="hidden md:block">
						<p class="text-sm text-muted-foreground">Naknada</p>
						<p class="font-semibold"><?php echo esc_html( smena_rsd( smena_meta( $smena_id, 'naknada', 0 ) ) ); ?></p>
					</div>
					<div class="flex items-center gap-2">
						<a class="<?php echo esc_attr( smena_oglas_dugme_klasa( $smena_id ) ); ?> hidden sm:inline-flex" href="<?php echo esc_url( get_permalink( $smena_id ) ); ?>"><?php echo esc_html( smena_oglas_dugme_tekst( $smena_id ) ); ?></a>
						<?php echo smena_sacuvano_dugme( $smena_id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</article>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
</div>
