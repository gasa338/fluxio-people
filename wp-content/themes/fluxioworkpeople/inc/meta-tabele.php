<?php
/**
 * Sopstvene meta tabele za podatke aplikacije (umesto wp_postmeta).
 *
 * Svaki CPT aplikacije ima svoju tabelu iste strukture kao wp_postmeta:
 *
 *   wp_smena_radnik_meta      (meta_id, radnik_id,     meta_key, meta_value)
 *   wp_smena_poslodavac_meta  (meta_id, poslodavac_id, meta_key, meta_value)
 *   wp_smena_oglas_meta       (meta_id, oglas_id,      meta_key, meta_value)
 *   wp_smena_prijava_meta     (meta_id, prijava_id,    meta_key, meta_value)
 *   wp_smena_ocena_meta       (meta_id, ocena_id,      meta_key, meta_value)
 *   wp_smena_poruka_meta      (meta_id, poruka_id,     meta_key, meta_value)
 *
 * Tabele su "key/value" kao postmeta: novo polje = novi meta_key, bez menjanja strukture baze.
 * Osnovni podaci (naslov, opis, status, autor, datum, slika) ostaju u wp_posts.
 *
 * Tabele se registruju kao WordPress "meta tipovi" (radnik, poslodavac, oglas…), pa rade
 * standardne funkcije get_metadata() / update_metadata() / WP_Meta_Query, sa keširanjem.
 *
 * Dokumentacija: docs/BAZA-PODATAKA.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_DB_VERZIJA', '5' ); // Povećaj kada se menja struktura tabela (pokreće smena_meta_instaliraj).

/* -------------------------------------------------------------------------
 * Registracija tabela
 * ---------------------------------------------------------------------- */

/**
 * Post tipovi koji imaju sopstvenu meta tabelu.
 */
function smena_meta_tipovi() {
	return array( 'radnik', 'poslodavac', 'oglas', 'prijava', 'ocena', 'poruka' );
}

/**
 * Puno ime tabele za tip, npr. "wp_smena_radnik_meta".
 */
function smena_meta_tabela( $tip ) {
	global $wpdb;
	return $wpdb->prefix . 'smena_' . $tip . '_meta';
}

/**
 * Kolona sa ID-jem objekta u tabeli, npr. "radnik_id" (WordPress pravilo: {tip}_id).
 */
function smena_meta_kolona( $tip ) {
	return $tip . '_id';
}

/**
 * Prijavi tabele WordPress-u: $wpdb->radnikmeta = 'wp_smena_radnik_meta' itd.
 * Posle ovoga get_metadata( 'radnik', … ) zna koju tabelu da koristi.
 */
function smena_meta_registruj() {
	global $wpdb;
	foreach ( smena_meta_tipovi() as $tip ) {
		$wpdb->{$tip . 'meta'} = smena_meta_tabela( $tip );
	}
}
smena_meta_registruj();

/**
 * Meta tip za post (ili post tip). Vraća '' ako post ne pripada aplikaciji
 * (tada se koristi obična wp_postmeta).
 *
 * @param int|string $post_id_ili_tip ID posta ili naziv post tipa.
 */
function smena_meta_tip( $post_id_ili_tip ) {
	$tip = is_numeric( $post_id_ili_tip ) ? get_post_type( (int) $post_id_ili_tip ) : (string) $post_id_ili_tip;
	return in_array( $tip, smena_meta_tipovi(), true ) ? $tip : '';
}

/* -------------------------------------------------------------------------
 * Pravljenje tabela i prenos starih podataka
 * ---------------------------------------------------------------------- */

/**
 * Napravi (ili ažuriraj) sve meta tabele. dbDelta je bezbedan za ponovno pokretanje.
 */
function smena_meta_napravi_tabele() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	foreach ( smena_meta_tipovi() as $tip ) {
		$tabela = smena_meta_tabela( $tip );
		$kolona = smena_meta_kolona( $tip );
		dbDelta(
			"CREATE TABLE {$tabela} (
  meta_id bigint(20) unsigned NOT NULL auto_increment,
  {$kolona} bigint(20) unsigned NOT NULL default '0',
  meta_key varchar(255) default NULL,
  meta_value longtext,
  PRIMARY KEY  (meta_id),
  KEY {$kolona} ({$kolona}),
  KEY meta_key (meta_key(191)),
  KEY kljuc_vrednost (meta_key(191),meta_value(32))
) {$charset};"
		);
	}
}

