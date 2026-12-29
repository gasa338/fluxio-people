<?php
/**
 * CPT "radnik" – dosije radnika (konobari, šankeri, barmeni, kuvari, bariste…).
 *
 * Naslov posta  = ime i prezime
 * Istaknuta slika = fotografija (opciono)
 * Autor posta   = WP korisnik sa ulogom "radnik"
 * Ostalo        = meta polja iz smena_fields( 'radnik' )
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_register_cpt_radnik() {
	register_post_type(
		'radnik',
		array(
			'labels'       => array(
				'name'          => 'Radnici',
				'singular_name' => 'Radnik',
				'add_new_item'  => 'Dodaj radnika',
				'edit_item'     => 'Izmeni radnika',
				'all_items'     => 'Svi radnici',
				'search_items'  => 'Pretraži radnike',
			),
			'public'       => true,
			'has_archive'  => 'berza-radnika', // Arhiva = berza radnika (inc/arhive.php, templates/archive-radnik.html).
			'menu_icon'    => 'dashicons-groups',
			'menu_position'=> 21,
			'supports'     => array( 'title', 'thumbnail', 'author' ),
			'rewrite'      => array( 'slug' => 'radnik' ),
			'show_in_rest' => false,
		)
	);
}
add_action( 'init', 'smena_register_cpt_radnik' );

add_action(
	'add_meta_boxes_radnik',
	function () {
		add_meta_box( 'smena_radnik', 'Dosije radnika', 'smena_admin_metabox', 'radnik', 'normal', 'high' );
	}
);

/**
 * Podrazumevane vrednosti potrebne za sortiranje (ocena 0 = bez ocene, ide na kraj).
 */
function smena_profile_defaults( $post_id ) {
	foreach ( array( 'prosek', 'broj_ocena', 'zavrsene', 'nedolasci', 'otkazivanja' ) as $key ) {
		if ( '' === smena_meta( $post_id, $key ) ) {
			smena_update_meta( $post_id, $key, 0 );
		}
	}
}
add_action( 'save_post_radnik', 'smena_profile_defaults', 20 );

/**
 * Kolone u listi radnika u adminu.
 */
add_filter(
	'manage_radnik_posts_columns',
	function ( $cols ) {
		$cols['zanimanje'] = 'Zanimanje';
		$cols['grad']      = 'Grad';
		$cols['ocena']     = 'Ocena';
		$cols['oznaka']    = 'Traži posao';
		return $cols;
	}
);

add_action(
	'manage_radnik_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'zanimanje' === $col ) {
			echo esc_html( smena_label( smena_zanimanja(), smena_meta( $post_id, 'zanimanje' ) ) );
		} elseif ( 'grad' === $col ) {
			echo esc_html( smena_meta( $post_id, 'grad' ) );
		} elseif ( 'ocena' === $col ) {
			echo esc_html( smena_ocena_text( $post_id ) );
		} elseif ( 'oznaka' === $col ) {
			echo smena_radnik_trazi_posao( $post_id ) ? 'Aktivna' : ( smena_meta( $post_id, 'oznaka_zahtev' ) ? 'Zahtev' : '—' );
		}
	},
	10,
	2
);

/**
 * Upit za berzu radnika.
 *
 * Filteri: grad, zanimanje, period (nedelja|mesec), datum + od/do (slobodan za konkretnu smenu), tip_lokala, doba.
 * Sortiranje: prosečna ocena od najviše ka najnižoj (bez ocene = 0, na kraju).
 */
