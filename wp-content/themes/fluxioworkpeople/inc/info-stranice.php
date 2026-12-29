<?php
/**
 * Informativne (marketinške / SEO) stranice i obični WordPress meniji.
 *
 *  - Dve lokacije menija: "smena_glavni" (zaglavlje, nadovezuje se na meni aplikacije)
 *    i "smena_futer" (podnožje). Uređuju se u Izgled → Meniji.
 *  - Stranice: Početna (landing za goste), Kako funkcioniše, Za radnike, Za poslodavce,
 *    O nama, Česta pitanja, Kontakt. Sadržaj dolazi iz šablona u /patterns (smena-*.php),
 *    a stranica koristi šablon "Informativna stranica (SEO)" (templates/page-info.html).
 *
 * Dokumentacija: docs/STRANICE-I-SEO.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Meniji
 * ---------------------------------------------------------------------- */

add_action(
	'after_setup_theme',
	function () {
		register_nav_menus(
			array(
				'smena_glavni' => 'Glavni meni (zaglavlje, posle menija aplikacije)',
				'smena_futer'  => 'Meni u podnožju',
			)
		);
	}
);

/**
 * Da li je stavka menija trenutno otvorena strana.
 * Stavka "arhiva tipa" (npr. Oglasi) je aktivna i na jednom oglasu i na stranicama pojmova tog tipa (/zanimanje/konobar/).
 */
function smena_meni_aktivna( $stavka ) {
	if ( 'post_type_archive' === $stavka->type ) {
		$tip  = $stavka->object;
		$tax  = array( 'oglas' => 'zanimanje', 'poslodavac' => 'tip_lokala' );
		$tax  = isset( $tax[ $tip ] ) ? $tax[ $tip ] : '';
		return is_post_type_archive( $tip ) || is_singular( $tip ) || ( $tax && is_tax( $tax ) );
	}
	$trenutni = untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?' ) );
	return '#' !== $stavka->url && untrailingslashit( strtok( (string) $stavka->url, '?' ) ) === $trenutni;
}

/**
 * Ikonica stavke menija iz CSS klase "ikona-{ime}" (Izgled → Meniji → Opcije ekrana → CSS klase).
 * Npr. klasa "ikona-koverta" → smena_icon( 'koverta' ). Vraća '' ako klase nema.
 */
function smena_meni_ikona( $stavka ) {
	foreach ( (array) $stavka->classes as $klasa ) {
		if ( 0 === strpos( (string) $klasa, 'ikona-' ) ) {
			return sanitize_key( substr( $klasa, 6 ) );
		}
	}
	return '';
}

/**
 * Meni za lokaciju kao stablo (dva nivoa), redom kao u Izgled → Meniji:
 *   [ [ 'naslov', 'url', 'aktivna', 'novi', 'ikona', 'deca' => [ … ] ], … ]
 * Stavka sa podstavkama u zaglavlju postaje padajući meni. Dublji nivoi se pripajaju drugom nivou.
 */
function smena_meni_stablo( $lokacija ) {
	$lokacije = get_nav_menu_locations();
	if ( empty( $lokacije[ $lokacija ] ) ) {
		return array();
	}
	$stavke = wp_get_nav_menu_items( $lokacije[ $lokacija ] );
	if ( ! $stavke ) {
		return array();
	}

	$vrh    = array(); // ID stavke prvog nivoa => podaci
	$koren  = array(); // ID bilo koje stavke => ID njenog pretka na prvom nivou
	foreach ( $stavke as $stavka ) {
		$podaci = array(
			'naslov'  => $stavka->title,
			'url'     => $stavka->url,
			'aktivna' => smena_meni_aktivna( $stavka ),
			'novi'    => '_blank' === $stavka->target,
			'ikona'   => smena_meni_ikona( $stavka ),
			'deca'    => array(),
		);
		$roditelj = (int) $stavka->menu_item_parent;
		if ( ! $roditelj || ! isset( $koren[ $roditelj ] ) ) {
			$vrh[ $stavka->ID ]   = $podaci;
			$koren[ $stavka->ID ] = $stavka->ID;
			continue;
		}
		$id_vrha                      = $koren[ $roditelj ];
		$koren[ $stavka->ID ]         = $id_vrha;
		$vrh[ $id_vrha ]['deca'][]    = $podaci;
		$vrh[ $id_vrha ]['aktivna'] = $vrh[ $id_vrha ]['aktivna'] || $podaci['aktivna'];
	}
	return array_values( $vrh );
}

