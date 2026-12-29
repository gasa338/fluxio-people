<?php
/**
 * Spisak SVIH imejlova koje aplikacija šalje (kao WooCommerce → Podešavanja → Imejlovi).
 *
 * Novi imejl:
 *   1. dodaj ga ovde (ili filterom smena_mejl_tipovi),
 *   2. šalji ga sa smena_email( 'kljuc', $za, $naslov, $sadrzaj ).
 *
 * Polja:
 *   naziv    – naziv u administraciji
 *   opis     – šta korisnik dobija
 *   primalac – Radnik / Lokal / Radnik i lokal / Administrator
 *   kada     – šta ga pokreće
 *   grupa    – za grupisanje u listi
 *   zamene   – posebne oznake koje se mogu koristiti u naslovu i tekstu (pored opštih)
 *   primer   – primer za pregled i probno slanje
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Opšte oznake – rade u svakom imejlu.
 */
function smena_mejl_opste_zamene() {
	return array(
		'{naslov}'  => 'naslov koji aplikacija napravi za ovaj imejl',
		'{sadrzaj}' => 'tekst koji aplikacija napravi (detalji, linkovi)',
		'{ime}'     => 'ime primaoca',
		'{sajt}'    => 'naziv sajta (Tezgarenje)',
		'{url}'     => 'adresa sajta',
	);
}

/**
 * Sve vrste imejlova.
 */