/**
 * Prenesi stare "_smena_*" redove iz wp_postmeta u nove tabele (prefiks se skida: _smena_grad → grad).
 * Bezbedno je pokrenuti više puta – posle prenosa redovi se brišu iz wp_postmeta.
 *
 * @return int Broj prenetih redova.
 */
function smena_meta_migriraj() {
	global $wpdb;
	$ukupno = 0;
	foreach ( smena_meta_tipovi() as $tip ) {
		$tabela = smena_meta_tabela( $tip );
		$kolona = smena_meta_kolona( $tip );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- imena tabela su naša.
		$preneto = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$tabela} ({$kolona}, meta_key, meta_value)
				 SELECT pm.post_id, SUBSTRING(pm.meta_key, 8), pm.meta_value
				 FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE p.post_type = %s AND pm.meta_key LIKE %s",
				$tip,
				$wpdb->esc_like( '_smena_' ) . '%'
			)
		);
		if ( $preneto ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE pm FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					 WHERE p.post_type = %s AND pm.meta_key LIKE %s",
					$tip,
					$wpdb->esc_like( '_smena_' ) . '%'
				)
			);
			$ukupno += (int) $preneto;
		}
		// phpcs:enable
	}
	wp_cache_flush();
	return $ukupno;
}

/**
 * Instalacija: tabele + prenos starih podataka. Pokreće se samo kad se promeni SMENA_DB_VERZIJA.
 */
function smena_meta_instaliraj() {
	if ( get_option( 'smena_db_verzija' ) === SMENA_DB_VERZIJA ) {
		return;
	}
	smena_meta_napravi_tabele();
	smena_meta_migriraj();
	do_action( 'smena_db_instalacija' ); // Ostale tabele i nadogradnje (npr. inc/dostupnost.php).
	update_option( 'smena_db_verzija', SMENA_DB_VERZIJA );
}
add_action( 'after_setup_theme', 'smena_meta_instaliraj' );

/**
 * WordPress (6.1+) kešira rezultate WP_Query upita i osvežava keš kad se promeni wp_postmeta.
 * Isto mora da važi i za naše meta tabele – inače upit posle izmene može da vrati stari rezultat
 * (u istom zahtevu, a sa trajnim object cache-om i između zahteva).
 */
function smena_meta_osvezi_kes_upita() {
	wp_cache_set_posts_last_changed();
}
foreach ( smena_meta_tipovi() as $smena_tip ) {
	foreach ( array( 'added', 'updated', 'deleted' ) as $smena_akcija ) {
		add_action( "{$smena_akcija}_{$smena_tip}_meta", 'smena_meta_osvezi_kes_upita' );
	}
}

/**
 * Kad se post trajno obriše, obriši i njegove meta redove.
 */
