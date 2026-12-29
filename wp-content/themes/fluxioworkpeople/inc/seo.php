<?php
/**
 * SEO bez dodatnih pluginova:
 *  - <meta name="description">, Open Graph i Twitter kartice,
 *  - strukturirani podaci (JSON-LD): WebSite + Organization (naslovna), JobPosting (oglasi → Google for Jobs),
 *    FAQPage (stranice sa blokovima "Detalji"),
 *  - noindex za privatne ekrane aplikacije, profile radnika i istekle oglase,
 *  - sitemap (wp-sitemap.xml) bez tih stranica,
 *  - lang="sr-Latn-RS" i čitljiviji naslovi oglasa.
 *
 * Ako je aktivan Yoast, Rank Math, AIOSEO ili SEOPress, naslove, meta oznake, Open Graph, WebSite/Organization
 * i FAQ prepuštamo pluginu. Ostaje samo ono što plugin ne zna o aplikaciji:
 *  - noindex za privatne ekrane, profile radnika i istekle oglase (i u Yoast-ovom robots/sitemap-u),
 *  - JobPosting za oglase (Google for Jobs) – Yoast ga ne pravi.
 *
 * Dokumentacija: docs/STRANICE-I-SEO.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Podešavanja
 * ---------------------------------------------------------------------- */

/**
 * Da li tema ispisuje meta oznake (false ako postoji SEO plugin).
 */
function smena_seo_aktivan() {
	$plugin = defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
	return (bool) apply_filters( 'smena_seo_aktivan', ! $plugin );
}

/**
 * Stranice aplikacije koje Google ne treba da indeksira (privatni ekrani).
 */
function smena_seo_noindex_stranice() {
	return apply_filters( 'smena_seo_noindex_stranice', array( 'objavi-smenu', 'moje-smene', 'raspored', 'istorija', 'poruke', 'profil', 'cv', 'prijava', 'cart', 'checkout', 'my-account', 'shop' ) );
}

/**
 * Opisi stranica aplikacije (ako stranica nema sažetak).
 */
function smena_seo_opisi_aplikacije() {
	return array(
		'berza-poslova' => 'Berza poslova u ugostiteljstvu: aktuelne smene za konobare, kuvare, šankere i bariste u Beogradu, Novom Sadu, Nišu i celoj Srbiji. Sortirano po oceni lokala.',
		'berza-radnika' => 'Berza radnika za ugostiteljstvo: konobari, kuvari, šankeri i baristi dostupni ove nedelje i ovog meseca, sa ocenama iz prethodnih smena.',
		'lokali'        => 'Lokali koji zapošljavaju: restorani, kafići, barovi, hoteli i keteringi sa aktivnim oglasima za smene, ocenama radnika i uslovima rada.',
		'pretplata'     => 'Pretplata za poslodavce na Tezgarenju: kontakti radnika, objava oglasa, pozivi i čet. Mesečno, pouzećem ili uplatom na račun, uz mogućnost otkazivanja.',
		'ocene'         => 'Kako funkcionišu ocene i pouzdanost na Tezgarenju: obavezno ocenjivanje u oba smera, otkazivanje, nedolasci i pravila za radnike i lokale.',
		'registracija'  => 'Napravi nalog na Tezgarenju: besplatan profil za radnike u ugostiteljstvu ili profil lokala za pronalaženje radnika.',
	);
}

/**
 * Da li Google sme da indeksira profile radnika (lični podaci). Podrazumevano ne.
 */
function smena_seo_indeksiraj_radnike() {
	return (bool) apply_filters( 'smena_seo_indeksiraj_radnike', false );
}

/* -------------------------------------------------------------------------
 * Jezik i naslov
 * ---------------------------------------------------------------------- */

/**
 * <html lang="sr-Latn-RS"> – sadržaj je na srpskom latinici i kada je admin na engleskom.
 */