/**
 * Samo prvi nivo menija (podnožje): [ [ 'naslov', 'url', 'aktivna', 'novi' ], … ].
 */
function smena_meni_stavke( $lokacija ) {
	return smena_meni_stablo( $lokacija );
}

/**
 * Podrazumevani glavni meni: Radnici · Oglasi · Poslodavci · O nama · Kontakt · Više ▾ (ostale stranice).
 * Sve se posle menja u Izgled → Meniji (redosled, nazivi, podmeniji, ikonice preko CSS klase "ikona-…").
 *
 * @param array $ids slug stranice => ID.
 */
function smena_glavni_meni_stavke( $ids ) {
	$stranica = function ( $slug ) use ( $ids ) {
		return isset( $ids[ $slug ] ) ? (int) $ids[ $slug ] : 0;
	};
	$stavke = array(
		array( 'Radnici', array( 'arhiva' => 'radnik' ), 'profil' ),
		array( 'Oglasi', array( 'arhiva' => 'oglas' ), 'torba' ),
		array( 'Poslodavci', array( 'arhiva' => 'poslodavac' ), 'zgrada' ),
		array( 'O nama', $stranica( 'o-nama' ), 'srce' ),
		array( 'Kontakt', $stranica( 'kontakt' ), 'koverta' ),
		array(
			'Više',
			'#',
			'',
			array(
				array( 'Kako funkcioniše', $stranica( 'kako-funkcionise' ), 'info' ),
				array( 'Za radnike', $stranica( 'za-radnike' ), 'profil' ),
				array( 'Za poslodavce', $stranica( 'za-poslodavce' ), 'zgrada' ),
				array( 'Česta pitanja', $stranica( 'cesta-pitanja' ), 'pomoc' ),
			),
		),
	);
	$pomoc = get_page_by_path( 'pomoc' );
	if ( $pomoc && 'publish' === $pomoc->post_status ) {
		$stavke[5][3][] = array( 'Pomoć', (int) $pomoc->ID, 'pomoc' );
	}
	return $stavke;
}

/* -------------------------------------------------------------------------
 * Informativne stranice
 * ---------------------------------------------------------------------- */

/**
 * Stranice: slug => [ naslov, šablon sadržaja (patterns/smena-{x}.php), meta opis (sažetak) ].
 * Meta opis ide u "Sažetak" stranice i koristi se kao <meta name="description">.
 */
function smena_info_stranice() {
	return array(
		'pocetna'         => array(
			'Početna',
			'pocetna',
			'Posao u ugostiteljstvu i radnici za lokale: konobari, kuvari, šankeri i baristi. Nađi smenu ili radnika u svom gradu, uz ocene u oba smera.',
		),
		'kako-funkcionise' => array(
			'Kako funkcioniše',
			'kako-funkcionise',
			'Kako radi Tezgarenje: besplatan profil za radnike, oglasi i pozivi za lokale, dogovor u četu, potvrda obe strane i ocene posle svake smene.',
		),
		'za-radnike'      => array(
			'Posao u ugostiteljstvu za radnike',
			'za-radnike',
			'Posao za konobare, kuvare, šankere i bariste: napravi besplatan profil, označi slobodne dane i prijavi se na smene u svom gradu.',
		),
		'za-poslodavce'   => array(
			'Radnici za ugostiteljstvo',
			'za-poslodavce',
			'Radnici za ugostiteljstvo: konobar za večeras, kuvar za sezonu. Pogledaj ko je slobodan u tvom gradu, uz ocene, i pozovi ga na smenu.',
		),
		'o-nama'          => array(
			'O nama',
			'o-nama',
			'Tezgarenje je aplikacija za ugostiteljstvo u Srbiji: brže popunjene smene za lokale i pošten posao za radnike, sa ocenama u oba smera i jasnim pravilima.',
		),
		'cesta-pitanja'   => array(
			'Česta pitanja',
			'cesta-pitanja',
			'Odgovori na najčešća pitanja o Tezgarenju: cena za radnike i poslodavce, prijava na smenu, ocene, otkazivanje, penali, pretplata i zaštita podataka.',
		),
		'kontakt'         => array(
			'Kontakt',
			'kontakt',
			'Kontaktiraj tim Tezgarenja: pitanja o nalogu, pretplati za poslodavce, saradnji ili prijavi problema. Odgovaramo radnim danima.',
		),
	);
}