function smena_berza_radnika_args( $f = array(), $paged = 1 ) {
	$meta = array(
		'relation' => 'AND',
		'ocena'    => array(
			'key'  => 'prosek',
			'type' => 'DECIMAL(3,2)',
		),
	);

	if ( ! empty( $f['grad'] ) ) {
		$meta[] = array( 'key' => 'grad', 'value' => $f['grad'], 'compare' => 'LIKE' );
	}
	// Zanimanja (višestruki izbor): radnik ima BAR JEDNO od izabranih (i kao uže zanimanje / specijalizaciju).
	$tax = array( 'relation' => 'AND' ); // Taksonomije (inc/taksonomije.php).
	if ( ! empty( $f['zanimanje'] ) ) {
		$tax[] = array( 'relation' => 'OR', smena_tax_uslov( 'zanimanje', $f['zanimanje'] ), smena_tax_uslov( 'specijalnost', $f['zanimanje'] ) );
	}
	// Cena rada (klizač): raspon dnevnica radnika (od–do) se PREKLAPA sa izabranim opsegom.
	if ( ! empty( $f['cena'] ) && 2 === count( (array) $f['cena'] ) ) {
		$meta[] = array( 'key' => 'dnevnica', 'value' => (int) $f['cena'][1], 'compare' => '<=', 'type' => 'NUMERIC' );
		$meta[] = array( 'key' => 'dnevnica_do', 'value' => (int) $f['cena'][0], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	// Dostupan i za stalno zaposlenje.
	if ( ! empty( $f['stalno'] ) ) {
		$meta[] = array( 'key' => 'stalno', 'value' => '1' );
	}
	// Dostupnost (tabela wp_smena_dostupnost): izabrani datumi (slobodan BAR JEDAN od njih) imaju prednost nad periodom.
	$dostupnost = null;
	if ( ! empty( $f['datum'] ) && is_array( $f['datum'] ) ) {
		$dostupnost = array( 'datumi' => array_values( $f['datum'] ) );
	} elseif ( ! empty( $f['datum'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['datum'] ) ) {
		$dostupnost = array(
			'od_datuma' => $f['datum'],
			'do_datuma' => $f['datum'],
			'od'        => isset( $f['od'] ) ? $f['od'] : '',
			'do'        => isset( $f['do'] ) ? $f['do'] : '',
		);
	} elseif ( ! empty( $f['period'] ) ) {
		$dani       = smena_period_dates( $f['period'] );
		$dostupnost = array( 'od_datuma' => $dani[0], 'do_datuma' => end( $dani ) );
	}
	if ( ! empty( $f['tip_lokala'] ) ) {
		$tax[] = smena_tax_uslov( 'tip_lokala', $f['tip_lokala'] );
	}
	if ( ! empty( $f['doba'] ) ) {
		$tax[] = smena_tax_uslov( 'doba_dana', $f['doba'] );
	}

	$args = array(
		'post_type'      => 'radnik',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'paged'          => max( 1, (int) $paged ),
		'meta'           => $meta,
		'tax_query'      => count( $tax ) > 1 ? $tax : array(),
		'dostupnost'     => $dostupnost,
		// Sortiranje (?sort=): ocena (podrazumevano) | novo | hitno (slobodan najranije) | dnevnica | dnevnica-min.
		'orderby'        => ( isset( $f['sort'] ) && 'novo' === $f['sort'] ) ? array( 'date' => 'DESC' ) : array( 'ocena' => 'DESC', 'date' => 'DESC' ),
	);
	$sort = isset( $f['sort'] ) ? $f['sort'] : '';
	if ( 'dnevnica' === $sort || 'dnevnica-min' === $sort ) {
		// Najveća: po gornjoj granici raspona; najmanja: po donjoj.
		$args['smena_sort_sql'] = 'dnevnica' === $sort ? smena_sort_meta_sql( 'radnik', 'dnevnica_do', 'DESC' ) : smena_sort_meta_sql( 'radnik', 'dnevnica', 'ASC' );
	} elseif ( 'hitno' === $sort ) {
		// Prvi slobodan dan od danas (tabela dostupnosti); bez slobodnih dana – na kraj.
		global $wpdb;
		$pod                    = $wpdb->prepare( '(SELECT MIN(d.datum) FROM ' . smena_dostupnost_tabela() . " d WHERE d.radnik_id = {$wpdb->posts}.ID AND d.datum >= %s AND NOT " . smena_sql_zauzet( 'd.radnik_id', 'd.datum' ) . ')', current_time( 'Y-m-d' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$args['smena_sort_sql'] = "{$pod} IS NULL, {$pod} ASC";
	}
	if ( ! empty( $f['q'] ) ) {
		$args['s'] = $f['q']; // Pretraga po imenu.
	}
	return $args;
}

/**
 * Upit berze radnika (WP_Query). Isti argumenti se primenjuju i na glavni upit arhive (inc/arhive.php).
 */
function smena_berza_radnika_query( $f = array(), $paged = 1 ) {
	return smena_upit( smena_berza_radnika_args( $f, $paged ) );
}

/**
 * Da li radnik ima aktivnu plaćenu oznaku "traži posao".
 */
function smena_radnik_trazi_posao( $post_id ) {
	$do = smena_meta( $post_id, 'oznaka_do' );
	return $do && $do >= current_time( 'Y-m-d' );
}

/* smena_radnik_dostupan_nedelja() je u inc/dostupnost.php. */
