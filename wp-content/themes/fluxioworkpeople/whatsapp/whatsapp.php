<?php
/**
 * Modul WHATSAPP (folder whatsapp/): obaveštenje na WhatsApp kad korisnik dobije poruku u četu.
 *
 *   whatsapp/whatsapp.php    – ovaj fajl: učitavanje
 *   whatsapp/inc/slanje.php  – Meta WhatsApp Cloud API, broj telefona, dnevnik, veza sa četom
 *   whatsapp/inc/admin.php   – Tezgarenje → WhatsApp (podešavanje, uputstvo, probna poruka, dnevnik)
 *   whatsapp/README.md       – dokumentacija
 *
 * Korisnik uključuje obaveštenja u profilu (polje "whatsapp"), na broj telefona iz profila.
 * Dok administrator ne unese Meta podatke i ne uključi slanje, modul ne radi ništa.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'slanje', 'admin' ) as $smena_wa_deo ) {
	require_once SMENA_DIR . '/whatsapp/inc/' . $smena_wa_deo . '.php';
}
