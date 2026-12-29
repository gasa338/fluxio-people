<?php
/**
 * Title: Tezgarenje – Za poslodavce
 * Slug: fluxioworkpeople/smena-za-poslodavce
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: Landing za lokale: radnici za ugostiteljstvo, konobari za proslave, kuvari za sezonu.
 *
 * Ključne reči: radnici za ugostiteljstvo, konobar za proslavu, kuvar za sezonu, ugostiteljski radnici, honorarni konobari.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'Za restorane, kafiće, barove i hotele', 'smena-nadnaslov' )
		. smena_b_naslov( 'Radnici za ugostiteljstvo – i za jednu smenu', 1, 'smena-display' )
		. smena_b_p( 'Neko se razboleo, stigla je velika proslava ili počinje sezona? Na Tezgarenju vidite koji su konobari, kuvari, šankeri i baristi slobodni baš tih dana u vašem gradu, sa ocenama iz prethodnih smena – i pozivate ih odmah.', 'smena-uvod' )
		. smena_b_dugmad(
			array(
				array( 'Registruj lokal', smena_b_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ),
				array( 'Pogledaj berzu radnika', smena_b_url( 'berza-radnika' ), true ),
			)
		),
		'lokal.svg',
		'Lokal i lista radnika slobodnih danas'
	),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Manje traženja, više popunjenih smena', 2, 'smena-naslov-sekcije' )
	. smena_b_kolone(
		array(
			smena_b_ikona( 'smene' )
			. smena_b_naslov( 'Dostupnost na prvi pogled', 3 )
			. smena_b_p( 'Radnici označavaju slobodne dane, pa filtrirate one koji mogu ove nedelje ili ovog meseca – bez obilaženja grupa i poziva naslepo.' ),
			smena_b_ikona( 'star' )
			. smena_b_naslov( 'Ocene iz prakse', 3 )
			. smena_b_p( 'Svaki radnik ima prosečnu ocenu, broj odrađenih smena i podatke o otkazivanjima i nedolascima.' ),
			smena_b_ikona( 'poruke' )
			. smena_b_naslov( 'Dogovor na jednom mestu', 3 )
			. smena_b_p( 'Poziv, čet, potvrda smene i ocena posle rada. Sve ostaje zapisano i za vas i za radnika.' ),
		)
	)
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_kolone(
		array(
			smena_b_naslov( 'Kada vam Tezgarenje pomaže', 2, 'smena-naslov-sekcije' )
			. smena_b_lista(
				array(
					'Radnik je otkazao, a smena počinje za nekoliko sati',
					'Proslava, svadba ili korporativni događaj traži dodatne ljude',
					'Vikendi i praznici kada je bašta puna',
					'Sezona na moru, planini ili u letnjoj bašti',
					'Otvaranje novog lokala i prvi tim',
				),
				'smena-lista-check'
			),
			smena_b_naslov( 'Šta dobijate pretplatom', 2, 'smena-naslov-sekcije' )
			. smena_b_lista(
				array(
					'Detaljne profile dostupnih radnika',
					'Fotografije, kontakt i traženu dnevnicu',
					'Objavu oglasa i direktne pozive radnicima',
					'Čet i potvrdu smene unutar aplikacije',
				),
				'smena-lista-check'
			)
			. smena_b_p( 'Pretplata je mesečna, plaća se pouzećem ili uplatom na račun i može da se otkaže u svakom trenutku. <a href="' . esc_url( smena_b_url( 'pretplata' ) ) . '">Pogledaj cenu i uslove →</a>' ),
		),
		'smena-dva-dela'
	),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Kako do radnika za tri koraka', 2, 'smena-naslov-sekcije' )
	. smena_b_lista(
		array(
			'<strong>Profil lokala</strong>Tip lokala, kuhinja i adresa – radnici znaju gde dolaze.',
			'<strong>Oglas ili poziv</strong>Objavite smenu na berzi poslova ili pozovite radnika direktno sa berze radnika.',
			'<strong>Potvrda i ocena</strong>Dogovorite detalje u četu, potvrdite smenu, a posle rada ocenite radnika.',
		),
		'smena-koraci',
		true
	)
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Pitanja poslodavaca', 2, 'smena-naslov-sekcije' )
	. smena_b_faq( 'Mogu li da pogledam radnike pre pretplate?', 'Da. Berza radnika je otvorena: vidite zanimanje, iskustvo, ocene i slobodne dane. Fotografija, kontakt i tražena dnevnica otključavaju se pretplatom.' )
	. smena_b_faq( 'Kako se plaća pretplata?', 'Pouzećem ili uplatom na račun. Kod uplate na račun pretplata se aktivira čim uplata bude evidentirana. Nema automatskog skidanja novca – svaki mesec plaćate posebno.' )
	. smena_b_faq( 'Mogu li da otkažem?', 'Da, jednim klikom otkazujete obnovu. Pretplata važi do kraja plaćenog perioda, a posle toga plaćene opcije se isključuju.' )
	. smena_b_faq( 'Šta ako radnik ne dođe?', 'Nedolazak i otkazivanje potvrđene smene beleže se na profilu radnika i utiču na njegovu pouzdanost. Posle ponovljenih prekršaja nalog se privremeno ograničava.' )
	. smena_b_p( '<a href="' . esc_url( smena_b_url( 'cesta-pitanja' ) ) . '">Sva česta pitanja →</a>' ),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Popunite sledeću smenu bez stresa', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Registrujte lokal, pogledajte ko je slobodan i pošaljite prvi poziv još danas.', 'smena-uvod' )
	. smena_b_dugmad(
		array(
			array( 'Registruj lokal', smena_b_url( 'registracija', array( 'uloga' => 'poslodavac' ) ) ),
			array( 'Pretplata i cena', smena_b_url( 'pretplata' ), true ),
		)
	),
	'smena-cta-traka'
);