/**
 * Sadržaj šablona (pattern) iz fajla patterns/smena-{ime}.php kao blok HTML.
 */
function smena_pattern_sadrzaj( $ime ) {
	$fajl = SMENA_DIR . '/patterns/smena-' . $ime . '.php';
	if ( ! file_exists( $fajl ) ) {
		return '';
	}
	ob_start();
	include $fajl;
	return trim( ob_get_clean() );
}

/**
 * Napravi informativne stranice (ako ne postoje) i podrazumevane menije (ako nisu dodeljeni).
 * Pokreće se pri aktivaciji teme; bezbedno je za ponavljanje – postojeće stranice i menije ne dira.
 */
function smena_napravi_info_stranice() {
	add_post_type_support( 'page', 'excerpt' );
	$ids = array();
	foreach ( smena_info_stranice() as $slug => $info ) {
		$postoji = get_page_by_path( $slug );
		if ( $postoji ) {
			$ids[ $slug ] = $postoji->ID;
			continue;
		}
		$ids[ $slug ] = wp_insert_post(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_name'     => $slug,
				'post_title'    => $info[0],
				'post_excerpt'  => $info[2],
				'post_content'  => smena_pattern_sadrzaj( $info[1] ),
				'page_template' => 'page-info',
			)
		);
	}

	$lokacije = get_nav_menu_locations();

	if ( empty( $lokacije['smena_glavni'] ) ) {
		$lokacije['smena_glavni'] = smena_napravi_meni( 'Glavni meni', smena_glavni_meni_stavke( $ids ) );
		update_option( 'smena_meni_v2', 1 ); // Nov sajt odmah dobija novu strukturu menija.
	}
	if ( empty( $lokacije['smena_futer'] ) ) {
		$lokacije['smena_futer'] = smena_napravi_meni(
			'Podnožje',
			array(
				array( 'Kako funkcioniše', $ids['kako-funkcionise'] ),
				array( 'Za radnike', $ids['za-radnike'] ),
				array( 'Za poslodavce', $ids['za-poslodavce'] ),
				array( 'Česta pitanja', $ids['cesta-pitanja'] ),
				array( 'O nama', $ids['o-nama'] ),
				array( 'Kontakt', $ids['kontakt'] ),
			)
		);
	}
	set_theme_mod( 'nav_menu_locations', $lokacije );
	smena_postavi_pocetnu();
	return $ids;
}
add_action( 'after_switch_theme', 'smena_napravi_info_stranice', 20 );

/**
 * Posle dodavanja novih fajlova u /patterns WordPress mora da osveži keš šablona teme.
 */
add_action(
	'after_switch_theme',
	function () {
		wp_get_theme()->delete_pattern_cache();
	}
);

/**
 * Napravi meni sa stavkama. Vraća ID menija. Postojeći meni istog imena se ne menja.
 *
 * Stavka: [ naslov, cilj, ikona (opciono), podstavke (opciono) ]
 *   cilj = ID stranice | URL | array( 'arhiva' => 'oglas' ) (lista tipa sadržaja)
 *   ikona = ime ikonice (upisuje se kao CSS klasa "ikona-{ime}")
 */