add_filter(
	'language_attributes',
	function ( $output ) {
		if ( is_admin() || 0 === strpos( get_locale(), 'sr' ) ) {
			return $output;
		}
		return preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( apply_filters( 'smena_seo_jezik', 'sr-Latn-RS' ) ) . '"', $output );
	}
);

/**
 * Naslovi: naslovna = "Tezgarenje – posao u ugostiteljstvu…", oglas = "Naslov – Lokal, Grad".
 */
add_filter(
	'document_title_parts',
	function ( $delovi ) {
		if ( ! smena_seo_aktivan() ) {
			return $delovi; // Naslove uređuje SEO plugin (Yoast…).
		}
		if ( is_front_page() ) {
			$delovi['title']   = get_bloginfo( 'name' );
			$delovi['tagline'] = get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : 'Posao u ugostiteljstvu i radnici za lokale';
		} elseif ( is_singular( 'oglas' ) ) {
			$id             = get_queried_object_id();
			$lokal          = (int) smena_meta( $id, 'poslodavac_id' );
			$delovi['title'] = get_the_title( $id ) . ' – ' . get_the_title( $lokal ) . ', ' . smena_meta( $id, 'grad' );
		} elseif ( is_singular( 'poslodavac' ) ) {
			$delovi['title'] = get_the_title() . ' – ' . smena_label( smena_tipovi_lokala(), smena_meta( get_queried_object_id(), 'tip_lokala' ) ) . ', ' . smena_meta( get_queried_object_id(), 'grad' );
		}
		return $delovi;
	}
);

/* -------------------------------------------------------------------------
 * Meta opis
 * ---------------------------------------------------------------------- */

/**
 * Meta opis za trenutnu stranu (do ~160 znakova).
 */
function smena_seo_opis() {
	$opis = '';

	if ( is_front_page() ) {
		$strana = get_post( smena_pocetna_id() ); // Stranica izabrana u Podešavanja → Čitanje.
		$opis   = $strana ? $strana->post_excerpt : '';
		if ( ! $opis ) {
			$opis = 'Tezgarenje povezuje ugostiteljske lokale i radnike: konobare, kuvare, šankere i bariste. Nađi smenu ili radnika u svom gradu.';
		}
	} elseif ( is_singular( 'oglas' ) ) {
		$id    = get_queried_object_id();
		$lokal = (int) smena_meta( $id, 'poslodavac_id' );
		$opis  = sprintf(
			'%s u lokalu %s, %s. %s, %s. %s',
			smena_label( smena_zanimanja(), smena_meta( $id, 'zanimanje' ) ),
			get_the_title( $lokal ),
			smena_meta( $id, 'grad' ),
			smena_datum_dugo( smena_meta( $id, 'datum' ) ),
			smena_vreme( smena_meta( $id, 'vreme_od' ), smena_meta( $id, 'vreme_do' ) ),
			wp_strip_all_tags( get_post_field( 'post_content', $id ) )
		);
	} elseif ( is_singular( 'poslodavac' ) ) {
		$id   = get_queried_object_id();
		$opis = get_the_title( $id ) . ', ' . smena_meta( $id, 'grad' ) . '. ' . wp_strip_all_tags( get_post_field( 'post_content', $id ) );
	} elseif ( function_exists( 'smena_arhiva_slug' ) && smena_arhiva_slug() ) {
		$mapa = smena_seo_opisi_aplikacije(); // Arhive lista (berza-poslova, berza-radnika, lokali) – isti opisi kao ranije stranice.
		$opis = isset( $mapa[ smena_arhiva_slug() ] ) ? $mapa[ smena_arhiva_slug() ] : '';
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		$opis = $post->post_excerpt;
		if ( ! $opis ) {
			$mapa = smena_seo_opisi_aplikacije();
			$opis = isset( $mapa[ $post->post_name ] ) ? $mapa[ $post->post_name ] : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
		}
	}

	$opis = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $opis ) ) );
	if ( mb_strlen( $opis ) > 160 ) {
		$opis = rtrim( mb_substr( $opis, 0, 157 ), " ,.;:-–" ) . '…';
	}
	return apply_filters( 'smena_seo_opis', $opis );
}

