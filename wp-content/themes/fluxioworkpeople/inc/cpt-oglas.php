<?php
/**
 * CPT "oglas" – smena koju objavljuje poslodavac.
 *
 * Naslov posta  = naslov oglasa
 * Sadržaj posta = opis posla
 * Status posta  = publish (objavljen) ili draft (nacrt)
 * Meta polja    = smena_fields( 'oglas' ); meta "poslodavac_id" veže oglas za profil lokala.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_register_cpt_oglas() {
	register_post_type(
		'oglas',
		array(
			'labels'       => array(
				'name'          => 'Oglasi (smene)',
				'singular_name' => 'Oglas',
				'add_new_item'  => 'Dodaj oglas',
				'edit_item'     => 'Izmeni oglas',
				'all_items'     => 'Svi oglasi',
				'search_items'  => 'Pretraži oglase',
			),
			'public'       => true,
			'has_archive'  => 'berza-poslova', // Arhiva = lista poslova (inc/arhive.php, templates/archive-oglas.html).
			'menu_icon'    => 'dashicons-clipboard',
			'menu_position'=> 23,
			'supports'     => array( 'title', 'editor', 'author' ),
			'rewrite'      => array( 'slug' => 'smena' ),
			'show_in_rest' => false,
		)
	);
}
add_action( 'init', 'smena_register_cpt_oglas' );

add_action(
	'add_meta_boxes_oglas',
	function () {
		add_meta_box( 'smena_oglas', 'Detalji smene', 'smena_admin_metabox', 'oglas', 'normal', 'high' );
	}
);

/**
 * Oglas uvek nosi ocenu svog poslodavca (zbog sortiranja u berzi poslova).
 */
function smena_oglas_sync_ocena( $post_id ) {
	$poslodavac = (int) smena_meta( $post_id, 'poslodavac_id' );
	smena_update_meta( $post_id, 'prosek', $poslodavac ? (float) smena_meta( $poslodavac, 'prosek', 0 ) : 0 );
}
add_action( 'save_post_oglas', 'smena_oglas_sync_ocena', 20 );

/**
 * Podaci lokala koji se prenose na oglas (poslodavac ih unosi jednom, na profilu lokala).
 */
function smena_oglas_polja_lokala() {
	return array( 'tip_lokala', 'tip_kuhinje', 'tip_sanka' );
}

/**
 * Prepiši podatke lokala sa profila poslodavca na oglas.
 * Kopija u oglasu postoji da bi pretraga i filteri berze poslova radili direktno nad oglasima.
 */
function smena_oglas_sync_poslodavac( $oglas_id ) {
	$poslodavac = (int) smena_meta( $oglas_id, 'poslodavac_id' );
	if ( ! $poslodavac ) {
		return;
	}
	foreach ( smena_oglas_polja_lokala() as $kljuc ) {
		smena_update_meta( $oglas_id, $kljuc, smena_meta( $poslodavac, $kljuc ) );
	}
}

/**
 * Promena podataka na profilu lokala → osveži sve njegove oglase.
 * Novi oglas dobija poslodavca → preuzmi podatke lokala.
 */
function smena_oglas_sync_meta_hook( $meta_id, $object_id, $meta_key ) {
	if ( 'poslodavac_id' === $meta_key && 'oglas' === get_post_type( $object_id ) ) {
		smena_oglas_sync_poslodavac( $object_id );
	} elseif ( in_array( $meta_key, smena_oglas_polja_lokala(), true ) && 'poslodavac' === get_post_type( $object_id ) ) {
		foreach ( smena_upit_ids( array( 'post_type' => 'oglas', 'post_status' => 'any', 'meta' => array( array( 'key' => 'poslodavac_id', 'value' => $object_id ) ) ) ) as $oglas ) {
			smena_oglas_sync_poslodavac( $oglas );
		}
	}
}
foreach ( array( 'added_oglas_meta', 'updated_oglas_meta', 'added_poslodavac_meta', 'updated_poslodavac_meta' ) as $smena_hook ) {
	add_action( $smena_hook, 'smena_oglas_sync_meta_hook', 10, 3 );
}

/**
 * Kad se promeni ocena poslodavca, ažuriraj sve njegove oglase.
 */
function smena_oglasi_update_ocena( $poslodavac_id ) {
	$ids = smena_upit_ids(
		array(
			'post_type'   => 'oglas',
			'post_status' => 'any',
			'meta'        => array( array( 'key' => 'poslodavac_id', 'value' => $poslodavac_id ) ),
		)
	);
	foreach ( $ids as $id ) {
		smena_oglas_sync_ocena( $id );
	}
}

add_filter(
	'manage_oglas_posts_columns',
	function ( $cols ) {
		$cols['lokal']   = 'Lokal';
		$cols['termin']  = 'Termin';
		$cols['naknada'] = 'Naknada';
		$cols['prijave'] = 'Prijave';
		return $cols;
	}
);

add_action(
	'manage_oglas_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'lokal' === $col ) {
			echo esc_html( get_the_title( (int) smena_meta( $post_id, 'poslodavac_id' ) ) );
		} elseif ( 'termin' === $col ) {
			echo esc_html( smena_datum_kratko( smena_meta( $post_id, 'datum' ) ) . ' · ' . smena_vreme( smena_meta( $post_id, 'vreme_od' ), smena_meta( $post_id, 'vreme_do' ) ) );
		} elseif ( 'naknada' === $col ) {
			echo esc_html( smena_rsd( smena_meta( $post_id, 'naknada', 0 ) ) );
		} elseif ( 'prijave' === $col ) {
			echo (int) count( smena_get_prijave( array( 'oglas_id' => $post_id ) ) );
		}
	},
	10,
	2
);

