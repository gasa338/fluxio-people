<?php
/**
 * Pomoćne funkcije: liste opcija, formatiranje i rad sa trenutnim korisnikom.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Liste opcija (jedno mesto za sve izbore u formama i filterima)
 * ---------------------------------------------------------------------- */

/* Liste ispod se čitaju iz TAKSONOMIJA (inc/taksonomije.php) – nove vrednosti se dodaju u administraciji. */

function smena_zanimanja() {
	return smena_tax_opcije( 'zanimanje' );
}

/**
 * Uža zanimanja i specijalizacije, grupisane po oblasti (taksonomija "specijalnost": grupa → specijalnost).
 */
function smena_specijalizacije() {
	return smena_tax_specijalnosti();
}

/**
 * Koje grupe specijalnosti važe za koje zanimanje (barmen ne vidi kuhinju, kuvar ne vidi šank…).
 * Podešava se na zanimanju: Radnici → Zanimanja → „Grupe specijalnosti“.
 */
function smena_zanimanje_grupe() {
	return apply_filters( 'smena_zanimanje_grupe', smena_tax_zanimanje_grupe() );
}

/**
 * Opcije polja sa grupama ('zavisi_od') koje su dozvoljene za izabrana zanimanja.
 */
function smena_dozvoljene_opcije( $field, $zanimanja ) {
	$mapa   = smena_zanimanje_grupe();
	$grupe  = array();
	foreach ( (array) $zanimanja as $z ) {
		$grupe = array_merge( $grupe, isset( $mapa[ $z ] ) ? $mapa[ $z ] : array() );
	}
	$opcije = array();
	foreach ( (array) $field['groups'] as $grupa => $items ) {
		if ( in_array( $grupa, $grupe, true ) ) {
			$opcije = array_merge( $opcije, array_map( 'strval', array_keys( $items ) ) );
		}
	}
	return $opcije;
}

function smena_specijalizacije_flat() {
	$out = array();
	foreach ( smena_specijalizacije() as $items ) {
		$out = array_merge( $out, $items );
	}
	return $out;
}

function smena_tipovi_lokala() {
	return smena_tax_opcije( 'tip_lokala' );
}

function smena_vrste_angazovanja() {
	return smena_tax_opcije( 'angazovanje' );
}

function smena_doba_dana() {
	return smena_tax_opcije( 'doba_dana' );
}

function smena_naknada_tipovi() {
	return array(
		'po-smeni' => 'po smeni',
		'po-satu'  => 'po satu',
		'dnevnica' => 'dnevnica',
		'mesecno'  => 'mesečno',
	);
}

/**
 * Naziv opcije iz liste (ili sama vrednost ako ne postoji).
 */
function smena_label( $list, $value ) {
	if ( is_array( $value ) ) {
		return implode( ' · ', array_map( fn( $v ) => smena_label( $list, $v ), $value ) );
	}
	return isset( $list[ $value ] ) ? $list[ $value ] : (string) $value;
}

/* Meta podaci: smena_meta(), smena_update_meta()… su u inc/meta-tabele.php. */

/* -------------------------------------------------------------------------
 * Trenutni korisnik
 * ---------------------------------------------------------------------- */

/**
 * Uloga trenutnog korisnika u aplikaciji: 'radnik', 'poslodavac' ili ''.
 */
function smena_current_role( $user_id = 0 ) {
	$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return '';
	}
	if ( in_array( 'poslodavac', (array) $user->roles, true ) ) {
		return 'poslodavac';
	}
	if ( in_array( 'radnik', (array) $user->roles, true ) ) {
		return 'radnik';
	}
	return '';
}

/**
 * ID profila (radnik ili poslodavac post) trenutnog korisnika. 0 ako nema.
 */
function smena_current_profile_id( $user_id = 0 ) {
	$user_id = $user_id ? $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return 0;
	}
	$id = (int) get_user_meta( $user_id, 'smena_profile_id', true );
	return ( $id && get_post( $id ) ) ? $id : 0;
}

/**
 * Korisnik (WP user ID) koji je vlasnik profila.
 */
function smena_profile_user_id( $profile_id ) {
	return (int) get_post_field( 'post_author', $profile_id );
}

/* -------------------------------------------------------------------------
 * Formatiranje
 * ---------------------------------------------------------------------- */

function smena_rsd( $amount ) {
	return number_format( (float) $amount, 0, ',', '.' ) . ' RSD';
}

