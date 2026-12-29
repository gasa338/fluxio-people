<?php
/**
 * Dostupnost radnika: za svaki datum vreme OD–DO kada je slobodan.
 *
 * Tabela wp_smena_dostupnost (jedan red = jedan dan jednog radnika):
 *   id | radnik_id | datum (DATE) | od_min | do_min
 *
 * Vreme se čuva u MINUTIMA od ponoći tog datuma, da bi pretraga po opsegu bila jednostavna:
 *   16:00–23:00 → od_min 960,  do_min 1380
 *   16:00–02:00 → od_min 960,  do_min 1560  (prelazi ponoć: 02:00 + 1440)
 *   ceo dan     → od_min 0,    do_min 1440
 *
 * Radnik je slobodan za smenu S–E na dan D ako postoji red: datum = D, od_min <= S i do_min >= E
 * I tog dana NEMA potvrđenu smenu preko aplikacije (zauzet dan – računa se iz prijava, vidi smena_zauzeti_dani()).
 *
 * Zašto posebna tabela, a ne meta tabela: podatak uvek ima istu strukturu (datum + dva vremena)
 * i pretražuje se po opsegu (BETWEEN, <=, >=) – to je posao za obične kolone sa indeksom.
 *
 * Dokumentacija: docs/RADNIK-DOSTUPNOST.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_DOSTUPNOST_DANA', 30 ); // Radnik uvek planira narednih 30 dana (prošli dani nestaju iz prikaza).

/* -------------------------------------------------------------------------
 * Tabela
 * ---------------------------------------------------------------------- */

function smena_dostupnost_tabela() {
	global $wpdb;
	return $wpdb->prefix . 'smena_dostupnost';
}

/**
 * Napravi tabelu (dbDelta – bezbedno za ponavljanje).
 */
function smena_dostupnost_napravi_tabelu() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$tabela = smena_dostupnost_tabela();
	dbDelta(
		"CREATE TABLE {$tabela} (
  id bigint(20) unsigned NOT NULL auto_increment,
  radnik_id bigint(20) unsigned NOT NULL default '0',
  datum date NOT NULL,
  od_min smallint(5) unsigned NOT NULL default '0',
  do_min smallint(5) unsigned NOT NULL default '1440',
  PRIMARY KEY  (id),
  UNIQUE KEY radnik_datum (radnik_id,datum),
  KEY datum_vreme (datum,od_min,do_min)
) {$wpdb->get_charset_collate()};"
	);
}

/**
 * Nadogradnja baze (poziva se iz smena_meta_instaliraj kad se promeni SMENA_DB_VERZIJA):
 *  1. tabela dostupnosti,
 *  2. stari meta redovi "dan" → tabela (vreme iz starog polja "U koje sate?" ili ceo dan),
 *  3. zanimanje radnika: tekst → niz (radnik može imati više zanimanja).
 */
function smena_dostupnost_nadogradnja() {
	global $wpdb;
	smena_dostupnost_napravi_tabelu();

	$meta = smena_meta_tabela( 'radnik' );
	// phpcs:disable WordPress.DB -- jednokratna migracija nad našim tabelama.
	$redovi = $wpdb->get_results( "SELECT radnik_id, meta_value FROM {$meta} WHERE meta_key = 'dan'" );
	foreach ( $redovi as $r ) {
		list( $od, $do ) = smena_dostupnost_parsiraj_sate( (string) smena_meta( (int) $r->radnik_id, 'dostupnost_sati' ) );
		$wpdb->replace( smena_dostupnost_tabela(), array( 'radnik_id' => (int) $r->radnik_id, 'datum' => $r->meta_value, 'od_min' => $od, 'do_min' => $do ) );
	}
	$wpdb->query( "DELETE FROM {$meta} WHERE meta_key = 'dan'" );

	$zanimanja = $wpdb->get_results( "SELECT meta_id, meta_value FROM {$meta} WHERE meta_key = 'zanimanje'" );
	foreach ( $zanimanja as $z ) {
		if ( '' !== $z->meta_value && ! is_serialized( $z->meta_value ) ) {
			$wpdb->update( $meta, array( 'meta_value' => maybe_serialize( array( $z->meta_value ) ) ), array( 'meta_id' => $z->meta_id ) );
		}
	}
	// phpcs:enable
	wp_cache_flush();
}
add_action( 'smena_db_instalacija', 'smena_dostupnost_nadogradnja' );

