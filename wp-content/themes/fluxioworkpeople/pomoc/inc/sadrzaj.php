<?php
/**
 * POČETNA uputstva baze znanja. Pri prvom učitavanju se upisuju kao uputstva (Gutenberg blokovi),
 * a posle ih administrator menja u Baza znanja → Sva uputstva. Ako neko uputstvo obriše,
 * ono se NE vraća samo (vraća se dugmetom "Vrati početna uputstva" u Baza znanja → Podešavanja).
 *
 * Ključ (slug) = veza iz aplikacije: smena_pomoc_link( 'otkazivanje-smene' ).
 *
 * Delovi uputstva: 'p' pasus, 'h' podnaslov, 'koraci' numerisana lista, 'lista' lista, 'savet' istaknut savet.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Teme: slug => naziv (redosled = redosled na stranici Pomoć).
 */
function smena_pomoc_teme() {
	return array(
		'prvi-koraci' => 'Prvi koraci',
		'za-radnike'  => 'Za radnike',
		'za-lokale'   => 'Za lokale',
		'smene'       => 'Smene, dogovor i ocene',
		'placanje'    => 'Plaćanje i paketi',
		'nalog'       => 'Nalog i obaveštenja',
	);
}

/**
 * Uputstva: ključ => [ tema, naslov, kratko, delovi ].
 */