function smena_dani_kratko() {
	return array( 'Ned', 'Pon', 'Uto', 'Sre', 'Čet', 'Pet', 'Sub' );
}

function smena_meseci() {
	return array( 1 => 'januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul', 'avgust', 'septembar', 'oktobar', 'novembar', 'decembar' );
}

function smena_dani_puno() {
	return array( 'nedelja', 'ponedeljak', 'utorak', 'sreda', 'četvrtak', 'petak', 'subota' );
}

/**
 * Format datuma iz WordPress-a (Podešavanja → Opšte → Format datuma), npr. "d.m.Y" → 17.12.2026.
 */
function smena_format_datuma() {
	$format = get_option( 'date_format' );
	return $format ? $format : 'd.m.Y';
}

/**
 * Isti format bez godine (za datume u tekućoj godini): "d.m.Y" → "d.m.", "j. F Y." → "j. F".
 */
function smena_format_bez_godine() {
	$format = smena_format_datuma();
	$bez    = preg_replace( '/[\s,\/-]*(?<!\\\\)[Yyo]/', '', $format );
	$bez    = rtrim( trim( $bez, " ,/-" ), '. ' );
	if ( '' === $bez ) {
		return $format;
	}
	// Srpski: "17.12." – posle broja meseca/dana ide tačka (ako je format sa tačkama); "4. decembar" bez tačke.
	if ( false !== strpos( $format, '.' ) && in_array( substr( $bez, -1 ), array( 'd', 'j', 'm', 'n' ), true ) ) {
		$bez .= '.';
	}
	return $bez;
}

/**
 * Datum po PHP formatu, sa srpskim nazivima dana i meseci (i kad je sajt na engleskom).
 * Vreme se ne pomera (datum "2026-12-17" ostaje 17. decembar u svakoj vremenskoj zoni).
 */
function smena_datum_format( $ts, $format ) {
	$meseci = smena_meseci();
	$dani   = smena_dani_puno();
	$kratki = smena_dani_kratko();
	$izlaz  = '';
	$duzina = strlen( $format );
	for ( $i = 0; $i < $duzina; $i++ ) {
		$z = $format[ $i ];
		if ( '\\' === $z && $i + 1 < $duzina ) { // Već "escape"-ovan znak ostaje kakav je.
			$izlaz .= $z . $format[ ++$i ];
			continue;
		}
		$rec = null;
		if ( 'F' === $z ) {
			$rec = $meseci[ (int) gmdate( 'n', $ts ) ];
		} elseif ( 'M' === $z ) {
			$rec = substr( $meseci[ (int) gmdate( 'n', $ts ) ], 0, 3 );
		} elseif ( 'l' === $z ) {
			$rec = $dani[ (int) gmdate( 'w', $ts ) ];
		} elseif ( 'D' === $z ) {
			$rec = $kratki[ (int) gmdate( 'w', $ts ) ];
		}
		if ( null === $rec ) {
			$izlaz .= $z;
			continue;
		}
		// Reč se upisuje kao doslovan tekst (svaki znak sa "\"), da je wp_date ne tumači kao format.
		foreach ( preg_split( '//u', $rec, -1, PREG_SPLIT_NO_EMPTY ) as $slovo ) {
			$izlaz .= '\\' . $slovo;
		}
	}
	return wp_date( $izlaz, $ts, new DateTimeZone( 'UTC' ) );
}

/**
 * "Pet, 04.12." iz Y-m-d (godina se dodaje ako nije tekuća) – format datuma iz WordPress-a.
 */
function smena_datum_kratko( $ymd ) {
	$ts = strtotime( $ymd . ' UTC' );
	if ( ! $ymd || ! $ts ) {
		return '';
	}
	$dani   = smena_dani_kratko();
	$format = gmdate( 'Y', $ts ) === current_time( 'Y' ) ? smena_format_bez_godine() : smena_format_datuma();
	$datum  = smena_datum_format( $ts, $format );
	// Dan u nedelji ispred, osim ako ga format već ima (l / D).
	return preg_match( '/(?<!\\\\)[lD]/', $format ) ? $datum : $dani[ (int) gmdate( 'w', $ts ) ] . ', ' . $datum;
}

/**
 * Pun datum iz Y-m-d po formatu iz WordPress-a ("17.12.2026").
 */
function smena_datum_dugo( $ymd ) {
	$ts = strtotime( substr( (string) $ymd, 0, 10 ) . ' UTC' );
	if ( ! $ymd || ! $ts ) {
		return '';
	}
	return smena_datum_format( $ts, smena_format_datuma() );
}

