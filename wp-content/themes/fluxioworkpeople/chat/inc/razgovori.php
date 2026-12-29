<?php
/**
 * Čet – razgovori i poruke: pronalaženje, lista, čišćenje teksta, upis, pročitano, ograničenje brzine.
 *
 * Deo modula chat/ (vidi chat/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Razgovori
 * ---------------------------------------------------------------------- */

/**
 * Razgovor za par radnik + lokal + oglas (0 = opšti razgovor bez oglasa).
 * $napravi = true pravi razgovor ako ne postoji. Vraća niz (red iz tabele) ili null.
 */
function smena_chat_razgovor( $radnik_id, $poslodavac_id, $oglas_id = 0, $napravi = false ) {
	global $wpdb;
	$t   = smena_chat_tabela_razgovori();
	$red = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE radnik_id = %d AND poslodavac_id = %d AND oglas_id = %d", $radnik_id, $poslodavac_id, $oglas_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	if ( $red || ! $napravi ) {
		return $red;
	}
	$sada = current_time( 'mysql' );
	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$t,
		array(
			'radnik_id'     => (int) $radnik_id,
			'poslodavac_id' => (int) $poslodavac_id,
			'oglas_id'      => (int) $oglas_id,
			'prijava_id'    => $oglas_id ? smena_chat_nadji_prijavu( $oglas_id, $radnik_id ) : 0,
			'kreirano'      => $sada,
			'azurirano'     => $sada,
		)
	);
	return smena_chat_razgovor_po_id( (int) $wpdb->insert_id );
}

function smena_chat_razgovor_po_id( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . smena_chat_tabela_razgovori() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
}

/**
 * Aktivna (ili poslednja) prijava radnika za oglas.
 */
function smena_chat_nadji_prijavu( $oglas_id, $radnik_id ) {
	$ids = smena_get_prijave( array( 'oglas_id' => $oglas_id, 'radnik_id' => $radnik_id ) );
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Uloga trenutnog korisnika u razgovoru ('radnik' | 'poslodavac') ili '' ako nije učesnik.
 */
function smena_chat_moja_uloga( $razgovor ) {
	$role    = smena_current_role();
	$profile = smena_current_profile_id();
	if ( ! $razgovor || ! $role || ! $profile ) {
		return '';
	}
	return (int) $razgovor[ $role . '_id' ] === $profile ? $role : '';
}

/**
 * Proveri par "sa koga" + oglas za trenutnog korisnika (pre nego što razgovor postoji).
 * Vraća [ radnik_id, poslodavac_id, oglas_id ] ili WP_Error.
 */
function smena_chat_proveri_par( $sa, $oglas_id ) {
	$role    = smena_current_role();
	$profile = smena_current_profile_id();
	$sa      = (int) $sa;
	$oglas_id = (int) $oglas_id;
	$druga   = 'radnik' === $role ? 'poslodavac' : 'radnik';

	if ( ! $role || ! $profile || $druga !== get_post_type( $sa ) || 'publish' !== get_post_status( $sa ) ) {
		return new WP_Error( 'smena_chat', 'Razgovor nije dostupan.', array( 'status' => 403 ) );
	}
	$radnik     = 'radnik' === $role ? $profile : $sa;
	$poslodavac = 'poslodavac' === $role ? $profile : $sa;
	if ( $oglas_id && ( 'oglas' !== get_post_type( $oglas_id ) || (int) smena_meta( $oglas_id, 'poslodavac_id' ) !== $poslodavac ) ) {
		return new WP_Error( 'smena_chat', 'Oglas ne pripada ovom lokalu.', array( 'status' => 403 ) );
	}
	return array( $radnik, $poslodavac, $oglas_id );
}

/**
 * Razgovori profila, najnoviji prvo: niz redova + 'neprocitano' (broj) + 'poslednja' (red poruke).
 */
function smena_chat_razgovori( $profile_id, $role ) {
	global $wpdb;
	$t   = smena_chat_tabela_razgovori();
	$p   = smena_chat_tabela_poruke();
	$kol = 'radnik' === $role ? 'radnik_id' : 'poslodavac_id';
	$pro = 'radnik' === $role ? 'procitao_radnik' : 'procitao_poslodavac';
	// phpcs:disable WordPress.DB -- imena kolona su iz bele liste iznad.
	$redovi = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT r.*, pp.tekst AS poslednja_tekst, pp.od AS poslednja_od, pp.tip AS poslednja_tip, pp.kreirano AS poslednja_kreirano,
			 ( SELECT COUNT(*) FROM {$p} n WHERE n.razgovor_id = r.id AND n.id > r.{$pro} AND n.od <> %s ) AS neprocitano
			 FROM {$t} r LEFT JOIN {$p} pp ON pp.id = r.poslednja_id
			 WHERE r.{$kol} = %d AND r.poslednja_id > 0
			 ORDER BY r.azurirano DESC LIMIT 200",
			$role,
			$profile_id
		),
		ARRAY_A
	);
	// phpcs:enable
	return $redovi ? $redovi : array();
}

/**
 * Ukupan broj nepročitanih poruka (bedž u navigaciji).
 */
function smena_broj_neprocitanih( $profile_id, $role ) {
	return array_sum( array_map( 'intval', wp_list_pluck( smena_chat_razgovori( $profile_id, $role ), 'neprocitano' ) ) );
}

/* -------------------------------------------------------------------------
 * Poruke
 * ---------------------------------------------------------------------- */

