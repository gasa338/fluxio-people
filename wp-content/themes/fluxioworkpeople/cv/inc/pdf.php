<?php
/**
 * CV – preuzimanje u PDF-u (plaćeno) i šabloni.
 *
 * Tok:
 *  1. Radnik na poslednjem koraku "Preuzmi PDF" bira šablon.
 *  2. Bez pristupa: dugme "Plati 99 RSD" → WooCommerce (paket "cv-pdf", kao ostali paketi).
 *  3. Posle uplate pristup važi SMENA_CV_PDF_DANA dana: neograničeno preuzimanje, svi šabloni, i posle izmena CV-a.
 *     Tokom globalnog promo perioda za radnike – besplatno.
 *  4. PDF pravi biblioteka Dompdf (cv/vendor) iz HTML šablona u cv/sabloni/.
 *
 * NOVI ŠABLON: napravi cv/sabloni/ime.php (dobija $m – vidi smena_cv_pdf_model()),
 * dodaj ga u smena_cv_sabloni() i (po želji) sličicu cv/assets/sabloni/ime.png.
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_CV_PDF_PAKET', 'cv-pdf' );
define( 'SMENA_CV_PDF_CENA', 99 );  // RSD – samo ako WooCommerce nije aktivan; inače važi cena proizvoda.
define( 'SMENA_CV_PDF_DANA', 30 );  // Koliko dana posle uplate može da se preuzima.
define( 'SMENA_CV_PDF_LIMIT', 30 ); // Najviše preuzimanja na sat (zaštita servera).

/* -------------------------------------------------------------------------
 * Šabloni
 * ---------------------------------------------------------------------- */

/**
 * Šabloni: kljuc => [ naziv, opis ]. Fajl: cv/sabloni/{kljuc}.php, sličica: cv/assets/sabloni/{kljuc}.png.
 */
function smena_cv_sabloni() {
	return apply_filters(
		'smena_cv_sabloni',
		array(
			'klasicni'  => array( 'naziv' => 'Klasični', 'opis' => 'Jedna kolona, ozbiljan izgled. Za hotele i restorane.' ),
			'moderni'   => array( 'naziv' => 'Moderni', 'opis' => 'Tamna bočna kolona sa kontaktom i veštinama.' ),
			'minimalni' => array( 'naziv' => 'Minimalni', 'opis' => 'Crno-beli, pregledan, lako ga čitaju i programi za zapošljavanje.' ),
			'topli'     => array( 'naziv' => 'Topli', 'opis' => 'Upadljivo zaglavlje u boji, veštine kao oznake. Za kafiće i barove.' ),
		)
	);
}

/* -------------------------------------------------------------------------
 * Paket i pristup
 * ---------------------------------------------------------------------- */

// Paket u WooCommerce-u (proizvod se pravi sam – SMENA_WC_PROIZVODI_VERZIJA).
add_filter(
	'smena_wc_paketi',
	function ( $paketi ) {
		$paketi[ SMENA_CV_PDF_PAKET ] = array( 'naziv' => 'CV u PDF-u – preuzimanje ' . SMENA_CV_PDF_DANA . ' dana', 'uloga' => 'radnik', 'dana' => SMENA_CV_PDF_DANA, 'cena' => SMENA_CV_PDF_CENA, 'kljuc' => 'cv_pdf_do' );
		return $paketi;
	}
);

// Osnovna cena (WooCommerce je zamenjuje cenom proizvoda – prioritet 10).
add_filter(
	'smena_cena',
	function ( $cena, $paket ) {
		return SMENA_CV_PDF_PAKET === $paket ? SMENA_CV_PDF_CENA : $cena;
	},
	5,
	2
);

// Plaćena porudžbina → pristup.
add_filter(
	'smena_wc_aktiviraj_paket',
	function ( $do, $paket, $profil, $dana ) {
		if ( SMENA_CV_PDF_PAKET !== $paket ) {
			return $do;
		}
		$do = smena_pomeri_istek( $profil, 'cv_pdf_do', $dana );
		smena_istorija_dodaj( $profil, 'cv_pdf', 'Plaćeno preuzimanje CV-a u PDF-u, važi do ' . smena_datum_dugo( $do ) );
		return $do;
	},
	10,
	4
);

// Posle naplate nazad na korak "Preuzmi PDF".
add_filter(
	'smena_wc_povratak_url',
	function ( $url, $paketi ) {
		return in_array( SMENA_CV_PDF_PAKET, $paketi, true ) ? smena_page_url( 'cv', array( 'korak' => 'preuzmi' ) ) : $url;
	},
	10,
	2
);

