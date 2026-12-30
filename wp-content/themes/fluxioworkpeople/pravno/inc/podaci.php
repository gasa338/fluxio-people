<?php
/**
 * Podaci o pružaocu usluge (firma koja vodi Tezgarenje): upisuju se JEDNOM u Tezgarenje → Pravni podaci,
 * a zakonske stranice ih čitaju kratkim kodom [smena_firma polje="pib"].
 *
 * Zakon o elektronskoj trgovini (čl. 6) traži da sajt jasno prikaže: naziv, sedište, matični broj, PIB,
 * registar u kom je firma upisana i kontakt (imejl). Zakon o zaštiti podataka o ličnosti traži kontakt
 * za zahteve u vezi sa podacima.
 *
 * Deo modula pravno/ (vidi pravno/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Polja: ključ => [ naziv u administraciji, pomoć, obavezno ].
 */
function smena_pravni_podaci_polja() {
	return array(
		'naziv'         => array( 'Pun poslovni naziv', 'Kako piše u APR-u, npr. „Fluxio Systems DOO Beograd“ ili „Petar Petrović PR Fluxio Systems“.', true ),
		'sediste'       => array( 'Sedište (adresa)', 'Ulica i broj, poštanski broj, grad.', true ),
		'maticni_broj'  => array( 'Matični broj', '8 cifara.', true ),
		'pib'           => array( 'PIB', '9 cifara.', true ),
		'registar'      => array( 'Registar', 'Gde je firma upisana.', true ),
		'email'         => array( 'Kontakt imejl', 'Za pitanja korisnika i reklamacije.', true ),
		'email_podaci'  => array( 'Imejl za zaštitu podataka', 'Za zahteve u vezi sa podacima o ličnosti (može isti kao kontakt).', true ),
		'pdv'           => array( 'Napomena o PDV-u', 'Cela rečenica, npr. „Cene sadrže PDV.“ ili „Pružalac usluge nije u sistemu PDV-a.“', true ),
		'telefon'       => array( 'Telefon', 'Nije obavezno.', false ),
		'lice_podaci'   => array( 'Lice za zaštitu podataka', 'Ime ili funkcija, ako ste ga odredili. Nije obavezno za male firme.', false ),
		'sud'           => array( 'Nadležni sud', 'Za sporove sa pravnim licima, npr. „stvarno nadležan sud u Beogradu“.', false ),
	);
}

/**
 * Upisani podaci (sa podrazumevanim vrednostima koje ne zavise od firme).
 */
function smena_pravni_podaci() {
	$podaci = wp_parse_args(
		(array) get_option( 'smena_pravni_podaci', array() ),
		array(
			'registar' => 'Agencija za privredne registre (APR)',
			'sud'      => 'stvarno nadležan sud prema sedištu pružaoca usluge',
		)
	);
	return array_map( 'strval', $podaci );
}

/**
 * Jedan podatak. Prazno ako nije upisan.
 */
function smena_firma( $polje ) {
	$podaci = smena_pravni_podaci();
	return isset( $podaci[ $polje ] ) ? trim( $podaci[ $polje ] ) : '';
}

/**
 * Obavezni podaci koji još nisu upisani (za Stanje sistema i obaveštenje na stranici).
 *
 * @return string[] nazivi polja
 */
function smena_pravni_podaci_nedostaju() {
	$nema = array();
	foreach ( smena_pravni_podaci_polja() as $kljuc => $polje ) {
		if ( $polje[2] && '' === smena_firma( $kljuc ) ) {
			$nema[] = $polje[0];
		}
	}
	return $nema;
}

/**
 * [smena_firma polje="pib"] – podatak o firmi u tekstu stranice.
 * Neupisan podatak: administrator vidi istaknut podsetnik, posetilac crticu.
 * Imejl adrese postaju linkovi (mailto).
 */