function smena_napravi_meni( $ime, $stavke ) {
	$postoji = wp_get_nav_menu_object( $ime );
	$meni_id = $postoji ? $postoji->term_id : wp_create_nav_menu( $ime );
	if ( is_wp_error( $meni_id ) ) {
		return 0;
	}
	if ( $postoji ) {
		return $meni_id; // Postojeći meni ne menjamo.
	}
	smena_dodaj_stavke_menija( $meni_id, $stavke, 0 );
	return $meni_id;
}

/**
 * Upiši stavke (i podstavke) u meni.
 */
function smena_dodaj_stavke_menija( $meni_id, $stavke, $roditelj ) {
	foreach ( $stavke as $stavka ) {
		$cilj = $stavka[1];
		if ( is_array( $cilj ) && ! empty( $cilj['arhiva'] ) ) {
			$args = array( 'menu-item-object' => $cilj['arhiva'], 'menu-item-type' => 'post_type_archive' );
		} elseif ( is_numeric( $cilj ) ) {
			if ( ! $cilj ) {
				continue; // Stranica ne postoji.
			}
			$args = array( 'menu-item-object-id' => (int) $cilj, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type' );
		} else {
			$args = array( 'menu-item-url' => $cilj, 'menu-item-type' => 'custom' );
		}
		$id = wp_update_nav_menu_item(
			$meni_id,
			0,
			$args + array(
				'menu-item-title'     => $stavka[0],
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $roditelj,
				'menu-item-classes'   => empty( $stavka[2] ) ? '' : 'ikona-' . $stavka[2],
			)
		);
		if ( ! is_wp_error( $id ) && ! empty( $stavka[3] ) ) {
			smena_dodaj_stavke_menija( $meni_id, $stavka[3], (int) $id );
		}
	}
}

/**
 * Jednokratno (postojeći sajt): nova struktura glavnog menija.
 * Pravi se NOV meni "Glavni meni (navigacija 2026)" i dodeljuje lokaciji; stari meni ostaje u Izgled → Meniji
 * (može da se vrati jednim izborom lokacije).
 */
add_action(
	'init',
	function () {
		if ( get_option( 'smena_meni_v2' ) || ! post_type_exists( 'oglas' ) ) {
			return;
		}
		$ids = array();
		foreach ( array_keys( smena_info_stranice() ) as $slug ) {
			$strana = get_page_by_path( $slug );
			if ( $strana && 'publish' === $strana->post_status ) {
				$ids[ $slug ] = $strana->ID;
			}
		}
		$meni = smena_napravi_meni( 'Glavni meni (navigacija 2026)', smena_glavni_meni_stavke( $ids ) );
		if ( $meni ) {
			$lokacije                 = get_nav_menu_locations();
			$lokacije['smena_glavni'] = $meni;
			set_theme_mod( 'nav_menu_locations', $lokacije );
		}
		update_option( 'smena_meni_v2', current_time( 'mysql' ) );
	},
	40
);

/**
 * Sažetak (excerpt) za stranice = meta opis za Google.
 */
add_action(
	'init',
	function () {
		add_post_type_support( 'page', 'excerpt' );
	}
);

/* -------------------------------------------------------------------------
 * Naslovna strana = obična WordPress stranica (Podešavanja → Čitanje → "Statična stranica")
 *
 * Šablon templates/front-page.html prikazuje sadržaj te stranice (blok "Sadržaj"), pa se naslovna
 * uređuje u blok editoru kao svaka druga stranica. Isto vidi svaki posetilac (gost, radnik, poslodavac, Google).
 * ---------------------------------------------------------------------- */

/**
 * ID stranice naslovne strane: izabrana u Podešavanja → Čitanje, inače stranica "pocetna" (0 ako je nema).
 */
function smena_pocetna_id() {
	if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
		return (int) get_option( 'page_on_front' );
	}
	$strana = get_page_by_path( 'pocetna' );
	return $strana ? (int) $strana->ID : 0;
}

