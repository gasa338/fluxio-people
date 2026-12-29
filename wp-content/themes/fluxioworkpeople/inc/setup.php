<?php
/**
 * Osnovno podešavanje teme: podrška, CSS/JS, uloge korisnika i stranice aplikacije.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Podrška teme (kao u Twenty Twenty-Five) + editor stil.
 */
function smena_theme_setup() {
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'title-tag' );
	// Logo sajta: inc/logo.php (Izgled → Prilagodi → Identitet sajta).
	add_editor_style( array( 'assets/css/editor-style.css', 'assets/css/editor-info.css' ) );
	load_theme_textdomain( 'fluxioworkpeople', SMENA_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'smena_theme_setup' );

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
 * Stranice aplikacije: slug => [naslov, shortcode].
 * Kreiraju se automatski pri aktivaciji teme.
 */
function smena_app_pages() {
	return apply_filters( 'smena_app_pages', array(
		// Berza poslova, berza radnika i lokali su ARHIVE tipova sadržaja (inc/arhive.php), ne stranice.
		'objavi-smenu'  => array( 'Objavi smenu', 'smena_forma_oglas' ),
		'moje-smene'    => array( 'Moje smene', 'smena_moje_smene' ),
		'raspored'      => array( 'Moj raspored', 'smena_raspored' ),
		'istorija'      => array( 'Istorija i podaci', 'smena_istorija' ),
		'poruke'        => array( 'Poruke', 'smena_poruke' ),
		'profil'        => array( 'Profil', 'smena_profil' ),
		'cv'            => array( 'Moj CV', 'smena_cv' ),
		'ocene'         => array( 'Ocene i pouzdanost', 'smena_ocene' ),
		'pretplata'     => array( 'Pretplata', 'smena_pretplata' ),
		'prijava'       => array( 'Prijava', 'smena_login' ),
		'registracija'  => array( 'Registracija', 'smena_registracija' ),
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
				'post_content' => '<!-- wp:shortcode -->[' . $page[1] . ']<!-- /wp:shortcode -->',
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
