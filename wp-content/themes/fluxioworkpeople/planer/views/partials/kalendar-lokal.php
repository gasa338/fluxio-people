<?php
/**
 * Kalendar smena za lokal (Moje smene): oglasi u narednih 30 dana sa brojem potvrđenih / traženih radnika.
 * Klik na smenu otvara prijave za taj oglas. Crta ga planer/assets/planer.js.
 *
 * @var int $lokal_id
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="smena-card flex flex-col gap-4 p-4 sm:p-6" aria-labelledby="kalendar-lokal-naslov">
	<div class="flex flex-wrap items-center justify-between gap-3">
		<h2 id="kalendar-lokal-naslov" class="font-display text-xl font-bold">Kalendar smena · narednih <?php echo (int) SMENA_DOSTUPNOST_DANA; ?> dana</h2>
		<div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
			<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-primary"></span>popunjeno</span>
			<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-secondary ring-1 ring-primary/30"></span>delimično</span>
			<span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-warning ring-1 ring-warning-border"></span>niko još</span>
		</div>
	</div>
	<div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-muted-foreground sm:gap-2">
		<span>Pon</span><span>Uto</span><span>Sre</span><span>Čet</span><span>Pet</span><span>Sub</span><span>Ned</span>
	</div>
	<div class="grid grid-cols-7 gap-1 sm:gap-2" data-planer-lokal-mreza></div>
	<script type="application/json" id="planer-lokal-podaci"><?php echo wp_json_encode( smena_planer_mesec_lokal( $lokal_id ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script>
	<noscript><p class="smena-muted">Za kalendar je potreban JavaScript.</p></noscript>
</section>
