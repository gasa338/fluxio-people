<?php
/**
 * Dugmad na 404 stranici.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="mt-4 grid max-w-md gap-3 sm:grid-cols-2">
	<a class="smena-btn" href="<?php echo esc_url( smena_page_url( 'berza-poslova' ) ); ?>">Berza poslova</a>
	<a class="smena-btn-outline" href="<?php echo esc_url( smena_page_url( 'berza-radnika' ) ); ?>">Berza radnika</a>
</div>
