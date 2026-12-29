<?php
/**
 * Modul PRAVNO (folder pravno/): zakonske stranice i saglasnosti korisnika.
 *
 *   pravno/pravno.php          – ovaj fajl: učitavanje
 *   pravno/inc/podaci.php      – podaci o firmi (Tezgarenje → Pravni podaci) + kratki kod [smena_firma polje="pib"]
 *   pravno/inc/stranice.php    – spisak zakonskih stranica, pravljenje, veza sa Privatnošću i WooCommerce uslovima, linkovi
 *   pravno/inc/saglasnost.php  – prihvaćeni uslovi pri registraciji, promotivni imejlovi (saglasnost, odjava, slanje, CSV)
 *   pravno/README.md           – dokumentacija
 *
 * Tekst stranica: patterns/smena-{slug}.php (samo za prvo pravljenje; posle se menja u Stranice → Uredi).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'podaci', 'stranice', 'saglasnost' ) as $smena_pravno_deo ) {
	require_once SMENA_DIR . '/pravno/inc/' . $smena_pravno_deo . '.php';
}
