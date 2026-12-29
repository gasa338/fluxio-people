<?php
/**
 * Title: Tezgarenje – Uslovi pretplate i plaćanja
 * Slug: fluxioworkpeople/smena-uslovi-pretplate
 * Categories: smena
 * Post Types: page
 * Description: Uslovi kupovine plaćenih usluga po Zakonu o zaštiti potrošača i Zakonu o elektronskoj trgovini (zakonska stranica, modul pravno/).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_u      = fn( $slug ) => esc_url( smena_b_url( $slug ) );
$smena_dana   = (int) ( defined( 'SMENA_DANA_PRETPLATE' ) ? SMENA_DANA_PRETPLATE : 30 );
$smena_gratis = (int) ( defined( 'SMENA_PRETPLATA_GRATIS' ) ? SMENA_PRETPLATA_GRATIS : 2 );
$smena_oznaka = (int) ( defined( 'SMENA_DANA_OZNAKE' ) ? SMENA_DANA_OZNAKE : 7 );
$smena_obn    = (int) ( defined( 'SMENA_PRETPLATA_OBNOVA_DANA' ) ? SMENA_PRETPLATA_OBNOVA_DANA : 3 );
$smena_pods   = (int) ( defined( 'SMENA_PODSETNIK_DANA' ) ? SMENA_PODSETNIK_DANA : 5 );

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_p( 'Pravne informacije', 'smena-nadnaslov' )
	. smena_b_naslov( 'Uslovi pretplate i plaćanja', 1, 'smena-display' )
	. smena_b_p( 'Šta se plaća, kako, koliko traje, kako se obnavlja i šta radiš ako želiš da odustaneš ili imaš reklamaciju. Važe od 28. decembra 2026.', 'smena-uvod' ),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( '1. Prodavac', 2 )
	. smena_b_p( '<strong>[smena_firma polje="naziv"]</strong>, [smena_firma polje="sediste"], matični broj [smena_firma polje="maticni_broj"], PIB [smena_firma polje="pib"], imejl [smena_firma polje="email"]. Ovi uslovi dopunjuju <a href="' . $smena_u( 'uslovi-koriscenja' ) . '">Uslove korišćenja</a>.' )

	. smena_b_naslov( '2. Plaćene usluge', 2 )
	. smena_b_lista(
		array(
			'<strong>Pretplata za lokale</strong> – otključava fotografije, kontakte i očekivane dnevnice radnika, objavu oglasa, pozive radnicima i čet. Traje ' . $smena_dana . ' dana + ' . $smena_gratis . ' dana gratis.',
			'<strong>Oznaka „traži posao“ za radnike</strong> – vidljiva oznaka na profilu u trajanju od ' . $smena_oznaka . ' dana. Ne menja redosled po oceni.',
			'<strong>Privatni raspored za radnike</strong> – upis smena van Tezgarenja, podsetnici i zaštita od preklapanja, na 1, 3, 6 ili 12 meseci.',
			'<strong>CV u PDF-u za radnike</strong> – preuzimanje CV-a u PDF formatu u ograničenom periodu.',
		)
	)
	. smena_b_p( 'Sve ostalo je za radnike besplatno. Aktuelne cene su na stranici <a href="' . $smena_u( 'pretplata' ) . '">Pretplata</a> i u korpi. <strong>Cena prikazana pri poručivanju je konačna cena</strong>, u dinarima (RSD). [smena_firma polje="pdv"]' )

	. smena_b_naslov( '3. Poručivanje i plaćanje', 2 )
	. smena_b_lista(
		array(
			'Paket biraš u aplikaciji, a porudžbinu završavaš na stranici za plaćanje, gde potvrđuješ da prihvataš ove uslove.',
			'Načini plaćanja prikazani su na stranici za plaćanje (npr. uplata na račun). Podatke za uplatu dobijaš na ekranu i imejlom.',
			'Kod uplate na račun usluga se uključuje kada uplata stigne i bude potvrđena, po pravilu u roku od jednog radnog dana.',
			'Potvrdu porudžbine i račun dobijaš imejlom; svi su i u Kontrolna tabla → Moje uplate i računi.',
		)
	)

	. smena_b_naslov( '4. Trajanje i obnova pretplate', 2 )
	. smena_b_lista(
		array(
			'Pretplata je unapred plaćeni period i <strong>novac se nikada ne skida automatski</strong>.',
			'Ako platiš pre isteka, novi period se dodaje na postojeći – nijedan dan se ne gubi.',
			'<strong>Automatska obnova</strong> (uključuješ je ili isključuješ na stranici Pretplata): ' . $smena_obn . ' dana pre isteka pravimo porudžbinu za sledeći period i šaljemo ti podatke za plaćanje. Ako ne platiš, pretplata ističe – bez dugovanja i kazni.',
			'Bez automatske obnove šaljemo podsetnik ' . $smena_pods . ' dana pre isteka.',
			'Po isteku se plaćene mogućnosti same isključuju. Podaci, oglasi i poruke se ne brišu.',
		)
	)

	. smena_b_naslov( '5. Pravo na odustanak (za potrošače)', 2 )
	. smena_b_p( 'Ako si potrošač (fizičko lice koje kupuje van svoje poslovne delatnosti), imaš pravo da odustaneš od ugovora zaključenog na daljinu u roku od <strong>14 dana</strong> od dana zaključenja, bez navođenja razloga. Pravna lica i preduzetnici koji pretplatu kupuju za svoj lokal nemaju ovo pravo.' )
	. smena_b_lista(
		array(
			'Usluga počinje odmah po uplati, na tvoj izričit zahtev, koji daješ pri plaćanju.',
			'Ako odustaneš pre isteka 14 dana, a usluga je već počela, vraćamo iznos umanjen srazmerno periodu koji je protekao do odustanka.',
			'Pravo na odustanak nemaš kada je usluga u potpunosti izvršena (npr. istekla oznaka ili preuzet PDF), ako si pristao da počne pre isteka roka i znao da tada gubiš ovo pravo.',
			'Odustanak pošalji imejlom na [smena_firma polje="email"] – možeš da upotrebiš obrazac ispod ili svoj tekst. Novac vraćamo najkasnije u roku od 14 dana od prijema izjave, na račun sa kog je uplaćen.',
		)
	)
	. smena_b_p( '<strong>Obrazac za odustanak:</strong> „Obaveštavam [smena_firma polje="naziv"] da odustajem od ugovora o usluzi: ______ (paket). Broj porudžbine: ______. Datum poručivanja / uplate: ______. Ime i prezime: ______. Imejl naloga: ______. Broj računa za povraćaj: ______. Datum: ______.“', 'smena-sitno' )

	. smena_b_naslov( '6. Reklamacije', 2 )
	. smena_b_lista(
		array(
			'Ako usluga ne radi kako je opisano (npr. pretplata nije uključena posle uplate), reklamaciju pošalji na [smena_firma polje="email"] ili na adresu sedišta. Navedi broj porudžbine i opis problema.',
			'Prijem reklamacije potvrđujemo bez odlaganja, odgovor šaljemo najkasnije u roku od 8 dana, a usvojenu reklamaciju rešavamo najkasnije u roku od 15 dana od prijema.',
			'Reklamacije vodimo u evidenciji primljenih reklamacija.',
		)
	)

	. smena_b_naslov( '7. Vansudsko rešavanje sporova', 2 )
	. smena_b_p( 'Ako spor ne rešimo dogovorom, potrošač može da pokrene vansudsko rešavanje potrošačkog spora pred telom sa liste koju vodi ministarstvo nadležno za zaštitu potrošača (Ministarstvo unutrašnje i spoljne trgovine). Postupak je za potrošača besplatan. Potrošač se može obratiti i sudu.' )

	. smena_b_naslov( '8. Izmene cena i uslova', 2 )
	. smena_b_p( 'Cene i uslove možemo da menjamo. Promena ne važi za period koji je već plaćen. O promeni cene pretplate obaveštavamo lokale imejlom pre sledeće obnove.' ),
	'smena-pravno'
);
