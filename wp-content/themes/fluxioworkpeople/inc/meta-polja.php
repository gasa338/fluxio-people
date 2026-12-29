<?php
/**
 * META POLJA – registracija standardnom WordPress funkcijom register_meta() + pregled u administraciji.
 *
 *  - Polja sa formi (profil, oglas) se registruju iz definicija u inc/fields.php (smena_fields) – jedan izvor.
 *  - Interna polja (koja aplikacija sama upisuje: brojači, veze, statusi) su u smena_meta_interna().
 *  - Vrednosti se čuvaju u SOPSTVENIM meta tabelama (wp_smena_{tip}_meta, inc/meta-tabele.php), ne u wp_postmeta –
 *    zato je tip objekta u register_meta() isti kao tip sadržaja ('radnik', 'oglas'…), ne 'post'.
 *  - Spisak svih polja: Tezgarenje → Meta polja (get_registered_meta_keys).
 *
 * Čišćenje unosa ostaje u smena_save_fields() (inc/fields.php), pa register_meta ne menja čuvanje postojećih podataka.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Interna meta polja po tipu: ključ => [ opis, tip ].
 */
function smena_meta_interna() {
	return apply_filters(
		'smena_meta_interna',
		array(
			'radnik'     => array(
				'oznaka_izvor'    => array( 'Izvor oznake „traži posao“ (uplata / promo)', 'string' ),
				'cv_pdf_do'       => array( 'Preuzimanje CV-a u PDF-u plaćeno do', 'string' ),
				'dostupnost_sati' => array( 'Stari zapis slobodnih sati (pre tabele dostupnosti)', 'string' ),
				'uvoz'            => array( 'Oznaka uvoza (test podaci)', 'string' ),
			),
			'poslodavac' => array(
				'pretplata_izvor' => array( 'Izvor pretplate (uplata / promo)', 'string' ),
				'obnova_porudzbina' => array( 'Istek pretplate za koji je napravljena porudžbina obnove (jednom po isteku)', 'string' ),
				'podsetnik'       => array( 'Poslednji poslat podsetnik o pretplati', 'string' ),
				'sabloni'         => array( 'Šabloni lokala („Šta poneti“, „Dužnosti u smeni“)', 'array' ),
				'uvoz'            => array( 'Oznaka uvoza (test podaci)', 'string' ),
			),
			'oglas'      => array(
				'naknada_smena'       => array( 'Naknada preračunata na jednu smenu (za klizač cene)', 'number' ),
				'popunjen'            => array( 'Sva mesta su popunjena', 'boolean' ),
				'podsetnik_poslat'    => array( 'Podsetnik lokalu poslat', 'boolean' ),
				'pratioci_obavesteni' => array( 'Pratioci lokala obavešteni o oglasu (vreme)', 'string' ),
				'uvoz'                => array( 'Oznaka uvoza (test podaci)', 'string' ),
			),
			'prijava'    => array(
				'radnik_id'          => array( 'Radnik (ID profila)', 'integer' ),
				'oglas_id'           => array( 'Oglas (ID)', 'integer' ),
				'poslodavac_id'      => array( 'Lokal (ID profila)', 'integer' ),
				'tip'                => array( 'Tip: prijava radnika ili poziv lokala', 'string' ),
				'status'             => array( 'Status: ceka, dogovor, potvrdjena, zavrsena, odbijena, povucena, otkazana, nedolazak', 'string' ),
				'potvrda_radnik'     => array( 'Radnik je prihvatio smenu', 'boolean' ),
				'potvrda_poslodavac' => array( 'Lokal je prihvatio smenu', 'boolean' ),
				'naknada_predlog'    => array( 'Predložena cena u četu', 'number' ),
				'predlog_od'         => array( 'Ko je predložio cenu', 'string' ),
				'naknada_dogovor'    => array( 'Dogovorena cena', 'number' ),
				'poruka'             => array( 'Poruka uz prijavu', 'string' ),
				'razlog'             => array( 'Razlog otkazivanja / nedolaska', 'string' ),
				'otkazao'            => array( 'Ko je otkazao', 'string' ),
				'ocenio_radnik'      => array( 'Radnik je ocenio', 'boolean' ),
				'ocenio_poslodavac'  => array( 'Lokal je ocenio', 'boolean' ),
				'podsetnik_poslat'   => array( 'Podsetnik radniku poslat', 'boolean' ),
				'istorija_status'    => array( 'Poslednji status upisan u istoriju', 'string' ),
				'uvoz'               => array( 'Oznaka uvoza (test podaci)', 'string' ),
			),
			'ocena'      => array(
				'prijava_id' => array( 'Prijava (smena) koja se ocenjuje', 'integer' ),
				'od_id'      => array( 'Ko ocenjuje (ID profila)', 'integer' ),
				'za_id'      => array( 'Koga ocenjuje (ID profila)', 'integer' ),
				'ocena'      => array( 'Ocena 1–5', 'integer' ),
				'uvoz'       => array( 'Oznaka uvoza (test podaci)', 'string' ),
			),
		)
	);
}

