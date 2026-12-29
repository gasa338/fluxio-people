<?php
/**
 * Title: Tezgarenje – Kontakt
 * Slug: fluxioworkpeople/smena-kontakt
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: Kontakt forma + podaci za kontakt (polja u [uglastim zagradama] popunjava vlasnik).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'Kontakt', 'smena-nadnaslov' )
		. smena_b_naslov( 'Kontaktiraj tim Tezgarenja', 1, 'smena-display' )
		. smena_b_p( 'Pitanje o nalogu, pretplati za lokal, saradnji ili problem sa nekom smenom? Napiši nam – odgovaramo na imejl koji ostaviš.', 'smena-uvod' ),
		'kontakt.svg',
		'Koverta sa porukom'
	),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_kolone(
		array(
			smena_b_naslov( 'Pošalji poruku', 2, 'smena-naslov-sekcije' )
			. smena_b_ekran( 'smena_kontakt' ),
			smena_b_ikona( 'poruke' )
			. smena_b_naslov( 'Drugi načini', 3 )
			. smena_b_p( '<strong>Imejl</strong><br>[imejl adresa]<br><br><strong>Telefon</strong><br>[broj telefona]<br><br><strong>Radno vreme podrške</strong><br>[npr. radnim danima od 9 do 17 h]', 'smena-podaci' )
			. smena_b_p( 'Pre nego što pišeš, pogledaj <a href="' . esc_url( smena_b_url( 'cesta-pitanja' ) ) . '">česta pitanja</a> – tu je odgovor na većinu pitanja o pretplati, ocenama i otkazivanju.', 'smena-sitno' ),
		),
		'smena-dva-dela'
	)
);