/**
 * Brisanje radnika briše i njegovu dostupnost.
 */
add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		if ( $post && 'radnik' === $post->post_type ) {
			global $wpdb;
			$wpdb->delete( smena_dostupnost_tabela(), array( 'radnik_id' => $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Pretvaranje vremena
 * ---------------------------------------------------------------------- */

/**
 * "16:30" → 990. Prazno → null.
 */
function smena_vreme_u_min( $vreme ) {
	if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( (string) $vreme ), $m ) ) {
		return null;
	}
	return min( 1440, (int) $m[1] * 60 + (int) $m[2] );
}

/**
 * 1560 → "02:00", 1440 → "24:00".
 */
function smena_min_u_vreme( $min ) {
	$min = (int) $min;
	if ( 1440 === $min ) {
		return '24:00';
	}
	$min = $min % 1440;
	return sprintf( '%02d:%02d', intdiv( $min, 60 ), $min % 60 );
}

/**
 * Opseg OD–DO u minutima. Ako je DO <= OD, smena prelazi ponoć (DO + 1440).
 * Prazno OD/DO = ceo dan. Vraća [ od_min, do_min ].
 */
function smena_opseg_min( $od, $do ) {
	$od_min = smena_vreme_u_min( $od );
	$do_min = smena_vreme_u_min( $do );
	if ( null === $od_min && null === $do_min ) {
		return array( 0, 1440 );
	}
	$od_min = null === $od_min ? 0 : $od_min;
	$do_min = null === $do_min ? 1440 : $do_min;
	if ( $do_min <= $od_min ) {
		$do_min += 1440;
	}
	return array( $od_min, min( $do_min, 2880 ) );
}

/**
 * Iz starog slobodnog teksta ("16–02 h", "16-23", "od 8 do 16") izvuci opseg. Nije prepoznato = ceo dan.
 */
function smena_dostupnost_parsiraj_sate( $tekst ) {
	if ( preg_match( '/(\d{1,2})(?::(\d{2}))?\D+(\d{1,2})(?::(\d{2}))?/', $tekst, $m ) ) {
		return smena_opseg_min( sprintf( '%02d:%02d', $m[1], isset( $m[2] ) && '' !== $m[2] ? $m[2] : 0 ), sprintf( '%02d:%02d', $m[3] % 24, isset( $m[4] ) ? (int) $m[4] : 0 ) );
	}
	return array( 0, 1440 );
}

/**
 * Tekst za prikaz: "16–23 h", "16–02 h", "ceo dan", "16:30–23 h".
 */
function smena_dostupnost_tekst( $od_min, $do_min ) {
	if ( 0 === (int) $od_min && 1440 <= (int) $do_min ) {
		return 'ceo dan';
	}
	$f = function ( $m ) {
		$v = smena_min_u_vreme( $m );
		return '00' === substr( $v, 3 ) ? (string) (int) substr( $v, 0, 2 ) : ltrim( $v, '0' );
	};
	return $f( $od_min ) . '–' . $f( $do_min ) . ' h';
}

/* -------------------------------------------------------------------------
 * Čitanje i upis
 * ---------------------------------------------------------------------- */

/**
 * Učitaj buduću dostupnost (od danas) za više radnika JEDNIM upitom u keš za ovaj zahtev.
 * Poziva se automatski posle svakog upita nad radnicima (filter the_posts ispod).
 */
function smena_dostupnost_ucitaj( $ids ) {
	global $wpdb;
	$kes = &smena_dostupnost_kes();
	$ids = array_diff( array_map( 'intval', (array) $ids ), array_keys( $kes ) );
	if ( ! $ids ) {
		return;
	}
	foreach ( $ids as $id ) {
		$kes[ $id ] = array();
	}
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			'SELECT radnik_id, datum, od_min, do_min FROM ' . smena_dostupnost_tabela() . ' WHERE radnik_id IN (' . implode( ',', $ids ) . ') AND datum >= %s ORDER BY datum', // phpcs:ignore WordPress.DB.PreparedSQL
			current_time( 'Y-m-d' )
		)
	);
	foreach ( $redovi as $r ) {
		$kes[ (int) $r->radnik_id ][ $r->datum ] = array(
			'od'     => smena_min_u_vreme( $r->od_min ),
			'do'     => smena_min_u_vreme( $r->do_min ),
			'od_min' => (int) $r->od_min,
			'do_min' => (int) $r->do_min,
		);
	}
}

