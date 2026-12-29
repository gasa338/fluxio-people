<?php
/**
 * Administracija: Tezgarenje → Imejlovi (po uzoru na WooCommerce → Podešavanja → Imejlovi).
 *
 *  - tab "Imejlovi":     svi imejlovi aplikacije (status, primalac, kada se šalje, broj poslatih) + WooCommerce imejlovi
 *  - izmena imejla:      uključen/isključen, naslov, zaglavlje, tekst sa oznakama, pregled, probno slanje
 *  - tab "Poslato":      dnevnik poslednjih poslatih imejlova
 *  - tab "Podešavanja":  format (HTML u brend bojama / običan tekst), pošiljalac, podnožje
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'smena-promo', 'Imejlovi', 'Imejlovi', 'manage_options', 'smena-mejlovi', 'smena_mejl_admin' );
	},
	20
);

/**
 * Adresa stranice u administraciji.
 */
function smena_mejl_admin_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'smena-mejlovi' ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Stranica.
 */
function smena_mejl_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification -- samo prikaz.
	$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'lista';
	$tip = isset( $_GET['tip'] ) ? sanitize_key( $_GET['tip'] ) : '';
	$msg = isset( $_GET['poruka'] ) ? sanitize_key( $_GET['poruka'] ) : '';
	// phpcs:enable
	$poruke = array(
		'sacuvano'  => 'Sačuvano.',
		'vraceno'   => 'Vraćen je podrazumevani tekst.',
		'probni'    => 'Probni imejl je poslat na ' . get_option( 'admin_email' ) . '.',
		'probni_ne' => 'Probni imejl nije poslat – proveri SMTP dodatak (mejlovi/README.md).',
		'obrisano'  => 'Dnevnik je obrisan.',
	);
	echo '<div class="wrap"><h1>Imejlovi</h1>';
	if ( isset( $poruke[ $msg ] ) ) {
		echo '<div class="notice ' . ( 'probni_ne' === $msg ? 'notice-error' : 'notice-success' ) . ' is-dismissible"><p>' . esc_html( $poruke[ $msg ] ) . '</p></div>';
	}
	$tipovi = smena_mejl_tipovi();
	if ( $tip && isset( $tipovi[ $tip ] ) ) {
		smena_mejl_admin_izmena( $tip, $tipovi[ $tip ] );
		echo '</div>';
		return;
	}
	echo '<nav class="nav-tab-wrapper" style="margin-bottom:16px">';
	foreach ( array( 'lista' => 'Imejlovi', 'dnevnik' => 'Poslato' ) as $k => $n ) { // Slanje i pošiljaoca podešava SMTP dodatak (mejlovi/README.md).
		echo '<a href="' . esc_url( smena_mejl_admin_url( array( 'tab' => $k ) ) ) . '" class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html( $n ) . '</a>';
	}
	echo '</nav>';
	if ( 'dnevnik' === $tab ) {
		smena_mejl_admin_dnevnik();
	} else {
		smena_mejl_admin_lista( $tipovi );
	}
	echo '</div>';
}

/**
 * Lista svih imejlova.
 */