/**
 * Postavi stranicu "pocetna" za naslovnu – samo ako naslovna još nije izabrana (izbor administratora se ne dira).
 */
function smena_postavi_pocetnu() {
	if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
		return;
	}
	$strana = get_page_by_path( 'pocetna' );
	if ( ! $strana ) {
		return;
	}
	if ( 'publish' !== $strana->post_status ) {
		wp_update_post( array( 'ID' => $strana->ID, 'post_status' => 'publish' ) );
	}
	update_option( 'page_on_front', (int) $strana->ID );
	update_option( 'show_on_front', 'page' );
}

/**
 * Sadržaj informativne stranice zameni novim šablonom (sa slikama i ikonicama) – SAMO ako stranica nikad nije
 * menjana posle pravljenja (datum izmene = datum objave). Izmenjene stranice se ne diraju.
 *
 * @return string[] Slugovi osveženih stranica.
 */
function smena_osvezi_info_stranice() {
	$osvezene = array();
	foreach ( smena_info_stranice() as $slug => $info ) {
		$strana = get_page_by_path( $slug );
		if ( ! $strana || $strana->post_modified_gmt !== $strana->post_date_gmt ) {
			continue;
		}
		$sadrzaj = smena_pattern_sadrzaj( $info[1] );
		if ( $sadrzaj && $sadrzaj !== $strana->post_content ) {
			wp_update_post( array( 'ID' => $strana->ID, 'post_content' => wp_slash( $sadrzaj ) ) ); // Stari sadržaj ostaje u Revizijama.
			$osvezene[] = $slug;
		}
	}
	return $osvezene;
}

/**
 * Jednokratno (postojeći sajt): naslovna postaje stranica "pocetna" + nove slike na neizmenjenim stranicama.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'smena_pocetna_v2' ) ) {
			return;
		}
		$osvezene = smena_osvezi_info_stranice();
		smena_postavi_pocetnu();
		update_option( 'smena_pocetna_v2', current_time( 'mysql' ) . ' · osvežene: ' . ( $osvezene ? implode( ', ', $osvezene ) : '-' ) );
	},
	45
);

/**
 * Sopstveni URL stranice "pocetna" (/pocetna/) preusmeravamo na naslovnu da ne bi bilo duplog sadržaja.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_page( 'pocetna' ) && ! is_front_page() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

/**
 * Sadržaj naslovne stranice (za stari ekran [smena_pocetna]; ili šablon ako stranica ne postoji).
 */
function smena_landing_html() {
	$strana  = get_post( smena_pocetna_id() );
	$sadrzaj = ( $strana && 'publish' === $strana->post_status ) ? $strana->post_content : smena_pattern_sadrzaj( 'pocetna' );
	if ( false !== strpos( $sadrzaj, 'smena_pocetna' ) ) {
		$sadrzaj = smena_pattern_sadrzaj( 'pocetna' ); // Stranica koja prikazuje samu sebe bi išla u beskonačnu petlju.
	}
	return do_blocks( $sadrzaj );
}

/* -------------------------------------------------------------------------
 * Pomoćnici za šablone (patterns/smena-*.php)
 *
 * Vraćaju ispravan blok HTML (Gutenberg), tako da je sadržaj u editoru izmenjiv blok po blok.
 * Tekst se prosleđuje kao HTML (dozvoljeni su <strong>, <em>, <a>).
 * ---------------------------------------------------------------------- */

/**
 * Sekcija: <section class="smena-sekcija …"><div class="smena-container">…</div></section>.
 */
function smena_b_sekcija( $sadrzaj, $klase = '' ) {
	$klase = trim( 'smena-sekcija ' . $klase );
	return '<!-- wp:group {"tagName":"section","className":"' . $klase . '","layout":{"type":"default"}} -->' . "\n"
		. '<section class="wp-block-group ' . $klase . '"><!-- wp:group {"className":"smena-container","layout":{"type":"default"}} -->' . "\n"
		. '<div class="wp-block-group smena-container">' . $sadrzaj . '</div>' . "\n"
		. '<!-- /wp:group --></section>' . "\n"
		. '<!-- /wp:group -->' . "\n\n";
}

