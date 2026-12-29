<?php
/**
 * Title: Tezgarenje – Politika privatnosti
 * Slug: fluxioworkpeople/smena-politika-privatnosti
 * Categories: smena
 * Post Types: page
 * Description: Obaveštenje o obradi podataka o ličnosti po Zakonu o zaštiti podataka o ličnosti (zakonska stranica, modul pravno/).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_u = fn( $slug ) => esc_url( smena_b_url( $slug ) );

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_p( 'Pravne informacije', 'smena-nadnaslov' )
	. smena_b_naslov( 'Politika privatnosti', 1, 'smena-display' )
	. smena_b_p( 'Koje podatke prikupljamo, zašto, ko ih vidi, koliko dugo ih čuvamo i kako ostvaruješ svoja prava. Važi od 28. decembra 2026.', 'smena-uvod' ),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( '1. Ko obrađuje tvoje podatke', 2 )
	. smena_b_p( 'Rukovalac podacima je <strong>[smena_firma polje="naziv"]</strong>, [smena_firma polje="sediste"], matični broj [smena_firma polje="maticni_broj"], PIB [smena_firma polje="pib"]. Za sva pitanja i zahteve u vezi sa podacima piši na [smena_firma polje="email_podaci"].' )
	. smena_b_p( 'Podatke obrađujemo u skladu sa Zakonom o zaštiti podataka o ličnosti („Službeni glasnik RS“, br. 87/2018).' )

	. smena_b_naslov( '2. Koje podatke prikupljamo', 2 )
	. smena_b_lista(
		array(
			'<strong>Nalog:</strong> ime i prezime ili naziv lokala, imejl adresa, lozinka (čuva se samo u šifrovanom obliku), uloga (radnik ili lokal).',
			'<strong>Profil radnika:</strong> telefon, kontakt imejl, grad i opština, adresa (nije javna), zanimanja i specijalnosti, iskustvo, veštine, jezici, očekivana dnevnica, slobodni dani i sati, vrste angažovanja, fotografija i, ako ga napraviš, CV (škole, iskustvo, godine ili datum rođenja, link).',
			'<strong>Profil lokala:</strong> naziv, tip lokala, adresa, grad, kontakt telefon i imejl, opis, logo ili fotografija.',
			'<strong>Rad u aplikaciji:</strong> oglasi, prijave, pozivi, poruke u četu, dogovorene smene, ocene, evidencija nedolazaka i otkazivanja, sačuvani oglasi, obaveštenja o poslovima, istorija naloga.',
			'<strong>Plaćanje:</strong> porudžbine i računi (ime, adresa za račun, imejl, telefon, paket, iznos, način plaćanja). Podatke o platnim karticama ne prikupljamo.',
			'<strong>Kontakt forma:</strong> ime, imejl i poruka.',
			'<strong>Tehnički podaci:</strong> IP adresa, vrsta pregledača i uređaja, vreme prijave i neophodni kolačići (vidi <a href="' . $smena_u( 'politika-kolacica' ) . '">Politiku kolačića</a>).',
			'<strong>WhatsApp obaveštenja</strong> (samo ako ih uključiš): broj telefona na koji šaljemo obaveštenje o novoj poruci.',
			'<strong>Saglasnost za promotivne imejlove:</strong> da li si pristao i kada.',
		)
	)
	. smena_b_p( 'Podatke dobijamo od tebe. Neke podatke o tebi unose drugi korisnici: poruke u četu, ocene i evidenciju smena.' )

	. smena_b_naslov( '3. Zašto ih koristimo i po kom osnovu', 2 )
	. smena_b_lista(
		array(
			'<strong>Izvršenje ugovora</strong> (Uslovi korišćenja): nalog i profil, pretraga, oglasi, prijave, čet, dogovor smena, podsetnici i obaveštenja o porukama, smenama i pretplati, naplata.',
			'<strong>Zakonska obaveza:</strong> računi i poslovne knjige, odgovori državnim organima kada to zakon nalaže.',
			'<strong>Legitimni interes:</strong> bezbednost naloga i sprečavanje zloupotreba, ocene i evidencija pouzdanosti (da bi korisnici mogli da veruju jedni drugima), rešavanje prigovora, poboljšanje aplikacije na osnovu zbirnih podataka.',
			'<strong>Saglasnost:</strong> promotivni imejlovi i WhatsApp obaveštenja. Saglasnost možeš da povučeš bilo kada, bez posledica po korišćenje aplikacije.',
		)
	)
	. smena_b_p( 'Ne donosimo odluke isključivo automatizovanom obradom koje bi za tebe imale pravne posledice. Redosled u pretrazi zavisi od podataka iz profila, dostupnosti i ocena, a plaćena oznaka „traži posao“ je vidljiva i ne menja redosled po oceni.' )

	. smena_b_naslov( '4. Ko vidi tvoje podatke', 2 )
	. smena_b_lista(
		array(
			'<strong>Javno (i gosti):</strong> profil lokala, oglasi (bez naknade i tačne adrese), ime, zanimanja, grad, iskustvo, veštine i ocene radnika, zamućena fotografija radnika.',
			'<strong>Prijavljeni korisnici:</strong> naknada na oglasu i tačna adresa oglasa i lokala.',
			'<strong>Lokali sa aktivnom pretplatom:</strong> fotografija, telefon, imejl i očekivana dnevnica radnika i podaci iz CV-a.',
			'<strong>Sagovornik u četu:</strong> poruke koje razmenite.',
			'<strong>Mi</strong> (administratori), samo koliko je potrebno za podršku, bezbednost i naplatu.',
		)
	)
	. smena_b_p( 'Profili radnika i privatni ekrani nisu dostupni pretraživačima (Google). Fotografija radnika se gostima i lokalima bez pretplate prikazuje zamućena, a original se ne šalje u njihov pregledač.' )

	. smena_b_naslov( '5. Kome prosleđujemo podatke', 2 )
	. smena_b_p( 'Podatke <strong>ne prodajemo</strong> i ne ustupamo za reklame drugih firmi. Prosleđujemo ih samo pružaocima usluga koji za nas obrađuju podatke po ugovoru i našim uputstvima:' )
	. smena_b_lista(
		array(
			'hosting (server na kom radi aplikacija);',
			'servis za slanje imejlova (npr. Brevo, Francuska – Evropska unija);',
			'Meta Platforms (WhatsApp Cloud API) – samo ako uključiš WhatsApp obaveštenja; podaci se tada prenose i van Evrope, na osnovu standardnih ugovornih klauzula ili tvoje izričite saglasnosti;',
			'banka i knjigovodstvo – za uplate i račune;',
			'državni organi – samo kada to zakon nalaže.',
		)
	)
	. smena_b_p( 'Prenos u zemlje Evropske unije je dozvoljen jer one obezbeđuju primeren nivo zaštite podataka.' )

	. smena_b_naslov( '6. Koliko dugo čuvamo podatke', 2 )
	. smena_b_lista(
		array(
			'<strong>Nalog i profil:</strong> dok je nalog aktivan. Kada obrišeš nalog, brišu se nalog, kontakt podaci, adresa, fotografija i CV, a profil ostaje kao „Obrisan nalog“ bez ličnih podataka, da bi ocene i dogovori drugih korisnika ostali razumljivi.',
			'<strong>Poruke u četu:</strong> ostaju sagovorniku i posle brisanja naloga, uz oznaku „Obrisan nalog“.',
			'<strong>Porudžbine i računi:</strong> onoliko koliko propisuju poreski i računovodstveni propisi.',
			'<strong>Kontakt poruke:</strong> dok je potrebno za odgovor, najduže dve godine.',
			'<strong>Evidencija poslatih imejlova:</strong> poslednjih 300 zapisa.',
			'<strong>Saglasnost za promotivne imejlove:</strong> dok je ne povučeš. Zapis o tome kada je data i povučena čuvamo i posle toga, kao dokaz.',
		)
	)

	. smena_b_naslov( '7. Tvoja prava', 2 )
	. smena_b_lista(
		array(
			'<strong>pristup</strong> – da saznaš koje podatke imamo i dobiješ kopiju;',
			'<strong>ispravka i dopuna</strong> – većinu podataka menjaš sam u profilu;',
			'<strong>brisanje</strong> – nalog brišeš sam u Kontrolna tabla → Podešavanja naloga → Obriši nalog;',
			'<strong>ograničenje obrade</strong> i <strong>prigovor</strong> na obradu zasnovanu na legitimnom interesu;',
			'<strong>prenosivost</strong> – istoriju naloga i smena preuzimaš u CSV formatu (Kontrolna tabla → Istorija);',
			'<strong>povlačenje saglasnosti</strong> – bilo kada, bez uticaja na zakonitost ranije obrade;',
			'<strong>pritužba Povereniku</strong> za informacije od javnog značaja i zaštitu podataka o ličnosti, Bulevar kralja Aleksandra 15, Beograd, <a href="https://www.poverenik.rs" rel="nofollow noopener">www.poverenik.rs</a>.',
		)
	)
	. smena_b_p( 'Zahtev pošalji na [smena_firma polje="email_podaci"] sa imejl adrese naloga. Odgovaramo bez odlaganja, a najkasnije u roku od 30 dana.' )

	. '<!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading" id="promotivni-imejlovi">8. Promotivni imejlovi</h2>' . "\n" . '<!-- /wp:heading -->' . "\n"
	. smena_b_p( 'Novosti, popuste i akcije Tezgarenja šaljemo <strong>samo ako si na to pristao</strong> – polje pri registraciji nije unapred označeno, a saglasnost možeš da daš i kasnije u Kontrolna tabla → Podešavanja naloga.' )
	. smena_b_lista(
		array(
			'U dnu svakog promotivnog imejla je link za odjavu – jedan klik, bez prijave.',
			'Odjavu možeš da uradiš i u Podešavanjima naloga, isključivanjem prekidača „Promotivni imejlovi“.',
			'Imejl adrese ne dajemo drugim firmama za njihove reklame.',
			'Obaveštenja koja su deo usluge (nova poruka u četu, podsetnik za smenu, pretplata, račun, promena lozinke) nisu promotivna i stižu bez obzira na ovu saglasnost.',
		)
	)

	. smena_b_naslov( '9. Zaštita podataka', 2 )
	. smena_b_p( 'Veza sa sajtom je šifrovana (HTTPS), lozinke se čuvaju samo u šifrovanom obliku, kontakti radnika vidljivi su samo lokalima sa pretplatom, a pristup administraciji imaju samo ovlašćena lica. Ako dođe do povrede podataka koja može da ugrozi tvoja prava, obavestićemo tebe i Poverenika u zakonskom roku.' )

	. smena_b_naslov( '10. Maloletna lica', 2 )
	. smena_b_p( 'Aplikacija je namenjena punoletnim licima. Ako saznamo da je nalog otvorilo maloletno lice, obrisaćemo ga.' )

	. smena_b_naslov( '11. Izmene politike', 2 )
	. smena_b_p( 'O bitnim izmenama obaveštavamo imejlom ili porukom u aplikaciji. Datum od kog važi trenutna verzija piše na vrhu stranice.' ),
	'smena-pravno'
);
