<?php
/**
 * Obrada formi sa frontenda.
 *
 * Svaka forma šalje POST na admin-post.php sa poljem action=smena_*.
 * Svaki handler: proveri nonce → proveri prava → uradi posao → preusmeri nazad sa porukom.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresa na koju se vraća korisnik posle forme.
 */
function smena_back_url( $fallback = '' ) {
	$ref = wp_get_referer();
	return $ref ? $ref : ( $fallback ? $fallback : home_url( '/' ) );
}

/**
 * Zajednička provera: nonce + prijavljen korisnik sa profilom.
 * Vraća [ profile_id, role ].
 */
function smena_form_guard( $nonce_action ) {
	check_admin_referer( $nonce_action );
	$role       = smena_current_role();
	$profile_id = smena_current_profile_id();
	if ( ! $role || ! $profile_id ) {
		smena_redirect( smena_back_url(), 'nema_pristup' );
	}
	return array( $profile_id, $role );
}

/* -------------------------------------------------------------------------
 * Profil (radnik ili poslodavac)
 * ---------------------------------------------------------------------- */

function smena_handle_profil() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_profil' );

	$data  = isset( $_POST['smena'] ) ? $_POST['smena'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitizacija u smena_save_fields.
	$naziv = isset( $_POST['naziv'] ) ? sanitize_text_field( wp_unslash( $_POST['naziv'] ) ) : '';
	$opis  = isset( $_POST['opis'] ) ? sanitize_textarea_field( wp_unslash( $_POST['opis'] ) ) : '';
	$valid = $naziv && smena_fields_valid( $role, wp_unslash( $data ) );

	$post = array(
		'ID'          => $profile_id,
		'post_title'  => $naziv ? $naziv : get_the_title( $profile_id ),
		'post_status' => $valid ? 'publish' : 'draft',
	);
	if ( 'poslodavac' === $role ) {
		$post['post_content'] = $opis;
	}
	wp_update_post( $post );

	smena_save_fields( $profile_id, $role, $data );
	smena_profile_defaults( $profile_id );

	// Fotografija / logo (opciono, JPG ili PNG do 5 MB).
	if ( ! empty( $_FILES['foto']['name'] ) ) {
		smena_upload_slika( 'foto', $profile_id );
	}
	if ( ! empty( $_POST['ukloni_foto'] ) ) {
		delete_post_thumbnail( $profile_id );
	}

	smena_redirect( smena_page_url( 'profil' ), $valid ? 'profil_sacuvan' : 'nepotpuno' );
}
add_action( 'admin_post_smena_profil', 'smena_handle_profil' );

/**
 * Upload slike i postavljanje kao istaknute slike profila.
 */
