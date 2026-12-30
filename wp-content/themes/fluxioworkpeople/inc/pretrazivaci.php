<?php
/**
 * PRETRAŽIVAČI – samo pravila aplikacije koja SEO dodatak ne zna sam od sebe.
 *
 * SEO (naslovi, meta opisi, Open Graph, mapa sajta, WebSite/Organization, FAQ…) radi SEO dodatak
 * (npr. Yoast SEO, Rank Math). Tema ne ispisuje meta oznake.
 *
 * Ovde ostaje:
 *  1. noindex (Google ne prikazuje stranu) za:
 *     - privatne ekrane aplikacije (profil, poruke, raspored, kontrolna tabla, prijava, korpa…),
 *     - profile radnika (lični podaci) – vidi smena_indeksiraj_radnike(),
 *     - istekle i popunjene oglase,
 *     - filtrirane i stranične verzije berzi (indeksira se samo osnovna strana);
 *  2. iste strane su izbačene iz mape sajta (WordPress, Yoast, Rank Math);
 *  3. JobPosting (Google for Jobs) za aktivne oglase – SEO dodaci ga ne prave iz polja oglasa.
 *
 * Dokumentacija: docs/STRANICE-I-SEO.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Pravila
 * ---------------------------------------------------------------------- */

/**
 * Stranice aplikacije koje Google ne treba da indeksira (privatni ekrani).
 * Modul dashboard/ dodaje stranice kontrolne table (filter smena_noindex_stranice).
 */
function smena_noindex_stranice() {
	return apply_filters( 'smena_noindex_stranice', array( 'objavi-smenu', 'moje-smene', 'raspored', 'istorija', 'poruke', 'profil', 'cv', 'prijava', 'cart', 'checkout', 'my-account', 'shop' ) );
}

/**
 * Da li Google sme da indeksira profile radnika (lični podaci). Podrazumevano ne.
 */
function smena_indeksiraj_radnike() {
	return (bool) apply_filters( 'smena_indeksiraj_radnike', false );
}

/**
 * Da li je oglas istekao ili popunjen.
 */
function smena_oglas_zavrsen( $id ) {
	return smena_meta( $id, 'datum' ) < current_time( 'Y-m-d' ) || smena_meta( $id, 'popunjen' );
}

/**
 * Da li trenutnu stranu treba sakriti od pretraživača.
 */
function smena_noindex() {
	if ( is_page( smena_noindex_stranice() ) ) {
		return true;
	}
	if ( is_singular( 'radnik' ) && ! smena_indeksiraj_radnike() ) {
		return true;
	}
	if ( is_singular( 'oglas' ) ) {
		return smena_oglas_zavrsen( get_queried_object_id() );
	}
	// Filtrirane i stranične verzije berzi – indeksira se samo osnovna strana.
	if ( is_post_type_archive( array( 'oglas', 'radnik', 'poslodavac' ) ) && ( ! empty( $_GET ) || is_paged() ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	return false;
}

/**
 * ID-jevi privatnih stranica (za mapu sajta).
 */
function smena_noindex_stranice_ids() {
	$ids = array();
	foreach ( smena_noindex_stranice() as $slug ) {
		$strana = get_page_by_path( $slug );
		if ( $strana ) {
			$ids[] = $strana->ID;
		}
	}
	return $ids;
}

/* -------------------------------------------------------------------------
 * noindex: WordPress, Yoast SEO, Rank Math
 * ---------------------------------------------------------------------- */

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( smena_noindex() ) {
			$robots['noindex'] = true;
			if ( empty( $robots['nofollow'] ) ) {
				$robots['follow'] = true; // Linkove i dalje prati (osim kad je ceo sajt sakriven u Podešavanjima → Čitanje).
			}
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}
);

add_filter(
	'wpseo_robots_array',
	function ( $robots ) {
		if ( smena_noindex() ) {
			$robots['index'] = 'noindex';
		}
		return $robots;
	}
);

add_filter(
	'rank_math/frontend/robots',
	function ( $robots ) {
		if ( smena_noindex() ) {
			$robots['index'] = 'noindex';
		}
		return $robots;
	}
);

/* -------------------------------------------------------------------------
 * Mapa sajta: WordPress (wp-sitemap.xml)
 * ---------------------------------------------------------------------- */

add_filter(
	'wp_sitemaps_post_types',
	function ( $tipovi ) {
		if ( ! smena_indeksiraj_radnike() ) {
			unset( $tipovi['radnik'] );
		}
		unset( $tipovi['product'] ); // Proizvodi pretplate nisu javne stranice.
		return $tipovi;
	}
);

add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $tip ) {
		if ( 'page' === $tip ) {
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), smena_noindex_stranice_ids() );
		}
		if ( 'oglas' === $tip ) {
			$args['smena_meta']       = array( array( 'key' => 'datum', 'value' => current_time( 'Y-m-d' ), 'compare' => '>=', 'type' => 'DATE' ) );
			$args['suppress_filters'] = false;
		}
		return $args;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Mapa sajta: Yoast SEO i Rank Math
 * ---------------------------------------------------------------------- */

