<?php
/**
 * Modul ČET – sve na jednom mestu (folder chat/):
 *
 *   chat/chat.php            – ovaj fajl: podešavanja, učitavanje delova, JS
 *   chat/inc/baza.php        – tabele wp_smena_chat_*, instalacija, prenos, brisanje
 *   chat/inc/razgovori.php   – razgovori i poruke, čišćenje teksta, ograničenje brzine
 *   chat/inc/obavestenja.php – online status, imejl kad korisnik nije online
 *   chat/inc/pregovor.php    – Prihvatam / Odbijam / Nova cena, slobodna mesta
 *   chat/inc/rest.php        – REST API /wp-json/smena/v1/chat
 *   chat/inc/pitanja.php     – brza pitanja + admin "Smena → Pitanja u četu"
 *   chat/views/poruke.php    – ekran Poruke (shortcode [smena_poruke])
 *   chat/assets/chat.js      – uživo osvežavanje, slanje, pregovor, brza pitanja
 *   chat/README.md           – dokumentacija
 *
 * Učitava se iz functions.php. Funkcije iz ostatka teme koje modul koristi:
 * smena_meta(), smena_get_prijave(), smena_create_prijava(), smena_prijava_cena(), smena_oglas_slobodna_mesta() …
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_CHAT_DIR', SMENA_DIR . '/chat' );
define( 'SMENA_CHAT_URI', SMENA_URI . '/chat' );

/* Podešavanja */
define( 'SMENA_CHAT_MAX_ZNAKOVA', 2000 ); // Najduža poruka.
define( 'SMENA_CHAT_LIMIT', 15 );         // Najviše poruka (i akcija) u minuti po korisniku.
define( 'SMENA_CHAT_ONLINE', 90 );        // Sekunde od poslednje aktivnosti dok se korisnik smatra "online".
define( 'SMENA_CHAT_MEJL_PAUZA', 15 );    // Minuta između dva imejla za isti razgovor.
define( 'SMENA_CHAT_OSVEZAVANJE', 3000 ); // Milisekunde između provera novih poruka (dok je čet otvoren).

foreach ( array( 'baza', 'razgovori', 'obavestenja', 'pregovor', 'rest', 'pitanja' ) as $smena_chat_deo ) {
	require_once SMENA_CHAT_DIR . '/inc/' . $smena_chat_deo . '.php';
}

/**
 * JS četa samo na stranici Poruke.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_page( 'poruke' ) || ! is_user_logged_in() ) {
			return;
		}
		wp_enqueue_script( 'smena-chat', SMENA_CHAT_URI . '/assets/chat.js', array(), filemtime( SMENA_CHAT_DIR . '/assets/chat.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'smena-chat',
			'smenaChat',
			array(
				'api'      => esc_url_raw( rest_url( 'smena/v1/chat' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'max'      => SMENA_CHAT_MAX_ZNAKOVA,
				'interval' => SMENA_CHAT_OSVEZAVANJE,
			)
		);
	}
);
