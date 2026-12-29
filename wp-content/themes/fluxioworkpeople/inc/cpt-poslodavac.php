<?php
/**
 * CPT "poslodavac" – profil lokala.
 *
 * Naslov posta    = naziv lokala
 * Sadržaj posta   = kratak opis mesta
 * Istaknuta slika = logo (opciono)
 * Autor posta     = WP korisnik sa ulogom "poslodavac"
 * Ostalo          = meta polja iz smena_fields( 'poslodavac' )
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_register_cpt_poslodavac() {
	register_post_type(
		'poslodavac',
		array(
			'labels'       => array(
				'name'          => 'Poslodavci',
				'singular_name' => 'Poslodavac',
				'add_new_item'  => 'Dodaj poslodavca',
				'edit_item'     => 'Izmeni poslodavca',
				'all_items'     => 'Svi poslodavci',
				'search_items'  => 'Pretraži poslodavce',
			),
			'public'       => true,
			'has_archive'  => 'lokali', // Arhiva = lista lokala (inc/arhive.php, templates/archive-poslodavac.html).
			'menu_icon'    => 'dashicons-store',
			'menu_position'=> 22,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'author' ),
			'rewrite'      => array( 'slug' => 'lokal' ),
			'show_in_rest' => false,
		)
	);
}
add_action( 'init', 'smena_register_cpt_poslodavac' );

add_action(
	'add_meta_boxes_poslodavac',
	function () {
		add_meta_box( 'smena_poslodavac', 'Profil lokala', 'smena_admin_metabox', 'poslodavac', 'normal', 'high' );
	}
);

add_action( 'save_post_poslodavac', 'smena_profile_defaults', 20 );

add_filter(
	'manage_poslodavac_posts_columns',
	function ( $cols ) {
		$cols['tip']       = 'Tip lokala';
		$cols['ocena']     = 'Ocena';
		$cols['pretplata'] = 'Pretplata';
		return $cols;
	}
);

add_action(
	'manage_poslodavac_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'tip' === $col ) {
			echo esc_html( smena_label( smena_tipovi_lokala(), smena_meta( $post_id, 'tip_lokala' ) ) );
		} elseif ( 'ocena' === $col ) {
			echo esc_html( smena_ocena_text( $post_id ) );
		} elseif ( 'pretplata' === $col ) {
			if ( smena_ima_pretplatu( $post_id ) ) {
				echo esc_html( smena_pretplata_status( $post_id )['tekst'] );
			} else {
				echo smena_meta( $post_id, 'pretplata_zahtev' ) ? '<strong>Zahtev čeka</strong>' : '—';
			}
		}
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Lista lokala (/lokali/) i broj aktivnih oglasa
 * ---------------------------------------------------------------------- */

/**
 * Broj aktivnih oglasa po lokalu (objavljen, termin od danas, nije popunjen): [ lokal_id => broj ].
 * Sa $detalji = true: [ lokal_id => [ 'broj', 'prvi' (najraniji termin), 'naknada' (najveća ponuđena) ] ].
 */
function smena_lokali_aktivni_oglasi( $lokal_ids = array(), $detalji = false ) {
	$meta = array(
		'relation' => 'AND',
		array( 'key' => 'datum', 'value' => current_time( 'Y-m-d' ), 'compare' => '>=', 'type' => 'DATE' ),
		array(
			'relation' => 'OR',
			array( 'key' => 'popunjen', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'popunjen', 'value' => '1', 'compare' => '!=' ),
		),
	);
	if ( $lokal_ids ) {
		$meta[] = array( 'key' => 'poslodavac_id', 'value' => array_map( 'intval', $lokal_ids ), 'compare' => 'IN' );
	}
	$out = array();
	foreach ( smena_upit( array( 'post_type' => 'oglas', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true, 'meta' => $meta ) )->posts as $oglas ) {
		$lokal = (int) smena_meta( $oglas->ID, 'poslodavac_id' );
		$d     = isset( $out[ $lokal ] ) ? $out[ $lokal ] : array( 'broj' => 0, 'prvi' => '9999-12-31', 'naknada' => 0 );
		$d['broj']++;
		$d['prvi']    = min( $d['prvi'], (string) smena_meta( $oglas->ID, 'datum' ) );
		$d['naknada'] = max( $d['naknada'], (float) smena_meta( $oglas->ID, 'naknada', 0 ) );
		$out[ $lokal ] = $d;
	}
	return $detalji ? $out : array_map( fn( $d ) => $d['broj'], $out );
}

