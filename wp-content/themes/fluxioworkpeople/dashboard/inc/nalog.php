<?php
/**
 * Nalog: promena imejla i lozinke, brisanje naloga.
 *
 * Brisanje naloga:
 *  - profil ostaje kao "Obrisan nalog" (nacrt, bez kontakta, fotografije i CV-a), da prijave,
 *    dogovori i ocene drugih korisnika ne izgube smisao;
 *  - WordPress korisnik se briše (njegovi oglasi/objave se prebacuju na administratora, ne brišu se);
 *  - brišu se sačuvano, obaveštenja i CV.
 *
 * Deo modula dashboard/ (vidi dashboard/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Promena imejla i/ili lozinke (uvek uz trenutnu lozinku).
 */
function smena_handle_podesavanja() {
	smena_form_guard( 'smena_podesavanja' );
	$user  = wp_get_current_user();
	$nazad = smena_page_url( 'podesavanja' );
	// phpcs:disable WordPress.Security.NonceVerification -- nonce u smena_form_guard.
	$trenutna = isset( $_POST['trenutna'] ) ? (string) wp_unslash( $_POST['trenutna'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- lozinka se ne menja.
	if ( ! wp_check_password( $trenutna, $user->user_pass, $user->ID ) ) {
		smena_redirect( $nazad, 'nalog_lozinka_pogresna' );
	}
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$nova  = isset( $_POST['nova'] ) ? (string) wp_unslash( $_POST['nova'] ) : '';  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$nova2 = isset( $_POST['nova2'] ) ? (string) wp_unslash( $_POST['nova2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// phpcs:enable
	$izmene = array( 'ID' => $user->ID );

	if ( $email && $email !== $user->user_email ) {
		if ( ! is_email( $email ) ) {
			smena_redirect( $nazad, 'nalog_email_los' );
		}
		if ( email_exists( $email ) ) {
			smena_redirect( $nazad, 'email_postoji' );
		}
		$izmene['user_email'] = $email;
	}
	if ( '' !== $nova ) {
		if ( strlen( $nova ) < 8 || $nova !== $nova2 ) {
			smena_redirect( $nazad, 'nalog_lozinka_slaba' );
		}
		$izmene['user_pass'] = $nova;
	}
	if ( count( $izmene ) < 2 ) {
		smena_redirect( $nazad, 'nalog_bez_izmena' );
	}
	$rez = wp_update_user( $izmene );
	if ( is_wp_error( $rez ) ) {
		smena_redirect( $nazad, 'greska' );
	}
	if ( isset( $izmene['user_pass'] ) ) {
		// Nova lozinka odjavljuje ostale uređaje; ovaj ostaje prijavljen.
		wp_set_auth_cookie( $user->ID, false );
	}
	smena_istorija_dodaj( smena_current_profile_id(), 'nalog', isset( $izmene['user_pass'] ) ? 'Promenjena lozinka' . ( isset( $izmene['user_email'] ) ? ' i imejl' : '' ) : 'Promenjen imejl naloga' );
	smena_redirect( $nazad, 'nalog_sacuvan' );
}
add_action( 'admin_post_smena_podesavanja', 'smena_handle_podesavanja' );

/**
 * Brisanje naloga.
 */
function smena_handle_obrisi_nalog() {
	list( $profil ) = smena_form_guard( 'smena_obrisi_nalog' );
	$user  = wp_get_current_user();
	$nazad = smena_page_url( 'obrisi-nalog' );
	// phpcs:disable WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- nonce u smena_form_guard; lozinka se ne menja.
	$lozinka = isset( $_POST['lozinka'] ) ? (string) wp_unslash( $_POST['lozinka'] ) : '';
	$potvrda = isset( $_POST['potvrda'] ) ? mb_strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['potvrda'] ) ) ) ) : '';
	// phpcs:enable
	if ( user_can( $user, 'manage_options' ) ) {
		smena_redirect( $nazad, 'nema_pristup' ); // Administrator se ne briše odavde.
	}
	if ( 'OBRIŠI' !== $potvrda && 'OBRISI' !== $potvrda ) {
		smena_redirect( $nazad, 'nalog_potvrda' );
	}
	if ( ! wp_check_password( $lozinka, $user->user_pass, $user->ID ) ) {
		smena_redirect( $nazad, 'nalog_lozinka_pogresna' );
	}

	smena_nalog_obrisi( $user->ID, $profil );
	wp_logout();
	smena_redirect( home_url( '/' ), 'nalog_obrisan' );
}
add_action( 'admin_post_smena_obrisi_nalog', 'smena_handle_obrisi_nalog' );

/**
 * Obriši nalog i anonimizuj profil (koristi se i iz testova, nikad za administratora).
 */
function smena_nalog_obrisi( $user_id, $profil_id ) {
	global $wpdb;
	if ( user_can( $user_id, 'manage_options' ) ) {
		return false;
	}
	if ( $profil_id ) {
		wp_update_post( array( 'ID' => $profil_id, 'post_title' => 'Obrisan nalog', 'post_status' => 'draft', 'post_content' => '' ) );
		delete_post_thumbnail( $profil_id );
		foreach ( array( 'telefon', 'email', 'adresa', 'dnevnica', 'dnevnica_do', 'dnevnice', 'vestine', 'jezici', 'opis' ) as $kljuc ) {
			smena_update_meta( $profil_id, $kljuc, '' );
		}
		if ( function_exists( 'smena_cv_tabela' ) ) {
			$wpdb->delete( smena_cv_tabela(), array( 'radnik_id' => (int) $profil_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_cache_delete( (int) $profil_id, 'smena_cv' );
		}
		smena_istorija_dodaj( $profil_id, 'nalog', 'Nalog obrisan na zahtev korisnika' );
	}
	$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	require_once ABSPATH . 'wp-admin/includes/user.php';
	return wp_delete_user( $user_id, $admin ? (int) $admin[0] : null ); // Objave se prebacuju administratoru, ne brišu se.
}

add_filter(
	'smena_messages',
	function ( $p ) {
		$p['nalog_sacuvan']          = array( 'ok', 'Podešavanja su sačuvana.' );
		$p['nalog_bez_izmena']       = array( 'error', 'Nema izmena – upiši novi imejl ili novu lozinku.' );
		$p['nalog_lozinka_pogresna'] = array( 'error', 'Trenutna lozinka nije tačna.' );
		$p['nalog_lozinka_slaba']    = array( 'error', 'Nova lozinka mora imati bar 8 znakova i oba polja moraju biti ista.' );
		$p['nalog_email_los']        = array( 'error', 'Imejl adresa nije ispravna.' );
		$p['nalog_potvrda']          = array( 'error', 'Za potvrdu upiši reč OBRIŠI.' );
		$p['nalog_obrisan']          = array( 'ok', 'Nalog je obrisan. Hvala što si koristio Tezgarenje.' );
		return $p;
	}
);
