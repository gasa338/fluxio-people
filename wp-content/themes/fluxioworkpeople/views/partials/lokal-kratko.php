<?php
/**
 * Kratak pregled lokala (poslodavca) – na oglasu, da radnik brzo vidi s kim radi.
 * Podaci dolaze sa profila lokala; ceo profil je na linku ispod.
 *
 * @var int $lokal_id
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_broj   = (int) smena_meta( $lokal_id, 'broj_ocena', 0 );
$smena_podaci = array_filter(
	array(
		'Kuhinja'     => smena_meta( $lokal_id, 'tip_kuhinje' ),
		'Šank i pića' => smena_meta( $lokal_id, 'tip_sanka' ),
		'Događaji'    => smena_meta( $lokal_id, 'dogadjaji' ),
		'Pouzdanost'  => smena_pouzdanost_text( $lokal_id ),
	)
);
$smena_opis = wp_strip_all_tags( get_post_field( 'post_content', $lokal_id ) );
?>
<section class="smena-card flex flex-col gap-3 p-5 sm:p-6" aria-label="O lokalu">
	<div class="flex items-center gap-3">
		<?php echo smena_avatar( $lokal_id, 'size-14 text-lg' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="min-w-0">
			<p class="smena-kicker">O lokalu</p>
			<p class="truncate text-lg font-medium text-gray-800"><?php echo esc_html( get_the_title( $lokal_id ) ); ?></p>
			<p class="text-sm text-grey-46">
				<?php echo esc_html( smena_label( smena_tipovi_lokala(), smena_meta( $lokal_id, 'tip_lokala' ) ) ); ?>
				<?php echo smena_meta( $lokal_id, 'grad' ) ? ' · ' . esc_html( smena_meta( $lokal_id, 'grad' ) ) : ''; ?>
			</p>
		</div>
		<div class="ml-auto flex shrink-0 items-center gap-1 rounded-xl bg-lime-200 px-2 py-1 text-sm font-medium text-teal-900">
			<?php echo smena_icon( 'star', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo $smena_broj ? esc_html( number_format( (float) smena_meta( $lokal_id, 'prosek' ), 1, ',', '' ) . ' (' . $smena_broj . ')' ) : 'Nov'; ?>
		</div>
	</div>

	<?php if ( $smena_podaci ) : ?>
		<dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
			<?php foreach ( $smena_podaci as $smena_dt => $smena_dd ) : ?>
				<dt class="text-grey-46"><?php echo esc_html( $smena_dt ); ?></dt>
				<dd class="font-medium text-gray-800"><?php echo esc_html( $smena_dd ); ?></dd>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>

	<?php if ( $smena_opis ) : ?>
		<p class="line-clamp-2 text-sm text-grey-46"><?php echo esc_html( $smena_opis ); ?></p>
	<?php endif; ?>

	<div class="flex flex-wrap items-center justify-between gap-3">
		<a class="smena-link" href="<?php echo esc_url( get_permalink( $lokal_id ) ); ?>">Ceo profil lokala i sve ocene →</a>
		<?php echo smena_prati_dugme( $lokal_id ); // phpcs:ignore WordPress.Security.EscapeOutput -- Praćenje lokala (dashboard/inc/pracenje.php). ?>
	</div>
</section>
