<?php
/**
 * ARHIVE tipova sadržaja (WordPress standard) na postojećim adresama:
 *
 *   /berza-poslova/  = arhiva CPT "oglas"       (templates/archive-oglas.html      → views/berza-poslova.php)
 *   /berza-radnika/  = arhiva CPT "radnik"      (templates/archive-radnik.html     → views/berza-radnika.php)
 *   /lokali/         = arhiva CPT "poslodavac"  (templates/archive-poslodavac.html → views/berza-lokala.php)
 *
 * Stranice pojmova taksonomija koriste iste ekrane (inc/taksonomije.php):
 *   /zanimanje/{pojam}/  (templates/taxonomy-zanimanje.html  → berza poslova za to zanimanje)
 *   /tip-lokala/{pojam}/ (templates/taxonomy-tip_lokala.html → lokali tog tipa)
 *
 * Liste više nisu WordPress STRANICE sa kratkim kodom: koristi se hijerarhija šablona i GLAVNI upit arhive,
 * koji se podešava u pre_get_posts (filteri iz adrese, sortiranje, paginacija /page/2/).
 * Filteri i upiti su isti kao ranije (inc/filteri.php, inc/cpt-*.php) – samo se primenjuju na glavni upit.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tip sadržaja => adresa arhive (ista kao stari slug stranice).
 */
function smena_arhive() {
	return array(
		'oglas'      => 'berza-poslova',
		'radnik'     => 'berza-radnika',
		'poslodavac' => 'lokali',
	);
}

/**
 * Broj kartica po strani arhive.
 */
function smena_arhiva_po_strani( $slug ) {
	return 'lokali' === $slug ? 18 : 20;
}

/**
 * Adresa (slug) arhive koja je trenutno otvorena ('' ako nije arhiva aplikacije).
 */
function smena_arhiva_slug() {
	foreach ( smena_arhive() as $tip => $slug ) {
		if ( is_post_type_archive( $tip ) ) {
			return $slug;
		}
	}
	return '';
}

/**
 * Link arhive po adresi: 'berza-poslova' → http://…/berza-poslova/ ('' ako nije arhiva).
 */
function smena_arhiva_link( $slug ) {
	$tip = array_search( $slug, smena_arhive(), true );
	return ( $tip && post_type_exists( $tip ) ) ? (string) get_post_type_archive_link( $tip ) : '';
}

/**
 * Filteri arhive iz adrese (GET). Isto što su ranije ekrani čitali sami.
 */
function smena_arhiva_filteri( $slug ) {
	// phpcs:disable WordPress.Security.NonceVerification -- javna GET pretraga.
	$q = isset( $_GET['q'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ) ), 0, 60 ) : '';

	if ( 'berza-poslova' === $slug ) {
		$f = array(
			'grad'      => isset( $_GET['grad'] ) ? sanitize_text_field( wp_unslash( $_GET['grad'] ) ) : '', // Radniku je lokacija bitna.
			'zanimanje' => smena_get_lista( 'zanimanje', smena_zanimanja() ),
			'datum'     => smena_get_datumi(), // Smena počinje jednog od izabranih dana.
			'vrsta'     => smena_get_lista( 'vrsta', smena_vrste_angazovanja() ),
			'cena'      => smena_vidi_detalje_oglasa() ? smena_get_cena( 'poslovi' ) : array(), // Naknada je vidljiva samo prijavljenima.
			'za_mene'   => ! empty( $_GET['za_mene'] ) && 'radnik' === smena_current_role() ? '1' : '',
			'q'         => $q,
			'sort'      => isset( $_GET['sort'] ) && in_array( $_GET['sort'], array( 'novo', 'naknada', 'naknada-min', 'hitno' ), true ) ? sanitize_key( $_GET['sort'] ) : '',
		);
		// Naknada je vidljiva samo prijavljenima: gost ne sortira po njoj (inače bi saznao redosled iznosa).
		if ( ! smena_vidi_detalje_oglasa() && 0 === strpos( $f['sort'], 'naknada' ) ) {
			$f['sort'] = '';
		}
		$f['za_radnika'] = $f['za_mene'] ? smena_current_profile_id() : 0;
		if ( ! $f['zanimanje'] ) {
			$f['zanimanje'] = smena_tax_filter_strane( 'zanimanje' ); // Stranica pojma /zanimanje/konobar/.
		}
		return $f;
	}

	if ( 'berza-radnika' === $slug ) {
		$vidi = smena_poslodavac_aktivan() || current_user_can( 'manage_options' );
		$f    = array(
			// Poslodavcu lokacija u filteru nije potrebna (radnik sam bira gde radi) – grad se ne filtrira.
			'zanimanje'  => smena_get_lista( 'zanimanje', smena_zanimanja() ),
			'datum'      => smena_get_datumi(), // Slobodan BAR JEDNOG od izabranih dana (samo datum, bez sati).
			'stalno'     => ! empty( $_GET['stalno'] ) ? '1' : '',
			'cena'       => $vidi ? smena_get_cena( 'radnici' ) : array(), // Dnevnica: samo lokal sa pretplatom.
			'tip_lokala' => smena_get_lista( 'tip_lokala', smena_tipovi_lokala() ),
			'doba'       => smena_get_lista( 'doba', smena_doba_dana() ),
			'q'          => $q,
			'sort'       => isset( $_GET['sort'] ) && in_array( $_GET['sort'], array( 'novo', 'hitno', 'dnevnica', 'dnevnica-min' ), true ) ? sanitize_key( $_GET['sort'] ) : '',
		);
		// Dnevnica je zaštićena: sortiranje po njoj samo za poslodavce sa pretplatom.
		if ( ! $vidi && 0 === strpos( $f['sort'], 'dnevnica' ) ) {
			$f['sort'] = '';
		}
		return $f;
	}

	// Lokali.
	$f = array(
		'q'          => $q,
		'grad'       => isset( $_GET['grad'] ) ? sanitize_text_field( wp_unslash( $_GET['grad'] ) ) : '',
		'tip_lokala' => smena_get_lista( 'tip_lokala', smena_tipovi_lokala() ),
		'sort'       => isset( $_GET['sort'] ) && in_array( $_GET['sort'], array( 'ocena', 'novo', 'hitno', 'naknada' ), true ) ? sanitize_key( $_GET['sort'] ) : '',
	);
	if ( ! smena_vidi_detalje_oglasa() && 'naknada' === $f['sort'] ) {
		$f['sort'] = ''; // Naknada je vidljiva samo prijavljenima.
	}
	if ( ! $f['tip_lokala'] ) {
		$f['tip_lokala'] = smena_tax_filter_strane( 'tip_lokala' ); // Stranica pojma /tip-lokala/restoran/.
	}
	// phpcs:enable
	return $f;
}

