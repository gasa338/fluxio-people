<?php
/**
 * Tip sadržaja "uputstvo" (baza znanja) + teme (taksonomija "uputstvo_tema").
 *
 * Uputstvo se uređuje u Gutenbergu (Baza znanja → Sva uputstva). Njegova ADRESA (slug) je ključ preko kog ga
 * aplikacija poziva: smena_pomoc_link( 'otkazivanje-smene' ). Zato se slug povezanog uputstva ne menja.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

function smena_pomoc_registruj() {
	register_post_type(
		'uputstvo',
		array(
			'labels'        => array(
				'name'          => 'Baza znanja',
				'singular_name' => 'Uputstvo',
				'menu_name'     => 'Baza znanja',
				'all_items'     => 'Sva uputstva',
				'add_new'       => 'Dodaj uputstvo',
				'add_new_item'  => 'Dodaj uputstvo',
				'edit_item'     => 'Izmeni uputstvo',
				'search_items'  => 'Pretraži uputstva',
				'not_found'     => 'Nema uputstava',
			),
			'public'        => true,
			'has_archive'   => false,
			'menu_icon'     => 'dashicons-sos',
			'menu_position' => 26,
			'supports'      => array( 'title', 'editor', 'excerpt', 'page-attributes', 'revisions' ),
			'rewrite'       => array( 'slug' => 'uputstvo' ),
			'show_in_rest'  => true, // Gutenberg.
		)
	);
	register_taxonomy(
		'uputstvo_tema',
		'uputstvo',
		array(
			'labels'            => array(
				'name'          => 'Teme',
				'singular_name' => 'Tema',
				'add_new_item'  => 'Dodaj temu',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'pomoc/tema' ),
		)
	);
}
add_action( 'init', 'smena_pomoc_registruj' );

/**
 * Kolona "Link iz aplikacije" u listi uputstava – administrator vidi ključ koji programer koristi.
 */
add_filter(
	'manage_uputstvo_posts_columns',
	function ( $kolone ) {
		$kolone['smena_kljuc'] = 'Ključ (link iz aplikacije)';
		return $kolone;
	}
);
add_action(
	'manage_uputstvo_posts_custom_column',
	function ( $kolona, $id ) {
		if ( 'smena_kljuc' === $kolona ) {
			echo '<code>' . esc_html( get_post_field( 'post_name', $id ) ) . '</code>';
			if ( in_array( get_post_field( 'post_name', $id ), array_keys( smena_pomoc_pocetna_uputstva() ), true ) ) {
				echo '<br><span class="description">povezano iz aplikacije – ne menjaj adresu</span>';
			}
		}
	},
	10,
	2
);