/**
 * Tip polja iz forme → tip za register_meta.
 */
function smena_meta_tip_polja( $field ) {
	switch ( $field['type'] ) {
		case 'number':
			return 'number';
		case 'checkbox':
			return 'boolean';
		case 'checkboxes':
		case 'cene':
		case 'lista':
		case 'termini':
			return 'array';
		default:
			return 'string';
	}
}

/**
 * Registracija svih meta polja (posle registracije tipova sadržaja).
 */
function smena_meta_registruj_polja() {
	$auth = fn() => current_user_can( 'edit_posts' );
	foreach ( array( 'radnik', 'poslodavac', 'oglas', 'prijava', 'ocena' ) as $tip ) {
		$polja = in_array( $tip, array( 'radnik', 'poslodavac', 'oglas' ), true ) ? smena_fields( $tip ) : array();
		foreach ( $polja as $kljuc => $field ) {
			if ( 'termini' === $field['type'] ) {
				continue; // Dostupnost je u posebnoj tabeli (inc/dostupnost.php), ne u meta podacima.
			}
			if ( smena_tax_za_polje( $tip, $kljuc ) ) {
				continue; // Zanimanje, tip lokala… su taksonomije (inc/taksonomije.php), ne meta polja.
			}
			register_meta(
				$tip,
				$kljuc,
				array(
					'type'          => smena_meta_tip_polja( $field ),
					'description'   => $field['label'] . ( ! empty( $field['admin'] ) ? ' · samo administrator' : '' ) . ( isset( $field['section'] ) ? ' · ' . $field['section'] : '' ),
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => $auth,
				)
			);
		}
		foreach ( smena_meta_interna()[ $tip ] ?? array() as $kljuc => $opis ) {
			register_meta(
				$tip,
				$kljuc,
				array(
					'type'          => $opis[1],
					'description'   => $opis[0] . ' · interno',
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => $auth,
				)
			);
		}
	}
	// Dani dostupnosti (više redova istog ključa) – zapis u tabeli wp_smena_dostupnost; ključ "dan" ostaje za uvoz.
	register_meta( 'radnik', 'dan', array( 'type' => 'string', 'description' => 'Slobodan dan (stari zapis; sada tabela wp_smena_dostupnost)', 'single' => false, 'show_in_rest' => false, 'auth_callback' => $auth ) );
}
add_action( 'init', 'smena_meta_registruj_polja', 20 );

