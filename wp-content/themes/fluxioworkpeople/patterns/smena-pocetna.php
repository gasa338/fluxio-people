<?php
/**
 * Title: Tezgarenje – Početna (landing)
 * Slug: fluxioworkpeople/smena-pocetna
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: Naslovna strana za posetioce i Google: posao u ugostiteljstvu za radnike i radnici za lokale.
 *
 * Ključne reči: posao u ugostiteljstvu, posao konobar, posao kuvar, posao šanker, radnici za ugostiteljstvo.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

// HERO.
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'Ugostiteljstvo · cela Srbija', 'smena-nadnaslov' )
		. smena_b_naslov( 'Posao u ugostiteljstvu, smenu po smenu', 1, 'smena-display' )
		. smena_b_p( 'Tezgarenje povezuje restorane, kafiće, barove i hotele sa konobarima, kuvarima, šankerima i baristama koji su slobodni baš kada su potrebni. Pronađi smenu ili radnika u svom gradu, dogovori detalje u četu i oceni saradnju posle rada.', 'smena-uvod' )
		. smena_b_dugmad(
			array(
				array( 'Tražim posao', smena_b_url( 'registracija', array( 'uloga' => 'radnik' ) ) ),
				array( 'Tražim radnike', smena_b_url( 'registracija', array( 'uloga' => 'poslodavac' ) ), true ),
			)
		)
		. smena_b_p( 'Profil, pretraga i prijave su za radnike besplatni.', 'smena-sitno' ),
		'pocetna.svg',
		'Konobar sa poslužavnikom i potvrđena smena u aplikaciji'
	),
	'smena-hero'
);

// DVE STRANE.
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Jedno mesto za obe strane šanka', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Lokalima trebaju pouzdani ljudi, često od danas do sutra. Radnicima trebaju korektni poslodavci i jasni uslovi. Tezgarenje spaja jedno i drugo – bez oglasa koji nestanu u grupama i bez posrednika.', 'smena-uvod' )
	. smena_b_kolone(
		array(
			smena_b_ikona( 'profil' )
			. smena_b_naslov( 'Za radnike', 3 )
			. smena_b_lista(
				array(
					'Besplatan profil sa iskustvom, specijalnostima i ocenama',
					'Označiš slobodne dane – lokali te pronalaze sami',
					'Pre prijave vidiš termin, lokal, zaradu i uslove',
					'Ponudu koja ti ne odgovara odbiješ bez posledica',
				),
				'smena-lista-check'
			)
			. smena_b_p( '<a href="' . esc_url( smena_b_url( 'za-radnike' ) ) . '">Više o poslu preko Tezgarenja →</a>' ),
			smena_b_ikona( 'zgrada' )
			. smena_b_naslov( 'Za poslodavce', 3 )
			. smena_b_lista(
				array(
					'Dostupni radnici za danas, ovu nedelju ili celu sezonu',
					'Ocene i pouzdanost iz prethodnih smena',
					'Poziv na smenu jednim klikom',
					'Ceo dogovor u četu, na jednom mestu',
				),
				'smena-lista-check'
			)
			. smena_b_p( '<a href="' . esc_url( smena_b_url( 'za-poslodavce' ) ) . '">Kako lokali nalaze radnike →</a>' ),
		)
	)
);

// KAKO RADI.
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_p( 'Kako funkcioniše', 'smena-nadnaslov' )
	. smena_b_naslov( 'Od oglasa do odrađene smene u četiri koraka', 2, 'smena-naslov-sekcije' )
	. smena_b_lista(
		array(
			'<strong>Profil</strong>Radnik upisuje zanimanje, iskustvo i slobodne dane. Lokal opisuje prostor, kuhinju i vrstu posla.',
			'<strong>Prijava ili poziv</strong>Radnik se prijavljuje na objavljenu smenu, ili lokal poziva radnika direktno sa berze radnika.',
			'<strong>Dogovor i potvrda</strong>Detalje dogovarate u četu. Smena važi tek kada je potvrde obe strane.',
			'<strong>Ocena u oba smera</strong>Posle rada ocenjujete jedni druge. Dobre ocene donose bolje mesto na berzi.',
		),
		'smena-koraci',
		true
	)
	. smena_b_p( '<a href="' . esc_url( smena_b_url( 'kako-funkcionise' ) ) . '">Pročitaj ceo vodič kroz Tezgarenje →</a>' ),
	'smena-sekcija-bela'
);

// AKTUELNE SMENE (uživo iz berze poslova).
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Aktuelne smene', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Najbolje ocenjeni lokali koji upravo traže ljude. Nove smene stižu svakog dana.', 'smena-uvod' )
	. smena_b_ekran( 'smena_najnovije' )
);

// ZANIMANJA.
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Svi poslovi u sali, kuhinji i za šankom', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Bilo da tražiš posao konobara za vikend, kuvara za sezonu na moru ili baristu za jutarnju smenu – na Tezgarenju su sva ugostiteljska zanimanja na jednom mestu.', 'smena-uvod' )
	. smena_b_lista( array_values( smena_zanimanja() ), 'smena-tagovi' )
	. smena_b_p( 'Jednokratne smene, vikendi, proslave i svadbe, sezonski posao i part-time angažmani. Pretraga radi za svaki grad i opštinu u Srbiji – Beograd, Novi Sad, Niš, Kragujevac, Subotica i ostale.' ),
	'smena-sekcija-bela'
);

// ZAŠTO SMENA.
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Pravila koja štite i radnike i lokale', 2, 'smena-naslov-sekcije' )
	. smena_b_kolone(
		array(
			smena_b_ikona( 'star' )
			. smena_b_naslov( 'Ocene u oba smera', 3 )
			. smena_b_p( 'Posle svake smene i radnik i lokal ocenjuju jedno drugo. Redosled na berzi određuje ocena – ne to ko je platio više.' ),
			smena_b_ikona( 'smene' )
			. smena_b_naslov( 'Jasna pravila otkazivanja', 3 )
			. smena_b_p( 'Pre potvrde svako može da odustane bez penala. Posle potvrde, otkazivanje bez razloga i nedolazak ostaju zabeleženi na profilu.' ),
			smena_b_ikona( 'lock' )
			. smena_b_naslov( 'Privatnost podataka', 3 )
			. smena_b_p( 'Telefon i fotografiju radnika vide samo poslodavci sa aktivnom pretplatom. Jedan nalog radi na jednom uređaju.' ),
		)
	)
);

// POZIV NA AKCIJU.
echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Sledeća smena je možda već večeras', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Napravi profil za dva minuta i budi tu kada lokal u tvom kraju zatreba pojačanje.', 'smena-uvod' )
	. smena_b_dugmad(
		array(
			array( 'Napravi besplatan profil', smena_b_url( 'registracija', array( 'uloga' => 'radnik' ) ) ),
			array( 'Objavi smenu za svoj lokal', smena_b_url( 'registracija', array( 'uloga' => 'poslodavac' ) ), true ),
		)
	),
	'smena-cta-traka'
);
