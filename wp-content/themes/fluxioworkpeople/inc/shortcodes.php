<?php
/**
 * Shortcode-ovi – svaki ekran aplikacije je jedan shortcode koji učitava fajl iz /views.
 *
 * Shortcode-ovi se koriste u blok šablonima (templates/*.html, parts/*.html)
 * i u stranicama koje tema kreira pri aktivaciji (vidi smena_app_pages()).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode => view fajl.
 */
function smena_shortcodes() {
	// Filter smena_shortcodes: moduli (npr. dashboard/) dodaju svoje ekrane.
	return apply_filters( 'smena_shortcodes', array(
		'smena_header'        => 'partials/header',
		'smena_nav'           => 'partials/nav',
		'smena_footer'        => 'partials/footer',
		'smena_404'           => 'partials/404',
		'smena_kontakt'       => 'partials/kontakt-forma',
		'smena_najnovije'     => 'partials/najnovije-smene',
		'smena_pocetna'       => 'pocetna',
		'smena_berza_poslova' => 'berza-poslova',
		'smena_berza_radnika' => 'berza-radnika',
		'smena_berza_lokala'  => 'berza-lokala',
		'smena_oglas'         => 'oglas',
		'smena_radnik'        => 'radnik',
		'smena_poslodavac'    => 'poslodavac',
		'smena_forma_oglas'   => 'forma-oglas',
		'smena_moje_smene'    => 'moje-smene',
		'smena_raspored'      => 'planer/views/raspored', // Modul planer.
		'smena_istorija'      => 'istorija',
		'smena_poruke'        => 'chat/views/poruke', // Modul čet.
		'smena_profil'        => 'profil',
		'smena_cv'            => 'cv/views/forma', // Modul CV.
		'smena_ocene'         => 'ocene',
		'smena_pretplata'     => 'pretplata',
		'smena_login'         => 'login',
		'smena_registracija'  => 'registracija',
	) );
}

add_action(
	'init',
	function () {
		foreach ( smena_shortcodes() as $tag => $view ) {
			add_shortcode(
				$tag,
				function ( $atts = array() ) use ( $view ) {
					$is_partial = 0 === strpos( $view, 'partials/' );
					$html       = smena_view( $view, array( 'atts' => (array) $atts ) );
					if ( $is_partial ) {
						return $html;
					}
					$notice = smena_notice_html();
					$notice = $notice ? '<div class="smena-container pt-4">' . $notice . '</div>' : '';
					// Filter smena_ekran_html: npr. okvir kontrolne table (dashboard/) oko ekrana.
					return apply_filters( 'smena_ekran_html', '<div class="smena-screen">' . $notice . $html . '</div>', $view );
				}
			);
		}
	}
);

/**
 * Dinamički blok "smena/ekran" – isti ekrani kao shortcode-ovi, ali za blok šablone
 * (templates/*.html, parts/*.html). Shortcode blok u šablonima prolazi kroz wpautop
 * i dobija višak <p>/<br>, a dinamički blok se renderuje čist.
 *
 * Upotreba u šablonu: <!-- wp:smena/ekran {"ekran":"smena_header"} /-->
 */
add_action(
	'init',
	function () {
		register_block_type(
			'smena/ekran',
			array(
				'title'           => 'Tezgarenje ekran',
				'category'        => 'theme',
				'attributes'      => array(
					'ekran' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'         => false,
					'autoRegister' => true,
				),
				'render_callback' => function ( $attrs ) {
					$tag = isset( $attrs['ekran'] ) ? $attrs['ekran'] : '';
					return isset( smena_shortcodes()[ $tag ] ) ? do_shortcode( '[' . $tag . ']' ) : '';
				},
			)
		);
	}
);

/**
 * Body klasa po ulozi – korisno za stilove.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		$role      = smena_current_role();
		$classes[] = 'smena-app';
		$classes[] = $role ? 'smena-' . $role : 'smena-gost';
		return $classes;
	}
);
