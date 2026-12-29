<?php
/**
 * Stari ekran [smena_pocetna] – ostaje samo zbog postojećih stranica koje ga možda koriste.
 *
 * Naslovna strana je sada obična WordPress stranica (Podešavanja → Čitanje → statična stranica "Početna"),
 * koju prikazuje templates/front-page.html i koja se uređuje u blok editoru. Svi vide isti sadržaj.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo '<div class="smena-info">' . smena_landing_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