function smena_upload_slika( $field, $post_id ) {
	// phpcs:disable WordPress.Security.NonceVerification -- nonce je proveren u handleru.
	$file = $_FILES[ $field ];
	$ok   = in_array( wp_check_filetype( $file['name'] )['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true );
	if ( ! $ok || $file['size'] > 5 * MB_IN_BYTES ) {
		return false;
	}
	// phpcs:enable
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$attachment_id = media_handle_upload( $field, $post_id );
	if ( is_wp_error( $attachment_id ) ) {
		return false;
	}
	set_post_thumbnail( $post_id, $attachment_id );
	return $attachment_id;
}

/* -------------------------------------------------------------------------
 * Oglas (poslodavac objavljuje smenu)
 * ---------------------------------------------------------------------- */

function smena_handle_oglas() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_oglas' );
	$back = smena_page_url( 'objavi-smenu' );

	$data     = isset( $_POST['smena'] ) ? $_POST['smena'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$naslov   = isset( $_POST['naslov'] ) ? sanitize_text_field( wp_unslash( $_POST['naslov'] ) ) : '';
	$opis     = isset( $_POST['opis'] ) ? sanitize_textarea_field( wp_unslash( $_POST['opis'] ) ) : '';
	$oglas_id = isset( $_POST['oglas_id'] ) ? absint( $_POST['oglas_id'] ) : 0;
	$nacrt    = isset( $_POST['nacrt'] );

	if ( 'poslodavac' !== $role ) {
		smena_redirect( $back, 'nema_pristup' );
	}

	// Nacrt može uvek; objava traži pretplatu, kompletan profil i bez blokada.
	if ( ! $nacrt ) {
		if ( ! smena_poslodavac_aktivan() ) {
			smena_redirect( smena_page_url( 'pretplata' ), 'pretplata' );
		}
		if ( 'publish' !== get_post_status( $profile_id ) ) {
			smena_redirect( smena_page_url( 'profil' ), 'nepotpuno' );
		}
		$blok = smena_moze_dalje( $profile_id, $role );
		if ( $blok ) {
			smena_redirect( $back, $blok );
		}
	}

	// Izmena postojećeg oglasa je dozvoljena samo vlasniku.
	if ( $oglas_id && (int) smena_meta( $oglas_id, 'poslodavac_id' ) !== $profile_id ) {
		smena_redirect( $back, 'nema_pristup' );
	}

	if ( ! $nacrt && ( ! $naslov || ! smena_fields_valid( 'oglas', wp_unslash( $data ) ) ) ) {
		smena_redirect( $oglas_id ? add_query_arg( 'oglas_id', $oglas_id, $back ) : $back, 'nepotpuno' );
	}

	$args = array(
		'post_type'    => 'oglas',
		'post_title'   => $naslov ? $naslov : 'Nacrt oglasa',
		'post_content' => $opis,
		'post_status'  => $nacrt ? 'draft' : 'publish',
		'post_author'  => get_current_user_id(),
	);
	if ( $oglas_id ) {
		$args['ID'] = $oglas_id;
		$oglas_id   = wp_update_post( $args );
	} else {
		$oglas_id = wp_insert_post( $args );
	}

	if ( ! $oglas_id || is_wp_error( $oglas_id ) ) {
		smena_redirect( $back, 'greska' );
	}

	smena_save_fields( $oglas_id, 'oglas', $data );
	smena_update_meta( $oglas_id, 'poslodavac_id', $profile_id );
	smena_oglas_sync_ocena( $oglas_id );

	if ( $nacrt ) {
		smena_redirect( add_query_arg( 'oglas_id', $oglas_id, $back ), 'oglas_nacrt' );
	}
	smena_redirect( get_permalink( $oglas_id ), 'oglas_objavljen' );
}
add_action( 'admin_post_smena_oglas', 'smena_handle_oglas' );

/* -------------------------------------------------------------------------
 * Prijava radnika na oglas
 * ---------------------------------------------------------------------- */

function smena_handle_prijava() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_prijava' );
	$oglas_id = isset( $_POST['oglas_id'] ) ? absint( $_POST['oglas_id'] ) : 0;
	$back     = $oglas_id ? get_permalink( $oglas_id ) : smena_back_url();

	if ( 'radnik' !== $role ) {
		smena_redirect( $back, 'nema_pristup' );
	}
	if ( 'publish' !== get_post_status( $profile_id ) ) {
		smena_redirect( smena_page_url( 'profil' ), 'nepotpuno' );
	}
	$blok = smena_moze_dalje( $profile_id, $role );
	if ( $blok ) {
		smena_redirect( $back, $blok );
	}

	$poruka = isset( $_POST['poruka'] ) ? sanitize_textarea_field( wp_unslash( $_POST['poruka'] ) ) : '';
	$result = smena_create_prijava( 'prijava', $oglas_id, $profile_id, $poruka );

	if ( is_wp_error( $result ) ) {
		smena_redirect( $back, $result->get_error_code() );
	}
	smena_redirect( smena_page_url( 'moje-smene' ), 'prijava_poslata' );
}
add_action( 'admin_post_smena_prijava', 'smena_handle_prijava' );

/* -------------------------------------------------------------------------
 * Poziv poslodavca radniku
 * ---------------------------------------------------------------------- */

function smena_handle_poziv() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_poziv' );
	$radnik_id = isset( $_POST['radnik_id'] ) ? absint( $_POST['radnik_id'] ) : 0;
	$oglas_id  = isset( $_POST['oglas_id'] ) ? absint( $_POST['oglas_id'] ) : 0;
	$back      = $radnik_id ? get_permalink( $radnik_id ) : smena_back_url();

	if ( 'poslodavac' !== $role || (int) smena_meta( $oglas_id, 'poslodavac_id' ) !== $profile_id ) {
		smena_redirect( $back, 'nema_pristup' );
	}
	if ( ! smena_poslodavac_aktivan() ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'pretplata' );
	}
	$blok = smena_moze_dalje( $profile_id, $role );
	if ( $blok ) {
		smena_redirect( $back, $blok );
	}

	$poruka = isset( $_POST['poruka'] ) ? sanitize_textarea_field( wp_unslash( $_POST['poruka'] ) ) : '';
	$result = smena_create_prijava( 'poziv', $oglas_id, $radnik_id, $poruka );

	if ( is_wp_error( $result ) ) {
		smena_redirect( $back, $result->get_error_code() );
	}
	smena_redirect( $back, 'poziv_poslat' );
}
add_action( 'admin_post_smena_poziv', 'smena_handle_poziv' );