function smena_pomoc_pocetna_uputstva() {
	return array(
		'registracija-i-nalog'    => array(
			'prvi-koraci',
			'Kako da napravim nalog i prijavim se',
			'Registracija radnika ili lokala za minut, prijava i jedan uređaj po nalogu.',
			array(
				array( 'koraci', array( 'Klikni „Napravi besplatan nalog“ ili „Prijava“ u zaglavlju.', 'Izaberi da li si <strong>radnik</strong> ili <strong>poslodavac</strong> (lokal).', 'Upiši ime (ili naziv lokala), imejl i lozinku od najmanje 8 znakova i prihvati uslove.', 'Posle registracije otvara se tvoj profil – popuni ga da bi te drugi pronašli.' ) ),
				array( 'h', 'Jedan nalog – jedan uređaj' ),
				array( 'p', 'Kad se prijaviš na novom telefonu ili računaru, automatski se odjavljuješ sa prethodnog. Tako niko drugi ne može da koristi tvoj nalog uporedo sa tobom.' ),
				array( 'savet', 'Zaboravio si lozinku? Na stranici Prijava klikni „Zaboravljena lozinka?“ i link za novu lozinku stiže na imejl.' ),
			),
		),
		'pretraga-i-filteri'      => array(
			'prvi-koraci',
			'Kako da pretražujem poslove i radnike',
			'Brza pretraga, filteri, kalendar za datume, klizač za cenu i sortiranje.',
			array(
				array( 'p', 'Na vrhu berze poslova i berze radnika je <strong>brza pretraga</strong>: izaberi „Kada?“ i „Zanimanje“, pa klikni „Traži“. Oba polja dozvoljavaju više izbora.' ),
				array( 'h', 'Filteri sa strane' ),
				array( 'lista', array( '<strong>Datum</strong> – klikni na polje i u kalendaru označi jedan ili više dana, pa „Primeni“.', '<strong>Zanimanje, vrsta angažovanja, tip lokala, doba dana</strong> – klikni na sve što ti odgovara.', '<strong>Klizač cene</strong> – pomeri levi i desni krug da zadaš raspon naknade ili dnevnice. Naknada po satu se preračunava na celu smenu.', '<strong>Lokacija</strong> se filtrira na berzi poslova; na berzi radnika je nema.' ) ),
				array( 'p', 'Na telefonu filteri izlaze iz leve strane kad klikneš „Filteri“. Rezultate možeš da poređaš (npr. „Najhitnije“, „Najveća naknada“) i da prikažeš kao mrežu ili listu.' ),
				array( 'savet', 'Oglas, profil radnika ili lokala možeš da pošalješ drugima dugmetom „Podeli“ (WhatsApp, Viber, Facebook, imejl…).' ),
			),
		),
		'profil-radnika'          => array(
			'za-radnike',
			'Kako da popunim profil radnika',
			'Zanimanja, specijalnosti, dnevnica, stalno zaposlenje i obaveštenja.',
			array(
				array( 'koraci', array( 'Otvori Kontrolna tabla → Moj profil.', 'Upiši telefon i grad, pa izaberi <strong>sva zanimanja</strong> za koja konkurišeš (npr. konobar i šanker) – pojavljuješ se u pretrazi za svako.', 'Označi uža zanimanja i specijalnosti, iskustvo, jezike i očekivanu dnevnicu.', 'Ako želiš i stalan posao, označi „Dostupan/na i za stalno zaposlenje“ – lokali vide zelenu oznaku.', 'Sačuvaj. Slobodne dane podešavaš u „Moj raspored“.' ) ),
				array( 'savet', 'Telefon, dnevnicu i fotografiju vide samo lokali sa pretplatom. Što je profil potpuniji, to te lokali češće pozivaju.' ),
			),
		),
		'moj-raspored'            => array(
			'za-radnike',
			'Kako da označim kada sam slobodan (Moj raspored)',
			'Kalendar za 30 dana, slobodni dani i sati, privatne smene i podsetnici.',
			array(
				array( 'koraci', array( 'Otvori Moje smene → Moj raspored.', 'Klikni na dan u kalendaru. U prozoru označi da si slobodan i, po potrebi, promeni vreme od–do.', 'Za isti raspored svake nedelje označi „Isto za svaki … do kraja perioda“.', 'Promene se čuvaju odmah.' ) ),
				array( 'p', 'Dogovorene smene se same upisuju u kalendar. Aplikacija ne dozvoljava da prihvatiš smenu koja se preklapa sa drugom.' ),
				array( 'savet', 'Uz paket „Privatni raspored“ upisuješ i smene van Tezgarenja – i za njih stiže podsetnik veče pre.' ),
			),
		),
		'prijava-na-oglas'        => array(
			'za-radnike',
			'Kako da se prijavim na oglas',
			'Prijava, poruka lokalu i šta se dešava posle.',
			array(
				array( 'koraci', array( 'Otvori oglas sa berze poslova.', 'Napiši kratku poruku lokalu (nije obavezno) i klikni „Prijavi se za smenu“.', 'Lokal vidi prijavu i odgovara u četu. Možete da se dogovorite i o ceni.', 'Smena važi tek kad oboje kliknete „Prihvatam smenu“.' ) ),
				array( 'p', 'Pre potvrde možeš da povučeš prijavu bez ikakvih posledica.' ),
				array( 'savet', 'Ako ne možeš da se prijaviš, proveri da li imaš neocenjenu završenu smenu – prvo oceni, pa nastavi.' ),
			),
		),
		'cv-i-pdf'                => array(
			'za-radnike',
			'Kako da napravim CV i preuzmem ga u PDF-u',
			'CV u koracima, šabloni i preuzimanje.',
			array(
				array( 'koraci', array( 'Otvori Kontrolna tabla → CV.', 'Popuni korake: lični podaci, iskustvo, obrazovanje, veštine, jezici… Svaki korak se čuva.', 'Na kraju izaberi šablon i klikni „Preuzmi PDF“.' ) ),
				array( 'p', 'Preuzimanje PDF-a je plaćeni dodatak (važi 30 dana). Tokom promo perioda je besplatno.' ),
			),
		),
		'obavestenja-o-poslovima' => array(
			'za-radnike',
			'Obaveštenja o novim poslovima i praćenje lokala',
			'Sačuvana pretraga sa imejlom i praćenje omiljenih lokala.',
			array(
				array( 'h', 'Obaveštenje o poslovima' ),
				array( 'koraci', array( 'Otvori Kontrolna tabla → Obaveštenja o poslovima.', 'Klikni „+ Novo obaveštenje“, izaberi zanimanje, grad i vrstu angažovanja.', 'Izaberi da li imejl stiže dnevno ili nedeljno.' ) ),
				array( 'h', 'Praćenje lokala' ),
				array( 'p', 'Na profilu lokala klikni „<strong>Prati lokal</strong>“. Kad taj lokal objavi nov oglas, stiže ti imejl. Spisak lokala koje pratiš je na istoj stranici, gde praćenje i gasiš.' ),
			),
		),
		'profil-lokala'           => array(
			'za-lokale',
			'Kako da popunim profil lokala',
			'Podaci lokala, logo i šta radnici vide.',
			array(
				array( 'koraci', array( 'Otvori Kontrolna tabla → Moj profil.', 'Upiši naziv, kratak opis, tip lokala, adresu i grad.', 'Dodaj logo, tip kuhinje, šank i uobičajene događaje – prenose se na sve tvoje oglase.', 'Sačuvaj.' ) ),
				array( 'p', 'Radnici vide ocenu lokala, pouzdanost i broj aktivnih oglasa. Tačna adresa je vidljiva samo prijavljenima.' ),
			),
		),
		'objava-oglasa'           => array(
			'za-lokale',
			'Kako da objavim oglas',
			'Polja oglasa, više zanimanja za jednu osobu, nacrt i izmena.',
			array(
				array( 'koraci', array( 'Klikni „Objavi oglas“.', 'Izaberi zanimanje. Ako <strong>jedna osoba radi više poslova istovremeno</strong> (npr. šank i sala), označi sva.', 'Upiši broj radnika, datum, radno vreme (može preko ponoći), naknadu i način računanja (po smeni, po satu…).', 'Dodaj opis posla i šta je potrebno, pa „Objavi“. Možeš i da sačuvaš nacrt.' ) ),
				array( 'p', 'Za različite ljude na različitim pozicijama objavi poseban oglas za svaku poziciju.' ),
				array( 'savet', 'Radnici koji prate tvoj lokal dobijaju imejl čim objaviš nov oglas.' ),
			),
		),
		'upravljanje-prijavama'   => array(
			'za-lokale',
			'Kako da prihvatim prijave i pozovem radnike',
			'Prijave, pozivi sa berze radnika i kalendar popunjenosti.',
			array(
				array( 'koraci', array( 'Otvori Moji oglasi i izaberi oglas – vidiš sve prijave.', 'Otvori čet sa radnikom, dogovorite detalje i cenu.', 'Kad oboje kliknete „Prihvatam smenu“, radnik je potvrđen i mesto je popunjeno.' ) ),
				array( 'p', 'Radnika možeš i sam da pozoveš: na oglasu klikni „Pronađi slobodne radnike za ovu smenu“ – berza se otvara sa zanimanjem i datumom tog oglasa.' ),
				array( 'savet', 'Ne možeš da potvrdiš više radnika nego što si tražio u oglasu.' ),
			),
		),
		'dogovor-u-cetu'          => array(
			'smene',
			'Kako se dogovara smena u četu',
			'Prihvatam smenu, Odbijam, Predloži cenu.',
			array(
				array( 'p', 'Iznad poruka je <strong>traka dogovora</strong> sa smenom, terminom, cenom i stanjem.' ),
				array( 'lista', array( '<strong>Prihvatam smenu</strong> – tvoja potvrda. Smena je dogovorena kad je potvrde obe strane.', '<strong>Predloži cenu</strong> – nova cena poništava ranija prihvatanja; važi kad je obe strane prihvate.', '<strong>Odbijam</strong> – odustaješ od dogovora, bez penala dok smena nije potvrđena.' ) ),
				array( 'p', 'Ako druga strana nije u aplikaciji, o tvojoj poruci dobija imejl (i WhatsApp, ako ga je uključila).' ),
			),
		),
		'otkazivanje-smene'       => array(
			'smene',
			'Kako da otkažem smenu',
			'Pre potvrde bez posledica, posle potvrde uz razlog i penal.',
			array(
				array( 'h', 'Pre potvrde (dogovor u toku)' ),
				array( 'p', 'Prijavu ili poziv možeš da povučeš, odnosno da odbiješ dogovor – <strong>bez penala</strong>. Klikni „Odbijam“ u četu ili „Odustani od dogovora bez penala“ na kartici smene.' ),
				array( 'h', 'Potvrđena smena' ),
				array( 'koraci', array( 'Otvori Moje smene i pronađi potvrđenu smenu.', 'Klikni „Otkaži potvrđenu smenu“.', 'Upiši <strong>razlog</strong> (obavezno) i klikni „Otkaži smenu“.' ) ),
				array( 'p', 'Otkazivanje potvrđene smene ulazi u evidenciju pouzdanosti i računa se kao prekršaj. Druga strana dobija obaveštenje u četu.' ),
				array( 'savet', 'Javi se što ranije – i u četu napiši šta se desilo. Opravdani slučajevi se izuzimaju posle provere.' ),
			),
		),
		'ocenjivanje'             => array(
			'smene',
			'Kako se ocenjuje posle smene',
			'Obavezne ocene u oba smera.',
			array(
				array( 'koraci', array( 'Kad se smena završi, klikni „Smena je završena“ (ili sačekaj da to uradi druga strana).', 'Otvori Ocene i daj 1–5 zvezdica uz kratak komentar.' ) ),
				array( 'p', 'Ocenjuju se obe strane. Dok ne oceniš završene smene, ne možeš da se prijaviš na nov oglas, odnosno da objaviš nov oglas.' ),
			),
		),
		'penali-i-pouzdanost'     => array(
			'smene',
			'Pouzdanost i penali',
			'Šta je prekršaj i šta se dešava posle tri prekršaja.',
			array(
				array( 'p', 'Prekršaj je <strong>nedolazak</strong> na potvrđenu smenu ili <strong>otkazivanje potvrđene smene</strong>. Broj završenih smena, nedolazaka i otkazivanja je javan na profilu.' ),
				array( 'p', 'Posle ' . ( defined( 'SMENA_PENAL_LIMIT' ) ? (int) SMENA_PENAL_LIMIT : 3 ) . ' prekršaja nalog se privremeno ograničava: radnik ne može nove prijave, lokal ne može nove oglase i pozive. Novčanih kazni nema.' ),
				array( 'savet', 'Ako misliš da je prekršaj upisan greškom, piši nam preko kontakt stranice – administrator može da ispravi evidenciju.' ),
			),
		),
		'pretplata-i-placanje'    => array(
			'placanje',
			'Pretplata, paketi i plaćanje',
			'Šta se plaća, kako se plaća i kada se paket aktivira.',
			array(
				array( 'lista', array( '<strong>Pretplata lokala</strong> (30 dana + 2 dana gratis) – kontakti radnika, objava oglasa, pozivi i čet.', '<strong>Oznaka „traži posao“</strong> (radnik, 7 dana) – istaknut profil.', '<strong>Privatni raspored</strong> (radnik, 1–12 meseci) – smene van aplikacije sa podsetnikom.', '<strong>CV u PDF-u</strong> (radnik, 30 dana preuzimanja).' ) ),
				array( 'koraci', array( 'Otvori Pretplata (ili Paketi) i izaberi paket.', 'Plati pouzećem ili uplatom na račun.', 'Paket se aktivira kad je uplata potvrđena. Nova uplata se nadovezuje na postojeći period.' ) ),
				array( 'p', 'Novac se nikad ne skida sam. Na stranici Pretplata biraš <strong>Automatsku obnovu</strong>: kad je uključena, 3 dana pre isteka stiže porudžbina za sledeći mesec sa linkom za plaćanje; kad je isključena, 5 dana pre isteka stiže podsetnik.' ),
			),
		),
		'obavestenja-i-imejlovi'  => array(
			'nalog',
			'Obaveštenja: imejl i WhatsApp',
			'Koja obaveštenja stižu i kako ih menjaš.',
			array(
				array( 'lista', array( 'Nova poruka u četu – imejl ako nisi u aplikaciji (najviše jedan u 15 minuta po razgovoru).', 'Podsetnik veče pred smenu.', 'Novi oglasi za tvoja obaveštenja i od lokala koje pratiš.', 'Podsetnik pred istek pretplate.' ) ),
				array( 'p', 'Ako je uključeno, u profilu možeš da označiš „Obaveštenja o novim porukama i na WhatsApp“ – stižu na broj telefona iz profila.' ),
				array( 'savet', 'Imejl ne stiže? Proveri folder „Promocije“ ili „Spam“ i dodaj našu adresu u kontakte.' ),
			),
		),
	);
}

