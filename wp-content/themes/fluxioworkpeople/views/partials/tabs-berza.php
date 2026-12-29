<?php
/**
 * Prekidač između berzi: Radnici | Poslovi.
 *
 * @var string $aktivan 'radnici' | 'poslovi'
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="flex gap-1 rounded-xl bg-grey-96 p-1">
	<a href="<?php echo esc_url( smena_page_url( 'berza-radnika' ) ); ?>" class="smena-tab <?php echo 'radnici' === $aktivan ? 'is-active' : ''; ?>">Radnici</a>
	<a href="<?php echo esc_url( smena_page_url( 'berza-poslova' ) ); ?>" class="smena-tab <?php echo 'poslovi' === $aktivan ? 'is-active' : ''; ?>">Poslovi</a>
</div>