add_shortcode(
	'smena_firma',
	function ( $atts ) {
		$atts   = shortcode_atts( array( 'polje' => 'naziv' ), $atts );
		$polje  = sanitize_key( $atts['polje'] );
		$polja  = smena_pravni_podaci_polja();
		$vrednost = smena_firma( $polje );
		if ( '' === $vrednost ) {
			if ( current_user_can( 'manage_options' ) && isset( $polja[ $polje ] ) ) {
				return '<mark class="smena-popuni"><a href="' . esc_url( admin_url( 'admin.php?page=smena-pravno' ) ) . '">upiši: ' . esc_html( $polja[ $polje ][0] ) . '</a></mark>';
			}
			return '—';
		}
		if ( is_email( $vrednost ) ) {
			return '<a href="mailto:' . esc_attr( antispambot( $vrednost ) ) . '">' . esc_html( antispambot( $vrednost ) ) . '</a>';
		}
		return esc_html( $vrednost );
	}
);

/* -------------------------------------------------------------------------
 * Administracija: Tezgarenje → Pravni podaci
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'smena-promo', 'Pravni podaci', 'Pravni podaci', 'manage_options', 'smena-pravno', 'smena_pravno_admin' );
	},
	20
);

/**
 * Stranica: podaci o firmi + spisak zakonskih stranica + saglasnosti za promotivne imejlove.
 */
