<?php
/**
 * TAKSONOMIJE – liste izbora kao standardne WordPress taksonomije (uređuju se u administraciji).
 *
 *   zanimanje     radnik, oglas        Radnici → Zanimanja         (javna: /zanimanje/konobar/ = poslovi za konobare)
 *   specijalnost  radnik               Radnici → Specijalnosti     (hijerarhijska: grupa → specijalnost)
 *   tip_lokala    poslodavac, oglas,   Lokali → Tipovi lokala      (javna: /tip-lokala/restoran/ = lista lokala)
 *                 radnik
 *   angazovanje   oglas, radnik        Oglasi → Vrste angažovanja
 *   doba_dana     radnik               Radnici → Doba dana
 *
 * Kako radi:
 *  - Polja u formama ostaju ista (inc/fields.php). Funkcije smena_meta() / smena_update_meta() (inc/meta-tabele.php)
 *    za ova polja čitaju i upisuju POJMOVE taksonomije umesto meta vrednosti – ostatak teme se ne menja.
 *  - Opcije u formama i filterima (smena_zanimanja(), smena_tipovi_lokala()…) se čitaju iz pojmova,
 *    pa novo zanimanje dodaješ u administraciji, bez izmene koda.
 *  - Ključ opcije = SLUG pojma (konobar, sanker…). Menjaj NAZIV pojma slobodno; slug ne menjaj
 *    (po njemu su vezane dnevnice po zanimanju i stari linkovi filtera).
 *  - Zanimanje ima polje „Grupe specijalnosti“ (term meta "grupe"): koje grupe specijalnosti radnik tog zanimanja vidi.
 *  - Veze post ↔ pojam su u standardnim tabelama wp_term_relationships (indeksirane, podnose veliki broj zapisa).
 *
 * Jednokratno (opcija smena_taksonomije_v1): upis podrazumevanih pojmova + prenos postojećih vrednosti
 * iz meta tabela u pojmove (posle prenosa se stari meta redovi tih polja brišu).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Spisak taksonomija i koja polja ih koriste
 * ---------------------------------------------------------------------- */

/**
 * Taksonomije aplikacije: naziv => podešavanja.
 */
function smena_taksonomije() {
	return array(
		'zanimanje'    => array( 'mnozina' => 'Zanimanja', 'jednina' => 'Zanimanje', 'tipovi' => array( 'radnik', 'oglas' ), 'javna' => true, 'adresa' => 'zanimanje', 'hijerarhija' => false ),
		'specijalnost' => array( 'mnozina' => 'Specijalnosti', 'jednina' => 'Specijalnost', 'tipovi' => array( 'radnik' ), 'javna' => false, 'adresa' => '', 'hijerarhija' => true ),
		'tip_lokala'   => array( 'mnozina' => 'Tipovi lokala', 'jednina' => 'Tip lokala', 'tipovi' => array( 'poslodavac', 'oglas', 'radnik' ), 'javna' => true, 'adresa' => 'tip-lokala', 'hijerarhija' => false ),
		'angazovanje'  => array( 'mnozina' => 'Vrste angažovanja', 'jednina' => 'Vrsta angažovanja', 'tipovi' => array( 'oglas', 'radnik' ), 'javna' => false, 'adresa' => '', 'hijerarhija' => false ),
		'doba_dana'    => array( 'mnozina' => 'Doba dana', 'jednina' => 'Doba dana', 'tipovi' => array( 'radnik' ), 'javna' => false, 'adresa' => '', 'hijerarhija' => false ),
	);
}

/**
 * Polja koja se čuvaju kao pojmovi: tip sadržaja => [ ključ polja => [ taksonomija, jedna vrednost? ] ].
 * "Jedna vrednost" = polje tipa select (vraća tekst), inače lista (vraća niz).
 */
function smena_tax_polja() {
	return array(
		'radnik'     => array(
			'zanimanje'       => array( 'zanimanje', false ),
			'specijalizacije' => array( 'specijalnost', false ),
			'tip_lokala'      => array( 'tip_lokala', false ),
			'angazovanja'     => array( 'angazovanje', false ),
			'doba'            => array( 'doba_dana', false ),
		),
		'poslodavac' => array(
			'tip_lokala' => array( 'tip_lokala', true ),
		),
		'oglas'      => array(
			'zanimanje'  => array( 'zanimanje', false ),
			'vrsta'      => array( 'angazovanje', true ),
			'tip_lokala' => array( 'tip_lokala', true ),
		),
	);
}