/**
 * Broj sati između dva vremena (preko ponoći se računa ispravno).
 */
function smena_sati( $od, $do ) {
	if ( ! $od || ! $do ) {
		return 0;
	}
	$a = strtotime( '2000-01-01 ' . $od );
	$b = strtotime( '2000-01-01 ' . $do );
	if ( $b <= $a ) {
		$b += DAY_IN_SECONDS;
	}
	return round( ( $b - $a ) / HOUR_IN_SECONDS, 1 );
}

/**
 * "18–00 h · 6 h"
 */
function smena_vreme( $od, $do ) {
	if ( ! $od ) {
		return '';
	}
	$h = smena_sati( $od, $do );
	return substr( $od, 0, 2 ) . '–' . substr( $do, 0, 2 ) . ' h' . ( $h ? ' · ' . str_replace( '.', ',', $h ) . ' h' : '' );
}

/**
 * Ocena kao tekst: "★ 4,9 (42)" ili "Bez ocene".
 */
function smena_ocena_text( $post_id, $long = false ) {
	$prosek = (float) smena_meta( $post_id, 'prosek', 0 );
	$broj   = (int) smena_meta( $post_id, 'broj_ocena', 0 );
	if ( ! $broj ) {
		return 'Bez ocene';
	}
	$p = number_format( $prosek, 1, ',', '' );
	return $long ? '★ ' . $p . ' / 5 · ' . $broj . ' ' . smena_plural( $broj, 'ocena', 'ocene', 'ocena' ) : '★ ' . $p . ' (' . $broj . ')';
}

/**
 * Srpska množina: 1 ocena, 2 ocene, 5 ocena.
 */
function smena_plural( $n, $one, $few, $many ) {
	$n10  = $n % 10;
	$n100 = $n % 100;
	if ( 1 === $n10 && 11 !== $n100 ) {
		return $one;
	}
	if ( $n10 >= 2 && $n10 <= 4 && ( $n100 < 12 || $n100 > 14 ) ) {
		return $few;
	}
	return $many;
}

/* -------------------------------------------------------------------------
 * Datumi za dostupnost
 * ---------------------------------------------------------------------- */

/**
 * Niz Y-m-d datuma od danas za $days dana.
 */
function smena_next_dates( $days ) {
	$out   = array();
	$today = current_time( 'Y-m-d' );
	for ( $i = 0; $i < $days; $i++ ) {
		$out[] = gmdate( 'Y-m-d', strtotime( $today . ' +' . $i . ' days' ) );
	}
	return $out;
}

/**
 * Datumi za filter perioda: 'nedelja' (7 dana) ili 'mesec' (31 dan).
 */
function smena_period_dates( $period ) {
	return smena_next_dates( 'mesec' === $period ? 31 : 7 );
}

/* -------------------------------------------------------------------------
 * Prikaz ekrana modula i poruke
 * ---------------------------------------------------------------------- */

/**
 * Učitava PHP fajl ekrana i vraća HTML kao string – za ekrane MODULA (npr. "chat/views/poruke",
 * "dashboard/views/okvir") i delove koji idu u sadržaj stranice (npr. "template-parts/kontakt-forma").
 * Putanja je od korena teme, bez ".php". Promenljive iz $vars su dostupne u fajlu.
 *
 * Šabloni teme (single-oglas.php, archive-oglas.php…) ne koriste ovu funkciju – zajedničke delove
 * učitavaju sa get_template_part( 'template-parts/…', null, $args ).
 */
function smena_view( $name, $vars = array() ) {
	$file = SMENA_DIR . '/' . $name . '.php';
	if ( false !== strpos( $name, '..' ) || ! file_exists( $file ) ) {
		return ''; // Bez izlaska iz teme.
	}
	extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
	ob_start();
	include $file;
	return ob_get_clean();
}

/**
 * Kratke poruke posle slanja forme (?smena_msg=kod).
 */