/* -------------------------------------------------------------------------
 * Tezgarenje → Meta polja (spisak svih registrovanih polja)
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'smena-promo', 'Meta polja', 'Meta polja', 'manage_options', 'smena-meta-polja', 'smena_meta_polja_admin' );
	},
	25
);

function smena_meta_polja_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$nazivi = array( 'radnik' => 'Radnik', 'poslodavac' => 'Lokal (poslodavac)', 'oglas' => 'Oglas (smena)', 'prijava' => 'Prijava / poziv', 'ocena' => 'Ocena' );
	echo '<div class="wrap"><h1>Meta polja</h1><p>Sva meta polja aplikacije, registrovana funkcijom <code>register_meta()</code>. Vrednosti su u sopstvenim tabelama (<code>wp_smena_{tip}_meta</code>), da se ne puni <code>wp_postmeta</code>. Polja sa formi se definišu u <code>inc/fields.php</code>, interna u <code>inc/meta-polja.php</code>.</p>';
	echo '<p>';
	foreach ( $nazivi as $tip => $naziv ) {
		echo '<a class="button" href="#meta-' . esc_attr( $tip ) . '">' . esc_html( $naziv ) . '</a> ';
	}
	echo '<a class="button" href="#meta-taksonomije">Taksonomije</a>';
	echo '</p>';
	foreach ( $nazivi as $tip => $naziv ) {
		$kljucevi = get_registered_meta_keys( $tip );
		$forma    = in_array( $tip, array( 'radnik', 'poslodavac', 'oglas' ), true ) ? smena_fields( $tip ) : array();
		echo '<h2 id="meta-' . esc_attr( $tip ) . '" style="margin-top:28px">' . esc_html( $naziv ) . ' <span class="description">(' . count( $kljucevi ) . ' polja · tabela ' . esc_html( smena_meta_tabela( $tip ) ) . ')</span></h2>';
		echo '<table class="widefat striped smena-meta-tabela"><thead><tr><th style="width:200px">Ključ</th><th>Opis</th><th style="width:90px">Tip</th><th style="width:150px">Gde se unosi</th></tr></thead><tbody>';
		foreach ( $kljucevi as $kljuc => $a ) {
			$gde = 'interno (aplikacija)';
			if ( isset( $forma[ $kljuc ] ) ) {
				$gde = ! empty( $forma[ $kljuc ]['admin'] ) ? 'administrator' : ( 'raspored' === smena_field_ekran( $forma[ $kljuc ] ) ? 'Moj raspored' : 'forma (profil / oglas)' );
			}
			echo '<tr><td><code>' . esc_html( $kljuc ) . '</code></td><td>' . esc_html( $a['description'] ) . '</td><td>' . esc_html( $a['type'] ) . ( empty( $a['single'] ) ? ' (više)' : '' ) . '</td><td>' . esc_html( $gde ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	// Taksonomije: polja čije su vrednosti pojmovi (uređuju se u administraciji).
	echo '<h2 id="meta-taksonomije" style="margin-top:28px">Taksonomije <span class="description">(vrednosti su pojmovi · tabele wp_terms, wp_term_taxonomy, wp_term_relationships)</span></h2>';
	echo '<table class="widefat striped smena-meta-tabela"><thead><tr><th style="width:200px">Taksonomija</th><th>Polje u formi</th><th style="width:90px">Pojmova</th><th style="width:150px">Uređivanje</th></tr></thead><tbody>';
	foreach ( smena_taksonomije() as $tax => $t ) {
		$polja = array();
		foreach ( smena_tax_polja() as $tip => $mapa ) {
			foreach ( $mapa as $kljuc => $def ) {
				if ( $def[0] === $tax ) {
					$polja[] = ( isset( $nazivi[ $tip ] ) ? $nazivi[ $tip ] : $tip ) . ': ' . $kljuc . ( $def[1] ? '' : ' (više)' );
				}
			}
		}
		$link = admin_url( 'edit-tags.php?taxonomy=' . $tax . '&post_type=' . $t['tipovi'][0] );
		echo '<tr><td><code>' . esc_html( $tax ) . '</code> ' . esc_html( $t['mnozina'] ) . '</td><td>' . esc_html( implode( ' · ', $polja ) ) . '</td><td>' . (int) wp_count_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) ) . '</td><td><a href="' . esc_url( $link ) . '">Uredi pojmove</a></td></tr>';
	}
	echo '</tbody></table>';
	echo '</div>';
}
