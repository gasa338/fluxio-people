<?php
/**
 * CPT "prijava" – veza radnik ↔ oglas.
 *
 * Nastaje na dva načina:
 *  - tip "prijava": radnik se prijavio na oglas (odgovara poslodavac)
 *  - tip "poziv":   poslodavac je pozvao radnika na oglas (odgovara radnik)
 *
 * Tok statusa:
 *  ceka ──prihvati──► dogovor ──potvrdi (obe strane)──► potvrdjena ──zavrsi──► zavrsena (obavezne ocene)
 *   │                   │                                 ├─otkazi──► otkazana  (penal za onoga ko otkaže)
 *   ├─odbij──► odbijena ◄┘ (bez penala)                    └─nedolazak► nedolazak (penal za radnika)
 *   └─povuci─► povucena (bez penala)
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'prijava',
			array(
				'labels'        => array(
					'name'          => 'Prijave i pozivi',
					'singular_name' => 'Prijava',
					'edit_item'     => 'Prijava',
				),
				'public'        => false,
				'show_ui'       => true,
				'menu_icon'     => 'dashicons-yes-alt',
				'menu_position' => 24,
				'supports'      => array( 'title' ),
				'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'  => true,
			)
		);
	}
);

/**
 * Nazivi statusa za prikaz.
 */
function smena_prijava_statusi() {
	return array(
		'ceka'       => 'Čeka odgovor',
		'dogovor'    => 'Dogovor u toku',
		'potvrdjena' => 'Potvrđeno sa obe strane',
		'odbijena'   => 'Odbijeno',
		'povucena'   => 'Povučeno',
		'otkazana'   => 'Otkazano',
		'zavrsena'   => 'Završena smena',
		'nedolazak'  => 'Nedolazak',
	);
}

/**
 * Pregled prijave u adminu (samo čitanje + promena statusa).
 */
