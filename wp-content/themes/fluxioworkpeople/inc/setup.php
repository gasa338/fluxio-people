<?php
/**
 * Osnovno podešavanje teme: podrška, CSS/JS, uloge korisnika i stranice aplikacije.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Podrška teme + editor stil. Klasična PHP tema: header.php/footer.php, šabloni u korenu teme.
 */
function smena_theme_setup() {
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	// Logo sajta: inc/logo.php (Izgled → Prilagodi → Identitet sajta).
	add_editor_style( array( 'assets/css/editor-style.css', 'assets/css/editor-info.css' ) );
	load_theme_textdomain( 'fluxioworkpeople', SMENA_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'smena_theme_setup' );

/**
 * <html lang="sr-Latn-RS"> – sadržaj je na srpskom latinici i kada je administracija na engleskom.
 */
add_filter(
	'language_attributes',
	function ( $output ) {
		if ( is_admin() || 0 === strpos( get_locale(), 'sr' ) ) {
			return $output;
		}
		return preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( apply_filters( 'smena_jezik', 'sr-Latn-RS' ) ) . '"', $output );
	}
);

/**
 * CSS i JS na frontendu.
 * assets/css/smena.css se pravi komandom `npm run build` iz src/tailwind.css.
 */
function smena_enqueue_assets() {
	$css = SMENA_DIR . '/assets/css/smena.css';
	$js  = SMENA_DIR . '/assets/js/smena.js';

	wp_enqueue_style( 'smena-style', get_stylesheet_uri(), array(), SMENA_VERSION );

	if ( file_exists( $css ) ) {
		wp_enqueue_style( 'smena-app', SMENA_URI . '/assets/css/smena.css', array( 'smena-style' ), filemtime( $css ) );
		// Stil meta polja (forme profila, oglasa, filteri) – isti fajl kao u administraciji.
		wp_enqueue_style( 'smena-meta', SMENA_URI . '/assets/css/backend-meta.css', array( 'smena-app' ), filemtime( SMENA_DIR . '/assets/css/backend-meta.css' ) );
	}

	if ( file_exists( $js ) ) {
		wp_enqueue_script( 'smena-app', SMENA_URI . '/assets/js/smena.js', array(), filemtime( $js ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'smena_enqueue_assets' );

/**
 * Kategorije šablona (patterns) – zadržano iz Twenty Twenty-Five.
 */
function smena_pattern_categories() {
	register_block_pattern_category(
		'smena',
		array(
			'label'       => 'Tezgarenje – stranice',
			'description' => 'Informativne SEO stranice aplikacije Tezgarenje (početna, kako funkcioniše, za radnike…).',
		)
	);
	register_block_pattern_category(
		'twentytwentyfive_page',
		array(
			'label'       => __( 'Pages', 'fluxioworkpeople' ),
			'description' => __( 'A collection of full page layouts.', 'fluxioworkpeople' ),
		)
	);
	register_block_pattern_category(
		'twentytwentyfive_post-format',
		array(
			'label'       => __( 'Post formats', 'fluxioworkpeople' ),
			'description' => __( 'A collection of post format patterns.', 'fluxioworkpeople' ),
		)
	);
}
add_action( 'init', 'smena_pattern_categories' );

/**
 * Stranice aplikacije: slug => [naslov, kratki kod].
 * Kreiraju se automatski pri aktivaciji teme.
 *
 * Svaka stranica u sadržaju ima svoj kratki kod (kao WooCommerce stranice), pa se vidi i menja u
 * Stranice → Uredi. Kratki kod učitava ekran (ekrani/, chat/, planer/, cv/… – inc/shortcodes.php),
 * a stranicu prikazuje page.php. Ako se kratki kod obriše iz sadržaja, ekran se ne prikazuje.
 */
function smena_app_pages() {
	return apply_filters( 'smena_app_pages', array(
		// Berza poslova, berza radnika i lokali su ARHIVE tipova sadržaja (archive-oglas.php…), ne stranice.
		'objavi-smenu'  => array( 'Objavi smenu', 'smena_objavi_smenu' ),
		'moje-smene'    => array( 'Moje smene', 'smena_moje_smene' ),
		'raspored'      => array( 'Moj raspored', 'smena_raspored' ),
		'istorija'      => array( 'Istorija i podaci', 'smena_istorija' ),
		'poruke'        => array( 'Poruke', 'smena_poruke' ),
		'profil'        => array( 'Profil', 'smena_profil' ),
		'cv'            => array( 'Moj CV', 'smena_cv' ),
		'ocene'         => array( 'Ocene i pouzdanost', 'smena_ocene' ),
		'pretplata'     => array( 'Pretplata', 'smena_pretplata' ),
		// Prijava i registracija: WooCommerce kratki kod; izgled je u woocommerce/myaccount/form-login.php.
		'prijava'       => array( 'Prijava', 'woocommerce_my_account' ),
		'registracija'  => array( 'Registracija', 'woocommerce_my_account' ),
	) );
}

/**
 * URL stranice aplikacije po slug-u.
 */
function smena_page_url( $slug, $args = array() ) {
	// Liste poslova, radnika i lokala su arhive tipova sadržaja (inc/arhive.php), ne stranice.
	$arhiva = function_exists( 'smena_arhiva_link' ) ? smena_arhiva_link( $slug ) : '';
	if ( $arhiva ) {
		return $args ? add_query_arg( $args, $arhiva ) : $arhiva;
	}
	$page = get_page_by_path( $slug );
	$url  = $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Pri aktivaciji teme: uloge, stranice, permalinkovi.
 */
function smena_activate_theme() {
	// Uloge korisnika.
	add_role( 'radnik', 'Radnik', array( 'read' => true, 'upload_files' => true ) );
	add_role( 'poslodavac', 'Poslodavac', array( 'read' => true, 'upload_files' => true ) );

	// Stranice.
	foreach ( smena_app_pages() as $slug => $page ) {
		if ( get_page_by_path( $slug ) ) {
			continue;
		}
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $page[0],
				'post_content' => $page[1] ? '<!-- wp:shortcode -->[' . $page[1] . ']<!-- /wp:shortcode -->' : '',
			)
		);
	}

	// CPT-ovi moraju biti registrovani pre osvežavanja permalinkova.
	smena_register_cpt_radnik();
	smena_register_cpt_poslodavac();
	smena_register_cpt_oglas();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'smena_activate_theme' );

/**
 * Radnici i poslodavci ne koriste wp-admin niti admin bar.
 */
function smena_is_app_user( $user_id = 0 ) {
	$user = $user_id ? get_userdata( $user_id ) : wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return false;
	}
	return (bool) array_intersect( array( 'radnik', 'poslodavac' ), (array) $user->roles );
}

add_filter(
	'show_admin_bar',
	function ( $show ) {
		return smena_is_app_user() ? false : $show;
	}
);

add_action(
	'admin_init',
	function () {
		if ( smena_is_app_user() && ! wp_doing_ajax() && ! ( defined( 'DOING_ASYNC' ) && DOING_ASYNC ) ) {
			$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
			if ( 'admin-post.php' !== $script && 'async-upload.php' !== $script ) {
				wp_safe_redirect( home_url( '/' ) );
				exit;
			}
		}
	}
);

/**
 * Jednokratni prelaz sa blok teme na klasičnu PHP temu (opcija smena_klasicna_tema_v1):
 *  1. šabloni stranica: blok šabloni "page-info" i "page-tekst" → PHP šabloni u folderu page-templates/,
 *     "page-no-title" → podrazumevani page.php;
 *  2. stari kratki kodovi ekrana (npr. [smena_login]) su obrisani iz sadržaja; nove kratke kodove
 *     upisuje smena_prelaz_kratki_kodovi() ispod.
 */
function smena_prelaz_klasicna_tema() {
	if ( get_option( 'smena_klasicna_tema_v1' ) ) {
		return;
	}
	global $wpdb;
	$mapa = array(
		'page-info'     => 'page-templates/info.php',
		'page-tekst'    => 'page-templates/tekst.php',
		'page-no-title' => 'default',
	);
	foreach ( $mapa as $staro => $novo ) {
		$wpdb->update( $wpdb->postmeta, array( 'meta_value' => $novo ), array( 'meta_key' => '_wp_page_template', 'meta_value' => $staro ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	$stari_kodovi = array(
		'objavi-smenu' => 'smena_forma_oglas',
		'moje-smene'   => 'smena_moje_smene',
		'istorija'     => 'smena_istorija',
		'profil'       => 'smena_profil',
		'ocene'        => 'smena_ocene',
		'pretplata'    => 'smena_pretplata',
		'prijava'      => 'smena_login',
		'registracija' => 'smena_registracija',
	);
	foreach ( $stari_kodovi as $slug => $kod ) {
		$strana = get_page_by_path( $slug );
		if ( $strana && '<!-- wp:shortcode -->[' . $kod . ']<!-- /wp:shortcode -->' === trim( $strana->post_content ) ) {
			wp_update_post( array( 'ID' => $strana->ID, 'post_content' => '' ) );
		}
	}

	wp_cache_flush();
	update_option( 'smena_klasicna_tema_v1', current_time( 'mysql' ) );
}
add_action( 'init', 'smena_prelaz_klasicna_tema', 50 );

/**
 * Jednokratno: stranice ekrana naloga (prijava, registracija, profil…) dobijaju svoj kratki kod u sadržaju.
 * Upisuje se samo u PRAZNU stranicu – sadržaj koji je neko već upisao se ne dira.
 */
function smena_prelaz_kratki_kodovi() {
	if ( get_option( 'smena_kratki_kodovi_v1' ) ) {
		return;
	}
	foreach ( smena_app_pages() as $slug => $page ) {
		$strana = get_page_by_path( $slug );
		if ( $strana && $page[1] && '' === trim( $strana->post_content ) ) {
			wp_update_post(
				array(
					'ID'           => $strana->ID,
					'post_content' => '<!-- wp:shortcode -->[' . $page[1] . ']<!-- /wp:shortcode -->',
				)
			);
		}
	}
	update_option( 'smena_kratki_kodovi_v1', current_time( 'mysql' ) );
}
add_action( 'init', 'smena_prelaz_kratki_kodovi', 51 );

/**
 * Jednokratno: prijava i registracija prelaze na WooCommerce kratki kod [woocommerce_my_account]
 * (dodaci za Google / Facebook prijavu se kače na WooCommerce formu). Menja se samo stari kratki kod teme.
 */
function smena_prelaz_woo_prijava() {
	if ( get_option( 'smena_woo_prijava_v1' ) ) {
		return;
	}
	foreach ( array( 'prijava' => 'smena_prijava', 'registracija' => 'smena_registracija' ) as $slug => $stari ) {
		$strana = get_page_by_path( $slug );
		if ( $strana && '<!-- wp:shortcode -->[' . $stari . ']<!-- /wp:shortcode -->' === trim( $strana->post_content ) ) {
			wp_update_post(
				array(
					'ID'           => $strana->ID,
					'post_content' => '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->',
				)
			);
		}
	}
	update_option( 'smena_woo_prijava_v1', current_time( 'mysql' ) );
}
add_action( 'init', 'smena_prelaz_woo_prijava', 52 );
