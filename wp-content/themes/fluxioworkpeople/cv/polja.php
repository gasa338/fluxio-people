<?php
/**
 * CV – STRUKTURA POLJA (jedino mesto gde se polja dodaju, menjaju ili brišu).
 *
 * Sekcija:
 *   'kljuc_sekcije' => array(
 *       'naslov' => 'Naslov u formi i u CV-u',
 *       'opis'   => 'Pomoćni tekst ispod naslova (opciono)',
 *       'korak'  => 'Kratak naziv u traci koraka (opciono, inače naslov)',
 *   Svaka sekcija je JEDAN KORAK forme (redosled = redosled ovde); poslednji korak je uvek "Preuzmi PDF".
 *       'polja'  => array( 'kljuc_polja' => POLJE, … ),
 *   )
 *
 * POLJE:
 *   'label'     => 'Naziv',
 *   'tip'       => text | textarea | email | tel | url | date | month | number | select | checkboxes | ponavljanje,
 *   'obavezno'  => true,                     // mora da se popuni da bi CV bio "kompletan"
 *   'profil'    => 'grad' | 'naslov',        // VEZA SA PROFILOM RADNIKA: čita se iz profila i čuva nazad u profil
 *                                            //   ('naslov' = ime i prezime profila, ostalo = meta ključ iz smena_fields('radnik'))
 *   'privatno'  => true,                     // vide ga samo radnik i poslodavci sa pretplatom (kao telefon na profilu)
 *   'opcije'    => array( 'kljuc' => 'Naziv' ) ili 'lista:strucne' (lista koja se menja u adminu: Smena → CV liste),
 *   'ostalo'    => true,                     // checkboxes: dodatno polje "Ostalo" za slobodan unos
 *   'max'       => 800,                      // najviše znakova (text, textarea) / stavki (ponavljanje)
 *   'pomoc'     => 'Pomoćni tekst',
 *   'placeholder' => 'Primer unosa',
 *   'polja'     => array( … ),               // samo za 'ponavljanje' (npr. svako radno mesto) – ista pravila kao gore
 *   'sirina'    => 'pola',                   // u formi: pola širine na desktopu (podrazumevano puna)
 *
 * Polja bez 'profil' pripadaju samo CV-u i čuvaju se u tabeli wp_smena_cv.
 * Novo polje = nov red ovde. Struktura baze se ne menja.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sve sekcije i polja CV-a.
 */