/**
 * Naslov H1–H4. $klasa: "smena-display" (H1 velik) ili "smena-naslov-sekcije" (H2 sekcije).
 */
function smena_b_naslov( $tekst, $nivo = 2, $klasa = '' ) {
	$attrs = array();
	if ( 2 !== $nivo ) {
		$attrs['level'] = $nivo;
	}
	if ( $klasa ) {
		$attrs['className'] = $klasa;
	}
	$json = $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE ) : '';
	return '<!-- wp:heading' . $json . ' -->' . "\n"
		. '<h' . $nivo . ' class="' . trim( 'wp-block-heading ' . $klasa ) . '">' . $tekst . '</h' . $nivo . '>' . "\n"
		. '<!-- /wp:heading -->' . "\n";
}

/**
 * Pasus. $klasa: "smena-uvod" (veći uvodni tekst), "smena-nadnaslov", "smena-sitno".
 */
function smena_b_p( $html, $klasa = '' ) {
	$json = $klasa ? ' {"className":"' . $klasa . '"}' : '';
	$attr = $klasa ? ' class="' . $klasa . '"' : '';
	return '<!-- wp:paragraph' . $json . ' -->' . "\n" . '<p' . $attr . '>' . $html . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n";
}

/**
 * Lista. $klasa: "smena-lista-check", "smena-koraci" (numerisana), "smena-tagovi".
 */
function smena_b_lista( $stavke, $klasa = '', $numerisana = false ) {
	$attrs = array();
	if ( $numerisana ) {
		$attrs['ordered'] = true;
	}
	if ( $klasa ) {
		$attrs['className'] = $klasa;
	}
	$json  = $attrs ? ' ' . wp_json_encode( $attrs ) : '';
	$tag   = $numerisana ? 'ol' : 'ul';
	$html  = '<!-- wp:list' . $json . ' -->' . "\n" . '<' . $tag . ' class="' . trim( 'wp-block-list ' . $klasa ) . '">';
	foreach ( $stavke as $stavka ) {
		$html .= '<!-- wp:list-item -->' . "\n" . '<li>' . $stavka . '</li>' . "\n" . '<!-- /wp:list-item -->';
	}
	return $html . '</' . $tag . '>' . "\n" . '<!-- /wp:list -->' . "\n";
}

/**
 * Dugmad: [ [ 'Tekst', 'url', obrub (true/false) ], … ].
 */
function smena_b_dugmad( $dugmad ) {
	$html = '<!-- wp:buttons -->' . "\n" . '<div class="wp-block-buttons">';
	foreach ( $dugmad as $d ) {
		$obrub = ! empty( $d[2] );
		$html .= '<!-- wp:button' . ( $obrub ? ' {"className":"smena-dugme-obrub"}' : '' ) . ' -->' . "\n"
			. '<div class="wp-block-button' . ( $obrub ? ' smena-dugme-obrub' : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $d[1] ) . '">' . $d[0] . '</a></div>' . "\n"
			. '<!-- /wp:button -->';
	}
	return $html . '</div>' . "\n" . '<!-- /wp:buttons -->' . "\n";
}

/**
 * Kolone: niz HTML sadržaja (svaki element = jedna kolona). $klasa "smena-kartice" = kolone kao kartice.
 */
function smena_b_kolone( $kolone, $klasa = 'smena-kartice' ) {
	$json = $klasa ? ' {"className":"' . $klasa . '"}' : '';
	$html = '<!-- wp:columns' . $json . ' -->' . "\n" . '<div class="' . trim( 'wp-block-columns ' . $klasa ) . '">';
	foreach ( $kolone as $kolona ) {
		$html .= '<!-- wp:column -->' . "\n" . '<div class="wp-block-column">' . $kolona . '</div>' . "\n" . '<!-- /wp:column -->';
	}
	return $html . '</div>' . "\n" . '<!-- /wp:columns -->' . "\n";
}

