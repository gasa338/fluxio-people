<?php
/**
 * Čet – baza: tabele, instalacija, prenos starih poruka, brisanje uz profile i oglase.
 *
 * Deo modula chat/ (vidi chat/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Tabele
 * ---------------------------------------------------------------------- */

function smena_chat_tabela_razgovori() {
	global $wpdb;
	return $wpdb->prefix . 'smena_chat_razgovori';
}

function smena_chat_tabela_poruke() {
	global $wpdb;
	return $wpdb->prefix . 'smena_chat_poruke';
}

/**
 * Napravi tabele i prenesi stare poruke (CPT "poruka") – poziva se pri nadogradnji baze.
 */
function smena_chat_instaliraj() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$r       = smena_chat_tabela_razgovori();
	$p       = smena_chat_tabela_poruke();

	dbDelta(
		"CREATE TABLE {$r} (
  id bigint(20) unsigned NOT NULL auto_increment,
  radnik_id bigint(20) unsigned NOT NULL default '0',
  poslodavac_id bigint(20) unsigned NOT NULL default '0',
  oglas_id bigint(20) unsigned NOT NULL default '0',
  prijava_id bigint(20) unsigned NOT NULL default '0',
  poslednja_id bigint(20) unsigned NOT NULL default '0',
  procitao_radnik bigint(20) unsigned NOT NULL default '0',
  procitao_poslodavac bigint(20) unsigned NOT NULL default '0',
  mejl_radnik datetime default NULL,
  mejl_poslodavac datetime default NULL,
  kreirano datetime NOT NULL,
  azurirano datetime NOT NULL,
  uvoz varchar(64) NOT NULL default '',
  PRIMARY KEY  (id),
  UNIQUE KEY par_oglas (radnik_id,poslodavac_id,oglas_id),
  KEY radnik (radnik_id,azurirano),
  KEY poslodavac (poslodavac_id,azurirano),
  KEY oglas (oglas_id)
) {$charset};"
	);
	dbDelta(
		"CREATE TABLE {$p} (
  id bigint(20) unsigned NOT NULL auto_increment,
  razgovor_id bigint(20) unsigned NOT NULL default '0',
  od varchar(12) NOT NULL default '',
  tip varchar(20) NOT NULL default 'tekst',
  tekst text NOT NULL,
  iznos int(10) unsigned default NULL,
  kreirano datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY razgovor (razgovor_id,id)
) {$charset};"
	);

	// Prenos starih poruka (CPT "poruka") u nove tabele.
	$stare = get_posts( array( 'post_type' => 'poruka', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'ASC' ) );
	foreach ( $stare as $post ) {
		$radnik     = (int) smena_meta( $post->ID, 'radnik_id' );
		$poslodavac = (int) smena_meta( $post->ID, 'poslodavac_id' );
		$od         = 'poslodavac' === smena_meta( $post->ID, 'od' ) ? 'poslodavac' : 'radnik';
		if ( $radnik && $poslodavac ) {
			$razgovor = smena_chat_razgovor( $radnik, $poslodavac, 0, true );
			smena_chat_upisi( $razgovor['id'], $od, 'tekst', $post->post_content, null, $post->post_date, false );
		}
		wp_delete_post( $post->ID, true );
	}
}
add_action( 'smena_db_instalacija', 'smena_chat_instaliraj' );

/* -------------------------------------------------------------------------
 * Brisanje i JS
 * ---------------------------------------------------------------------- */

/**
 * Brisanje radnika, lokala ili oglasa briše i njihove razgovore i poruke.
 */
function smena_chat_obrisi_za( $kolona, $id ) {
	global $wpdb;
	if ( ! in_array( $kolona, array( 'radnik_id', 'poslodavac_id', 'oglas_id' ), true ) ) {
		return;
	}
	$t   = smena_chat_tabela_razgovori();
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE {$kolona} = %d", $id ) ); // phpcs:ignore WordPress.DB
	if ( $ids ) {
		$lista = implode( ',', array_map( 'intval', $ids ) );
		$wpdb->query( 'DELETE FROM ' . smena_chat_tabela_poruke() . " WHERE razgovor_id IN ({$lista})" ); // phpcs:ignore WordPress.DB
		$wpdb->query( "DELETE FROM {$t} WHERE id IN ({$lista})" ); // phpcs:ignore WordPress.DB
	}
}
add_action(
	'deleted_post',
	function ( $post_id, $post ) {
		if ( $post && in_array( $post->post_type, array( 'radnik', 'poslodavac', 'oglas' ), true ) ) {
			smena_chat_obrisi_za( $post->post_type . '_id', $post_id );
		}
	},
	10,
	2
);

/**
 * JS četa samo na stranici Poruke.
 */
