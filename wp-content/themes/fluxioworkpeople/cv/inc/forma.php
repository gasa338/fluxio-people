<?php
/**
 * CV – forma: iscrtavanje polja iz strukture (cv/polja.php) i čuvanje.
 *
 * Imena inputa: cv[kljuc], cv[kljuc][] (izbori), cv[kljuc][N][podpolje] (ponavljanje).
 * Ponavljanje (radna mesta, škole, jezici) dodaje i uklanja redove u cv/assets/cv.js.
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML jednog polja.
 *
 * @param string $ime     ime inputa (npr. "cv[grad]")
 * @param string $id      HTML id
 * @param array  $polje   definicija iz strukture
 * @param mixed  $v       trenutna vrednost
 * @param array  $podaci  svi podaci CV-a (za "ostalo")
 * @param string $kljuc   ključ polja
 */
function smena_cv_polje_html( $ime, $id, $polje, $v, $podaci = array(), $kljuc = '' ) {
	$tip      = $polje['tip'];
	$obavezno = ! empty( $polje['obavezno'] ) && 'ponavljanje' !== $tip;
	$ph       = ! empty( $polje['placeholder'] ) ? ' placeholder="' . esc_attr( $polje['placeholder'] ) . '"' : '';
	$max      = ! empty( $polje['max'] ) && in_array( $tip, array( 'text', 'textarea' ), true ) ? ' maxlength="' . (int) $polje['max'] . '"' : '';
	$html     = '<div class="smena-field' . ( 'pola' === ( isset( $polje['sirina'] ) ? $polje['sirina'] : '' ) ? '' : ' sm:col-span-2' ) . '">';

	if ( 'ponavljanje' !== $tip ) {
		$html .= '<label class="smena-label flex items-center gap-2"' . ( in_array( $tip, array( 'checkboxes' ), true ) ? '' : ' for="' . esc_attr( $id ) . '"' ) . '>' . esc_html( $polje['label'] ) . ( $obavezno ? ' *' : '' );
		if ( ! empty( $polje['profil'] ) ) {
			$html .= ' <span class="rounded-full bg-secondary px-2 py-0.5 text-[10px] font-bold text-secondary-foreground">sa profila</span>';
		}
		if ( ! empty( $polje['privatno'] ) ) {
			$html .= ' <span class="rounded-full bg-muted px-2 py-0.5 text-[10px] font-bold text-muted-foreground" title="Vide ga samo poslodavci sa pretplatom">privatno</span>';
		}
		$html .= '</label>';
	}

	switch ( $tip ) {
		case 'textarea':
			$html .= '<textarea class="smena-input" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '"' . $ph . $max . '>' . esc_textarea( (string) $v ) . '</textarea>';
			break;

		case 'select':
			$html .= '<select class="smena-input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '">';
			foreach ( smena_cv_opcije( $polje ) as $k => $label ) {
				$html .= '<option value="' . esc_attr( $k ) . '"' . selected( (string) $v, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select>';
			break;

		case 'checkboxes':
			$html .= '<div class="smena-chips">';
			foreach ( smena_cv_opcije( $polje ) as $k => $label ) {
				$html .= '<label class="smena-chip-check"><input type="checkbox" name="' . esc_attr( $ime ) . '[]" value="' . esc_attr( $k ) . '"' . checked( in_array( (string) $k, array_map( 'strval', (array) $v ), true ), true, false ) . '><span>' . esc_html( $label ) . '</span></label>';
			}
			$html .= '</div>';
			if ( ! empty( $polje['ostalo'] ) ) {
				$html .= '<input class="smena-input mt-3" name="' . esc_attr( 'cv[' . $kljuc . '_ostalo]' ) . '" maxlength="300" placeholder="Ostalo (odvoji zarezom)" value="' . esc_attr( isset( $podaci[ $kljuc . '_ostalo' ] ) ? $podaci[ $kljuc . '_ostalo' ] : '' ) . '" aria-label="' . esc_attr( $polje['label'] . ' – ostalo' ) . '">';
			}
			break;

		case 'ponavljanje':
			$redovi = (array) $v;
			$html  .= '<div class="flex flex-col gap-4" data-cv-ponavljanje="' . esc_attr( $kljuc ) . '" data-max="' . (int) ( isset( $polje['max'] ) ? $polje['max'] : 20 ) . '">';
			$html  .= '<div class="flex flex-col gap-4" data-cv-redovi>';
			foreach ( $redovi as $i => $red ) {
				$html .= smena_cv_red_html( $kljuc, $polje, $i, (array) $red );
			}
			$html .= '</div>';
			$html .= '<template data-cv-sablon>' . smena_cv_red_html( $kljuc, $polje, '__N__', array() ) . '</template>';
			$html .= '<button type="button" class="smena-btn-outline smena-btn-sm w-auto self-start" data-cv-dodaj>+ Dodaj: ' . esc_html( mb_strtolower( $polje['label'] ) ) . '</button>';
			$html .= '</div>';
			break;

		default:
			$tipovi = array( 'email' => 'email', 'tel' => 'tel', 'url' => 'url', 'date' => 'date', 'month' => 'month', 'number' => 'number' );
			$extra  = 'number' === $tip ? ' min="0" max="60" step="0.5" inputmode="decimal"' : '';
			$extra .= 'date' === $tip ? ' max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"' : '';
			$html  .= '<input class="smena-input" type="' . esc_attr( isset( $tipovi[ $tip ] ) ? $tipovi[ $tip ] : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $ime ) . '" value="' . esc_attr( (string) $v ) . '"' . ( $obavezno ? ' required' : '' ) . $ph . $max . $extra . '>';
	}

	if ( ! empty( $polje['pomoc'] ) ) {
		$html .= '<p class="smena-help">' . esc_html( $polje['pomoc'] ) . '</p>';
	}
	return $html . '</div>';
}

/**
 * Jedan red ponavljanja (npr. jedno radno mesto).
 */
function smena_cv_red_html( $kljuc, $polje, $i, $red ) {
	$html = '<div role="group" aria-label="' . esc_attr( $polje['label'] ) . '" class="grid gap-4 rounded-2xl border border-border bg-background p-4 sm:grid-cols-2 sm:p-5" data-cv-red>';
	$html .= '<div class="flex items-center justify-between sm:col-span-2"><p class="text-sm font-bold text-primary">' . esc_html( $polje['label'] ) . '</p>'
		. '<button type="button" class="smena-link text-warning-foreground" data-cv-ukloni>Ukloni</button></div>';
	foreach ( $polje['polja'] as $k => $p ) {
		$html .= smena_cv_polje_html( 'cv[' . $kljuc . '][' . $i . '][' . $k . ']', 'cv-' . $kljuc . '-' . $i . '-' . $k, $p, isset( $red[ $k ] ) ? $red[ $k ] : '' );
	}
	return $html . '</div>';
}

/**
 * Koraci forme: jedna sekcija strukture = jedan korak, na kraju "preuzmi" (PDF).
 * Vraća [ kljuc => naslov bez broja ].
 */
function smena_cv_koraci() {
	$koraci = array();
	foreach ( smena_cv_struktura() as $k => $sekcija ) {
		$koraci[ $k ] = isset( $sekcija['korak'] ) ? $sekcija['korak'] : preg_replace( '/^\d+\.\s*/', '', $sekcija['naslov'] );
	}
	$koraci['preuzmi'] = 'Preuzmi PDF';
	return $koraci;
}

/**
 * Trenutni korak iz adrese (?korak=rad), podrazumevano prvi.
 */
function smena_cv_trenutni_korak() {
	$koraci = smena_cv_koraci();
	$korak  = isset( $_GET['korak'] ) ? sanitize_key( wp_unslash( $_GET['korak'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return isset( $koraci[ $korak ] ) ? $korak : (string) array_key_first( $koraci );
}

/**
 * Obrada forme "Moj CV". Svaki prelazak na drugi korak (Dalje / Nazad / klik na korak) čuva ceo CV.
 */
function smena_handle_cv() {
	list( $profil, $role ) = smena_form_guard( 'smena_cv' );
	if ( 'radnik' !== $role ) {
		smena_redirect( smena_page_url( 'profil' ), 'nema_pristup' );
	}
	$ulaz = isset( $_POST['cv'] ) && is_array( $_POST['cv'] ) ? wp_unslash( $_POST['cv'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification -- čisti se u smena_cv_ocisti, nonce u smena_form_guard.
	smena_cv_sacuvaj( $profil, $ulaz );

	$koraci = smena_cv_koraci();
	$korak  = isset( $_POST['korak'] ) ? sanitize_key( wp_unslash( $_POST['korak'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$bio    = isset( $_POST['bio'] ) ? sanitize_key( wp_unslash( $_POST['bio'] ) ) : '';     // phpcs:ignore WordPress.Security.NonceVerification
	$korak  = isset( $koraci[ $korak ] ) ? $korak : (string) array_key_first( $koraci );
	// Poruka "sačuvano" samo kad korisnik ostaje na istom koraku (dugme Sačuvaj); pri prelasku se čuva tiho.
	smena_redirect( smena_page_url( 'cv', array( 'korak' => $korak ) ), $korak === $bio ? 'cv_sacuvan' : '' );
}
add_action( 'admin_post_smena_cv', 'smena_handle_cv' );