/**
 * Da li radnik sme da preuzme PDF.
 */
function smena_cv_pdf_pristup( $radnik_id ) {
	if ( smena_cv_pdf_promo() ) {
		return true;
	}
	$do = (string) smena_meta( $radnik_id, 'cv_pdf_do' );
	return $do && $do >= current_time( 'Y-m-d' );
}

/**
 * Besplatno tokom globalnog promo perioda za radnike.
 */
function smena_cv_pdf_promo() {
	return function_exists( 'smena_promo_globalni_aktivan' ) && smena_promo_globalni_aktivan( 'radnik' );
}

/* -------------------------------------------------------------------------
 * Model za šablon
 * ---------------------------------------------------------------------- */

/**
 * Podaci CV-a pripremljeni za šablon (šablon samo ispisuje, ništa ne računa).
 *
 *   ime, zanimanje, grad, foto (putanja do fajla ili ''),
 *   kontakt   [ [naziv, tekst] ]            – telefon, imejl, grad, link
 *   licno     [ [naziv, tekst] ]            – datum rođenja, vozačka, državljanstvo, radna dozvola…
 *   sazetak, godine (npr. "4 godine iskustva"),
 *   iskustva  [ pozicija, objekat, lokacija, period, zadaci[] ]
 *   skole     [ naslov, detalji ]
 *   strucne[], meke[], sertifikati[], jezici [ [jezik, nivo] ],
 *   dodatno   [ [naziv, tekst] ]            – polja dodata u strukturu kasnije (prikazuju se automatski),
 *   naslovi   [ kljuc_sekcije => naslov ]
 *
 * PDF je radnikov – privatna polja se prikazuju.
 */
function smena_cv_pdf_model( $radnik_id ) {
	$p        = smena_cv_podaci( $radnik_id );
	$struktura = smena_cv_struktura();
	$poznato  = array( 'ime', 'grad', 'telefon', 'email', 'link', 'datum_rodjenja', 'vozacka', 'drzavljanstvo', 'radna_dozvola', 'sazetak', 'iskustvo', 'iskustva', 'skole', 'strucne', 'meke', 'jezici_lista', 'obuke' );
	$tekst    = function ( $sekcija, $kljuc ) use ( $struktura, $p ) {
		$polje = isset( $struktura[ $sekcija ]['polja'][ $kljuc ] ) ? $struktura[ $sekcija ]['polja'][ $kljuc ] : null;
		return $polje ? smena_cv_vrednost_tekst( $polje, isset( $p[ $kljuc ] ) ? $p[ $kljuc ] : '', $p, $kljuc ) : '';
	};
	$lista    = function ( $kljuc ) use ( $p ) {
		$out = array_map( 'strval', isset( $p[ $kljuc ] ) ? (array) $p[ $kljuc ] : array() );
		if ( ! empty( $p[ $kljuc . '_ostalo' ] ) ) {
			$out = array_merge( $out, array_map( 'trim', explode( ',', $p[ $kljuc . '_ostalo' ] ) ) );
		}
		return array_values( array_filter( $out ) );
	};
	$par      = function ( $naziv, $t ) {
		return '' !== trim( (string) $t ) ? array( $naziv, $t ) : null;
	};

	$m = array(
		'ime'       => $p['ime'] ? $p['ime'] : get_the_title( $radnik_id ),
		'zanimanje' => smena_label( smena_zanimanja(), smena_meta( $radnik_id, 'zanimanje' ) ),
		'grad'      => (string) $p['grad'],
		'foto'      => smena_cv_pdf_foto( $radnik_id ),
		'kontakt'   => array_values( array_filter( array( $par( 'Telefon', $p['telefon'] ), $par( 'Imejl', $p['email'] ), $par( 'Mesto', $p['grad'] ), $par( 'Link', $p['link'] ) ) ) ),
		'licno'     => array_values(
			array_filter(
				array(
					$par( 'Datum rođenja', $tekst( 'osnovno', 'datum_rodjenja' ) ),
					$par( 'Vozačka dozvola', $tekst( 'osnovno', 'vozacka' ) ),
					$par( 'Državljanstvo', $p['drzavljanstvo'] ),
					$par( 'Radna dozvola', $tekst( 'osnovno', 'radna_dozvola' ) ),
				)
			)
		),
		'sazetak'   => (string) $p['sazetak'],
		'godine'    => '' !== (string) $p['iskustvo'] ? str_replace( '.', ',', $p['iskustvo'] ) . ' ' . smena_plural( (int) $p['iskustvo'], 'godina', 'godine', 'godina' ) . ' iskustva' : '',
		'iskustva'  => array(),
		'skole'     => array(),
		'strucne'   => $lista( 'strucne' ),
		'meke'      => $lista( 'meke' ),
		'sertifikati' => $lista( 'obuke' ),
		'jezici'    => array(),
		'dodatno'   => array(),
		'naslovi'   => array(),
	);

	foreach ( (array) $p['iskustva'] as $r ) {
		$m['iskustva'][] = array(
			'pozicija' => $r['pozicija'],
			'objekat'  => $r['objekat'],
			'lokacija' => $r['lokacija'],
			'period'   => smena_cv_period( $r ),
			'zadaci'   => array_values( array_filter( array_map( fn( $z ) => trim( ltrim( trim( $z ), '-•* ' ) ), explode( "\n", (string) $r['zadaci'] ) ) ) ),
		);
	}
	$skola_polja = $struktura['obrazovanje']['polja']['skole']['polja'];
	foreach ( (array) $p['skole'] as $r ) {
		$m['skole'][] = array(
			'naslov'  => $r['skola'],
			'detalji' => implode( ' · ', array_filter( array( $r['smer'], smena_cv_vrednost_tekst( $skola_polja['stepen'], $r['stepen'] ), $r['godina'], isset( $r['diploma'] ) ? $r['diploma'] : '' ) ) ),
		);
	}
	foreach ( (array) $p['jezici_lista'] as $r ) {
		$m['jezici'][] = array( $r['jezik'], $r['nivo'] );
	}

	// Naslovi sekcija + polja koja šablon ne zna (dodata kasnije u cv/polja.php).
	foreach ( $struktura as $sk => $sekcija ) {
		$m['naslovi'][ $sk ] = preg_replace( '/^\d+\.\s*/', '', $sekcija['naslov'] );
		foreach ( $sekcija['polja'] as $k => $polje ) {
			if ( in_array( $k, $poznato, true ) || 'ponavljanje' === $polje['tip'] ) {
				continue;
			}
			$t = smena_cv_vrednost_tekst( $polje, isset( $p[ $k ] ) ? $p[ $k ] : '', $p, $k );
			if ( '' !== $t ) {
				$m['dodatno'][] = array( $polje['label'], $t );
			}
		}
	}
	return apply_filters( 'smena_cv_pdf_model', $m, $radnik_id );
}

