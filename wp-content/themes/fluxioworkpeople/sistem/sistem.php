<?php
/**
 * Modul STANJE SISTEMA (folder sistem/): provera servera i podešavanja + obaveštenje u administraciji.
 *
 *  - Tezgarenje → Stanje sistema: sve provere sa stanjem i uputstvom (rešava se u podešavanjima sajta ili na serveru)
 *  - obaveštenje na Kontrolnoj tabli WordPress-a i na stranicama Tezgarenja kad nešto nije u redu
 *    ("Sakrij 7 dana" – vraća se ako se pojavi NOVI problem)
 *
 * Nova provera: filter smena_sistem_provere.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Naziv aktivnog SMTP / mail dodatka ('' ako ga nema).
 */
function smena_sistem_smtp_dodatak() {
	$dodaci = array(
		'WP Mail SMTP' => defined( 'WPMS_PLUGIN_VER' ),
		'FluentSMTP'   => defined( 'FLUENTMAIL' ),
		'Post SMTP'    => defined( 'POST_SMTP_VER' ) || class_exists( 'PostmanOptions' ),
		'Easy WP SMTP' => defined( 'EASY_WP_SMTP_PLUGIN_VERSION' ),
		'Brevo'        => class_exists( 'SIB_Manager' ) || defined( 'SIB_PLUGIN_VERSION' ),
	);
	foreach ( $dodaci as $naziv => $aktivan ) {
		if ( $aktivan ) {
			return $naziv;
		}
	}
	return (string) apply_filters( 'smena_sistem_smtp_dodatak', '' );
}

/**
 * Sve provere. Svaka: [ naziv, stanje ok|upozorenje|greska, poruka, resenje, gde ('sajt'|'server'), link ].
 */