function smena_cv_struktura() {
	$godine = array( '' => '—' );
	for ( $g = (int) current_time( 'Y' ) + 4; $g >= 1960; $g-- ) {
		$godine[ (string) $g ] = (string) $g;
	}

	$struktura = array(

		'osnovno'     => array(
			'naslov' => '1. Osnovni podaci',
			'korak'  => 'Osnovno',
			'opis'   => 'Ime, grad, telefon i imejl su isti kao na tvom profilu – izmena ovde menja i profil.',
			'polja'  => array(
				'ime'            => array( 'label' => 'Ime i prezime', 'tip' => 'text', 'obavezno' => true, 'profil' => 'naslov', 'sirina' => 'pola' ),
				'datum_rodjenja' => array( 'label' => 'Datum rođenja', 'tip' => 'date', 'privatno' => true, 'pomoc' => 'Opciono, ali poslodavci ga često traže.', 'sirina' => 'pola' ),
				'grad'           => array( 'label' => 'Mesto prebivališta (grad)', 'tip' => 'text', 'obavezno' => true, 'profil' => 'grad', 'placeholder' => 'Beograd, Vračar', 'sirina' => 'pola' ),
				'telefon'        => array( 'label' => 'Telefon', 'tip' => 'tel', 'obavezno' => true, 'profil' => 'telefon', 'privatno' => true, 'placeholder' => '+381 6x xxx xxxx', 'sirina' => 'pola' ),
				'email'          => array( 'label' => 'Imejl adresa', 'tip' => 'email', 'obavezno' => true, 'profil' => 'email', 'privatno' => true, 'sirina' => 'pola' ),
				'link'           => array( 'label' => 'LinkedIn / portfolio', 'tip' => 'url', 'privatno' => true, 'placeholder' => 'https://', 'sirina' => 'pola' ),
				'vozacka'        => array( 'label' => 'Vozačka dozvola – kategorije', 'tip' => 'checkboxes', 'opcije' => array( 'A' => 'A', 'B' => 'B', 'BE' => 'BE', 'C' => 'C', 'D' => 'D' ), 'pomoc' => 'Ništa označeno = nemam vozačku.' ),
				'drzavljanstvo'  => array( 'label' => 'Državljanstvo', 'tip' => 'text', 'placeholder' => 'Srbija', 'sirina' => 'pola' ),
				'radna_dozvola'  => array( 'label' => 'Radna dozvola', 'tip' => 'select', 'opcije' => array( '' => '—', 'srbija' => 'Srbija', 'eu' => 'Evropska unija', 'srbija-eu' => 'Srbija i EU', 'ostalo' => 'Druge zemlje' ), 'pomoc' => 'Bitno za rad u inostranstvu i sezonu.', 'sirina' => 'pola' ),
			),
		),

		'sazetak'     => array(
			'naslov' => '2. Profesionalni sažetak',
			'korak'  => 'Sažetak',
			'polja'  => array(
				'sazetak'  => array( 'label' => 'Kratko o tebi', 'tip' => 'textarea', 'obavezno' => true, 'max' => 800, 'pomoc' => '3–5 rečenica: ko si, koliko iskustva imaš, u kojoj vrsti ugostiteljstva (restoran, hotel, bar, kafić, ketering) i šta te izdvaja.', 'placeholder' => 'Konobar sa 6 godina iskustva u restoranima i na proslavama…' ),
				'iskustvo' => array( 'label' => 'Ukupno godina iskustva', 'tip' => 'number', 'profil' => 'iskustvo', 'sirina' => 'pola' ),
			),
		),

		'rad'         => array(
			'naslov' => '3. Radno iskustvo',
			'korak'  => 'Iskustvo',
			'opis'   => 'Od najnovijeg ka starijem. Sortira se automatski po datumu.',
			'polja'  => array(
				'iskustva' => array(
					'label' => 'Radno mesto',
					'tip'   => 'ponavljanje',
					'max'   => 15,
					'polja' => array(
						'pozicija' => array( 'label' => 'Pozicija', 'tip' => 'text', 'obavezno' => true, 'placeholder' => 'Konobar, barmen, šef smene, kuvar…', 'sirina' => 'pola' ),
						'objekat'  => array( 'label' => 'Objekat / firma', 'tip' => 'text', 'obavezno' => true, 'sirina' => 'pola' ),
						'lokacija' => array( 'label' => 'Lokacija', 'tip' => 'text', 'placeholder' => 'Beograd', 'sirina' => 'pola' ),
						'od'       => array( 'label' => 'Od (mesec/godina)', 'tip' => 'month', 'obavezno' => true, 'sirina' => 'pola' ),
						'do'       => array( 'label' => 'Do (prazno = i sada radim)', 'tip' => 'month', 'sirina' => 'pola' ),
						'zadaci'   => array( 'label' => 'Ključni zadaci (svaki u novom redu, 3–5)', 'tip' => 'textarea', 'max' => 600, 'placeholder' => "Opsluživanje 40+ stolova dnevno\nVođenje smene od 5 ljudi\nRad na POS sistemu" ),
					),
				),
			),
		),

		'obrazovanje' => array(
			'naslov' => '4. Obrazovanje',
			'korak'  => 'Obrazovanje',
			'polja'  => array(
				'skole' => array(
					'label' => 'Škola',
					'tip'   => 'ponavljanje',
					'max'   => 6,
					'polja' => array(
						'skola'   => array( 'label' => 'Škola / fakultet', 'tip' => 'text', 'obavezno' => true, 'sirina' => 'pola' ),
						'smer'    => array( 'label' => 'Smer / zanimanje', 'tip' => 'text', 'placeholder' => 'Ugostiteljski tehničar, kuvar…', 'sirina' => 'pola' ),
						'stepen'  => array( 'label' => 'Stepen', 'tip' => 'select', 'opcije' => array( '' => '—', 'srednja' => 'Srednja škola', 'visa' => 'Viša škola', 'visoka' => 'Fakultet', 'kurs' => 'Kurs / obuka' ), 'sirina' => 'pola' ),
						'godina'  => array( 'label' => 'Godina završetka', 'tip' => 'select', 'opcije' => $godine, 'sirina' => 'pola' ),
						'diploma' => array( 'label' => 'Sertifikati / diplome', 'tip' => 'text' ),
					),
				),
			),
		),

		'vestine'     => array(
			'naslov' => '5. Korisna znanja i veštine',
			'korak'  => 'Veštine',
			'polja'  => array(
				'strucne' => array( 'label' => 'Stručne veštine', 'tip' => 'checkboxes', 'opcije' => 'lista:strucne', 'ostalo' => true ),
				'meke'    => array( 'label' => 'Meke veštine', 'tip' => 'checkboxes', 'opcije' => 'lista:meke', 'ostalo' => true ),
			),
		),

		'jezici'      => array(
			'naslov' => '6. Jezici',
			'korak'  => 'Jezici',
			'polja'  => array(
				'jezici_lista' => array(
					'label' => 'Jezik',
					'tip'   => 'ponavljanje',
					'max'   => 10,
					'polja' => array(
						'jezik' => array( 'label' => 'Jezik', 'tip' => 'text', 'obavezno' => true, 'placeholder' => 'Engleski', 'sirina' => 'pola' ),
						'nivo'  => array( 'label' => 'Nivo', 'tip' => 'select', 'opcije' => array( '' => '—', 'A1' => 'A1 – početni', 'A2' => 'A2 – osnovni', 'B1' => 'B1 – srednji', 'B2' => 'B2 – viši srednji', 'C1' => 'C1 – napredni', 'C2' => 'C2 – tečno', 'maternji' => 'Maternji' ), 'sirina' => 'pola' ),
					),
				),
			),
		),

		'sertifikati' => array(
			'naslov' => '7. Dodatni sertifikati i obuke',
			'korak'  => 'Sertifikati',
			'polja'  => array(
				'obuke' => array( 'label' => 'Sertifikati i obuke', 'tip' => 'checkboxes', 'opcije' => 'lista:sertifikati', 'ostalo' => true ),
			),
		),
	);

	return apply_filters( 'smena_cv_struktura', $struktura );
}

/**
 * Podrazumevane liste za izbor (menjaju se u adminu: Smena → CV liste).
 */
function smena_cv_liste_podrazumevano() {
	return array(
		'strucne'     => array(
			'Poznavanje POS sistema (Micros, Square, GastroPOS…)',
			'Rad na kasi / fiskalizacija',
			'Priprema i serviranje kafe (barista)',
			'Kokteli / mixologija',
			'Poznavanje vina (sommelier nivo)',
			'Servis hrane i pića',
			'Postavljanje i održavanje stolova',
			'Rad u kuhinji (priprema, HACCP)',
			'Recepcija / rezervacije (Booking, Opera)',
		),
		'meke'        => array(
			'Komunikativnost',
			'Timski rad',
			'Rad pod pritiskom',
			'Strpljenje i ljubaznost',
			'Brza prilagodljivost',
			'Rešavanje konflikata sa gostima',
			'Multitasking',
		),
		'sertifikati' => array(
			'HACCP / higijena hrane',
			'Barista kurs',
			'Sommelier kurs',
			'Kurs koktela',
			'Prva pomoć',
			'Zaštita na radu',
			'Kurs stranog jezika',
		),
	);
}
