<?php
/**
 * Title: Tezgarenje – Uslovi korišćenja
 * Slug: fluxioworkpeople/smena-uslovi-koriscenja
 * Categories: smena
 * Post Types: page
 * Description: Uslovi korišćenja aplikacije (zakonska stranica, modul pravno/). Podaci o firmi: [smena_firma polje="…"].
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_u = fn( $slug ) => esc_url( smena_b_url( $slug ) );

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_p( 'Pravne informacije', 'smena-nadnaslov' )
	. smena_b_naslov( 'Uslovi korišćenja', 1, 'smena-display' )
	. smena_b_p( 'Pravila koja važe za sve korisnike aplikacije Tezgarenje – radnike, lokale i posetioce. Važe od 28. decembra 2026.', 'smena-uvod' ),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( '1. O usluzi i pružaocu', 2 )
	. smena_b_p( 'Tezgarenje je onlajn aplikacija na kojoj se ugostiteljski radnici (konobari, kuvari, šankeri, baristi i drugi) i ugostiteljski objekti (u daljem tekstu: lokali) pronalaze, dogovaraju smene i ocenjuju posle saradnje.' )
	. smena_b_p( 'Uslugu pruža <strong>[smena_firma polje="naziv"]</strong>, [smena_firma polje="sediste"], matični broj [smena_firma polje="maticni_broj"], PIB [smena_firma polje="pib"] (u daljem tekstu: pružalac usluge ili „mi“). Kontakt: [smena_firma polje="email"]. Svi podaci su na stranici <a href="' . $smena_u( 'podaci-o-pruzaocu' ) . '">Podaci o pružaocu usluge</a>.' )
	. smena_b_p( 'Registracijom i korišćenjem aplikacije prihvataš ove uslove. Ako se ne slažeš sa njima, nemoj da koristiš aplikaciju.' )

	. smena_b_naslov( '2. Šta Tezgarenje jeste, a šta nije', 2 )
	. smena_b_p( 'Tezgarenje je oglasni prostor i alat za komunikaciju. Mi <strong>nismo poslodavac</strong> radnicima, nismo agencija za zapošljavanje ni agencija za privremeno ustupanje radnika i ne učestvujemo u ugovoru između radnika i lokala.' )
	. smena_b_lista(
		array(
			'Ugovor o radnom angažovanju (ugovor o radu, privremeni i povremeni poslovi, ugovor o delu, angažovanje preko omladinske zadruge i drugo) zaključuju direktno radnik i lokal.',
			'<strong>Lokal je odgovoran</strong> za zakonito angažovanje radnika: ugovor, prijavu na osiguranje, poreze i doprinose, bezbednost i zdravlje na radu i isplatu dogovorene naknade.',
			'<strong>Radnik je odgovoran</strong> za tačnost podataka u profilu i za dolazak na smenu koju je potvrdio.',
			'Ne garantujemo da će radnik naći posao ni da će lokal naći radnika, niti odgovaramo za kvalitet rada ili isplatu između korisnika.',
		)
	)

	. smena_b_naslov( '3. Ko može da koristi aplikaciju', 2 )
	. smena_b_lista(
		array(
			'Nalog radnika može da otvori punoletno lice (18 ili više godina).',
			'Nalog lokala otvara pravno lice ili preduzetnik, preko osobe ovlašćene da ga zastupa ili da u njegovo ime traži radnike.',
			'Jedna osoba ili jedan lokal imaju jedan nalog. Nalog je ličan i ne sme se ustupati drugima.',
		)
	)

	. smena_b_naslov( '4. Nalog i podaci', 2 )
	. smena_b_lista(
		array(
			'Podaci u profilu i oglasima moraju biti tačni i ažurni. Lažno predstavljanje nije dozvoljeno.',
			'Lozinku čuvaš u tajnosti. Nalog je aktivan na jednom uređaju – prijava na drugom uređaju odjavljuje prethodni.',
			'Ko šta vidi od tvojih podataka opisano je u <a href="' . $smena_u( 'politika-privatnosti' ) . '">Politici privatnosti</a>. Kontakt i fotografiju radnika vide samo lokali sa aktivnom pretplatom.',
			'Nalog možeš da obrišeš sam, u Kontrolna tabla → Podešavanja naloga → Obriši nalog.',
		)
	)

	. smena_b_naslov( '5. Oglasi, prijave i pozivi', 2 )
	. smena_b_lista(
		array(
			'Oglas mora da opiše stvaran posao: zanimanje, termin, mesto rada i naknadu ili način njenog određivanja.',
			'Zabranjeni su oglasi za nezakonite poslove i oglasi sa diskriminatorskim uslovima (pol, nacionalnost, vera, izgled, bračno stanje i slično), osim kada to zakon izričito dozvoljava.',
			'Radnik se prijavljuje samo na oglase za zanimanje koje ima u profilu (kuvar ne može da se prijavi na oglas za šankera). Lokal može da pozove bilo kog radnika.',
			'Prijava i poziv su bez obaveze. Uslove (cenu, vreme, zaduženja) strane dogovaraju u četu. <strong>Smena važi tek kada je obe strane potvrde.</strong>',
			'Oglas koji krši ova pravila možemo da sakrijemo ili uklonimo bez najave.',
		)
	)

	. smena_b_naslov( '6. Čet i komunikacija', 2 )
	. smena_b_lista(
		array(
			'Čet služi za dogovor o smenama. Poštuj sagovornika – uvrede, pretnje, uznemiravanje i diskriminacija nisu dozvoljeni.',
			'Zabranjeno je slanje reklama, lanaca poruka i ponuda koje nisu u vezi sa smenama.',
			'Podatke koje dobiješ od drugog korisnika (telefon, adresa) koristiš samo za dogovorenu saradnju i ne deliš ih dalje.',
			'Prijavljene poruke možemo da pregledamo radi zaštite korisnika i da zbog njih ograničimo nalog.',
		)
	)

	. smena_b_naslov( '7. Ocene', 2 )
	. smena_b_p( 'Posle završene smene radnik i lokal ocenjuju jedno drugo. Ocena mora da se odnosi na stvarnu saradnju i da bude bez uvreda i ličnih podataka. Ocene koje krše ova pravila možemo da uklonimo. Ako smatraš da je ocena neosnovana, piši nam na [smena_firma polje="email"]. Detaljna pravila su na stranici <a href="' . $smena_u( 'ocene' ) . '">Pravila i ocene</a>.' )

	. smena_b_naslov( '8. Otkazivanje i pouzdanost', 2 )
	. smena_b_lista(
		array(
			'Pre nego što obe strane potvrde smenu, odbijanje i povlačenje su bez posledica.',
			'Nedolazak ili otkazivanje potvrđene smene upisuje se u evidenciju pouzdanosti profila, vidljivu drugim korisnicima.',
			'Posle ' . (int) ( defined( 'SMENA_PENAL_LIMIT' ) ? SMENA_PENAL_LIMIT : 3 ) . ' takva prekršaja nalog privremeno ne može da šalje nove prijave (radnik), odnosno da objavljuje oglase i poziva radnike (lokal).',
			'Nema novčanih kazni. Ako je prekršaj upisan greškom ili postoji opravdan razlog, piši nam – proverićemo i ispraviti evidenciju.',
		)
	)

	. smena_b_naslov( '9. Plaćene usluge', 2 )
	. smena_b_p( 'Osnovno korišćenje je za radnike besplatno. Lokali plaćaju pretplatu za kontakte radnika, objavu oglasa, pozive i čet, a radnici mogu da kupe dodatke (npr. oznaku „traži posao“ ili privatni raspored). Cene, plaćanje, obnova, odustanak i reklamacije uređeni su posebnim <a href="' . $smena_u( 'uslovi-pretplate' ) . '">Uslovima pretplate i plaćanja</a>.' )

	. smena_b_naslov( '10. Zabranjeno ponašanje', 2 )
	. smena_b_lista(
		array(
			'pravljenje lažnih naloga, oglasa ili ocena;',
			'prikupljanje podataka drugih korisnika (ručno ili automatski) i njihovo korišćenje van aplikacije;',
			'zaobilaženje zaštite (zamućene fotografije, skriveni kontakti, ograničenja naloga);',
			'ometanje rada aplikacije, unošenje zlonamernog koda i napadi na sistem;',
			'korišćenje aplikacije za nezakonite poslove ili rad „na crno“.',
		)
	)

	. smena_b_naslov( '11. Sadržaj korisnika i prava', 2 )
	. smena_b_p( 'Tekstovi, fotografije i logotipi koje objaviš ostaju tvoji. Objavom nam daješ besplatno, neisključivo pravo da ih prikazujemo u aplikaciji dok su objavljeni, u svrhu pružanja usluge. Garantuješ da imaš pravo da ih objaviš. Naziv, izgled i kod aplikacije pripadaju pružaocu usluge i ne smeju se kopirati bez dozvole.' )

	. smena_b_naslov( '12. Dostupnost i odgovornost', 2 )
	. smena_b_p( 'Trudimo se da aplikacija radi bez prekida, ali ne možemo da garantujemo neprekidnu dostupnost (održavanje, kvarovi kod hostinga, viša sila). Ne odgovaramo za dogovore, ponašanje i obaveze između radnika i lokala, niti za štetu nastalu netačnim podacima koje je uneo drugi korisnik, osim u meri u kojoj zakon ne dozvoljava isključenje odgovornosti.' )

	. smena_b_naslov( '13. Ograničenje i gašenje naloga', 2 )
	. smena_b_p( 'Ako korisnik krši ove uslove, možemo da sakrijemo njegov sadržaj, privremeno ograniči ili trajno ugasimo nalog. O tome ga obaveštavamo imejlom, osim kada bi to ugrozilo istragu ili druge korisnike. Korisnik može da uloži prigovor na [smena_firma polje="email"]. Ako se nalog ugasi zbog kršenja uslova, plaćeni a neiskorišćeni period se ne vraća, osim ako zakon ne propisuje drugačije.' )

	. smena_b_naslov( '14. Izmene uslova', 2 )
	. smena_b_p( 'Uslove možemo da menjamo kada se menja aplikacija ili propisi. O bitnim izmenama obaveštavamo imejlom ili porukom u aplikaciji najmanje 15 dana pre nego što počnu da važe. Nastavak korišćenja posle tog datuma znači da prihvataš izmene; ako ih ne prihvataš, možeš da obrišeš nalog.' )

	. smena_b_naslov( '15. Merodavno pravo i sporovi', 2 )
	. smena_b_p( 'Na ove uslove primenjuje se pravo Republike Srbije. Sporove pokušavamo da rešimo dogovorom – piši nam na [smena_firma polje="email"]. Potrošač može da pokrene i vansudsko rešavanje spora (vidi <a href="' . $smena_u( 'uslovi-pretplate' ) . '">Uslove pretplate i plaćanja</a>) ili da se obrati sudu prema svom prebivalištu. Za sporove sa pravnim licima i preduzetnicima nadležan je [smena_firma polje="sud"].' ),
	'smena-pravno'
);