/**
 * Taksonomija polja za post ('' ako polje nije taksonomija).
 * Vraća [ taksonomija, jedna vrednost? ] ili null.
 */
function smena_tax_za_polje( $tip, $kljuc ) {
	$mapa = smena_tax_polja();
	return isset( $mapa[ $tip ][ $kljuc ] ) ? $mapa[ $tip ][ $kljuc ] : null;
}

/* -------------------------------------------------------------------------
 * Registracija
 * ---------------------------------------------------------------------- */

function smena_tax_registruj() {
	foreach ( smena_taksonomije() as $tax => $t ) {
		register_taxonomy(
			$tax,
			$t['tipovi'],
			array(
				'labels'             => array(
					'name'          => $t['mnozina'],
					'singular_name' => $t['jednina'],
					'menu_name'     => $t['mnozina'],
					'all_items'     => 'Sve: ' . mb_strtolower( $t['mnozina'] ),
					'edit_item'     => 'Izmeni: ' . mb_strtolower( $t['jednina'] ),
					'add_new_item'  => 'Dodaj: ' . mb_strtolower( $t['jednina'] ),
					'search_items'  => 'Pretraži',
					'not_found'     => 'Nema pojmova.',
					'parent_item'   => 'Grupa',
				),
				'hierarchical'       => $t['hijerarhija'],
				'public'             => $t['javna'],
				'publicly_queryable' => $t['javna'],
				'query_var'          => false, // Filteri koriste iste nazive u adresi (?zanimanje[]=…) – ne sme da ih preuzme WordPress.
				'rewrite'            => $t['javna'] ? array( 'slug' => $t['adresa'], 'with_front' => false ) : false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_admin_column'  => false, // Kolone već prikazuju inc/cpt-*.php.
				'show_in_nav_menus'  => $t['javna'],
				'show_in_rest'       => false,
				'meta_box_cb'        => false, // Bira se u poljima teme (meta-kutija i forme), ne u posebnoj kutiji.
				'capabilities'       => array(
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'edit_posts',
				),
			)
		);
	}
}
add_action( 'init', 'smena_tax_registruj', 5 );

/* -------------------------------------------------------------------------
 * Podrazumevani pojmovi (upisuju se jednom; posle se uređuju u administraciji)
 * ---------------------------------------------------------------------- */

/**
 * Podrazumevani pojmovi: taksonomija => [ slug => naziv ].
 * Za specijalnost: [ naziv grupe => [ slug => naziv ] ].
 */
function smena_tax_podrazumevano() {
	return array(
		'zanimanje'    => array(
			'konobar'         => 'Konobar',
			'sanker'          => 'Šanker',
			'barmen'          => 'Barmen',
			'barista'         => 'Barista',
			'kuvar'           => 'Kuvar',
			'pomocni-kuvar'   => 'Pomoćni kuvar',
			'picer'           => 'Pica majstor',
			'poslasticar'     => 'Poslastičar',
			'hostesa'         => 'Hostesa',
			'pomocni-konobar' => 'Pomoćni konobar',        // Pomaže u sali (raznošenje, raspremanje).
			'pomocni-sanker'  => 'Pomoćni radnik na šanku', // Pomaže na šanku (čaše, dopuna, čišćenje).
			'pomocni-radnik'  => 'Pomoćni radnik',
		),
		'specijalnost' => array(
			'Šank i bar' => array(
				'barmen'    => 'Barmen',
				'sanker'    => 'Šanker',
				'barista'   => 'Barista',
				'kokteli'   => 'Kokteli',
				'latte-art' => 'Latte art',
			),
			'Sala'       => array(
				'restoran'    => 'Restoranski servis',
				'proslave'    => 'Proslave i banketi',
				'riblji-meni' => 'Riblji meni',
				'vino'        => 'Poznavanje vina',
			),
			'Kuhinja'    => array(
				'riba'           => 'Riba',
				'filetiranje'    => 'Filetiranje ribe',
				'meso'           => 'Meso',
				'tartar'         => 'Tartar biftek',
				'rostilj'        => 'Roštilj',
				'hladna-kuhinja' => 'Hladna kuhinja',
				'topla-kuhinja'  => 'Topla kuhinja',
				'haccp'          => 'HACCP · sanitarna knjižica',
			),
		),
		'tip_lokala'   => array(
			'restoran'   => 'Restoran',
			'kafic'      => 'Kafić',
			'kafiterija' => 'Kafiterija',
			'bar'        => 'Bar',
			'klub'       => 'Klub',
			'hotel'      => 'Hotel',
			'sala'       => 'Sala za proslave',
			'ketering'   => 'Ketering',
		),
		'angazovanje'  => array(
			'jedna-smena' => 'Jedna smena',
			'vise-smena'  => 'Više smena',
			'dogadjaj'    => 'Događaj / žurka',
			'sezona'      => 'Sezona',
			'part-time'   => 'Part-time',
		),
		'doba_dana'    => array(
			'dan' => 'Dan',
			'noc' => 'Noć',
		),
	);
}

