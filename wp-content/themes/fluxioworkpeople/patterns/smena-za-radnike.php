<?php
/**
 * Title: Tezgarenje – Za radnike
 * Slug: fluxioworkpeople/smena-za-radnike
 * Categories: smena
 * Block Types: core/post-content
 * Post Types: page
 * Description: Landing za radnike: posao konobar, kuvar, šanker, barista – smene, sezona, dnevnice.
 *
 * Ključne reči: posao konobar, posao kuvar, posao šanker, posao barista, honorarni posao ugostiteljstvo, sezonski posao.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_hero(
		smena_b_p( 'Za radnike · besplatno', 'smena-nadnaslov' )
		. smena_b_naslov( 'Posao za konobare, kuvare i šankere – kad tebi odgovara', 1, 'smena-display' )
		. smena_b_p( 'Tražiš dodatnu smenu za vikend, sezonski posao ili stalniji angažman u ugostiteljstvu? Na Tezgarenju biraš sam: vidiš lokal, termin i zaradu pre prijave, a lokali te pronalaze po danima kada si slobodan.', 'smena-uvod' )
		. smena_b_dugmad(
			array(
				array( 'Napravi besplatan profil', smena_b_url( 'registracija', array( 'uloga' => 'radnik' ) ) ),
				array( 'Pogledaj berzu poslova', smena_b_url( 'berza-poslova' ), true ),
			)
		),
		'radnik.svg',
		'Kuvar na telefonu dobija obaveštenje o novoj smeni'
	),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Zašto radnici biraju Tezgarenje', 2, 'smena-naslov-sekcije' )
	. smena_b_kolone(
		array(
			smena_b_ikona( 'oko' )
			. smena_b_naslov( 'Sve vidiš unapred', 3 )
			. smena_b_p( 'Datum, radno vreme, adresu, vrstu lokala, naknadu i način isplate. Bez „javi se pa ćemo videti".' ),
			smena_b_ikona( 'smene' )
			. smena_b_naslov( 'Ti biraš kada radiš', 3 )
			. smena_b_p( 'Označiš slobodne dane za ovu nedelju i mesec. Pozive dobijaš samo za termine kada možeš.' ),
			smena_b_ikona( 'zgrada' )
			. smena_b_naslov( 'Znaš ko je poslodavac', 3 )
			. smena_b_p( 'Svaki lokal ima ocene radnika koji su tamo već radili i podatke o pouzdanosti – otkazivanja i dogovore.' ),
		)
	)
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_kolone(
		array(
			smena_b_naslov( 'Kakve poslove nalaziš', 2, 'smena-naslov-sekcije' )
			. smena_b_lista(
				array(
					'<strong>Jednokratne smene</strong> – kad lokalu zatreba pojačanje za jedan dan ili veče',
					'<strong>Više smena</strong> – vikendi, praznici i gužve kroz mesec',
					'<strong>Događaji</strong> – proslave, svadbe, rođendani i žurke',
					'<strong>Sezona</strong> – posao na moru, planini i letnjim baštama',
					'<strong>Part-time</strong> – stalniji angažman uz školu ili drugi posao',
				),
				'smena-lista-check'
			),
			smena_b_naslov( 'Zanimanja', 2, 'smena-naslov-sekcije' )
			. smena_b_lista( array_values( smena_zanimanja() ), 'smena-tagovi' )
			. smena_b_p( 'Uz zanimanje dodaješ i specijalnosti – na primer riba i filetiranje, tartar, kokteli, rad na proslavama ili riblji meni – da te lokali lakše pronađu.' ),
		),
		'smena-dva-dela'
	),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Kako da tvoj profil bude primećen', 2, 'smena-naslov-sekcije' )
	. smena_b_lista(
		array(
			'<strong>Dodaj fotografiju</strong> – profil sa slikom deluje ozbiljnije (vide je samo poslodavci sa pretplatom).',
			'<strong>Popuni specijalnosti</strong> – lokal koji traži kuvara za ribu tražiće baš to.',
			'<strong>Ažuriraj slobodne dane</strong> – na berzi radnika prvo se vide oni koji su dostupni u traženom periodu.',
			'<strong>Napiši iskustvo konkretno</strong> – gde si radio, koliko dugo i šta znaš najbolje.',
			'<strong>Čuvaj ocenu</strong> – dolazi na vreme i potvrđuj samo smene koje sigurno možeš da odradiš.',
		),
		'smena-lista-check'
	)
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Pitanja radnika', 2, 'smena-naslov-sekcije' )
	. smena_b_faq( 'Da li moram nešto da platim?', 'Ne. Profil, pretraga, prijave i čet su besplatni. Opciono možeš da dodaš oznaku „traži posao" na ' . (int) SMENA_DANA_OZNAKE . ' dana, ali ona ne menja redosled na berzi.' )
	. smena_b_faq( 'Da li prijava znači da moram da radim?', 'Ne. Prijava je bez obaveze. Smena postaje obavezujuća tek kada je potvrde i lokal i ti.' )
	. smena_b_faq( 'Šta ako mi ponuda ne odgovara?', 'Odbij je ili povuci prijavu pre potvrde – bez ikakvih posledica po tvoj profil.' )
	. smena_b_faq( 'Ko vidi moj broj telefona?', 'Samo poslodavci sa aktivnom pretplatom. Ostali korisnici i posetioci sajta ga ne vide.' )
	. smena_b_p( '<a href="' . esc_url( smena_b_url( 'cesta-pitanja' ) ) . '">Sva česta pitanja →</a>' ),
	'smena-sekcija-bela'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Tvoja sledeća smena te čeka', 2, 'smena-naslov-sekcije' )
	. smena_b_p( 'Profil praviš za dva minuta, a slobodne dane menjaš kad god želiš.', 'smena-uvod' )
	. smena_b_dugmad( array( array( 'Napravi besplatan profil', smena_b_url( 'registracija', array( 'uloga' => 'radnik' ) ) ) ) ),
	'smena-cta-traka'
);