/**
 * Argumenti upita za arhivu (isti kao za upite van arhive, npr. početna strana za prijavljene).
 */
function smena_arhiva_args( $slug, $f, $strana = 1 ) {
	if ( 'berza-poslova' === $slug ) {
		return smena_berza_poslova_args( $f, $strana );
	}
	if ( 'berza-radnika' === $slug ) {
		return smena_berza_radnika_args( $f, $strana );
	}
	return smena_berza_lokala_args( $f, $strana );
}

/**
 * Primeni argumente na postojeći WP_Query (glavni upit) – isto što radi smena_upit() za novi upit.
 */
function smena_upit_postavi( $q, $args ) {
	$args['suppress_filters'] = false; // Potreban je naš posts_clauses filter (inc/meta-tabele.php).
	if ( isset( $args['meta'] ) ) {
		$args['smena_meta'] = $args['meta'];
		unset( $args['meta'] );
	}
	if ( isset( $args['orderby'] ) && is_array( $args['orderby'] ) ) {
		$args['smena_orderby'] = $args['orderby'];
		unset( $args['orderby'] );
	}
	$args['ignore_sticky_posts'] = true;
	foreach ( $args as $k => $v ) {
		$q->set( $k, $v );
	}
}

/**
 * Glavni upit arhive: filteri iz adrese + sortiranje + paginacija.
 * Stari linkovi ?str=2 i dalje rade (prebacuju se na paged).
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		foreach ( smena_arhive() as $tip => $slug ) {
			if ( ! $q->is_post_type_archive( $tip ) ) {
				continue;
			}
			$strana = max( 1, (int) $q->get( 'paged' ) );
			if ( 1 === $strana && isset( $_GET['str'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$strana = max( 1, absint( $_GET['str'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			}
			$f                             = smena_arhiva_filteri( $slug );
			$GLOBALS['smena_arhiva_filteri'] = $f; // Ekran (views/berza-*.php) koristi iste filtere.
			smena_upit_postavi( $q, smena_arhiva_args( $slug, $f, $strana ) );
			$q->set( 'paged', $strana );
			return;
		}
	}
);

/**
 * Upit za ekran liste: glavni upit ako je otvorena arhiva, inače nov upit (npr. početna strana za prijavljene).
 * Vraća [ WP_Query, filteri ].
 */
function smena_arhiva_upit( $slug ) {
	global $wp_query;
	if ( smena_arhiva_slug() === $slug && isset( $GLOBALS['smena_arhiva_filteri'] ) ) {
		return array( $wp_query, $GLOBALS['smena_arhiva_filteri'] );
	}
	$f = smena_arhiva_filteri( $slug );
	return array( smena_upit( smena_arhiva_args( $slug, $f, isset( $_GET['str'] ) ? absint( $_GET['str'] ) : 1 ) ), $f ); // phpcs:ignore WordPress.Security.NonceVerification
}

/**
 * Osnovna adresa trenutne liste bez /page/N/ (za forme filtera i sortiranja, "Poništi filtere").
 */
function smena_lista_osnova() {
	$slug = smena_arhiva_slug();
	if ( $slug ) {
		return smena_arhiva_link( $slug );
	}
	return strtok( (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), '?' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
}

/**
 * Naslovi arhiva (u pregledaču i za SEO dodatke).
 */
function smena_arhiva_naslovi() {
	return array(
		'oglas'      => 'Poslovi u ugostiteljstvu',
		'radnik'     => 'Radnici za tvoju smenu',
		'poslodavac' => 'Lokali koji zapošljavaju',
	);
}
add_filter(
	'post_type_archive_title',
	function ( $naslov, $tip ) {
		$n = smena_arhiva_naslovi();
		return isset( $n[ $tip ] ) ? $n[ $tip ] : $naslov;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Jednokratni prelaz: stare STRANICE lista → nacrt (arhive preuzimaju iste adrese) + osvežavanje adresa
 * ---------------------------------------------------------------------- */

add_action(
	'init',
	function () {
		if ( get_option( 'smena_arhive_v1' ) ) {
			return;
		}
		foreach ( smena_arhive() as $slug ) {
			$strana = get_page_by_path( $slug );
			if ( $strana && 'publish' === $strana->post_status ) {
				// Stranica ostaje kao nacrt (može da se vrati) – adresu sada koristi arhiva.
				wp_update_post( array( 'ID' => $strana->ID, 'post_status' => 'draft' ) );
			}
		}
		flush_rewrite_rules( false );
		update_option( 'smena_arhive_v1', 1 );
	},
	99
);