/**
 * Podrazumevane grupe specijalnosti po zanimanju (term meta "grupe" pri prvom upisu).
 */
function smena_tax_podrazumevane_grupe() {
	return array(
		'konobar'         => array( 'Sala' ),
		'hostesa'         => array( 'Sala' ),
		'sanker'          => array( 'Šank i bar' ),
		'barmen'          => array( 'Šank i bar' ),
		'barista'         => array( 'Šank i bar' ),
		'kuvar'           => array( 'Kuhinja' ),
		'pomocni-kuvar'   => array( 'Kuhinja' ),
		'picer'           => array( 'Kuhinja' ),
		'poslasticar'     => array( 'Kuhinja' ),
		'pomocni-konobar' => array( 'Sala' ),
		'pomocni-sanker'  => array( 'Šank i bar' ),
		'pomocni-radnik'  => array( 'Kuhinja', 'Sala' ),
	);
}

/**
 * Slug grupe specijalnosti iz naziva: "Šank i bar" → "grupa-sank-i-bar".
 */
function smena_tax_grupa_slug( $naziv ) {
	return 'grupa-' . sanitize_title( $naziv );
}

/**
 * Upiši jedan pojam ako ne postoji. Vraća ID pojma (0 ako nije uspelo).
 */
function smena_tax_dodaj_pojam( $tax, $slug, $naziv, $roditelj = 0, $opis = '' ) {
	$postoji = get_term_by( 'slug', $slug, $tax );
	if ( $postoji ) {
		return (int) $postoji->term_id;
	}
	$novi = wp_insert_term( $naziv, $tax, array( 'slug' => $slug, 'parent' => (int) $roditelj, 'description' => $opis ) );
	return is_wp_error( $novi ) ? 0 : (int) $novi['term_id'];
}

/**
 * Upiši podrazumevane pojmove (postojeći se ne diraju).
 */
function smena_tax_upisi_podrazumevano() {
	foreach ( smena_tax_podrazumevano() as $tax => $pojmovi ) {
		if ( 'specijalnost' === $tax ) {
			foreach ( $pojmovi as $grupa => $stavke ) {
				$roditelj = smena_tax_dodaj_pojam( $tax, smena_tax_grupa_slug( $grupa ), $grupa );
				foreach ( $stavke as $slug => $naziv ) {
					smena_tax_dodaj_pojam( $tax, $slug, $naziv, $roditelj );
				}
			}
			continue;
		}
		foreach ( $pojmovi as $slug => $naziv ) {
			smena_tax_dodaj_pojam( $tax, $slug, $naziv );
		}
	}
	foreach ( smena_tax_podrazumevane_grupe() as $slug => $grupe ) {
		$pojam = get_term_by( 'slug', $slug, 'zanimanje' );
		if ( $pojam && '' === get_term_meta( $pojam->term_id, 'grupe', true ) ) {
			update_term_meta( $pojam->term_id, 'grupe', array_map( 'smena_tax_grupa_slug', $grupe ) );
		}
	}
}

/* -------------------------------------------------------------------------
 * Opcije za forme i filtere (čitaju se iz pojmova)
 * ---------------------------------------------------------------------- */

/**
 * Oznaka stanja pojmova u ovom zahtevu: menja se kad se pojam doda, izmeni ili obriše
 * (npr. uvoz prvo doda zanimanje, pa odmah uvozi radnike sa njim) – tada se keš opcija pravi ponovo.
 */
