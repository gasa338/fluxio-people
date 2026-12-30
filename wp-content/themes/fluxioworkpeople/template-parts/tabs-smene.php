<?php
/**
 * Prekidač za radnika: Prijave i pozivi | Moj raspored | Istorija.
 *
 * @var string $aktivan 'smene' | 'raspored' | 'istorija'
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// Podaci iz get_template_part( 'template-parts/tabs-smene', null, array( 'aktivan' => … ) ).
$aktivan = $args['aktivan'] ?? null;
?>
<div class="flex gap-1 overflow-x-auto rounded-full bg-muted p-1">
	<a href="<?php echo esc_url( smena_page_url( 'moje-smene' ) ); ?>" class="smena-tab <?php echo 'smene' === $aktivan ? 'is-active' : ''; ?>">Prijave i pozivi</a>
	<a href="<?php echo esc_url( smena_page_url( 'raspored' ) ); ?>" class="smena-tab <?php echo 'raspored' === $aktivan ? 'is-active' : ''; ?>">Moj raspored</a>
	<a href="<?php echo esc_url( smena_page_url( 'istorija' ) ); ?>" class="smena-tab <?php echo 'istorija' === $aktivan ? 'is-active' : ''; ?>">Istorija</a>
</div>
