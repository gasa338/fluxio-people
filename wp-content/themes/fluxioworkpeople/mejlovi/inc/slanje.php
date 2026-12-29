<?php
/**
 * Slanje imejlova aplikacije: smena_email() + HTML šablon u brend bojama + dnevnik poslatih.
 *
 * Svi imejlovi aplikacije idu kroz smena_email() (ne direktno wp_mail), pa administrator na jednom mestu
 * vidi spisak, uključuje/isključuje imejlove, menja naslov i tekst i vidi šta je poslato.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pošalji imejl aplikacije.
 *
 *   smena_email( 'pretplata_istice', $user->user_email, 'Tezgarenje: pretplata ističe…', "Pretplata važi do…" );
 *
 * @param string $tip     ključ iz smena_mejl_tipovi()
 * @param string $za      imejl adresa primaoca
 * @param string $naslov  naslov koji aplikacija napravi ({naslov})
 * @param string $sadrzaj tekst koji aplikacija napravi ({sadrzaj}) – običan tekst, linkovi postaju klikabilni
 * @param array  $args    'zamene' => [ '{lokal}' => '…' ], 'headers' => [], 'dugme' => [ 'tekst', 'url' ]
 * @return bool
 */
function smena_email( $tip, $za, $naslov, $sadrzaj, $args = array() ) {
	$args = wp_parse_args( $args, array( 'zamene' => array(), 'headers' => array(), 'dugme' => array() ) );
	$pod  = smena_mejl_tip_podesavanja( $tip );

	if ( empty( $pod['ukljucen'] ) ) {
		smena_mejl_dnevnik_upis( $tip, $za, $naslov, 'isključen' );
		return false;
	}

	$korisnik = is_email( $za ) ? get_user_by( 'email', $za ) : false;
	$zamene   = array_merge(
		array(
			'{naslov}'  => $naslov,
			'{sadrzaj}' => $sadrzaj,
			'{ime}'     => $korisnik ? $korisnik->display_name : '',
			'{sajt}'    => SMENA_NAZIV,
			'{url}'     => home_url( '/' ),
		),
		(array) $args['zamene']
	);

	$predmet   = trim( strtr( '' !== trim( $pod['naslov'] ) ? $pod['naslov'] : '{naslov}', $zamene ) );
	$tekst     = strtr( '' !== trim( $pod['tekst'] ) ? $pod['tekst'] : '{sadrzaj}', $zamene );
	$zaglavlje = trim( strtr( '' !== trim( $pod['zaglavlje'] ) ? $pod['zaglavlje'] : '{naslov}', $zamene ) );

	$opste   = smena_mejl_podesavanja();
	$headers = (array) $args['headers'];
	if ( 'html' === $opste['format'] ) {
		$poruka    = smena_mejl_html( $zaglavlje, $tekst, $args['dugme'] );
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
	} else {
		$poruka = $tekst . "\n\n—\n" . $opste['podnozje'];
	}

	$od_ime    = fn() => $opste['od_ime'];
	$od_adresa = fn() => $opste['od_adresa'];
	if ( $opste['od_ime'] ) {
		add_filter( 'wp_mail_from_name', $od_ime, 20 );
	}
	if ( is_email( $opste['od_adresa'] ) ) {
		add_filter( 'wp_mail_from', $od_adresa, 20 );
	}
	$GLOBALS['smena_mejl_greska'] = '';
	$ok = wp_mail( $za, $predmet, $poruka, $headers );
	remove_filter( 'wp_mail_from_name', $od_ime, 20 );
	remove_filter( 'wp_mail_from', $od_adresa, 20 );

	smena_mejl_dnevnik_upis( $tip, $za, $predmet, smena_mejl_status( $ok ) );
	return $ok;
}

/**
 * HTML imejl u brend bojama (tabele i stilovi u liniji – tako rade svi programi za poštu).
 */
