<?php
/**
 * Zakonske stranice: spisak, pravljenje (jednom), veza sa WordPress-om i WooCommerce-om, linkovi u podnožju.
 *
 * Stranice su obične WordPress stranice (blok editor), napravljene iz šablona patterns/smena-{slug}.php.
 * Posle pravljenja tekst se menja u Stranice → Uredi; tema ga više ne dira.
 *
 * Deo modula pravno/ (vidi pravno/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Datum od kog važe uslovi (upisuje se korisniku pri registraciji, da se zna koju verziju je prihvatio).
 * Kad bitno promeniš Uslove korišćenja, promeni i ovaj datum.
 */
if ( ! defined( 'SMENA_USLOVI_VERZIJA' ) ) {
	define( 'SMENA_USLOVI_VERZIJA', '2026-12-28' );
}

/**
 * Stranice: slug => [ naslov, meta opis (sažetak), kratak naziv za podnožje ].
 * Šablon sadržaja: patterns/smena-{slug}.php.
 */
function smena_pravne_stranice() {
	return array(
		'uslovi-koriscenja'    => array( 'Uslovi korišćenja', 'Uslovi korišćenja aplikacije Tezgarenje: nalozi radnika i lokala, oglasi, prijave, čet, ocene, otkazivanje i odgovornost.', 'Uslovi korišćenja' ),
		'politika-privatnosti' => array( 'Politika privatnosti', 'Kako Tezgarenje prikuplja, koristi i čuva podatke o ličnosti, ko ih vidi, koliko dugo se čuvaju i kako ostvaruješ svoja prava.', 'Privatnost' ),
		'politika-kolacica'    => array( 'Politika kolačića', 'Koje kolačiće koristi Tezgarenje: samo neophodne kolačiće za prijavu i plaćanje, bez praćenja i reklama.', 'Kolačići' ),
		'uslovi-pretplate'     => array( 'Uslovi pretplate i plaćanja', 'Uslovi kupovine plaćenih usluga na Tezgarenju: pretplata za lokale, dodaci za radnike, plaćanje, obnova, odustanak i reklamacije.', 'Uslovi plaćanja' ),
		'podaci-o-pruzaocu'    => array( 'Podaci o pružaocu usluge', 'Podaci o firmi koja pruža uslugu Tezgarenje: naziv, sedište, matični broj, PIB i kontakt.', 'Podaci o firmi' ),
	);
}

/**
 * Adresa zakonske stranice (radi i pre nego što je stranica napravljena).
 */
function smena_pravna_url( $slug ) {
	return smena_page_url( $slug );
}

/**
 * Napravi zakonske stranice koje ne postoje i poveži ih sa WordPress-om i WooCommerce-om.
 * Bezbedno za ponavljanje: postojeće stranice se ne menjaju.
 *
 * @return int[] slug => ID stranice
 */
function smena_napravi_pravne_stranice() {
	add_post_type_support( 'page', 'excerpt' );
	$ids = array();
	foreach ( smena_pravne_stranice() as $slug => $info ) {
		$postoji = get_page_by_path( $slug );
		if ( $postoji ) {
			$ids[ $slug ] = (int) $postoji->ID;
			continue;
		}
		$sadrzaj = smena_pattern_sadrzaj( $slug );
		if ( '' === $sadrzaj ) {
			continue; // Nema šablona – ne pravimo praznu stranicu.
		}
		$id = wp_insert_post(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_name'     => $slug,
				'post_title'    => $info[0],
				'post_excerpt'  => $info[1],
				'post_content'  => wp_slash( $sadrzaj ),
				'page_template' => 'page-templates/info.php',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = (int) $id;
		}
	}

	// Podešavanja → Privatnost: naša politika, ako izabrana stranica nije objavljena (npr. WordPress-ov nacrt).
	$privatnost = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! empty( $ids['politika-privatnosti'] ) && ( ! $privatnost || 'publish' !== get_post_status( $privatnost ) ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['politika-privatnosti'] );
	}
	// WooCommerce → Napredno → „Uslovi i odredbe“: polje za prihvatanje na plaćanju vodi na uslove kupovine.
	if ( ! empty( $ids['uslovi-pretplate'] ) && ! get_option( 'woocommerce_terms_page_id' ) ) {
		update_option( 'woocommerce_terms_page_id', $ids['uslovi-pretplate'] );
	}
	return $ids;
}
add_action( 'after_switch_theme', 'smena_napravi_pravne_stranice', 25 );

/**
 * Jednokratno (postojeći sajt): napravi zakonske stranice.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'smena_pravne_v1' ) || ! function_exists( 'smena_pattern_sadrzaj' ) ) {
			return;
		}
		$ids = smena_napravi_pravne_stranice();
		if ( count( $ids ) < count( smena_pravne_stranice() ) ) {
			return; // Neka stranica nije napravljena – pokušaj ponovo pri sledećem učitavanju.
		}
		update_option( 'smena_pravne_v1', current_time( 'mysql' ) . ' · ' . implode( ', ', array_map( fn( $s, $id ) => $s . ' #' . $id, array_keys( $ids ), $ids ) ), false );
	},
	46
);

/**
 * Linkovi na zakonske stranice (za donju traku podnožja i formu registracije).
 *
 * @return array[] [ [ kratak naziv, url ], … ] samo objavljene stranice
 */
function smena_pravni_linkovi() {
	$out = array();
	foreach ( smena_pravne_stranice() as $slug => $info ) {
		$strana = get_page_by_path( $slug );
		if ( $strana && 'publish' === $strana->post_status ) {
			$out[] = array( $info[2], get_permalink( $strana ) );
		}
	}
	return $out;
}

/**
 * Poruka na zakonskoj stranici posle preusmeravanja (npr. „Odjavljen si sa promotivnih imejlova“).
 */
add_filter(
	'the_content',
	function ( $sadrzaj ) {
		if ( is_page( array_keys( smena_pravne_stranice() ) ) && in_the_loop() && is_main_query() ) {
			return smena_notice_html() . $sadrzaj;
		}
		return $sadrzaj;
	},
	5
);

/*
 * WooCommerce praćenje porekla porudžbine („Order Attribution“) postavlja kolačiće sbjs_* (izvor posete, reklama…).
 * To nisu neophodni kolačići, pa bi tražili baner za saglasnost. Aplikaciji ne trebaju – isključeni su.
 * Ako ih ikad uključiš, dodaj baner za kolačiće i dopuni Politiku kolačića.
 */
add_filter( 'wc_order_attribution_allow_tracking', '__return_false' );