/* -------------------------------------------------------------------------
 * Akcije nad prijavom: prihvati, odbij, povuci, potvrdi, otkaži, završi, nedolazak
 * ---------------------------------------------------------------------- */

function smena_handle_akcija() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_akcija' );
	$prijava_id = isset( $_POST['prijava_id'] ) ? absint( $_POST['prijava_id'] ) : 0;
	$akcija     = isset( $_POST['akcija'] ) ? sanitize_key( $_POST['akcija'] ) : '';
	$razlog     = isset( $_POST['razlog'] ) ? sanitize_textarea_field( wp_unslash( $_POST['razlog'] ) ) : '';
	$back       = smena_back_url( smena_page_url( 'moje-smene' ) );

	// Korisnik sme da menja samo prijavu u kojoj učestvuje.
	if ( 'prijava' !== get_post_type( $prijava_id ) || (int) smena_meta( $prijava_id, $role . '_id' ) !== $profile_id ) {
		smena_redirect( $back, 'nema_pristup' );
	}

	$result = smena_prijava_akcija( $prijava_id, $akcija, $role, $razlog );
	smena_redirect( $back, is_wp_error( $result ) ? $result->get_error_code() : 'status_promenjen' );
}
add_action( 'admin_post_smena_akcija', 'smena_handle_akcija' );

/* -------------------------------------------------------------------------
 * Ocena posle završene smene
 * ---------------------------------------------------------------------- */

function smena_handle_ocena() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_ocena' );
	$prijava_id = isset( $_POST['prijava_id'] ) ? absint( $_POST['prijava_id'] ) : 0;
	$back       = smena_page_url( 'ocene' );

	if ( 'prijava' !== get_post_type( $prijava_id ) || (int) smena_meta( $prijava_id, $role . '_id' ) !== $profile_id ) {
		smena_redirect( $back, 'nema_pristup' );
	}

	$result = smena_create_ocena(
		$prijava_id,
		$role,
		isset( $_POST['ocena'] ) ? absint( $_POST['ocena'] ) : 0,
		isset( $_POST['komentar'] ) ? sanitize_textarea_field( wp_unslash( $_POST['komentar'] ) ) : ''
	);
	smena_redirect( $back, is_wp_error( $result ) ? $result->get_error_code() : 'ocena_poslata' );
}
add_action( 'admin_post_smena_ocena', 'smena_handle_ocena' );

/* Poruke u četu šalje REST API – vidi modul chat/ (chat/inc/rest.php). */

/* -------------------------------------------------------------------------
 * Zahtev za pretplatu (dok se ne poveže naplata)
 * ---------------------------------------------------------------------- */

function smena_handle_pretplata() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_pretplata' );
	if ( 'poslodavac' !== $role ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'nema_pristup' );
	}
	smena_update_meta( $profile_id, 'pretplata_zahtev', '1' );
	do_action( 'smena_pretplata_zahtev', $profile_id );
	smena_redirect( smena_page_url( 'pretplata' ), 'zahtev_poslat' );
}
add_action( 'admin_post_smena_pretplata', 'smena_handle_pretplata' );

/* Automatska obnova pretplate (uključi / isključi): smena_handle_auto_obnova u inc/pretplata-mesecna.php. */
