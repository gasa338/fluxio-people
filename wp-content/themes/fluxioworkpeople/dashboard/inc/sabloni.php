<?php
/**
 * ŠABLONI LOKALA: gotove liste "Šta radnik treba da ponese" (sanitarna knjižica, bela košulja…) i
 * "Dužnosti u smeni" (dopuna toalet papira, poliranje pribora, rezervacije…).
 *
 * Lokal ih napravi JEDNOM (Kontrolna tabla → Šabloni), a zatim:
 *  - pri objavi oglasa ubacuje šablon jednim klikom u polja "Šta poneti" / "Dužnosti u smeni" (inc/fields.php, tip 'lista');
 *  - u četu ga šalje kao gotov odgovor (dugmad pored brzih pitanja, chat/views/poruke.php).
 *
 * Čuva se u meta polju profila lokala "sabloni" = [ [ id, naziv, vrsta, stavke[] ], … ].
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_SABLONI_MAX', 30 );  // Najviše šablona po lokalu.
define( 'SMENA_SABLON_STAVKI', 30 ); // Najviše stavki u šablonu / listi na oglasu.

/**
 * Vrste lista (i polja na oglasu sa istim ključem).
 */
function smena_sabloni_vrste() {
	return array(
		'poneti'   => 'Šta radnik treba da ponese',
		'duznosti' => 'Dužnosti u smeni',
	);
}

/**
 * Predloženi šabloni (lokal ih dodaje jednim klikom pa prilagodi).
 */
function smena_sabloni_predlozi() {
	return array(
		array( 'naziv' => 'Sala – šta poneti', 'vrsta' => 'poneti', 'stavke' => array( 'Sanitarna knjižica', 'Bela košulja', 'Crne pantalone i crne cipele', 'Konobarski novčanik i otvarač' ) ),
		array( 'naziv' => 'Kuhinja – šta poneti', 'vrsta' => 'poneti', 'stavke' => array( 'Sanitarna knjižica', 'Kuvarska bluza i kapa', 'Zaštitna obuća', 'Lični noževi (po dogovoru)' ) ),
		array( 'naziv' => 'Sala – dužnosti', 'vrsta' => 'duznosti', 'stavke' => array( 'Postavljanje i raspremanje stolova', 'Savijanje i poliranje pribora', 'Briga o rezervacijama', 'Dopuna toalet papira i sapuna', 'Zatvaranje računa i predaja pazara' ) ),
		array( 'naziv' => 'Šank – dužnosti', 'vrsta' => 'duznosti', 'stavke' => array( 'Priprema i dopuna šanka', 'Pranje i poliranje čaša', 'Evidencija utrošenog pića', 'Čišćenje šanka na kraju smene' ) ),
	);
}

/**
 * Šabloni lokala (sortirani po nazivu).
 */
function smena_sabloni( $lokal_id ) {
	$s = array_values( array_filter( (array) smena_meta( $lokal_id, 'sabloni', array() ), 'is_array' ) );
	usort( $s, fn( $a, $b ) => strcasecmp( $a['naziv'], $b['naziv'] ) );
	return $s;
}

/**
 * Tekst iz više redova → očišćena lista stavki.
 */
function smena_lista_iz_teksta( $tekst ) {
	$stavke = array();
	foreach ( preg_split( "/\r\n|\r|\n/", (string) $tekst ) as $red ) {
		$red = trim( preg_replace( '/^[\s\-–•*✓☐]+/u', '', sanitize_text_field( $red ) ) );
		if ( '' !== $red && ! isset( $stavke[ mb_strtolower( $red ) ] ) ) { // Duplikat (i drugačija velika slova) se preskače – ostaje prvi oblik.
			$stavke[ mb_strtolower( $red ) ] = mb_substr( $red, 0, 120 );
		}
	}
	return array_slice( array_values( $stavke ), 0, SMENA_SABLON_STAVKI );
}

/**
 * Šablon kao poruka za čet.
 */
function smena_sablon_poruka( $s ) {
	$naslov = 'poneti' === $s['vrsta'] ? 'Ponesi:' : 'Dužnosti u smeni:';
	return $naslov . "\n- " . implode( "\n- ", $s['stavke'] );
}

/**
 * Sačuvaj / obriši / dodaj predložene.
 */