function smena_tax_verzija() {
	return did_action( 'created_term' ) . '-' . did_action( 'edited_term' ) . '-' . did_action( 'delete_term' ) . '-' . did_action( 'updated_term_meta' ) . '-' . did_action( 'added_term_meta' );
}

/**
 * Pojmovi taksonomije kao [ slug => naziv ], redom kako su dodati.
 * Pre registracije (ili pre prvog upisa) vraća podrazumevane vrednosti.
 *
 * @param int $roditelj samo pojmovi ove grupe (za specijalnosti), -1 = svi.
 */
function smena_tax_opcije( $tax, $roditelj = -1 ) {
	static $kes = array();
	$kljuc = $tax . '|' . $roditelj . '|' . smena_tax_verzija();
	if ( isset( $kes[ $kljuc ] ) ) {
		return $kes[ $kljuc ];
	}
	$out = array();
	if ( taxonomy_exists( $tax ) && get_option( 'smena_taksonomije_v1' ) ) {
		$args = array( 'taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'term_id', 'order' => 'ASC' );
		if ( $roditelj >= 0 ) {
			$args['parent'] = $roditelj;
		}
		$pojmovi = get_terms( $args );
		foreach ( is_wp_error( $pojmovi ) ? array() : $pojmovi as $p ) {
			$out[ $p->slug ] = $p->name;
		}
		$kes[ $kljuc ] = $out; // Keš važi do kraja zahteva (izmena pojma u administraciji je uvek nov zahtev).
	}
	if ( ! $out ) {
		$podrazumevano = smena_tax_podrazumevano();
		$out           = isset( $podrazumevano[ $tax ] ) && 'specijalnost' !== $tax ? $podrazumevano[ $tax ] : array();
	}
	return $out;
}

/**
 * Specijalnosti po grupama: [ 'Šank i bar' => [ 'barmen' => 'Barmen', … ], … ].
 */
function smena_tax_specijalnosti() {
	static $kes = array();
	if ( isset( $kes[ smena_tax_verzija() ] ) ) {
		return $kes[ smena_tax_verzija() ];
	}
	if ( ! taxonomy_exists( 'specijalnost' ) || ! get_option( 'smena_taksonomije_v1' ) ) {
		return smena_tax_podrazumevano()['specijalnost'];
	}
	$out   = array();
	$grupe = get_terms( array( 'taxonomy' => 'specijalnost', 'hide_empty' => false, 'parent' => 0, 'orderby' => 'term_id', 'order' => 'ASC' ) );
	foreach ( is_wp_error( $grupe ) ? array() : $grupe as $g ) {
		$out[ $g->name ] = smena_tax_opcije( 'specijalnost', (int) $g->term_id );
	}
	$kes[ smena_tax_verzija() ] = $out ? $out : smena_tax_podrazumevano()['specijalnost'];
	return $kes[ smena_tax_verzija() ];
}

/**
 * Grupe specijalnosti po zanimanju: [ 'konobar' => [ 'Sala' ], … ] (iz term meta "grupe").
 */
function smena_tax_zanimanje_grupe() {
	static $kes = array();
	if ( isset( $kes[ smena_tax_verzija() ] ) ) {
		return $kes[ smena_tax_verzija() ];
	}
	if ( ! taxonomy_exists( 'zanimanje' ) || ! get_option( 'smena_taksonomije_v1' ) ) {
		return smena_tax_podrazumevane_grupe();
	}
	$nazivi = array(); // slug grupe => naziv grupe
	$grupe  = get_terms( array( 'taxonomy' => 'specijalnost', 'hide_empty' => false, 'parent' => 0 ) );
	foreach ( is_wp_error( $grupe ) ? array() : $grupe as $g ) {
		$nazivi[ $g->slug ] = $g->name;
	}
	$out     = array();
	$pojmovi = get_terms( array( 'taxonomy' => 'zanimanje', 'hide_empty' => false ) );
	foreach ( is_wp_error( $pojmovi ) ? array() : $pojmovi as $p ) {
		$out[ $p->slug ] = array();
		foreach ( (array) get_term_meta( $p->term_id, 'grupe', true ) as $slug_grupe ) {
			if ( isset( $nazivi[ $slug_grupe ] ) ) {
				$out[ $p->slug ][] = $nazivi[ $slug_grupe ];
			}
		}
	}
	$kes[ smena_tax_verzija() ] = $out;
	return $out;
}

/* -------------------------------------------------------------------------
 * Čitanje i upis vrednosti (pozivaju ih smena_meta / smena_update_meta)
 * ---------------------------------------------------------------------- */

/**
 * Vrednost polja iz pojmova: slug (jedna vrednost) ili niz slugova, redom kao u opcijama.
 */
function smena_tax_vrednost( $post_id, $tax, $jedna, $default ) {
	$pojmovi = get_the_terms( $post_id, $tax );
	if ( ! $pojmovi || is_wp_error( $pojmovi ) ) {
		return $default;
	}
	$slugovi = wp_list_pluck( $pojmovi, 'slug' );
	$redom   = array_values( array_intersect( array_keys( smena_tax_opcije( $tax ) ), $slugovi ) );
	$redom   = array_merge( $redom, array_diff( $slugovi, $redom ) );
	return $jedna ? $redom[0] : $redom;
}

/**
 * Upiši vrednost polja kao pojmove. Upisuju se SAMO postojeći pojmovi (korisnik ne može da napravi nov pojam iz forme).
 * Pokreće i istu akciju kao meta upis (updated_{tip}_meta), da bi postojeći kod (npr. prenos tipa lokala na oglase) radio isto.
 */
function smena_tax_upisi( $post_id, $tip, $kljuc, $tax, $vrednost ) {
	$slugovi = array();
	foreach ( (array) $vrednost as $v ) {
		$v = (string) $v;
		if ( '' !== $v && get_term_by( 'slug', $v, $tax ) ) {
			$slugovi[] = $v;
		}
	}
	$rez = wp_set_object_terms( $post_id, $slugovi, $tax, false );
	wp_cache_set_posts_last_changed();
	do_action( "updated_{$tip}_meta", 0, $post_id, $kljuc, $vrednost );
	return ! is_wp_error( $rez );
}

/* -------------------------------------------------------------------------
 * Jednokratno: podrazumevani pojmovi + prenos iz meta tabela
 * ---------------------------------------------------------------------- */

/**
 * Prenesi vrednosti polja iz meta tabela u pojmove. Vrednost koje nema među pojmovima postaje nov pojam
 * (da se ništa ne izgubi). Posle uspešnog prenosa meta redovi tog polja se brišu.
 *
 * @return int Broj prenetih zapisa.
 */
function smena_tax_prenesi_iz_meta() {
	global $wpdb;
	$broj = 0;
	foreach ( smena_tax_polja() as $tip => $polja ) {
		$tabela = smena_meta_tabela( $tip );
		$kolona = smena_meta_kolona( $tip );
		foreach ( $polja as $kljuc => $def ) {
			// phpcs:ignore WordPress.DB -- naša tabela, jednokratni prenos.
			$redovi = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, {$kolona} AS id, meta_value FROM {$tabela} WHERE meta_key = %s", $kljuc ) );
			foreach ( $redovi as $r ) {
				$vrednosti = array_filter( array_map( 'strval', (array) maybe_unserialize( $r->meta_value ) ), 'strlen' );
				foreach ( $vrednosti as $slug ) {
					if ( ! get_term_by( 'slug', $slug, $def[0] ) ) {
						smena_tax_dodaj_pojam( $def[0], sanitize_title( $slug ), $slug );
					}
				}
				$rez = wp_set_object_terms( (int) $r->id, array_map( 'sanitize_title', $vrednosti ), $def[0], false );
				if ( ! is_wp_error( $rez ) ) {
					$wpdb->delete( $tabela, array( 'meta_id' => (int) $r->meta_id ) ); // phpcs:ignore WordPress.DB
					wp_cache_delete( (int) $r->id, $tip . '_meta' );
					$broj++;
				}
			}
		}
	}
	wp_cache_set_posts_last_changed();
	return $broj;
}

add_action(
	'init',
	function () {
		if ( get_option( 'smena_taksonomije_v1' ) ) {
			return;
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 );
		}
		smena_tax_upisi_podrazumevano();
		$broj = smena_tax_prenesi_iz_meta();
		update_option( 'smena_taksonomije_v1', current_time( 'mysql' ) . ' · preneto ' . $broj );
		flush_rewrite_rules( false ); // Nove adrese /zanimanje/… i /tip-lokala/….
	},
	30
);