/**
 * Fotografija profila kao putanja do lokalnog fajla (Dompdf ne učitava slike sa interneta).
 */
function smena_cv_pdf_foto( $radnik_id ) {
	$id = get_post_thumbnail_id( $radnik_id );
	if ( ! $id ) {
		return '';
	}
	$src = wp_get_attachment_image_src( $id, 'medium' );
	$up  = wp_get_upload_dir();
	if ( ! $src || 0 !== strpos( $src[0], $up['baseurl'] ) ) {
		return '';
	}
	$putanja = $up['basedir'] . substr( $src[0], strlen( $up['baseurl'] ) );
	return file_exists( $putanja ) ? $putanja : '';
}

/**
 * HTML šablona sa podacima radnika (ili primer podataka za sličicu).
 */
function smena_cv_pdf_html( $m, $sablon ) {
	$sabloni = smena_cv_sabloni();
	if ( ! isset( $sabloni[ $sablon ] ) ) {
		$sablon = (string) array_key_first( $sabloni );
	}
	return smena_view( 'cv/sabloni/' . $sablon, array( 'm' => $m ) );
}

/**
 * Napravi PDF (bajtovi) iz HTML-a.
 */
function smena_cv_pdf_napravi( $html ) {
	require_once SMENA_CV_DIR . '/vendor/autoload.php';
	$up      = wp_get_upload_dir();
	$opcije  = new \Dompdf\Options();
	$opcije->set( 'defaultFont', 'DejaVu Sans' );
	$opcije->set( 'isRemoteEnabled', false );       // Bez učitavanja sa interneta.
	$opcije->set( 'isPhpEnabled', false );
	$opcije->set( 'isJavascriptEnabled', false );
	$opcije->set( 'chroot', array( SMENA_CV_DIR, $up['basedir'] ) ); // Samo fajlovi modula i fotografije.
	$opcije->set( 'dpi', 96 );
	$pdf = new \Dompdf\Dompdf( $opcije );
	$pdf->loadHtml( $html, 'UTF-8' );
	$pdf->setPaper( 'A4', 'portrait' );
	$pdf->render();
	return $pdf->output();
}

/* -------------------------------------------------------------------------
 * Preuzimanje
 * ---------------------------------------------------------------------- */

