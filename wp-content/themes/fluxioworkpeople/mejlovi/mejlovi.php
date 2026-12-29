<?php
/**
 * Modul IMEJLOVI (folder mejlovi/):
 *
 *   mejlovi/mejlovi.php      – ovaj fajl: učitavanje
 *   mejlovi/inc/tipovi.php   – SPISAK svih imejlova aplikacije (naziv, primalac, kada se šalje, primer)
 *   mejlovi/inc/slanje.php   – smena_email(): slanje preko wp_mail(), HTML šablon u brend bojama, dnevnik poslatih
 *   mejlovi/inc/admin.php    – Tezgarenje → Imejlovi: lista (uključi/isključi, naslov i tekst), pregled, probni, dnevnik
 *   mejlovi/inc/woocommerce.php – WooCommerce imejlovi kupcu na srpskom (nov nalog posle registracije, lozinka, porudžbine)
 *   mejlovi/README.md        – dokumentacija + podešavanje SMTP-a (npr. Brevo)
 *
 * NAČIN SLANJA i adresu pošiljaoca tema ne podešava – to radi SMTP dodatak (WP Mail SMTP, FluentSMTP, Brevo…).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'tipovi', 'slanje', 'admin', 'woocommerce' ) as $smena_mejl_deo ) {
	require_once SMENA_DIR . '/mejlovi/inc/' . $smena_mejl_deo . '.php';
}