/* -------------------------------------------------------------------------
 * Administracija: polje "Grupe specijalnosti" na zanimanju
 * ---------------------------------------------------------------------- */

/**
 * Čekboksovi grupa specijalnosti (za formu dodavanja i izmene zanimanja).
 */
function smena_tax_grupe_polje( $izabrane ) {
	$grupe = get_terms( array( 'taxonomy' => 'specijalnost', 'hide_empty' => false, 'parent' => 0 ) );
	$html  = '';
	foreach ( is_wp_error( $grupe ) ? array() : $grupe as $g ) {
		$html .= '<label style="display:block;margin:4px 0"><input type="checkbox" name="smena_grupe[]" value="' . esc_attr( $g->slug ) . '" ' . checked( in_array( $g->slug, (array) $izabrane, true ), true, false ) . '> ' . esc_html( $g->name ) . '</label>';
	}
	return $html . '<p class="description">Koje specijalnosti radnik ovog zanimanja može da označi u profilu.</p>' . wp_nonce_field( 'smena_grupe', 'smena_grupe_nonce', true, false );
}

add_action(
	'zanimanje_add_form_fields',
	function () {
		echo '<div class="form-field"><label>Grupe specijalnosti</label>' . smena_tax_grupe_polje( array() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

add_action(
	'zanimanje_edit_form_fields',
	function ( $pojam ) {
		echo '<tr class="form-field"><th scope="row">Grupe specijalnosti</th><td>' . smena_tax_grupe_polje( get_term_meta( $pojam->term_id, 'grupe', true ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/**
 * Sačuvaj grupe specijalnosti zanimanja.
 */
function smena_tax_sacuvaj_grupe( $term_id ) {
	if ( ! isset( $_POST['smena_grupe_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['smena_grupe_nonce'] ), 'smena_grupe' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$grupe = isset( $_POST['smena_grupe'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_POST['smena_grupe'] ) ) : array();
	update_term_meta( $term_id, 'grupe', $grupe );
}
add_action( 'created_zanimanje', 'smena_tax_sacuvaj_grupe' );
add_action( 'edited_zanimanje', 'smena_tax_sacuvaj_grupe' );

/* -------------------------------------------------------------------------
 * Javne stranice pojmova: /zanimanje/konobar/ = berza poslova za to zanimanje,
 * /tip-lokala/restoran/ = lista lokala tog tipa (šabloni templates/taxonomy-*.html).
 * ---------------------------------------------------------------------- */

/**
 * Glavni upit stranice pojma je samo "nosač" (prikaz pravi ekran liste sopstvenim upitom) – neka bude lak.
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && ( $q->is_tax( 'zanimanje' ) || $q->is_tax( 'tip_lokala' ) ) ) {
			$q->set( 'posts_per_page', 1 );
			$q->set( 'no_found_rows', true );
		}
	}
);

/**
 * Pojam otvorene stranice taksonomije kao filter liste (ako filter nije izabran u adresi).
 * Npr. /zanimanje/konobar/ → [ 'konobar' ].
 */
function smena_tax_filter_strane( $tax ) {
	$pojam = is_tax( $tax ) ? get_queried_object() : null;
	return $pojam instanceof WP_Term ? array( $pojam->slug ) : array();
}

/**
 * Naslov u pregledaču: "Poslovi: Konobar", "Lokali: Restoran".
 */
add_filter(
	'document_title_parts',
	function ( $delovi ) {
		if ( is_tax( 'zanimanje' ) ) {
			$delovi['title'] = 'Poslovi: ' . single_term_title( '', false );
		} elseif ( is_tax( 'tip_lokala' ) ) {
			$delovi['title'] = 'Lokali: ' . single_term_title( '', false );
		}
		return $delovi;
	}
);

/* -------------------------------------------------------------------------
 * Pretraga po pojmovima (filteri lista)
 * ---------------------------------------------------------------------- */

/**
 * Uslov za tax_query: post ima BAR JEDAN od pojmova (po slugu).
 *
 *   $tax[] = smena_tax_uslov( 'zanimanje', array( 'konobar', 'sanker' ) );
 */
function smena_tax_uslov( $tax, $vrednosti ) {
	return array(
		'taxonomy' => $tax,
		'field'    => 'slug',
		'terms'    => array_values( array_map( 'strval', (array) $vrednosti ) ),
		'operator' => 'IN',
	);
}
