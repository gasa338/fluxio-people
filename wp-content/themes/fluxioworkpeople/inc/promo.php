<?php
/**
 * Promo period – upravlja se iz admina (Smena → Promo period) i sa vidžeta na kontrolnoj tabli.
 *
 * 1. GLOBALNI PROMO (npr. za lansiranje, da se popuni baza):
 *    od–do datuma svi poslodavci imaju sve opcije pretplate besplatno, a radnici mogu besplatno
 *    da uključe oznaku "traži posao". Ništa se ne upisuje u profile – kad promo istekne, sve se samo vraća.
 *
 * 2. PROMO ZA NOVE KORISNIKE (stalna ponuda):
 *    pri registraciji poslodavac dobija N dana pretplate, a radnik N dana oznake "traži posao".
 *    Opciono samo za registracije u periodu od–do (kampanja).
 *
 * Podešavanja su u opciji "smena_promo". Dokumentacija: docs/PROMO-PERIOD.md
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Podešavanja
 * ---------------------------------------------------------------------- */

/**
 * Podrazumevana podešavanja.
 */
function smena_promo_podrazumevano() {
	return array(
		'globalno'             => 0,      // Uključen globalni promo.
		'globalno_od'          => '',     // YYYY-MM-DD (prazno = odmah).
		'globalno_do'          => '',     // YYYY-MM-DD (prazno = do isključenja).
		'globalno_poslodavci'  => 1,      // Poslodavci: sve opcije pretplate besplatno.
		'globalno_radnici'     => 1,      // Radnici: oznaka "traži posao" besplatno.
		'poruka'               => 'Promo period: sve opcije su besplatne',
		'novi'                 => 0,      // Uključen promo za nove korisnike.
		'novi_dana_poslodavac' => 30,
		'novi_dana_radnik'     => 7,
		'novi_od'              => '',     // Samo za registracije od (prazno = bez ograničenja).
		'novi_do'              => '',     // … do.
	);
}

/**
 * Trenutna podešavanja (spojena sa podrazumevanim).
 */
function smena_promo() {
	return wp_parse_args( (array) get_option( 'smena_promo', array() ), smena_promo_podrazumevano() );
}

/**
 * Da li je datum (danas) u opsegu od–do (prazne granice = bez ograničenja).
 */
function smena_promo_u_periodu( $od, $do, $datum = '' ) {
	$datum = $datum ? $datum : current_time( 'Y-m-d' );
	return ( ! $od || $datum >= $od ) && ( ! $do || $datum <= $do );
}

/**
 * Da li globalni promo trenutno važi za ulogu ('poslodavac' | 'radnik').
 */
function smena_promo_globalni_aktivan( $uloga = 'poslodavac' ) {
	$p = smena_promo();
	if ( ! $p['globalno'] || ! smena_promo_u_periodu( $p['globalno_od'], $p['globalno_do'] ) ) {
		return false;
	}
	return ! empty( $p[ 'poslodavac' === $uloga ? 'globalno_poslodavci' : 'globalno_radnici' ] );
}

/**
 * Da li promo za nove korisnike trenutno važi.
 */
function smena_promo_novi_aktivan() {
	$p = smena_promo();
	return $p['novi'] && smena_promo_u_periodu( $p['novi_od'], $p['novi_do'] );
}

/**
 * Tekst do kada traje globalni promo: "do 31. januar 2027." ili "do daljeg".
 */
function smena_promo_do_tekst() {
	$do = smena_promo()['globalno_do'];
	return $do ? 'do ' . rtrim( smena_datum_dugo( $do ), '.' ) : 'do daljeg';
}

/* -------------------------------------------------------------------------
 * Primena
 * ---------------------------------------------------------------------- */

/**
 * Nov korisnik: dodeli probni period (poziva se iz registracije – akcija smena_registrovan).
 */
function smena_promo_novi_korisnik( $user_id, $profile_id, $uloga ) {
	if ( ! smena_promo_novi_aktivan() ) {
		return;
	}
	$p = smena_promo();
	if ( 'poslodavac' === $uloga && (int) $p['novi_dana_poslodavac'] > 0 ) {
		smena_aktiviraj_pretplatu( $profile_id, (int) $p['novi_dana_poslodavac'], 'promo' );
	} elseif ( 'radnik' === $uloga && (int) $p['novi_dana_radnik'] > 0 ) {
		smena_aktiviraj_oznaku( $profile_id, (int) $p['novi_dana_radnik'] );
		smena_update_meta( $profile_id, 'oznaka_izvor', 'promo' );
	}
}
add_action( 'smena_registrovan', 'smena_promo_novi_korisnik', 10, 3 );