/**
 * Upit za berzu poslova.
 *
 * Filteri: grad, zanimanje, period (nedelja|mesec), vrsta,
 *          za_radnika (ID radnika) → samo oglasi za njegova zanimanja u njegovim slobodnim terminima.
 * Prikazuju se samo objavljeni oglasi čiji datum nije prošao i koji nisu popunjeni.
 * Sortiranje: ocena poslodavca od najviše ka najnižoj, zatim datum smene.
 */
function smena_berza_poslova_args( $f = array(), $paged = 1 ) {
	$today = current_time( 'Y-m-d' );
	$meta  = array(
		'relation' => 'AND',
		'ocena'    => array(
			'key'  => 'prosek',
			'type' => 'DECIMAL(3,2)',
		),
		'datum'    => array(
			'key'     => 'datum',
			'value'   => $today,
			'compare' => '>=',
			'type'    => 'DATE',
		),
		array(
			'relation' => 'OR',
			array( 'key' => 'popunjen', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'popunjen', 'value' => '1', 'compare' => '!=' ),
		),
	);

	if ( ! empty( $f['grad'] ) ) {
		$meta[] = array( 'key' => 'grad', 'value' => $f['grad'], 'compare' => 'LIKE' );
	}
	// Zanimanja (višestruki izbor): oglas traži BAR JEDNO od izabranih. Oglas može imati više zanimanja (jedna osoba, više poslova).
	$tax = array( 'relation' => 'AND' ); // Taksonomije (inc/taksonomije.php).
	if ( ! empty( $f['zanimanje'] ) ) {
		$tax[] = smena_tax_uslov( 'zanimanje', $f['zanimanje'] );
	}
	$za_radnika = ! empty( $f['za_radnika'] ) ? (int) $f['za_radnika'] : 0;
	if ( $za_radnika ) {
		$zanimanja = (array) smena_meta( $za_radnika, 'zanimanje', array() );
		$tax[]     = smena_tax_uslov( 'zanimanje', $zanimanja ? $zanimanja : array( '-' ) );
	}
	if ( ! empty( $f['vrsta'] ) ) {
		$tax[] = smena_tax_uslov( 'angazovanje', $f['vrsta'] );
	}
	// Cena rada (klizač): naknada preračunata na jednu smenu (inc/filteri.php).
	if ( ! empty( $f['cena'] ) && 2 === count( (array) $f['cena'] ) ) {
		$meta[] = array( 'key' => 'naknada_smena', 'value' => array_map( 'intval', $f['cena'] ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
	}
	// Datumi (višestruki izbor): oglas počinje jednog od izabranih dana.
	if ( ! empty( $f['datum'] ) ) {
		$meta[] = array( 'key' => 'datum', 'value' => (array) $f['datum'], 'compare' => 'IN' );
	}
	if ( ! empty( $f['period'] ) ) {
		$dates  = smena_period_dates( $f['period'] );
		$meta[] = array( 'key' => 'datum', 'value' => array( $today, end( $dates ) ), 'compare' => 'BETWEEN', 'type' => 'DATE' );
	}

	// Sortiranje (?sort=): ocena (podrazumevano) | hitno (najraniji termin) | naknada (najveća) | naknada-min | novo.
	$redosled = array( 'ocena' => 'DESC', 'datum' => 'ASC' );
	$sort     = isset( $f['sort'] ) ? $f['sort'] : '';
	$sort_sql = '';
	if ( 'novo' === $sort ) {
		$redosled = array( 'date' => 'DESC' );
	} elseif ( 'hitno' === $sort || 'termin' === $sort ) {
		$redosled = array( 'datum' => 'ASC' );
	} elseif ( 'naknada' === $sort || 'naknada-min' === $sort ) {
		$sort_sql = smena_sort_meta_sql( 'oglas', 'naknada', 'naknada' === $sort ? 'DESC' : 'ASC' );
		$redosled = array( 'datum' => 'ASC' );
	}

	$args = array(
		'post_type'      => 'oglas',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'paged'          => max( 1, (int) $paged ),
		'meta'           => $meta,
		'tax_query'      => count( $tax ) > 1 ? $tax : array(),
		'za_radnika'     => $za_radnika,
		'orderby'        => $redosled,
		'smena_sort_sql' => $sort_sql,
	);
	if ( ! empty( $f['q'] ) ) {
		$args['s'] = $f['q']; // Pretraga po reči: naslov i opis oglasa.
	}
	return $args;
}

/**
 * Upit berze poslova (WP_Query). Isti argumenti se primenjuju i na glavni upit arhive (inc/arhive.php).
 */
function smena_berza_poslova_query( $f = array(), $paged = 1 ) {
	return smena_upit( smena_berza_poslova_args( $f, $paged ) );
}

/**
 * Oglasi jednog poslodavca (za "Moje smene" poslodavca).
 */
function smena_oglasi_poslodavca( $poslodavac_id, $status = array( 'publish', 'draft' ) ) {
	return smena_upit(
		array(
			'post_type'      => 'oglas',
			'post_status'    => $status,
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'meta'           => array(
				'datum' => array( 'key' => 'datum', 'compare' => 'EXISTS' ),
				array( 'key' => 'poslodavac_id', 'value' => $poslodavac_id ),
			),
			'orderby'        => array( 'datum' => 'DESC' ),
		)
	)->posts;
}