/**
 * Lokali za listu (arhiva /lokali/): filteri q (naziv), grad, tip_lokala;
 * sort: oglasi (podrazumevano – najviše aktivnih oglasa) | hitno (najraniji aktivan oglas) | naknada (najveća ponuđena) | ocena | novo.
 * Sortiranje po oglasima se radi u SQL-u (podupit nad oglasima), pa radi i standardna paginacija.
 */
function smena_berza_lokala_args( $f = array(), $strana = 1 ) {
	global $wpdb;
	$meta = array( 'relation' => 'AND', 'ocena' => array( 'key' => 'prosek', 'type' => 'DECIMAL(3,2)' ) );
	if ( ! empty( $f['grad'] ) ) {
		$meta[] = array( 'key' => 'grad', 'value' => $f['grad'], 'compare' => 'LIKE' );
	}
	$tax = array();
	if ( ! empty( $f['tip_lokala'] ) ) {
		$tax[] = smena_tax_uslov( 'tip_lokala', $f['tip_lokala'] ); // Lokal ima jedan tip; filter je višestruki izbor.
	}
	$sort = isset( $f['sort'] ) ? $f['sort'] : '';
	$args = array(
		'post_type'      => 'poslodavac',
		'post_status'    => 'publish',
		'posts_per_page' => 18,
		'paged'          => max( 1, (int) $strana ),
		'meta'           => $meta,
		'tax_query'      => $tax,
		'orderby'        => 'novo' === $sort ? array( 'date' => 'DESC' ) : array( 'ocena' => 'DESC', 'date' => 'DESC' ),
	);
	if ( ! empty( $f['q'] ) ) {
		$args['s'] = $f['q'];
	}
	// Aktivni oglasi lokala: objavljeni, od danas, nepopunjeni.
	$om      = smena_meta_tabela( 'oglas' );
	$k       = smena_meta_kolona( 'oglas' );
	$aktivni = $wpdb->prepare(
		"FROM {$wpdb->posts} o
		JOIN {$om} lp ON lp.{$k} = o.ID AND lp.meta_key = 'poslodavac_id' AND lp.meta_value = {$wpdb->posts}.ID
		JOIN {$om} ld ON ld.{$k} = o.ID AND ld.meta_key = 'datum' AND ld.meta_value >= %s
		WHERE o.post_type = 'oglas' AND o.post_status = 'publish'
		AND NOT EXISTS ( SELECT 1 FROM {$om} lpp WHERE lpp.{$k} = o.ID AND lpp.meta_key = 'popunjen' AND lpp.meta_value = '1' )",
		current_time( 'Y-m-d' )
	); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( '' === $sort || 'oglasi' === $sort ) {
		$args['smena_sort_sql'] = "(SELECT COUNT(*) {$aktivni}) DESC";
	} elseif ( 'hitno' === $sort ) {
		$args['smena_sort_sql'] = "(SELECT MIN(ld.meta_value) {$aktivni}) IS NULL, (SELECT MIN(ld.meta_value) {$aktivni}) ASC";
	} elseif ( 'naknada' === $sort ) {
		$args['smena_sort_sql'] = "(SELECT MAX(CAST(nk.meta_value AS DECIMAL(12,2))) FROM {$om} nk WHERE nk.meta_key = 'naknada' AND nk.{$k} IN (SELECT o.ID {$aktivni})) DESC";
	}
	return $args;
}