/**
 * Radnik tokom globalnog promoa besplatno uključuje oznaku "traži posao" (na SMENA_DANA_OZNAKE dana).
 */
function smena_handle_promo_oznaka() {
	list( $profile_id, $role ) = smena_form_guard( 'smena_promo_oznaka' );
	if ( 'radnik' !== $role || ! smena_promo_globalni_aktivan( 'radnik' ) ) {
		smena_redirect( smena_page_url( 'pretplata' ), 'nema_pristup' );
	}
	if ( ! smena_radnik_trazi_posao( $profile_id ) ) {
		smena_aktiviraj_oznaku( $profile_id, SMENA_DANA_OZNAKE );
		smena_update_meta( $profile_id, 'oznaka_izvor', 'promo' );
	}
	smena_redirect( smena_page_url( 'pretplata' ), 'promo_oznaka' );
}
add_action( 'admin_post_smena_promo_oznaka', 'smena_handle_promo_oznaka' );

/**
 * Podsetnik poslodavcima pred kraj globalnog promoa (jednom, SMENA_PODSETNIK_DANA dana ranije).
 */
function smena_promo_podsetnik() {
	$p = smena_promo();
	if ( ! smena_promo_globalni_aktivan( 'poslodavac' ) || ! $p['globalno_do'] || get_option( 'smena_promo_podsetnik' ) === $p['globalno_do'] ) {
		return;
	}
	$granica = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +' . SMENA_PODSETNIK_DANA . ' days' ) );
	if ( $p['globalno_do'] > $granica ) {
		return;
	}
	foreach ( smena_upit_ids( array( 'post_type' => 'poslodavac', 'post_status' => 'publish' ) ) as $id ) {
		if ( (string) smena_meta( $id, 'pretplata_do' ) > $p['globalno_do'] ) {
			continue; // Već ima plaćenu pretplatu posle promoa.
		}
		$user = get_userdata( smena_profile_user_id( $id ) );
		if ( $user ) {
			smena_email(
				'promo_istice',
				$user->user_email,
				'Tezgarenje: promo period ističe ' . smena_datum_dugo( $p['globalno_do'] ),
				'Promo period u kom su sve opcije za poslodavce besplatne traje do ' . smena_datum_dugo( $p['globalno_do'] ) . ".\n\n"
				. 'Da bi i posle toga video kontakte radnika, objavljivao oglase i koristio čet, aktiviraj pretplatu: ' . smena_page_url( 'pretplata' )
			);
		}
	}
	update_option( 'smena_promo_podsetnik', $p['globalno_do'], false );
}
add_action( 'smena_dnevni_posao', 'smena_promo_podsetnik' );

/**
 * Traka sa promo porukom na vrhu sajta (zaglavlje je poziva).
 */
function smena_promo_traka_html() {
	$p = smena_promo();
	if ( ! $p['poruka'] || ! ( smena_promo_globalni_aktivan( 'poslodavac' ) || smena_promo_globalni_aktivan( 'radnik' ) ) ) {
		return '';
	}
	return '<div class="bg-highlight text-highlight-foreground"><p class="smena-container py-2 text-center text-sm font-bold">'
		. esc_html( $p['poruka'] ) . ' ' . esc_html( smena_promo_do_tekst() ) . '. '
		. '<a class="underline" href="' . esc_url( smena_page_url( 'pretplata' ) ) . '">Detalji</a></p></div>';
}

/* -------------------------------------------------------------------------
 * Statistika (admin)
 * ---------------------------------------------------------------------- */

/**
 * Brojevi za admin stranicu i vidžet.
 */
