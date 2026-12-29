<?php
/**
 * Najbolje ocenjene aktuelne smene – za landing stranicu (blok "smena/ekran" → smena_najnovije).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_q = smena_berza_poslova_query( array(), 1 );
$smena_q = array_slice( $smena_q->posts, 0, 6 );
?>
<div class="flex flex-col gap-4">
	<?php if ( $smena_q ) : ?>
		<div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:gap-5">
			<?php foreach ( $smena_q as $smena_post ) : ?>
				<?php echo smena_view( 'partials/card-oglas', array( 'oglas_id' => $smena_post->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<p class="smena-card p-5 text-grey-46">Nove smene se objavljuju svakodnevno. Napravi profil i označi slobodne dane – lokali će moći da te pozovu.</p>
	<?php endif; ?>
	<a class="smena-btn-outline md:w-auto md:self-start md:px-6" href="<?php echo esc_url( smena_page_url( 'berza-poslova' ) ); ?>">Pogledaj sve smene na berzi poslova →</a>
</div>