/**
 * Pitanje i odgovor (blok "Detalji"). Svi ovakvi blokovi na stranici idu u FAQ strukturirane podatke.
 */
function smena_b_faq( $pitanje, $odgovor ) {
	return '<!-- wp:details {"className":"smena-faq"} -->' . "\n"
		. '<details class="wp-block-details smena-faq"><summary>' . $pitanje . '</summary><!-- wp:paragraph -->' . "\n"
		. '<p>' . $odgovor . '</p>' . "\n"
		. '<!-- /wp:paragraph --></details>' . "\n"
		. '<!-- /wp:details -->' . "\n";
}

/**
 * Relativna adresa slike teme iz assets/images/smena/ (radi i posle selidbe na drugi domen).
 *   smena_slika_url( 'pocetna.svg' ) → /wp-content/themes/fluxioworkpeople/assets/images/smena/pocetna.svg
 */
function smena_slika_url( $fajl ) {
	return wp_make_link_relative( get_theme_file_uri( 'assets/images/smena/' . $fajl ) );
}

/**
 * ID slike u Medijateci sa istim imenom fajla (npr. "ikone/star.svg" → prilog ".../uploads/2026/12/star.svg"), 0 ako je nema.
 * Ako ima više istih, uzima se poslednja dodata.
 */
function smena_slika_prilog( $fajl ) {
	static $kes = array();
	$ime = wp_basename( $fajl );
	if ( ! isset( $kes[ $ime ] ) ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- jednostavna pretraga po imenu fajla.
		$kes[ $ime ] = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_wp_attached_file' AND ( pm.meta_value = %s OR pm.meta_value LIKE %s ) AND p.post_type = 'attachment'
				 ORDER BY pm.post_id DESC LIMIT 1",
				$ime,
				'%/' . $wpdb->esc_like( $ime )
			)
		);
	}
	return $kes[ $ime ];
}

/**
 * Slika (blok "Slika") – u editoru se menja kao svaka druga slika (Zameni → Medijateka).
 * Ako je slika istog imena dodata u Medijateku, koristi se ona (sa ID-jem priloga); inače fajl iz teme.
 * $klasa: "smena-ilustracija" (velika slika u hero delu) ili "smena-ikonica" (ikonica na kartici).
 */