function smena_mejl_admin_lista( $tipovi ) {
	$brojevi = smena_mejl_dnevnik_brojevi();
	echo '<p>Svi imejlovi koje aplikacija šalje. Klikni na naziv da promeniš naslov i tekst, isključiš imejl, vidiš pregled ili pošalješ probni.</p>';
	echo '<table class="widefat striped"><thead><tr><th style="width:70px">Status</th><th>Imejl</th><th>Grupa</th><th>Primalac</th><th>Kada se šalje</th><th style="width:90px">Poslato*</th><th style="width:150px"></th></tr></thead><tbody>';
	foreach ( $tipovi as $k => $t ) {
		$p = smena_mejl_tip_podesavanja( $k );
		echo '<tr>';
		echo '<td>' . ( $p['ukljucen'] ? '<span style="color:#16794a;font-weight:700">● uključen</span>' : '<span style="color:#d65b3e;font-weight:700">○ isključen</span>' ) . '</td>';
		echo '<td><a href="' . esc_url( smena_mejl_admin_url( array( 'tip' => $k ) ) ) . '"><strong>' . esc_html( $t['naziv'] ) . '</strong></a>' . ( $p['naslov'] || $p['tekst'] || $p['zaglavlje'] ? ' <span class="description">(izmenjen)</span>' : '' ) . '<br><span class="description">' . esc_html( $t['opis'] ) . '</span></td>';
		echo '<td>' . esc_html( $t['grupa'] ) . '</td><td>' . esc_html( $t['primalac'] ) . '</td><td>' . esc_html( $t['kada'] ) . '</td>';
		echo '<td>' . (int) ( isset( $brojevi[ $k ] ) ? $brojevi[ $k ] : 0 ) . '</td>';
		echo '<td><a class="button" href="' . esc_url( smena_mejl_admin_url( array( 'tip' => $k ) ) ) . '">Uredi</a> <a class="button" target="_blank" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smena_mejl_pregled&tip=' . $k ), 'smena_mejl_pregled' ) ) . '">Pregled</a></td>';
		echo '</tr>';
	}
	echo '</tbody></table><p class="description">* broj poslatih među poslednjih ' . (int) apply_filters( 'smena_mejl_dnevnik_broj', 300 ) . ' imejlova u dnevniku (tab „Poslato“).</p>';

	// WooCommerce imejlovi (nalog, lozinka, porudžbine).
	if ( function_exists( 'WC' ) && WC()->mailer() ) {
		echo '<h2 style="margin-top:32px">WooCommerce imejlovi</h2><p>Nalog, lozinka i porudžbine (pretplata, oznaka, CV) šalje WooCommerce. Uređuju se u WooCommerce podešavanjima.</p>';
		echo '<table class="widefat striped"><thead><tr><th style="width:70px">Status</th><th>Imejl</th><th>Primalac</th><th style="width:150px"></th></tr></thead><tbody>';
		foreach ( WC()->mailer()->get_emails() as $email ) {
			$ukljucen = $email->is_enabled() || ( method_exists( $email, 'is_manual' ) && $email->is_manual() );
			echo '<tr><td>' . ( $ukljucen ? '<span style="color:#16794a;font-weight:700">● uključen</span>' : '<span style="color:#d65b3e;font-weight:700">○ isključen</span>' ) . '</td>';
			echo '<td><strong>' . esc_html( $email->get_title() ) . '</strong><br><span class="description">' . esc_html( wp_strip_all_tags( $email->get_description() ) ) . '</span></td>';
			echo '<td>' . esc_html( $email->is_customer_email() ? 'Kupac (radnik ili lokal)' : (string) $email->get_recipient() ) . '</td>';
			echo '<td><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email&section=' . strtolower( get_class( $email ) ) ) ) . '">Uredi u WooCommerce-u</a></td></tr>';
		}
		echo '</tbody></table>';
	}
}

/**
 * Izmena jednog imejla.
 */
function smena_mejl_admin_izmena( $kljuc, $t ) {
	$p      = smena_mejl_tip_podesavanja( $kljuc );
	$zamene = array_merge( smena_mejl_opste_zamene(), $t['zamene'] );
	echo '<p><a href="' . esc_url( smena_mejl_admin_url() ) . '">← Svi imejlovi</a></p>';
	echo '<h2>' . esc_html( $t['naziv'] ) . '</h2><p>' . esc_html( $t['opis'] ) . '<br><strong>Primalac:</strong> ' . esc_html( $t['primalac'] ) . ' · <strong>Kada:</strong> ' . esc_html( $t['kada'] ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'smena_mejl_sacuvaj' );
	echo '<input type="hidden" name="action" value="smena_mejl_sacuvaj"><input type="hidden" name="tip" value="' . esc_attr( $kljuc ) . '">';
	echo '<table class="form-table" role="presentation">';
	echo '<tr><th scope="row">Uključen</th><td><label><input type="checkbox" name="ukljucen" value="1"' . checked( $p['ukljucen'], 1, false ) . '> Šalji ovaj imejl</label></td></tr>';
	echo '<tr><th scope="row"><label for="m-naslov">Naslov (predmet)</label></th><td><input class="large-text" id="m-naslov" name="naslov" value="' . esc_attr( $p['naslov'] ) . '" placeholder="{naslov}"><p class="description">Prazno = naslov koji napravi aplikacija ({naslov}), npr. „' . esc_html( $t['primer'][0] ) . '“.</p></td></tr>';
	echo '<tr><th scope="row"><label for="m-zaglavlje">Zaglavlje u imejlu</label></th><td><input class="large-text" id="m-zaglavlje" name="zaglavlje" value="' . esc_attr( $p['zaglavlje'] ) . '" placeholder="{naslov}"><p class="description">Veliki naslov u samom imejlu (HTML format). Prazno = isto kao naslov.</p></td></tr>';
	echo '<tr><th scope="row"><label for="m-tekst">Tekst</label></th><td><textarea class="large-text" rows="9" id="m-tekst" name="tekst" placeholder="{sadrzaj}">' . esc_textarea( $p['tekst'] ) . '</textarea><p class="description">Prazno = tekst koji napravi aplikacija ({sadrzaj}). Primer sopstvenog teksta: „Zdravo {ime},&#10;&#10;{sadrzaj}&#10;&#10;Tim {sajt}“. Linkovi postaju klikabilni.</p></td></tr>';
	echo '<tr><th scope="row">Oznake</th><td><ul style="margin:0">';
	foreach ( $zamene as $z => $opis ) {
		echo '<li><code>' . esc_html( $z ) . '</code> – ' . esc_html( $opis ) . '</li>';
	}
	echo '</ul></td></tr></table>';
	submit_button( 'Sačuvaj', 'primary', 'submit', false );
	echo ' <a class="button" target="_blank" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smena_mejl_pregled&tip=' . $kljuc ), 'smena_mejl_pregled' ) ) . '">Pregled</a>';
	echo ' <button class="button" name="probni" value="1">Sačuvaj i pošalji probni na ' . esc_html( get_option( 'admin_email' ) ) . '</button>';
	echo ' <button class="button-link" style="color:#b32d2e;margin-left:12px" name="vrati" value="1" onclick="return confirm(\'Vratiti podrazumevani naslov i tekst?\')">Vrati podrazumevano</button>';
	echo '</form>';
}