/**
 * Slika za deljenje (Open Graph): istaknuta slika, logo lokala za oglas, logo sajta.
 */
function smena_seo_slika() {
	$id = 0;
	if ( is_singular( 'oglas' ) ) {
		$id = get_post_thumbnail_id( (int) smena_meta( get_queried_object_id(), 'poslodavac_id' ) );
	} elseif ( is_singular() && ! is_singular( 'radnik' ) ) {
		$id = get_post_thumbnail_id( get_queried_object_id() );
	}
	if ( ! $id ) {
		$id = (int) get_theme_mod( 'custom_logo' );
	}
	$url = $id ? wp_get_attachment_image_url( $id, 'large' ) : '';
	if ( ! $url && get_site_icon_url() ) {
		$url = get_site_icon_url( 512 );
	}
	return apply_filters( 'smena_seo_slika', $url );
}

/**
 * Kanonski URL trenutne strane.
 */
function smena_seo_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return get_permalink( get_queried_object_id() );
	}
	return home_url( add_query_arg( array() ) );
}

/**
 * Ispis meta oznaka u <head>.
 */
add_action(
	'wp_head',
	function () {
		if ( ! smena_seo_aktivan() ) {
			return;
		}
		$opis  = smena_seo_opis();
		$slika = smena_seo_slika();
		$tip   = is_singular( array( 'post', 'oglas' ) ) ? 'article' : 'website';

		if ( $opis ) {
			echo '<meta name="description" content="' . esc_attr( $opis ) . '">' . "\n";
		}
		$og = array(
			'og:locale'    => 'sr_RS',
			'og:type'      => $tip,
			'og:site_name' => get_bloginfo( 'name' ),
			'og:title'     => wp_get_document_title(),
			'og:description' => $opis,
			'og:url'       => smena_seo_url(),
			'og:image'     => $slika,
		);
		foreach ( array_filter( $og ) as $svojstvo => $vrednost ) {
			echo '<meta property="' . esc_attr( $svojstvo ) . '" content="' . esc_attr( $vrednost ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="' . ( $slika ? 'summary_large_image' : 'summary' ) . '">' . "\n";
		if ( is_front_page() && ! is_singular() ) {
			echo '<link rel="canonical" href="' . esc_url( home_url( '/' ) ) . '">' . "\n"; // WP ne ispisuje canonical za naslovnu.
		}
	},
	2
);

/* -------------------------------------------------------------------------
 * noindex i sitemap
 * ---------------------------------------------------------------------- */

/**
 * Da li trenutnu stranu treba sakriti od pretraživača.
 */
function smena_seo_noindex() {
	if ( is_page( smena_seo_noindex_stranice() ) ) {
		return true;
	}
	if ( is_singular( 'radnik' ) && ! smena_seo_indeksiraj_radnike() ) {
		return true;
	}
	if ( is_singular( 'oglas' ) ) {
		$id = get_queried_object_id();
		return smena_meta( $id, 'datum' ) < current_time( 'Y-m-d' ) || smena_meta( $id, 'popunjen' );
	}
	// Filtrirane i stranične verzije berzi – indeksira se samo osnovna strana.
	if ( ( is_post_type_archive( array( 'oglas', 'radnik', 'poslodavac' ) ) && ( ! empty( $_GET ) || is_paged() ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	return false;
}

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( smena_seo_noindex() ) {
			$robots['noindex'] = true;
			if ( empty( $robots['nofollow'] ) ) {
				$robots['follow'] = true; // Linkove i dalje prati (osim kad je ceo sajt sakriven u Podešavanjima → Čitanje).
			}
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}
);

/**
 * Sitemap: bez profila radnika i bez privatnih stranica aplikacije.
 */
add_filter(
	'wp_sitemaps_post_types',
	function ( $tipovi ) {
		if ( ! smena_seo_indeksiraj_radnike() ) {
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
			$ids = array();
			foreach ( smena_seo_noindex_stranice() as $slug ) {
				$strana = get_page_by_path( $slug );
				if ( $strana ) {
					$ids[] = $strana->ID;
				}
			}
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $ids );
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

add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taksonomije ) {
		unset( $taksonomije['product_cat'], $taksonomije['product_tag'], $taksonomije['post_format'] );
		return $taksonomije;
	}
);

/* -------------------------------------------------------------------------
 * Strukturirani podaci (JSON-LD)
 * ---------------------------------------------------------------------- */

/**
 * Organizacija (sajt) – koristi se na naslovnoj i kao izdavač.
 */
function smena_seo_organizacija() {
	$org  = array(
		'@type' => 'Organization',
		'@id'   => home_url( '/#organizacija' ),
		'name'  => get_bloginfo( 'name' ),
		'url'   => home_url( '/' ),
	);
	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo ) {
		$org['logo'] = wp_get_attachment_image_url( $logo, 'full' );
	}
	return apply_filters( 'smena_seo_organizacija', $org );
}

/**
 * JobPosting za oglas (Google for Jobs).
 * Naknada i tačna adresa NISU uključene, jer su po pravilima aplikacije vidljive samo prijavljenim korisnicima.
 */
function smena_seo_job_posting( $id ) {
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
		'@context'           => 'https://schema.org',
		'@type'              => 'JobPosting',
		'title'              => get_the_title( $id ),
		'description'        => $opis,
		'datePosted'         => get_the_date( 'c', $id ),
		'validThrough'       => smena_meta( $id, 'datum' ) . 'T' . ( smena_meta( $id, 'vreme_do' ) ? smena_meta( $id, 'vreme_do' ) : '23:59' ) . ':00',
		'employmentType'     => isset( $tipovi[ $vrsta ] ) ? $tipovi[ $vrsta ] : 'TEMPORARY',
		'occupationalCategory' => smena_label( smena_zanimanja(), smena_meta( $id, 'zanimanje' ) ),
		'directApply'        => true,
		'hiringOrganization' => array_filter(
			array(
				'@type'  => 'Organization',
				'name'   => get_the_title( $lokal ),
				'sameAs' => get_permalink( $lokal ),
				'logo'   => get_the_post_thumbnail_url( $lokal, 'medium' ),
			)
		),
		'jobLocation'        => array(
			'@type'   => 'Place',
			'address' => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => $grad,
				'addressCountry'  => 'RS',
			),
		),
		'identifier'         => array(
			'@type' => 'PropertyValue',
			'name'  => get_bloginfo( 'name' ),
			'value' => (string) $id,
		),
	);
	return apply_filters( 'smena_seo_job_posting', $posao, $id );
}

/**
 * FAQPage iz blokova "Detalji" (core/details) u sadržaju stranice – najmanje 2 pitanja.
 */
function smena_seo_faq( $sadrzaj ) {
	$pitanja = array();
	$sakupi  = function ( $blokovi ) use ( &$sakupi, &$pitanja ) {
		foreach ( $blokovi as $blok ) {
			if ( 'core/details' === $blok['blockName'] && preg_match( '#<summary>(.*?)</summary>#s', $blok['innerHTML'], $m ) ) {
				$odgovor = '';
				foreach ( $blok['innerBlocks'] as $unutra ) {
					$odgovor .= ' ' . render_block( $unutra );
				}
				$pitanja[] = array(
					'@type'          => 'Question',
					'name'           => wp_strip_all_tags( $m[1] ),
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => trim( wp_strip_all_tags( $odgovor ) ),
					),
				);
			}
			if ( ! empty( $blok['innerBlocks'] ) ) {
				$sakupi( $blok['innerBlocks'] );
			}
		}
	};
	$sakupi( parse_blocks( $sadrzaj ) );
	if ( count( $pitanja ) < 2 ) {
		return null;
	}
	return array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $pitanja,
	);
}