/**
 * Keš dostupnosti za trenutni zahtev: [ radnik_id => [ datum => termin ] ].
 */
function &smena_dostupnost_kes() {
	static $kes = array();
	return $kes;
}

/**
 * Dostupnost radnika: [ 'YYYY-MM-DD' => [ 'od' => '16:00', 'do' => '02:00', 'od_min' => 960, 'do_min' => 1560 ], … ].
 * Bez datuma = od danas narednih SMENA_DOSTUPNOST_DANA dana. Prošli datumi se ne prikazuju.
 */
function smena_dostupnost_get( $radnik_id, $od_datuma = '', $do_datuma = '' ) {
	$danas     = current_time( 'Y-m-d' );
	$od_datuma = max( $danas, $od_datuma ? $od_datuma : $danas );
	$do_datuma = $do_datuma ? $do_datuma : gmdate( 'Y-m-d', strtotime( $danas . ' +' . ( SMENA_DOSTUPNOST_DANA - 1 ) . ' days' ) );

	smena_dostupnost_ucitaj( array( $radnik_id ) );
	$kes = &smena_dostupnost_kes();
	$out = array();
	foreach ( $kes[ (int) $radnik_id ] as $datum => $t ) {
		if ( $datum >= $od_datuma && $datum <= $do_datuma ) {
			$out[ $datum ] = $t;
		}
	}
	return $out;
}

add_filter(
	'the_posts',
	function ( $posts ) {
		$ids = array();
		foreach ( (array) $posts as $p ) {
			if ( $p instanceof WP_Post && 'radnik' === $p->post_type ) {
				$ids[] = $p->ID;
			}
		}
		if ( $ids ) {
			smena_dostupnost_ucitaj( $ids );
		}
		return $posts;
	}
);

/**
 * Upiši dostupnost za prozor datuma: briše sve redove u prozoru i upisuje nove.
 * Prošli dani (istorija) ostaju netaknuti.
 *
 * @param int   $radnik_id
 * @param array $termini [ 'YYYY-MM-DD' => [ 'od' => 'HH:MM', 'do' => 'HH:MM' ], … ] (prazno od/do = ceo dan)
 * @param string $od_datuma početak prozora (podrazumevano danas)
 * @param string $do_datuma kraj prozora (podrazumevano danas + SMENA_DOSTUPNOST_DANA)
 */
function smena_dostupnost_sacuvaj( $radnik_id, $termini, $od_datuma = '', $do_datuma = '' ) {
	global $wpdb;
	$od_datuma = $od_datuma ? $od_datuma : current_time( 'Y-m-d' );
	$do_datuma = $do_datuma ? $do_datuma : gmdate( 'Y-m-d', strtotime( $od_datuma . ' +' . ( SMENA_DOSTUPNOST_DANA - 1 ) . ' days' ) );
	$tabela    = smena_dostupnost_tabela();

	// phpcs:disable WordPress.DB
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$tabela} WHERE radnik_id = %d AND datum BETWEEN %s AND %s", $radnik_id, $od_datuma, $do_datuma ) );
	foreach ( (array) $termini as $datum => $t ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $datum ) || $datum < $od_datuma || $datum > $do_datuma ) {
			continue;
		}
		list( $od, $do ) = smena_opseg_min( isset( $t['od'] ) ? $t['od'] : '', isset( $t['do'] ) ? $t['do'] : '' );
		$wpdb->replace( $tabela, array( 'radnik_id' => (int) $radnik_id, 'datum' => $datum, 'od_min' => $od, 'do_min' => $do ) );
	}
	// phpcs:enable
	$kes = &smena_dostupnost_kes();
	unset( $kes[ (int) $radnik_id ] );
	wp_cache_set_posts_last_changed(); // Pretrage po dostupnosti ne smeju da vrate keširan stari rezultat.
	do_action( 'smena_dostupnost_sacuvana', $radnik_id );
}