function smena_promo_statistika() {
	global $wpdb;
	$danas = current_time( 'Y-m-d' );
	$pm    = smena_meta_tabela( 'poslodavac' );
	$rm    = smena_meta_tabela( 'radnik' );
	// phpcs:disable WordPress.DB
	$pretplate = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT COALESCE(i.meta_value, 'uplata') AS izvor, COUNT(*) AS broj
			 FROM {$pm} d
			 JOIN {$wpdb->posts} p ON p.ID = d.poslodavac_id AND p.post_status = 'publish'
			 LEFT JOIN {$pm} i ON i.poslodavac_id = d.poslodavac_id AND i.meta_key = 'pretplata_izvor'
			 WHERE d.meta_key = 'pretplata_do' AND d.meta_value >= %s
			 GROUP BY izvor",
			$danas
		),
		OBJECT_K
	);
	$oznake = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$rm} WHERE meta_key = 'oznaka_do' AND meta_value >= %s", $danas ) );
	$novi   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('radnik','poslodavac') AND post_date >= %s", gmdate( 'Y-m-d', strtotime( $danas . ' -30 days' ) ) ) );
	// phpcs:enable
	return array(
		'poslodavaca'     => (int) wp_count_posts( 'poslodavac' )->publish,
		'radnika'         => (int) wp_count_posts( 'radnik' )->publish,
		'oglasa'          => (int) wp_count_posts( 'oglas' )->publish,
		'pretplata_placa' => isset( $pretplate['uplata'] ) ? (int) $pretplate['uplata']->broj : 0,
		'pretplata_promo' => isset( $pretplate['promo'] ) ? (int) $pretplate['promo']->broj : 0,
		'oznaka'          => $oznake,
		'novih_30_dana'   => $novi,
	);
}

/* -------------------------------------------------------------------------
 * Admin: meni "Smena" → Promo period
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Tezgarenje', 'Tezgarenje', 'manage_options', 'smena-promo', 'smena_promo_admin_stranica', 'dashicons-groups', 3 );
		add_submenu_page( 'smena-promo', 'Promo period', 'Promo period', 'manage_options', 'smena-promo', 'smena_promo_admin_stranica' );
	}
);

/**
 * Status u jednoj rečenici (za vidžet i admin stranicu).
 */
function smena_promo_status_tekst() {
	$p      = smena_promo();
	$linije = array();
	if ( $p['globalno'] && smena_promo_u_periodu( $p['globalno_od'], $p['globalno_do'] ) ) {
		$linije[] = '🟢 Globalni promo je AKTIVAN ' . smena_promo_do_tekst() . '.';
	} elseif ( $p['globalno'] && $p['globalno_od'] > current_time( 'Y-m-d' ) ) {
		$linije[] = '🟡 Globalni promo počinje ' . smena_datum_dugo( $p['globalno_od'] ) . '.';
	} elseif ( $p['globalno'] ) {
		$linije[] = '⚪ Globalni promo je istekao (' . smena_datum_dugo( $p['globalno_do'] ) . ').';
	} else {
		$linije[] = '⚪ Globalni promo je isključen.';
	}
	$linije[] = smena_promo_novi_aktivan()
		? '🟢 Novi korisnici dobijaju: poslodavac ' . (int) $p['novi_dana_poslodavac'] . ' dana pretplate, radnik ' . (int) $p['novi_dana_radnik'] . ' dana oznake.'
		: '⚪ Promo za nove korisnike je isključen.';
	return $linije;
}

/**
 * Stranica podešavanja.
 */