add_filter(
	'wpseo_exclude_from_sitemap_by_post_ids',
	function ( $ids ) {
		return array_merge( (array) $ids, smena_noindex_stranice_ids() );
	}
);

add_filter(
	'wpseo_sitemap_exclude_post_type',
	function ( $iskljuci, $tip ) {
		if ( 'product' === $tip || ( 'radnik' === $tip && ! smena_indeksiraj_radnike() ) ) {
			return true;
		}
		return $iskljuci;
	},
	10,
	2
);

add_filter(
	'wpseo_sitemap_entry',
	function ( $url, $tip, $objekat ) {
		if ( 'post' === $tip && isset( $objekat->post_type ) && 'oglas' === $objekat->post_type && smena_oglas_zavrsen( $objekat->ID ) ) {
			return false;
		}
		return $url;
	},
	10,
	3
);

add_filter(
	'rank_math/sitemap/exclude_post_type',
	function ( $iskljuci, $tip ) {
		if ( 'product' === $tip || ( 'radnik' === $tip && ! smena_indeksiraj_radnike() ) ) {
			return true;
		}
		return $iskljuci;
	},
	10,
	2
);

add_filter(
	'rank_math/sitemap/entry',
	function ( $url, $tip, $objekat ) {
		if ( 'post' === $tip && isset( $objekat->post_type ) ) {
			if ( in_array( $objekat->ID, smena_noindex_stranice_ids(), true ) || ( 'oglas' === $objekat->post_type && smena_oglas_zavrsen( $objekat->ID ) ) ) {
				return false;
			}
		}
		return $url;
	},
	10,
	3
);

/* -------------------------------------------------------------------------
 * JobPosting (Google for Jobs)
 * ---------------------------------------------------------------------- */

/**
 * JobPosting za oglas.
 * Naknada i tačna adresa NISU uključene, jer su po pravilima aplikacije vidljive samo prijavljenim korisnicima.
 */
function smena_job_posting( $id ) {
	$lokal  = (int) smena_meta( $id, 'poslodavac_id' );
	$vrsta  = smena_meta( $id, 'vrsta' );
	$tipovi = array(
		'jedna-smena' => array( 'TEMPORARY', 'PER_DIEM' ),
		'vise-smena'  => array( 'TEMPORARY', 'PART_TIME' ),
		'dogadjaj'    => array( 'TEMPORARY', 'PER_DIEM' ),
		'sezona'      => array( 'TEMPORARY', 'FULL_TIME' ),
		'part-time'   => array( 'PART_TIME' ),
	);
	$opis = wpautop( esc_html( wp_strip_all_tags( get_post_field( 'post_content', $id ) ) ) );
	foreach ( array( 'vestine' => 'Šta je potrebno', 'dodatni_uslovi' => 'Šta obezbeđujemo' ) as $kljuc => $naslov ) {
		if ( smena_meta( $id, $kljuc ) ) {
			$opis .= '<p><strong>' . $naslov . ':</strong> ' . esc_html( smena_meta( $id, $kljuc ) ) . '</p>';
		}
	}
	$opis .= '<p>Termin: ' . esc_html( smena_datum_dugo( smena_meta( $id, 'datum' ) ) . ', ' . smena_vreme( smena_meta( $id, 'vreme_od' ), smena_meta( $id, 'vreme_do' ) ) ) . '.</p>';

	$grad  = trim( explode( ',', (string) smena_meta( $id, 'grad' ) )[0] );
	$posao = array(
		'@context'             => 'https://schema.org',
		'@type'                => 'JobPosting',
		'title'                => get_the_title( $id ),
		'description'          => $opis,
		'datePosted'           => get_the_date( 'c', $id ),
		'validThrough'         => smena_meta( $id, 'datum' ) . 'T' . ( smena_meta( $id, 'vreme_do' ) ? smena_meta( $id, 'vreme_do' ) : '23:59' ) . ':00',
		'employmentType'       => isset( $tipovi[ $vrsta ] ) ? $tipovi[ $vrsta ] : 'TEMPORARY',
		'occupationalCategory' => smena_label( smena_zanimanja(), smena_meta( $id, 'zanimanje' ) ),
		'directApply'          => true,
		'hiringOrganization'   => array_filter(
			array(
				'@type'  => 'Organization',
				'name'   => get_the_title( $lokal ),
				'sameAs' => get_permalink( $lokal ),
				'logo'   => get_the_post_thumbnail_url( $lokal, 'medium' ),
			)
		),
		'jobLocation'          => array(
			'@type'   => 'Place',
			'address' => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => $grad,
				'addressCountry'  => 'RS',
			),
		),
		'identifier'           => array(
			'@type' => 'PropertyValue',
			'name'  => get_bloginfo( 'name' ),
			'value' => (string) $id,
		),
	);
	return apply_filters( 'smena_job_posting', $posao, $id );
}

/**
 * Ispis JobPosting u <head> – samo za objavljen, aktivan oglas.
 */
add_action(
	'wp_head',
	function () {
		if ( is_singular( 'oglas' ) && 'publish' === get_post_status() && ! smena_noindex() ) {
			echo '<script type="application/ld+json">' . wp_json_encode( smena_job_posting( get_queried_object_id() ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	},
	3
);