/**
 * Očisti tekst poruke. Vraća čist tekst ili WP_Error.
 * Dozvoljen je samo običan tekst – bez HTML-a, koda, fajlova i slika.
 */
function smena_chat_ocisti( $tekst ) {
	$tekst = wp_check_invalid_utf8( (string) $tekst, true );
	if ( preg_match( '#data:[a-z]+/[a-z0-9.+-]+;base64,#i', $tekst ) || preg_match( '#[A-Za-z0-9+/=]{300,}#', $tekst ) ) {
		return new WP_Error( 'smena_chat', 'Fajlovi i slike se ne mogu slati u četu. Pošalji samo tekst.', array( 'status' => 400 ) );
	}
	$tekst = wp_strip_all_tags( $tekst );                                       // HTML, <script>, <?php … → uklonjeno.
	$tekst = preg_replace( '/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $tekst ); // Kontrolni i skriveni znakovi.
	$tekst = preg_replace( "/\r\n?/", "\n", $tekst );
	$tekst = preg_replace( "/\n{3,}/", "\n\n", $tekst );
	$tekst = trim( $tekst );
	if ( '' === $tekst ) {
		return new WP_Error( 'smena_chat', 'Poruka je prazna.', array( 'status' => 400 ) );
	}
	if ( mb_strlen( $tekst ) > SMENA_CHAT_MAX_ZNAKOVA ) {
		return new WP_Error( 'smena_chat', 'Poruka je duža od ' . SMENA_CHAT_MAX_ZNAKOVA . ' znakova.', array( 'status' => 400 ) );
	}
	return $tekst;
}

/**
 * Upiši poruku (ili sistemski događaj) u razgovor. Vraća ID poruke.
 *
 * @param string $od  'radnik' | 'poslodavac' | 'sistem'
 * @param string $tip 'tekst' | 'cena' | 'prihvatio' | 'odbio' | 'potvrdjeno' | 'info'
 */
function smena_chat_upisi( $razgovor_id, $od, $tip, $tekst, $iznos = null, $kada = '', $obavesti = true ) {
	global $wpdb;
	$kada = $kada ? $kada : current_time( 'mysql' );
	$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		smena_chat_tabela_poruke(),
		array(
			'razgovor_id' => (int) $razgovor_id,
			'od'          => in_array( $od, array( 'radnik', 'poslodavac', 'sistem' ), true ) ? $od : 'sistem',
			'tip'         => sanitize_key( $tip ),
			'tekst'       => (string) $tekst,
			'iznos'       => null === $iznos ? null : (int) $iznos,
			'kreirano'    => $kada,
		)
	);
	$id   = (int) $wpdb->insert_id;
	$izm  = array( 'poslednja_id' => $id, 'azurirano' => $kada );
	if ( in_array( $od, array( 'radnik', 'poslodavac' ), true ) ) {
		$izm[ 'procitao_' . $od ] = $id; // Pošiljalac je svoju poruku "pročitao".
	}
	$wpdb->update( smena_chat_tabela_razgovori(), $izm, array( 'id' => (int) $razgovor_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	if ( $obavesti ) {
		smena_chat_obavesti( (int) $razgovor_id, $od, $tip, $tekst );
	}
	do_action( 'smena_chat_poruka', $id, $razgovor_id, $od, $tip );
	return $id;
}

/**
 * Poruke razgovora posle ID-a $posle (za osvežavanje), najviše 200.
 */
function smena_chat_poruke( $razgovor_id, $posle = 0 ) {
	global $wpdb;
	$redovi = $wpdb->get_results( // phpcs:ignore WordPress.DB
		$wpdb->prepare( 'SELECT id, od, tip, tekst, iznos, kreirano FROM ' . smena_chat_tabela_poruke() . ' WHERE razgovor_id = %d AND id > %d ORDER BY id ASC LIMIT 200', $razgovor_id, $posle ), // phpcs:ignore WordPress.DB.PreparedSQL
		ARRAY_A
	);
	return $redovi ? $redovi : array();
}

/**
 * Označi razgovor kao pročitan do poslednje poruke.
 */
function smena_chat_procitano( $razgovor, $role ) {
	global $wpdb;
	if ( $razgovor && (int) $razgovor[ 'procitao_' . $role ] < (int) $razgovor['poslednja_id'] ) {
		$wpdb->update( smena_chat_tabela_razgovori(), array( 'procitao_' . $role => (int) $razgovor['poslednja_id'] ), array( 'id' => (int) $razgovor['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

/**
 * Ograničenje brzine: najviše SMENA_CHAT_LIMIT poruka u minuti po korisniku.
 */
function smena_chat_ograniceno() {
	$kljuc = 'smena_chat_limit_' . get_current_user_id();
	$broj  = (int) get_transient( $kljuc );
	if ( $broj >= SMENA_CHAT_LIMIT ) {
		return true;
	}
	set_transient( $kljuc, $broj + 1, MINUTE_IN_SECONDS );
	return false;
}

/**
 * Poruka za prikaz (JSON za JS i isti podaci za PHP).
 */
function smena_chat_za_prikaz( $p ) {
	return array(
		'id'    => (int) $p['id'],
		'od'    => $p['od'],
		'tip'   => $p['tip'],
		'tekst' => $p['tekst'],
		'iznos' => null === $p['iznos'] ? null : (int) $p['iznos'],
		'vreme' => mysql2date( get_option( 'time_format' ), $p['kreirano'] ),
		'dan'   => smena_datum_kratko( substr( $p['kreirano'], 0, 10 ) ),
	);
}