function smena_promo_admin_stranica() {
	$p    = smena_promo();
	$st   = smena_promo_statistika();
	$poln = function ( $ime ) use ( $p ) {
		return esc_attr( $p[ $ime ] );
	};
	?>
	<div class="wrap">
		<h1>Promo period</h1>
		<?php if ( isset( $_GET['sacuvano'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Podešavanja su sačuvana.</p></div>
		<?php endif; ?>

		<div class="card" style="max-width:860px">
			<?php foreach ( smena_promo_status_tekst() as $linija ) : ?>
				<p style="margin:.4em 0"><?php echo esc_html( $linija ); ?></p>
			<?php endforeach; ?>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'smena_promo_sacuvaj' ); ?>
			<input type="hidden" name="action" value="smena_promo_sacuvaj">

			<h2>1. Globalni promo (lansiranje, kampanje)</h2>
			<p class="description">Dok traje, svi poslodavci imaju sve opcije pretplate besplatno (kontakti i fotografije radnika, objava oglasa, pozivi, čet), a radnici besplatno uključuju oznaku „traži posao". Kad istekne, sve se vraća samo – plaćene pretplate se ne gube, a pretplata plaćena tokom promoa počinje da teče posle njega.</p>
			<table class="form-table">
				<tr><th>Uključen</th><td><label><input type="checkbox" name="promo[globalno]" value="1" <?php checked( $p['globalno'] ); ?>> Globalni promo je uključen</label></td></tr>
				<tr><th>Period</th><td>
					od <input type="date" name="promo[globalno_od]" value="<?php echo $poln( 'globalno_od' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					do <input type="date" name="promo[globalno_do]" value="<?php echo $poln( 'globalno_do' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<p class="description">Prazno „od" = odmah. Prazno „do" = dok ga ne isključiš. Poslodavcima stiže imejl <?php echo (int) SMENA_PODSETNIK_DANA; ?> dana pre kraja.</p>
				</td></tr>
				<tr><th>Važi za</th><td>
					<label><input type="checkbox" name="promo[globalno_poslodavci]" value="1" <?php checked( $p['globalno_poslodavci'] ); ?>> Poslodavce – sve opcije pretplate besplatno</label><br>
					<label><input type="checkbox" name="promo[globalno_radnici]" value="1" <?php checked( $p['globalno_radnici'] ); ?>> Radnike – oznaka „traži posao" besplatno</label>
				</td></tr>
				<tr><th>Poruka na sajtu</th><td>
					<input type="text" class="large-text" name="promo[poruka]" value="<?php echo $poln( 'poruka' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<p class="description">Prikazuje se u traci na vrhu sajta, uz „do [datum]". Prazno = bez trake.</p>
				</td></tr>
			</table>

			<h2>2. Promo za nove korisnike</h2>
			<p class="description">Svaki nov nalog pri registraciji dobija probni period. Posle isteka stiže uobičajeni podsetnik za pretplatu.</p>
			<table class="form-table">
				<tr><th>Uključen</th><td><label><input type="checkbox" name="promo[novi]" value="1" <?php checked( $p['novi'] ); ?>> Novi korisnici dobijaju probni period</label></td></tr>
				<tr><th>Poslodavac</th><td><input type="number" min="0" max="365" name="promo[novi_dana_poslodavac]" value="<?php echo $poln( 'novi_dana_poslodavac' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="small-text"> dana pretplate</td></tr>
				<tr><th>Radnik</th><td><input type="number" min="0" max="365" name="promo[novi_dana_radnik]" value="<?php echo $poln( 'novi_dana_radnik' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>" class="small-text"> dana oznake „traži posao"</td></tr>
				<tr><th>Samo za registracije</th><td>
					od <input type="date" name="promo[novi_od]" value="<?php echo $poln( 'novi_od' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					do <input type="date" name="promo[novi_do]" value="<?php echo $poln( 'novi_do' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<p class="description">Prazno = uvek dok je uključeno.</p>
				</td></tr>
			</table>
			<?php submit_button( 'Sačuvaj promo podešavanja' ); ?>
		</form>

		<h2>Stanje</h2>
		<table class="widefat striped" style="max-width:860px">
			<tbody>
				<tr><td>Objavljeni poslodavci</td><td><strong><?php echo (int) $st['poslodavaca']; ?></strong></td></tr>
				<tr><td>Objavljeni radnici</td><td><strong><?php echo (int) $st['radnika']; ?></strong></td></tr>
				<tr><td>Aktivni oglasi (objavljeni)</td><td><strong><?php echo (int) $st['oglasa']; ?></strong></td></tr>
				<tr><td>Plaćene pretplate (aktivne)</td><td><strong><?php echo (int) $st['pretplata_placa']; ?></strong></td></tr>
				<tr><td>Probni period novih poslodavaca (aktivan)</td><td><strong><?php echo (int) $st['pretplata_promo']; ?></strong></td></tr>
				<tr><td>Radnici sa oznakom „traži posao"</td><td><strong><?php echo (int) $st['oznaka']; ?></strong></td></tr>
				<tr><td>Novi profili u poslednjih 30 dana</td><td><strong><?php echo (int) $st['novih_30_dana']; ?></strong></td></tr>
			</tbody>
		</table>
		<p class="description">Pretplatu pojedinačnom poslodavcu menjaš ručno u Poslodavci → izmeni → „Pretplata aktivna do".</p>
	</div>
	<?php
}

/**
 * Čuvanje podešavanja (forma i brzi prekidač sa vidžeta).
 */
add_action(
	'admin_post_smena_promo_sacuvaj',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_promo_sacuvaj' );
		$ulaz = isset( $_POST['promo'] ) ? (array) wp_unslash( $_POST['promo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$stari = smena_promo();

		if ( ! empty( $_POST['brzi_prekidac'] ) ) { // Vidžet: samo uključi/isključi globalni promo.
			$novo             = $stari;
			$novo['globalno'] = $stari['globalno'] ? 0 : 1;
			if ( $novo['globalno'] && $stari['globalno_do'] && $stari['globalno_do'] < current_time( 'Y-m-d' ) ) {
				$novo['globalno_od'] = '';
				$novo['globalno_do'] = ''; // Stari period je istekao – novi traje do isključenja.
			}
		} else {
			$datum = function ( $v ) {
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? $v : '';
			};
			$novo = array(
				'globalno'             => empty( $ulaz['globalno'] ) ? 0 : 1,
				'globalno_od'          => $datum( isset( $ulaz['globalno_od'] ) ? $ulaz['globalno_od'] : '' ),
				'globalno_do'          => $datum( isset( $ulaz['globalno_do'] ) ? $ulaz['globalno_do'] : '' ),
				'globalno_poslodavci'  => empty( $ulaz['globalno_poslodavci'] ) ? 0 : 1,
				'globalno_radnici'     => empty( $ulaz['globalno_radnici'] ) ? 0 : 1,
				'poruka'               => isset( $ulaz['poruka'] ) ? sanitize_text_field( $ulaz['poruka'] ) : '',
				'novi'                 => empty( $ulaz['novi'] ) ? 0 : 1,
				'novi_dana_poslodavac' => isset( $ulaz['novi_dana_poslodavac'] ) ? min( 365, absint( $ulaz['novi_dana_poslodavac'] ) ) : 0,
				'novi_dana_radnik'     => isset( $ulaz['novi_dana_radnik'] ) ? min( 365, absint( $ulaz['novi_dana_radnik'] ) ) : 0,
				'novi_od'              => $datum( isset( $ulaz['novi_od'] ) ? $ulaz['novi_od'] : '' ),
				'novi_do'              => $datum( isset( $ulaz['novi_do'] ) ? $ulaz['novi_do'] : '' ),
			);
		}
		update_option( 'smena_promo', $novo, true );
		do_action( 'smena_promo_sacuvan', $novo, $stari );

		$nazad = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=smena-promo' );
		wp_safe_redirect( add_query_arg( 'sacuvano', 1, $nazad ) );
		exit;
	}
);

/**
 * Vidžet na kontrolnoj tabli: stanje + brzi prekidač globalnog promoa.
 */
add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'smena_promo',
			'Tezgarenje – promo i pretplate',
			function () {
				$p  = smena_promo();
				$st = smena_promo_statistika();
				foreach ( smena_promo_status_tekst() as $linija ) {
					echo '<p style="margin:.3em 0">' . esc_html( $linija ) . '</p>';
				}
				echo '<p style="margin-top:1em">Poslodavci: <strong>' . (int) $st['poslodavaca'] . '</strong> · radnici: <strong>' . (int) $st['radnika'] . '</strong> · oglasi: <strong>' . (int) $st['oglasa'] . '</strong><br>'
					. 'Plaćene pretplate: <strong>' . (int) $st['pretplata_placa'] . '</strong> · probni period: <strong>' . (int) $st['pretplata_promo'] . '</strong> · novih za 30 dana: <strong>' . (int) $st['novih_30_dana'] . '</strong></p>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex;gap:8px;align-items:center;margin-top:1em">';
				wp_nonce_field( 'smena_promo_sacuvaj' );
				echo '<input type="hidden" name="action" value="smena_promo_sacuvaj"><input type="hidden" name="brzi_prekidac" value="1">';
				echo '<button class="button ' . ( $p['globalno'] ? '' : 'button-primary' ) . '">' . ( $p['globalno'] ? 'Isključi globalni promo' : 'Uključi globalni promo' ) . '</button>';
				echo '<a href="' . esc_url( admin_url( 'admin.php?page=smena-promo' ) ) . '">Sva podešavanja →</a></form>';
			}
		);
	}
);
