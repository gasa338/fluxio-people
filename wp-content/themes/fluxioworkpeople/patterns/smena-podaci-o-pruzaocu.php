<?php
/**
 * Title: Tezgarenje – Podaci o pružaocu usluge
 * Slug: fluxioworkpeople/smena-podaci-o-pruzaocu
 * Categories: smena
 * Post Types: page
 * Description: Podaci o firmi po Zakonu o elektronskoj trgovini (zakonska stranica, modul pravno/). Podaci se upisuju u Tezgarenje → Pravni podaci.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_u = fn( $slug ) => esc_url( smena_b_url( $slug ) );

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_p( 'Pravne informacije', 'smena-nadnaslov' )
	. smena_b_naslov( 'Podaci o pružaocu usluge', 1, 'smena-display' )
	. smena_b_p( 'Ko stoji iza aplikacije Tezgarenje i kako da nas kontaktiraš.', 'smena-uvod' ),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_lista(
		array(
			'<strong>Poslovno ime:</strong> [smena_firma polje="naziv"]',
			'<strong>Sedište:</strong> [smena_firma polje="sediste"]',
			'<strong>Matični broj:</strong> [smena_firma polje="maticni_broj"]',
			'<strong>PIB:</strong> [smena_firma polje="pib"]',
			'<strong>Registar:</strong> [smena_firma polje="registar"]',
			'<strong>Imejl:</strong> [smena_firma polje="email"]',
			'<strong>Telefon:</strong> [smena_firma polje="telefon"]',
			'<strong>Zaštita podataka o ličnosti:</strong> [smena_firma polje="email_podaci"]',
		),
		'smena-podaci-lista'
	)
	. smena_b_p( 'Usluga: Tezgarenje – onlajn aplikacija za posao u ugostiteljstvu (oglasi za smene, profili radnika i lokala, čet, ocene). Realizacija aplikacije: ' . esc_html( SMENA_FIRMA ) . '.' )
	. smena_b_naslov( 'Pravila korišćenja', 2 )
	. smena_b_lista(
		array(
			'<a href="' . $smena_u( 'uslovi-koriscenja' ) . '">Uslovi korišćenja</a>',
			'<a href="' . $smena_u( 'politika-privatnosti' ) . '">Politika privatnosti</a>',
			'<a href="' . $smena_u( 'politika-kolacica' ) . '">Politika kolačića</a>',
			'<a href="' . $smena_u( 'uslovi-pretplate' ) . '">Uslovi pretplate i plaćanja</a>',
			'<a href="' . $smena_u( 'ocene' ) . '">Pravila i ocene</a>',
		)
	)
	. smena_b_p( 'Pitanja, prigovori i reklamacije: [smena_firma polje="email"] ili <a href="' . $smena_u( 'kontakt' ) . '">kontakt forma</a>.' ),
	'smena-pravno'
);
