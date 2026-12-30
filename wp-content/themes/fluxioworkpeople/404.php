<?php
/**
 * 404 – strana ne postoji (npr. oglas je uklonjen ili je smena već popunjena).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="sadrzaj" class="smena-main smena-container smena-prose has-global-padding is-layout-constrained">
	<h1 class="smena-h1">Ova stranica ne postoji.</h1>
	<p class="smena-lead">Možda je oglas uklonjen ili je smena već popunjena.</p>
	<div class="mt-4 grid max-w-md gap-3 sm:grid-cols-2">
		<a class="smena-btn no-underline" href="<?php echo esc_url( smena_page_url( 'berza-poslova' ) ); ?>">Berza poslova</a>
		<a class="smena-btn-outline no-underline" href="<?php echo esc_url( smena_page_url( 'berza-radnika' ) ); ?>">Berza radnika</a>
	</div>
</main>
<?php
get_footer();
