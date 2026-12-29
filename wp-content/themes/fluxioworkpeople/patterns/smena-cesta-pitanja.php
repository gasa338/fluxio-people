<?php
/**
 * Title: Tezgarenje – Česta pitanja
 * Slug: fluxioworkpeople/smena-cesta-pitanja
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: FAQ po grupama (radnici, poslodavci, pravila, nalog). Svaki blok "Detalji" ide u FAQPage strukturirane podatke.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'Pomoć', 'smena-nadnaslov' )
		. smena_b_naslov( 'Česta pitanja', 1, 'smena-display' )
		. smena_b_p( 'Sve što radnici i poslodavci najčešće pitaju o Tezgarenju: cena, prijava na smenu, ocene, otkazivanje, pretplata i zaštita podataka. Ne vidiš odgovor? <a href="' . esc_url( smena_b_url( 'kontakt' ) ) . '">Piši nam</a>.', 'smena-uvod' ),
		'pitanja.svg',
		'Pitanje i odgovor'
	),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Za radnike', 2, 'smena-naslov-sekcije' )
	. smena_b_faq( 'Da li je Tezgarenje besplatno za radnike?', 'Da. Profil, pretraga, prijave na smene i čet su besplatni. Jedina plaćena opcija je oznaka „traži posao" na ' . (int) SMENA_DANA_OZNAKE . ' dana, i ona ne menja redosled na berzi.' )
	. smena_b_faq( 'Kako da se prijavim na smenu?', 'Otvori oglas na berzi poslova i klikni „Prijavi se za smenu", uz kratku poruku lokalu ako želiš. Lokal prihvata ili odbija prijavu, detalje dogovarate u četu, a smena važi kada je oboje potvrdite.' )
	. smena_b_faq( 'Da li mogu da odbijem poziv ili povučem prijavu?', 'Da. Sve do potvrde smene možeš da odbiješ poziv ili povučeš prijavu bez ikakvih posledica.' )
	. smena_b_faq( 'Kada vidim zaradu i tačnu adresu?', 'Naknada, način isplate i tačna adresa vidljivi su svim prijavljenim korisnicima. Posetioci bez naloga vide samo grad i opis smene.' )
	. smena_b_faq( 'Ko vidi moj telefon i fotografiju?', 'Samo poslodavci sa aktivnom pretplatom. Drugi radnici i posetioci sajta ih ne vide.' )
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Za poslodavce', 2, 'smena-naslov-sekcije' )
	. smena_b_faq( 'Šta dobijam pretplatom?', 'Fotografije, kontakt i traženu dnevnicu radnika, objavu oglasa, direktne pozive radnicima i čet unutar aplikacije.' )
	. smena_b_faq( 'Kako se plaća pretplata?', 'Pouzećem ili uplatom na račun. Kod uplate na račun pretplata se aktivira kada uplata bude evidentirana. Novac se ne skida automatski – svaki mesec plaćate posebno, a podsetnik stiže nekoliko dana pre isteka.' )
	. smena_b_faq( 'Mogu li da otkažem pretplatu?', 'Da, na stranici Pretplata klikom na „Otkaži obnovu". Pretplata važi do kraja plaćenog perioda, a ako uplata za sledeći mesec ne stigne, plaćene opcije se isključuju.' )
	. smena_b_faq( 'Mogu li da napišem oglas bez pretplate?', 'Možete da sačuvate oglas kao nacrt. Objava na berzi poslova je deo pretplate.' ),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Ocene i pravila', 2, 'smena-naslov-sekcije' )
	. smena_b_faq( 'Zašto je ocenjivanje obavezno?', 'Ocene su osnova poverenja na Tezgarenju. Dok ne ocenite završenu smenu, ne možete da se prijavite na novu niti da objavite novi oglas.' )
	. smena_b_faq( 'Kako se određuje redosled na berzi?', 'Po prosečnoj oceni iz završenih smena, od najviše ka najnižoj. Pretplata i plaćena oznaka ne podižu profil ni oglas iznad bolje ocenjenih.' )
	. smena_b_faq( 'Šta se dešava ako neko otkaže potvrđenu smenu?', 'Otkazivanje potvrđene smene traži razlog i beleži se na profilu, kao i nedolazak. Posle ' . (int) SMENA_PENAL_LIMIT . ' prekršaja nalog se privremeno ograničava. Pravilo važi i za radnike i za lokale.' )
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Nalog i privatnost', 2, 'smena-naslov-sekcije' )
	. smena_b_faq( 'Zašto mogu da budem prijavljen samo na jednom uređaju?', 'Da bi nalog koristila samo jedna osoba. Prijava na novom uređaju automatski odjavljuje prethodnu sesiju.' )
	. smena_b_faq( 'Kako da izmenim ili obrišem nalog?', 'Podatke menjaš na stranici Profil. Za brisanje naloga piši nam preko kontakt forme.' ),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Nisi našao odgovor?', 2, 'smena-naslov-sekcije' )
	. smena_b_dugmad(
		array(
			array( 'Piši nam', smena_b_url( 'kontakt' ) ),
			array( 'Kako funkcioniše', smena_b_url( 'kako-funkcionise' ), true ),
		)
	),
	'smena-cta-traka'
);