function smena_handle_cv_pdf() {
	list( $profil, $role ) = smena_form_guard( 'smena_cv_pdf' );
	$nazad = smena_page_url( 'cv', array( 'korak' => 'preuzmi' ) );
	if ( 'radnik' !== $role ) {
		smena_redirect( smena_page_url( 'profil' ), 'nema_pristup' );
	}
	if ( ! smena_cv_pdf_pristup( $profil ) ) {
		smena_redirect( $nazad, 'cv_pdf_plati' );
	}
	if ( ! smena_cv_ima( $profil ) ) {
		smena_redirect( $nazad, 'cv_pdf_prazno' );
	}
	$kljuc = 'smena_cv_pdf_' . $profil;
	$broj  = (int) get_transient( $kljuc );
	if ( $broj >= SMENA_CV_PDF_LIMIT ) {
		smena_redirect( $nazad, 'cv_pdf_cekaj' );
	}
	set_transient( $kljuc, $broj + 1, HOUR_IN_SECONDS );

	$sablon = isset( $_POST['sablon'] ) ? sanitize_key( wp_unslash( $_POST['sablon'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	update_user_meta( get_current_user_id(), 'smena_cv_sablon', $sablon );
	$m    = smena_cv_pdf_model( $profil );
	$bajt = smena_cv_pdf_napravi( smena_cv_pdf_html( $m, $sablon ) );

	if ( ! $broj ) {
		smena_istorija_dodaj( $profil, 'cv_pdf', 'Preuzet CV u PDF-u' );
	}
	$ime = sanitize_file_name( 'CV-' . remove_accents( $m['ime'] ) . '.pdf' );
	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="' . $ime . '"' );
	header( 'Content-Length: ' . strlen( $bajt ) );
	header( 'X-Content-Type-Options: nosniff' );
	echo $bajt; // phpcs:ignore WordPress.Security.EscapeOutput -- binarni PDF.
	exit;
}
add_action( 'admin_post_smena_cv_pdf', 'smena_handle_cv_pdf' );

/**
 * Primer podataka – za sličice šablona (cv/assets/sabloni/*.png) i pregled u adminu.
 */
function smena_cv_pdf_primer() {
	return array(
		'ime'         => 'Jelena Marković',
		'zanimanje'   => 'Konobarica',
		'grad'        => 'Novi Sad',
		'foto'        => '',
		'kontakt'     => array( array( 'Telefon', '+381 64 123 4567' ), array( 'Imejl', 'jelena@primer.rs' ), array( 'Mesto', 'Novi Sad' ) ),
		'licno'       => array( array( 'Vozačka dozvola', 'B' ), array( 'Državljanstvo', 'Srbija' ) ),
		'sazetak'     => 'Konobarica sa šest godina iskustva u restoranima i na proslavama do 300 gostiju. Brza, staložena u gužvi i dobra sa stalnim gostima. Tražim stalan posao ili vikend smene.',
		'godine'      => '6 godina iskustva',
		'iskustva'    => array(
			array( 'pozicija' => 'Šef sale', 'objekat' => 'Hotel Dunav', 'lokacija' => 'Novi Sad', 'period' => 'jun 2022 – danas', 'zadaci' => array( 'Raspored smena za tim od 8 konobara', 'Doček gostiju i rezervacije', 'Obuka novih radnika' ) ),
			array( 'pozicija' => 'Konobarica', 'objekat' => 'Restoran Stari grad', 'lokacija' => 'Novi Sad', 'period' => 'mart 2019 – maj 2022', 'zadaci' => array( 'Posluživanje hrane i pića', 'Naplata i rad na kasi' ) ),
		),
		'skole'       => array( array( 'naslov' => 'Ugostiteljsko-turistička škola', 'detalji' => 'Konobar · srednja škola · 2018' ) ),
		'strucne'     => array( 'Servis hrane i pića', 'Rad na kasi / fiskalizacija', 'Poznavanje vina' ),
		'meke'        => array( 'Komunikativnost', 'Timski rad', 'Rad pod pritiskom' ),
		'sertifikati' => array( 'HACCP / higijena hrane', 'Barista kurs' ),
		'jezici'      => array( array( 'Engleski', 'B2' ), array( 'Nemački', 'A2' ) ),
		'dodatno'     => array(),
		'naslovi'     => array( 'sazetak' => 'Profesionalni sažetak', 'rad' => 'Radno iskustvo', 'obrazovanje' => 'Obrazovanje', 'vestine' => 'Korisna znanja i veštine', 'jezici' => 'Jezici', 'sertifikati' => 'Sertifikati i obuke' ),
	);
}