function smena_b_slika( $fajl, $alt = '', $klasa = 'smena-ilustracija' ) {
	$id = function_exists( 'get_post' ) ? smena_slika_prilog( $fajl ) : 0;
	if ( $id && wp_get_attachment_url( $id ) ) {
		$url  = wp_make_link_relative( wp_get_attachment_url( $id ) );
		$alt  = $alt ? $alt : (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$json = wp_json_encode( array( 'id' => $id, 'sizeSlug' => 'full', 'linkDestination' => 'none', 'className' => $klasa ) );
		return '<!-- wp:image ' . $json . ' -->' . "\n"
			. '<figure class="wp-block-image size-full ' . $klasa . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/></figure>' . "\n"
			. '<!-- /wp:image -->' . "\n";
	}
	return '<!-- wp:image {"className":"' . $klasa . '"} -->' . "\n"
		. '<figure class="wp-block-image ' . $klasa . '"><img src="' . esc_url( smena_slika_url( $fajl ) ) . '" alt="' . esc_attr( $alt ) . '"/></figure>' . "\n"
		. '<!-- /wp:image -->' . "\n";
}

/**
 * Ikonica na vrhu kartice: smena_b_ikona( 'star' ) → assets/images/smena/ikone/star.svg (ukrasna, bez alt teksta).
 */
function smena_b_ikona( $ime ) {
	return smena_b_slika( 'ikone/' . $ime . '.svg', '', 'smena-ikonica' );
}

/**
 * Hero u dve kolone: tekst levo, ilustracija desno (na mobilnom slika ide ispod teksta).
 */
function smena_b_hero( $tekst, $fajl, $alt ) {
	return '<!-- wp:columns {"verticalAlignment":"center","className":"smena-hero-kolone"} -->' . "\n"
		. '<div class="wp-block-columns are-vertically-aligned-center smena-hero-kolone"><!-- wp:column {"verticalAlignment":"center","width":"56%"} -->' . "\n"
		. '<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:56%">' . $tekst . '</div>' . "\n"
		. '<!-- /wp:column -->' . "\n\n"
		. '<!-- wp:column {"verticalAlignment":"center","width":"44%"} -->' . "\n"
		. '<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:44%">' . smena_b_slika( $fajl, $alt ) . '</div>' . "\n"
		. '<!-- /wp:column --></div>' . "\n"
		. '<!-- /wp:columns -->' . "\n";
}

/**
 * Ekran aplikacije unutar stranice (npr. kontakt forma, najnovije smene).
 */
function smena_b_ekran( $ekran ) {
	return '<!-- wp:smena/ekran {"ekran":"' . esc_attr( $ekran ) . '"} /-->' . "\n";
}

/**
 * Relativan link na stranicu aplikacije (radi i posle selidbe na drugi domen).
 */
function smena_b_url( $slug, $args = array() ) {
	return wp_make_link_relative( smena_page_url( $slug, $args ) );
}

/* -------------------------------------------------------------------------
 * Kontakt forma
 * ---------------------------------------------------------------------- */

/**
 * Obrada kontakt forme: provera, zaštita od spama (skriveno polje + 1 poruka po minutu), slanje imejla.
 */
function smena_handle_kontakt() {
	check_admin_referer( 'smena_kontakt' );
	$nazad = wp_get_referer() ? wp_get_referer() : home_url( '/kontakt/' );
	$nazad = remove_query_arg( 'smena_msg', $nazad );

	// phpcs:disable WordPress.Security.NonceVerification -- nonce je proveren iznad.
	if ( ! empty( $_POST['website'] ) ) { // Skriveno polje – popunjavaju ga samo botovi.
		smena_redirect( $nazad, 'kontakt_poslat' );
	}
	$ime    = isset( $_POST['ime'] ) ? sanitize_text_field( wp_unslash( $_POST['ime'] ) ) : '';
	$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$tema   = isset( $_POST['tema'] ) ? sanitize_text_field( wp_unslash( $_POST['tema'] ) ) : '';
	$poruka = isset( $_POST['poruka'] ) ? sanitize_textarea_field( wp_unslash( $_POST['poruka'] ) ) : '';
	// phpcs:enable

	if ( ! $ime || ! is_email( $email ) || mb_strlen( $poruka ) < 10 ) {
		smena_redirect( $nazad . '#kontakt-forma', 'kontakt_greska' );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$kljuc = 'smena_kontakt_' . md5( $ip );
	if ( get_transient( $kljuc ) ) {
		smena_redirect( $nazad . '#kontakt-forma', 'kontakt_cekaj' );
	}
	set_transient( $kljuc, 1, MINUTE_IN_SECONDS );

	$primalac = apply_filters( 'smena_kontakt_email', get_option( 'admin_email' ) );
	smena_email(
		'kontakt',
		$primalac,
		'Tezgarenje kontakt: ' . ( $tema ? $tema : 'poruka' ) . ' – ' . $ime,
		"Ime: {$ime}\nImejl: {$email}\nTema: {$tema}\n\n{$poruka}",
		array( 'headers' => array( 'Reply-To: ' . $ime . ' <' . $email . '>' ) )
	);
	smena_redirect( $nazad . '#kontakt-forma', 'kontakt_poslat' );
}
add_action( 'admin_post_smena_kontakt', 'smena_handle_kontakt' );
add_action( 'admin_post_nopriv_smena_kontakt', 'smena_handle_kontakt' );