function smena_handle_sabloni() {
	list( $profil, $uloga ) = smena_form_guard( 'smena_sabloni' );
	$nazad = smena_page_url( 'sabloni' );
	if ( 'poslodavac' !== $uloga ) {
		smena_redirect( $nazad, 'nema_pristup' );
	}
	// phpcs:disable WordPress.Security.NonceVerification -- smena_form_guard proverava nonce.
	$akcija = isset( $_POST['akcija'] ) ? sanitize_key( $_POST['akcija'] ) : '';
	$lista  = smena_sabloni( $profil );
	$id     = isset( $_POST['id'] ) ? sanitize_key( $_POST['id'] ) : '';

	if ( 'obrisi' === $akcija ) {
		$lista = array_values( array_filter( $lista, fn( $s ) => $s['id'] !== $id ) );
		$msg   = 'sablon_obrisan';
	} elseif ( 'predlozi' === $akcija ) {
		$imena = wp_list_pluck( $lista, 'naziv' );
		foreach ( smena_sabloni_predlozi() as $p ) {
			if ( ! in_array( $p['naziv'], $imena, true ) ) {
				$lista[] = $p + array( 'id' => strtolower( wp_generate_password( 8, false ) ) );
			}
		}
		$msg = 'sabloni_predlozi';
	} else {
		$naziv  = isset( $_POST['naziv'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['naziv'] ) ), 0, 60 ) : '';
		$vrsta  = isset( $_POST['vrsta'] ) && isset( smena_sabloni_vrste()[ $_POST['vrsta'] ] ) ? sanitize_key( $_POST['vrsta'] ) : 'duznosti';
		$stavke = smena_lista_iz_teksta( isset( $_POST['stavke'] ) ? wp_unslash( $_POST['stavke'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- čisti se u smena_lista_iz_teksta.
		if ( '' === $naziv || ! $stavke ) {
			smena_redirect( add_query_arg( 'uredi', $id, $nazad ), 'nepotpuno' );
		}
		$novi  = array( 'id' => $id ? $id : strtolower( wp_generate_password( 8, false ) ), 'naziv' => $naziv, 'vrsta' => $vrsta, 'stavke' => $stavke );
		$lista = array_values( array_filter( $lista, fn( $s ) => $s['id'] !== $novi['id'] ) );
		$lista[] = $novi;
		$msg   = 'sablon_sacuvan';
	}
	// phpcs:enable
	smena_update_meta( $profil, 'sabloni', array_slice( $lista, 0, SMENA_SABLONI_MAX ) );
	smena_redirect( $nazad, $msg );
}
add_action( 'admin_post_smena_sabloni', 'smena_handle_sabloni' );

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['sablon_sacuvan']   = array( 'ok', 'Šablon je sačuvan. Koristiš ga pri objavi oglasa i u četu.' );
		$p['sablon_obrisan']   = array( 'ok', 'Šablon je obrisan.' );
		$p['sabloni_predlozi'] = array( 'ok', 'Dodati su predloženi šabloni – prilagodi ih svom lokalu.' );
		return $p;
	}
);

/* -------------------------------------------------------------------------
 * Stranica i tab (samo lokal)
 * ---------------------------------------------------------------------- */

add_filter(
	'smena_app_pages',
	function ( $s ) {
		$s['sabloni'] = array( 'Šabloni', 'smena_sabloni_ekran' );
		return $s;
	}
);
add_filter(
	'smena_shortcodes',
	function ( $k ) {
		$k['smena_sabloni_ekran'] = 'dashboard/views/sabloni';
		return $k;
	}
);
add_filter(
	'smena_dash_tabovi',
	function ( $tabovi, $uloga ) {
		if ( 'poslodavac' !== $uloga ) {
			return $tabovi;
		}
		$novo = array();
		foreach ( $tabovi as $k => $t ) {
			$novo[ $k ] = $t;
			if ( 'objavi-smenu' === $k ) {
				$novo['sabloni'] = array( 'naziv' => 'Šabloni', 'ikona' => 'lista' );
			}
		}
		return $novo;
	},
	10,
	2
);

/**
 * Stranica /sabloni/ se pravi sama ako ne postoji (tema je već aktivirana).
 */
add_action(
	'init',
	function () {
		if ( get_option( 'smena_sabloni_stranica_v1' ) ) {
			return;
		}
		if ( ! get_page_by_path( 'sabloni' ) ) {
			wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => 'sabloni',
					'post_title'   => 'Šabloni',
					'post_content' => '<!-- wp:shortcode -->[smena_sabloni_ekran]<!-- /wp:shortcode -->',
				)
			);
		}
		update_option( 'smena_sabloni_stranica_v1', 1 );
	},
	46
);

/* -------------------------------------------------------------------------
 * Uvoz (inc/uvoz.php): kolona "sabloni" kod lokala
 *   [ { "naziv": "Sala – dužnosti", "vrsta": "duznosti", "stavke": [ "…", "…" ] } ]
 *   ili tekst "Naziv|vrsta|stavka;stavka" po šablonu, odvojeno sa "||".
 * ---------------------------------------------------------------------- */

add_filter( 'smena_uvoz_posebne_kolone', fn( $k ) => array_merge( $k, array( 'sabloni' ) ) );

add_action(
	'smena_uvezen_red',
	function ( $id, $tip, $red ) {
		if ( 'poslodavac' !== $tip || empty( $red['sabloni'] ) ) {
			return;
		}
		$ulaz = $red['sabloni'];
		if ( ! is_array( $ulaz ) ) {
			$ulaz = array_map(
				function ( $deo ) {
					$d = array_map( 'trim', explode( '|', $deo ) );
					return array( 'naziv' => $d[0] ?? '', 'vrsta' => $d[1] ?? '', 'stavke' => explode( ';', $d[2] ?? '' ) );
				},
				explode( '||', (string) $ulaz )
			);
		}
		$lista = array();
		foreach ( $ulaz as $s ) {
			$s      = (array) $s;
			$naziv  = mb_substr( sanitize_text_field( $s['naziv'] ?? '' ), 0, 60 );
			$vrsta  = isset( smena_sabloni_vrste()[ $s['vrsta'] ?? '' ] ) ? $s['vrsta'] : 'duznosti';
			$stavke = smena_lista_iz_teksta( implode( "\n", (array) ( $s['stavke'] ?? array() ) ) );
			if ( $naziv && $stavke ) {
				$lista[] = array( 'id' => strtolower( wp_generate_password( 8, false ) ), 'naziv' => $naziv, 'vrsta' => $vrsta, 'stavke' => $stavke );
			}
		}
		smena_update_meta( $id, 'sabloni', array_slice( $lista, 0, SMENA_SABLONI_MAX ) );
	},
	10,
	3
);