/**
 * Dnevnik poslatih.
 */
function smena_mejl_admin_dnevnik() {
	$tipovi = smena_mejl_tipovi();
	$d      = smena_mejl_dnevnik();
	echo '<p>Poslednjih ' . count( $d ) . ' imejlova aplikacije (najnoviji prvi). Čuva se najviše ' . (int) apply_filters( 'smena_mejl_dnevnik_broj', 300 ) . '. WooCommerce imejlovi se ne beleže ovde.</p>';
	if ( ! $d ) {
		echo '<p><em>Još nema poslatih imejlova.</em></p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th style="width:150px">Vreme</th><th>Imejl</th><th>Primalac</th><th>Naslov</th><th style="width:90px">Status</th></tr></thead><tbody>';
	foreach ( $d as $r ) {
		$boja = 'poslat' === $r['status'] ? '#16794a' : ( 'isključen' === $r['status'] ? '#5a6280' : ( 'predat serveru' === $r['status'] ? '#b26b00' : '#d65b3e' ) );
		echo '<tr><td>' . esc_html( mysql2date( smena_format_datuma() . ' ' . get_option( 'time_format' ), $r['vreme'] ) ) . '</td><td>' . esc_html( isset( $tipovi[ $r['tip'] ] ) ? $tipovi[ $r['tip'] ]['naziv'] : $r['tip'] ) . '</td><td>' . esc_html( $r['za'] ) . '</td><td>' . esc_html( $r['naslov'] ) . '</td><td style="color:' . esc_attr( $boja ) . ';font-weight:700">' . esc_html( $r['status'] ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px" onsubmit="return confirm(\'Obrisati dnevnik?\')">';
	wp_nonce_field( 'smena_mejl_dnevnik_obrisi' );
	echo '<input type="hidden" name="action" value="smena_mejl_dnevnik_obrisi"><button class="button">Obriši dnevnik</button></form>';
}

/* -------------------------------------------------------------------------
 * Obrada formi
 * ---------------------------------------------------------------------- */

add_action(
	'admin_post_smena_mejl_sacuvaj',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_mejl_sacuvaj' );
		$tip = isset( $_POST['tip'] ) ? sanitize_key( $_POST['tip'] ) : '';
		if ( ! isset( smena_mejl_tipovi()[ $tip ] ) ) {
			wp_die( 'Nepoznat imejl.' );
		}
		$sve = get_option( 'smena_mejlovi', array() );
		if ( ! empty( $_POST['vrati'] ) ) {
			$sve[ $tip ] = array( 'ukljucen' => 1 );
			$poruka      = 'vraceno';
		} else {
			$sve[ $tip ] = array(
				'ukljucen'  => empty( $_POST['ukljucen'] ) ? 0 : 1,
				'naslov'    => isset( $_POST['naslov'] ) ? sanitize_text_field( wp_unslash( $_POST['naslov'] ) ) : '',
				'zaglavlje' => isset( $_POST['zaglavlje'] ) ? sanitize_text_field( wp_unslash( $_POST['zaglavlje'] ) ) : '',
				'tekst'     => isset( $_POST['tekst'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tekst'] ) ) : '',
			);
			$poruka      = 'sacuvano';
		}
		update_option( 'smena_mejlovi', $sve, false );
		if ( ! empty( $_POST['probni'] ) ) {
			$poruka = smena_mejl_probni( $tip ) ? 'probni' : 'probni_ne';
		}
		wp_safe_redirect( smena_mejl_admin_url( array( 'tip' => $tip, 'poruka' => $poruka ) ) );
		exit;
	}
);

/**
 * Probni imejl na adresu administratora (sa primerom sadržaja).
 */
function smena_mejl_probni( $tip ) {
	$t = smena_mejl_tipovi()[ $tip ];
	$p = smena_mejl_tip_podesavanja( $tip );
	if ( ! $p['ukljucen'] ) {
		// Probni se šalje i kad je imejl isključen – privremeno ga uključimo samo za ovo slanje.
		add_filter( 'option_smena_mejlovi', $f = fn( $v ) => array_merge( (array) $v, array( $tip => array_merge( $p, array( 'ukljucen' => 1 ) ) ) ) );
	}
	$ok = smena_email( $tip, get_option( 'admin_email' ), '[PROBA] ' . $t['primer'][0], $t['primer'][1], array( 'zamene' => smena_mejl_primer_zamene( $tip ) ) );
	if ( isset( $f ) ) {
		remove_filter( 'option_smena_mejlovi', $f );
	}
	return $ok;
}

/**
 * Primer vrednosti za posebne oznake (pregled i probni imejl).
 */
function smena_mejl_primer_zamene( $tip ) {
	$out = array();
	foreach ( array_keys( smena_mejl_tipovi()[ $tip ]['zamene'] ) as $z ) {
		$out[ $z ] = array(
			'{od}'    => 'Bistro na uglu',
			'{smena}' => 'Konobar za vikend',
			'{lokal}' => 'Bistro na uglu',
			'{oglas}' => 'Konobar za vikend',
		)[ $z ] ?? $z;
	}
	return $out;
}

/**
 * Pregled imejla u pregledaču (HTML kakav stiže primaocu, sa primerom sadržaja).
 */
add_action(
	'admin_post_smena_mejl_pregled',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_mejl_pregled' );
		$tip    = isset( $_GET['tip'] ) ? sanitize_key( $_GET['tip'] ) : '';
		$tipovi = smena_mejl_tipovi();
		if ( ! isset( $tipovi[ $tip ] ) ) {
			wp_die( 'Nepoznat imejl.' );
		}
		$t      = $tipovi[ $tip ];
		$p      = smena_mejl_tip_podesavanja( $tip );
		$zamene = array_merge(
			array(
				'{naslov}'  => $t['primer'][0],
				'{sadrzaj}' => $t['primer'][1],
				'{ime}'     => 'Milica Petrović',
				'{sajt}'    => SMENA_NAZIV,
				'{url}'     => home_url( '/' ),
			),
			smena_mejl_primer_zamene( $tip )
		);
		$predmet   = strtr( '' !== trim( $p['naslov'] ) ? $p['naslov'] : '{naslov}', $zamene );
		$zaglavlje = strtr( '' !== trim( $p['zaglavlje'] ) ? $p['zaglavlje'] : '{naslov}', $zamene );
		$tekst     = strtr( '' !== trim( $p['tekst'] ) ? $p['tekst'] : '{sadrzaj}', $zamene );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<div style="font:14px/1.5 system-ui,sans-serif;background:#000b50;color:#fff;padding:10px 16px"><strong>Pregled:</strong> ' . esc_html( $t['naziv'] ) . ' · <strong>Predmet:</strong> ' . esc_html( $predmet ) . ( $p['ukljucen'] ? '' : ' · <span style="color:#ffc729">isključen</span>' ) . '</div>';
		if ( 'html' === smena_mejl_podesavanja()['format'] ) {
			echo smena_mejl_html( $zaglavlje, $tekst ); // phpcs:ignore WordPress.Security.EscapeOutput -- šablon sam escape-uje sadržaj.
		} else {
			echo '<pre style="white-space:pre-wrap;font:15px/1.6 monospace;padding:24px">' . esc_html( $tekst . "\n\n—\n" . smena_mejl_podesavanja()['podnozje'] ) . '</pre>';
		}
		exit;
	}
);

add_action(
	'admin_post_smena_mejl_dnevnik_obrisi',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_mejl_dnevnik_obrisi' );
		delete_option( 'smena_mejl_dnevnik' );
		wp_safe_redirect( smena_mejl_admin_url( array( 'tab' => 'dnevnik', 'poruka' => 'obrisano' ) ) );
		exit;
	}
);
