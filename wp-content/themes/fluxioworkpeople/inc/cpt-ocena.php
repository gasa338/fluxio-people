<?php
/**
 * CPT "ocena" – obavezno ocenjivanje u oba smera nakon završene smene.
 *
 * Sadržaj posta = komentar
 * Meta: prijava_id, od_id (profil koji ocenjuje), za_id (profil koji je ocenjen), ocena (1–5)
 *
 * Prosek se čuva na profilu (meta "prosek", "broj_ocena") i koristi za sortiranje berzi.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'ocena',
			array(
				'labels'        => array(
					'name'          => 'Ocene',
					'singular_name' => 'Ocena',
				),
				'public'        => false,
				'show_ui'       => true,
				'menu_icon'     => 'dashicons-star-filled',
				'menu_position' => 25,
				'supports'      => array( 'title', 'editor' ),
				'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'  => true,
			)
		);
	}
);

/**
 * Kada admin obriše ocenu (npr. posle prigovora), prosek se preračunava.
 */
add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'ocena' === get_post_type( $post_id ) ) {
			$za = (int) smena_meta( $post_id, 'za_id' );
			// Preračun SAMO posle brisanja baš ove ocene, jednom – pa se radnja skida.
			// (Ranije je ostajala aktivna za svako sledeće brisanje u istom zahtevu i upisivala
			// prosek i za već obrisane profile, npr. pri brisanju uvoza.)
			$posle = function ( $obrisan_id ) use ( $post_id, $za, &$posle ) {
				if ( (int) $obrisan_id !== (int) $post_id ) {
					return;
				}
				remove_action( 'deleted_post', $posle );
				smena_recalc_ocena( $za );
			};
			add_action( 'deleted_post', $posle );
		}
	}
);
add_action( 'trashed_post', fn( $id ) => 'ocena' === get_post_type( $id ) && smena_recalc_ocena( (int) smena_meta( $id, 'za_id' ) ) );

/**
 * Pošalji ocenu za završenu smenu. $role = uloga onoga ko ocenjuje.
 */
function smena_create_ocena( $prijava_id, $role, $ocena, $komentar = '' ) {
	$p     = smena_prijava_data( $prijava_id );
	$ocena = (int) $ocena;

	if ( 'zavrsena' !== $p['status'] || $p[ 'ocenio_' . $role ] || $ocena < 1 || $ocena > 5 ) {
		return new WP_Error( 'nema_pristup' );
	}

	$od = 'radnik' === $role ? $p['radnik_id'] : $p['poslodavac_id'];
	$za = 'radnik' === $role ? $p['poslodavac_id'] : $p['radnik_id'];

	$id = wp_insert_post(
		array(
			'post_type'    => 'ocena',
			'post_status'  => 'publish',
			'post_title'   => get_the_title( $od ) . ' → ' . get_the_title( $za ) . ' (' . $ocena . ')',
			'post_content' => sanitize_textarea_field( $komentar ),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return new WP_Error( 'greska' );
	}

	smena_update_meta( $id, 'prijava_id', (int) $prijava_id );
	smena_update_meta( $id, 'od_id', (int) $od );
	smena_update_meta( $id, 'za_id', (int) $za );
	smena_update_meta( $id, 'ocena', $ocena );
	smena_update_meta( $prijava_id, 'ocenio_' . $role, 1 );

	smena_recalc_ocena( $za );
	return $id;
}

/**
 * Preračunaj prosečnu ocenu profila.
 */
function smena_recalc_ocena( $profile_id ) {
	if ( ! $profile_id || ! get_post( $profile_id ) ) {
		return; // Obrisan profil – nema šta da se upiše (inače ostaju meta redovi bez posta).
	}
	$ids = smena_ocene_za( $profile_id );
	$sum = 0;
	foreach ( $ids as $id ) {
		$sum += (int) smena_meta( $id, 'ocena' );
	}
	$count = count( $ids );
	smena_update_meta( $profile_id, 'prosek', $count ? round( $sum / $count, 2 ) : 0 );
	smena_update_meta( $profile_id, 'broj_ocena', $count );

	if ( 'poslodavac' === get_post_type( $profile_id ) ) {
		smena_oglasi_update_ocena( $profile_id );
	}
}

/**
 * ID-jevi ocena koje je profil dobio (najnovije prvo).
 */
function smena_ocene_za( $profile_id, $limit = -1 ) {
	return smena_upit_ids(
		array(
			'post_type'      => 'ocena',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'meta'           => array( array( 'key' => 'za_id', 'value' => $profile_id ) ),
			'orderby'        => array( 'date' => 'DESC' ),
		)
	);
}

/**
 * Završene smene koje profil još nije ocenio (ocenjivanje je obavezno).
 */
function smena_neocenjene( $profile_id, $role ) {
	$ids = smena_get_prijave(
		array(
			$role . '_id' => $profile_id,
			'status'      => 'zavrsena',
		)
	);
	return array_values( array_filter( $ids, fn( $id ) => ! smena_meta( $id, 'ocenio_' . $role ) ) );
}

/**
 * Zvezdice kao tekst: ★★★★☆
 */
function smena_zvezdice( $ocena ) {
	$ocena = (int) round( $ocena );
	return str_repeat( '★', $ocena ) . str_repeat( '☆', 5 - $ocena );
}
