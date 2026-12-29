<?php
/**
 * Title: Tezgarenje – O nama
 * Slug: fluxioworkpeople/smena-o-nama
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: Misija, vrednosti i podaci o firmi (polja u [uglastim zagradama] popunjava vlasnik).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'O nama', 'smena-nadnaslov' )
		. smena_b_naslov( 'Gradimo pošteniji način rada u ugostiteljstvu', 1, 'smena-display' )
		. smena_b_p( 'Tezgarenje je nastalo iz jednostavnog problema: lokalima ljudi trebaju odmah, a dobri radnici ne žele da posao traže po grupama i preporukama. Napravili smo mesto na kom se obe strane vide, dogovaraju i ocenjuju – otvoreno i po istim pravilima.', 'smena-uvod' ),
		'tim.svg',
		'Radnik i vlasnica lokala se rukuju'
	),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'U šta verujemo', 2, 'smena-naslov-sekcije' )
	. smena_b_kolone(
		array(
			smena_b_ikona( 'srce' )
			. smena_b_naslov( 'Poštovanje obe strane', 3 )
			. smena_b_p( 'Radnik i lokal imaju ista prava: obe strane mogu da odbiju ponudu, obe se ocenjuju i obe odgovaraju za otkazivanje.' ),
			smena_b_ikona( 'star' )
			. smena_b_naslov( 'Ocena se zaslužuje', 3 )
			. smena_b_p( 'Redosled na berzi određuje ocena iz stvarnih smena. Novac ne kupuje bolje mesto.' ),
			smena_b_ikona( 'telefon' )
			. smena_b_naslov( 'Jednostavno, na telefonu', 3 )
			. smena_b_p( 'Ugostiteljstvo se radi u pokretu. Tezgarenje je pravljeno prvo za telefon – od profila do potvrde smene.' ),
		)
	)
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_kolone(
		array(
			smena_b_naslov( 'Ko stoji iza Tezgarenja', 2, 'smena-naslov-sekcije' )
			. smena_b_p( '[Upiši par rečenica o timu: ko ste, koliko dugo ste u ugostiteljstvu ili tehnologiji i zašto ste pokrenuli Tezgarenje. Konkretna priča gradi poverenje kod korisnika i kod Google-a.]' ),
			smena_b_ikona( 'zgrada' )
			. smena_b_naslov( 'Podaci o firmi', 3 )
			. smena_b_p( '<strong>[Naziv firme]</strong><br>[Ulica i broj], [Poštanski broj] [Grad], Srbija<br>PIB: [PIB] · Matični broj: [MB]<br>Imejl: [imejl adresa]', 'smena-podaci' ),
		),
		'smena-dva-dela'
	),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Hajde da se upoznamo', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Imaš ideju, predlog ili želiš saradnju? Javi nam se.', 'smena-uvod' )
	. smena_b_dugmad(
		array(
			array( 'Kontakt', smena_b_url( 'kontakt' ) ),
			array( 'Kako funkcioniše', smena_b_url( 'kako-funkcionise' ), true ),
		)
	),
	'smena-cta-traka'
);
