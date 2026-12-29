<?php
/**
 * Polja za CPT-ove.
 *
 * Sva polja su definisana na JEDNOM mestu (smena_fields). Iste definicije koriste:
 *  - admin meta box (cpt-*.php)
 *  - frontend forme (views/forma-*.php)
 *  - čuvanje podataka (smena_save_fields)
 *
 * Definicija polja:
 *  'kljuc' => array(
 *      'label'    => 'Naziv',
 *      'type'     => text|textarea|number|email|tel|date|time|select|checkboxes|checkbox|termini,
 *      'options'  => array( 'vrednost' => 'Naziv' ),   // za select / checkboxes
 *      'groups'   => array( 'Grupa' => array(...) ),     // za checkboxes sa grupama
 *      'section'  => 'Naziv sekcije u formi',
 *      'required' => true,
 *      'help'     => 'Pomoćni tekst',
 *      'admin'    => true,  // polje vidi i menja samo administrator
 *      'ekran'    => 'raspored', // polje se prikazuje/čuva na drugom ekranu (podrazumevano 'profil')
 *      'zavisi_od'=> 'zanimanje', // grupe opcija se prikazuju samo za izabrana zanimanja (smena_zanimanje_grupe)
 *  )
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definicije polja po tipu posta.
 */
function smena_fields( $post_type ) {
	$fields = array();

	if ( 'radnik' === $post_type ) {
		$fields = array(
			'telefon'         => array( 'label' => 'Broj telefona', 'type' => 'tel', 'section' => '01 / Osnovni podaci', 'required' => true, 'placeholder' => '+381 6x xxx xxxx', 'help' => 'Vidljivo samo potvrđenim poslodavcima sa pretplatom.' ),
			'email'           => array( 'label' => 'Kontakt imejl', 'type' => 'email', 'section' => '01 / Osnovni podaci' ),

			'grad'            => array( 'label' => 'Grad i opština', 'type' => 'text', 'section' => '02 / Lokacija i posao', 'required' => true, 'placeholder' => 'Beograd, Zvezdara' ),
			'adresa'          => array( 'label' => 'Adresa · nije javna', 'type' => 'text', 'section' => '02 / Lokacija i posao', 'placeholder' => 'Ulica i broj' ),
			'radius'          => array( 'label' => 'Koliko daleko možeš da radiš?', 'type' => 'select', 'section' => '02 / Lokacija i posao', 'options' => array( '5' => 'Do 5 km od moje lokacije', '10' => 'Do 10 km od moje lokacije', '20' => 'Do 20 km od moje lokacije', '50' => 'Do 50 km od moje lokacije', '0' => 'Bilo gde' ) ),
			'zanimanje'       => array( 'label' => 'Zanimanja', 'type' => 'checkboxes', 'section' => '02 / Lokacija i posao', 'required' => true, 'options' => smena_zanimanja(), 'help' => 'Izaberi sva zanimanja za koja konkurišeš – npr. konobar i barmen. Pojavljuješ se u pretrazi za svako od njih.' ),
			'specijalizacije' => array( 'label' => 'Uža zanimanja i specijalizacije', 'type' => 'checkboxes', 'section' => '02 / Lokacija i posao', 'groups' => smena_specijalizacije(), 'zavisi_od' => 'zanimanje', 'help' => 'Prikazuju se specijalnosti za zanimanja koja si izabrao iznad.' ),
			'iskustvo'        => array( 'label' => 'Radno iskustvo (godina)', 'type' => 'number', 'section' => '02 / Lokacija i posao' ),
			'vestine'         => array( 'label' => 'Iskustvo, veštine i kvalifikacije', 'type' => 'textarea', 'section' => '02 / Lokacija i posao', 'placeholder' => 'Kokteli, priprema bara, rad na proslavama. Završena obuka za barmena.' ),
			'jezici'          => array( 'label' => 'Jezici', 'type' => 'text', 'section' => '02 / Lokacija i posao', 'placeholder' => 'Srpski, engleski' ),
			'dnevnica'        => array( 'label' => 'Dnevnica od (RSD, automatski – najmanja dnevnica po zanimanju)', 'type' => 'number', 'admin' => true ),
			'dnevnica_do'     => array( 'label' => 'Dnevnica do (RSD, automatski – najveća dnevnica po zanimanju)', 'type' => 'number', 'admin' => true ),
			'dnevnice'        => array( 'label' => 'Očekivana dnevnica po zanimanju (RSD)', 'type' => 'cene', 'section' => '02 / Lokacija i posao', 'zavisi_od' => 'zanimanje', 'help' => 'Za svako zanimanje upiši dnevnicu koju očekuješ – npr. barmen 5.000, konobar na proslavama 10.000. Lokali vide raspon (5.000–10.000 RSD). Vidljivo samo poslodavcima sa pretplatom.' ),
			'tip_lokala'      => array( 'label' => 'Koji tip posla najviše želiš?', 'type' => 'checkboxes', 'section' => '02 / Lokacija i posao', 'options' => smena_tipovi_lokala() ),
			'doba'            => array( 'label' => 'Doba dana', 'type' => 'checkboxes', 'section' => '02 / Lokacija i posao', 'options' => smena_doba_dana() ),
			'zive_svirke'     => array( 'label' => 'Rad na živim svirkama', 'type' => 'checkbox', 'section' => '02 / Lokacija i posao' ),

			'sati_od'         => array( 'label' => 'Uobičajeno slobodan od', 'type' => 'time', 'ekran' => 'raspored', 'section' => '03 / Dostupnost', 'help' => 'Upisuje se automatski za svaki dan koji označiš.' ),
			'sati_do'         => array( 'label' => 'Uobičajeno slobodan do', 'type' => 'time', 'ekran' => 'raspored', 'section' => '03 / Dostupnost', 'help' => 'Ako je „do" manje od „od" (npr. 16:00–02:00), smena prelazi ponoć.' ),
			'dostupnost'      => array( 'label' => 'Slobodni dani i sati', 'type' => 'termini', 'ekran' => 'raspored', 'section' => '03 / Dostupnost', 'help' => 'Označi dane kada možeš da radiš i po potrebi promeni vreme za pojedini dan. Prazno vreme = uobičajeno vreme (ili ceo dan ako ga nisi upisao). Lokali te nalaze po tim terminima.' ),
			'angazovanja'     => array( 'label' => 'Vrste angažovanja', 'type' => 'checkboxes', 'section' => '03 / Dostupnost', 'options' => smena_vrste_angazovanja() ),
			'stalno'          => array( 'label' => 'Dostupan/na i za stalno zaposlenje', 'type' => 'checkbox', 'section' => '03 / Dostupnost', 'help' => 'Poslodavci vide oznaku „Stalno zaposlenje“ na tvom profilu i mogu da te pronađu po njoj.' ),
			'oznaka_zahtev'   => array( 'label' => 'Dostupan odmah · zahtev za oznaku „traži posao" (' . SMENA_DANA_OZNAKE . ' dana)', 'type' => 'checkbox', 'section' => '03 / Dostupnost', 'help' => 'Plaćena oznaka je vidljiva i ne menja redosled po oceni.' ),

			'oznaka_do'       => array( 'label' => 'Oznaka „traži posao" aktivna do', 'type' => 'date', 'admin' => true ),
			'raspored_do'     => array( 'label' => 'Privatni raspored aktivan do', 'type' => 'date', 'admin' => true ),
			'raspored_zahtev' => array( 'label' => 'Zahtev za privatni raspored (čeka plaćanje)', 'type' => 'checkbox', 'admin' => true ),
			'prosek'          => array( 'label' => 'Prosečna ocena', 'type' => 'number', 'admin' => true ),
			'broj_ocena'      => array( 'label' => 'Broj ocena', 'type' => 'number', 'admin' => true ),
			'zavrsene'        => array( 'label' => 'Završene smene', 'type' => 'number', 'admin' => true ),
			'nedolasci'       => array( 'label' => 'Nedolasci', 'type' => 'number', 'admin' => true ),
			'otkazivanja'     => array( 'label' => 'Neopravdana otkazivanja', 'type' => 'number', 'admin' => true ),
		);
	}

	if ( 'poslodavac' === $post_type ) {
		$fields = array(
			'tip_lokala'       => array( 'label' => 'Tip lokala', 'type' => 'select', 'required' => true, 'options' => smena_tipovi_lokala() ),
			'tip_kuhinje'      => array( 'label' => 'Tip kuhinje', 'type' => 'text', 'placeholder' => 'Mediteranska · riblja', 'help' => 'Prenosi se automatski na sve tvoje oglase.' ),
			'tip_sanka'        => array( 'label' => 'Šank i pića', 'type' => 'text', 'placeholder' => 'Koktel bar · craft pivo · vinska karta · espresso bar', 'help' => 'Prenosi se automatski na sve tvoje oglase.' ),
			'dogadjaji'        => array( 'label' => 'Uobičajeni događaji', 'type' => 'text', 'placeholder' => 'Redovan servis · privatne proslave · žive svirke' ),
			'adresa'           => array( 'label' => 'Adresa', 'type' => 'text', 'required' => true, 'placeholder' => 'Njegoševa 24' ),
			'grad'             => array( 'label' => 'Grad i opština', 'type' => 'text', 'required' => true, 'placeholder' => 'Beograd, Vračar' ),
			'telefon'          => array( 'label' => 'Kontakt telefon', 'type' => 'tel' ),
			'email'            => array( 'label' => 'Kontakt imejl', 'type' => 'email' ),

			'potvrdjen'        => array( 'label' => 'Potvrđen poslodavac', 'type' => 'checkbox', 'admin' => true ),
			'pretplata_do'     => array( 'label' => 'Pretplata aktivna do', 'type' => 'date', 'admin' => true ),
			'pretplata_zahtev' => array( 'label' => 'Zahtev za pretplatu (čeka plaćanje)', 'type' => 'checkbox', 'admin' => true ),
			'auto_obnova'      => array( 'label' => 'Automatska obnova pretplate (bira lokal u svom nalogu)', 'type' => 'checkbox', 'admin' => true ),
			'prosek'           => array( 'label' => 'Prosečna ocena', 'type' => 'number', 'admin' => true ),
			'broj_ocena'       => array( 'label' => 'Broj ocena', 'type' => 'number', 'admin' => true ),
			'zavrsene'         => array( 'label' => 'Završene smene', 'type' => 'number', 'admin' => true ),
			'otkazivanja'      => array( 'label' => 'Neopravdana otkazivanja', 'type' => 'number', 'admin' => true ),
		);
	}

	if ( 'oglas' === $post_type ) {
		$fields = array(
			'zanimanje'      => array( 'label' => 'Zanimanje (šta jedna osoba radi)', 'type' => 'checkboxes', 'required' => true, 'options' => smena_zanimanja(), 'help' => 'Ako jedna osoba u smeni radi više poslova istovremeno (npr. šank i sala), izaberi sva zanimanja. Za različite ljude na različitim pozicijama objavi poseban oglas za svaku poziciju.' ),
			'broj_radnika'   => array( 'label' => 'Broj radnika', 'type' => 'number', 'required' => true ),
			'poneti'         => array( 'label' => 'Šta radnik treba da ponese', 'type' => 'lista', 'vrsta' => 'poneti', 'placeholder' => "Sanitarna knjižica
Bela košulja", 'help' => 'Svaka stavka u novom redu. Gotove liste praviš u Kontrolna tabla → Šabloni.' ),
			'duznosti'       => array( 'label' => 'Dužnosti u smeni', 'type' => 'lista', 'vrsta' => 'duznosti', 'placeholder' => "Dopuna toalet papira
Savijanje i poliranje pribora
Briga o rezervacijama", 'help' => 'Svaka stavka u novom redu – radnik je vidi kao listu na oglasu.' ),
			'vestine'        => array( 'label' => 'Iskustvo i posebne veštine', 'type' => 'textarea', 'placeholder' => 'Iskustvo u restoranu i poznavanje ribljeg menija…' ),
			'vrsta'          => array( 'label' => 'Vrsta angažovanja', 'type' => 'select', 'required' => true, 'options' => smena_vrste_angazovanja() ),
			'datum'          => array( 'label' => 'Datum početka', 'type' => 'date', 'required' => true ),
			'trajanje'       => array( 'label' => 'Trajanje angažmana', 'type' => 'text', 'placeholder' => 'jedan dan · cela sezona · 3 vikenda' ),
			'vreme_od'       => array( 'label' => 'Radno vreme od', 'type' => 'time', 'required' => true ),
			'vreme_do'       => array( 'label' => 'Radno vreme do', 'type' => 'time', 'required' => true ),
			'naknada'        => array( 'label' => 'Naknada (RSD)', 'type' => 'number', 'required' => true ),
			'naknada_tip'    => array( 'label' => 'Naknada se računa', 'type' => 'select', 'options' => smena_naknada_tipovi() ),
			'isplata'        => array( 'label' => 'Trenutak isplate', 'type' => 'text', 'placeholder' => 'Isplata po završetku smene' ),
			'adresa'         => array( 'label' => 'Tačna adresa rada', 'type' => 'text', 'required' => true, 'placeholder' => 'Njegoševa 24' ),
			'grad'           => array( 'label' => 'Grad i opština', 'type' => 'text', 'required' => true, 'placeholder' => 'Beograd, Vračar' ),
			// Preuzima se sa profila lokala (inc/cpt-oglas.php → smena_oglas_sync_poslodavac) – poslodavac ih ne menja po oglasu.
			'tip_lokala'     => array( 'label' => 'Tip lokala (sa profila lokala)', 'type' => 'select', 'options' => smena_tipovi_lokala(), 'admin' => true ),
			'tip_kuhinje'    => array( 'label' => 'Tip kuhinje (sa profila lokala)', 'type' => 'text', 'admin' => true ),
			'tip_sanka'      => array( 'label' => 'Šank i pića (sa profila lokala)', 'type' => 'text', 'admin' => true ),
			'dogadjaj'       => array( 'label' => 'Događaj ili vrsta servisa', 'type' => 'text', 'placeholder' => 'Redovan večernji servis' ),
			'zive_svirke'    => array( 'label' => 'Živa svirka', 'type' => 'checkbox' ),
			'dodatni_uslovi' => array( 'label' => 'Dodatni uslovi', 'type' => 'textarea', 'placeholder' => 'Obrok i pauza obezbeđeni. Crne pantalone i bela košulja.' ),

			'poslodavac_id'  => array( 'label' => 'ID profila poslodavca', 'type' => 'number', 'admin' => true ),
			'prosek'         => array( 'label' => 'Ocena poslodavca (automatski)', 'type' => 'number', 'admin' => true ),
		);
	}

	return apply_filters( 'smena_fields', $fields, $post_type );
}

/**
 * Vrednost polja za prikaz u formi.
 */
function smena_field_value( $post_id, $key, $field ) {
	if ( ! $post_id ) {
		return 'checkboxes' === $field['type'] || 'termini' === $field['type'] ? array() : '';
	}
	if ( 'termini' === $field['type'] ) {
		// Slobodni termini + dani sa dogovorenom smenom (oni se prikazuju zaključani).
		return array( 'termini' => smena_dostupnost_get( $post_id ), 'zauzeti' => smena_zauzeti_dani( $post_id ) );
	}
	$value = smena_meta( $post_id, $key );
	if ( 'lista' === $field['type'] ) {
		return is_array( $value ) ? $value : ( '' !== (string) $value ? smena_lista_iz_teksta( $value ) : array() );
	}
	if ( 'cene' === $field['type'] ) {
		$value = is_array( $value ) ? $value : array();
		// Stari profil sa jednom dnevnicom: ista dnevnica za sva njegova zanimanja (da se ne izgubi).
		$stara = (int) smena_meta( $post_id, 'dnevnica', 0 );
		if ( ! $value && $stara ) {
			foreach ( (array) smena_meta( $post_id, 'zanimanje', array() ) as $z ) {
				$value[ $z ] = $stara;
			}
		}
		return $value;
	}
	if ( 'checkboxes' === $field['type'] ) {
		// Polje koje je ranije imalo jednu vrednost (npr. zanimanje starog oglasa) – kao lista sa jednim izborom.
		return is_array( $value ) ? $value : ( '' !== (string) $value ? array( (string) $value ) : array() );
	}
	return $value;
}

/**
 * HTML jednog polja. Ime inputa je smena[kljuc].
 */
function smena_field_html( $key, $field, $value ) {
	$name     = 'smena[' . $key . ']';
	$id       = 'smena-' . $key;
	$type     = $field['type'];
	$required = ! empty( $field['required'] ) ? ' required' : '';
	$ph       = ! empty( $field['placeholder'] ) ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '';

	$html = '<div class="smena-field">';

	if ( 'checkbox' === $type ) {
		$html .= '<label class="smena-check"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( $value, '1', false ) . '> <span>' . esc_html( $field['label'] ) . '</span></label>';
	} else {
		$html .= '<label class="smena-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . ( $required ? ' *' : '' ) . '</label>';
	}

	switch ( $type ) {
		case 'textarea':
			$html .= '<textarea class="smena-input" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $required . $ph . '>' . esc_textarea( $value ) . '</textarea>';
			break;

		case 'select':
			$html .= '<select class="smena-input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $required . '>';
			$html .= '<option value="">— izaberi —</option>';
			foreach ( $field['options'] as $opt => $label ) {
				$html .= '<option value="' . esc_attr( $opt ) . '"' . selected( (string) $value, (string) $opt, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select>';
			break;

		case 'checkboxes':
			$groups  = ! empty( $field['groups'] ) ? $field['groups'] : array( '' => $field['options'] );
			$zavisi  = ! empty( $field['zavisi_od'] ) ? $field['zavisi_od'] : '';
			if ( $zavisi ) {
				// JS (smena.js) prikazuje samo grupe za izabrana zanimanja; mapa grupa je u data atributu.
				$html .= '<div data-zavisi="' . esc_attr( $zavisi ) . '" data-mapa="' . esc_attr( wp_json_encode( smena_zanimanje_grupe() ) ) . '">';
				$html .= '<p class="smena-help" data-zavisi-prazno>Izaberi zanimanje da vidiš specijalnosti.</p>';
			}
			foreach ( $groups as $group => $options ) {
				if ( $zavisi ) {
					$html .= '<div data-grupa="' . esc_attr( $group ) . '">';
				}
				if ( $group ) {
					$html .= '<p class="smena-muted mt-2">' . esc_html( $group ) . '</p>';
				}
				$html .= '<div class="smena-chips">';
				foreach ( $options as $opt => $label ) {
					$is = in_array( (string) $opt, array_map( 'strval', (array) $value ), true );
					$html .= '<label class="smena-chip-check"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $opt ) . '"' . checked( $is, true, false ) . '><span>' . esc_html( $label ) . '</span></label>';
				}
				$html .= '</div>';
				if ( $zavisi ) {
					$html .= '</div>';
				}
			}
			if ( $zavisi ) {
				$html .= '</div>';
			}
			break;

		case 'lista':
			// Lista stavki (jedna po redu) + dugmad sa šablonima lokala (dashboard/inc/sabloni.php) koja ubacuju stavke (smena.js, odeljak 12).
			$html .= '<textarea class="smena-input" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $ph . '>' . esc_textarea( implode( "
", (array) $value ) ) . '</textarea>';
			if ( 'poslodavac' === smena_current_role() && function_exists( 'smena_sabloni' ) ) {
				$sabloni = array_filter( smena_sabloni( smena_current_profile_id() ), fn( $s ) => $s['vrsta'] === ( $field['vrsta'] ?? '' ) );
				$html   .= '<div class="mt-2 flex flex-wrap items-center gap-2"><span class="text-xs font-semibold text-muted-foreground">Ubaci šablon:</span>';
				foreach ( $sabloni as $s ) {
					$html .= '<button type="button" class="smena-pill" data-sablon-cilj="' . esc_attr( $id ) . '" data-sablon-stavke="' . esc_attr( wp_json_encode( $s['stavke'] ) ) . '">+ ' . esc_html( $s['naziv'] ) . '</button>';
				}
				$html .= '<a class="smena-link text-xs" href="' . esc_url( smena_page_url( 'sabloni' ) ) . '" target="_blank" rel="noopener">' . ( $sabloni ? 'Uredi šablone' : 'Napravi šablon →' ) . '</a></div>';
			}
			break;

		case 'cene':
			// Dnevnica po zanimanju: red za svako zanimanje; JS (smena.js, odeljak 11) prikazuje samo izabrana zanimanja.
			$html .= '<div class="smena-cene flex flex-col gap-2" data-cene-zavisi="' . esc_attr( $field['zavisi_od'] ) . '">';
			$html .= '<p class="smena-help" data-cene-prazno>Izaberi zanimanje iznad da upišeš dnevnicu.</p>';
			foreach ( smena_zanimanja() as $opt => $label ) {
				$iznos = isset( $value[ $opt ] ) ? (int) $value[ $opt ] : '';
				$html .= '<label class="smena-cena-red" data-cena-zanimanje="' . esc_attr( $opt ) . '"><span>' . esc_html( $label ) . '</span>'
					. '<span class="flex items-center gap-2"><input class="smena-input w-32 text-right" type="number" min="0" step="100" inputmode="numeric" name="' . esc_attr( $name ) . '[' . esc_attr( $opt ) . ']" value="' . esc_attr( (string) $iznos ) . '" placeholder="npr. 5000" aria-label="' . esc_attr( 'Dnevnica – ' . $label ) . '"> <span class="text-sm text-muted-foreground">RSD</span></span></label>';
			}
			$html .= '</div>';
			break;

		case 'termini':
			// Traka sa danima (7 vidljivih, ostali na horizontalni skrol) + za svaki izabrani dan vreme od–do.
			$termini = isset( $value['termini'] ) ? (array) $value['termini'] : (array) $value;
			$zauzeti = isset( $value['zauzeti'] ) ? (array) $value['zauzeti'] : array();
			$dani    = array( 'N', 'P', 'U', 'S', 'Č', 'P', 'S' );
			$datumi  = smena_next_dates( SMENA_DOSTUPNOST_DANA );
			$html   .= '<div class="smena-termini flex flex-col gap-3" data-termini>';
			$html   .= '<div class="smena-dani-traka">';
			foreach ( $datumi as $i => $date ) {
				$ts    = strtotime( $date );
				$mesec = ( 0 === $i || '1' === gmdate( 'j', $ts ) ) ? '<em>' . esc_html( mb_substr( smena_meseci()[ (int) gmdate( 'n', $ts ) ], 0, 3 ) ) . '</em>' : '';
				if ( isset( $zauzeti[ $date ] ) ) {
					$z     = $zauzeti[ $date ];
					$html .= '<div class="smena-day is-zauzet" title="' . esc_attr( 'Dogovorena smena: ' . $z['lokal'] . ' ' . $z['tekst'] ) . '"><span><small>' . esc_html( $dani[ (int) gmdate( 'w', $ts ) ] ) . '</small>' . esc_html( gmdate( 'j', $ts ) ) . $mesec . '<i>zauzet</i></span></div>';
					continue;
				}
				$t     = isset( $termini[ $date ] ) ? $termini[ $date ] : null;
				$sat   = $t ? '<i>' . esc_html( str_replace( ' h', '', smena_dostupnost_tekst( $t['od_min'], $t['do_min'] ) ) ) . '</i>' : '';
				$html .= '<label class="smena-day"><input type="checkbox" name="' . esc_attr( $name ) . '[' . esc_attr( $date ) . ']" value="1" data-dan="' . esc_attr( $date ) . '"' . checked( (bool) $t, true, false ) . '><span><small>' . esc_html( $dani[ (int) gmdate( 'w', $ts ) ] ) . '</small>' . esc_html( gmdate( 'j', $ts ) ) . $mesec . $sat . '</span></label>';
			}
			$html .= '</div>';
			$html .= '<p class="smena-help mt-0">Prevuci levo-desno za ostale dane. <span class="smena-legenda is-slobodan">slobodan</span> <span class="smena-legenda is-zauzet">zauzet – dogovorena smena</span></p>';
			$html .= '<button type="button" class="smena-link self-start" data-termini-primeni>Primeni uobičajeno vreme na sve izabrane dane</button>';
			$html .= '<div class="flex flex-col gap-2">';
			foreach ( $datumi as $date ) {
				if ( isset( $zauzeti[ $date ] ) ) {
					continue;
				}
				$t     = isset( $termini[ $date ] ) ? $termini[ $date ] : null;
				$ceo   = $t && 0 === $t['od_min'] && 1440 <= $t['do_min'];
				$od    = $t && ! $ceo ? $t['od'] : '';
				$do    = $t && ! $ceo ? ( '24:00' === $t['do'] ? '' : $t['do'] ) : '';
				$html .= '<div class="smena-termin-red flex items-center gap-2 rounded-xl border border-grey-90 bg-white p-2' . ( $t ? '' : ' hidden' ) . '" data-red="' . esc_attr( $date ) . '">'
					. '<span class="w-24 shrink-0 text-sm font-medium">' . esc_html( smena_datum_kratko( $date ) ) . '</span>'
					. '<input type="time" class="smena-input p-2 text-sm" aria-label="Od" name="smena[dostupnost_od][' . esc_attr( $date ) . ']" value="' . esc_attr( $od ) . '">'
					. '<span class="text-grey-46">–</span>'
					. '<input type="time" class="smena-input p-2 text-sm" aria-label="Do" name="smena[dostupnost_do][' . esc_attr( $date ) . ']" value="' . esc_attr( $do ) . '">'
					. '</div>';
			}
			$html .= '</div></div>';
			break;

		case 'checkbox':
			break;

		default:
			$step  = 'number' === $type ? ' step="any" min="0"' : '';
			$html .= '<input class="smena-input" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $required . $ph . $step . '>';
	}

	if ( ! empty( $field['help'] ) ) {
		$html .= '<p class="smena-help">' . esc_html( $field['help'] ) . '</p>';
	}

	$html .= '</div>';
	return $html;
}

/**
 * Prikaz grupe polja (sa naslovima sekcija). $admin = da li prikazati admin polja.
 */
function smena_fields_html( $post_type, $post_id, $admin = false, $only = array() ) {
	$html    = '';
	$section = null;
	foreach ( smena_fields( $post_type ) as $key => $field ) {
		if ( ! empty( $field['admin'] ) && ! $admin ) {
			continue;
		}
		if ( $only && ! in_array( $key, $only, true ) ) {
			continue;
		}
		$s = isset( $field['section'] ) ? $field['section'] : '';
		if ( $s && $s !== $section ) {
			$html   .= '<h3 class="smena-section-title">' . esc_html( $s ) . '</h3>';
			$section = $s;
		}
		$html .= smena_field_html( $key, $field, smena_field_value( $post_id, $key, $field ) );
	}
	return $html;
}

/**
 * Polja (bez admin polja) grupisana po sekciji: [ 'Sekcija' => [ kljuc => polje ] ].
 */
function smena_fields_by_section( $post_type, $ekran = 'profil' ) {
	$out = array();
	foreach ( smena_fields( $post_type ) as $key => $field ) {
		if ( ! empty( $field['admin'] ) || smena_field_ekran( $field ) !== $ekran ) {
			continue;
		}
		$section                 = isset( $field['section'] ) ? $field['section'] : '';
		$out[ $section ][ $key ] = $field;
	}
	return $out;
}

/**
 * Na kom ekranu se polje uređuje: 'profil' (podrazumevano) ili npr. 'raspored'.
 */
function smena_field_ekran( $field ) {
	return isset( $field['ekran'] ) ? $field['ekran'] : 'profil';
}

/**
 * Da li polje treba celu širinu u formi na desktopu.
 */
function smena_field_is_wide( $field ) {
	return in_array( $field['type'], array( 'textarea', 'checkboxes', 'termini', 'checkbox', 'cene', 'lista' ), true );
}

/**
 * Proverava obavezna polja. Vraća true ako je sve popunjeno.
 */
function smena_fields_valid( $post_type, $data, $ekran = 'profil' ) {
	foreach ( smena_fields( $post_type ) as $key => $field ) {
		if ( smena_field_ekran( $field ) !== $ekran ) {
			continue;
		}
		$prazno = ! isset( $data[ $key ] ) || ( is_array( $data[ $key ] ) ? ! array_filter( $data[ $key ] ) : '' === trim( (string) $data[ $key ] ) );
		if ( ! empty( $field['required'] ) && empty( $field['admin'] ) && $prazno ) {
			return false;
		}
	}
	return true;
}

/**
 * Čuva polja iz $data (obično $_POST['smena']). Admin polja se čuvaju samo ako je $admin = true.
 */
function smena_save_fields( $post_id, $post_type, $data, $admin = false, $ekran = 'profil' ) {
	$data = is_array( $data ) ? $data : array();

	foreach ( smena_fields( $post_type ) as $key => $field ) {
		if ( ! empty( $field['admin'] ) && ! $admin ) {
			continue;
		}
		// Polja drugog ekrana (npr. raspored) ne diramo – osim u adminu, gde se sva polja čuvaju zajedno.
		if ( ! $admin && smena_field_ekran( $field ) !== $ekran ) {
			continue;
		}

		$raw = isset( $data[ $key ] ) ? wp_unslash( $data[ $key ] ) : null;

		switch ( $field['type'] ) {
			case 'textarea':
				$value = sanitize_textarea_field( (string) $raw );
				break;
			case 'number':
				$value = ( null === $raw || '' === $raw ) ? '' : (float) $raw;
				break;
			case 'email':
				$value = sanitize_email( (string) $raw );
				break;
			case 'checkbox':
				$value = $raw ? '1' : '';
				break;
			case 'checkboxes':
				$value = array_map( 'sanitize_key', (array) $raw );
				if ( ! empty( $field['zavisi_od'] ) ) {
					// Zadrži samo specijalnosti iz grupa izabranih zanimanja.
					$dozvoljene = smena_dozvoljene_opcije( $field, isset( $data[ $field['zavisi_od'] ] ) ? (array) wp_unslash( $data[ $field['zavisi_od'] ] ) : array() );
					$value      = array_values( array_intersect( $value, $dozvoljene ) );
				}
				break;
			case 'lista':
				$value = smena_lista_iz_teksta( is_array( $raw ) ? implode( "
", $raw ) : (string) $raw );
				break;
			case 'cene':
				// Samo zanimanja koja je radnik izabrao; iznos > 0. Raspon (dnevnica / dnevnica_do) se računa ovde.
				$izabrana = isset( $data[ $field['zavisi_od'] ] ) ? array_map( 'sanitize_key', (array) wp_unslash( $data[ $field['zavisi_od'] ] ) ) : (array) smena_meta( $post_id, $field['zavisi_od'], array() );
				$value    = array();
				foreach ( (array) $raw as $z => $iznos ) {
					$z = sanitize_key( $z );
					if ( in_array( $z, $izabrana, true ) && (int) $iznos > 0 ) {
						$value[ $z ] = min( 1000000, (int) $iznos );
					}
				}
				smena_update_meta( $post_id, 'dnevnica', $value ? min( $value ) : '' );
				smena_update_meta( $post_id, 'dnevnica_do', $value ? max( $value ) : '' );
				break;
			case 'select':
				$value = isset( $field['options'][ $raw ] ) ? sanitize_key( $raw ) : '';
				break;
			case 'date':
				$value = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $raw ) ? $raw : '';
				break;
			case 'time':
				$value = preg_match( '/^\d{2}:\d{2}$/', (string) $raw ) ? $raw : '';
				break;
			case 'termini':
				// Dostupnost ide u tabelu wp_smena_dostupnost (vidi inc/dostupnost.php).
				$termini = array();
				$sv_od   = isset( $data['dostupnost_od'] ) ? (array) wp_unslash( $data['dostupnost_od'] ) : array();
				$sv_do   = isset( $data['dostupnost_do'] ) ? (array) wp_unslash( $data['dostupnost_do'] ) : array();
				$def_od  = isset( $data['sati_od'] ) ? sanitize_text_field( wp_unslash( $data['sati_od'] ) ) : '';
				$def_do  = isset( $data['sati_do'] ) ? sanitize_text_field( wp_unslash( $data['sati_do'] ) ) : '';
				foreach ( array_keys( (array) $raw ) as $date ) {
					$od = isset( $sv_od[ $date ] ) ? sanitize_text_field( $sv_od[ $date ] ) : '';
					$do = isset( $sv_do[ $date ] ) ? sanitize_text_field( $sv_do[ $date ] ) : '';
					// Prazno vreme za dan = uobičajeno vreme (svako polje posebno).
					$od = '' === $od ? $def_od : $od;
					$do = '' === $do ? $def_do : $do;
					$termini[ $date ] = array( 'od' => $od, 'do' => $do );
				}
				// Dani sa dogovorenom smenom se ne prikazuju kao izbor – zadrži njihovu prethodnu dostupnost.
				$postojeci = smena_dostupnost_get( $post_id );
				foreach ( array_keys( smena_zauzeti_dani( $post_id ) ) as $date ) {
					if ( isset( $postojeci[ $date ] ) && ! isset( $termini[ $date ] ) ) {
						$termini[ $date ] = array( 'od' => $postojeci[ $date ]['od'], 'do' => $postojeci[ $date ]['do'] );
					}
				}
				smena_dostupnost_sacuvaj( $post_id, $termini );
				continue 2;
			default:
				$value = sanitize_text_field( (string) $raw );
		}

		smena_update_meta( $post_id, $key, $value );
	}
}

/**
 * Zajednički admin meta box za radnik / poslodavac / oglas.
 */
function smena_admin_metabox( $post ) {
	wp_nonce_field( 'smena_admin_save', 'smena_admin_nonce' );
	// Stil polja: assets/css/backend-meta.css (isti kao na sajtu), učitava se u smena_admin_meta_stil().
	echo '<div class="smena-meta-polja">' . smena_fields_html( $post->post_type, $post->ID, true ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Čuvanje meta box-a u adminu.
 */
function smena_admin_save( $post_id, $post ) {
	if ( ! isset( $_POST['smena_admin_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['smena_admin_nonce'] ), 'smena_admin_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$data = isset( $_POST['smena'] ) ? $_POST['smena'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitizacija u smena_save_fields.
	smena_save_fields( $post_id, $post->post_type, $data, current_user_can( 'manage_options' ) );
}
/**
 * Stil meta polja u administraciji (isti fajl kao na sajtu): ekrani izmene radnika, lokala i oglasa.
 */
function smena_admin_meta_stil( $hook ) {
	$ekran = get_current_screen();
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $ekran && in_array( $ekran->post_type, array( 'radnik', 'poslodavac', 'oglas', 'prijava' ), true ) ) {
		wp_enqueue_style( 'smena-meta', SMENA_URI . '/assets/css/backend-meta.css', array(), filemtime( SMENA_DIR . '/assets/css/backend-meta.css' ) );
	}
}
add_action( 'admin_enqueue_scripts', 'smena_admin_meta_stil' );

add_action( 'save_post_radnik', 'smena_admin_save', 10, 2 );
add_action( 'save_post_poslodavac', 'smena_admin_save', 10, 2 );
add_action( 'save_post_oglas', 'smena_admin_save', 10, 2 );