function smena_mejl_tipovi() {
	$tipovi = array(
		'cet_poruka'         => array(
			'naziv'    => 'Nova poruka u četu',
			'opis'     => 'Isečak poruke i link na razgovor. Šalje se samo ako primalac nije u aplikaciji, najviše jednom u 15 minuta po razgovoru.',
			'primalac' => 'Radnik i lokal',
			'kada'     => 'Nova poruka u četu',
			'grupa'    => 'Čet',
			'zamene'   => array( '{od}' => 'ko je poslao poruku', '{smena}' => 'naziv smene (ako je razgovor o smeni)' ),
			'primer'   => array( 'Tezgarenje: nova poruka od Bistro na uglu', "Bistro na uglu (smena: Konobar za vikend) ti je poslao poruku:\n\nDa li možete u subotu od 18 do 24?\n\nOdgovori u aplikaciji: " . home_url( '/poruke/' ) ),
		),
		'cet_dogovor'        => array(
			'naziv'    => 'Promena u dogovoru o smeni',
			'opis'     => 'Sistemska poruka iz četa: prihvatanje, odbijanje, predlog cene, potvrda smene.',
			'primalac' => 'Radnik i lokal',
			'kada'     => 'Akcija u pregovoru (Prihvatam / Odbijam / Predloži cenu)',
			'grupa'    => 'Čet',
			'zamene'   => array( '{smena}' => 'naziv smene' ),
			'primer'   => array( 'Tezgarenje: promena u dogovoru (smena: Konobar za vikend)', "Smena je potvrđena. Dogovorena cena: 4.500 RSD.\n\nOdgovori u aplikaciji: " . home_url( '/poruke/' ) ),
		),
		'podsetnik_radnik'   => array(
			'naziv'    => 'Podsetnik radniku: sutra radiš',
			'opis'     => 'Detalji smene (lokal, vreme, adresa, cena) i linkovi na čet i raspored.',
			'primalac' => 'Radnik',
			'kada'     => 'Veče pred potvrđenu smenu (od 18 h)',
			'grupa'    => 'Smene',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: sutra radiš – Bistro na uglu u 18–24 h', "Podsetnik: sutra (19.12.2026) imaš smenu.\n\nSmena: Konobar za vikend\nLokal: Bistro na uglu\nVreme: 18–24 h\nAdresa: Njegoševa 24, Beograd\nCena: 4.500 RSD" ),
		),
		'podsetnik_lokal'    => array(
			'naziv'    => 'Podsetnik lokalu: sutra dolaze radnici',
			'opis'     => 'Spisak potvrđenih radnika po oglasu.',
			'primalac' => 'Lokal',
			'kada'     => 'Veče pred smenu (od 18 h)',
			'grupa'    => 'Smene',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: sutra – Konobar za vikend (2 radnika)', "Podsetnik: sutra (19.12.2026, 18–24 h) je smena „Konobar za vikend\".\n\nPotvrđeni radnici:\n- Milica Petrović\n- Marko Jovanović" ),
		),
		'podsetnik_privatna' => array(
			'naziv'    => 'Podsetnik za privatnu smenu',
			'opis'     => 'Smena iz privatnog rasporeda (plaćeni dodatak).',
			'primalac' => 'Radnik',
			'kada'     => 'Veče pred privatnu smenu',
			'grupa'    => 'Smene',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: sutra radiš – Kafana Zlatni bokal 17–23 h', 'Podsetnik iz tvog privatnog rasporeda: sutra (19.12.2026) radiš u Kafana Zlatni bokal, 17–23 h.' ),
		),
		'pracenje_oglas'     => array(
			'naziv'    => 'Lokal koji pratiš objavio je oglas',
			'opis'     => 'Novi oglas lokala koji radnik prati (dugme „Prati lokal“ na profilu lokala).',
			'primalac' => 'Radnik',
			'kada'     => 'Lokal objavi novi oglas',
			'grupa'    => 'Poslovi',
			'zamene'   => array( '{lokal}' => 'naziv lokala', '{oglas}' => 'naslov oglasa' ),
			'primer'   => array( 'Tezgarenje: Bistro na uglu traži – Konobar za vikend', "Bistro na uglu je objavio novi oglas.\n\nKonobar za vikend\nPet, 19.12. · 18–24 h · Beograd\n\nPogledaj oglas: " . home_url( '/' ) ),
		),
		'posao_obavestenje'  => array(
			'naziv'    => 'Novi oglasi za sačuvanu pretragu',
			'opis'     => 'Do 10 novih oglasa za radnikovo obaveštenje o poslovima (zanimanje, grad, vrsta).',
			'primalac' => 'Radnik',
			'kada'     => 'Dnevno ili nedeljno, po izboru radnika',
			'grupa'    => 'Poslovi',
			'zamene'   => array(),
			'primer'   => array( 'Novi oglasi: Konobar · Beograd (2)', "Zdravo,\n\nnovi oglasi za tvoje obaveštenje „Konobar · Beograd\":\n\n• Konobar – Bistro na uglu, Beograd\n• Konobar – Kafana Zlatni bokal, Beograd" ),
		),
		'pretplata_istice'   => array(
			'naziv'    => 'Pretplata uskoro ističe',
			'opis'     => 'Podsetnik sa linkom za produženje. Ne šalje se kad je uključena automatska obnova (tada stiže porudžbina obnove).',
			'primalac' => 'Lokal',
			'kada'     => '5 dana pre isteka pretplate',
			'grupa'    => 'Pretplata',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: pretplata ističe 24.12.2026', "Pretplata za Bistro na uglu važi do 24.12.2026.\n\nProduži pretplatu ovde: " . home_url( '/pretplata/' ) ),
		),
		'pretplata_istekla'  => array(
			'naziv'    => 'Pretplata je istekla',
			'opis'     => 'Obaveštenje da su plaćene opcije isključene.',
			'primalac' => 'Lokal',
			'kada'     => 'Dan posle isteka pretplate',
			'grupa'    => 'Pretplata',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: pretplata je istekla', "Pretplata je istekla. Plaćene opcije su isključene dok ne stigne nova uplata.\n\nProduži pretplatu: " . home_url( '/pretplata/' ) ),
		),
		'promo_istice'       => array(
			'naziv'    => 'Promo period uskoro ističe',
			'opis'     => 'Poziv lokalima da aktiviraju pretplatu pre kraja globalnog promo perioda.',
			'primalac' => 'Lokal',
			'kada'     => '5 dana pre kraja globalnog promo-a',
			'grupa'    => 'Pretplata',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje: promo period ističe 31.01.2027', "Promo period u kom su sve opcije za poslodavce besplatne traje do 31.01.2027.\n\nAktiviraj pretplatu: " . home_url( '/pretplata/' ) ),
		),
		'kontakt'            => array(
			'naziv'    => 'Poruka sa kontakt forme',
			'opis'     => 'Ime, imejl, tema i poruka posetioca. „Odgovori“ ide direktno posetiocu.',
			'primalac' => 'Administrator',
			'kada'     => 'Posetilac pošalje kontakt formu',
			'grupa'    => 'Sajt',
			'zamene'   => array(),
			'primer'   => array( 'Tezgarenje kontakt: saradnja – Petar', "Ime: Petar\nImejl: petar@example.com\nTema: saradnja\n\nZdravo, zanima me saradnja za letnju sezonu." ),
		),
	);
	return apply_filters( 'smena_mejl_tipovi', $tipovi );
}

/**
 * Podešavanja jednog imejla (iz administracije): uključen, naslov, zaglavlje, tekst. Prazno = podrazumevano.
 */
function smena_mejl_tip_podesavanja( $tip ) {
	$sve = get_option( 'smena_mejlovi', array() );
	$p   = isset( $sve[ $tip ] ) && is_array( $sve[ $tip ] ) ? $sve[ $tip ] : array();
	return wp_parse_args(
		$p,
		array(
			'ukljucen'  => 1,
			'naslov'    => '',
			'zaglavlje' => '',
			'tekst'     => '',
		)
	);
}

/**
 * Opšta podešavanja imejlova (stalna – nema ih u administraciji).
 * Način slanja i adresu pošiljaoca podešava SMTP dodatak (npr. WP Mail SMTP + Brevo), vidi mejlovi/README.md.
 */
function smena_mejl_podesavanja() {
	return array(
		'format'    => 'html',
		'od_ime'    => SMENA_NAZIV,
		'od_adresa' => '', // Adresu daje SMTP dodatak (Force From Email).
		'podnozje'  => 'Ovaj imejl je poslala aplikacija ' . SMENA_NAZIV . '. Podešavanja obaveštenja menjaš u kontrolnoj tabli.',
	);
}