function smena_sistem_provere() {
	$p = array();

	// 1. Slanje imejlova: tema šalje preko wp_mail(), a SMTP dodatak određuje kako (mejlovi/README.md).
	$dodatak = smena_sistem_smtp_dodatak();
	$mail_f  = function_exists( 'mail' ) && ! in_array( 'mail', array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) ), true );
	$uputstvo = 'Instaliraj SMTP dodatak (npr. WP Mail SMTP, FluentSMTP ili zvanični Brevo dodatak), poveži ga sa servisom (Brevo…) i pošalji probni imejl iz dodatka. Adresa pošiljaoca na domenu sajta + SPF/DKIM u DNS-u.';
	if ( $dodatak ) {
		$p['mejl'] = array( 'Slanje imejlova', 'ok', 'Imejlove šalje dodatak ' . $dodatak . '. Probni imejl, pošiljalac i dnevnik su u podešavanjima dodatka.', '', 'sajt', admin_url( 'plugins.php' ) );
	} elseif ( ! $mail_f ) {
		$p['mejl'] = array( 'Slanje imejlova', 'greska', 'Nema SMTP dodatka, a PHP funkcija mail() je isključena na serveru – sajt ne može da šalje imejlove.', $uputstvo, 'sajt', admin_url( 'plugin-install.php?s=smtp&tab=search&type=term' ) );
	} else {
		$p['mejl'] = array( 'Slanje imejlova', 'upozorenje', 'Imejlovi idu preko PHP mail() servera – često završe u spamu ili ih hosting blokira.', $uputstvo, 'sajt', admin_url( 'plugin-install.php?s=smtp&tab=search&type=term' ) );
	}

	// 3. Zakazani poslovi (podsetnici, obaveštenja, pretplate).
	$sledeci = wp_next_scheduled( 'smena_dnevni_posao' );
	if ( $sledeci && $sledeci < time() - 3 * HOUR_IN_SECONDS ) {
		$p['cron'] = array( 'Zakazani poslovi (cron)', 'greska', 'Zakazani poslovi kasne ' . human_time_diff( $sledeci ) . ' – podsetnici i obaveštenja ne stižu na vreme.', 'Na serveru podesi pravi cron koji svakih 15 min poziva wp-cron.php, a u wp-config.php dodaj define( \'DISABLE_WP_CRON\', true );', 'server', '' );
	} elseif ( ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON ) {
		$p['cron'] = array( 'Zakazani poslovi (cron)', 'upozorenje', 'Koristi se WP-Cron, koji radi samo kad neko poseti sajt – noću podsetnici mogu da kasne.', 'Preporuka: na serveru (cPanel → Cron Jobs) svakih 15 min: wget -q -O - ' . site_url( 'wp-cron.php?doing_wp_cron' ) . ' >/dev/null, i u wp-config.php define( \'DISABLE_WP_CRON\', true );', 'server', '' );
	} else {
		$p['cron'] = array( 'Zakazani poslovi (cron)', 'ok', 'Pravi cron servera je uključen.', '', 'server', '' );
	}

	// 4. PHP.
	$p['php'] = version_compare( PHP_VERSION, '8.1', '>=' )
		? array( 'PHP verzija', 'ok', 'PHP ' . PHP_VERSION, '', 'server', '' )
		: array( 'PHP verzija', 'greska', 'PHP ' . PHP_VERSION . ' – aplikacija traži 8.1 ili noviji.', 'Na hostingu izaberi PHP 8.2 ili 8.3 (cPanel → Select PHP Version).', 'server', '' );

	// 5. mbstring.
	$p['mbstring'] = extension_loaded( 'mbstring' )
		? array( 'PHP mbstring', 'ok', 'Uključen.', '', 'server', '' )
		: array( 'PHP mbstring', 'upozorenje', 'Ekstenzija mbstring nije uključena – aplikacija radi preko zamene, ali sporije.', 'Uključi mbstring na hostingu (cPanel → Select PHP Version → Extensions).', 'server', '' );

	// 6. Spoljne veze (API imejlova, WhatsApp).
	if ( defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ) {
		$p['http'] = array( 'Spoljne veze (HTTPS)', 'upozorenje', 'WP_HTTP_BLOCK_EXTERNAL blokira spoljne veze – API slanje imejlova i WhatsApp neće raditi.', 'U wp-config.php ukloni WP_HTTP_BLOCK_EXTERNAL ili dodaj servise u WP_ACCESSIBLE_HOSTS.', 'server', '' );
	}

	// 7. HTTPS.
	$domen   = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$lokalno = (bool) preg_match( '/(\.test|\.local|localhost)$/', $domen );
	if ( ! $lokalno ) {
		$p['https'] = 0 === strpos( home_url(), 'https://' )
			? array( 'HTTPS', 'ok', 'Sajt radi preko HTTPS-a.', '', 'server', '' )
			: array( 'HTTPS', 'greska', 'Sajt nije na HTTPS-u – prijava i plaćanje nisu zaštićeni.', 'Uključi SSL sertifikat na hostingu (Let\'s Encrypt) i promeni adresu sajta na https:// u Podešavanja → Opšte.', 'server', admin_url( 'options-general.php' ) );
	}

	// 8. Pretraživači.
	if ( ! $lokalno && '0' === (string) get_option( 'blog_public' ) ) {
		$p['seo'] = array( 'Vidljivost za pretraživače', 'upozorenje', 'Uključeno je „Obeshrabri pretraživače“ – Google ne indeksira sajt.', 'Isključi u Podešavanja → Čitanje.', 'sajt', admin_url( 'options-reading.php' ) );
	}

	// 9. WooCommerce (naplata).
	if ( ! class_exists( 'WooCommerce' ) ) {
		$p['woo'] = array( 'WooCommerce', 'upozorenje', 'WooCommerce nije aktivan – plaćanje paketa radi samo kao ručni zahtev.', 'Aktiviraj dodatak WooCommerce.', 'sajt', admin_url( 'plugins.php' ) );
	}

	return apply_filters( 'smena_sistem_provere', $p );
}

/**
 * Samo problemi (upozorenja i greške).
 */
function smena_sistem_problemi() {
	return array_filter( smena_sistem_provere(), fn( $x ) => 'ok' !== $x[1] );
}

