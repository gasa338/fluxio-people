<?php
/**
 * Donja navigacija (samo na mobilnom), po ulozi – vidi smena_nav_items() u inc/ui.php.
 *
 * Aktivna stavka: tamna pilula sa ikonicom u boji limete + podebljan natpis (jasno se vidi gde si).
 * Poslodavac ima istaknuto dugme "Objavi" u sredini.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_role   = smena_current_role();
$smena_active = smena_nav_active();
$smena_unread = ( $smena_role && smena_current_profile_id() ) ? smena_broj_neprocitanih( smena_current_profile_id(), $smena_role ) : 0;
$smena_items  = smena_nav_items();
?>
<nav class="smena-dole" aria-label="Navigacija aplikacije">
	<ul class="grid items-end" style="grid-template-columns: repeat(<?php echo count( $smena_items ); ?>, minmax(0, 1fr));">
		<?php foreach ( $smena_items as $smena_key => $smena_item ) : ?>
			<?php $smena_akt = $smena_key === $smena_active; ?>
			<li>
				<a href="<?php echo esc_url( $smena_item['url'] ); ?>" class="smena-dole-link<?php echo $smena_akt ? ' is-active' : ''; ?>"<?php echo $smena_akt ? ' aria-current="page"' : ''; ?>>
					<?php if ( ! empty( $smena_item['istaknuto'] ) ) : ?>
						<span class="smena-dole-plus"><?php echo smena_icon( $smena_item['ikona'], 'size-6 stroke-[2.4]' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php else : ?>
						<span class="smena-dole-ikona"><?php echo smena_icon( $smena_item['ikona'], 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span><?php echo esc_html( $smena_item['label'] ); ?></span>
					<?php if ( 'poruke' === $smena_key && $smena_unread ) : ?>
						<span class="smena-badge absolute top-0.5 left-1/2 ml-2"><?php echo (int) $smena_unread; ?></span>
					<?php endif; ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