add_action(
	'add_meta_boxes_prijava',
	function () {
		add_meta_box(
			'smena_prijava',
			'Detalji',
			function ( $post ) {
				$p = smena_prijava_data( $post->ID );
				wp_nonce_field( 'smena_prijava_admin', 'smena_prijava_nonce' );
				echo '<p><strong>Tip:</strong> ' . esc_html( $p['tip'] ) . '</p>';
				echo '<p><strong>Oglas:</strong> ' . esc_html( get_the_title( $p['oglas_id'] ) ) . '</p>';
				echo '<p><strong>Radnik:</strong> ' . esc_html( get_the_title( $p['radnik_id'] ) ) . ' &nbsp; <strong>Poslodavac:</strong> ' . esc_html( get_the_title( $p['poslodavac_id'] ) ) . '</p>';
				echo '<p><strong>Poruka:</strong> ' . esc_html( $p['poruka'] ) . '</p>';
				if ( $p['razlog'] ) {
					echo '<p><strong>Razlog otkazivanja (' . esc_html( $p['otkazao'] ) . '):</strong> ' . esc_html( $p['razlog'] ) . '</p>';
				}
				echo '<p><label><strong>Status:</strong> <select name="smena_status">';
				foreach ( smena_prijava_statusi() as $k => $label ) {
					echo '<option value="' . esc_attr( $k ) . '"' . selected( $p['status'], $k, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select></label></p><p class="description">Ručna promena statusa ne menja penale – njih ispravi na profilu radnika/poslodavca.</p>';
			},
			'prijava'
		);
	}
);

add_action(
	'save_post_prijava',
	function ( $post_id ) {
		if ( isset( $_POST['smena_prijava_nonce'], $_POST['smena_status'] ) && wp_verify_nonce( sanitize_key( $_POST['smena_prijava_nonce'] ), 'smena_prijava_admin' ) && current_user_can( 'manage_options' ) ) {
			$status = sanitize_key( $_POST['smena_status'] );
			if ( isset( smena_prijava_statusi()[ $status ] ) ) {
				smena_update_meta( $post_id, 'status', $status );
			}
		}
	}
);

/**
 * Svi podaci prijave u jednom nizu.
 */
function smena_prijava_data( $id ) {
	return array(
		'id'                 => (int) $id,
		'tip'                => smena_meta( $id, 'tip', 'prijava' ),
		'status'             => smena_meta( $id, 'status', 'ceka' ),
		'oglas_id'           => (int) smena_meta( $id, 'oglas_id' ),
		'radnik_id'          => (int) smena_meta( $id, 'radnik_id' ),
		'poslodavac_id'      => (int) smena_meta( $id, 'poslodavac_id' ),
		'poruka'             => smena_meta( $id, 'poruka' ),
		'naknada'            => smena_prijava_cena( $id ),
		'potvrda_radnik'     => (bool) smena_meta( $id, 'potvrda_radnik' ),
		'potvrda_poslodavac' => (bool) smena_meta( $id, 'potvrda_poslodavac' ),
		'otkazao'            => smena_meta( $id, 'otkazao' ),
		'razlog'             => smena_meta( $id, 'razlog' ),
		'ocenio_radnik'      => (bool) smena_meta( $id, 'ocenio_radnik' ),
		'ocenio_poslodavac'  => (bool) smena_meta( $id, 'ocenio_poslodavac' ),
	);
}

/**
 * Pronađi prijave po kriterijumima: oglas_id, radnik_id, poslodavac_id, status (string ili niz).
 * Vraća niz ID-jeva, najnovije prvo.
 */
function smena_get_prijave( $args = array() ) {
	$meta = array( 'relation' => 'AND' );
	foreach ( array( 'oglas_id', 'radnik_id', 'poslodavac_id', 'tip' ) as $key ) {
		if ( ! empty( $args[ $key ] ) ) {
			$meta[] = array( 'key' => $key, 'value' => $args[ $key ] );
		}
	}
	if ( ! empty( $args['status'] ) ) {
		$meta[] = array( 'key' => 'status', 'value' => (array) $args['status'], 'compare' => 'IN' );
	}
	return smena_upit_ids(
		array(
			'post_type'   => 'prijava',
			'post_status' => 'publish',
			'meta'        => $meta,
			'orderby'     => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		)
	);
}

/**
 * Nova prijava (radnik → oglas) ili poziv (poslodavac → radnik za oglas).
 * Vraća ID ili WP_Error.
 */
function smena_create_prijava( $tip, $oglas_id, $radnik_id, $poruka = '' ) {
	$poslodavac_id = (int) smena_meta( $oglas_id, 'poslodavac_id' );

	if ( ! $poslodavac_id || 'oglas' !== get_post_type( $oglas_id ) || 'radnik' !== get_post_type( $radnik_id ) ) {
		return new WP_Error( 'greska' );
	}

	// Radnik se prijavljuje samo na oglase za svoje zanimanje (kuvar ne na oglas za šankera). Poziv lokala nije ograničen.
	if ( 'poziv' !== $tip && ! smena_oglas_za_radnika( $oglas_id, $radnik_id ) ) {
		return new WP_Error( 'nije_za_zanimanje' );
	}

	// Ista osoba ne može imati dve aktivne prijave za isti oglas.
	$postoji = smena_get_prijave(
		array(
			'oglas_id'  => $oglas_id,
			'radnik_id' => $radnik_id,
			'status'    => array( 'ceka', 'dogovor', 'potvrdjena' ),
		)
	);
	if ( $postoji ) {
		return new WP_Error( 'vec_prijavljen' );
	}

	$id = wp_insert_post(
		array(
			'post_type'   => 'prijava',
			'post_status' => 'publish',
			'post_title'  => get_the_title( $radnik_id ) . ' → ' . get_the_title( $oglas_id ),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return new WP_Error( 'greska' );
	}

	smena_update_meta( $id, 'tip', 'poziv' === $tip ? 'poziv' : 'prijava' );
	smena_update_meta( $id, 'status', 'ceka' );
	smena_update_meta( $id, 'oglas_id', (int) $oglas_id );
	smena_update_meta( $id, 'radnik_id', (int) $radnik_id );
	smena_update_meta( $id, 'poslodavac_id', $poslodavac_id );
	smena_update_meta( $id, 'poruka', sanitize_textarea_field( $poruka ) );

	return $id;
}

/**
 * Ko je u prijavi "pošiljalac", a ko "primalac" (onaj koji odgovara).
 */
function smena_prijava_primalac( $p ) {
	return 'poziv' === $p['tip'] ? 'radnik' : 'poslodavac';
}

/**
 * Akcije nad prijavom. $role = 'radnik' | 'poslodavac' (uloga onoga ko klikće).
 * Vraća true ili WP_Error.
 */
function smena_prijava_akcija( $prijava_id, $akcija, $role, $razlog = '' ) {
	$p        = smena_prijava_data( $prijava_id );
	$primalac = smena_prijava_primalac( $p );
	$danas    = current_time( 'Y-m-d' );
	$datum    = smena_meta( $p['oglas_id'], 'datum' );
	$nova     = '';

	switch ( $akcija ) {
		case 'prihvati': // primalac prihvata → otvara se dogovor, njegova potvrda je već data.
			if ( 'ceka' !== $p['status'] || $role !== $primalac ) {
				return new WP_Error( 'nema_pristup' );
			}
			$provera = apply_filters( 'smena_provera_prihvatanja', true, $prijava_id, $role ); // Preklapanje smena (planer/).
			if ( is_wp_error( $provera ) ) {
				return $provera;
			}
			smena_update_meta( $prijava_id, 'potvrda_' . $role, 1 );
			$nova = 'dogovor';
			break;

		case 'odbij': // pre obostrane potvrde, bez penala.
			if ( ! ( ( 'ceka' === $p['status'] && $role === $primalac ) || 'dogovor' === $p['status'] ) ) {
				return new WP_Error( 'nema_pristup' );
			}
			$nova = 'odbijena';
			break;

		case 'povuci': // pošiljalac povlači pre odgovora, bez penala.
			if ( 'ceka' !== $p['status'] || $role === $primalac ) {
				return new WP_Error( 'nema_pristup' );
			}
			$nova = 'povucena';
			break;

		case 'potvrdi':
			if ( 'dogovor' !== $p['status'] ) {
				return new WP_Error( 'nema_pristup' );
			}
			$provera = apply_filters( 'smena_provera_prihvatanja', true, $prijava_id, $role ); // Preklapanje smena (planer/).
			if ( is_wp_error( $provera ) ) {
				return $provera;
			}
			smena_update_meta( $prijava_id, 'potvrda_' . $role, 1 );
			$druga = 'radnik' === $role ? 'poslodavac' : 'radnik';
			if ( smena_meta( $prijava_id, 'potvrda_' . $druga ) ) {
				if ( ! smena_oglas_slobodna_mesta( $p['oglas_id'] ) ) {
					smena_update_meta( $prijava_id, 'potvrda_' . $role, '' );
					return new WP_Error( 'popunjeno' ); // Lokal ne može da potvrdi više radnika nego što je tražio.
				}
				smena_update_meta( $prijava_id, 'naknada_dogovor', smena_prijava_cena( $prijava_id ) );
				$nova = 'potvrdjena';
			}
			break;

		case 'otkazi': // posle obostrane potvrde – penal za onoga ko otkazuje.
			if ( 'potvrdjena' !== $p['status'] || '' === trim( $razlog ) ) {
				return new WP_Error( 'nepotpuno' );
			}
			smena_update_meta( $prijava_id, 'otkazao', $role );
			smena_update_meta( $prijava_id, 'razlog', sanitize_textarea_field( $razlog ) );
			smena_dodaj_penal( 'radnik' === $role ? $p['radnik_id'] : $p['poslodavac_id'], 'otkazivanja' );
			$nova = 'otkazana';
			break;

		case 'zavrsi':
			if ( 'potvrdjena' !== $p['status'] || $datum > $danas ) {
				return new WP_Error( 'nema_pristup' );
			}
			foreach ( array( $p['radnik_id'], $p['poslodavac_id'] ) as $profile ) {
				smena_update_meta( $profile, 'zavrsene', (int) smena_meta( $profile, 'zavrsene', 0 ) + 1 );
			}
			$nova = 'zavrsena';
			break;

		case 'nedolazak': // prijavljuje poslodavac kad se radnik ne pojavi.
			if ( 'potvrdjena' !== $p['status'] || 'poslodavac' !== $role || $datum > $danas ) {
				return new WP_Error( 'nema_pristup' );
			}
			smena_update_meta( $prijava_id, 'razlog', sanitize_textarea_field( $razlog ) );
			smena_dodaj_penal( $p['radnik_id'], 'nedolasci' );
			$nova = 'nedolazak';
			break;

		default:
			return new WP_Error( 'greska' );
	}

	if ( $nova ) {
		smena_update_meta( $prijava_id, 'status', $nova );
	}

	smena_oglas_update_popunjen( $p['oglas_id'] );
	do_action( 'smena_prijava_akcija', $prijava_id, $akcija, $role );
	return true;
}

/**
 * Cena rada za ovu prijavu: dogovorena (posle potvrde) → predložena u četu → cena iz oglasa.
 */
function smena_prijava_cena( $prijava_id ) {
	foreach ( array( 'naknada_dogovor', 'naknada_predlog' ) as $kljuc ) {
		$v = (int) smena_meta( $prijava_id, $kljuc );
		if ( $v > 0 ) {
			return $v;
		}
	}
	return (int) smena_meta( (int) smena_meta( $prijava_id, 'oglas_id' ), 'naknada', 0 );
}

/**
 * Koliko radnika oglas još traži: traženi broj − potvrđeni (i završeni).
 */
function smena_oglas_slobodna_mesta( $oglas_id ) {
	$trazeno    = max( 1, (int) smena_meta( $oglas_id, 'broj_radnika', 1 ) );
	$potvrdjeno = count( smena_get_prijave( array( 'oglas_id' => $oglas_id, 'status' => array( 'potvrdjena', 'zavrsena' ) ) ) );
	return max( 0, $trazeno - $potvrdjeno );
}

/**
 * Oglas je popunjen kada broj potvrđenih radnika dostigne traženi broj.
 */
function smena_oglas_update_popunjen( $oglas_id ) {
	$popunjen = ! smena_oglas_slobodna_mesta( $oglas_id );
	$bio      = (bool) smena_meta( $oglas_id, 'popunjen' );
	smena_update_meta( $oglas_id, 'popunjen', $popunjen ? '1' : '' );
	if ( $popunjen && ! $bio ) {
		// Sva mesta su popunjena → ostale otvorene prijave/pozive za ovaj oglas zatvori (bez penala).
		foreach ( smena_get_prijave( array( 'oglas_id' => $oglas_id, 'status' => array( 'ceka', 'dogovor' ) ) ) as $prijava ) {
			smena_update_meta( $prijava, 'status', 'odbijena' );
			do_action( 'smena_prijava_zatvorena_popunjeno', $prijava, $oglas_id );
		}
	}
}

/**
 * Aktivna prijava između radnika i poslodavca (za karticu dogovora u četu).
 */
function smena_aktivna_prijava( $radnik_id, $poslodavac_id ) {
	$ids = smena_get_prijave(
		array(
			'radnik_id'     => $radnik_id,
			'poslodavac_id' => $poslodavac_id,
			'status'        => array( 'ceka', 'dogovor', 'potvrdjena' ),
		)
	);
	return $ids ? (int) $ids[0] : 0;
}