/* -------------------------------------------------------------------------
 * Obaveštenje u administraciji
 * ---------------------------------------------------------------------- */

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ekran = get_current_screen();
		$tu    = $ekran && ( 'dashboard' === $ekran->id || false !== strpos( (string) $ekran->id, 'smena-' ) || false !== strpos( (string) $ekran->id, 'tezgarenje' ) );
		if ( ! $tu || ( isset( $_GET['page'] ) && 'smena-sistem' === $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$problemi = smena_sistem_problemi();
		if ( ! $problemi ) {
			return;
		}
		$otisak  = md5( implode( '|', array_keys( $problemi ) ) . '|' . implode( '|', wp_list_pluck( $problemi, 1 ) ) );
		$skriveno = get_user_meta( get_current_user_id(), 'smena_sistem_skriveno', true );
		$ima_gresku = in_array( 'greska', wp_list_pluck( $problemi, 1 ), true );
		if ( ! $ima_gresku && is_array( $skriveno ) && $skriveno['otisak'] === $otisak && $skriveno['do'] > time() ) {
			return; // Sakriveno (greške se ne sakrivaju).
		}
		echo '<div class="notice ' . ( $ima_gresku ? 'notice-error' : 'notice-warning' ) . '"><p><strong>' . esc_html( SMENA_NAZIV ) . ' – stanje sistema:</strong> ' . ( $ima_gresku ? 'nešto ne radi.' : 'preporučene izmene.' ) . '</p><ul style="list-style:disc;margin-left:20px">';
		foreach ( $problemi as $x ) {
			echo '<li><strong>' . esc_html( $x[0] ) . '</strong> – ' . esc_html( $x[2] ) . ' <em>(' . ( 'server' === $x[4] ? 'rešava se na serveru' : 'rešava se u podešavanjima sajta' ) . ')</em>' . ( $x[5] ? ' <a href="' . esc_url( $x[5] ) . '">Reši →</a>' : '' ) . '</li>';
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=smena-sistem' ) ) . '">Stanje sistema i uputstva</a>';
		if ( ! $ima_gresku ) {
			echo ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=smena_sistem_sakrij&otisak=' . $otisak ), 'smena_sistem_sakrij' ) ) . '">Sakrij 7 dana</a>';
		}
		echo '</p></div>';
	}
);

add_action(
	'admin_post_smena_sistem_sakrij',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_sistem_sakrij' );
		update_user_meta( get_current_user_id(), 'smena_sistem_skriveno', array( 'otisak' => isset( $_GET['otisak'] ) ? sanitize_key( $_GET['otisak'] ) : '', 'do' => time() + 7 * DAY_IN_SECONDS ) );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
);

/* -------------------------------------------------------------------------
 * Stranica Tezgarenje → Stanje sistema
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		$problemi = smena_sistem_problemi();
		$broj     = count( array_filter( $problemi, fn( $x ) => 'greska' === $x[1] ) );
		add_submenu_page( 'smena-promo', 'Stanje sistema', 'Stanje sistema' . ( $broj ? ' <span class="awaiting-mod">' . (int) $broj . '</span>' : '' ), 'manage_options', 'smena-sistem', 'smena_sistem_admin' );
	},
	30
);

function smena_sistem_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$boje  = array( 'ok' => '#16794a', 'upozorenje' => '#b26b00', 'greska' => '#d63638' );
	$nazivi = array( 'ok' => '● u redu', 'upozorenje' => '▲ preporuka', 'greska' => '✕ ne radi' );
	echo '<div class="wrap"><h1>Stanje sistema</h1><p>Provera servera i podešavanja koja su potrebna da aplikacija radi kako treba. Kolona „Gde“ kaže da li se rešava u podešavanjima sajta (odmah, ovde u administraciji) ili na serveru (hosting / cPanel / wp-config.php).</p>';
	echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th style="width:190px">Provera</th><th style="width:110px">Stanje</th><th>Šta je</th><th>Kako se rešava</th><th style="width:110px">Gde</th></tr></thead><tbody>';
	foreach ( smena_sistem_provere() as $x ) {
		echo '<tr><td><strong>' . esc_html( $x[0] ) . '</strong></td><td style="color:' . esc_attr( $boje[ $x[1] ] ) . ';font-weight:700">' . esc_html( $nazivi[ $x[1] ] ) . '</td><td>' . esc_html( $x[2] ) . '</td><td>' . esc_html( $x[3] ) . ( $x[5] && 'ok' !== $x[1] ? ' <a href="' . esc_url( $x[5] ) . '">Otvori →</a>' : '' ) . '</td><td>' . ( 'server' === $x[4] ? 'server' : 'podešavanja sajta' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
}