function smena_messages() {
	// Filter smena_messages: moduli (npr. cv/) dodaju svoje poruke.
	return apply_filters( 'smena_messages', array(
		'profil_sacuvan'   => array( 'ok', 'Profil je sačuvan.' ),
		'nije_za_zanimanje' => array( 'error', 'Ovaj oglas traži drugo zanimanje od onog u tvom profilu. Ako radiš i taj posao, dodaj zanimanje u profil.' ),
		'oglas_objavljen'  => array( 'ok', 'Oglas je objavljen.' ),
		'oglas_nacrt'      => array( 'ok', 'Oglas je sačuvan kao nacrt.' ),
		'prijava_poslata'  => array( 'ok', 'Prijava je poslata poslodavcu.' ),
		'poziv_poslat'     => array( 'ok', 'Poziv je poslat radniku.' ),
		'status_promenjen' => array( 'ok', 'Promena je sačuvana.' ),
		'ocena_poslata'    => array( 'ok', 'Hvala! Ocena je poslata.' ),
		'zahtev_poslat'    => array( 'ok', 'Zahtev je poslat. Aktiviraćemo ga čim se potvrdi plaćanje.' ),
		'preklapanje'      => array( 'error', 'Ova smena se preklapa sa drugom tvojom smenom. Pogledaj Moj raspored.' ),
		'raspored_zahtev'  => array( 'ok', 'Zahtev je poslat. Privatni raspored aktiviramo čim se potvrdi plaćanje.' ),
		'popunjeno'        => array( 'error', 'Sva mesta na ovoj smeni su već popunjena.' ),
		'raspored_sacuvan' => array( 'ok', 'Raspored je sačuvan. Lokali te vide u tim terminima.' ),
		'promo_oznaka'     => array( 'ok', 'Oznaka „traži posao" je uključena besplatno – promo period.' ),
		'kontakt_poslat'   => array( 'ok', 'Hvala! Poruka je poslata, odgovorićemo na tvoj imejl.' ),
		'kontakt_greska'   => array( 'error', 'Upiši ime, ispravan imejl i poruku od bar 10 znakova.' ),
		'kontakt_cekaj'    => array( 'error', 'Poruka je upravo poslata. Sačekaj minut pre sledeće.' ),
		'placanje_greska'  => array( 'error', 'Plaćanje trenutno nije dostupno. Pokušaj kasnije ili nas kontaktiraj.' ),
		'placanje_uloga'   => array( 'error', 'Ovaj paket nije namenjen tvom tipu naloga.' ),
		'registrovan'      => array( 'ok', 'Nalog je napravljen. Popuni profil.' ),
		'lozinka_promenjena' => array( 'ok', 'Lozinka je promenjena. Prijavi se novom lozinkom.' ),
		'greska'           => array( 'error', 'Došlo je do greške. Pokušaj ponovo.' ),
		'nema_pristup'     => array( 'error', 'Nemaš pristup ovoj akciji.' ),
		'pretplata'        => array( 'error', 'Za ovu akciju potrebna je aktivna pretplata poslodavca.' ),
		'ogranicen'        => array( 'error', 'Nalog je privremeno ograničen zbog ponovljenih prekršaja.' ),
		'neocenjeno'       => array( 'error', 'Prvo oceni završene smene, pa nastavi.' ),
		'vec_prijavljen'   => array( 'error', 'Već postoji prijava za ovu smenu.' ),
		'login_greska'     => array( 'error', 'Pogrešan imejl ili lozinka.' ),
		'email_postoji'    => array( 'error', 'Nalog sa tim imejlom već postoji.' ),
		'nepotpuno'        => array( 'error', 'Popuni obavezna polja.' ),
	) );
}

function smena_notice_html() {
	if ( empty( $_GET['smena_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return '';
	}
	$code = sanitize_key( $_GET['smena_msg'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$all  = smena_messages();
	if ( ! isset( $all[ $code ] ) ) {
		return '';
	}
	$class = 'ok' === $all[ $code ][0] ? 'smena-notice' : 'smena-notice smena-notice-error';
	return '<div class="' . esc_attr( $class ) . '" role="status">' . esc_html( $all[ $code ][1] ) . '</div>';
}

/**
 * Preusmeri nazad sa porukom i prekini izvršavanje.
 */
function smena_redirect( $url, $msg = '' ) {
	$url = remove_query_arg( 'smena_msg', $url );
	if ( $msg ) {
		$url = add_query_arg( 'smena_msg', $msg, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * Inicijali za avatar bez slike: "Milica Petrović" → "MP".
 */
function smena_inicijali( $name ) {
	$parts = preg_split( '/\s+/u', trim( $name ) );
	$out   = '';
	foreach ( array_slice( $parts, 0, 2 ) as $p ) {
		$out .= mb_strtoupper( mb_substr( $p, 0, 1 ) );
	}
	return $out;
}
