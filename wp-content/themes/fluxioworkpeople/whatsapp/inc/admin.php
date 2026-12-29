<?php
/**
 * Administracija: Tezgarenje → WhatsApp (podešavanje Meta WhatsApp Cloud API-ja, probna poruka, dnevnik).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'smena-promo', 'WhatsApp obaveštenja', 'WhatsApp', 'manage_options', 'smena-whatsapp', 'smena_wa_admin' );
	},
	21
);

function smena_wa_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$p   = smena_wa_podesavanja();
	$msg = isset( $_GET['poruka'] ) ? sanitize_text_field( wp_unslash( $_GET['poruka'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<div class="wrap"><h1>WhatsApp obaveštenja</h1>';
	if ( 'sacuvano' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>Sačuvano.</p></div>';
	} elseif ( 'probna' === $msg ) {
		echo '<div class="notice notice-success is-dismissible"><p>Probna poruka je poslata. Proveri WhatsApp na tom broju.</p></div>';
	} elseif ( $msg ) {
		echo '<div class="notice notice-error is-dismissible"><p>Probna poruka nije poslata: ' . esc_html( $msg ) . '</p></div>';
	}

	echo '<p>Kad korisnik dobije poruku u četu, a nije u aplikaciji, osim imejla dobija i <strong>WhatsApp obaveštenje</strong> – ako ga je uključio u svom profilu („Obaveštenja o novim porukama i na WhatsApp“). Ista pravila kao za imejl: najviše jedno obaveštenje u 15 minuta po razgovoru.</p>';
	echo '<p>Status: ' . ( smena_wa_aktivan() ? '<strong style="color:#16794a">● uključeno i podešeno</strong>' : '<strong style="color:#d65b3e">○ isključeno ili nije podešeno</strong>' ) . ' · Korisnika sa uključenim WhatsApp obaveštenjima: <strong>' . (int) smena_wa_broj_korisnika() . '</strong></p>';

	echo '<details style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px 16px;margin:16px 0;max-width:900px"><summary style="cursor:pointer;font-weight:600">Kako se podešava (jednom, u Meta Business-u)</summary><ol style="margin-top:12px">'
		. '<li>Na <a href="https://business.facebook.com/" target="_blank" rel="noopener">business.facebook.com</a> napravi ili otvori poslovni nalog firme i potvrdi firmu (Business verification).</li>'
		. '<li>Na <a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">developers.facebook.com</a> napravi aplikaciju tipa „Business“ i dodaj proizvod <strong>WhatsApp</strong>.</li>'
		. '<li>Dodaj broj telefona sa kog se šalju obaveštenja (broj ne sme biti aktivan u običnoj WhatsApp aplikaciji) i prepiši <strong>Phone number ID</strong>.</li>'
		. '<li>Napravi trajni pristupni ključ: Business podešavanja → System users → novi korisnik → Generate token sa dozvolama <code>whatsapp_business_messaging</code> i <code>whatsapp_business_management</code>.</li>'
		. '<li>U WhatsApp Manager-u napravi šablon poruke: ime <code>nova_poruka</code>, kategorija <strong>Utility</strong>, jezik <strong>Serbian (sr)</strong>, tekst:<br><code>Imaš novu poruku na Tezgarenju od {{1}}. Odgovori ovde: {{2}}</code><br>Sačekaj odobrenje (obično nekoliko minuta do 24 h).</li>'
		. '<li>Unesi podatke ispod, uključi slanje i pošalji probnu poruku na svoj broj.</li>'
		. '</ol><p><strong>Cena:</strong> Meta naplaćuje poslovne (šablonske) poruke po poruci, po svom cenovniku za zemlju primaoca; plaća se karticom u Meta Business-u.</p></details>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'smena_wa_sacuvaj' );
	echo '<input type="hidden" name="action" value="smena_wa_sacuvaj"><table class="form-table" role="presentation">';
	echo '<tr><th scope="row">Slanje</th><td><label><input type="checkbox" name="ukljuceno" value="1"' . checked( $p['ukljuceno'], 1, false ) . '> Uključi WhatsApp obaveštenja</label></td></tr>';
	echo '<tr><th scope="row"><label for="wa-id">Phone number ID</label></th><td><input class="regular-text" id="wa-id" name="phone_number_id" value="' . esc_attr( $p['phone_number_id'] ) . '" placeholder="npr. 123456789012345"></td></tr>';
	echo '<tr><th scope="row"><label for="wa-token">Pristupni ključ (token)</label></th><td><input class="large-text" type="password" id="wa-token" name="token" value="" autocomplete="off" placeholder="' . esc_attr( $p['token'] ? 'sačuvan (••••' . substr( $p['token'], -4 ) . ') – ostavi prazno da ostane isti' : 'EAAG…' ) . '"><p class="description">Čuva se u bazi i ne prikazuje se ponovo.</p></td></tr>';
	echo '<tr><th scope="row"><label for="wa-sablon">Ime šablona</label></th><td><input class="regular-text" id="wa-sablon" name="sablon" value="' . esc_attr( $p['sablon'] ) . '"><p class="description">Šablon sa dva parametra: {{1}} ko je poslao poruku, {{2}} link na razgovor.</p></td></tr>';
	echo '<tr><th scope="row"><label for="wa-jezik">Jezik šablona</label></th><td><input class="small-text" id="wa-jezik" name="jezik" value="' . esc_attr( $p['jezik'] ) . '"> <span class="description">sr = srpski</span></td></tr>';
	echo '<tr><th scope="row"><label for="wa-api">Verzija Graph API-ja</label></th><td><input class="small-text" id="wa-api" name="api" value="' . esc_attr( $p['api'] ) . '"></td></tr>';
	echo '</table>';
	submit_button( 'Sačuvaj' );
	echo '</form>';

	echo '<h2>Probna poruka</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'smena_wa_probna' );
	echo '<input type="hidden" name="action" value="smena_wa_probna"><input class="regular-text" name="broj" placeholder="064 123 4567" required> <button class="button">Pošalji probnu</button><p class="description">Šalje šablon sa primerom: „Bistro na uglu“ i link na poruke. Radi i dok je slanje isključeno (ako su podaci uneti).</p></form>';

	$d = smena_wa_dnevnik();
	echo '<h2>Poslato (poslednjih ' . count( $d ) . ')</h2>';
	if ( $d ) {
		echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th style="width:150px">Vreme</th><th style="width:140px">Broj</th><th>Šta</th><th>Status</th></tr></thead><tbody>';
		foreach ( $d as $r ) {
			echo '<tr><td>' . esc_html( mysql2date( smena_format_datuma() . ' ' . get_option( 'time_format' ), $r['vreme'] ) ) . '</td><td>' . esc_html( $r['broj'] ) . '</td><td>' . esc_html( $r['opis'] ) . '</td><td style="font-weight:600;color:' . ( 'poslato' === $r['status'] ? '#16794a' : '#d65b3e' ) . '">' . esc_html( $r['status'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	} else {
		echo '<p><em>Još nema poslatih WhatsApp poruka.</em></p>';
	}
	echo '</div>';
}

/**
 * Broj profila sa uključenim WhatsApp obaveštenjima.
 */
