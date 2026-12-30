<?php
/**
 * Modul POMOĆ / BAZA ZNANJA (folder pomoc/):
 *
 *   pomoc/pomoc.php           – ovaj fajl: učitavanje
 *   pomoc/inc/cpt.php         – tip sadržaja "uputstvo" + teme (Gutenberg, Baza znanja u administraciji)
 *   pomoc/inc/sadrzaj.php     – početna uputstva (upisuju se jednom) + teme
 *   pomoc/inc/prikaz.php      – smena_pomoc_link() "Kako?", iskačući prozor, REST, stranice, linkovi u meniju
 *   pomoc/views/pocetna.php   – /pomoc/ (pretraga + teme)
 *   single-uputstvo.php       – jedno uputstvo (šablon u korenu teme, kao i za ostale tipove sadržaja)
 *   pomoc/README.md           – dokumentacija
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'cpt', 'sadrzaj', 'prikaz' ) as $smena_pomoc_deo ) {
	require_once SMENA_DIR . '/pomoc/inc/' . $smena_pomoc_deo . '.php';
}