/**
 * Ispis JSON-LD u <head>.
 */
add_action(
	'wp_head',
	function () {
		$podaci = array();
		$tema   = smena_seo_aktivan(); // false = SEO plugin (Yoast…) pravi WebSite/Organization/FAQ.

		if ( $tema && is_front_page() ) {
			$podaci[] = array(
				'@context' => 'https://schema.org',
				'@graph'   => array(
					smena_seo_organizacija(),
					array(
						'@type'           => 'WebSite',
						'@id'             => home_url( '/#sajt' ),
						'name'            => get_bloginfo( 'name' ),
						'url'             => home_url( '/' ),
						'inLanguage'      => 'sr-Latn-RS',
						'publisher'       => array( '@id' => home_url( '/#organizacija' ) ),
						'potentialAction' => array(
							'@type'       => 'SearchAction',
							'target'      => add_query_arg( 'grad', '{search_term_string}', smena_page_url( 'berza-poslova' ) ),
							'query-input' => 'required name=search_term_string',
						),
					),
				),
			);
		}

		if ( is_singular( 'oglas' ) && ! smena_seo_noindex() && 'publish' === get_post_status() ) {
			$podaci[] = smena_seo_job_posting( get_queried_object_id() );
		}

		if ( $tema && ( is_singular( 'page' ) || is_front_page() ) ) {
			$sadrzaj = is_front_page() ? get_post_field( 'post_content', smena_pocetna_id() ) : get_post_field( 'post_content', get_queried_object_id() );
			$faq     = smena_seo_faq( (string) $sadrzaj );
			if ( $faq ) {
				$podaci[] = $faq;
			}
		}

		foreach ( $podaci as $json ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	},
	3
);

/* -------------------------------------------------------------------------
 * Yoast SEO: ista pravila za noindex i sitemap
 * ---------------------------------------------------------------------- */

/**
 * Yoast ispisuje svoj robots meta – dodajemo noindex za privatne ekrane, profile radnika i istekle oglase.
 */
add_filter(
	'wpseo_robots_array',
	function ( $robots ) {
		if ( smena_seo_noindex() ) {
			$robots['index'] = 'noindex';
		}
		return $robots;
	}
);

/**
 * Yoast sitemap: bez privatnih stranica aplikacije.
 */
add_filter(
	'wpseo_exclude_from_sitemap_by_post_ids',
	function ( $ids ) {
		foreach ( smena_seo_noindex_stranice() as $slug ) {
			$strana = get_page_by_path( $slug );
			if ( $strana ) {
				$ids[] = $strana->ID;
			}
		}
		return $ids;
	}
);

/**
 * Yoast sitemap: bez profila radnika (osim ako je uključeno) i bez proizvoda pretplate.
 */
add_filter(
	'wpseo_sitemap_exclude_post_type',
	function ( $iskljuci, $tip ) {
		if ( 'product' === $tip || ( 'radnik' === $tip && ! smena_seo_indeksiraj_radnike() ) ) {
			return true;
		}
		return $iskljuci;
	},
	10,
	2
);

/**
 * Yoast sitemap: bez isteklih i popunjenih oglasa.
 */
add_filter(
	'wpseo_sitemap_entry',
	function ( $url, $tip, $objekat ) {
		if ( 'post' === $tip && isset( $objekat->post_type ) && 'oglas' === $objekat->post_type ) {
			if ( smena_meta( $objekat->ID, 'datum' ) < current_time( 'Y-m-d' ) || smena_meta( $objekat->ID, 'popunjen' ) ) {
				return false;
			}
		}
		return $url;
	},
	10,
	3
);