/**
 * Delovi uputstva → Gutenberg blokovi.
 */
function smena_pomoc_blokovi( $delovi ) {
	$out = '';
	foreach ( $delovi as $d ) {
		list( $vrsta, $v ) = $d;
		if ( 'p' === $vrsta ) {
			$out .= "<!-- wp:paragraph -->\n<p>" . $v . "</p>\n<!-- /wp:paragraph -->\n\n";
		} elseif ( 'h' === $vrsta ) {
			$out .= "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . $v . "</h3>\n<!-- /wp:heading -->\n\n";
		} elseif ( 'koraci' === $vrsta || 'lista' === $vrsta ) {
			$tag  = 'koraci' === $vrsta ? 'ol' : 'ul';
			$out .= '<!-- wp:list' . ( 'ol' === $tag ? ' {"ordered":true}' : '' ) . " -->\n<{$tag} class=\"wp-block-list\">";
			foreach ( $v as $stavka ) {
				$out .= "<!-- wp:list-item -->\n<li>" . $stavka . "</li>\n<!-- /wp:list-item -->";
			}
			$out .= "</{$tag}>\n<!-- /wp:list -->\n\n";
		} elseif ( 'savet' === $vrsta ) {
			$out .= "<!-- wp:paragraph {\"className\":\"smena-savet\"} -->\n<p class=\"smena-savet\"><strong>Savet:</strong> " . $v . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
	}
	return $out;
}

/**
 * Upiši početna uputstva koja ne postoje (jednom; ponovo samo na zahtev administratora).
 */
function smena_pomoc_upisi_pocetna( $prisilno = false ) {
	if ( ! $prisilno && get_option( 'smena_pomoc_v1' ) ) {
		return 0;
	}
	$teme = array();
	foreach ( smena_pomoc_teme() as $slug => $naziv ) {
		$t = term_exists( $slug, 'uputstvo_tema' );
		if ( ! $t ) {
			$t = wp_insert_term( $naziv, 'uputstvo_tema', array( 'slug' => $slug ) );
		}
		$teme[ $slug ] = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
	}
	$broj = 0;
	$red  = 0;
	foreach ( smena_pomoc_pocetna_uputstva() as $kljuc => $u ) {
		++$red;
		if ( get_page_by_path( $kljuc, OBJECT, 'uputstvo' ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'uputstvo',
				'post_status'  => 'publish',
				'post_name'    => $kljuc,
				'post_title'   => $u[1],
				'post_excerpt' => $u[2],
				'post_content' => smena_pomoc_blokovi( $u[3] ),
				'menu_order'   => $red,
			)
		);
		if ( $id && ! is_wp_error( $id ) && ! empty( $teme[ $u[0] ] ) ) {
			wp_set_object_terms( $id, array( $teme[ $u[0] ] ), 'uputstvo_tema' );
			++$broj;
		}
	}
	update_option( 'smena_pomoc_v1', 1 );
	return $broj;
}
add_action( 'init', 'smena_pomoc_upisi_pocetna', 40 );
