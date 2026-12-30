<?php
/**
 * UI pomoćnici: ikonice, navigacija, avatar, dugme za akciju nad prijavom.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Jednostavne linijske SVG ikonice (stil iz dizajna: tanke linije, teal boja).
 */
function smena_icon( $name, $class = 'size-5' ) {
	$paths = array(
		'pomoc'  => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.4a2.5 2.5 0 0 1 4.8.9c0 1.6-2.4 2.2-2.4 3.7"/><path d="M12 16.6v.1"/>',
		'berza'  => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><circle cx="17" cy="17" r="3.5"/>',
		'smene'  => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'poruke' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v9a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 4v-4h0A1.5 1.5 0 0 1 4 15.5z"/><path d="M8 9h8M8 12.5h5"/>',
		'profil' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1-4 4-6 7.5-6s6.5 2 7.5 6"/>',
		'pin'    => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'filter' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
		'star'   => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
		'back'   => '<path d="M15 5l-7 7 7 7"/>',
		'down'   => '<path d="m6 9 6 6 6-6"/>',
		'send'   => '<path d="M12 19V5M5 12l7-7 7 7"/>',
		'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'lock'   => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'pribor' => '<path d="m16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8"/><path d="M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7"/><path d="m2.1 21.8 6.4-6.3"/><path d="m19 5-7 7"/>',
		'strelica' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'meni'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'zatvori' => '<path d="M6 6l12 12M18 6 6 18"/>',
		'logout' => '<path d="M15 4h3.5A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5H15M10 16l-4-4 4-4M6 12h10"/>',
		// Kontrolna tabla i kartice (redizajn 2026-12).
		'dash'     => '<rect x="4" y="4" width="6.5" height="6.5" rx="2"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="2"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="2"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="2"/>',
		'dokument' => '<path d="M7 3.5h7l4.5 4.5v12a.5.5 0 0 1-.5.5H7a1.5 1.5 0 0 1-1.5-1.5v-14A1.5 1.5 0 0 1 7 3.5Z"/><path d="M9 12h6M9 16h4"/>',
		'zvono'    => '<path d="M6 16.5V11a6 6 0 1 1 12 0v5.5l1.5 1.5h-15L6 16.5Z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
		'obelezi'  => '<path d="M7 3.5h10a1 1 0 0 1 1 1V20l-6-3.5L6 20V4.5a1 1 0 0 1 1-1Z"/>',
		'srce'     => '<path d="M12 20s-7.5-4.4-7.5-10A4.2 4.2 0 0 1 12 7.6 4.2 4.2 0 0 1 19.5 10c0 5.6-7.5 10-7.5 10Z"/>',
		'podesavanja' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/>',
		'kanta'    => '<path d="M4.5 7h15M10 11v6M14 11v6M6 7l1 12.5A1.5 1.5 0 0 0 8.5 21h7a1.5 1.5 0 0 0 1.5-1.5L18 7M9 7V4.5A1 1 0 0 1 10 3.5h4a1 1 0 0 1 1 1V7"/>',
		'olovka'   => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/>',
		'torba'    => '<rect x="3.5" y="7.5" width="17" height="12" rx="2.5"/><path d="M9 7.5V5.5a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 15 5.5v2"/>',
		'pretraga' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
		'oko'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
		'oko-skriveno' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/><path d="M4 4l16 16"/>',
		'zgrada'   => '<path d="M4 20.5V5.5A1.5 1.5 0 0 1 5.5 4h8A1.5 1.5 0 0 1 15 5.5v15M15 10h3.5a1.5 1.5 0 0 1 1.5 1.5v9M3 20.5h18M8 8h3M8 12h3M8 16h3"/>',
		'lista'    => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
		'tacke'    => '<circle cx="12" cy="5.5" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="12" cy="18.5" r="1.2"/>',
		// Informativne stranice i meni (2026-12).
		'novac'    => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/>',
		'telefon'  => '<rect x="7" y="3" width="10" height="18" rx="2.2"/><path d="M11 17.5h2"/>',
		'stit'     => '<path d="M12 3.5 5 6v5.5c0 4.4 3 7.8 7 9 4-1.2 7-4.6 7-9V6l-7-2.5Z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
		'info'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5.5M12 7.8v.1"/>',
		'koverta'  => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="' . esc_attr( $class ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

/**
 * Stavke donje navigacije (mobilni) po ulozi. 'pages' = stranice na kojima je stavka aktivna.
 * Poslodavac ima i istaknuto dugme "Objavi" u sredini ('istaknuto' => true).
 */
function smena_nav_items() {
	$role = smena_current_role();
	$dash = function_exists( 'smena_dash_stranice' ) ? smena_dash_stranice() : array( 'profil' );
	if ( 'poslodavac' === $role ) {
		return array(
			'berza'  => array( 'label' => 'Radnici', 'ikona' => 'berza', 'url' => smena_page_url( 'berza-radnika' ), 'pages' => array( 'berza-radnika', 'berza-poslova', 'lokali' ) ),
			'smene'  => array( 'label' => 'Oglasi', 'ikona' => 'dokument', 'url' => smena_page_url( 'moje-smene' ), 'pages' => array( 'moje-smene' ) ),
			'objavi' => array( 'label' => 'Objavi', 'ikona' => 'plus', 'url' => smena_page_url( 'objavi-smenu' ), 'pages' => array( 'objavi-smenu' ), 'istaknuto' => true ),
			'poruke' => array( 'label' => 'Poruke', 'ikona' => 'poruke', 'url' => smena_page_url( 'poruke' ), 'pages' => array( 'poruke' ) ),
			'profil' => array( 'label' => 'Nalog', 'ikona' => 'dash', 'url' => smena_page_url( 'kontrolna-tabla' ), 'pages' => array_diff( $dash, array( 'moje-smene', 'objavi-smenu', 'poruke' ) ) ),
		);
	}
	if ( 'radnik' === $role ) {
		return array(
			'berza'  => array( 'label' => 'Poslovi', 'ikona' => 'berza', 'url' => smena_page_url( 'berza-poslova' ), 'pages' => array( 'berza-poslova', 'berza-radnika', 'lokali' ) ),
			'smene'  => array( 'label' => 'Smene', 'ikona' => 'smene', 'url' => smena_page_url( 'moje-smene' ), 'pages' => array( 'moje-smene', 'raspored' ) ),
			'poruke' => array( 'label' => 'Poruke', 'ikona' => 'poruke', 'url' => smena_page_url( 'poruke' ), 'pages' => array( 'poruke' ) ),
			'profil' => array( 'label' => 'Nalog', 'ikona' => 'dash', 'url' => smena_page_url( 'kontrolna-tabla' ), 'pages' => array_diff( $dash, array( 'moje-smene', 'raspored', 'poruke' ) ) ),
		);
	}
	return array(
		'berza'  => array( 'label' => 'Poslovi', 'ikona' => 'berza', 'url' => smena_page_url( 'berza-poslova' ), 'pages' => array( 'berza-poslova' ) ),
		'radnici' => array( 'label' => 'Radnici', 'ikona' => 'profil', 'url' => smena_page_url( 'berza-radnika' ), 'pages' => array( 'berza-radnika' ) ),
		'lokali' => array( 'label' => 'Lokali', 'ikona' => 'zgrada', 'url' => smena_page_url( 'lokali' ), 'pages' => array( 'lokali' ) ),
		'profil' => array( 'label' => 'Prijava', 'ikona' => 'profil', 'url' => smena_page_url( 'prijava' ), 'pages' => array( 'prijava', 'registracija' ) ),
	);
}

/**
 * Koja stavka donje navigacije je aktivna.
 */
function smena_nav_active() {
	$obj  = get_queried_object();
	$slug = ( $obj instanceof WP_Post && 'page' === $obj->post_type ) ? $obj->post_name : '';
	if ( function_exists( 'smena_arhiva_slug' ) && smena_arhiva_slug() ) {
		$slug = smena_arhiva_slug(); // Arhiva liste.
	} elseif ( is_singular( 'oglas' ) ) {
		$slug = 'berza-poslova';
	} elseif ( is_singular( 'radnik' ) ) {
		$slug = 'berza-radnika';
	} elseif ( is_singular( 'poslodavac' ) ) {
		$slug = 'lokali';
	} elseif ( is_front_page() ) {
		return ''; // Naslovna je informativna stranica (inc/info-stranice.php), ne lista.
	}
	foreach ( smena_nav_items() as $key => $item ) {
		if ( in_array( $slug, $item['pages'], true ) ) {
			return $key;
		}
	}
	return '';
}

/**
 * Avatar profila: slika (ako je dozvoljeno) ili inicijali.
 */
function smena_avatar( $profile_id, $size = 'size-12', $show_image = true ) {
	if ( $show_image && has_post_thumbnail( $profile_id ) ) {
		return get_the_post_thumbnail( $profile_id, 'thumbnail', array( 'class' => $size . ' rounded-full object-cover shrink-0' ) );
	}
	return '<span class="' . esc_attr( $size ) . ' shrink-0 rounded-full bg-gray-200 text-teal-900 font-medium flex items-center justify-center">' . esc_html( smena_inicijali( get_the_title( $profile_id ) ) ) . '</span>';
}

/**
 * Mala forma sa jednim dugmetom za akciju nad prijavom.
 */
function smena_akcija_form( $prijava_id, $akcija, $label, $style = 'smena-btn', $razlog = false ) {
	$html  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="w-full">';
	$html .= wp_nonce_field( 'smena_akcija', '_wpnonce', true, false );
	$html .= '<input type="hidden" name="action" value="smena_akcija">';
	$html .= '<input type="hidden" name="prijava_id" value="' . (int) $prijava_id . '">';
	$html .= '<input type="hidden" name="akcija" value="' . esc_attr( $akcija ) . '">';
	if ( $razlog ) {
		$html .= '<textarea name="razlog" class="smena-input mb-2" rows="2" required placeholder="' . esc_attr( $razlog ) . '"></textarea>';
	}
	$html .= '<button type="submit" class="' . esc_attr( $style ) . '">' . esc_html( $label ) . '</button>';
	$html .= '</form>';
	return $html;
}

/**
 * Početak forme koja ide na admin-post.php (nonce + action).
 */
function smena_form_open( $action, $extra = '' ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" ' . $extra . '>'
		. wp_nonce_field( $action, '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
}

/**
 * Logo / fotografija u krugu (kartice u redizajnu).
 *
 *  - ima sliku i sme da je vidi → prava slika;
 *  - ima sliku, a NE sme (fotografija radnika bez pretplate) → zamućena slika napravljena na serveru
 *    od sličice 12 px, pa se original nikad ne šalje u pregledač;
 *  - nema sliku → placeholder: krug u boji (boja iz naziva) sa inicijalima.
 *
 * @param int    $post_id profil (radnik/poslodavac)
 * @param string $klasa   veličina, npr. 'size-16 text-2xl'
 * @param bool   $sme     da li korisnik sme da vidi pravu sliku
 */
function smena_logo_html( $post_id, $klasa = 'size-14 text-xl', $sme = true ) {
	$naziv = get_the_title( $post_id );
	$slika = get_post_thumbnail_id( $post_id );
	if ( $slika && $sme ) {
		return '<span class="smena-logo ' . esc_attr( $klasa ) . '">' . wp_get_attachment_image( $slika, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '</span>';
	}
	if ( $slika ) {
		$mutno = smena_slika_mutna( $slika );
		if ( $mutno ) {
			return '<span class="smena-logo is-zamuceno ' . esc_attr( $klasa ) . '" title="Fotografija je vidljiva uz pretplatu"><img src="' . esc_attr( $mutno ) . '" alt=""></span>';
		}
	}
	$boje = array( '#ff4f17', '#00bf58', '#3d8af7', '#e8b55a', '#a066c9', '#7ed96a', '#28b9ec', '#f2c811', '#f25c9a', '#1d6ae5' );
	$boja = $boje[ abs( crc32( $naziv ) ) % count( $boje ) ];
	return '<span class="smena-logo ' . esc_attr( $klasa ) . '" style="background:' . esc_attr( $boja ) . '" aria-hidden="true">' . esc_html( smena_inicijali( $naziv ) ) . '</span>';
}

/**
 * Zamućena verzija slike kao data URI (12 px JPEG), keširano u meta priloga.
 */
function smena_slika_mutna( $attachment_id ) {
	$kes = get_post_meta( $attachment_id, '_smena_mutno', true );
	if ( $kes ) {
		return $kes;
	}
	$fajl = get_attached_file( $attachment_id );
	if ( ! $fajl || ! file_exists( $fajl ) ) {
		return '';
	}
	$ed = wp_get_image_editor( $fajl );
	if ( is_wp_error( $ed ) ) {
		return '';
	}
	$ed->resize( 12, 12, true );
	$ed->set_quality( 60 );
	$tmp = wp_tempnam( 'smena-mutno' );
	$rez = $ed->save( $tmp, 'image/jpeg' );
	if ( is_wp_error( $rez ) || empty( $rez['path'] ) ) {
		return '';
	}
	$uri = 'data:image/jpeg;base64,' . base64_encode( (string) file_get_contents( $rez['path'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	wp_delete_file( $rez['path'] );
	wp_delete_file( $tmp );
	update_post_meta( $attachment_id, '_smena_mutno', $uri );
	return $uri;
}

/**
 * Prikaz liste rezultata: 'grid' (kartice) ili 'lista' (redovi).
 * Izbor dolazi iz ?prikaz= ili kolačića "smena_prikaz" (pamti ga assets/js/smena.js), podrazumevano grid.
 */
function smena_prikaz() {
	// phpcs:disable WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
	$v = isset( $_GET['prikaz'] ) ? sanitize_key( wp_unslash( $_GET['prikaz'] ) ) : ( isset( $_COOKIE['smena_prikaz'] ) ? sanitize_key( wp_unslash( $_COOKIE['smena_prikaz'] ) ) : '' );
	// phpcs:enable
	return 'lista' === $v ? 'lista' : 'grid';
}

/**
 * Klase kontejnera rezultata za izabrani prikaz (mobilni: uvek jedna kartica u redu).
 */
function smena_prikaz_klase( $prikaz ) {
	return 'lista' === $prikaz ? 'flex flex-col gap-3' : 'grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 xl:grid-cols-3';
}