function smena_mejl_html( $zaglavlje, $tekst, $dugme = array() ) {
	$opste = smena_mejl_podesavanja();
	$boja  = array(
		'brend'   => '#000b50',
		'pozad'   => '#f2f4f9',
		'tekst'   => '#000b50',
		'prigus'  => '#5a6280',
		'link'    => '#1d6ae5',
		'isticaj' => '#ffc729',
	);
	// Tekst: bez HTML-a, linkovi klikabilni, novi redovi kao <br>.
	$telo = nl2br( make_clickable( esc_html( $tekst ) ) );
	$telo = str_replace( '<a href=', '<a style="color:' . $boja['link'] . ';font-weight:600;word-break:break-all" href=', $telo );

	$dugme_html = '';
	if ( ! empty( $dugme[0] ) && ! empty( $dugme[1] ) ) {
		$dugme_html = '<p style="margin:28px 0 0"><a href="' . esc_url( $dugme[1] ) . '" style="display:inline-block;background:' . $boja['isticaj'] . ';color:#000b50;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px">' . esc_html( $dugme[0] ) . '</a></p>';
	}

	return '<!doctype html><html lang="sr-Latn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $zaglavlje ) . '</title></head>'
		. '<body style="margin:0;padding:0;background:' . $boja['pozad'] . ';font-family:Manrope,Segoe UI,Arial,sans-serif;color:' . $boja['tekst'] . '">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $boja['pozad'] . ';padding:24px 12px"><tr><td align="center">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px">'
		. '<tr><td style="background:' . $boja['brend'] . ';border-radius:16px 16px 0 0;padding:20px 28px">'
		. '<a href="' . esc_url( home_url( '/' ) ) . '" style="color:#ffffff;text-decoration:none;font-size:22px;font-weight:800">' . esc_html( mb_strtolower( SMENA_NAZIV ) ) . '<span style="color:' . $boja['isticaj'] . '">.</span></a>'
		. '</td></tr>'
		. '<tr><td style="background:#ffffff;padding:28px;border-radius:0 0 16px 16px">'
		. '<h1 style="margin:0 0 16px;font-size:21px;line-height:1.3;color:' . $boja['tekst'] . '">' . esc_html( $zaglavlje ) . '</h1>'
		. '<div style="font-size:15px;line-height:1.65;color:' . $boja['tekst'] . '">' . $telo . '</div>'
		. $dugme_html
		. '</td></tr>'
		. '<tr><td style="padding:18px 28px;font-size:12px;line-height:1.6;color:' . $boja['prigus'] . ';text-align:center">' . nl2br( esc_html( $opste['podnozje'] ) ) . '<br><a href="' . esc_url( home_url( '/' ) ) . '" style="color:' . $boja['prigus'] . '">' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</a></td></tr>'
		. '</table></td></tr></table></body></html>';
}

/* -------------------------------------------------------------------------
 * Dnevnik poslatih imejlova (poslednjih 300, vidi samo administrator)
 * ---------------------------------------------------------------------- */

function smena_mejl_dnevnik() {
	return (array) get_option( 'smena_mejl_dnevnik', array() );
}

function smena_mejl_dnevnik_upis( $tip, $za, $naslov, $status ) {
	$d = smena_mejl_dnevnik();
	array_unshift(
		$d,
		array(
			'vreme'  => current_time( 'mysql' ),
			'tip'    => $tip,
			'za'     => (string) $za,
			'naslov' => mb_substr( wp_strip_all_tags( (string) $naslov ), 0, 200 ),
			'status' => $status,
		)
	);
	update_option( 'smena_mejl_dnevnik', array_slice( $d, 0, (int) apply_filters( 'smena_mejl_dnevnik_broj', 300 ) ), false );
}

/**
 * Broj poslatih imejlova po vrsti (iz dnevnika).
 */
function smena_mejl_dnevnik_brojevi() {
	$out = array();
	foreach ( smena_mejl_dnevnik() as $r ) {
		if ( in_array( $r['status'], array( 'poslat', 'predat serveru' ), true ) ) {
			$out[ $r['tip'] ] = ( isset( $out[ $r['tip'] ] ) ? $out[ $r['tip'] ] : 0 ) + 1;
		}
	}
	return $out;
}

/**
 * Status za dnevnik. Bez SMTP dodatka "uspeh" znači samo da je server PRIMIO poruku (PHP mail), ne da je isporučena.
 */
function smena_mejl_status( $ok ) {
	if ( ! $ok ) {
		return 'greška' . ( ! empty( $GLOBALS['smena_mejl_greska'] ) ? ': ' . mb_substr( wp_strip_all_tags( $GLOBALS['smena_mejl_greska'] ), 0, 120 ) : '' );
	}
	return ( function_exists( 'smena_sistem_smtp_dodatak' ) && smena_sistem_smtp_dodatak() ) ? 'poslat' : 'predat serveru';
}

/**
 * Poruka greške pri slanju (za dnevnik).
 */
add_action(
	'wp_mail_failed',
	function ( $greska ) {
		$GLOBALS['smena_mejl_greska'] = $greska->get_error_message();
	}
);