/**
 * Postavi dostupnost JEDNOG dana (iskačući prozor u "Moj raspored"). $slobodan = false briše dan.
 * Prazno od/do = uobičajeno vreme radnika (sati_od/sati_do), a ako ni ono ne postoji – ceo dan.
 */
function smena_dostupnost_postavi_dan( $radnik_id, $datum, $slobodan, $od = '', $do = '' ) {
	global $wpdb;
	$danas = current_time( 'Y-m-d' );
	$kraj  = gmdate( 'Y-m-d', strtotime( $danas . ' +' . ( SMENA_DOSTUPNOST_DANA - 1 ) . ' days' ) );
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $datum ) || $datum < $danas || $datum > $kraj ) {
		return new WP_Error( 'smena_planer', 'Dostupnost se planira za narednih ' . SMENA_DOSTUPNOST_DANA . ' dana.', array( 'status' => 400 ) );
	}
	$tabela = smena_dostupnost_tabela();
	if ( $slobodan ) {
		$od = '' !== (string) $od ? $od : (string) smena_meta( $radnik_id, 'sati_od' );
		$do = '' !== (string) $do ? $do : (string) smena_meta( $radnik_id, 'sati_do' );
		list( $od_min, $do_min ) = smena_opseg_min( $od, $do );
		$wpdb->replace( $tabela, array( 'radnik_id' => (int) $radnik_id, 'datum' => $datum, 'od_min' => $od_min, 'do_min' => $do_min ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	} else {
		$wpdb->delete( $tabela, array( 'radnik_id' => (int) $radnik_id, 'datum' => $datum ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	$kes = &smena_dostupnost_kes();
	unset( $kes[ (int) $radnik_id ] );
	wp_cache_set_posts_last_changed();
	do_action( 'smena_dostupnost_sacuvana', $radnik_id );
	return true;
}

/**
 * Da li je radnik slobodan za smenu na datum od–do (npr. za oglas).
 */
function smena_dostupnost_pokriva( $radnik_id, $datum, $od = '', $do = '' ) {
	$dani = smena_dostupnost_get( $radnik_id, $datum, $datum );
	if ( empty( $dani[ $datum ] ) ) {
		return false;
	}
	list( $s, $e ) = smena_opseg_min( $od, $do );
	return $dani[ $datum ]['od_min'] <= $s && $dani[ $datum ]['do_min'] >= $e;
}

/**
 * Prvi sledeći slobodan termin: [ 'datum' => …, 'tekst' => 'pet 12. dec · 16–23 h' ] ili null.
 */
function smena_dostupnost_sledeci( $radnik_id ) {
	$zauzeti = smena_zauzeti_dani( $radnik_id );
	foreach ( smena_dostupnost_get( $radnik_id ) as $datum => $t ) {
		if ( isset( $zauzeti[ $datum ] ) ) {
			continue;
		}
		return array(
			'datum' => $datum,
			'tekst' => smena_datum_kratko( $datum ) . ' · ' . smena_dostupnost_tekst( $t['od_min'], $t['do_min'] ),
		);
	}
	return null;
}

/**
 * Da li radnik ima bar jedan slobodan dan u narednih 7 dana.
 */
function smena_radnik_dostupan_nedelja( $radnik_id ) {
	$dani = smena_period_dates( 'nedelja' );
	return (bool) array_diff_key( smena_dostupnost_get( $radnik_id, $dani[0], end( $dani ) ), smena_zauzeti_dani( $radnik_id ) );
}

/* -------------------------------------------------------------------------
 * Zauzeti dani (dogovorene smene)
 * ---------------------------------------------------------------------- */

/**
 * Statusi prijave koji znače da je radnik zauzet tog dana.
 */
function smena_zauzet_statusi() {
	return apply_filters( 'smena_zauzet_statusi', array( 'potvrdjena' ) );
}

/**
 * Dani kada radnik ima potvrđenu smenu (od danas):
 * [ 'YYYY-MM-DD' => [ 'prijava_id', 'oglas_id', 'poslodavac_id', 'lokal', 'od', 'do', 'tekst' ] ].
 */
function smena_zauzeti_dani( $radnik_id ) {
	static $kes = array();
	if ( isset( $kes[ $radnik_id ] ) ) {
		return $kes[ $radnik_id ];
	}
	$danas = current_time( 'Y-m-d' );
	$out   = array();
	foreach ( smena_get_prijave( array( 'radnik_id' => $radnik_id, 'status' => smena_zauzet_statusi() ) ) as $prijava_id ) {
		$oglas = (int) smena_meta( $prijava_id, 'oglas_id' );
		$datum = (string) smena_meta( $oglas, 'datum' );
		if ( $datum < $danas ) {
			continue;
		}
		$lokal         = (int) smena_meta( $prijava_id, 'poslodavac_id' );
		$od            = smena_meta( $oglas, 'vreme_od' );
		$do            = smena_meta( $oglas, 'vreme_do' );
		$out[ $datum ] = array(
			'prijava_id'    => (int) $prijava_id,
			'oglas_id'      => $oglas,
			'poslodavac_id' => $lokal,
			'lokal'         => get_the_title( $lokal ),
			'od'            => $od,
			'do'            => $do,
			'tekst'         => smena_vreme( $od, $do ),
		);
	}
	ksort( $out );
	$kes[ $radnik_id ] = $out;
	return $out;
}

/**
 * Kalendar radnika za narednih SMENA_DOSTUPNOST_DANA dana – za prikaz (profil, Moj raspored):
 * [ [ 'datum', 'status' => 'slobodan'|'zauzet'|'nema', 'termin' => …|null, 'zauzet' => …|null ], … ].
 */
function smena_dostupnost_kalendar( $radnik_id ) {
	$termini = smena_dostupnost_get( $radnik_id );
	$zauzeti = smena_zauzeti_dani( $radnik_id );
	$out     = array();
	foreach ( smena_next_dates( SMENA_DOSTUPNOST_DANA ) as $datum ) {
		$z     = isset( $zauzeti[ $datum ] ) ? $zauzeti[ $datum ] : null;
		$t     = isset( $termini[ $datum ] ) ? $termini[ $datum ] : null;
		$out[] = array(
			'datum'  => $datum,
			'status' => $z ? 'zauzet' : ( $t ? 'slobodan' : 'nema' ),
			'termin' => $t,
			'zauzet' => $z,
		);
	}
	return $out;
}

/**
 * SQL uslov: radnik (kolona $radnik_sql) ima potvrđenu smenu na datum (kolona/izraz $datum_sql).
 */
function smena_sql_zauzet( $radnik_sql, $datum_sql ) {
	global $wpdb;
	$pm      = smena_meta_tabela( 'prijava' );
	$om      = smena_meta_tabela( 'oglas' );
	$statusi = "'" . implode( "','", array_map( 'esc_sql', smena_zauzet_statusi() ) ) . "'";
	return "EXISTS (
		SELECT 1 FROM {$pm} zr
		JOIN {$pm} zs ON zs.prijava_id = zr.prijava_id AND zs.meta_key = 'status' AND zs.meta_value IN ({$statusi})
		JOIN {$pm} zo ON zo.prijava_id = zr.prijava_id AND zo.meta_key = 'oglas_id'
		JOIN {$om} zd ON zd.oglas_id = zo.meta_value AND zd.meta_key = 'datum'
		WHERE zr.meta_key = 'radnik_id' AND zr.meta_value = {$radnik_sql} AND zd.meta_value = {$datum_sql}
	)";
}

/* -------------------------------------------------------------------------
 * Pretraga (dodatak za smena_upit)
 * ---------------------------------------------------------------------- */

/**
 * Argumenti za smena_upit():
 *
 *  'dostupnost' => [ 'od_datuma' => 'YYYY-MM-DD', 'do_datuma' => 'YYYY-MM-DD', 'od' => 'HH:MM', 'do' => 'HH:MM' ]
 *      → samo RADNICI koji imaju slobodan dan u periodu (i, ako je zadato vreme, pokrivaju ceo opseg od–do).
 *  'dostupnost' => [ 'datumi' => [ 'YYYY-MM-DD', … ] ]
 *      → samo RADNICI slobodni BAR JEDNOG od izabranih dana (filter po datumu, bez sati).
 *
 *  'za_radnika' => radnik_id
 *      → samo OGLASI čiji datum i radno vreme upadaju u slobodne termine tog radnika.
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		global $wpdb;
		$tabela = smena_dostupnost_tabela();

		$d = $query->get( 'dostupnost' );
		if ( $d && 'radnik' === $query->get( 'post_type' ) ) {
			// Slobodan dan (u periodu ili jedan od izabranih datuma) koji NIJE zauzet dogovorenom smenom.
			if ( ! empty( $d['datumi'] ) ) {
				$sql  = "SELECT t.radnik_id FROM {$tabela} t WHERE t.datum IN (" . implode( ',', array_fill( 0, count( $d['datumi'] ), '%s' ) ) . ') AND NOT ' . smena_sql_zauzet( 't.radnik_id', 't.datum' );
				$args = array_values( $d['datumi'] );
			} else {
				$sql  = "SELECT t.radnik_id FROM {$tabela} t WHERE t.datum BETWEEN %s AND %s AND NOT " . smena_sql_zauzet( 't.radnik_id', 't.datum' );
				$args = array( $d['od_datuma'], $d['do_datuma'] );
			}
			if ( ! empty( $d['od'] ) || ! empty( $d['do'] ) ) {
				list( $s, $e ) = smena_opseg_min( isset( $d['od'] ) ? $d['od'] : '', isset( $d['do'] ) ? $d['do'] : '' );
				$sql          .= ' AND t.od_min <= %d AND t.do_min >= %d';
				$args[]        = $s;
				$args[]        = $e;
			}
			$clauses['where'] .= " AND {$wpdb->posts}.ID IN (" . $wpdb->prepare( $sql, $args ) . ')'; // phpcs:ignore WordPress.DB.PreparedSQL
		}

		$radnik = (int) $query->get( 'za_radnika' );
		if ( $radnik && 'oglas' === $query->get( 'post_type' ) ) {
			$meta = smena_meta_tabela( 'oglas' );
			// Početak i kraj smene u minutima; ako kraj <= početak, smena prelazi ponoć.
			$sql               = "EXISTS (
				SELECT 1 FROM {$tabela} d
				JOIN {$meta} md  ON md.oglas_id  = {$wpdb->posts}.ID AND md.meta_key  = 'datum'
				JOIN {$meta} mod1 ON mod1.oglas_id = {$wpdb->posts}.ID AND mod1.meta_key = 'vreme_od'
				JOIN {$meta} mdo ON mdo.oglas_id = {$wpdb->posts}.ID AND mdo.meta_key = 'vreme_do'
				WHERE d.radnik_id = %d AND d.datum = md.meta_value
				  AND d.od_min <= TIME_TO_SEC(mod1.meta_value) / 60
				  AND d.do_min >= TIME_TO_SEC(mdo.meta_value) / 60 + IF(mdo.meta_value <= mod1.meta_value, 1440, 0)
				  AND NOT " . smena_sql_zauzet( 'd.radnik_id', 'd.datum' ) . "
			)";
			$clauses['where'] .= ' AND ' . $wpdb->prepare( $sql, $radnik ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		return $clauses;
	},
	20,
	2
);

/**
 * Isti JS za kalendar dostupnosti i na ekranu izmene radnika u adminu.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'radnik' === get_current_screen()->post_type ) {
			wp_enqueue_script( 'smena-app', SMENA_URI . '/assets/js/smena.js', array(), filemtime( SMENA_DIR . '/assets/js/smena.js' ), true );
		}
	}
);