add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		$tip = $post ? smena_meta_tip( $post->post_type ) : '';
		if ( ! $tip ) {
			return;
		}
		global $wpdb;
		$wpdb->delete( smena_meta_tabela( $tip ), array( smena_meta_kolona( $tip ) => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_delete( $post_id, $tip . '_meta' );
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Funkcije za rad sa podacima (koristiti SAMO njih u ostatku teme)
 * ---------------------------------------------------------------------- */

/**
 * Pročitaj jednu vrednost. Ako ne postoji ili je prazna, vraća $default.
 *
 *   smena_meta( $radnik_id, 'grad' )              → 'Beograd, Zvezdara'
 *   smena_meta( $oglas_id, 'naknada', 0 )         → 4500
 */
function smena_meta( $post_id, $key, $default = '' ) {
	$tip = smena_meta_tip( $post_id );
	$tax = $tip ? smena_tax_za_polje( $tip, $key ) : null;
	if ( $tax ) {
		return smena_tax_vrednost( $post_id, $tax[0], $tax[1], $default ); // Zanimanje, tip lokala… su taksonomije (inc/taksonomije.php).
	}
	$value = $tip ? get_metadata( $tip, $post_id, $key, true ) : get_post_meta( $post_id, '_smena_' . $key, true );
	return ( '' === $value || null === $value || false === $value ) ? $default : $value;
}

/**
 * Upiši (ili zameni) jednu vrednost. Nizovi se čuvaju serijalizovano, kao u wp_postmeta.
 */
function smena_update_meta( $post_id, $key, $value ) {
	$tip = smena_meta_tip( $post_id );
	$tax = $tip ? smena_tax_za_polje( $tip, $key ) : null;
	if ( $tax ) {
		return smena_tax_upisi( $post_id, $tip, $key, $tax[0], $value );
	}
	return $tip ? update_metadata( $tip, $post_id, $key, $value ) : update_post_meta( $post_id, '_smena_' . $key, $value );
}

/**
 * Dodaj JOŠ jedan red sa istim ključem (za polja sa više vrednosti, npr. "dan").
 */
function smena_add_meta( $post_id, $key, $value ) {
	$tip = smena_meta_tip( $post_id );
	return $tip ? add_metadata( $tip, $post_id, $key, $value ) : add_post_meta( $post_id, '_smena_' . $key, $value );
}

/**
 * Sve vrednosti jednog ključa kao niz (npr. svi dani dostupnosti).
 */
function smena_meta_lista( $post_id, $key ) {
	$tip = smena_meta_tip( $post_id );
	$out = $tip ? get_metadata( $tip, $post_id, $key, false ) : get_post_meta( $post_id, '_smena_' . $key, false );
	return is_array( $out ) ? $out : array();
}

/**
 * Obriši ključ (sve redove) ili samo red sa određenom vrednošću.
 */
function smena_delete_meta( $post_id, $key, $value = '' ) {
	$tip = smena_meta_tip( $post_id );
	$tax = $tip ? smena_tax_za_polje( $tip, $key ) : null;
	if ( $tax ) {
		return smena_tax_upisi( $post_id, $tip, $key, $tax[0], array() );
	}
	return $tip ? delete_metadata( $tip, $post_id, $key, $value ) : delete_post_meta( $post_id, '_smena_' . $key, $value );
}

/**
 * Svi podaci jednog posta: [ 'grad' => 'Beograd', 'dan' => [ '2026-12-10', … ], … ].
 * Ključ sa jednom vrednošću vraća vrednost, sa više vrednosti vraća niz.
 */
function smena_meta_sve( $post_id ) {
	$tip = smena_meta_tip( $post_id );
	$raw = $tip ? get_metadata( $tip, $post_id ) : array();
	$out = array();
	foreach ( (array) $raw as $key => $values ) {
		$values      = array_map( 'maybe_unserialize', $values );
		$out[ $key ] = 1 === count( $values ) ? $values[0] : $values;
	}
	foreach ( $tip ? smena_tax_polja()[ $tip ] ?? array() : array() as $key => $tax ) {
		$v = smena_tax_vrednost( $post_id, $tax[0], $tax[1], '' );
		if ( '' !== $v ) {
			$out[ $key ] = $v; // Polja iz taksonomija (inc/taksonomije.php).
		}
	}
	return $out;
}

/**
 * Učitaj meta podatke za više postova JEDNIM upitom (posle liste, pre petlje).
 */
function smena_meta_ucitaj( $tip, $ids ) {
	if ( $ids && smena_meta_tip( $tip ) ) {
		update_meta_cache( $tip, array_map( 'intval', $ids ) );
	}
}

/* -------------------------------------------------------------------------
 * Pretraga po meta podacima
 * ---------------------------------------------------------------------- */

/**
 * Upit nad postovima aplikacije sa filterima iz meta tabele.
 *
 * Prima iste argumente kao WP_Query, plus:
 *   'meta'    => uslovi u WP_Meta_Query formatu, ključevi BEZ prefiksa:
 *                array( 'relation' => 'AND',
 *                       'ocena' => array( 'key' => 'prosek', 'type' => 'DECIMAL(3,2)' ),
 *                       array( 'key' => 'grad', 'value' => 'Beograd', 'compare' => 'LIKE' ) )
 *   'orderby' => može da koristi imena uslova iz 'meta' (npr. 'ocena') i 'date', 'title', 'ID':
 *                array( 'ocena' => 'DESC', 'date' => 'DESC' )
 *
 * Vraća WP_Query (rezultati u ->posts, ukupno u ->found_posts).
 *
 * Primer:
 *   $q = smena_upit( array( 'post_type' => 'oglas', 'meta' => array( array( 'key' => 'poslodavac_id', 'value' => 12 ) ) ) );
 */
function smena_upit( $args ) {
	$args['suppress_filters'] = false; // Potrebno da bi se pokrenuo naš posts_clauses filter.
	if ( isset( $args['meta'] ) ) {
		$args['smena_meta'] = $args['meta'];
		unset( $args['meta'] );
	}
	if ( isset( $args['orderby'] ) && is_array( $args['orderby'] ) ) {
		$args['smena_orderby'] = $args['orderby'];
		unset( $args['orderby'] );
	}
	if ( ! isset( $args['ignore_sticky_posts'] ) ) {
		$args['ignore_sticky_posts'] = true;
	}
	return new WP_Query( $args );
}

/**
 * Isto kao smena_upit(), ali vraća samo ID-jeve (niz brojeva).
 */
function smena_upit_ids( $args ) {
	$args['fields'] = 'ids';
	if ( ! isset( $args['posts_per_page'] ) ) {
		$args['posts_per_page'] = -1;
	}
	$args['no_found_rows'] = true;
	return array_map( 'intval', smena_upit( $args )->posts );
}

/**
 * Ubaci JOIN / WHERE / ORDER BY iz naše meta tabele u SQL upit.
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		$uslovi = $query->get( 'smena_meta' );
		$redosled = $query->get( 'smena_orderby' );
		if ( ! $uslovi && ! $redosled ) {
			return $clauses;
		}

		global $wpdb;
		$tip = smena_meta_tip( (string) $query->get( 'post_type' ) );
		if ( ! $tip ) {
			return $clauses;
		}

		$meta_query = new WP_Meta_Query( $uslovi ? $uslovi : array() );
		if ( $uslovi ) {
			$sql               = $meta_query->get_sql( $tip, $wpdb->posts, 'ID', $query );
			$clauses['join']  .= $sql['join'];
			$clauses['where'] .= $sql['where'];
			$clauses['groupby'] = "{$wpdb->posts}.ID"; // Više redova istog ključa (npr. "dan") ne sme da duplira post.
		}

		if ( $redosled ) {
			$meta_uslovi = $meta_query->get_clauses();
			$delovi      = array();
			foreach ( (array) $redosled as $ime => $smer ) {
				$smer = 'ASC' === strtoupper( $smer ) ? 'ASC' : 'DESC';
				if ( isset( $meta_uslovi[ $ime ] ) ) {
					$c        = $meta_uslovi[ $ime ];
					$delovi[] = "CAST({$c['alias']}.meta_value AS {$c['cast']}) {$smer}";
				} elseif ( in_array( $ime, array( 'date', 'title', 'ID' ), true ) ) {
					$kolona   = 'ID' === $ime ? 'ID' : 'post_' . $ime;
					$delovi[] = "{$wpdb->posts}.{$kolona} {$smer}";
				}
			}
			if ( $delovi ) {
				$clauses['orderby'] = implode( ', ', $delovi );
			}
		}
		return $clauses;
	},
	10,
	2
);

/**
 * Posle svakog upita nad postovima aplikacije učitaj sve njihove meta podatke odjednom
 * (inače bi svaka kartica na berzi radila poseban upit).
 */
add_filter(
	'the_posts',
	function ( $posts ) {
		$po_tipu = array();
		foreach ( (array) $posts as $post ) {
			if ( $post instanceof WP_Post && smena_meta_tip( $post->post_type ) ) {
				$po_tipu[ $post->post_type ][] = $post->ID;
			}
		}
		foreach ( $po_tipu as $tip => $ids ) {
			smena_meta_ucitaj( $tip, $ids );
		}
		return $posts;
	}
);

/**
 * Dodatno sortiranje izrazom: upit sa 'smena_sort_sql' => 'SQL izraz ASC|DESC' dobija taj izraz
 * ISPRED ostalog redosleda (npr. po meta vrednosti koju nemaju svi postovi – oni idu na kraj).
 * Izraz pravi kod teme (smena_sort_meta_sql), nikad direktno iz unosa korisnika.
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		$sql = $query->get( 'smena_sort_sql' );
		if ( $sql ) {
			$clauses['orderby'] = $sql . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		}
		return $clauses;
	},
	20,
	2
);

/**
 * SQL za sortiranje po brojčanoj meta vrednosti iz naše meta tabele; postovi bez vrednosti idu na kraj.
 *
 * @param string $tip   'radnik' | 'oglas' | …
 * @param string $kljuc meta ključ
 * @param string $smer  'ASC' | 'DESC'
 */
function smena_sort_meta_sql( $tip, $kljuc, $smer = 'DESC' ) {
	global $wpdb;
	$t    = smena_meta_tabela( $tip );
	$k    = smena_meta_kolona( $tip );
	$smer = 'ASC' === strtoupper( $smer ) ? 'ASC' : 'DESC';
	$pod  = $wpdb->prepare( "(SELECT MAX(CAST(sm.meta_value AS DECIMAL(12,2))) FROM {$t} sm WHERE sm.{$k} = {$wpdb->posts}.ID AND sm.meta_key = %s AND sm.meta_value <> '')", $kljuc ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	return "{$pod} IS NULL, {$pod} {$smer}";
}