function smena_wa_broj_korisnika() {
	$n = 0;
	foreach ( array( 'radnik', 'poslodavac' ) as $tip ) {
		$n += count( smena_upit_ids( array( 'post_type' => $tip, 'post_status' => 'publish', 'meta' => array( array( 'key' => 'whatsapp', 'value' => '1' ) ) ) ) );
	}
	return $n;
}

add_action(
	'admin_post_smena_wa_sacuvaj',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_wa_sacuvaj' );
		$staro = smena_wa_podesavanja();
		$token = isset( $_POST['token'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) : '';
		update_option(
			'smena_whatsapp',
			array(
				'ukljuceno'       => empty( $_POST['ukljuceno'] ) ? 0 : 1,
				'phone_number_id' => isset( $_POST['phone_number_id'] ) ? preg_replace( '/\D+/', '', wp_unslash( $_POST['phone_number_id'] ) ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'token'           => '' !== $token ? $token : $staro['token'],
				'sablon'          => isset( $_POST['sablon'] ) ? sanitize_key( wp_unslash( $_POST['sablon'] ) ) : 'nova_poruka',
				'jezik'           => isset( $_POST['jezik'] ) ? preg_replace( '/[^A-Za-z_]/', '', wp_unslash( $_POST['jezik'] ) ) : 'sr', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'api'             => isset( $_POST['api'] ) ? preg_replace( '/[^v0-9.]/', '', wp_unslash( $_POST['api'] ) ) : 'v21.0', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			),
			false
		);
		wp_safe_redirect( add_query_arg( array( 'page' => 'smena-whatsapp', 'poruka' => 'sacuvano' ), admin_url( 'admin.php' ) ) );
		exit;
	}
);

add_action(
	'admin_post_smena_wa_probna',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_wa_probna' );
		$p = smena_wa_podesavanja();
		if ( ! $p['phone_number_id'] || ! $p['token'] ) {
			$ok = new WP_Error( 'nema', 'Prvo unesi Phone number ID i pristupni ključ.' );
		} else {
			$ok = smena_wa_posalji( isset( $_POST['broj'] ) ? sanitize_text_field( wp_unslash( $_POST['broj'] ) ) : '', array( 'Bistro na uglu', smena_page_url( 'poruke' ) ), 'Probna poruka' );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'smena-whatsapp', 'poruka' => is_wp_error( $ok ) ? rawurlencode( $ok->get_error_message() ) : 'probna' ), admin_url( 'admin.php' ) ) );
		exit;
	}
);
