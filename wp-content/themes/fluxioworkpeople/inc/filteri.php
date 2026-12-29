<?php
/**
 * Filteri javnih lista (berza poslova, berza radnika, lokali) i brza pretraga u hero delu.
 *
 * Pravila:
 *  - svaki filter sa opcijama je VIŠESTRUKI izbor (?zanimanje[]=konobar&zanimanje[]=sanker) – rezultat ima BAR JEDNU izabranu vrednost;
 *  - termin se bira samo po DATUMU (?datum[]=2026-12-19&datum[]=2026-12-20), bez sati;
 *  - lokacija (grad) se filtrira samo na berzi poslova (radniku je bitna) i u listi lokala; poslodavcu na berzi radnika nije potrebna.
 *
 * Stari linkovi sa jednom vrednošću (?zanimanje=konobar&datum=2026-12-19) i dalje rade.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Broj dana koji se nude u izboru datuma (danas + 13).
 */
function smena_filter_broj_dana() {
	return (int) apply_filters( 'smena_filter_broj_dana', 14 );
}

/**
 * Višestruki izbor iz adrese: samo dozvoljene vrednosti, bez duplikata.
 *
 *   smena_get_lista( 'zanimanje', smena_zanimanja() ) → [ 'konobar', 'sanker' ]
 */