function smena_pravno_admin() {
	$podaci = smena_pravni_podaci();
	$nema   = smena_pravni_podaci_nedostaju();
	?>
	<div class="wrap">
		<h1>Pravni podaci</h1>
		<?php if ( isset( $_GET['sacuvano'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Podaci su sačuvani.</p></div>
		<?php endif; ?>
		<?php if ( $nema ) : ?>
			<div class="notice notice-warning"><p><strong>Nedostaje:</strong> <?php echo esc_html( implode( ', ', $nema ) ); ?>. Bez ovih podataka zakonske stranice nisu potpune (Zakon o elektronskoj trgovini, čl. 6).</p></div>
		<?php endif; ?>

		<p>Podaci firme koja vodi aplikaciju. Upisuju se jednom, a prikazuju se na svim zakonskim stranicama (u tekstu stranica stoji kratki kod, npr. <code>[smena_firma polje="pib"]</code>).</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="smena_pravni_podaci">
			<?php wp_nonce_field( 'smena_pravni_podaci' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( smena_pravni_podaci_polja() as $kljuc => $polje ) : ?>
					<tr>
						<th scope="row"><label for="sp-<?php echo esc_attr( $kljuc ); ?>"><?php echo esc_html( $polje[0] ); ?><?php echo $polje[2] ? ' *' : ''; ?></label></th>
						<td>
							<input class="regular-text" id="sp-<?php echo esc_attr( $kljuc ); ?>" name="podaci[<?php echo esc_attr( $kljuc ); ?>]" value="<?php echo esc_attr( isset( $podaci[ $kljuc ] ) ? $podaci[ $kljuc ] : '' ); ?>" type="<?php echo 0 === strpos( $kljuc, 'email' ) ? 'email' : 'text'; ?>">
							<p class="description"><?php echo esc_html( $polje[1] ); ?> <code>[smena_firma polje="<?php echo esc_html( $kljuc ); ?>"]</code></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( 'Sačuvaj' ); ?>
		</form>

		<h2 id="zakonske-stranice">Zakonske stranice</h2>
		<?php if ( isset( $_GET['napravljeno'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Stranice koje su nedostajale su napravljene.</p></div>
		<?php endif; ?>
		<p>Svaka zakonska stranica je obična WordPress stranica sa punim tekstom: klikni <strong>Uredi tekst</strong> i menjaj je u blok editoru, kao bilo koju stranicu (vide se i u Stranice → Sve stranice). Podaci firme u tekstu (kratki kodovi <code>[smena_firma …]</code>) menjaju se gore, na jednom mestu. Pre objave tekstove neka pročita pravnik.</p>
		<table class="widefat striped" style="max-width:900px">
			<thead><tr><th>Stranica</th><th>Adresa</th><th>Stanje</th><th>Poslednja izmena</th><th></th></tr></thead>
			<tbody>
				<?php $smena_nedostaje = false; ?>
				<?php foreach ( smena_pravne_stranice() as $slug => $info ) : ?>
					<?php
					$strana = get_page_by_path( $slug );
					if ( ! $strana ) {
						$smena_nedostaje = true;
					}
					$stanja = array( 'publish' => 'objavljena', 'draft' => 'nacrt', 'private' => 'privatna', 'trash' => 'u otpadu', 'pending' => 'čeka pregled' );
					?>
					<tr>
						<td><strong><?php echo esc_html( $info[0] ); ?></strong></td>
						<td><?php echo $strana ? '/' . esc_html( $slug ) . '/' : '—'; ?></td>
						<td><?php echo $strana ? esc_html( isset( $stanja[ $strana->post_status ] ) ? $stanja[ $strana->post_status ] : $strana->post_status ) : '<span style="color:#b32d2e">ne postoji</span>'; ?></td>
						<td><?php echo $strana ? esc_html( get_the_modified_date( 'j. n. Y. H:i', $strana ) ) : '—'; ?></td>
						<td>
							<?php if ( $strana ) : ?>
								<a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( $strana->ID ) ); ?>">Uredi tekst</a>
								<a class="button" href="<?php echo esc_url( get_permalink( $strana ) ); ?>" target="_blank" rel="noopener">Pogledaj</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $smena_nedostaje ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<input type="hidden" name="action" value="smena_pravne_napravi">
				<?php wp_nonce_field( 'smena_pravne_napravi' ); ?>
				<?php submit_button( 'Napravi stranice koje nedostaju', 'secondary', 'submit', false ); ?>
				<span class="description">Prave se iz gotovog teksta (patterns/smena-{adresa}.php). Postojeće stranice se ne menjaju.</span>
			</form>
		<?php endif; ?>
		<?php if ( function_exists( 'smena_promo_mejl_admin_kutija' ) ) : ?>
			<?php smena_promo_mejl_admin_kutija(); ?>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Čuvanje podataka.
 */
add_action(
	'admin_post_smena_pravni_podaci',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_pravni_podaci' );
		$ulaz   = isset( $_POST['podaci'] ) ? (array) wp_unslash( $_POST['podaci'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- čisti se ispod.
		$podaci = array();
		foreach ( array_keys( smena_pravni_podaci_polja() ) as $kljuc ) {
			$v                = isset( $ulaz[ $kljuc ] ) ? (string) $ulaz[ $kljuc ] : '';
			$podaci[ $kljuc ] = 0 === strpos( $kljuc, 'email' ) ? sanitize_email( $v ) : sanitize_text_field( $v );
		}
		update_option( 'smena_pravni_podaci', $podaci, false );
		wp_safe_redirect( admin_url( 'admin.php?page=smena-pravno&sacuvano=1' ) );
		exit;
	}
);

/**
 * Dugme „Napravi stranice koje nedostaju“ (npr. ako je neka zakonska stranica trajno obrisana).
 */
add_action(
	'admin_post_smena_pravne_napravi',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_pravne_napravi' );
		smena_napravi_pravne_stranice();
		wp_safe_redirect( admin_url( 'admin.php?page=smena-pravno&napravljeno=1#zakonske-stranice' ) );
		exit;
	}
);

/**
 * Stanje sistema: upozorenje dok podaci o firmi nisu upisani.
 */
add_filter(
	'smena_sistem_provere',
	function ( $p ) {
		$nema     = smena_pravni_podaci_nedostaju();
		$p['pravno'] = $nema
			? array( 'Pravni podaci', 'upozorenje', 'Na zakonskim stranicama nedostaje: ' . implode( ', ', $nema ) . '.', 'Upiši podatke firme u Tezgarenje → Pravni podaci.', 'sajt', admin_url( 'admin.php?page=smena-pravno' ) )
			: array( 'Pravni podaci', 'ok', 'Podaci o firmi su upisani.', '', 'sajt', admin_url( 'admin.php?page=smena-pravno' ) );
		return $p;
	}
);
