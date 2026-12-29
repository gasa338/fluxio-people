<?php
/**
 * Title: Tezgarenje – Kako funkcioniše
 * Slug: fluxioworkpeople/smena-kako-funkcionise
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: Vodič kroz aplikaciju za radnike i poslodavce: profil, prijava, dogovor, potvrda, ocene, penali, pretplata.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'Vodič', 'smena-nadnaslov' )
		. smena_b_naslov( 'Kako funkcioniše Tezgarenje', 1, 'smena-display' )
		. smena_b_p( 'Tezgarenje je berza poslova i berza radnika za ugostiteljstvo. Radnici prave besplatan profil i biraju smene, lokali objavljuju oglase i pozivaju radnike, a ceo dogovor – od prve poruke do ocene posle rada – ostaje na jednom mestu.', 'smena-uvod' ),
		'dogovor.svg',
		'Dogovor u četu i smena koju su potvrdile obe strane'
	),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Za radnike: kako da nađeš smenu', 2, 'smena-naslov-sekcije' )
	. smena_b_lista(
		array(
			'<strong>Napravi profil</strong>Upiši zanimanje, specijalnosti (npr. riba, kokteli, proslave), iskustvo, grad i očekivanu dnevnicu.',
			'<strong>Označi slobodne dane</strong>Kalendar dostupnosti za ovu nedelju i ovaj mesec. Po njemu te lokali pronalaze na berzi radnika.',
			'<strong>Prijavi se ili prihvati poziv</strong>Na berzi poslova vidiš termin, lokal, ocenu lokala i zaradu. Prijava je bez obaveze.',
			'<strong>Potvrdi, odradi, oceni</strong>Kada se dogovorite, oboje potvrđujete smenu. Posle rada ocenjuješ lokal, a lokal tebe.',
		),
		'smena-koraci',
		true
	)
	. smena_b_dugmad( array( array( 'Napravi besplatan profil', smena_b_url( 'registracija', array( 'uloga' => 'radnik' ) ) ) ) )
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Za poslodavce: kako da nađete radnike', 2, 'smena-naslov-sekcije' )
	. smena_b_lista(
		array(
			'<strong>Profil lokala</strong>Tip lokala, kuhinja, adresa i događaji koje organizujete. Radnici vide s kim rade pre prijave.',
			'<strong>Objavite smenu</strong>Datum, radno vreme, broj ljudi, naknada i uslovi. Oglas se odmah pojavljuje na berzi poslova.',
			'<strong>Ili pozovite radnika</strong>Na berzi radnika filtrirate po zanimanju, gradu i slobodnim danima i šaljete poziv direktno.',
			'<strong>Dogovor i ocena</strong>Detalji idu kroz čet, smena važi kad je obe strane potvrde, a posle rada ocenjujete radnika.',
		),
		'smena-koraci',
		true
	)
	. smena_b_dugmad( array( array( 'Registruj lokal', smena_b_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ) ) ),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Od prijave do potvrđene smene', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Svaka prijava i svaki poziv prolaze kroz iste jasne korake, pa obe strane uvek znaju na čemu su:', 'smena-uvod' )
	. smena_b_lista(
		array(
			'<strong>Čeka odgovor</strong> – prijava ili poziv je poslat, druga strana odlučuje.',
			'<strong>Dogovor</strong> – ponuda je prihvaćena, detalje usklađujete u četu.',
			'<strong>Potvrđena</strong> – obe strane su potvrdile smenu i ona je obavezujuća.',
			'<strong>Završena</strong> – posle datuma smene, uz obavezno ocenjivanje u oba smera.',
		),
		'smena-lista-check'
	)
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_kolone(
		array(
			smena_b_ikona( 'star' )
			. smena_b_naslov( 'Ocene i redosled', 3 )
			. smena_b_p( 'Ocenjivanje je obavezno: dok ne oceniš završenu smenu, ne možeš da se prijaviš na novu niti da objaviš novi oglas. Berze su sortirane po prosečnoj oceni – pretplata ni plaćena oznaka ne podižu profil iznad bolje ocenjenih.' ),
			smena_b_ikona( 'smene' )
			. smena_b_naslov( 'Otkazivanje i penali', 3 )
			. smena_b_p( 'Pre potvrde svako može da odbije ili povuče ponudu bez posledica. Otkazivanje potvrđene smene traži razlog i beleži se na profilu, kao i nedolazak. Posle ' . (int) SMENA_PENAL_LIMIT . ' prekršaja nalog se privremeno ograničava – i za radnike i za lokale.' ),
			smena_b_ikona( 'novac' )
			. smena_b_naslov( 'Cena', 3 )
			. smena_b_p( 'Za radnike je Tezgarenje besplatno. Lokali plaćaju mesečnu pretplatu (pouzećem ili uplatom na račun), bez automatskog skidanja novca i sa mogućnošću otkazivanja. <a href="' . esc_url( smena_b_url( 'pretplata' ) ) . '">Pogledaj pretplatu</a>.' ),
		)
	),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Imaš još pitanja?', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Odgovore o pretplati, ocenama, penalima i zaštiti podataka skupili smo na jednom mestu.', 'smena-uvod' )
	. smena_b_dugmad(
		array(
			array( 'Česta pitanja', smena_b_url( 'cesta-pitanja' ) ),
			array( 'Piši nam', smena_b_url( 'kontakt' ), true ),
		)
	),
	'smena-cta-traka'
);