function smena_get_lista( $kljuc, $dozvoljeno ) {
	// phpcs:disable WordPress.Security.NonceVerification -- javna GET pretraga.
	if ( ! isset( $_GET[ $kljuc ] ) ) {
		return array();
	}
	$vrednosti = is_array( $_GET[ $kljuc ] ) ? wp_unslash( $_GET[ $kljuc ] ) : explode( ',', (string) wp_unslash( $_GET[ $kljuc ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// phpcs:enable
	$out = array();
	foreach ( $vrednosti as $v ) {
		$v = sanitize_key( (string) $v );
		if ( '' !== $v && isset( $dozvoljeno[ $v ] ) ) {
			$out[ $v ] = $v;
		}
	}
	return array_values( $out );
}

/**
 * Izabrani datumi iz adrese (?datum[]=…): samo ispravni datumi od danas, najviše 31.
 */
function smena_get_datumi( $kljuc = 'datum' ) {
	// phpcs:disable WordPress.Security.NonceVerification -- javna GET pretraga.
	if ( ! isset( $_GET[ $kljuc ] ) ) {
		return array();
	}
	$vrednosti = is_array( $_GET[ $kljuc ] ) ? wp_unslash( $_GET[ $kljuc ] ) : explode( ',', (string) wp_unslash( $_GET[ $kljuc ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// phpcs:enable
	$danas = current_time( 'Y-m-d' );
	$out   = array();
	foreach ( $vrednosti as $v ) {
		$v = (string) $v;
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) && $v >= $danas && checkdate( (int) substr( $v, 5, 2 ), (int) substr( $v, 8, 2 ), (int) substr( $v, 0, 4 ) ) ) {
			$out[ $v ] = $v;
		}
	}
	ksort( $out );
	return array_slice( array_values( $out ), 0, 31 );
}

/**
 * Datumi koji se nude u izboru: [ 'Y-m-d' => 'Danas' | 'Sutra' | 'Pet, 19.12.' ].
 */
function smena_filter_datumi_ponuda() {
	$out = array();
	foreach ( smena_next_dates( smena_filter_broj_dana() ) as $i => $datum ) {
		$out[ $datum ] = 0 === $i ? 'Danas' : ( 1 === $i ? 'Sutra' : smena_datum_kratko( $datum ) );
	}
	return $out;
}

/**
 * Meta uslov "polje ima BAR JEDNU od vrednosti".
 * Radi i za polje sa jednom vrednošću ('konobar') i za listu (serijalizovan niz ["konobar","sanker"]).
 *
 *   $meta[] = smena_meta_jedno_od( 'zanimanje', array( 'konobar', 'sanker' ) );
 */
function smena_meta_jedno_od( $kljuc, $vrednosti, $i_kljuc = '' ) {
	$uslov = array( 'relation' => 'OR' );
	foreach ( (array) $vrednosti as $v ) {
		$uslov[] = array( 'key' => $kljuc, 'value' => $v );
		$uslov[] = array( 'key' => $kljuc, 'value' => '"' . $v . '"', 'compare' => 'LIKE' );
		if ( $i_kljuc ) { // Npr. i u specijalizacijama radnika.
			$uslov[] = array( 'key' => $i_kljuc, 'value' => '"' . $v . '"', 'compare' => 'LIKE' );
		}
	}
	return $uslov;
}

/**
 * Zanimanja oglasa kao lista. Oglas može tražiti jednu osobu za više poslova istovremeno (npr. šank i sala).
 * Stari oglasi imaju jedno zanimanje kao tekst.
 */
function smena_oglas_zanimanja( $oglas_id ) {
	return array_values( array_filter( (array) smena_meta( $oglas_id, 'zanimanje', array() ) ) );
}

/**
 * Zanimanja oglasa za prikaz: "Šanker + Konobar".
 */
function smena_oglas_zanimanja_tekst( $oglas_id ) {
	return implode( ' + ', array_map( fn( $z ) => smena_label( smena_zanimanja(), $z ), smena_oglas_zanimanja( $oglas_id ) ) );
}

/**
 * Da li je oglas za ovog radnika: bar jedno zanimanje sa oglasa mora biti u profilu radnika
 * (kuvar ne može da se prijavi na oglas za šankera). Oglas bez upisanog zanimanja je za svakog.
 */
function smena_oglas_za_radnika( $oglas_id, $radnik_id ) {
	$trazi = smena_oglas_zanimanja( $oglas_id );
	if ( ! $trazi ) {
		return true;
	}
	$ima = array_filter( (array) smena_meta( $radnik_id, 'zanimanje', array() ) );
	return (bool) array_intersect( $trazi, $ima );
}

/**
 * Za prijavljenog radnika: poruka "Ovaj oglas nije za tebe" ako oglas traži drugo zanimanje.
 * Prazno = oglas je za njega (ili korisnik nije radnik).
 *
 * @return array{ trazi: string, ima: string, ima_lista: string[] }|array{}
 */
function smena_oglas_nije_za_mene( $oglas_id ) {
	$radnik = smena_current_profile_id();
	if ( 'radnik' !== smena_current_role() || ! $radnik || smena_oglas_za_radnika( $oglas_id, $radnik ) ) {
		return array();
	}
	$ima = array_values( array_filter( (array) smena_meta( $radnik, 'zanimanje', array() ) ) );
	return array(
		'trazi'     => smena_oglas_zanimanja_tekst( $oglas_id ),
		'ima'       => implode( ', ', array_map( fn( $z ) => smena_label( smena_zanimanja(), $z ), $ima ) ),
		'ima_lista' => $ima,
	);
}

/**
 * Dugme na kartici oglasa: "Prijavi se" ili, ako oglas traži drugo zanimanje, prigušeno "Nije za tebe".
 */
function smena_oglas_dugme_tekst( $oglas_id ) {
	return smena_oglas_nije_za_mene( $oglas_id ) ? 'Nije za tebe' : 'Prijavi se';
}

/**
 * CSS klasa dugmeta na kartici (prigušeno kad oglas nije za radnika).
 */
function smena_oglas_dugme_klasa( $oglas_id ) {
	return smena_oglas_nije_za_mene( $oglas_id ) ? 'smena-apply is-nije' : 'smena-apply';
}

/**
 * Da li je radnik dostupan i za stalno zaposlenje.
 */
function smena_radnik_stalno( $radnik_id ) {
	return (bool) smena_meta( $radnik_id, 'stalno' );
}

/**
 * Broj aktivnih filtera (za dugme "Filteri (3)" na mobilnom).
 */
function smena_filter_broj_aktivnih( $filters ) {
	$broj = 0;
	foreach ( $filters as $k => $v ) {
		if ( in_array( $k, array( 'sort', 'q', 'za_radnika', 'prikaz' ), true ) ) {
			continue;
		}
		if ( 'cena' === $k ) {
			$broj += $v ? 1 : 0; // Opseg cene je jedan filter.
			continue;
		}
		$broj += is_array( $v ) ? count( $v ) : ( '' !== (string) $v ? 1 : 0 );
	}
	return $broj;
}

/* -------------------------------------------------------------------------
 * Cena rada (klizač u filterima)
 *
 *  - Poslovi: "naknada po smeni" (meta naknada_smena) – da bi se oglasi mogli porediti:
 *      po smeni / dnevnica → iznos; po satu → iznos × sati smene; mesečno → ne ulazi u klizač.
 *  - Radnici: tražena dnevnica (meta dnevnica).
 *  - Klizač vide samo oni koji smeju da vide iznose (naknada: prijavljeni; dnevnica: lokal sa pretplatom),
 *    inače bi filter otkrio iznose.
 * ---------------------------------------------------------------------- */

define( 'SMENA_CENA_KORAK', 500 ); // Korak klizača (RSD).

/**
 * Naknada oglasa preračunata na jednu smenu (RSD) ili 0 (mesečna plata / bez iznosa).
 */
function smena_oglas_naknada_smena( $oglas_id ) {
	$iznos = (float) smena_meta( $oglas_id, 'naknada', 0 );
	$tip   = (string) smena_meta( $oglas_id, 'naknada_tip', 'po-smeni' );
	if ( $iznos <= 0 || 'mesecno' === $tip ) {
		return 0;
	}
	if ( 'po-satu' === $tip ) {
		$sati = smena_sati( smena_meta( $oglas_id, 'vreme_od' ), smena_meta( $oglas_id, 'vreme_do' ) );
		return $sati ? (int) round( $iznos * $sati ) : 0;
	}
	return (int) round( $iznos );
}

/**
 * Upiši naknadu po smeni kad se promeni iznos, tip naknade ili radno vreme oglasa.
 */
function smena_osvezi_naknada_smena( $meta_id, $oglas_id, $kljuc ) {
	if ( in_array( $kljuc, array( 'naknada', 'naknada_tip', 'vreme_od', 'vreme_do' ), true ) ) {
		smena_update_meta( $oglas_id, 'naknada_smena', smena_oglas_naknada_smena( $oglas_id ) );
		delete_transient( 'smena_cena_opseg_poslovi' );
	}
}
add_action( 'added_oglas_meta', 'smena_osvezi_naknada_smena', 10, 3 );
add_action( 'updated_oglas_meta', 'smena_osvezi_naknada_smena', 10, 3 );
add_action(
	'updated_radnik_meta',
	function ( $meta_id, $id, $kljuc ) {
		if ( in_array( $kljuc, array( 'dnevnica', 'dnevnica_do', 'dnevnice' ), true ) ) {
			delete_transient( 'smena_cena_opseg_radnici' );
		}
	},
	10,
	3
);

/**
 * Jednokratno: naknada po smeni za postojeće oglase.
 */
add_action(
	'init',
	function () {
		if ( get_option( 'smena_naknada_smena_v1' ) || ! function_exists( 'smena_meta_tabela' ) ) {
			return;
		}
		foreach ( smena_upit_ids( array( 'post_type' => 'oglas', 'post_status' => 'any' ) ) as $id ) {
			smena_update_meta( $id, 'naknada_smena', smena_oglas_naknada_smena( $id ) );
		}
		update_option( 'smena_naknada_smena_v1', 1 );
	},
	30
);

/**
 * Opseg klizača [ min, max ] iz stvarnih iznosa (zaokruženo na korak), keš 1 sat.
 * $tip: 'poslovi' (naknada po smeni otvorenih oglasa) | 'radnici' (dnevnica).
 */
function smena_cena_opseg( $tip ) {
	$kes = get_transient( 'smena_cena_opseg_' . $tip );
	if ( is_array( $kes ) ) {
		return $kes;
	}
	global $wpdb;
	$post_tip = 'poslovi' === $tip ? 'oglas' : 'radnik';
	$kljuc    = 'poslovi' === $tip ? 'naknada_smena' : 'dnevnica';
	$tabela   = smena_meta_tabela( $post_tip );
	$kolona   = smena_meta_kolona( $post_tip );
	$kljucevi = 'poslovi' === $tip ? array( 'naknada_smena' ) : array( 'dnevnica', 'dnevnica_do' ); // Radnici: od najmanje do najveće dnevnice.
	$red      = $wpdb->get_row( "SELECT MIN(CAST(m.meta_value AS UNSIGNED)) mn, MAX(CAST(m.meta_value AS UNSIGNED)) mx FROM {$tabela} m JOIN {$wpdb->posts} p ON p.ID = m.{$kolona} AND p.post_status = 'publish' WHERE m.meta_key IN ('" . implode( "','", array_map( 'esc_sql', $kljucevi ) ) . "') AND CAST(m.meta_value AS UNSIGNED) > 0" ); // phpcs:ignore WordPress.DB
	$k        = SMENA_CENA_KORAK;
	$opseg    = array( (int) floor( (int) ( $red ? $red->mn : 0 ) / $k ) * $k, (int) ceil( (int) ( $red ? $red->mx : 0 ) / $k ) * $k );
	if ( $opseg[1] <= $opseg[0] ) {
		$opseg = array( 0, 10000 );
	}
	set_transient( 'smena_cena_opseg_' . $tip, $opseg, HOUR_IN_SECONDS );
	return $opseg;
}

/**
 * Izabrani opseg iz adrese (?cena_od=…&cena_do=…). Prazno ako je ceo opseg (= bez filtera).
 */
function smena_get_cena( $tip ) {
	list( $min, $max ) = smena_cena_opseg( $tip );
	// phpcs:disable WordPress.Security.NonceVerification -- javna GET pretraga.
	$od = isset( $_GET['cena_od'] ) ? absint( $_GET['cena_od'] ) : $min;
	$do = isset( $_GET['cena_do'] ) ? absint( $_GET['cena_do'] ) : $max;
	// phpcs:enable
	$od = max( $min, min( $od, $max ) );
	$do = max( $od, min( $do, $max ) );
	return ( $od <= $min && $do >= $max ) ? array() : array( $od, $do );
}

/* -------------------------------------------------------------------------
 * Dnevnica radnika po zanimanju (polje "dnevnice"): raspon od–do
 * ---------------------------------------------------------------------- */

/**
 * Dnevnice po zanimanju [ 'barmen' => 5000, 'konobar' => 10000 ] (stari profil: jedna dnevnica za sva zanimanja).
 */
function smena_radnik_dnevnice( $radnik_id ) {
	$d = smena_meta( $radnik_id, 'dnevnice', array() );
	if ( is_array( $d ) && $d ) {
		return array_map( 'intval', $d );
	}
	$stara = (int) smena_meta( $radnik_id, 'dnevnica', 0 );
	return $stara ? array_fill_keys( (array) smena_meta( $radnik_id, 'zanimanje', array( '' ) ), $stara ) : array();
}

/**
 * Raspon [ od, do ] ili prazno.
 */
function smena_radnik_raspon( $radnik_id ) {
	$d = array_filter( smena_radnik_dnevnice( $radnik_id ) );
	return $d ? array( min( $d ), max( $d ) ) : array();
}

/**
 * "5.000 RSD" ili "5.000–10.000 RSD" (prazno ako nema dnevnice).
 */
function smena_radnik_raspon_tekst( $radnik_id ) {
	$r = smena_radnik_raspon( $radnik_id );
	if ( ! $r ) {
		return '';
	}
	$f = fn( $v ) => number_format( (float) $v, 0, ',', '.' );
	return $r[0] === $r[1] ? $f( $r[0] ) . ' RSD' : $f( $r[0] ) . '–' . $f( $r[1] ) . ' RSD';
}

/**
 * Jednokratno: "dnevnica do" za postojeće radnike (= jedina dnevnica koju su imali).
 */
add_action(
	'init',
	function () {
		if ( get_option( 'smena_dnevnica_do_v1' ) ) {
			return;
		}
		foreach ( smena_upit_ids( array( 'post_type' => 'radnik', 'post_status' => 'any' ) ) as $id ) {
			$d = (int) smena_meta( $id, 'dnevnica', 0 );
			if ( $d && ! smena_meta( $id, 'dnevnica_do' ) ) {
				smena_update_meta( $id, 'dnevnica_do', $d );
			}
		}
		update_option( 'smena_dnevnica_do_v1', 1 );
		delete_transient( 'smena_cena_opseg_radnici' );
	},
	31
);

/**
 * Posle uvoza radnika: raspon dnevnice iz kolone "dnevnice" (po zanimanju) ili "dnevnica" (jedna).
 */
add_action(
	'smena_uvezen_red',
	function ( $id, $tip ) {
		if ( 'radnik' !== $tip ) {
			return;
		}
		$d = array_filter( array_map( 'intval', (array) smena_meta( $id, 'dnevnice', array() ) ) );
		if ( $d ) {
			smena_update_meta( $id, 'dnevnica', min( $d ) );
			smena_update_meta( $id, 'dnevnica_do', max( $d ) );
		} elseif ( smena_meta( $id, 'dnevnica' ) ) {
			smena_update_meta( $id, 'dnevnica_do', (int) smena_meta( $id, 'dnevnica' ) );
		}
		delete_transient( 'smena_cena_opseg_radnici' );
	},
	10,
	2
);
